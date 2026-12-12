<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class MaterialRequest extends Model
{
    use HasFactory;

    protected $fillable = [
        'request_number',
        'from_warehouse_id',
        'to_warehouse_id',
        'requested_by_user_id',
        'approved_by_user_id',
        'approved_at',
        'status',
        'rejection_reason',
        'needed_at',
        'requested_as',
        'notes',
    ];

    protected $casts = [
        'needed_at'   => 'date',
        'approved_at' => 'datetime',
    ];

    public function getIsOverdueAttribute(): bool
    {
        if (!$this->needed_at) {
            return false;
        }

        return \Carbon\Carbon::parse($this->needed_at)->startOfDay()->lt(now()->startOfDay())
            && !in_array($this->status, ['fulfilled', 'rejected', 'cancelled']);
    }

    public function fromWarehouse(): BelongsTo
    {
        return $this->belongsTo(Warehouse::class, 'from_warehouse_id');
    }

    public function toWarehouse(): BelongsTo
    {
        return $this->belongsTo(Warehouse::class, 'to_warehouse_id');
    }

    public function requestedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'requested_by_user_id');
    }

    public function approvedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'approved_by_user_id');
    }

    public function items(): HasMany
    {
        return $this->hasMany(MaterialRequestItem::class);
    }

    public function materialUsages(): HasMany
    {
        return $this->hasMany(MaterialUsage::class);
    }

    public function distributions(): HasMany
    {
        return $this->hasMany(Distribution::class);
    }

    public function goodsReceipts(): HasMany
    {
        return $this->hasMany(GoodsReceipt::class);
    }

    public function purchaseOrders(): HasMany
    {
        return $this->hasMany(PurchaseOrder::class);
    }

    /**
     * Tanggal dibutuhkan efektif dari estimasi tiba PO Pengadaan yang disetujui,
     * atau fallback ke needed_at / usage_date item paling awal.
     */
    public function effectiveNeededAt(): ?\Carbon\Carbon
    {
        $poDate = $this->purchaseOrders
            ->whereNotIn('status', ['cancelled', 'draft'])
            ->pluck('expected_delivery')
            ->filter()
            ->sort()
            ->first();

        if ($poDate) {
            return \Carbon\Carbon::parse($poDate);
        }

        if ($this->needed_at) {
            return \Carbon\Carbon::parse($this->needed_at);
        }

        $itemUsageDate = $this->items
            ->pluck('usage_date')
            ->filter()
            ->sort()
            ->first();

        return $itemUsageDate ? \Carbon\Carbon::parse($itemUsageDate) : null;
    }

    public static function generateRequestNumber(): string
    {
        return \App\Services\DocumentNumberService::generate('MR', (int) date('Y'));
    }
}
