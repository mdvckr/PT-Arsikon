<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class PurchaseOrder extends Model
{
    use HasFactory;

    public const PPN_EXCLUDE = 'exclude';
    public const PPN_INCLUDE = 'include';
    public const PPN_MIXED   = 'mixed';
    public const PPN_NONE    = 'none';

    protected $fillable = [
        'po_number',
        'material_request_id',
        'procurement_request_id',
        'supplier_id',
        'supplier_name',
        'contact_person',
        'delivery_warehouse_id',
        'risk_bearer',
        'created_by',
        'approved_by',
        'status',
        'order_date',
        'expected_delivery',
        'ppn_method',
        'ppn_rate',
        'subtotal_amount',
        'dpp_amount',
        'ppn_amount',
        'non_ppn_subtotal_amount',
        'total_amount',
        'paid_amount',
        'payment_condition',
        'dp_amount',
        'terms',
        'notes',
        'attachment_path',
        'approved_at',
        'week_number',
        'month',
        'year',
        'iso_week',
    ];

    protected $casts = [
        'order_date' => 'date', 'expected_delivery' => 'date',
        'ppn_rate' => 'decimal:2', 'subtotal_amount' => 'decimal:2',
        'dpp_amount' => 'decimal:2', 'ppn_amount' => 'decimal:2',
        'non_ppn_subtotal_amount' => 'decimal:2',
        'total_amount' => 'decimal:2', 'paid_amount' => 'decimal:2', 'dp_amount' => 'decimal:2',
        'approved_at' => 'datetime',
        'week_number' => 'integer',
        'month' => 'integer',
        'year' => 'integer',
        'iso_week' => 'integer',
    ];

    protected static function boot()
    {
        parent::boot();

        static::saving(function ($m) {
            if ($m->order_date) {
                $dt = \Carbon\Carbon::parse($m->order_date);
                $m->week_number = $dt->weekOfMonth;
                $m->month       = $dt->month;
                $m->year        = $dt->year;
                $m->iso_week    = $dt->isoWeek();
            }
        });

        static::creating(function ($m) {
            if (empty($m->po_number)) {
                $year = $m->order_date ? (int) date('Y', strtotime($m->order_date)) : (int) date('Y');
                $m->po_number = \App\Services\DocumentNumberService::generate('PO', $year);
            }
        });
    }

    public function supplier()           { return $this->belongsTo(Supplier::class); }
    public function creator()            { return $this->belongsTo(User::class, 'created_by'); }
    public function approver()           { return $this->belongsTo(User::class, 'approved_by'); }
    public function deliveryWarehouse()  { return $this->belongsTo(Warehouse::class, 'delivery_warehouse_id'); }
    public function materialRequest()    { return $this->belongsTo(MaterialRequest::class); }
    public function procurementRequest() { return $this->belongsTo(ProcurementRequest::class); }
    public function items()              { return $this->hasMany(PurchaseOrderItem::class); }
    public function payments()           { return $this->hasMany(Payment::class); }
    public function receipts()           { return $this->hasMany(PurchaseReceipt::class); }
    public function goodsReceipts()      { return $this->hasMany(GoodsReceipt::class); }

    public function getRemainingAmountAttribute(): float
    {
        return (float)$this->total_amount - (float)$this->paid_amount;
    }

    public function getPaymentConditionLabelAttribute(): string
    {
        return match ($this->payment_condition) {
            'dp'    => 'DP / Uang Muka',
            'paid'  => 'Lunas',
            default => 'Belum Dibayar',
        };
    }

    public function getPaymentConditionColorAttribute(): string
    {
        return match ($this->payment_condition) {
            'dp'    => 'warning',
            'paid'  => 'success',
            default => 'danger',
        };
    }

    public function getSupplierDebtAmountAttribute(): float
    {
        $condition = $this->payment_condition ?? 'unpaid';
        if ($condition === 'paid') {
            return 0.0;
        }

        $base = (float) ($this->nilai_sah > 0 ? $this->nilai_sah : $this->total_amount);
        $dp = (float) ($this->dp_amount ?? 0);
        $debt = $base - $dp - (float) $this->verified_payment_amount;

        return $debt > 0 ? round($debt, 2) : 0.0;
    }

    public function getProjectAttribute(): ?Project
    {
        if ($this->relationLoaded('receipts')) {
            $receiptWithProject = $this->receipts->first(fn($r) => !empty($r->project_id));
            if ($receiptWithProject && $receiptWithProject->project) {
                return $receiptWithProject->project;
            }
        } else {
            $firstReceipt = $this->receipts()->whereNotNull('project_id')->with('project')->first();
            if ($firstReceipt && $firstReceipt->project) {
                return $firstReceipt->project;
            }
        }

        if ($this->deliveryWarehouse && $this->deliveryWarehouse->project) {
            return $this->deliveryWarehouse->project;
        }

        if ($this->materialRequest && $this->materialRequest->toWarehouse && $this->materialRequest->toWarehouse->project) {
            return $this->materialRequest->toWarehouse->project;
        }

        return null;
    }

    public function getProjectIdAttribute(): ?int
    {
        return $this->project?->id;
    }

    /**
     * Filter query Purchase Order berdasarkan ID proyek terkait (gudang pengiriman, MR, PR, maupun nota).
     */
    public function scopeFilterProject($query, $projectId)
    {
        if (empty($projectId)) {
            return $query;
        }

        return $query->where(function ($q) use ($projectId) {
            $q->whereHas('deliveryWarehouse', fn($w) => $w->where('project_id', $projectId))
              ->orWhereHas('materialRequest.toWarehouse', fn($tw) => $tw->where('project_id', $projectId))
              ->orWhereHas('receipts', fn($r) => $r->where('project_id', $projectId))
              ->orWhereHas('procurementRequest.materialRequest.toWarehouse', fn($tw) => $tw->where('project_id', $projectId))
              ->orWhereHas('items.materialRequestItem.materialRequest.toWarehouse', fn($tw) => $tw->where('project_id', $projectId));
        });
    }

    public function hasConfirmedGoodsReceipt(): bool
    {
        return $this->goodsReceipts()->where('status', 'confirmed')->exists();
    }

    public function getHasAttachmentAttribute(): bool
    {
        return !empty($this->attachment_path);
    }

    public function hasPayableProof(): bool
    {
        return $this->hasConfirmedGoodsReceipt() || $this->receipts()->exists();
    }

    /**
     * Hitung ringkasan PPN (Subtotal, DPP, Tarif, Nominal PPN, dan Total Akhir) secara konsisten.
     */
    public static function calculateTaxSummary(float $itemsSubtotal, string $ppnMethod = self::PPN_NONE, float $ppnRate = 0.0): array
    {
        $method = in_array($ppnMethod, [self::PPN_EXCLUDE, self::PPN_INCLUDE, self::PPN_NONE], true)
            ? $ppnMethod
            : self::PPN_NONE;

        $rate = ($method === self::PPN_NONE)
            ? 0.0
            : round(max(0.0, min(100.0, $ppnRate)), 2);

        $subtotal = round(max(0.0, $itemsSubtotal), 2);

        if ($method === self::PPN_EXCLUDE) {
            $dpp   = $subtotal;
            $ppn   = $rate > 0 ? round($dpp * ($rate / 100), 0) : 0.0;
            $total = round($subtotal + $ppn, 2);
        } elseif ($method === self::PPN_INCLUDE) {
            $total = $subtotal;
            $dpp   = $rate > 0 ? round($total / (1 + ($rate / 100)), 0) : $total;
            $ppn   = round($total - $dpp, 2);
        } else {
            $dpp   = $subtotal;
            $ppn   = 0.0;
            $total = $subtotal;
        }

        return [
            'ppn_method'              => $method,
            'ppn_rate'                => $rate,
            'subtotal_amount'         => $subtotal,
            'dpp_amount'              => $method === self::PPN_NONE ? 0.0 : $dpp,
            'ppn_amount'              => $ppn,
            'non_ppn_subtotal_amount' => $method === self::PPN_NONE ? $subtotal : 0.0,
            'total_amount'            => $total,
        ];
    }

    /**
     * Agregasi ringkasan pembayaran PO dari daftar hasil perhitungan PPN per item.
     */
    public static function aggregateTaxSummaryFromItems(iterable $itemBreakdowns): array
    {
        $subtotalAll = 0.0;
        $dppTaxable  = 0.0;
        $ppnTotal    = 0.0;
        $nonPpnSub   = 0.0;
        $grandTotal  = 0.0;
        $taxMethods  = [];
        $taxRates    = [];

        foreach ($itemBreakdowns as $row) {
            $subtotalAll += (float) ($row['subtotal'] ?? 0);
            $grandTotal  += (float) ($row['total_price'] ?? ($row['subtotal'] ?? 0));

            if (!empty($row['is_ppn']) && ($row['ppn_method'] ?? self::PPN_NONE) !== self::PPN_NONE) {
                $dppTaxable += (float) ($row['dpp_amount'] ?? 0);
                $ppnTotal   += (float) ($row['ppn_amount'] ?? 0);
                $taxMethods[] = $row['ppn_method'];
                $taxRates[]   = round((float) ($row['ppn_rate'] ?? 0), 2);
            } else {
                $nonPpnSub += (float) ($row['subtotal'] ?? 0);
            }
        }

        $distinctMethods = array_values(array_unique($taxMethods));
        $distinctRates   = array_values(array_unique($taxRates));

        $headerMethod = match (true) {
            count($distinctMethods) === 0 => self::PPN_NONE,
            count($distinctMethods) === 1 => $distinctMethods[0],
            default                       => self::PPN_MIXED,
        };

        $headerRate = count($distinctRates) === 1 ? (float) $distinctRates[0] : 0.0;

        return [
            'ppn_method'              => $headerMethod,
            'ppn_rate'                => $headerRate,
            'subtotal_amount'         => round($subtotalAll, 2),
            'dpp_amount'              => round($dppTaxable, 2),
            'ppn_amount'              => round($ppnTotal, 2),
            'non_ppn_subtotal_amount' => round($nonPpnSub, 2),
            'total_amount'            => round($grandTotal, 2),
        ];
    }

    public function getPpnMethodLabelAttribute(): string
    {
        return match ($this->ppn_method ?? self::PPN_NONE) {
            self::PPN_EXCLUDE => 'Harga Satuan Belum Termasuk PPN',
            self::PPN_INCLUDE => 'Harga Satuan Sudah Termasuk PPN',
            self::PPN_MIXED   => 'Pengaturan PPN Campuran (Per Item)',
            default           => 'Tidak Dikenakan PPN',
        };
    }

    public function hasTaxableItems(): bool
    {
        if ($this->relationLoaded('items') && $this->items->isNotEmpty()) {
            return $this->items->contains(fn($i) => (bool) ($i->is_ppn ?? false) && ($i->ppn_method ?? self::PPN_NONE) !== self::PPN_NONE);
        }

        return ($this->ppn_method ?? self::PPN_NONE) !== self::PPN_NONE || (float) ($this->dpp_amount ?? 0) > 0 || (float) ($this->ppn_amount ?? 0) > 0;
    }

    public function getPpnRateSummaryLabelAttribute(): string
    {
        if ($this->relationLoaded('items') && $this->items->isNotEmpty()) {
            $rates = $this->items
                ->filter(fn($i) => (bool) ($i->is_ppn ?? false) && ($i->ppn_method ?? self::PPN_NONE) !== self::PPN_NONE)
                ->map(fn($i) => format_quantity((float) $i->ppn_rate) . '%')
                ->unique()
                ->values();

            if ($rates->isNotEmpty()) {
                return $rates->implode(', ');
            }
            if ((float) ($this->ppn_rate ?? 0) <= 0) {
                return '0%';
            }
        }

        if (($this->ppn_method ?? self::PPN_NONE) === self::PPN_NONE && (float) ($this->ppn_rate ?? 0) <= 0) {
            return '0%';
        }

        return format_quantity((float) ($this->ppn_rate ?? 0)) . '%';
    }

    public function getEffectiveSubtotalAmountAttribute(): float
    {
        $sub = (float) ($this->subtotal_amount ?? 0);
        if ($sub > 0) {
            return $sub;
        }
        if ($this->relationLoaded('items') && $this->items->isNotEmpty()) {
            return round((float) $this->items->sum(fn($i) => (float) ($i->subtotal ?: ((float) $i->quantity * (float) $i->unit_price))), 2);
        }
        return (float) ($this->total_amount ?? 0);
    }

    public function getEffectiveDppAmountAttribute(): float
    {
        if ($this->relationLoaded('items') && $this->items->isNotEmpty()) {
            $hasPerItemPpn = $this->items->contains(fn($i) => (bool) ($i->is_ppn ?? false) || (float) ($i->dpp_amount ?? 0) > 0 || (float) ($i->ppn_amount ?? 0) > 0);
            if ($hasPerItemPpn) {
                return round((float) $this->items->sum(fn($i) => (bool) ($i->is_ppn ?? false) ? (float) ($i->dpp_amount ?? 0) : 0.0), 2);
            }
        }

        return (float) ($this->dpp_amount ?? 0);
    }

    public function getEffectiveNonPpnSubtotalAttribute(): float
    {
        if ($this->relationLoaded('items') && $this->items->isNotEmpty()) {
            return round((float) $this->items->sum(function ($i) {
                $isTaxed = (bool) ($i->is_ppn ?? false) && ($i->ppn_method ?? self::PPN_NONE) !== self::PPN_NONE;
                if ($isTaxed) {
                    return 0.0;
                }
                return (float) ($i->subtotal ?: ((float) $i->quantity * (float) $i->unit_price));
            }), 2);
        }

        $nonPpn = (float) ($this->non_ppn_subtotal_amount ?? 0);
        if ($nonPpn > 0 || $this->hasTaxableItems()) {
            return $nonPpn;
        }

        return $this->effective_subtotal_amount;
    }

    public function getNilaiSahAttribute(): float
    {
        $items = $this->relationLoaded('items') ? $this->items : $this->items()->get();
        $riskBearer = $this->risk_bearer ?? 'vendor';

        $hasAnyItemTaxFlag = $items->contains(fn($i) => (bool) ($i->is_ppn ?? false) || ($i->ppn_method ?? self::PPN_NONE) !== self::PPN_NONE);

        $total = 0.0;
        foreach ($items as $item) {
            $receivedQty = (float) ($item->received_qty ?? 0);
            $lostQty = ($riskBearer === 'buyer') ? (float) ($item->lost_qty ?? 0) : 0.0;
            $unitPrice = (float) ($item->unit_price ?? 0);
            $base = ($receivedQty + $lostQty) * $unitPrice;

            if ($item->is_ppn && ($item->ppn_method ?? self::PPN_NONE) === self::PPN_EXCLUDE && (float) ($item->ppn_rate ?? 0) > 0 && $base > 0) {
                $base += round($base * ((float) $item->ppn_rate / 100), 0);
            }

            $total += $base;
        }

        // Fallback untuk data/tes lama yang hanya mengisi PPN di header tanpa flag PPN per item
        if (!$hasAnyItemTaxFlag && ($this->ppn_method ?? self::PPN_NONE) === self::PPN_EXCLUDE && (float) ($this->ppn_rate ?? 0) > 0 && $total > 0) {
            $total += round($total * ((float) $this->ppn_rate / 100), 0);
        }

        return round($total, 2);
    }

    public function getCommittedPaymentAmountAttribute(): float
    {
        return (float) $this->payments()
            ->whereIn('status', ['pending', 'verified'])
            ->sum('amount');
    }

    public function getPendingPaymentAmountAttribute(): float
    {
        return (float) $this->payments()
            ->where('status', 'pending')
            ->sum('amount');
    }

    public function getVerifiedPaymentAmountAttribute(): float
    {
        return (float) $this->payments()
            ->where('status', 'verified')
            ->sum('amount');
    }

    public function getPayableRemainingAmountAttribute(): float
    {
        $validAmount = $this->nilai_sah;
        $dpAmount = (float) ($this->dp_amount ?? 0);

        // Jika nilai_sah dari GR formal 0, namun memiliki bukti nota pembelian fisik (bon belanja lapangan)
        if ($validAmount <= 0 && $this->receipts()->exists()) {
            $validAmount = (float) $this->receipts()->sum('total_amount');
            if ((float) $this->total_amount > 0) {
                $validAmount = min($validAmount, (float) $this->total_amount);
            }
        }

        if ($validAmount <= 0) {
            return 0.0;
        }

        $remaining = $validAmount - $dpAmount - $this->committed_payment_amount;
        return max(0.0, round($remaining, 2));
    }

    public function getWithheldSummaryAttribute(): array
    {
        $items = $this->relationLoaded('items')
            ? $this->items
            : $this->items()->with(['goodsReceiptItems.goodsReceipt', 'material', 'tool'])->get();

        $details = [];
        $totalWithheld = 0.0;
        $riskBearer = $this->risk_bearer ?? 'vendor';

        foreach ($items as $item) {
            $unitPrice = (float) $item->unit_price;

            $damagedQty = 0.0;
            $unresolvedMissingQty = 0.0;

            if ($item->relationLoaded('goodsReceiptItems')) {
                $grItems = $item->goodsReceiptItems;
            } else {
                $grItems = $item->goodsReceiptItems()->with('goodsReceipt')->get();
            }

            foreach ($grItems as $grItem) {
                if ($grItem->goodsReceipt && $grItem->goodsReceipt->status === 'confirmed') {
                    $damagedQty += (float) ($grItem->qty_damaged ?? 0);
                    if ($grItem->missing_status === 'unresolved') {
                        $unresolvedMissingQty += (float) ($grItem->qty_missing ?? 0);
                    }
                }
            }

            if ($damagedQty > 0) {
                $val = round($damagedQty * $unitPrice, 2);
                $totalWithheld += $val;
                $details[] = [
                    'item_name' => $item->displayName(),
                    'qty'       => $damagedQty,
                    'unit'      => $item->displayUnit(),
                    'type'      => 'damaged',
                    'value'     => $val,
                    'reason'    => 'Barang rusak saat diterima, menunggu penggantian/resolusi vendor',
                ];
            }

            if ($unresolvedMissingQty > 0) {
                $val = round($unresolvedMissingQty * $unitPrice, 2);
                $totalWithheld += $val;
                $details[] = [
                    'item_name' => $item->displayName(),
                    'qty'       => $unresolvedMissingQty,
                    'unit'      => $item->displayUnit(),
                    'type'      => 'unresolved_missing',
                    'value'     => $val,
                    'reason'    => 'Barang selisih/hilang dalam perjalanan (status belum diselesaikan)',
                ];
            }

            if ($riskBearer === 'vendor' && (float) $item->lost_qty > 0) {
                $val = round((float) $item->lost_qty * $unitPrice, 2);
                $totalWithheld += $val;
                $details[] = [
                    'item_name' => $item->displayName(),
                    'qty'       => (float) $item->lost_qty,
                    'unit'      => $item->displayUnit(),
                    'type'      => 'vendor_lost',
                    'value'     => $val,
                    'reason'    => 'Barang hilang tanggungan vendor, tidak ditagihkan ke pembeli',
                ];
            }

            $unreceivedQty = max(0.0, (float) $item->quantity - (float) $item->received_qty - (float) $item->lost_qty - (float) $item->short_closed_qty);
            if ($unreceivedQty > 0) {
                $val = round($unreceivedQty * $unitPrice, 2);
                $totalWithheld += $val;
                $details[] = [
                    'item_name' => $item->displayName(),
                    'qty'       => $unreceivedQty,
                    'unit'      => $item->displayUnit(),
                    'type'      => 'unreceived',
                    'value'     => $val,
                    'reason'    => 'Barang belum tiba / belum ada konfirmasi penerimaan (GR)',
                ];
            }
        }

        return [
            'total_withheld' => round($totalWithheld, 2),
            'items'          => $details,
        ];
    }

    public function getStatusLabelAttribute(): string
    {
        return match($this->status) {
            'draft'            => 'Draft',
            'approved'         => 'Disetujui',
            'sent'             => 'Menunggu Pengiriman',
            'partial_received' => 'Sebagian Diterima',
            'received'         => 'Selesai',
            'cancelled'        => 'Dibatalkan',
            'closed'           => 'Ditutup (Short Close)',
            default            => $this->status,
        };
    }
    public function getStatusColorAttribute(): string
    {
        return match($this->status) {
            'draft'            => 'gray',
            'approved'         => 'info',
            'sent'             => 'warning',
            'partial_received' => 'primary',
            'received'         => 'success',
            'cancelled'        => 'danger',
            'closed'           => 'secondary',
            default            => 'gray',
        };
    }

    public function getDisplaySupplierNameAttribute(): string
    {
        return $this->supplier?->name ?? $this->supplier_name ?? '-';
    }

    public function isManualSupplier(): bool
    {
        return empty($this->supplier_id) && !empty($this->supplier_name);
    }

    public function getRiskBearerLabelAttribute(): string
    {
        return match($this->risk_bearer) {
            'buyer'  => 'Pembeli (PT Arsikon)',
            default  => 'Vendor / Supplier',
        };
    }

    public function getOutstandingAttribute(): float
    {
        return (float) $this->items->sum(fn($item) => $item->outstanding);
    }
}
