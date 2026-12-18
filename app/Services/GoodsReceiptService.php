<?php

namespace App\Services;

use App\Models\GoodsReceipt;
use App\Models\GoodsReceiptItem;
use App\Models\Material;
use App\Models\Tool;
use App\Models\PurchaseOrder;
use App\Models\PurchaseOrderItem;
use App\Models\PoDeliverySchedule;
use App\Models\MaterialRequest;
use App\Models\MaterialRequestItem;
use App\Models\Supplier;
use App\Models\User;
use App\Models\Warehouse;
use App\Services\NotificationHelper;
use Exception;
use Illuminate\Support\Facades\DB;

class GoodsReceiptService {
    protected ToolInventoryService $toolInventoryService;

    public function __construct(
        protected StockService $stockService,
        ?ToolInventoryService $toolInventoryService = null
    ) {
        $this->toolInventoryService = $toolInventoryService ?? app(ToolInventoryService::class);
    }

    /**
     * Helper untuk memproses Goods Receipt secara langsung (create + confirm).
     * Memvalidasi bahwa penerimaan barang dari supplier hanya boleh di Gudang Pusat.
     */
    public function processGoodsReceipt(
        Supplier $supplier,
        Warehouse $warehouse,
        User $user,
        array $items,
        ?string $receiptDate = null,
        ?string $notes = null
    ): GoodsReceipt {
        if (!$warehouse->is_central) {
            throw new Exception("Penerimaan barang dari supplier hanya boleh dilakukan di Gudang Pusat.");
        }

        $formattedItems = [];
        foreach ($items as $item) {
            $isTool = ($item['item_type'] ?? '') === 'tool' || !empty($item['tool_id']);
            $formattedItems[] = [
                'item_type'              => $isTool ? 'tool' : 'material',
                'material_id'            => $isTool ? null : ($item['material_id'] ?? null),
                'tool_id'                => $isTool ? ($item['tool_id'] ?? null) : null,
                'quantity'               => $item['qty_received'] ?? $item['quantity'] ?? 0,
                'condition'              => $item['condition'] ?? 'good',
                'unit_price'             => $item['unit_price'] ?? 0,
                'stage_reference'        => $item['stage_reference'] ?? null,
                'purchase_order_item_id' => $item['purchase_order_item_id'] ?? null,
            ];
        }

        $receipt = $this->create([
            'supplier_id'         => $supplier->id,
            'warehouse_id'        => $warehouse->id,
            'received_at'         => $receiptDate ?? now()->toDateString(),
            'notes'               => $notes,
            'purchase_order_id'   => null,
            'invoice_number'      => null,
            'items'               => $formattedItems,
        ], $user->id);

        return $this->confirm($receipt, $user->id);
    }

