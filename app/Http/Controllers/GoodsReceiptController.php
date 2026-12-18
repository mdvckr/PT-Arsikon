<?php

namespace App\Http\Controllers;

use App\Models\GoodsReceipt;
use App\Models\PurchaseOrder;
use App\Models\Supplier;
use App\Models\Warehouse;
use App\Models\Material;
use App\Models\PoDeliverySchedule;
use App\Services\GoodsReceiptService;
use Illuminate\Http\Request;

class GoodsReceiptController extends Controller
{
    public function __construct(private GoodsReceiptService $service) {}

    // ── Index ─────────────────────────────────────────────────────────────

    public function index(Request $request)
    {
        $this->authorize('view goods receipts');

        $user        = auth()->user();
        $warehouseId = $request->warehouse_id ?? session('active_warehouse_id');

        $query = GoodsReceipt::with(['supplier', 'warehouse', 'creator', 'purchaseOrder', 'materialRequest', 'purchaseReceipt'])->withCount('items')
            ->when($warehouseId, fn($q) => $q->where('warehouse_id', $warehouseId));

        // Batasi ke gudang yang boleh diakses user (kecuali Owner/Admin)
        if (!$user->hasAnyRole(['Owner', 'Admin Pusat', 'Admin Logistik Pusat', 'Admin Pengadaan'])) {
            $allowedIds = $user->warehouses->pluck('id');
            $query->whereIn('warehouse_id', $allowedIds);
        }

        if ($request->search) {
            $query->where(function ($q) use ($request) {
                $q->where('receipt_number', 'like', "%{$request->search}%")
                  ->orWhere('invoice_number', 'like', "%{$request->search}%")
                  ->orWhereHas('purchaseOrder', fn($pq) => $pq->where('po_number', 'like', "%{$request->search}%"))
                  ->orWhereHas('materialRequest', fn($mq) => $mq->where('request_number', 'like', "%{$request->search}%"))
                  ->orWhereHas('purchaseReceipt', fn($prq) => $prq->where('receipt_number', 'like', "%{$request->search}%"))
                  ->orWhereHas('supplier', fn($sq) => $sq->where('name', 'like', "%{$request->search}%"));
            });
        }

        if ($request->status) {
            $query->where('status', $request->status);
        }

        $receipts = (clone $query)->whereNull('purchase_receipt_id')
            ->latest()
            ->paginate(15, ['*'], 'page')
            ->withQueryString();

        $dailyReceipts = (clone $query)->whereNotNull('purchase_receipt_id')
            ->latest()
            ->paginate(15, ['*'], 'nota_page')
            ->withQueryString();

        $warehouses = $this->accessibleWarehouses();

        // Kelompokkan data per minggu (MONDAY start) berdasarkan created_at
        $groupByWeek = function ($collection) {
            return $collection->groupBy(function ($r) {
                return $r->created_at
                    ? $r->created_at->copy()->startOfWeek(\Carbon\Carbon::MONDAY)->format('Y-m-d')
                    : 'Tanpa Tanggal';
            });
        };

        $groupedReceipts      = $groupByWeek($receipts->getCollection());
        $groupedDailyReceipts = $groupByWeek($dailyReceipts->getCollection());

        return view('goods-receipts.index', compact(
            'receipts', 'warehouses', 'warehouseId', 'groupedReceipts',
            'dailyReceipts', 'groupedDailyReceipts'
        ));
    }

    // ── Create ────────────────────────────────────────────────────────────

