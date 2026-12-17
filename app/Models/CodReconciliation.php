<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use LogicException;

#[Fillable([
    'cod_collection_id',
    'reconciled_by',
    'expected_amount',
    'reconciled_amount',
    'reason',
    'reconciled_at',
])]
class CodReconciliation extends Model
{
    public const UPDATED_AT = null;

    protected function casts(): array
    {
        return [
            'expected_amount' => 'decimal:2',
            'reconciled_amount' => 'decimal:2',
            'reconciled_at' => 'immutable_datetime',
            'created_at' => 'immutable_datetime',
        ];
    }

    protected static function booted(): void
    {
        static::updating(fn () => throw new LogicException('COD reconciliation records are immutable.'));
        static::deleting(fn () => throw new LogicException('COD reconciliation records cannot be deleted.'));
    }

    /**
     * @return BelongsTo<CodCollection, $this>
     */
    public function collection(): BelongsTo
    {
        return $this->belongsTo(CodCollection::class, 'cod_collection_id');
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function reconciler(): BelongsTo
    {
        return $this->belongsTo(User::class, 'reconciled_by');
    }
}
