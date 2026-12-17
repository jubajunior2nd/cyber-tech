<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasOne;
use LogicException;

/**
 * @property numeric-string $expected_amount
 * @property numeric-string $collected_amount
 */
#[Fillable(['order_id', 'shipment_id', 'collected_by', 'expected_amount', 'collected_amount', 'collected_at'])]
class CodCollection extends Model
{
    public const UPDATED_AT = null;

    protected function casts(): array
    {
        return [
            'expected_amount' => 'decimal:2',
            'collected_amount' => 'decimal:2',
            'collected_at' => 'immutable_datetime',
            'created_at' => 'immutable_datetime',
        ];
    }

    protected static function booted(): void
    {
        static::updating(fn () => throw new LogicException('COD collection records are immutable.'));
        static::deleting(fn () => throw new LogicException('COD collection records cannot be deleted.'));
    }

    /**
     * @return BelongsTo<Order, $this>
     */
    public function order(): BelongsTo
    {
        return $this->belongsTo(Order::class);
    }

    /**
     * @return BelongsTo<Shipment, $this>
     */
    public function shipment(): BelongsTo
    {
        return $this->belongsTo(Shipment::class);
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function collector(): BelongsTo
    {
        return $this->belongsTo(User::class, 'collected_by');
    }

    /**
     * @return HasOne<CodReconciliation, $this>
     */
    public function reconciliation(): HasOne
    {
        return $this->hasOne(CodReconciliation::class);
    }
}