    public function create(Request $request)
    {
        $this->authorize('create goods receipts');

        $user       = auth()->user();
        $suppliers  = Supplier::orderBy('name')->get();
        $warehouses = $this->accessibleWarehouses();
        $accessibleWarehouseIds = $warehouses->pluck('id');

        // Referensi material difilter khusus inventori gudang akun/user sendiri
        $matQuery = Material::with(['unit', 'category', 'supplier', 'inventories.warehouse']);
        if (!$user->hasAnyRole(['Owner', 'Super Admin']) || $accessibleWarehouseIds->isNotEmpty()) {
            $matQuery->whereHas('inventories', fn($q) => $q->whereIn('warehouse_id', $accessibleWarehouseIds));
        }
        $materials = $matQuery->orderBy('name')->get();

        $materialsJson = $materials->map(function ($m) {
            $dyn = $m->getDynamicIncomingStages();
            $stages = $dyn->isNotEmpty() ? $dyn : collect($m->incoming_stages ?? []);
            $planned = $stages->where('status', 'planned')->values();
            // supplier_name: dari field langsung, atau dari relasi jika ada
            $supplierName = $m->supplier_name ?: ($m->supplier?->name);
            $firstInv = $m->inventories->first();
            $warehouseIds = $m->inventories->pluck('warehouse_id')->unique()->values()->all();
            return [
                'id'              => $m->id,
                'code'            => $m->sku ?? $m->code,
                'sku'             => $m->sku ?? $m->code,
                'name'            => $m->name,
                'brand'           => $m->brand,
                'type'            => $m->type,
                'size'            => $m->size,
                'category_id'     => $m->category_id,
                'category_name'   => $m->category?->name ?? 'Lainnya',
                'abbr'            => $m->unit?->abbreviation ?? $m->unit?->name ?? 'Unit',
                'price'           => $m->unit_price ?? 0,
                'supplier_id'     => $m->supplier_id ?? null,
                'supplier_name'   => $supplierName,
                'warehouse_id'    => $firstInv?->warehouse_id,
                'warehouse_name'  => $firstInv?->warehouse?->name,
                'warehouse_ids'   => $warehouseIds,
                'incoming_stages' => $stages->toArray(),
                'planned_stages'  => $planned->toArray(),
                'has_stages'      => $stages->isNotEmpty(),
            ];
        });

        // Referensi alat difilter khusus inventori gudang akun/user sendiri
        $toolsQuery = \App\Models\Tool::with(['category', 'currentWarehouse', 'inventories.warehouse'])->where('is_active', true);
        if (!$user->hasAnyRole(['Owner', 'Super Admin']) || $accessibleWarehouseIds->isNotEmpty()) {
            $toolsQuery->where(function ($tq) use ($accessibleWarehouseIds) {
                $tq->whereIn('current_warehouse_id', $accessibleWarehouseIds)
                   ->orWhereHas('inventories', fn($iq) => $iq->whereIn('warehouse_id', $accessibleWarehouseIds));
            });
        }
        $tools = $toolsQuery->orderBy('name')->get();

        $toolsJson = $tools->map(function ($t) {
            $dyn = $t->getDynamicIncomingStages();
            $stages = $dyn->isNotEmpty() ? $dyn : collect($t->incoming_stages ?? []);
            $planned = $stages->where('status', 'planned')->values();
            $whId = $t->current_warehouse_id ?? $t->inventories->first()?->warehouse_id;
            $whName = $t->currentWarehouse?->name ?? $t->inventories->first()?->warehouse?->name;
            $whIds = array_values(array_filter(array_unique(array_merge([$t->current_warehouse_id], $t->inventories->pluck('warehouse_id')->all()))));
            return [
                'id'              => $t->id,
                'code'            => $t->code,
                'sku'             => $t->code,
                'name'            => $t->name,
                'brand'           => $t->brand,
                'type'            => $t->type,
                'size'            => $t->size,
                'category_id'     => $t->category_id,
                'category_name'   => $t->category?->name ?? 'Alat / Mesin',
                'abbr'            => 'Unit',
                'price'           => 0,
                'warehouse_id'    => $whId,
                'warehouse_name'  => $whName,
                'warehouse_ids'   => $whIds,
                'incoming_stages' => $stages->toArray(),
                'planned_stages'  => $planned->toArray(),
                'has_stages'      => $stages->isNotEmpty(),
            ];
        });

        // PO yang statusnya bisa diterima barangnya dan masih memiliki sisa barang yang belum diterima (outstanding > 0)
        $poQuery = PurchaseOrder::with([
            'supplier',
            'deliveryWarehouse.project',
            'items.material',
            'items.tool',
            'items.materialRequestItem.materialRequest.toWarehouse.project'
        ])
        ->whereIn('status', ['draft', 'approved', 'sent', 'partial_received'])
        ->whereHas('items', function ($iq) {
            $iq->whereRaw('(quantity - received_qty - lost_qty - short_closed_qty) > 0');
        });

        if (!$user->hasAnyRole(['Owner', 'Admin Pusat', 'Admin Logistik Pusat', 'Admin Pengadaan'])) {
            $poQuery->where(function ($sub) use ($accessibleWarehouseIds) {
                $sub->whereIn('delivery_warehouse_id', $accessibleWarehouseIds)
                    ->orWhereHas('items.materialRequestItem.materialRequest', fn($mrQ) => $mrQ->whereIn('to_warehouse_id', $accessibleWarehouseIds))
                    ->orWhereHas('materialRequest', fn($mrQ) => $mrQ->whereIn('to_warehouse_id', $accessibleWarehouseIds));
            });
        }

        $purchaseOrders = $poQuery->orderBy('po_number')->get();

        // PO Lapangan (Material Request) yang aktif dan masih memiliki item belum diterima penuh
        $mrQuery = \App\Models\MaterialRequest::with([
            'toWarehouse.project',
            'requestedBy',
            'purchaseOrders',
            'items.purchaseOrderItems.purchaseOrder',
            'distributions' => fn($dq) => $dq->where('status', 'in_transit')
        ])->whereIn('status', ['approved', 'partially_fulfilled']);

        if (!$user->hasAnyRole(['Owner', 'Admin Pusat', 'Admin Logistik Pusat', 'Admin Pengadaan'])) {
            $mrQuery->whereIn('to_warehouse_id', $accessibleWarehouseIds);
        }

        $materialRequests = $mrQuery->latest()->get();
        $inTransitDistributions = collect();

        // Bangun daftar kiriman vendor (1-Click Vendor Delivery) untuk memudahkan penerimaan barang
        $incomingVendorDeliveries = collect();

        foreach ($purchaseOrders as $po) {
            $mr = $po->materialRequest ?? $po->items->map(fn($it) => $it->materialRequestItem?->materialRequest)->filter()->unique('id')->first();
            $wh = $po->deliveryWarehouse ?? $mr?->toWarehouse;
            $projectName = $wh?->project?->name ?? $wh?->name ?? 'Gudang';

            // Item yang masih outstanding (sisa > 0)
            $unreceivedItems = $po->items->filter(function ($item) {
                return max(0, (float) $item->quantity - (float) $item->received_qty - (float) $item->lost_qty - (float) $item->short_closed_qty) > 0;
            });

            if ($unreceivedItems->isEmpty()) {
                continue; // Sudah selesai diterima penuh, otomatis hilang dari daftar penerimaan!
            }

            $itemsSummary = $unreceivedItems->map(function ($it) {
                $rem = max(0, (float) $it->quantity - (float) $it->received_qty - (float) $it->lost_qty - (float) $it->short_closed_qty);
                return $it->displayName() . ' (Sisa ' . format_quantity($rem) . ' ' . $it->displayUnit() . ')';
            })->take(3)->implode(', ');

            if ($unreceivedItems->count() > 3) {
                $itemsSummary .= ' +' . ($unreceivedItems->count() - 3) . ' item lainnya';
            }

            $supplierName = $po->supplier?->name ?? $po->supplier_name ?? 'Vendor';
            $mrText = $mr ? "PO Lapangan #{$mr->request_number}" : "PO #{$po->po_number}";

            $incomingVendorDeliveries->push([
                'id'                 => 'po_' . $po->id,
                'po_id'              => $po->id,
                'po_number'          => $po->po_number,
                'mr_id'              => $mr?->id,
                'mr_number'          => $mr?->request_number,
                'supplier_id'        => $po->supplier_id,
                'supplier_name'      => $supplierName,
                'warehouse_id'       => $wh?->id,
                'warehouse_name'     => $wh?->name,
                'project_name'       => $projectName,
                'is_central'         => (bool) ($wh?->is_central ?? false),
                'items_count'        => $unreceivedItems->count(),
                'items_summary'      => $itemsSummary,
                'label'              => "🚚 {$supplierName} — {$mrText} • {$projectName} [{$itemsSummary}]",
            ]);
        }

        // Tambahkan juga PO Lapangan aktif yang belum memiliki PO Vendor
        foreach ($materialRequests as $mr) {
            $hasLinkedPoInList = $incomingVendorDeliveries->where('mr_id', $mr->id)->isNotEmpty();
            if (!$hasLinkedPoInList) {
                $wh = $mr->toWarehouse;
                $projectName = $wh?->project?->name ?? $wh?->name ?? '-';

                $unreceivedItems = $mr->items->filter(function ($item) {
                    $approved = (float) ($item->qty_approved > 0 ? $item->qty_approved : $item->qty_requested);
                    return ($approved - (float)$item->qty_received) > 0;
                });

                if ($unreceivedItems->isEmpty()) {
                    continue; // Selesai diterima penuh, otomatis hilang dari daftar!
                }

                $itemsSummary = $unreceivedItems->map(function ($it) {
                    $approved = (float) ($it->qty_approved > 0 ? $it->qty_approved : $it->qty_requested);
                    $rem = max(0, $approved - (float)$it->qty_received);
                    return ($it->material?->name ?? $it->tool?->name ?? $it->custom_item_name ?? 'Item') . ' (Sisa ' . format_quantity($rem) . ')';
                })->take(3)->implode(', ');

                $incomingVendorDeliveries->push([
                    'id'                      => 'mr_' . $mr->id,
                    'po_id'                   => null,
                    'po_number'               => null,
                    'mr_id'                   => $mr->id,
                    'mr_number'               => $mr->request_number,
                    'purchase_receipt_id'     => null,
                    'purchase_receipt_number' => null,
                    'supplier_id'             => null,
                    'supplier_name'           => 'Pengadaan Langsung Lapangan',
                    'warehouse_id'            => $wh?->id,
                    'warehouse_name'          => $wh?->name,
                    'project_name'            => $projectName,
                    'is_central'              => (bool) ($wh?->is_central ?? false),
                    'items_count'             => $unreceivedItems->count(),
                    'items_summary'           => $itemsSummary,
                    'label'                   => "📋 Pengadaan Lapangan — PO Lapangan #{$mr->request_number} • {$projectName} [{$itemsSummary}]",
                ]);
            }
        }

        // Nota Pembelian Harian Proyek yang memiliki item Material / Alat belum diterima gudang proyek (terpisah dari PO/MR)
        $dailyReceiptDeliveries = collect();
        $accessibleProjectIds = $warehouses->pluck('project_id')->filter()->unique()->values();
        if ($accessibleProjectIds->isNotEmpty()) {
            $pendingDailyReceipts = \App\Models\PurchaseReceipt::with([
                'project.warehouses',
                'supplier',
                'items' => function ($iq) {
                    $iq->whereRaw("LOWER(COALESCE(item_type, 'material')) IN ('material', 'alat')")
                       ->whereRaw('(quantity - COALESCE(qty_received, 0)) > 0');
                },
            ])
                ->whereIn('project_id', $accessibleProjectIds)
                ->whereHas('items', function ($iq) {
                    $iq->whereRaw("LOWER(COALESCE(item_type, 'material')) IN ('material', 'alat')")
                       ->whereRaw('(quantity - COALESCE(qty_received, 0)) > 0');
                })
                ->latest('receipt_date')
                ->latest('id')
                ->get();

            foreach ($pendingDailyReceipts as $pr) {
                if ($pr->items->isEmpty()) {
                    continue;
                }
                $projWh = $warehouses->firstWhere('project_id', $pr->project_id) ?? $pr->project?->warehouses?->first();
                $noNota = $pr->receipt_number ?: "NOTA-{$pr->id}";
                $supName = $pr->supplier_name ?: ($pr->supplier?->name ?? 'Toko / Pembelian Lapangan');
                $projectName = $pr->project?->name ?? ($pr->project_name ?? 'Proyek');
                $itemsSummary = $pr->items->map(function ($it) {
                    $rem = max(0, (float)$it->quantity - (float)($it->qty_received ?? 0));
                    $nm = $it->item_name ?: ($it->material_name ?: 'Item');
                    return "{$nm} (Sisa " . format_quantity($rem) . ')';
                })->take(3)->implode(', ');

                $dailyReceiptDeliveries->push([
                    'id'                      => $pr->id,
                    'purchase_receipt_id'     => $pr->id,
                    'purchase_receipt_number' => $noNota,
                    'supplier_id'             => $pr->supplier_id,
                    'supplier_name'           => $supName,
                    'warehouse_id'            => $projWh?->id,
                    'warehouse_name'          => $projWh?->name,
                    'project_name'            => $projectName,
                    'items_count'             => $pr->items->count(),
                    'items_summary'           => $itemsSummary,
                    'label'                   => "#{$noNota} — {$supName} • {$projectName} [{$itemsSummary}]",
                ]);
            }
        }

        $selectedMrId = $request->query('material_request_id') ?? $request->query('from_mr_id');
        $selectedPoId = $request->query('purchase_order_id');
        $selectedPurchaseReceiptId = $request->query('purchase_receipt_id');

        $materialCategories = \App\Models\Category::where('type', 'material')->orderBy('name')->get();
        $toolCategories = \App\Models\Category::where('type', 'tool')->orderBy('name')->get();

        $units = \App\Models\Unit::orderBy('name')->get();
        $unitsJson = $units->map(fn($u) => ['id' => $u->id, 'code' => $u->code, 'name' => $u->name, 'is_decimal' => (bool)$u->is_decimal]);

        $existingMaterialGroups = Material::whereNotNull('type')
            ->where('type', '!=', '')
            ->select('category_id', 'type')
            ->distinct()
            ->orderBy('type')
            ->get()
            ->groupBy('category_id')
            ->map(fn($items) => $items->pluck('type')->values());

        $allMaterialGroups = Material::whereNotNull('type')
            ->where('type', '!=', '')
            ->distinct()
            ->orderBy('type')
            ->pluck('type')
            ->values();

        $existingToolGroups = \App\Models\Tool::whereNotNull('type')
            ->where('type', '!=', '')
            ->select('category_id', 'type')
            ->distinct()
            ->orderBy('type')
            ->get()
            ->groupBy('category_id')
            ->map(fn($items) => $items->pluck('type')->values());

        $allToolGroups = \App\Models\Tool::whereNotNull('type')
            ->where('type', '!=', '')
            ->distinct()
            ->orderBy('type')
            ->pluck('type')
            ->values();

        return view('goods-receipts.create', compact(
            'suppliers', 'warehouses', 'materials', 'materialsJson', 'tools', 'toolsJson',
            'purchaseOrders', 'materialRequests', 'inTransitDistributions', 'selectedMrId', 'selectedPoId', 'selectedPurchaseReceiptId',
            'materialCategories', 'toolCategories', 'units', 'unitsJson', 'existingMaterialGroups', 'existingToolGroups',
            'allMaterialGroups', 'allToolGroups', 'incomingVendorDeliveries', 'dailyReceiptDeliveries'
        ));
    }

    // ── AJAX: Ambil Jadwal Kedatangan dari po_delivery_schedules ──────────