    /**
     * Buat dokumen Goods Receipt baru (status = draft).
     * Stok BELUM diubah; hanya dicatat. Konfirmasi dilakukan terpisah.
     *
     * Berlaku untuk semua tipe gudang: pusat maupun proyek.
     */
    public function create(array $validated, int $userId): GoodsReceipt
    {
        return DB::transaction(function () use ($validated, $userId) {
            $supplierName = !empty($validated['supplier_name'])
                ? preg_replace('/\s+/', ' ', trim($validated['supplier_name']))
                : null;

            $mrId = $validated['material_request_id'] ?? null;
            if (!$mrId && !empty($validated['purchase_order_id'])) {
                $po = PurchaseOrder::with('items.materialRequestItem')->find($validated['purchase_order_id']);
                $mrId = $po?->items->pluck('materialRequestItem.material_request_id')->filter()->first() ?? $po?->material_request_id;
            }

            $receipt = GoodsReceipt::create([
                'receipt_number'      => GoodsReceipt::generateReceiptNumber(),
                'purchase_order_id'   => $validated['purchase_order_id'] ?? null,
                'material_request_id' => $mrId,
                'purchase_receipt_id' => $validated['purchase_receipt_id'] ?? null,
                'supplier_id'         => $validated['supplier_id'],
                'supplier_name'       => $supplierName,
                'warehouse_id'        => $validated['warehouse_id'],
                'received_by_user_id' => $userId,
                'received_by_name'    => $validated['received_by_name'] ?? null,
                'created_by'          => $userId,
                'status'              => 'draft',
                'invoice_number'      => $validated['invoice_number'] ?? null,
                'receipt_date'        => $validated['received_at'],
                'notes'               => $validated['notes'] ?? null,
            ]);

            foreach ($validated['items'] as $item) {
                $isTool = ($item['item_type'] ?? '') === 'tool' || !empty($item['tool_id']);
                $poItemId = $item['purchase_order_item_id'] ?? null;
                $poItem = $poItemId ? PurchaseOrderItem::where('id', $poItemId)->lockForUpdate()->first() : null;
                if (!$isTool && $poItem && $poItem->isTool()) {
                    $isTool = true;
                }

                $mrItemId = $item['material_request_item_id'] ?? ($poItem?->material_request_item_id ?? null);

                $qtyReceived = (float) ($item['qty_received'] ?? $item['quantity'] ?? 0);
                $qtyDamaged  = (float) ($item['qty_damaged'] ?? 0);
                $qtyShipped  = (float) ($item['qty_shipped'] ?? ($qtyReceived + $qtyDamaged));

                if ($isTool) {
                    if (fmod($qtyReceived, 1) != 0 || fmod($qtyDamaged, 1) != 0 || fmod($qtyShipped, 1) != 0) {
                        throw new Exception("Kuantitas alat pada penerimaan barang harus berupa bilangan bulat.");
                    }
                }

                if ($qtyReceived + $qtyDamaged > $qtyShipped) {
                    throw new Exception("Jumlah diterima ({$qtyReceived}) + rusak ({$qtyDamaged}) tidak boleh melebihi jumlah yang dikirim vendor ({$qtyShipped}).");
                }

                // Validasi batas outstanding PO
                if ($poItem) {
                    $outstanding = max(0, (float)$poItem->quantity - (float)$poItem->received_qty - (float)$poItem->lost_qty - (float)$poItem->short_closed_qty);
                    if (($qtyReceived + $qtyDamaged) > $outstanding) {
                        $itemName = $poItem->displayName();
                        throw new Exception("Penerimaan barang {$itemName} (" . ($qtyReceived + $qtyDamaged) . ") melebihi sisa outstanding PO ({$outstanding}).");
                    }
                }

                $qtyMissing    = max(0, $qtyShipped - $qtyReceived - $qtyDamaged);
                $missingAction = $qtyMissing > 0 ? ($item['missing_action'] ?? 'pending') : null;
                if ($missingAction === 'none') {
                    $missingAction = 'pending';
                }
                $missingStatus = $qtyMissing > 0 ? ($missingAction === 'lost' ? 'confirmed_lost' : 'unresolved') : 'none';

                // T9: GR tidak menerima unit_price dari request untuk item ber-PO. Selalu salin dari PO item.
                $unitPrice = $poItem ? (float) $poItem->unit_price : (float) ($item['unit_price'] ?? 0);

                $materialId = $isTool ? null : ($item['material_id'] ?? null);
                $toolId     = $isTool ? ($item['tool_id'] ?? null) : null;

                if ($isTool) {
                    if (!$toolId && !empty($item['name'])) {
                        $toolName = trim($item['name']);
                        $tool = Tool::whereRaw('LOWER(name) = ?', [strtolower($toolName)])->first();
                        if (!$tool) {
                            $tool = Tool::autoRegisterCustom(
                                $toolName,
                                !empty($item['category_id']) ? (int) $item['category_id'] : null,
                                $item['custom_type'] ?? null,
                                $item['brand'] ?? null,
                                $item['specification'] ?? null,
                                $item['custom_sku'] ?? null
                            );
                        }
                        $toolId = $tool->id;
                    }
                } else {
                    if (!$materialId && !empty($item['name'])) {
                        $matName = trim($item['name']);
                        $mat = Material::whereRaw('LOWER(name) = ?', [strtolower($matName)])->first();
                        if (!$mat) {
                            $mat = Material::autoRegisterCustom(
                                $matName,
                                $item['custom_unit'] ?? ($item['unit'] ?? 'unit'),
                                !empty($item['category_id']) ? (int) $item['category_id'] : null,
                                $item['custom_type'] ?? null,
                                $item['brand'] ?? null,
                                $item['specification'] ?? null,
                                $item['custom_sku'] ?? null
                            );
                        }
                        $materialId = $mat->id;
                    }
                }

                // Sinkronkan merek ke master (update langsung jika berbeda / kosong)
                $this->syncMasterBrand($isTool, $materialId, $toolId, $item['brand'] ?? null);

                GoodsReceiptItem::create([
                    'goods_receipt_id'         => $receipt->id,
                    'item_type'                => $isTool ? 'tool' : 'material',
                    'purchase_order_item_id'   => $poItemId,
                    'material_request_item_id' => $mrItemId,
                    'purchase_receipt_item_id' => $item['purchase_receipt_item_id'] ?? null,
                    'po_delivery_schedule_id'  => $item['po_delivery_schedule_id'] ?? null,
                    'stage_reference'          => $item['stage_reference'] ?? null,
                    'material_id'              => $materialId,
                    'tool_id'                  => $toolId,
                    'custom_sku'               => !empty($item['custom_sku']) ? trim($item['custom_sku']) : null,
                    'category_id'              => !empty($item['category_id']) ? (int) $item['category_id'] : null,
                    'custom_type'              => !empty($item['custom_type']) ? trim($item['custom_type']) : null,
                    'qty_shipped'              => $qtyShipped,
                    'qty_received'             => $qtyReceived,
                    'qty_damaged'              => $qtyDamaged,
                    'qty_missing'              => $qtyMissing,
                    'missing_status'           => $missingStatus,
                    'missing_action'           => $missingAction,
                    'condition'                => $item['condition'] ?? 'good',
                    'unit_price'               => $unitPrice,
                    'notes'                    => $item['notes'] ?? null,
                ]);
            }

            return $receipt->load(['supplier', 'warehouse', 'items.material', 'items.tool']);
        });
    }

