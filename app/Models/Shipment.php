<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

/**
 * @property 'unassigned'|'assigned'|'out_for_delivery'|'delivered'|'failed'|'cancelled' $status
 */
#[Fillable([
    'order_id',
    'delivery_agent_id',
    'assigned_by',
    'status',
    'assigned_at',
    'out_for_delivery_at',
    'delivered_at',
])]
class Shipment extends Model
{
    public const STATUSES = ['unassigned', 'assigned', 'out_for_delivery', 'delivered', 'failed', 'cancelled'];

    protected function casts(): array
    {
        return [
            'assigned_at' => 'immutable_datetime',
            'out_for_delivery_at' => 'immutable_datetime',
            'delivered_at' => 'immutable_datetime',
        ];
    }

    /**
     * @return BelongsTo<Order, $this>
     */
    public function order(): BelongsTo
    {
        return $this->belongsTo(Order::class);
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function deliveryAgent(): BelongsTo
    {
        return $this->belongsTo(User::class, 'delivery_agent_id');
    }

    /**
     * @return HasMany<ShipmentEvent, $this>
     */
    public function events(): HasMany
    {
        return $this->hasMany(ShipmentEvent::class)->orderBy('id');
    }

    /**
     * @return HasOne<CodCollection, $this>
     */
    public function codCollection(): HasOne
    {
        return $this->hasOne(CodCollection::class);
    }
}