    public function getScheduledIncoming(Request $request)
    {
        $this->authorize('create goods receipts');

        $date = $request->query('date', 'all');
        $warehouseId = $request->query('warehouse_id');

        $query = PoDeliverySchedule::with([
            'purchaseOrderItem.purchaseOrder.supplier',
            'purchaseOrderItem.purchaseOrder.deliveryWarehouse',
            'purchaseOrderItem.material.category',
            'purchaseOrderItem.material.unit',
            'purchaseOrderItem.tool.category',
            'warehouse',
        ])
        ->whereIn('status', ['planned', 'partial'])
        ->whereRaw('(planned_qty - received_qty) > 0')
        ->whereHas('purchaseOrderItem.purchaseOrder', function ($q) {
            $q->whereIn('status', ['draft', 'approved', 'sent', 'partial_received']);
        });

        if (!empty($date) && $date !== 'all') {
            $query->whereDate('planned_date', $date);
        }

        if (!empty($warehouseId)) {
            $query->where(function ($q) use ($warehouseId) {
                $q->where('warehouse_id', $warehouseId)
                  ->orWhereHas('purchaseOrderItem.purchaseOrder', fn($poQ) => $poQ->where('delivery_warehouse_id', $warehouseId));
            });
        }

        $schedules = $query->orderBy('planned_date', 'asc')->get();
        $results = [];

        foreach ($schedules as $sch) {
            $poItem = $sch->purchaseOrderItem;
            if (!$poItem) continue;

            $po = $poItem->purchaseOrder;
            $isTool = $poItem->isTool();

            $whId = $sch->warehouse_id ?? $po?->delivery_warehouse_id;
            $whName = $sch->warehouse?->name ?? $po?->deliveryWarehouse?->name;

            $code = $isTool
                ? ($poItem->tool?->code ?? '-')
                : ($poItem->material?->sku ?? $poItem->material?->code ?? 'NON-MASTER');

            $name = $poItem->displayName();
            $categoryName = $isTool
                ? ($poItem->tool?->category?->name ?? 'Alat / Mesin')
                : ($poItem->material?->category?->name ?? 'Material');

            $unit = $poItem->displayUnit();
            $remainingQty = (float) $sch->remaining_qty;

            $results[] = [
                'schedule_id'             => $sch->id,
                'id'                      => $sch->id,
                'purchase_order_id'       => $po?->id,
                'purchase_order_number'   => $po?->po_number,
                'purchase_order_item_id'  => $poItem->id,
                'po_delivery_schedule_id' => $sch->id,
                'item_type'               => $isTool ? 'tool' : 'material',
                'material_id'             => $poItem->material_id,
                'tool_id'                 => $poItem->tool_id,
                'code'                    => $code,
                'name'                    => $name,
                'category_name'           => $categoryName,
                'unit'                    => $unit,
                'stage_reference'         => $sch->stage_label ?? ('Tahap #' . $sch->id),
                'scheduled_date'          => $sch->planned_date ? $sch->planned_date->format('Y-m-d') : '-',
                'quantity'                => $remainingQty,
                'planned_qty'             => (float) $sch->planned_qty,
                'received_qty'            => (float) $sch->received_qty,
                'notes'                   => $sch->notes,
                'warehouse_id'            => $whId,
                'warehouse_name'          => $whName,
                'supplier_id'             => $po?->supplier_id,
                'supplier_name'           => $po?->supplier_name ?? $po?->supplier?->name,
                'is_late'                 => $sch->is_late,
            ];
        }

        return response()->json([
            'date'  => $date,
            'count' => count($results),
            'items' => $results,
        ]);
    }

    // ── AJAX: Load PO Items untuk di-prefill ke form ──────────────────────

    public function getPoItems(PurchaseOrder $purchaseOrder)
    {
        $this->authorize('create goods receipts');

        $purchaseOrder->load([
            'materialRequest.toWarehouse.project',
            'items.material.unit',
            'items.material.category',
            'items.tool.category',
            'items.deliverySchedules',
            'items.materialRequestItem.materialRequest.toWarehouse.project',
            'supplier',
            'deliveryWarehouse.project'
        ]);

        $linkedMr = $purchaseOrder->materialRequest ?? $purchaseOrder->items->pluck('materialRequestItem.materialRequest')->filter()->first();
        $whId = $purchaseOrder->delivery_warehouse_id ?? $linkedMr?->to_warehouse_id;
        $whName = $purchaseOrder->deliveryWarehouse?->name ?? ($linkedMr?->toWarehouse?->project?->name ?? $linkedMr?->toWarehouse?->name);

        $items = $purchaseOrder->items
            ->filter(function ($item) {
                $qtyRemaining = max(0, (float) $item->quantity - (float) $item->received_qty - (float) $item->lost_qty - (float) $item->short_closed_qty);
                return $qtyRemaining > 0;
            })
            ->map(function ($item) use ($purchaseOrder, $linkedMr) {
            $isTool = $item->isTool();
            $mr = $item->materialRequestItem?->materialRequest ?? $linkedMr;
            $qtyRemaining = max(0, (float) $item->quantity - (float) $item->received_qty - (float) $item->lost_qty - (float) $item->short_closed_qty);
            $activeSchedule = $item->deliverySchedules->whereIn('status', ['planned', 'partial'])->sortBy('planned_date')->first();

            return [
                'purchase_order_item_id'   => $item->id,
                'purchase_order_id'        => $purchaseOrder->id,
                'purchase_order_number'    => $purchaseOrder->po_number,
                'supplier_id'              => $purchaseOrder->supplier_id,
                'supplier_name'            => $purchaseOrder->supplier?->name ?? $purchaseOrder->supplier_name,
                'material_request_item_id' => $item->material_request_item_id,
                'po_delivery_schedule_id'  => $activeSchedule?->id,
                'stage_reference'          => $activeSchedule?->stage_label,
                'item_type'                => $isTool ? 'tool' : 'material',
                'material_id'              => $item->material_id,
                'tool_id'                  => $item->tool_id,
                'material_name'            => $item->displayName(),
                'custom_item_name'         => $item->custom_item_name ?? ($item->materialRequestItem?->isCustom() ? $item->materialRequestItem->custom_item_name : null),
                'custom_item_type'         => $item->custom_item_type ?? ($item->materialRequestItem?->isCustom() ? $item->materialRequestItem->custom_item_type : null),
                'custom_item_unit'         => $item->custom_item_unit ?? ($item->materialRequestItem?->isCustom() ? $item->materialRequestItem->custom_item_unit : null),
                'material_code'            => $isTool ? ($item->tool?->code ?? '-') : ($item->material?->sku ?? $item->material?->code ?? 'NON-MASTER'),
                'sku'                      => $isTool ? ($item->tool?->code ?? '') : ($item->material?->sku ?? $item->material?->code ?? ''),
                'category_id'              => $item->material?->category_id ?? $item->tool?->category_id ?? $item->materialRequestItem?->category_id,
                'category_name'            => $item->material?->category?->name ?? $item->tool?->category?->name ?? ($item->materialRequestItem?->displayCategoryName() ?? ($isTool ? 'Alat / Mesin' : 'Material Khusus Proyek')),
                'unit_abbr'                => $item->displayUnit(),
                'qty_ordered'              => (float) $item->quantity,
                'qty_received'             => (float) $item->received_qty,
                'qty_remaining'            => $qtyRemaining,
                'unit_price'               => (float) $item->unit_price,
                'notes'                    => $item->notes,
                'mr_id'                    => $mr?->id,
                'mr_number'                => $mr?->request_number,
                'project_name'             => $mr?->toWarehouse?->project?->name ?? $mr?->toWarehouse?->name,
            ];
        })->values();

        return response()->json([
            'po_id'               => $purchaseOrder->id,
            'po_number'           => $purchaseOrder->po_number,
            'supplier_id'         => $purchaseOrder->supplier_id,
            'supplier_name'       => $purchaseOrder->supplier?->name ?? $purchaseOrder->supplier_name,
            'warehouse_id'        => $whId,
            'warehouse_name'      => $whName,
            'material_request_id' => $linkedMr?->id,
            'mr_number'           => $linkedMr?->request_number,
            'project_name'        => $linkedMr?->toWarehouse?->project?->name ?? $linkedMr?->toWarehouse?->name,
            'items'               => $items,
        ]);
    }

    // ── AJAX: Load Items dari Nota Pembelian Harian (Material / Alat) ─────

    public function getPurchaseReceiptItems(\App\Models\PurchaseReceipt $purchaseReceipt)
    {
        $this->authorize('create goods receipts');

        $purchaseReceipt->load([
            'project.warehouses',
            'supplier',
            'items.material.unit',
            'items.material.category',
        ]);

        $accessibleWarehouses = $this->accessibleWarehouses();
        $projWh = $accessibleWarehouses->firstWhere('project_id', $purchaseReceipt->project_id)
            ?? $purchaseReceipt->project?->warehouses?->first();

        $items = $purchaseReceipt->items
            ->filter(function ($item) {
                $type = strtolower(trim($item->item_type ?? 'material'));
                if (!in_array($type, ['material', 'alat'], true)) {
                    return false;
                }
                $remaining = max(0, (float) $item->quantity - (float) ($item->qty_received ?? 0));
                return $remaining > 0;
            })
            ->map(function ($item) use ($purchaseReceipt) {
                $isTool = strtolower(trim($item->item_type ?? 'material')) === 'alat';
                $remaining = max(0, (float) $item->quantity - (float) ($item->qty_received ?? 0));
                $rawName = $item->item_name ?: ($item->material_name ?: 'Item Nota');

                return [
                    'purchase_receipt_item_id' => $item->id,
                    'purchase_receipt_id'      => $purchaseReceipt->id,
                    'item_type'                => $isTool ? 'tool' : 'material',
                    'material_id'              => $isTool ? null : $item->material_id,
                    'tool_id'                  => null,
                    'material_name'            => $rawName,
                    'custom_item_name'         => $rawName,
                    'custom_item_unit'         => $item->unit_name ?: ($item->material?->unit?->code ?? ($isTool ? 'UNIT' : 'pcs')),
                    'unit_abbr'                => $item->unit_name ?: ($item->material?->unit?->code ?? ($isTool ? 'UNIT' : 'pcs')),
                    'qty_ordered'              => (float) $item->quantity,
                    'qty_received'             => (float) ($item->qty_received ?? 0),
                    'qty_remaining'            => $remaining,
                    'unit_price'               => (float) $item->unit_price,
                    'notes'                    => $item->notes,
                ];
            })->values();

        return response()->json([
            'purchase_receipt_id'     => $purchaseReceipt->id,
            'purchase_receipt_number' => $purchaseReceipt->receipt_number ?: "NOTA-{$purchaseReceipt->id}",
            'supplier_id'             => $purchaseReceipt->supplier_id,
            'supplier_name'           => $purchaseReceipt->supplier_name ?: ($purchaseReceipt->supplier?->name ?? 'Toko / Pembelian Lapangan'),
            'warehouse_id'            => $projWh?->id,
            'warehouse_name'          => $projWh?->name,
            'project_name'            => $purchaseReceipt->project?->name ?? $purchaseReceipt->project_name,
            'items'                   => $items,
        ]);
    }

    // ── AJAX: Load MR Items (PO Lapangan) untuk di-prefill ke form ──────────

