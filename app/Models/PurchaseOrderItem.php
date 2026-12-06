<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class PurchaseOrderItem extends Model
{
    use HasFactory;

    protected $fillable = [
        'purchase_order_id',
        'material_id',
        'tool_id',
        'custom_item_name',
        'custom_item_type',
        'custom_item_unit',
        'material_request_item_id',
        'procurement_request_item_id',
        'quantity',
        'received_qty',
        'lost_qty',
        'short_closed_qty',
        'unit_price',
        'subtotal',
        'is_ppn',
        'ppn_method',
        'ppn_rate',
        'dpp_amount',
        'ppn_amount',
        'total_price',
        'unit',
        'notes',
    ];

    protected $casts = [
        'quantity'         => 'decimal:2',
        'received_qty'     => 'decimal:2',
        'lost_qty'         => 'decimal:2',
        'short_closed_qty' => 'decimal:2',
        'unit_price'       => 'decimal:2',
        'subtotal'         => 'decimal:2',
        'is_ppn'           => 'boolean',
        'ppn_rate'         => 'decimal:2',
        'dpp_amount'       => 'decimal:2',
        'ppn_amount'       => 'decimal:2',
        'total_price'      => 'decimal:2',
    ];

    protected static function booted(): void
    {
        static::updating(function ($item) {
            if ($item->isDirty('unit_price')) {
                $po = $item->purchaseOrder ?? PurchaseOrder::find($item->purchase_order_id);
                if ($po && $po->status !== 'draft') {
                    throw new \DomainException("Harga satuan item PO tidak dapat diubah setelah PO melewati status draft (status PO saat ini: {$po->status}).");
                }
            }
        });
    }

    public function purchaseOrder()
    {
        return $this->belongsTo(PurchaseOrder::class);
    }

    public function deliverySchedules()
    {
        return $this->hasMany(PoDeliverySchedule::class);
    }

    public function goodsReceiptItems()
    {
        return $this->hasMany(GoodsReceiptItem::class);
    }

    public function getNilaiSahAttribute(): float
    {
        $riskBearer = $this->purchaseOrder?->risk_bearer ?? 'vendor';
        $received = (float) $this->received_qty;
        $lost = ($riskBearer === 'buyer') ? (float) $this->lost_qty : 0.0;
        $base = ($received + $lost) * (float) $this->unit_price;

        if ($this->is_ppn && ($this->ppn_method ?? PurchaseOrder::PPN_NONE) === PurchaseOrder::PPN_EXCLUDE && (float) ($this->ppn_rate ?? 0) > 0 && $base > 0) {
            $base += round($base * ((float) $this->ppn_rate / 100), 0);
        }

        return round($base, 2);
    }

    /**
     * Hitung rincian PPN per item PO (Subtotal, DPP, Tarif, Nominal PPN, dan Total Akhir Item).
     */
    public static function calculateTaxBreakdown(
        float $quantity,
        float $unitPrice,
        bool $isPpn = false,
        string $ppnMethod = PurchaseOrder::PPN_NONE,
        float $ppnRate = 0.0
    ): array {
        $qty = max(0.0, $quantity);
        $price = max(0.0, $unitPrice);
        $subtotal = round($qty * $price, 2);

        $normalizedMethod = in_array($ppnMethod, [PurchaseOrder::PPN_EXCLUDE, PurchaseOrder::PPN_INCLUDE, PurchaseOrder::PPN_NONE], true)
            ? $ppnMethod
            : PurchaseOrder::PPN_NONE;

        if (!$isPpn || $normalizedMethod === PurchaseOrder::PPN_NONE) {
            return [
                'subtotal'    => $subtotal,
                'is_ppn'      => false,
                'ppn_method'  => PurchaseOrder::PPN_NONE,
                'ppn_rate'    => 0.0,
                'dpp_amount'  => 0.0,
                'ppn_amount'  => 0.0,
                'total_price' => $subtotal,
            ];
        }

        $rate = round(max(0.0, min(100.0, $ppnRate)), 2);

        if ($normalizedMethod === PurchaseOrder::PPN_INCLUDE) {
            $totalPrice = $subtotal;
            $dpp = $rate > 0 ? round($subtotal / (1 + ($rate / 100)), 0) : $subtotal;
            $ppn = round($subtotal - $dpp, 2);
        } else {
            $normalizedMethod = PurchaseOrder::PPN_EXCLUDE;
            $dpp = $subtotal;
            $ppn = $rate > 0 ? round($dpp * ($rate / 100), 0) : 0.0;
            $totalPrice = round($subtotal + $ppn, 2);
        }

        return [
            'subtotal'    => $subtotal,
            'is_ppn'      => true,
            'ppn_method'  => $normalizedMethod,
            'ppn_rate'    => $rate,
            'dpp_amount'  => $dpp,
            'ppn_amount'  => $ppn,
            'total_price' => $totalPrice,
        ];
    }

    public function getEffectiveTotalPriceAttribute(): float
    {
        $total = (float) ($this->total_price ?? 0);
        if ($total > 0) {
            return $total;
        }
        $sub = (float) ($this->subtotal ?? 0);
        return $sub > 0 ? $sub : round((float) $this->quantity * (float) $this->unit_price, 2);
    }

    public function getPpnMethodShortLabelAttribute(): string
    {
        if (!$this->is_ppn || ($this->ppn_method ?? PurchaseOrder::PPN_NONE) === PurchaseOrder::PPN_NONE) {
            return 'Tidak Dikenakan PPN';
        }

        return $this->ppn_method === PurchaseOrder::PPN_INCLUDE
            ? 'Sudah Termasuk PPN'
            : 'Belum Termasuk PPN';
    }

    public function material()
    {
        return $this->belongsTo(Material::class);
    }

    public function tool()
    {
        return $this->belongsTo(Tool::class);
    }

    public function materialRequestItem()
    {
        return $this->belongsTo(MaterialRequestItem::class);
    }

    public function procurementRequestItem()
    {
        return $this->belongsTo(ProcurementRequestItem::class);
    }

    public function isTool(): bool
    {
        return !empty($this->tool_id) || ($this->materialRequestItem && $this->materialRequestItem->isTool());
    }

    public function isCustom(): bool
    {
        return empty($this->material_id) || !empty($this->custom_item_name);
    }

    public function displayName(): string
    {
        if ($this->isCustom()) {
            return $this->custom_item_name ?? '(Barang Manual/Custom)';
        }
        return $this->material?->name ?? '-';
    }

    public function displayUnit(): string
    {
        if ($this->isCustom()) {
            return $this->custom_item_unit ?? ($this->unit ?? 'unit');
        }
        return $this->material?->unit?->symbol ?? ($this->unit ?? 'unit');
    }

    /**
     * Kembalikan catatan item PO dengan mengabaikan teks bawaan otomatis lama.
     */
    public function displayNotes(): ?string
    {
        $note = trim((string) ($this->notes ?? ''));
        if ($note === '' || $note === MaterialRequestItem::DEFAULT_MANUAL_NOTE) {
            return null;
        }
        return $this->notes;
    }

    /**
     * Kembalikan spesifikasi item PO (dari MR item, ukuran master material/alat, atau tipe custom).
     */
    public function displaySpecification(): ?string
    {
        $mrSpec = trim((string) ($this->materialRequestItem?->specification ?? ''));
        if ($mrSpec !== '') {
            return $mrSpec;
        }

        $matSize = trim((string) ($this->material?->size ?? ''));
        if ($matSize !== '') {
            return $matSize;
        }

        $toolSpec = trim((string) ($this->tool?->size ?? $this->tool?->type ?? ''));
        if ($toolSpec !== '') {
            return $toolSpec;
        }

        $customType = trim((string) ($this->custom_item_type ?? $this->materialRequestItem?->custom_item_type ?? ''));
        if ($customType !== '') {
            return $customType;
        }

        return null;
    }

    public function getOutstandingAttribute(): float
    {
        return max(0, (float)$this->quantity - (float)$this->received_qty - (float)$this->lost_qty - (float)$this->short_closed_qty);
    }
}