    /**
     * Update GR draft: hapus semua item lama dan buat ulang berdasarkan data baru.
     * Hanya boleh dilakukan saat status GR masih 'draft' (stok belum diubah).
     */
    public function update(GoodsReceipt $receipt, array $validated, int $userId): GoodsReceipt
    {
        if ($receipt->status !== 'draft') {
            throw new Exception('Hanya GR berstatus draft yang dapat diubah.');
        }

        return DB::transaction(function () use ($receipt, $validated, $userId) {
            $supplierName = !empty($validated['supplier_name'])
                ? preg_replace('/\s+/', ' ', trim($validated['supplier_name']))
                : null;

            $mrId = $validated['material_request_id'] ?? null;
            if (!$mrId && !empty($validated['purchase_order_id'])) {
                $po = PurchaseOrder::with('items.materialRequestItem')->find($validated['purchase_order_id']);
                $mrId = $po?->items->pluck('materialRequestItem.material_request_id')->filter()->first() ?? $po?->material_request_id;
            }

            // Update header GR
            $updateData = [
                'purchase_order_id'   => $validated['purchase_order_id'] ?? null,
                'material_request_id' => $mrId,
                'supplier_id'         => $validated['supplier_id'],
                'supplier_name'       => $supplierName,
                'warehouse_id'        => $validated['warehouse_id'],
                'received_by_name'    => $validated['received_by_name'] ?? null,
                'invoice_number'      => $validated['invoice_number'] ?? null,
                'receipt_date'        => $validated['received_at'],
                'notes'               => $validated['notes'] ?? null,
            ];
            $receipt->update($updateData);

            // Hapus semua item lama
            $receipt->items()->delete();

            // Buat ulang item baru
            foreach ($validated['items'] as $item) {
                $isTool = ($item['item_type'] ?? '') === 'tool' || !empty($item['tool_id']);
                $poItemId = $item['purchase_order_item_id'] ?? null;
                $poItem = $poItemId ? PurchaseOrderItem::find($poItemId) : null;
                if (!$isTool && $poItem && $poItem->isTool()) {
                    $isTool = true;
                }

                $mrItemId = $item['material_request_item_id'] ?? ($poItem?->material_request_item_id ?? null);

                $qtyReceived = (float) ($item['qty_received'] ?? $item['quantity'] ?? 0);
                $qtyDamaged  = (float) ($item['qty_damaged'] ?? 0);
                $qtyShipped  = (float) ($item['qty_shipped'] ?? ($qtyReceived + $qtyDamaged));

                if ($isTool && (fmod($qtyReceived, 1) != 0 || fmod($qtyDamaged, 1) != 0 || fmod($qtyShipped, 1) != 0)) {
                    throw new Exception("Kuantitas alat pada penerimaan barang harus berupa bilangan bulat.");
                }

                if ($qtyReceived + $qtyDamaged > $qtyShipped) {
                    throw new Exception("Jumlah diterima ({$qtyReceived}) + rusak ({$qtyDamaged}) tidak boleh melebihi jumlah yang dikirim vendor ({$qtyShipped}).");
                }

                if ($poItem) {
                    $outstanding = max(0, (float)$poItem->quantity - (float)$poItem->received_qty - (float)$poItem->lost_qty - (float)$poItem->short_closed_qty);
                    if (($qtyReceived + $qtyDamaged) > $outstanding) {
                        $itemName = $poItem->displayName();
                        throw new Exception("Penerimaan barang {$itemName} (" . ($qtyReceived + $qtyDamaged) . ") melebihi sisa outstanding PO ({$outstanding}).");
                    }
                }

                $qtyMissing    = max(0, $qtyShipped - $qtyReceived - $qtyDamaged);
                $missingAction = $qtyMissing > 0 ? ($item['missing_action'] ?? 'pending') : null;
                if ($missingAction === 'none') {
                    $missingAction = 'pending';
                }
                $missingStatus = $qtyMissing > 0 ? ($missingAction === 'lost' ? 'confirmed_lost' : 'unresolved') : 'none';
                $unitPrice     = $poItem ? (float) $poItem->unit_price : (float) ($item['unit_price'] ?? 0);

                $materialId = $isTool ? null : ($item['material_id'] ?? null);
                $toolId     = $isTool ? ($item['tool_id'] ?? null) : null;

                if ($isTool) {
                    if (!$toolId && !empty($item['name'])) {
                        $toolName = trim($item['name']);
                        $tool = Tool::whereRaw('LOWER(name) = ?', [strtolower($toolName)])->first();
                        if (!$tool) {
                            $tool = Tool::autoRegisterCustom(
                                $toolName,
                                !empty($item['category_id']) ? (int) $item['category_id'] : null,
                                $item['custom_type'] ?? null,
                                $item['brand'] ?? null,
                                $item['specification'] ?? null,
                                $item['custom_sku'] ?? null
                            );
                        }
                        $toolId = $tool->id;
                    }
                } else {
                    if (!$materialId && !empty($item['name'])) {
                        $matName = trim($item['name']);
                        $mat = Material::whereRaw('LOWER(name) = ?', [strtolower($matName)])->first();
                        if (!$mat) {
                            $mat = Material::autoRegisterCustom(
                                $matName,
                                $item['custom_unit'] ?? ($item['unit'] ?? 'unit'),
                                !empty($item['category_id']) ? (int) $item['category_id'] : null,
                                $item['custom_type'] ?? null,
                                $item['brand'] ?? null,
                                $item['specification'] ?? null,
                                $item['custom_sku'] ?? null
                            );
                        }
                        $materialId = $mat->id;
                    }
                }

                // Sinkronkan merek ke master (update langsung jika berbeda / kosong)
                $this->syncMasterBrand($isTool, $materialId, $toolId, $item['brand'] ?? null);

                GoodsReceiptItem::create([
                    'goods_receipt_id'         => $receipt->id,
                    'item_type'                => $isTool ? 'tool' : 'material',
                    'purchase_order_item_id'   => $poItemId,
                    'material_request_item_id' => $mrItemId,
                    'purchase_receipt_item_id' => $item['purchase_receipt_item_id'] ?? null,
                    'po_delivery_schedule_id'  => $item['po_delivery_schedule_id'] ?? null,
                    'stage_reference'          => $item['stage_reference'] ?? null,
                    'material_id'              => $materialId,
                    'tool_id'                  => $toolId,
                    'custom_sku'               => !empty($item['custom_sku']) ? trim($item['custom_sku']) : null,
                    'category_id'              => !empty($item['category_id']) ? (int) $item['category_id'] : null,
                    'custom_type'              => !empty($item['custom_type']) ? trim($item['custom_type']) : null,
                    'qty_shipped'              => $qtyShipped,
                    'qty_received'             => $qtyReceived,
                    'qty_damaged'              => $qtyDamaged,
                    'qty_missing'              => $qtyMissing,
                    'missing_status'           => $missingStatus,
                    'missing_action'           => $missingAction,
                    'condition'                => $item['condition'] ?? 'good',
                    'unit_price'               => $unitPrice,
                    'notes'                    => $item['notes'] ?? null,
                ]);
            }

            return $receipt->fresh(['supplier', 'warehouse', 'items.material', 'items.tool']);
        });
    }

