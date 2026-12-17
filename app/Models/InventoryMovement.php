<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use LogicException;

#[Fillable([
    'inventory_stock_id',
    'inventory_reservation_id',
    'actor_id',
    'type',
    'quantity_delta',
    'reserved_delta',
    'reason',
])]
class InventoryMovement extends Model
{
    public const TYPES = ['adjustment', 'reserved', 'released', 'consumed', 'expired'];

    public const UPDATED_AT = null;

    protected static function booted(): void
    {
        static::updating(fn () => throw new LogicException('Inventory movements are immutable.'));
        static::deleting(fn () => throw new LogicException('Inventory movements cannot be deleted.'));
    }

    /**
     * @return BelongsTo<InventoryStock, $this>
     */
    public function stock(): BelongsTo
    {
        return $this->belongsTo(InventoryStock::class, 'inventory_stock_id');
    }

    /**
     * @return BelongsTo<InventoryReservation, $this>
     */
    public function reservation(): BelongsTo
    {
        return $this->belongsTo(InventoryReservation::class, 'inventory_reservation_id');
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function actor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'actor_id');
    }
}