    public function getMrItems(Request $request, \App\Models\MaterialRequest $materialRequest)
    {
        $this->authorize('create goods receipts');

        $materialRequest->load([
            'items.material.unit',
            'items.material.category',
            'items.tool.category',
            'items.purchaseOrderItems.purchaseOrder.supplier',
            'items.purchaseOrderItems.purchaseOrder.items.deliverySchedules',
            'items.purchaseOrderItems.deliverySchedules',
            'purchaseOrders.supplier',
            'purchaseOrders.items.deliverySchedules',
            'toWarehouse.project'
        ]);

        $filterPoId = $request->query('purchase_order_id', $request->query('po_id'));

        // Ambil seluruh PO yang terkait dengan MR ini
        $allLinkedPos = $materialRequest->purchaseOrders
            ->merge($materialRequest->items->flatMap->purchaseOrderItems->map->purchaseOrder)
            ->filter()
            ->unique('id')
            ->values();

        $linkedPos = $allLinkedPos->filter(function ($po) use ($filterPoId) {
            // Jika user secara spesifik merequest filterPoId, izinkan PO tersebut tetap diproses
            if (!empty($filterPoId) && $po->id == $filterPoId) {
                return true;
            }
            // Saring keluar PO yang sudah berstatus received, closed, atau cancelled
            if (in_array($po->status, ['received', 'closed', 'cancelled'])) {
                return false;
            }
            // Saring keluar PO yang seluruh itemnya sudah tidak memiliki outstanding
            return $po->items->some(fn($it) => $it->outstanding > 0);
        })->map(function ($po) {
            $unreceivedCount = $po->items->filter(fn($it) => $it->outstanding > 0)->count();
            return [
                'id'               => $po->id,
                'po_number'        => $po->po_number,
                'supplier_id'      => $po->supplier_id,
                'supplier_name'    => $po->supplier?->name ?? $po->supplier_name,
                'status'           => $po->status,
                'item_count'       => $po->items->count(),
                'unreceived_count' => $unreceivedCount,
                'items_summary'    => $po->items->map(fn($it) => $it->displayName())->implode(', '),
            ];
        })->values();

        if (!empty($filterPoId)) {
            // FILTER SPESIFIK PO: Hanya muat item yang masuk dalam Purchase Order yang dipilih!
            $activePo = $allLinkedPos->firstWhere('id', (int) $filterPoId) ?? PurchaseOrder::with(['supplier', 'items.deliverySchedules'])->find($filterPoId);

            if ($activePo) {
                $items = $activePo->items
                    ->filter(function ($poi) {
                        return ((float) $poi->quantity - (float) $poi->received_qty - (float) $poi->lost_qty - (float) $poi->short_closed_qty) > 0;
                    })
                    ->map(function ($poi) use ($activePo, $materialRequest) {
                    $isTool = $poi->isTool();
                    $mrItem = $poi->materialRequestItem;
                    $qtyOrdered = (float) $poi->quantity;
                    $qtyReceived = (float) $poi->received_qty;
                    $qtyRemaining = max(0, $qtyOrdered - $qtyReceived - (float) $poi->lost_qty - (float) $poi->short_closed_qty);
                    $activeSchedule = $poi->deliverySchedules->whereIn('status', ['planned', 'partial'])->sortBy('planned_date')->first();

                    return [
                        'item_type'                => $isTool ? 'tool' : 'material',
                        'material_request_item_id' => $mrItem?->id ?? $poi->material_request_item_id,
                        'purchase_order_item_id'   => $poi->id,
                        'purchase_order_id'        => $activePo->id,
                        'purchase_order_number'    => $activePo->po_number,
                        'supplier_id'              => $activePo->supplier_id,
                        'supplier_name'            => $activePo->supplier?->name ?? $activePo->supplier_name,
                        'po_delivery_schedule_id'  => $activeSchedule?->id,
                        'stage_reference'          => $activeSchedule?->stage_label,
                        'material_id'              => $poi->material_id ?? $mrItem?->material_id,
                        'tool_id'                  => $poi->tool_id ?? $mrItem?->tool_id,
                        'material_name'            => $poi->displayName(),
                        'custom_item_name'         => $poi->custom_item_name ?? ($mrItem?->isCustom() ? $mrItem->custom_item_name : null),
                        'custom_item_type'         => $poi->custom_item_type ?? ($mrItem?->isCustom() ? $mrItem->custom_item_type : null),
                        'custom_item_unit'         => $poi->custom_item_unit ?? ($mrItem?->isCustom() ? $mrItem->custom_item_unit : null),
                        'material_code'            => $isTool ? ($poi->tool?->code ?? '-') : ($poi->material?->sku ?? $poi->material?->code ?? 'NON-MASTER'),
                        'sku'                      => $isTool ? ($poi->tool?->code ?? '') : ($poi->material?->sku ?? $poi->material?->code ?? ''),
                        'category_id'              => $poi->material?->category_id ?? $poi->tool?->category_id ?? $mrItem?->category_id,
                        'category_name'            => $poi->material?->category?->name ?? $poi->tool?->category?->name ?? ($mrItem?->displayCategoryName() ?? ($isTool ? 'Alat / Mesin' : 'Material Khusus Proyek')),
                        'unit_abbr'                => $poi->displayUnit(),
                        'qty_ordered'              => $qtyOrdered,
                        'qty_received'             => $qtyReceived,
                        'qty_remaining'            => $qtyRemaining,
                        'unit_price'               => (float) $poi->unit_price,
                        'mr_id'                    => $materialRequest->id,
                        'mr_number'                => $materialRequest->request_number,
                    ];
                })->values();

                return response()->json([
                    'material_request_id' => $materialRequest->id,
                    'mr_number'           => $materialRequest->request_number,
                    'warehouse_id'        => $materialRequest->to_warehouse_id,
                    'warehouse_name'      => $materialRequest->toWarehouse?->project?->name ?? $materialRequest->toWarehouse?->name,
                    'purchase_order_id'   => $activePo->id,
                    'supplier_id'         => $activePo->supplier_id,
                    'supplier_name'       => $activePo->supplier?->name ?? $activePo->supplier_name,
                    'purchase_orders'     => $linkedPos,
                    'items'               => $items,
                ]);
            }
        }

        // Default: Muat semua item dari MR yang masih memiliki sisa penerimaan
        $items = $materialRequest->items
            ->filter(function ($item) {
                $approved = (float) ($item->qty_approved > 0 ? $item->qty_approved : $item->qty_requested);
                $received = (float) $item->qty_received;
                return ($approved - $received) > 0;
            })
            ->map(function ($item) use ($materialRequest) {
            $isTool = $item->tool_id !== null || ($item->item_type ?? '') === 'tool';
            $approved = (float) ($item->qty_approved > 0 ? $item->qty_approved : $item->qty_requested);
            $received = (float) $item->qty_received;
            $remaining = max(0, $approved - $received);
            $linkedPoi = $item->purchaseOrderItems->first();
            $poiPo = $linkedPoi?->purchaseOrder;
            $activeSchedule = $linkedPoi?->deliverySchedules->whereIn('status', ['planned', 'partial'])->sortBy('planned_date')->first();

            return [
                'item_type'                => $isTool ? 'tool' : 'material',
                'material_request_item_id' => $item->id,
                'purchase_order_item_id'   => $linkedPoi?->id,
                'purchase_order_id'        => $poiPo?->id,
                'purchase_order_number'    => $poiPo?->po_number,
                'supplier_id'              => $poiPo?->supplier_id,
                'supplier_name'            => $poiPo?->supplier?->name ?? $poiPo?->supplier_name,
                'po_delivery_schedule_id'  => $activeSchedule?->id,
                'stage_reference'          => $activeSchedule?->stage_label,
                'material_id'              => $item->material_id,
                'tool_id'                  => $item->tool_id,
                'material_name'            => $item->displayName(),
                'custom_item_name'         => $item->isCustom() ? $item->custom_item_name : null,
                'custom_item_type'         => $item->isCustom() ? $item->custom_item_type : null,
                'custom_item_unit'         => $item->isCustom() ? $item->custom_item_unit : null,
                'material_code'            => $isTool ? ($item->tool?->code ?? '-') : ($item->material?->sku ?? $item->material?->code ?? 'NON-MASTER'),
                'sku'                      => $isTool ? ($item->tool?->code ?? '') : ($item->material?->sku ?? $item->material?->code ?? ''),
                'category_id'              => $item->material?->category_id ?? $item->tool?->category_id ?? $item->category_id,
                'category_name'            => $item->displayCategoryName(),
                'unit_abbr'                => $item->displayUnit(),
                'qty_ordered'              => $approved,
                'qty_received'             => $received,
                'qty_remaining'            => $remaining,
                'unit_price'               => (float) ($linkedPoi?->unit_price ?? 0),
                'mr_id'                    => $materialRequest->id,
                'mr_number'                => $materialRequest->request_number,
            ];
        })->values();

        $firstPo = $linkedPos->first();
        $isSinglePo = ($linkedPos->count() === 1);

        return response()->json([
            'material_request_id' => $materialRequest->id,
            'mr_number'           => $materialRequest->request_number,
            'warehouse_id'        => $materialRequest->to_warehouse_id,
            'warehouse_name'      => $materialRequest->toWarehouse?->project?->name ?? $materialRequest->toWarehouse?->name,
            'purchase_order_id'   => $isSinglePo ? ($firstPo['id'] ?? null) : null,
            'supplier_id'         => $isSinglePo ? ($firstPo['supplier_id'] ?? null) : null,
            'supplier_name'       => $isSinglePo ? ($firstPo['supplier_name'] ?? null) : null,
            'purchase_orders'     => $linkedPos,
            'items'               => $items,
        ]);
    }

    // ── Store ─────────────────────────────────────────────────────────────