    /**
     * Konfirmasi GR: validasi items, update stok gudang, update status PO jika ada,
     * serta perbarui status tahapan kedatangan (incoming_stages) menjadi 'received'.
     */
    public function confirm(GoodsReceipt $receipt, int $userId): GoodsReceipt
    {
        if ($receipt->status === 'confirmed') {
            throw new Exception('Penerimaan barang ini sudah dikonfirmasi sebelumnya.');
        }

        return DB::transaction(function () use ($receipt, $userId) {
            $receipt->load(['items.material', 'items.tool', 'warehouse', 'supplier']);

            $warehouse = $receipt->warehouse;

            if (!$warehouse) {
                throw new Exception('Gudang tujuan tidak ditemukan.');
            }

            $receiptDateStr = $receipt->receipt_date ? $receipt->receipt_date->format('Y-m-d') : now()->toDateString();
            $mrToRecalculate = collect();

            // Tambah stok di gudang tujuan untuk setiap item
            foreach ($receipt->items as $item) {
                $poItem = $item->purchase_order_item_id
                    ? PurchaseOrderItem::where('id', $item->purchase_order_item_id)->lockForUpdate()->first()
                    : null;

                // Validasi ulang kuota outstanding saat confirm
                if ($poItem) {
                    $outstanding = max(0, (float)$poItem->quantity - (float)$poItem->received_qty - (float)$poItem->lost_qty - (float)$poItem->short_closed_qty);
                    if (((float)$item->qty_received + (float)$item->qty_damaged) > $outstanding) {
                        $itemName = $poItem->displayName();
                        throw new Exception("Penerimaan barang {$itemName} (" . ((float)$item->qty_received + (float)$item->qty_damaged) . ") melebihi sisa outstanding PO ({$outstanding}).");
                    }
                }

                if ($item->isTool()) {
                    // Penanganan Alat / Mesin: stok bertambah HANYA dari qty_received baik
                    $tool = $item->tool;
                    if (!$tool && ($item->purchase_order_item_id || $item->material_request_item_id)) {
                        $mrItem = $item->materialRequestItem ?? $poItem?->materialRequestItem;
                        $customName = $poItem?->custom_item_name ?? $mrItem?->custom_item_name;
                        if (!empty($customName)) {
                            $catId = $item->category_id ?: ($mrItem?->category_id ?? null);
                            $spec  = $mrItem?->specification;
                            $typeName = $item->custom_type ?: ($mrItem?->custom_item_type ?: ($poItem?->custom_item_type ?? null));
                            $customSku = $item->custom_sku ?: null;
                            $tool = Tool::autoRegisterCustom(
                                $customName,
                                $catId,
                                $typeName,
                                null,
                                $spec,
                                $customSku
                            );
                            $item->update(['tool_id' => $tool->id]);
                            if ($poItem) {
                                $poItem->update(['tool_id' => $tool->id]);
                            }
                            if ($mrItem) {
                                $mrItem->update(['tool_id' => $tool->id]);
                            }
                        }
                    }

                    if ($tool && (float) $item->qty_received > 0) {
                        $this->toolInventoryService->addStock(
                            $warehouse,
                            $tool,
                            (int) round($item->qty_received),
                            "Penerimaan Supplier #{$receipt->receipt_number} — {$receipt->supplier?->name}"
                        );

                        // T14: GR item alat di gudang proyek: isi tools.owner_warehouse_id = gudang pusat bila masih NULL
                        if (is_null($tool->owner_warehouse_id)) {
                            $centralWarehouse = Warehouse::where('is_central', true)->first();
                            if ($centralWarehouse) {
                                $tool->update(['owner_warehouse_id' => $centralWarehouse->id]);
                            }
                        }

                        // Catat transaksi sebagai tahapan masuk (incoming_stages) pada master Tool
                        $stages = $tool->incoming_stages ?? [];
                        $stages[] = [
                            'stage_name'     => "Penerimaan #{$receipt->receipt_number}",
                            'receipt_number' => $receipt->receipt_number,
                            'invoice_number' => $receipt->invoice_number,
                            'supplier_name'  => $receipt->supplier_name ?: $receipt->supplier?->name,
                            'warehouse_id'   => $warehouse->id,
                            'warehouse_name' => $warehouse->name,
                            'qty'            => (float) $item->qty_received,
                            'shipped_qty'    => (float) $item->qty_shipped,
                            'received_qty'   => (float) $item->qty_received,
                            'lost_qty'       => (float) $item->qty_missing,
                            'damaged_qty'    => (float) $item->qty_damaged,
                            'date'           => $receiptDateStr,
                            'status'         => ((float) $item->qty_missing > 0 || (float) $item->qty_damaged > 0) ? 'partial' : 'received',
                            'status_label'   => ((float) $item->qty_missing > 0 || (float) $item->qty_damaged > 0)
                                ? (($item->missing_action === 'lost') ? 'Masuk Ada Selisih Hilang' : 'Belum Dikirim Semua (Sisa Susulan)')
                                : 'Lengkap Masuk',
                            'missing_action' => $item->missing_action,
                            'condition'      => $item->condition,
                            'notes'          => $item->notes,
                            'created_at'     => now()->toISOString(),
                        ];
                        $tool->update(['incoming_stages' => $stages]);
                    }

                    // T11 BUGFIX: cabang ALAT menaikkan received_qty PO item persis seperti cabang material
                    if ($poItem && (float) $item->qty_received > 0) {
                        $poItem->increment('received_qty', (float) $item->qty_received);
                    }
                } else {
                    // Penanganan Material
                    $material = $item->material;
                    if (!$material && ($item->purchase_order_item_id || $item->material_request_item_id)) {
                        $mrItem = $item->materialRequestItem ?? $poItem?->materialRequestItem;
                        $customName = $poItem?->custom_item_name ?? $mrItem?->custom_item_name;
                        $customUnit = $poItem?->custom_item_unit ?? ($poItem?->unit ?? ($mrItem?->custom_item_unit ?? 'unit'));

                        if (!empty($customName)) {
                            $catId = $item->category_id ?: ($mrItem?->category_id ?? null);
                            $spec  = $mrItem?->specification;
                            $typeName = $item->custom_type ?: ($mrItem?->custom_item_type ?: ($poItem?->custom_item_type ?? null));
                            $customSku = $item->custom_sku ?: null;
                            $material = Material::autoRegisterCustom(
                                $customName,
                                $customUnit,
                                $catId,
                                $typeName,
                                null,
                                $spec,
                                $customSku
                            );
                            $item->update(['material_id' => $material->id]);
                            if ($poItem) {
                                $poItem->update(['material_id' => $material->id]);
                            }
                            if ($mrItem) {
                                $mrItem->update(['material_id' => $material->id]);
                            }
                        }
                    }

                    if ($material) {
                        if (empty($material->supplier_id) && empty($material->supplier_name) && ($receipt->supplier_id || $receipt->supplier_name)) {
                            $material->update([
                                'supplier_id'   => $receipt->supplier_id,
                                'supplier_name' => $receipt->supplier_name ?: $receipt->supplier?->name,
                            ]);
                        }

                        // Stok bertambah HANYA dari qty_received (diterima baik)
                        if ((float) $item->qty_received > 0) {
                            $this->stockService->addStock(
                                $warehouse,
                                $material,
                                (float) $item->qty_received,
                                'goods_receipt',
                                $receipt->id,
                                $userId,
                                "Penerimaan Supplier #{$receipt->receipt_number} — {$receipt->supplier?->name}"
                            );

                            // Catat transaksi sebagai tahapan masuk (incoming_stages) pada master Material
                            $stages = $material->incoming_stages ?? [];
                            $stages[] = [
                                'stage_name'     => "Penerimaan #{$receipt->receipt_number}",
                                'receipt_number' => $receipt->receipt_number,
                                'invoice_number' => $receipt->invoice_number,
                                'supplier_name'  => $receipt->supplier_name ?: $receipt->supplier?->name,
                                'warehouse_id'   => $warehouse->id,
                                'warehouse_name' => $warehouse->name,
                                'qty'            => (float) $item->qty_received,
                                'shipped_qty'    => (float) $item->qty_shipped,
                                'received_qty'   => (float) $item->qty_received,
                                'lost_qty'       => (float) $item->qty_missing,
                                'damaged_qty'    => (float) $item->qty_damaged,
                                'date'           => $receiptDateStr,
                                'status'         => ((float) $item->qty_missing > 0 || (float) $item->qty_damaged > 0) ? 'partial' : 'received',
                                'status_label'   => ((float) $item->qty_missing > 0 || (float) $item->qty_damaged > 0)
                                    ? (($item->missing_action === 'lost') ? 'Masuk Ada Selisih Hilang' : 'Belum Dikirim Semua (Sisa Susulan)')
                                    : 'Lengkap Masuk',
                                'missing_action' => $item->missing_action,
                                'condition'      => $item->condition,
                                'notes'          => $item->notes,
                                'created_at'     => now()->toISOString(),
                            ];
                            $material->update(['incoming_stages' => $stages]);
                        }

                        // Update received_qty di PO item (HANYA dari qty_received baik)
                        if ($poItem && (float) $item->qty_received > 0) {
                            $poItem->increment('received_qty', (float) $item->qty_received);
                        }

                        // Penanganan selisih kuantitas (qty_missing)
                        if ((float) $item->qty_missing > 0) {
                            $isLostAction = ($item->missing_action === 'lost') || (!$poItem && empty($item->missing_action));
                            if ($isLostAction) {
                                if ($poItem) {
                                    $poItem->increment('lost_qty', (float) $item->qty_missing);
                                }
                                $item->update(['missing_status' => 'confirmed_lost']);

                                if (\Illuminate\Support\Facades\Schema::hasTable('transit_losses')) {
                                    $unitPrice = (float) ($poItem?->unit_price ?? $item->unit_price ?? 0);
                                    \App\Models\TransitLoss::firstOrCreate(
                                        [
                                            'goods_receipt_id'      => $receipt->id,
                                            'goods_receipt_item_id' => $item->id,
                                        ],
                                        [
                                            'purchase_order_id'      => $poItem?->purchase_order_id,
                                            'purchase_order_item_id' => $poItem?->id,
                                            'material_id'            => $item->material_id,
                                            'tool_id'                => $item->tool_id,
                                            'qty'                    => $item->qty_missing,
                                            'lost_qty'               => $item->qty_missing,
                                            'unit_price'             => $unitPrice,
                                            'loss_value'             => round((float) $item->qty_missing * $unitPrice, 2),
                                            'status'                 => 'claim_filed',
                                            'notes'                  => $item->notes ?? 'Selisih dicatat hilang/rusak saat penerimaan barang.',
                                            'recorded_by'            => $userId,
                                            'approved_by'            => $userId,
                                            'approved_at'            => now(),
                                        ]
                                    );
                                }
                            } else {
                                $item->update(['missing_status' => 'unresolved']);
                            }
                        }
                    }
                }

                // T13: Sinkronisasi ke PoDeliverySchedule (menggantikan incoming_stages)
                if ($poItem && ((float) $item->qty_received > 0 || (float) $item->qty_missing > 0)) {
                    $schedule = null;
                    if ($item->po_delivery_schedule_id) {
                        $schedule = PoDeliverySchedule::where('id', $item->po_delivery_schedule_id)
                            ->lockForUpdate()
                            ->first();
                    }

                    // Jika tidak memilih jadwal, alokasikan ke jadwal terdekat yang terbuka (urut tanggal & id)
                    if (!$schedule) {
                        $schedule = PoDeliverySchedule::where('purchase_order_item_id', $poItem->id)
                            ->whereIn('status', ['planned', 'partial'])
                            ->whereRaw('(planned_qty - received_qty) > 0')
                            ->orderByRaw('planned_date IS NULL, planned_date ASC, id ASC')
                            ->lockForUpdate()
                            ->first();

                        if ($schedule) {
                            $item->update(['po_delivery_schedule_id' => $schedule->id]);
                            $autoNote = "[Alokasi Otomatis Jadwal: {$schedule->stage_label}]";
                            $item->update(['notes' => trim(($item->notes ? $item->notes . ' ' : '') . $autoNote)]);
                        }
                    }

                    if ($schedule) {
                        $newReceived = (float) $schedule->received_qty + (float) $item->qty_received;
                        $schedule->received_qty = $newReceived;
                        $isLostDiscrepancy = ((float) $item->qty_missing > 0 && $item->missing_action === 'lost');
                        $schedule->status = ($newReceived >= (float) $schedule->planned_qty || $isLostDiscrepancy) ? 'received' : 'partial';
                        $schedule->save();
                    }
                }

                // Resolusi missing_status proporsional dari GR sebelumnya jika PO item mengirimkan barang susulan
                if ($poItem && (float) $item->qty_received > 0) {
                    $unresolvedItems = GoodsReceiptItem::where('purchase_order_item_id', $poItem->id)
                        ->where('id', '!=', $item->id)
                        ->where('missing_status', 'unresolved')
                        ->where('qty_missing', '>', 0)
                        ->orderBy('id', 'asc')
                        ->get();

                    $remainingIncoming = (float) $item->qty_received;
                    foreach ($unresolvedItems as $unresolved) {
                        if ($remainingIncoming <= 0) break;
                        if ($remainingIncoming >= (float) $unresolved->qty_missing) {
                            $remainingIncoming -= (float) $unresolved->qty_missing;
                            $unresolved->update(['missing_status' => 'resolved']);
                        } else {
                            $unresolved->decrement('qty_missing', $remainingIncoming);
                            $remainingIncoming = 0;
                        }
                    }
                }

                // T11: Hubungkan ke MR item (qty_received MR item += qty_received GR item)
                $mrItemId = $poItem?->material_request_item_id ?? $item->material_request_item_id;
                if (!$mrItemId && ($receipt->material_request_id || $poItem?->purchaseOrder?->material_request_id)) {
                    $targetMrId = $receipt->material_request_id ?: $poItem?->purchaseOrder?->material_request_id;
                    $matchedMrItem = MaterialRequestItem::where('material_request_id', $targetMrId)
                        ->where(function ($q) use ($item, $poItem) {
                            $mId = $item->material_id ?? $poItem?->material_id;
                            $tId = $item->tool_id ?? $poItem?->tool_id;
                            if ($mId) {
                                $q->where('material_id', $mId);
                            } elseif ($tId) {
                                $q->where('tool_id', $tId);
                            }
                        })
                        ->first();
                    if ($matchedMrItem) {
                        $mrItemId = $matchedMrItem->id;
                        $item->update(['material_request_item_id' => $mrItemId]);
                    }
                }

                if ($mrItemId && (float) $item->qty_received > 0) {
                    $mrItem = MaterialRequestItem::where('id', $mrItemId)->lockForUpdate()->first();
                    if ($mrItem) {
                        $mrItem->increment('qty_received', (float) $item->qty_received);
                        if ($mrItem->material_request_id) {
                            $mrToRecalculate->push($mrItem->material_request_id);
                        }
                    }
                }

                if ($item->purchase_receipt_item_id && (float) $item->qty_received > 0) {
                    $prItem = \App\Models\PurchaseReceiptItem::where('id', $item->purchase_receipt_item_id)->lockForUpdate()->first();
                    if ($prItem) {
                        $prItem->increment('qty_received', (float) $item->qty_received);
                    }
                }
            }

            if ($receipt->material_request_id) {
                $mrToRecalculate->push($receipt->material_request_id);
            }
            if ($receipt->purchaseOrder?->material_request_id) {
                $mrToRecalculate->push($receipt->purchaseOrder->material_request_id);
            }

            // Hitung ulang status MR dan kirim notifikasi
            foreach ($mrToRecalculate->unique() as $mrId) {
                $mr = MaterialRequest::with(['items', 'purchaseOrders'])->find($mrId);
                if ($mr) {
                    $allReceived = true;
                    $anyReceived = false;
                    foreach ($mr->items as $mri) {
                        $targetQty = (float)$mri->qty_approved > 0 ? (float)$mri->qty_approved : (float)$mri->qty_requested;
                        if ((float)$mri->qty_received >= $targetQty) {
                            $anyReceived = true;
                        } else {
                            $allReceived = false;
                            if ((float)$mri->qty_received > 0) {
                                $anyReceived = true;
                            }
                        }
                    }

                    // Jika seluruh PO yang terhubung ke MR ini sudah selesai/received, MR juga dianggap fulfilled
                    if (!$allReceived && $mr->purchaseOrders->isNotEmpty()) {
                        $allPosReceived = $mr->purchaseOrders->every(fn($p) => in_array($p->status, ['received', 'closed']));
                        if ($allPosReceived) {
                            $allReceived = true;
                        }
                    }

                    if ($allReceived && $mr->items->isNotEmpty()) {
                        $mr->update(['status' => 'fulfilled']);
                    } elseif ($anyReceived) {
                        $mr->update(['status' => 'partially_fulfilled']);
                    }

                    if ($mr->requestedBy) {
                        NotificationHelper::notifyUser(
                            $mr->requestedBy,
                            "Barang PO Lapangan Diterima: #{$mr->request_number}",
                            "Barang untuk PO Lapangan #{$mr->request_number} sudah diterima di gudang {$warehouse->name}.",
                            'info',
                            route('material-requests.show', $mr)
                        );
                    }
                }
            }

            // Update status seluruh PO yang terhubung dengan penerimaan ini
            $affectedPoIds = collect([$receipt->purchase_order_id]);
            foreach ($receipt->items as $gri) {
                if ($gri->purchaseOrderItem?->purchase_order_id) {
                    $affectedPoIds->push($gri->purchaseOrderItem->purchase_order_id);
                }
            }
            $affectedPoIds = $affectedPoIds->filter()->unique()->values();

            // Jika header receipt belum ada PO tapi seluruh item berasal dari 1 PO yang sama, kaitkan header ke PO tersebut
            if (!$receipt->purchase_order_id && $affectedPoIds->count() === 1) {
                $receipt->update(['purchase_order_id' => $affectedPoIds->first()]);
            }

            foreach ($affectedPoIds as $poId) {
                $this->updatePurchaseOrderStatus($poId);
            }

            // Tandai GR sebagai confirmed
            $receipt->update([
                'status'       => 'confirmed',
                'confirmed_by' => $userId,
                'confirmed_at' => now(),
            ]);

            NotificationHelper::notifyAdmins(
                "GR Dikonfirmasi: #{$receipt->receipt_number}",
                "Penerimaan dari {$receipt->supplier?->name} ke {$warehouse->name} telah dikonfirmasi. Stok diperbarui.",
                'system_info',
                route('goods-receipts.show', $receipt)
            );

            // Notifikasi spesifik ke Purchasing / Admin Pengadaan untuk setiap PO yang menerima barang
            foreach ($affectedPoIds as $poId) {
                $po = PurchaseOrder::find($poId);
                if ($po) {
                    $discrepancies = $receipt->items->where('purchase_order_item_id', '!=', null)
                        ->filter(fn($i) => (float)$i->qty_damaged > 0 || (float)$i->qty_missing > 0);
                    $hasDiscrepancy = $discrepancies->isNotEmpty();
                    $noteMsg = $hasDiscrepancy
                        ? "Penerimaan memiliki catatan selisih/rusak. Status PO: {$po->status_label}."
                        : "Seluruh barang dalam sesi ini diterima baik. Status PO: {$po->status_label}.";

                    NotificationHelper::notifyPurchasingAdmins(
                        "Barang PO Diterima: #{$po->po_number}",
                        "Barang untuk PO #{$po->po_number} telah diterima di {$warehouse->name}. {$noteMsg}",
                        $hasDiscrepancy ? 'warning' : 'success',
                        route('purchase-orders.show', $po)
                    );
                }
            }

            return $receipt->fresh(['supplier', 'warehouse', 'items.material']);
        });
    }

