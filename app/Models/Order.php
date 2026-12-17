<?php

namespace App\Models;

use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use LogicException;

/**
 * @property 'placed'|'cancelled'|'expired' $status
 * @property 'cod_pending'|'cod_collected'|'paid' $payment_status
 * @property 'unassigned'|'assigned'|'out_for_delivery'|'delivered'|'failed'|'cancelled' $fulfillment_status
 * @property numeric-string $grand_total
 * @property CarbonImmutable $reservation_expires_at
 * @property CarbonImmutable|null $guest_lookup_token_used_at
 */
#[Fillable([
    'order_number',
    'user_id',
    'guest_lookup_token_hash',
    'guest_lookup_token_used_at',
    'status',
    'payment_status',
    'fulfillment_status',
    'recipient_name',
    'recipient_email',
    'recipient_phone',
    'address_line1',
    'address_line2',
    'district',
    'city',
    'postal_code',
    'country_code',
    'currency',
    'product_subtotal',
    'product_tax_total',
    'shipping_amount',
    'shipping_tax_amount',
    'shipping_tax_rate',
    'shipping_tax_inclusive',
    'grand_total',
    'reservation_expires_at',
])]
class Order extends Model
{
    private const IMMUTABLE_FIELDS = [
        'order_number',
        'user_id',
        'guest_lookup_token_hash',
        'recipient_name',
        'recipient_email',
        'recipient_phone',
        'address_line1',
        'address_line2',
        'district',
        'city',
        'postal_code',
        'country_code',
        'currency',
        'product_subtotal',
        'product_tax_total',
        'shipping_amount',
        'shipping_tax_amount',
        'shipping_tax_rate',
        'shipping_tax_inclusive',
        'grand_total',
        'reservation_expires_at',
    ];

    public const STATUSES = ['placed', 'cancelled', 'expired'];

    public const PAYMENT_STATUSES = ['cod_pending', 'cod_collected', 'paid'];

    public const FULFILLMENT_STATUSES = [
        'unassigned',
        'assigned',
        'out_for_delivery',
        'delivered',
        'failed',
        'cancelled',
    ];

    protected function casts(): array
    {
        return [
            'product_subtotal' => 'decimal:2',
            'product_tax_total' => 'decimal:2',
            'shipping_amount' => 'decimal:2',
            'shipping_tax_amount' => 'decimal:2',
            'shipping_tax_rate' => 'decimal:2',
            'shipping_tax_inclusive' => 'boolean',
            'grand_total' => 'decimal:2',
            'reservation_expires_at' => 'immutable_datetime',
            'guest_lookup_token_used_at' => 'immutable_datetime',
        ];
    }

    protected static function booted(): void
    {
        static::updating(function (Order $order): void {
            if ($order->isDirty(self::IMMUTABLE_FIELDS)) {
                throw new LogicException('Order purchase snapshots are immutable.');
            }
        });
        static::deleting(fn () => throw new LogicException('Orders cannot be deleted.'));
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function customer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    /**
     * @return HasMany<OrderItem, $this>
     */
    public function items(): HasMany
    {
        return $this->hasMany(OrderItem::class)->orderBy('id');
    }

    /**
     * @return HasMany<OrderStatusHistory, $this>
     */
    public function statusHistory(): HasMany
    {
        return $this->hasMany(OrderStatusHistory::class)->orderBy('id');
    }

    /**
     * @return HasOne<Shipment, $this>
     */
    public function shipment(): HasOne
    {
        return $this->hasOne(Shipment::class);
    }

    /**
     * @return HasOne<CodCollection, $this>
     */
    public function codCollection(): HasOne
    {
        return $this->hasOne(CodCollection::class);
    }
}