    public function store(Request $request)
    {
        $this->authorize('create goods receipts');

        // Auto-register custom items or direct entry items if material_id / tool_id is not yet created
        if ($request->has('items') && is_array($request->items)) {
            $items = $request->items;
            foreach ($items as $k => $v) {
                // Ensure quantity / qty_received interoperability
                $qty = $v['quantity'] ?? ($v['qty_received'] ?? null);
                if ($qty !== null) {
                    $items[$k]['quantity'] = (float) $qty;
                    $items[$k]['qty_received'] = (float) $qty;
                }
                $expectedOrderQty = $this->resolveExpectedOrderQty($v);
                if ($expectedOrderQty !== null) {
                    $items[$k]['qty_shipped'] = $expectedOrderQty;
                } elseif ((!isset($items[$k]['qty_shipped']) || $items[$k]['qty_shipped'] === '' || $items[$k]['qty_shipped'] === null) && $qty !== null) {
                    $items[$k]['qty_shipped'] = (float) $qty;
                }
                $shippedVal = isset($items[$k]['qty_shipped']) ? (float) $items[$k]['qty_shipped'] : (float) ($qty ?? 0);
                $receivedVal = (float) ($qty ?? 0);
                $items[$k]['qty_shipped'] = $shippedVal;
                $items[$k]['qty_missing'] = max(0, $shippedVal - $receivedVal);
                if ($items[$k]['qty_missing'] > 0) {
                    $action = $items[$k]['missing_action'] ?? null;
                    $items[$k]['missing_action'] = (empty($action) || $action === 'none') ? 'pending' : $action;
                } else {
                    $items[$k]['missing_action'] = null;
                }

                $isTool = ($v['item_type'] ?? '') === 'tool' || !empty($v['tool_id']);

                if (empty($v['material_id']) && empty($v['tool_id'])) {
                    $directName = trim($v['name'] ?? ($v['custom_item_name'] ?? ''));
                    if (!empty($directName)) {
                        $catParam = !empty($v['category_name']) ? trim($v['category_name']) : (!empty($v['category_id']) ? $v['category_id'] : null);
                        $spec  = $v['specification'] ?? ($v['size'] ?? null);
                        $typeName = !empty($v['custom_type']) ? $v['custom_type'] : ($v['type'] ?? null);
                        $customSku = !empty($v['custom_sku']) ? trim($v['custom_sku']) : null;

                        if ($isTool) {
                            $tool = \App\Models\Tool::autoRegisterCustom(
                                $directName,
                                $catParam,
                                $typeName,
                                $v['brand'] ?? null,
                                $spec,
                                $customSku
                            );
                            $items[$k]['tool_id'] = $tool->id;
                            $items[$k]['category_id'] = $tool->category_id;
                            $items[$k]['item_type'] = 'tool';
                            if (!empty($v['purchase_order_item_id'])) {
                                $poItem = \App\Models\PurchaseOrderItem::find($v['purchase_order_item_id']);
                                $poItem?->update(['tool_id' => $tool->id]);
                                $poItem?->materialRequestItem?->update(['tool_id' => $tool->id]);
                            }
                            if (!empty($v['material_request_item_id'])) {
                                \App\Models\MaterialRequestItem::find($v['material_request_item_id'])?->update(['tool_id' => $tool->id]);
                            }
                        } else {
                            $unit = $v['custom_unit'] ?? ($v['unit'] ?? 'unit');
                            $mat = Material::autoRegisterCustom(
                                $directName,
                                $unit,
                                $catParam,
                                $typeName,
                                $v['brand'] ?? null,
                                $spec,
                                $customSku
                            );
                            $items[$k]['material_id'] = $mat->id;
                            $items[$k]['category_id'] = $mat->category_id;
                            $items[$k]['item_type'] = 'material';
                            if (!empty($v['purchase_order_item_id'])) {
                                $poItem = \App\Models\PurchaseOrderItem::find($v['purchase_order_item_id']);
                                $poItem?->update(['material_id' => $mat->id]);
                                $poItem?->materialRequestItem?->update(['material_id' => $mat->id]);
                            }
                            if (!empty($v['material_request_item_id'])) {
                                \App\Models\MaterialRequestItem::find($v['material_request_item_id'])?->update(['material_id' => $mat->id]);
                            }
                        }
                    } elseif (!empty($v['purchase_order_item_id'])) {
                        $poItem = \App\Models\PurchaseOrderItem::find($v['purchase_order_item_id']);
                        if ($poItem && !empty($poItem->custom_item_name)) {
                            $mrItem = $poItem->materialRequestItem;
                            $catId  = !empty($v['category_id']) ? (int) $v['category_id'] : ($mrItem?->category_id ?? null);
                            $spec   = $mrItem?->specification ?: ($v['specification'] ?? null);
                            $typeName = !empty($v['custom_type']) ? $v['custom_type'] : ($mrItem?->custom_item_type ?: ($poItem->custom_item_type ?? ($v['type'] ?? null)));
                            $customSku = !empty($v['custom_sku']) ? trim($v['custom_sku']) : null;
                            $mat    = Material::autoRegisterCustom(
                                $poItem->custom_item_name,
                                $poItem->custom_item_unit ?? $poItem->unit,
                                $catId,
                                $typeName,
                                $v['brand'] ?? null,
                                $spec,
                                $customSku
                            );
                            $items[$k]['material_id'] = $mat->id;
                            $poItem->update(['material_id' => $mat->id]);
                            if ($poItem->material_request_item_id) {
                                $poItem->materialRequestItem?->update(['material_id' => $mat->id]);
                            }
                        }
                    } elseif (!empty($v['material_request_item_id'])) {
                        $mrItem = \App\Models\MaterialRequestItem::find($v['material_request_item_id']);
                        if ($mrItem && !empty($mrItem->custom_item_name)) {
                            $catId = !empty($v['category_id']) ? (int) $v['category_id'] : ($mrItem->category_id ?? null);
                            $spec  = $mrItem->specification ?: ($v['specification'] ?? null);
                            $typeName = !empty($v['custom_type']) ? $v['custom_type'] : ($mrItem->custom_item_type ?: ($v['type'] ?? null));
                            $customSku = !empty($v['custom_sku']) ? trim($v['custom_sku']) : null;
                            $mat   = Material::autoRegisterCustom(
                                $mrItem->custom_item_name,
                                $mrItem->custom_item_unit ?? 'unit',
                                $catId,
                                $typeName,
                                $v['brand'] ?? null,
                                $spec,
                                $customSku
                            );
                            $items[$k]['material_id'] = $mat->id;
                            $mrItem->update(['material_id' => $mat->id]);
                        }
                    }
                }
            }
            $request->merge(['items' => $items]);
        }

        // Fallback warehouse_id jika dari PO atau PO Lapangan, atau dari gudang yang dapat diakses user
        if (!$request->filled('warehouse_id')) {
            $accessible = $this->accessibleWarehouses();
            if ($accessible->count() === 1) {
                $request->merge(['warehouse_id' => $accessible->first()->id]);
            } elseif (session()->has('active_warehouse_id') && $accessible->pluck('id')->contains(session('active_warehouse_id'))) {
                $request->merge(['warehouse_id' => session('active_warehouse_id')]);
            } elseif ($request->filled('purchase_order_id')) {
                $po = PurchaseOrder::find($request->purchase_order_id);
                if ($po?->delivery_warehouse_id) {
                    $request->merge(['warehouse_id' => $po->delivery_warehouse_id]);
                }
            } elseif ($request->filled('material_request_id')) {
                $mr = \App\Models\MaterialRequest::find($request->material_request_id);
                if ($mr?->to_warehouse_id) {
                    $request->merge(['warehouse_id' => $mr->to_warehouse_id]);
                }
            }
        }

        // Auto-fill purchase_order_id jika material_request_id ada tetapi purchase_order_id belum terisi
        if (!$request->filled('purchase_order_id') && $request->filled('material_request_id')) {
            $linkedMr = \App\Models\MaterialRequest::with('purchaseOrders')->find($request->material_request_id);
            if ($linkedMr && $linkedMr->purchaseOrders->isNotEmpty()) {
                $request->merge(['purchase_order_id' => $linkedMr->purchaseOrders->first()->id]);
            }
        }

        // Auto-fill purchase_order_id jika material_request_id ada tetapi purchase_order_id belum terisi
        if (!$request->filled('purchase_order_id') && $request->filled('material_request_id')) {
            $linkedMr = \App\Models\MaterialRequest::with('purchaseOrders')->find($request->material_request_id);
            if ($linkedMr && $linkedMr->purchaseOrders->isNotEmpty()) {
                $request->merge(['purchase_order_id' => $linkedMr->purchaseOrders->first()->id]);
            }
        }

        // Tentukan apakah supplier dari list atau ketik bebas
        $supplierIdRaw = $request->input('supplier_id');
        $cleanedSupplierName = preg_replace('/\s+/', ' ', trim($request->input('supplier_name', '')));
        $isSupplierFromList = !empty($supplierIdRaw) && is_numeric($supplierIdRaw);

        // Jika tidak pilih dari list tapi ada nama ketik
        if (!$isSupplierFromList && !empty($cleanedSupplierName)) {
            // Cari atau buat supplier baru secara case-insensitive
            $supplier = \App\Models\Supplier::whereRaw('LOWER(name) = ?', [mb_strtolower($cleanedSupplierName)])->first();
            if (!$supplier) {
                $supplier = \App\Models\Supplier::create([
                    'name'    => $cleanedSupplierName,
                    'phone'   => null,
                    'address' => null,
                ]);
            }
            $request->merge(['supplier_id' => $supplier->id]);
        }

        $validated = $request->validate([
            'purchase_order_id'              => 'nullable|exists:purchase_orders,id',
            'material_request_id'            => 'nullable|exists:material_requests,id',
            'purchase_receipt_id'            => 'nullable|exists:purchase_receipts,id',
            'supplier_id'                    => 'required|exists:suppliers,id',
            'supplier_name'                  => 'nullable|string|max:255',
            'warehouse_id'                   => 'required|exists:warehouses,id',
            'received_at'                    => 'required|date',
            'received_by_name'               => 'nullable|string|max:150',
            'invoice_number'                 => 'nullable|string|max:100',
            'notes'                          => 'nullable|string|max:2000',
            'items'                          => 'required|array|min:1',
            'items.*.item_type'              => 'nullable|in:material,tool',
            'items.*.name'                   => 'nullable|string|max:255',
            'items.*.size'                   => 'nullable|string|max:100',
            'items.*.type'                   => 'nullable|string|max:100',
            'items.*.custom_unit'            => 'nullable|string|max:50',
            'items.*.brand'                  => 'nullable|string|max:100',
            'items.*.material_id'            => 'nullable|required_without_all:items.*.tool_id,items.*.purchase_order_item_id,items.*.material_request_item_id|exists:materials,id',
            'items.*.tool_id'                => 'nullable|required_without_all:items.*.material_id,items.*.purchase_order_item_id,items.*.material_request_item_id|exists:tools,id',
            'items.*.custom_sku'             => 'nullable|string|max:50',
            'items.*.category_id'            => 'nullable',
            'items.*.category_name'          => 'nullable|string|max:100',
            'items.*.custom_type'            => 'nullable|string|max:100',
            'items.*.stage_reference'        => 'nullable|string|max:100',
            'items.*.condition'              => 'nullable|in:good,damaged,reject',
            'items.*.purchase_order_item_id' => 'nullable|exists:purchase_order_items,id',
            'items.*.material_request_item_id'=> 'nullable|exists:material_request_items,id',
            'items.*.purchase_receipt_item_id'=> 'nullable|exists:purchase_receipt_items,id',
            'items.*.po_delivery_schedule_id'=> 'nullable|exists:po_delivery_schedules,id',
            'items.*.quantity'               => 'required|numeric|min:0.01',
            'items.*.qty_shipped'            => 'nullable|numeric|min:0',
            'items.*.qty_missing'            => 'nullable|numeric|min:0',
            'items.*.missing_action'         => 'nullable|in:lost,pending,none',
            'items.*.qty_damaged'            => 'nullable|numeric|min:0',
            'items.*.unit_price'             => 'nullable|numeric|min:0',
            'items.*.notes'                  => 'nullable|string|max:500',
        ]);

        $accessibleWarehouseIds = $this->accessibleWarehouses()->pluck('id');
        if (!$accessibleWarehouseIds->contains($request->warehouse_id)) {
            return back()->withInput()->with('error', 'Anda tidak memiliki hak akses untuk mencatat penerimaan di gudang ini.');
        }

        // Validasi T14: qty alat selalu bilangan bulat di GR
        foreach ($request->input('items', []) as $idx => $item) {
            $isTool = ($item['item_type'] ?? '') === 'tool' || !empty($item['tool_id']);
            if (!$isTool && !empty($item['purchase_order_item_id'])) {
                $poi = \App\Models\PurchaseOrderItem::find($item['purchase_order_item_id']);
                if ($poi && $poi->isTool()) {
                    $isTool = true;
                }
            }

            if ($isTool) {
                $qty = $item['quantity'] ?? null;
                $shipped = $item['qty_shipped'] ?? null;
                $damaged = $item['qty_damaged'] ?? null;
                if (!is_null($qty) && fmod((float)$qty, 1) != 0) {
                    return back()->withInput()->withErrors(["items.{$idx}.quantity" => "Kuantitas alat harus berupa bilangan bulat."]);
                }
                if (!is_null($shipped) && fmod((float)$shipped, 1) != 0) {
                    return back()->withInput()->withErrors(["items.{$idx}.qty_shipped" => "Kuantitas alat yang dikirim harus berupa bilangan bulat."]);
                }
                if (!is_null($damaged) && fmod((float)$damaged, 1) != 0) {
                    return back()->withInput()->withErrors(["items.{$idx}.qty_damaged" => "Kuantitas alat rusak harus berupa bilangan bulat."]);
                }
            }
        }

        // Simpan nama supplier dan penerima ke validated
        $validated['supplier_name'] = $cleanedSupplierName ?: (\App\Models\Supplier::find($validated['supplier_id'])?->name);
        $validated['received_by_name'] = trim($request->input('received_by_name', '')) ?: null;

        $receipt = $this->service->create($validated, auth()->id());

        return redirect()->route('goods-receipts.show', $receipt)
            ->with('success', "Penerimaan barang #{$receipt->receipt_number} berhasil disimpan sebagai draft.");
    }

