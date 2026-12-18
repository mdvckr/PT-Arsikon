<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class GoodsReceiptItem extends Model
{
    use HasFactory;

    protected $fillable = [
        'goods_receipt_id',
        'item_type',
        'purchase_order_item_id',
        'material_request_item_id',
        'purchase_receipt_item_id',
        'po_delivery_schedule_id',
        'stage_reference',
        'material_id',
        'tool_id',
        'custom_sku',
        'category_id',
        'custom_type',
        'qty_shipped',
        'qty_received',
        'qty_damaged',
        'qty_missing',
        'missing_status',
        'missing_action',
        'condition',
        'unit_price',
        'notes',
    ];

    protected $casts = [
        'qty_shipped'  => 'decimal:2',
        'qty_received' => 'decimal:2',
        'qty_damaged'  => 'decimal:2',
        'qty_missing'  => 'decimal:2',
        'unit_price'   => 'decimal:2',
    ];

    public function goodsReceipt(): BelongsTo
    {
        return $this->belongsTo(GoodsReceipt::class);
    }

    public function material(): BelongsTo
    {
        return $this->belongsTo(Material::class);
    }

    public function purchaseReceiptItem(): BelongsTo
    {
        return $this->belongsTo(PurchaseReceiptItem::class);
    }

    public function tool(): BelongsTo
    {
        return $this->belongsTo(Tool::class);
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(Category::class);
    }

    public function purchaseOrderItem(): BelongsTo
    {
        return $this->belongsTo(PurchaseOrderItem::class);
    }

    public function materialRequestItem(): BelongsTo
    {
        return $this->belongsTo(MaterialRequestItem::class);
    }

    public function deliverySchedule(): BelongsTo
    {
        return $this->belongsTo(PoDeliverySchedule::class, 'po_delivery_schedule_id');
    }

    public function isTool(): bool
    {
        return $this->item_type === 'tool' || !empty($this->tool_id) || ($this->purchaseOrderItem && $this->purchaseOrderItem->isTool()) || ($this->materialRequestItem && $this->materialRequestItem->isTool());
    }

    public function getItemNameAttribute(): string
    {
        if ($this->isTool()) {
            return $this->tool?->name ?? $this->purchaseOrderItem?->displayName() ?? $this->materialRequestItem?->displayName() ?? ('Alat #' . $this->tool_id);
        }
        return $this->material?->name ?? $this->purchaseOrderItem?->displayName() ?? $this->materialRequestItem?->displayName() ?? ('Material #' . $this->material_id);
    }

    public function getItemCodeAttribute(): string
    {
        if ($this->isTool()) {
            return $this->tool?->code ?? $this->custom_sku ?? '-';
        }
        return $this->material?->sku ?? $this->material?->code ?? $this->custom_sku ?? '-';
    }

    public function getItemUnitAttribute(): string
    {
        if ($this->isTool()) {
            return 'Unit';
        }
        return $this->material?->unit?->abbreviation ?? 'Unit';
    }

    // Alias attribute agar DailyLogController yang pakai 'quantity_received' tetap bisa berjalan
    public function getQuantityReceivedAttribute(): float
    {
        return (float) $this->qty_received;
    }

    // Alias untuk 'quantity' dipakai di show.blade.php
    public function getQuantityAttribute(): float
    {
        return (float) $this->qty_received;
    }
}