    /**
     * Perbarui status Purchase Order berdasarkan qty yang sudah diterima vs dipesan.
     */
    public function updatePurchaseOrderStatus(int $purchaseOrderId): void
    {
        $po = PurchaseOrder::with('items')->find($purchaseOrderId);
        if (!$po) {
            return;
        }

        $totalOutstanding = (float) $po->items->sum(fn($i) => $i->outstanding);
        $totalReceived    = (float) $po->items->sum('received_qty');

        if ($totalReceived <= 0) {
            return;
        }

        // T11: 'received' HANYA jika SEMUA item outstanding = 0; selain itu 'partial_received'
        $newStatus = $totalOutstanding <= 0 ? 'received' : 'partial_received';

        if (!in_array($po->status, ['received', 'cancelled', 'closed'])) {
            $po->update(['status' => $newStatus]);
        }

        // Jika status PO berubah menjadi 'received' dan terkait dengan PO Lapangan,
        // periksa & sinkronkan juga status PO Lapangan tersebut ke 'fulfilled'
        if ($newStatus === 'received' && $po->material_request_id) {
            $mr = MaterialRequest::with(['items', 'purchaseOrders'])->find($po->material_request_id);
            if ($mr && !in_array($mr->status, ['fulfilled', 'cancelled', 'rejected'])) {
                $allPosReceived = $mr->purchaseOrders->every(fn($p) => in_array($p->status, ['received', 'closed']));
                if ($allPosReceived) {
                    $mr->update(['status' => 'fulfilled']);
                }
            }
        }
    }

    /**
     * Sinkronkan merek dari form penerimaan ke master material/tool.
     * Update langsung jika merek master masih kosong / "Custom / Proyek" atau berbeda.
     */
    private function syncMasterBrand(bool $isTool, ?int $materialId, ?int $toolId, ?string $brand): void
    {
        $brand = $brand !== null ? trim($brand) : null;
        if ($brand === null || $brand === '') {
            return;
        }

        if ($isTool) {
            if ($toolId) {
                $tool = Tool::find($toolId);
                if ($tool && $tool->brand !== $brand) {
                    $tool->update(['brand' => $brand]);
                }
            }
        } else {
            if ($materialId) {
                $material = Material::find($materialId);
                if ($material && $material->brand !== $brand) {
                    $material->update(['brand' => $brand]);
                }
            }
        }
    }
}