    // ── Show ──────────────────────────────────────────────────────────────

    public function show(GoodsReceipt $goodsReceipt)
    {
        $this->authorize('view goods receipts');
        $goodsReceipt->load([
            'supplier', 'warehouse', 'creator', 'receivedBy',
            'confirmedBy', 'purchaseOrder', 'materialRequest.toWarehouse.project',
            'purchaseReceipt.project',
            'items.material.unit', 'items.material.category',
            'items.tool.category', 'items.materialRequestItem', 'items.purchaseReceiptItem',
        ]);

        return view('goods-receipts.show', compact('goodsReceipt'));
    }

    // ── Edit (Draft Only) ─────────────────────────────────────────────────

    public function edit(GoodsReceipt $goodsReceipt, Request $request)
    {
        $this->authorize('create goods receipts');

        if ($goodsReceipt->status !== 'draft') {
            return redirect()->route('goods-receipts.show', $goodsReceipt)
                ->with('error', 'Hanya penerimaan barang berstatus Draft yang dapat diubah.');
        }

        $goodsReceipt->load([
            'supplier', 'warehouse', 'purchaseOrder', 'materialRequest',
            'items.material.unit', 'items.material.category',
            'items.tool.category', 'items.purchaseOrderItem',
            'items.materialRequestItem',
        ]);

        $user       = auth()->user();
        $suppliers  = Supplier::orderBy('name')->get();
        $warehouses = $this->accessibleWarehouses();
        $accessibleWarehouseIds = $warehouses->pluck('id');

        // Referensi material difilter khusus inventori gudang akun/user sendiri
        $matQuery = Material::with(['unit', 'category', 'supplier', 'inventories.warehouse']);
        if (!$user->hasAnyRole(['Owner', 'Super Admin']) || $accessibleWarehouseIds->isNotEmpty()) {
            $matQuery->whereHas('inventories', fn($q) => $q->whereIn('warehouse_id', $accessibleWarehouseIds));
        }
        $materials = $matQuery->orderBy('name')->get();

        $materialsJson = $materials->map(function ($m) {
            $dyn = $m->getDynamicIncomingStages();
            $stages = $dyn->isNotEmpty() ? $dyn : collect($m->incoming_stages ?? []);
            $planned = $stages->where('status', 'planned')->values();
            $supplierName = $m->supplier_name ?: ($m->supplier?->name);
            $firstInv = $m->inventories->first();
            $warehouseIds = $m->inventories->pluck('warehouse_id')->unique()->values()->all();
            return [
                'id'              => $m->id,
                'code'            => $m->sku ?? $m->code,
                'sku'             => $m->sku ?? $m->code,
                'name'            => $m->name,
                'brand'           => $m->brand,
                'type'            => $m->type,
                'size'            => $m->size,
                'category_id'     => $m->category_id,
                'category_name'   => $m->category?->name ?? 'Lainnya',
                'abbr'            => $m->unit?->abbreviation ?? $m->unit?->name ?? 'Unit',
                'price'           => $m->unit_price ?? 0,
                'supplier_id'     => $m->supplier_id ?? null,
                'supplier_name'   => $supplierName,
                'warehouse_id'    => $firstInv?->warehouse_id,
                'warehouse_name'  => $firstInv?->warehouse?->name,
                'warehouse_ids'   => $warehouseIds,
                'incoming_stages' => $stages->toArray(),
                'planned_stages'  => $planned->toArray(),
                'has_stages'      => $stages->isNotEmpty(),
            ];
        });

        // Referensi alat difilter khusus inventori gudang akun/user sendiri
        $toolsQuery = \App\Models\Tool::with(['category', 'currentWarehouse', 'inventories.warehouse'])->where('is_active', true);
        if (!$user->hasAnyRole(['Owner', 'Super Admin']) || $accessibleWarehouseIds->isNotEmpty()) {
            $toolsQuery->where(function ($tq) use ($accessibleWarehouseIds) {
                $tq->whereIn('current_warehouse_id', $accessibleWarehouseIds)
                   ->orWhereHas('inventories', fn($iq) => $iq->whereIn('warehouse_id', $accessibleWarehouseIds));
            });
        }
        $tools = $toolsQuery->orderBy('name')->get();

        $toolsJson = $tools->map(function ($t) {
            $dyn = $t->getDynamicIncomingStages();
            $stages = $dyn->isNotEmpty() ? $dyn : collect($t->incoming_stages ?? []);
            $planned = $stages->where('status', 'planned')->values();
            $whId = $t->current_warehouse_id ?? $t->inventories->first()?->warehouse_id;
            $whName = $t->currentWarehouse?->name ?? $t->inventories->first()?->warehouse?->name;
            $whIds = array_values(array_filter(array_unique(array_merge([$t->current_warehouse_id], $t->inventories->pluck('warehouse_id')->all()))));
            return [
                'id'              => $t->id,
                'code'            => $t->code,
                'sku'             => $t->code,
                'name'            => $t->name,
                'brand'           => $t->brand,
                'type'            => $t->type,
                'size'            => $t->size,
                'category_id'     => $t->category_id,
                'category_name'   => $t->category?->name ?? 'Alat / Mesin',
                'abbr'            => 'Unit',
                'price'           => 0,
                'warehouse_id'    => $whId,
                'warehouse_name'  => $whName,
                'warehouse_ids'   => $whIds,
                'incoming_stages' => $stages->toArray(),
                'planned_stages'  => $planned->toArray(),
                'has_stages'      => $stages->isNotEmpty(),
            ];
        });

        $poQuery = PurchaseOrder::with([
            'supplier',
            'deliveryWarehouse.project',
            'items.material',
            'items.tool',
            'items.materialRequestItem.materialRequest.toWarehouse.project'
        ])->whereIn('status', ['draft', 'approved', 'sent', 'partial_received']);

        if (!$user->hasAnyRole(['Owner', 'Admin Pusat', 'Admin Logistik Pusat', 'Admin Pengadaan'])) {
            $poQuery->where(function ($sub) use ($accessibleWarehouseIds) {
                $sub->whereIn('delivery_warehouse_id', $accessibleWarehouseIds)
                    ->orWhereHas('items.materialRequestItem.materialRequest', fn($mrQ) => $mrQ->whereIn('to_warehouse_id', $accessibleWarehouseIds))
                    ->orWhereHas('materialRequest', fn($mrQ) => $mrQ->whereIn('to_warehouse_id', $accessibleWarehouseIds));
            });
        }

        // Pastikan PO yang sedang di-link ke GR ini tetap muncul di daftar (meski statusnya sudah received)
        if ($goodsReceipt->purchase_order_id) {
            $poQuery->orWhere('id', $goodsReceipt->purchase_order_id);
        }

        $purchaseOrders = $poQuery->orderBy('po_number')->get();

        $mrQuery = \App\Models\MaterialRequest::with([
            'toWarehouse.project',
            'requestedBy',
            'purchaseOrders',
            'items.purchaseOrderItems.purchaseOrder',
            'distributions' => fn($dq) => $dq->where('status', 'in_transit')
        ])->whereIn('status', ['approved', 'partially_fulfilled']);

        if (!$user->hasAnyRole(['Owner', 'Admin Pusat', 'Admin Logistik Pusat', 'Admin Pengadaan'])) {
            $mrQuery->whereIn('to_warehouse_id', $accessibleWarehouseIds);
        }

        $materialRequests = $mrQuery->latest()->get();

        // Bangun daftar kiriman vendor (1-Click Vendor Delivery) untuk edit
        $incomingVendorDeliveries = collect();

        foreach ($purchaseOrders as $po) {
            $mr = $po->materialRequest ?? $po->items->map(fn($it) => $it->materialRequestItem?->materialRequest)->filter()->unique('id')->first();
            $wh = $po->deliveryWarehouse ?? $mr?->toWarehouse;
            $projectName = $wh?->project?->name ?? $wh?->name ?? 'Gudang';

            $itemsSummary = $po->items->map(fn($it) => $it->displayName())->take(3)->implode(', ');
            $supplierName = $po->supplier?->name ?? $po->supplier_name ?? 'Vendor';
            $mrText = $mr ? "PO Lapangan #{$mr->request_number}" : "PO #{$po->po_number}";

            $incomingVendorDeliveries->push([
                'id'                 => 'po_' . $po->id,
                'po_id'              => $po->id,
                'po_number'          => $po->po_number,
                'mr_id'              => $mr?->id,
                'mr_number'          => $mr?->request_number,
                'supplier_id'        => $po->supplier_id,
                'supplier_name'      => $supplierName,
                'warehouse_id'       => $wh?->id,
                'warehouse_name'     => $wh?->name,
                'project_name'       => $projectName,
                'is_central'         => (bool) ($wh?->is_central ?? false),
                'items_count'        => $po->items->count(),
                'items_summary'      => $itemsSummary,
                'label'              => "🚚 {$supplierName} — {$mrText} • {$projectName} [{$itemsSummary}]",
            ]);
        }

        foreach ($materialRequests as $mr) {
            $hasLinkedPoInList = $incomingVendorDeliveries->where('mr_id', $mr->id)->isNotEmpty();
            if (!$hasLinkedPoInList) {
                $wh = $mr->toWarehouse;
                $projectName = $wh?->project?->name ?? $wh?->name ?? '-';
                $itemsSummary = $mr->items->map(fn($it) => $it->displayName())->take(3)->implode(', ');

                $incomingVendorDeliveries->push([
                    'id'                 => 'mr_' . $mr->id,
                    'po_id'              => null,
                    'po_number'          => null,
                    'mr_id'              => $mr->id,
                    'mr_number'          => $mr->request_number,
                    'supplier_id'        => null,
                    'supplier_name'      => 'Pengadaan Langsung Lapangan',
                    'warehouse_id'       => $wh?->id,
                    'warehouse_name'     => $wh?->name,
                    'project_name'       => $projectName,
                    'is_central'         => (bool) ($wh?->is_central ?? false),
                    'items_count'        => $mr->items->count(),
                    'items_summary'      => $itemsSummary,
                    'label'              => "📋 Pengadaan Lapangan — PO Lapangan #{$mr->request_number} • {$projectName} [{$itemsSummary}]",
                ]);
            }
        }

        $existingItemsJson = $goodsReceipt->items->map(function ($item) {
            $isTool = $item->isTool();
            $poQtyRemaining = $this->resolveExpectedOrderQty([
                'purchase_order_item_id'   => $item->purchase_order_item_id,
                'material_request_item_id' => $item->material_request_item_id,
            ]);
            return [
                'item_type'                => $isTool ? 'tool' : 'material',
                'material_id'              => $item->material_id,
                'tool_id'                  => $item->tool_id,
                'purchase_order_item_id'   => $item->purchase_order_item_id,
                'material_request_item_id' => $item->material_request_item_id,
                'po_delivery_schedule_id'  => $item->po_delivery_schedule_id,
                'stage_reference'          => $item->stage_reference,
                'name'                     => $item->item_name,
                'code'                     => $item->item_code,
                'abbr'                     => $item->item_unit,
                'category_id'              => $isTool ? $item->tool?->category_id : $item->material?->category_id,
                'category_name'            => $isTool ? ($item->tool?->category?->name ?? 'Alat / Mesin') : ($item->material?->category?->name ?? 'Material'),
                'brand'                    => $isTool ? ($item->tool?->brand ?? '') : ($item->material?->brand ?? ''),
                'size'                     => $isTool ? ($item->tool?->size ?? '') : ($item->material?->size ?? ''),
                'type'                     => $isTool ? ($item->tool?->type ?? '') : ($item->material?->type ?? ''),
                'po_qty_remaining'         => $poQtyRemaining,
                'qty_shipped'              => $poQtyRemaining ?? (float) $item->qty_shipped,
                'qty_received'             => (float) $item->qty_received,
                'quantity'                 => (float) $item->qty_received,
                'qty_missing'              => (float) $item->qty_missing,
                'missing_action'           => $item->missing_action ?? ($item->qty_missing > 0 ? 'pending' : 'none'),
                'qty_damaged'              => (float) $item->qty_damaged,
                'unit_price'               => (float) $item->unit_price,
                'notes'                    => $item->notes,
                'condition'                => $item->condition ?? 'good',
            ];
        });

        $selectedMrId = $goodsReceipt->material_request_id;
        $selectedPoId = $goodsReceipt->purchase_order_id;
        $inTransitDistributions = collect();

        $materialCategories = \App\Models\Category::where('type', 'material')->orderBy('name')->get();
        $toolCategories = \App\Models\Category::where('type', 'tool')->orderBy('name')->get();

        $units = \App\Models\Unit::orderBy('name')->get();
        $unitsJson = $units->map(fn($u) => ['id' => $u->id, 'code' => $u->code, 'name' => $u->name, 'is_decimal' => (bool)$u->is_decimal]);

        $existingMaterialGroups = Material::whereNotNull('type')
            ->where('type', '!=', '')
            ->select('category_id', 'type')
            ->distinct()
            ->orderBy('type')
            ->get()
            ->groupBy('category_id')
            ->map(fn($items) => $items->pluck('type')->values());

        $allMaterialGroups = Material::whereNotNull('type')
            ->where('type', '!=', '')
            ->distinct()
            ->orderBy('type')
            ->pluck('type')
            ->values();

        $existingToolGroups = \App\Models\Tool::whereNotNull('type')
            ->where('type', '!=', '')
            ->select('category_id', 'type')
            ->distinct()
            ->orderBy('type')
            ->get()
            ->groupBy('category_id')
            ->map(fn($items) => $items->pluck('type')->values());

        $allToolGroups = \App\Models\Tool::whereNotNull('type')
            ->where('type', '!=', '')
            ->distinct()
            ->orderBy('type')
            ->pluck('type')
            ->values();

        return view('goods-receipts.edit', compact(
            'goodsReceipt', 'suppliers', 'warehouses', 'materials', 'materialsJson',
            'tools', 'toolsJson', 'purchaseOrders', 'materialRequests', 'inTransitDistributions',
            'selectedMrId', 'selectedPoId', 'existingItemsJson', 'materialCategories', 'toolCategories',
            'units', 'unitsJson', 'existingMaterialGroups', 'existingToolGroups', 'allMaterialGroups', 'allToolGroups',
            'incomingVendorDeliveries'
        ));
    }

