<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use LogicException;

#[Fillable([
    'order_id',
    'product_id',
    'product_variant_id',
    'inventory_reservation_id',
    'product_name',
    'sku',
    'variant_options',
    'unit_price',
    'quantity',
    'line_total',
    'tax_category_code',
    'tax_category_name',
    'tax_rate',
    'included_tax',
])]
class OrderItem extends Model
{
    protected function casts(): array
    {
        return [
            'variant_options' => 'array',
            'unit_price' => 'decimal:2',
            'quantity' => 'integer',
            'line_total' => 'decimal:2',
            'tax_rate' => 'decimal:2',
            'included_tax' => 'decimal:2',
        ];
    }

    protected static function booted(): void
    {
        static::updating(fn () => throw new LogicException('Order item snapshots are immutable.'));
        static::deleting(fn () => throw new LogicException('Order item snapshots cannot be deleted.'));
    }

    /**
     * @return BelongsTo<Order, $this>
     */
    public function order(): BelongsTo
    {
        return $this->belongsTo(Order::class);
    }

    /**
     * @return BelongsTo<InventoryReservation, $this>
     */
    public function reservation(): BelongsTo
    {
        return $this->belongsTo(InventoryReservation::class, 'inventory_reservation_id');
    }
}
