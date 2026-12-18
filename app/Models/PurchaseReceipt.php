<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class PurchaseReceipt extends Model
{
    use HasFactory;

    protected $fillable = [
        'purchase_order_id',
        'project_id',
        'project_name',
        'supplier_id',
        'supplier_name',
        'receipt_number',
        'receipt_date',
        'due_date',
        'day_label',
        'image_path',
        'items_subtotal',
        'global_discount',
        'shipping_fee',
        'additional_fee',
        'additional_fee_notes',
        'total_amount',
        'balance_shortage',
        'payment_status',
        'processed_at',
        'processed_by',
        'payment_source',
        'settlement_source',
        'paid_by_name',
        'notes',
        'created_by',
    ];

    public function getIsTalanganAttribute(): bool
    {
        return $this->payment_source === 'personal_advance' || !empty($this->paid_by_name);
    }

    public function getIsPiutangAttribute(): bool
    {
        return $this->payment_status === 'piutang';
    }

    public function getDeductedProjectCashAttribute(): bool
    {
        if ($this->payment_status !== 'paid' || $this->is_talangan) {
            return false;
        }

        if ($this->settlement_source === 'central_payment') {
            return false;
        }

        return $this->settlement_source === 'project_cash' || $this->payment_source === 'project_cash';
    }

    public function getPaymentSourceLabelAttribute(): string
    {
        if ($this->is_talangan) {
            return 'Talangan Pribadi' . ($this->paid_by_name ? " ({$this->paid_by_name})" : '');
        }
        if ($this->payment_source === 'piutang') {
            if ($this->payment_status === 'paid' && $this->settlement_source === 'central_payment') {
                return 'Piutang Toko (Dilunasi Pusat)';
            }
            if ($this->payment_status === 'paid' && $this->settlement_source === 'project_cash') {
                return 'Piutang Toko (Dilunasi Kas Proyek)';
            }
            return 'Piutang Toko / Tempo';
        }
        return 'Kas Operasional Proyek';
    }

    protected $casts = [
        'receipt_date'         => 'date',
        'due_date'             => 'date',
        'processed_at'         => 'datetime',
        'items_subtotal'       => 'decimal:2',
        'global_discount'      => 'decimal:2',
        'shipping_fee'         => 'decimal:2',
        'additional_fee'       => 'decimal:2',
        'total_amount'         => 'decimal:2',
        'balance_shortage'     => 'decimal:2',
    ];

    public function getStatusLabelAttribute(): string
    {
        return match($this->payment_status) {
            'paid'            => 'TERCATAT (Lunas)',
            'piutang'         => 'PIUTANG (Belum Lunas)',
            'waiting_balance' => 'MENUNGGU SALDO',
            'unpaid'          => 'Belum Dibayar',
            'cancelled'       => 'Dibatalkan',
            default           => 'Belum Dibayar',
        };
    }

    public function getStatusColorAttribute(): string
    {
        return match($this->payment_status) {
            'paid'            => 'success',
            'piutang'         => 'danger',
            'waiting_balance' => 'warning',
            'unpaid'          => 'warning',
            'cancelled'       => 'danger',
            default           => 'warning',
        };
    }

    public function getIsWaitingBalanceAttribute(): bool
    {
        return $this->payment_status === 'waiting_balance';
    }

    public function processor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'processed_by');
    }

    public function purchaseOrder(): BelongsTo
    {
        return $this->belongsTo(PurchaseOrder::class);
    }

    public function project(): BelongsTo
    {
        return $this->belongsTo(Project::class);
    }

    public function supplier(): BelongsTo
    {
        return $this->belongsTo(Supplier::class);
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function items(): HasMany
    {
        return $this->hasMany(PurchaseReceiptItem::class);
    }

    public function goodsReceipts(): HasMany
    {
        return $this->hasMany(GoodsReceipt::class, 'purchase_receipt_id');
    }
}