    // ── Update (Draft Only) ───────────────────────────────────────────────

    public function update(Request $request, GoodsReceipt $goodsReceipt)
    {
        $this->authorize('create goods receipts');

        if ($goodsReceipt->status !== 'draft') {
            return back()->with('error', 'Hanya penerimaan barang berstatus Draft yang dapat diubah.');
        }

        // Resolve supplier
        $supplierIdRaw = $request->input('supplier_id');
        $cleanedSupplierName = preg_replace('/\s+/', ' ', trim($request->input('supplier_name', '')));
        $isSupplierFromList = !empty($supplierIdRaw) && is_numeric($supplierIdRaw);

        if (!$isSupplierFromList && !empty($cleanedSupplierName)) {
            $supplier = \App\Models\Supplier::whereRaw('LOWER(name) = ?', [mb_strtolower($cleanedSupplierName)])->first();
            if (!$supplier) {
                $supplier = \App\Models\Supplier::create([
                    'name'    => $cleanedSupplierName,
                    'phone'   => null,
                    'address' => null,
                ]);
            }
            $request->merge(['supplier_id' => $supplier->id]);
        }

        // Fallback warehouse
        if (!$request->filled('warehouse_id')) {
            if ($request->filled('purchase_order_id')) {
                $po = PurchaseOrder::find($request->purchase_order_id);
                if ($po?->delivery_warehouse_id) {
                    $request->merge(['warehouse_id' => $po->delivery_warehouse_id]);
                }
            } elseif ($request->filled('material_request_id')) {
                $mr = \App\Models\MaterialRequest::find($request->material_request_id);
                if ($mr?->to_warehouse_id) {
                    $request->merge(['warehouse_id' => $mr->to_warehouse_id]);
                }
            }
        }

        // Auto-fill purchase_order_id jika material_request_id ada tetapi purchase_order_id belum terisi
        if (!$request->filled('purchase_order_id') && $request->filled('material_request_id')) {
            $linkedMr = \App\Models\MaterialRequest::with('purchaseOrders')->find($request->material_request_id);
            if ($linkedMr && $linkedMr->purchaseOrders->isNotEmpty()) {
                $request->merge(['purchase_order_id' => $linkedMr->purchaseOrders->first()->id]);
            }
        }

        // Normalisasi items langsung (nama bebas, unit bebas, create material/alat auto register)
        if ($request->has('items') && is_array($request->items)) {
            $items = $request->items;
            foreach ($items as $k => $v) {
                $qty = $v['quantity'] ?? ($v['qty_received'] ?? null);
                if ($qty !== null) {
                    $items[$k]['quantity'] = (float) $qty;
                    $items[$k]['qty_received'] = (float) $qty;
                }
                $expectedOrderQty = $this->resolveExpectedOrderQty($v);
                if ($expectedOrderQty !== null) {
                    $items[$k]['qty_shipped'] = $expectedOrderQty;
                } elseif ((!isset($items[$k]['qty_shipped']) || $items[$k]['qty_shipped'] === '' || $items[$k]['qty_shipped'] === null) && $qty !== null) {
                    $items[$k]['qty_shipped'] = (float) $qty;
                }
                $shippedVal = isset($items[$k]['qty_shipped']) ? (float) $items[$k]['qty_shipped'] : (float) ($qty ?? 0);
                $receivedVal = (float) ($qty ?? 0);
                $items[$k]['qty_shipped'] = $shippedVal;
                $items[$k]['qty_missing'] = max(0, $shippedVal - $receivedVal);
                if ($items[$k]['qty_missing'] > 0) {
                    $action = $items[$k]['missing_action'] ?? null;
                    $items[$k]['missing_action'] = (empty($action) || $action === 'none') ? 'pending' : $action;
                } else {
                    $items[$k]['missing_action'] = null;
                }

                $isTool = ($v['item_type'] ?? '') === 'tool' || !empty($v['tool_id']);

                if (empty($v['material_id']) && empty($v['tool_id'])) {
                    $directName = trim($v['name'] ?? ($v['custom_item_name'] ?? ''));
                    if (!empty($directName)) {
                        $catParam = !empty($v['category_name']) ? trim($v['category_name']) : (!empty($v['category_id']) ? $v['category_id'] : null);
                        $spec  = $v['specification'] ?? ($v['size'] ?? null);
                        $typeName = !empty($v['custom_type']) ? $v['custom_type'] : ($v['type'] ?? null);
                        $customSku = !empty($v['custom_sku']) ? trim($v['custom_sku']) : null;

                        if ($isTool) {
                            $tool = \App\Models\Tool::autoRegisterCustom(
                                $directName,
                                $catParam,
                                $typeName,
                                $v['brand'] ?? null,
                                $spec,
                                $customSku
                            );
                            $items[$k]['tool_id'] = $tool->id;
                            $items[$k]['category_id'] = $tool->category_id;
                            $items[$k]['item_type'] = 'tool';
                        } else {
                            $unit = $v['custom_unit'] ?? ($v['unit'] ?? 'unit');
                            $mat = Material::autoRegisterCustom(
                                $directName,
                                $unit,
                                $catParam,
                                $typeName,
                                $v['brand'] ?? null,
                                $spec,
                                $customSku
                            );
                            $items[$k]['material_id'] = $mat->id;
                            $items[$k]['category_id'] = $mat->category_id;
                            $items[$k]['item_type'] = 'material';
                        }
                    }
                }
            }
            $request->merge(['items' => $items]);
        }

        if (!$request->filled('warehouse_id')) {
            $accessible = $this->accessibleWarehouses();
            if ($accessible->count() === 1) {
                $request->merge(['warehouse_id' => $accessible->first()->id]);
            } elseif (session()->has('active_warehouse_id') && $accessible->pluck('id')->contains(session('active_warehouse_id'))) {
                $request->merge(['warehouse_id' => session('active_warehouse_id')]);
            }
        }

        $validated = $request->validate([
            'purchase_order_id'               => 'nullable|exists:purchase_orders,id',
            'material_request_id'             => 'nullable|exists:material_requests,id',
            'supplier_id'                     => 'required|exists:suppliers,id',
            'supplier_name'                   => 'nullable|string|max:255',
            'warehouse_id'                    => 'required|exists:warehouses,id',
            'received_at'                     => 'required|date',
            'received_by_name'                => 'nullable|string|max:150',
            'invoice_number'                  => 'nullable|string|max:100',
            'notes'                           => 'nullable|string|max:2000',
            'items'                           => 'required|array|min:1',
            'items.*.item_type'               => 'nullable|in:material,tool',
            'items.*.name'                    => 'nullable|string|max:255',
            'items.*.size'                    => 'nullable|string|max:100',
            'items.*.type'                    => 'nullable|string|max:100',
            'items.*.custom_unit'             => 'nullable|string|max:50',
            'items.*.brand'                   => 'nullable|string|max:100',
            'items.*.material_id'             => 'nullable|exists:materials,id',
            'items.*.tool_id'                 => 'nullable|exists:tools,id',
            'items.*.custom_sku'              => 'nullable|string|max:50',
            'items.*.category_id'             => 'nullable',
            'items.*.category_name'           => 'nullable|string|max:100',
            'items.*.custom_type'             => 'nullable|string|max:100',
            'items.*.stage_reference'         => 'nullable|string|max:100',
            'items.*.condition'               => 'nullable|in:good,damaged,reject',
            'items.*.purchase_order_item_id'  => 'nullable|exists:purchase_order_items,id',
            'items.*.material_request_item_id'=> 'nullable|exists:material_request_items,id',
            'items.*.po_delivery_schedule_id' => 'nullable|exists:po_delivery_schedules,id',
            'items.*.quantity'                => 'required|numeric|min:0.01',
            'items.*.qty_shipped'             => 'nullable|numeric|min:0',
            'items.*.qty_missing'             => 'nullable|numeric|min:0',
            'items.*.missing_action'          => 'nullable|in:lost,pending,none',
            'items.*.qty_damaged'             => 'nullable|numeric|min:0',
            'items.*.unit_price'              => 'nullable|numeric|min:0',
            'items.*.notes'                   => 'nullable|string|max:500',
        ]);

        $accessibleWarehouseIds = $this->accessibleWarehouses()->pluck('id');
        if (!$accessibleWarehouseIds->contains($request->warehouse_id)) {
            return back()->withInput()->with('error', 'Anda tidak memiliki hak akses untuk gudang ini.');
        }

        $validated['supplier_name']    = $cleanedSupplierName ?: (\App\Models\Supplier::find($validated['supplier_id'])?->name);
        $validated['received_by_name'] = trim($request->input('received_by_name', '')) ?: null;

        try {
            $this->service->update($goodsReceipt, $validated, auth()->id());
        } catch (\Exception $e) {
            return back()->withInput()->with('error', $e->getMessage());
        }

        return redirect()->route('goods-receipts.show', $goodsReceipt)
            ->with('success', "Penerimaan barang #{$goodsReceipt->receipt_number} berhasil diperbarui.");
    }

