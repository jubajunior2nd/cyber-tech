<?php

namespace App\Models;

use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * @property int $quantity
 * @property 'active'|'released'|'consumed'|'expired' $status
 * @property CarbonImmutable $expires_at
 */
#[Fillable(['inventory_stock_id', 'quantity', 'status', 'expires_at'])]
class InventoryReservation extends Model
{
    public const STATUSES = ['active', 'released', 'consumed', 'expired'];

    protected function casts(): array
    {
        return [
            'quantity' => 'integer',
            'expires_at' => 'immutable_datetime',
        ];
    }

    /**
     * @return BelongsTo<InventoryStock, $this>
     */
    public function stock(): BelongsTo
    {
        return $this->belongsTo(InventoryStock::class, 'inventory_stock_id');
    }

    /**
     * @return HasMany<InventoryMovement, $this>
     */
    public function movements(): HasMany
    {
        return $this->hasMany(InventoryMovement::class, 'inventory_reservation_id');
    }
}