    // ── Destroy (Draft Only) ──────────────────────────────────────────────

    public function destroy(GoodsReceipt $goodsReceipt)
    {
        $this->authorize('create goods receipts');

        if ($goodsReceipt->status !== 'draft') {
            return back()->with('error', 'Hanya penerimaan barang berstatus Draft yang dapat dihapus. GR yang sudah dikonfirmasi tidak bisa dibatalkan secara langsung.');
        }

        $receiptNumber = $goodsReceipt->receipt_number;
        $goodsReceipt->items()->delete();
        $goodsReceipt->delete();

        return redirect()->route('goods-receipts.index')
            ->with('success', "Draft penerimaan barang #{$receiptNumber} berhasil dihapus.");
    }

    // ── Print ─────────────────────────────────────────────────────────────

    public function print(GoodsReceipt $goodsReceipt)
    {
        $this->authorize('view goods receipts');
        $goodsReceipt->load([
            'supplier', 'warehouse', 'creator', 'receivedBy', 'confirmedBy',
            'purchaseOrder', 'materialRequest.toWarehouse.project',
            'items.material.unit', 'items.material.category',
            'items.tool.category', 'items.materialRequestItem',
        ]);

        return view('goods-receipts.print', compact('goodsReceipt'));
    }



    public function confirm(GoodsReceipt $goodsReceipt)
    {
        $this->authorize('confirm goods receipts');

        if (!$goodsReceipt->canUserConfirm(auth()->user())) {
            return back()->with('error', 'Hanya petugas di gudang tujuan penerimaan yang berhak mengonfirmasi penerimaan barang ini.');
        }

        try {
            $this->service->confirm($goodsReceipt, auth()->id());
        } catch (\Exception $e) {
            return back()->with('error', $e->getMessage());
        }

        return back()->with('success', 'Penerimaan barang dikonfirmasi. Stok gudang diperbarui.');
    }

    // ── Helper ────────────────────────────────────────────────────────────

    /**
     * Hitung sisa qty PO/MR sebagai acuan qty_shipped yang terkunci agar tidak berubah saat penerimaan parsial.
     */
    protected function resolveExpectedOrderQty(array $itemRow): ?float
    {
        if (!empty($itemRow['purchase_order_item_id'])) {
            $poi = \App\Models\PurchaseOrderItem::find($itemRow['purchase_order_item_id']);
            if ($poi) {
                $remaining = max(0, (float) $poi->quantity - (float) $poi->received_qty - (float) $poi->lost_qty - (float) $poi->short_closed_qty);
                if ($remaining > 0) {
                    return $remaining;
                }
            }
        }

        if (!empty($itemRow['material_request_item_id'])) {
            $mri = \App\Models\MaterialRequestItem::find($itemRow['material_request_item_id']);
            if ($mri) {
                $approved = (float) ($mri->qty_approved > 0 ? $mri->qty_approved : $mri->qty_requested);
                $remaining = max(0, $approved - (float) $mri->qty_received);
                if ($remaining > 0) {
                    return $remaining;
                }
            }
        }

        return null;
    }

    protected function accessibleWarehouses()
    {
        $user = auth()->user();

        if ($user->hasAnyRole(['Owner', 'Admin Pusat', 'Admin Logistik Pusat', 'Admin Pengadaan', 'Super Admin'])) {
            return Warehouse::where('is_active', true)
                ->orWhere('is_central', true)
                ->orderBy('name')
                ->get();
        }

        $userWarehouses = $user->warehouses()->orderBy('name')->get();
        if ($userWarehouses->isEmpty()) {
            return Warehouse::where('is_active', true)->orderBy('name')->get();
        }

        return $userWarehouses;
    }
}
