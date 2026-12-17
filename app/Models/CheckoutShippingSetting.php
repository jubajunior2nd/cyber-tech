<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * @property numeric-string|null $flat_rate
 * @property numeric-string|null $tax_rate
 * @property bool|null $tax_inclusive
 */
#[Fillable(['setting_key', 'updated_by', 'country_code', 'flat_rate', 'delivery_estimate', 'tax_rate', 'tax_inclusive'])]
class CheckoutShippingSetting extends Model
{
    public const KEY = 'default';

    protected $primaryKey = 'setting_key';

    public $incrementing = false;

    protected $keyType = 'string';

    protected function casts(): array
    {
        return [
            'flat_rate' => 'decimal:2',
            'tax_rate' => 'decimal:2',
            'tax_inclusive' => 'boolean',
        ];
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function updater(): BelongsTo
    {
        return $this->belongsTo(User::class, 'updated_by');
    }
}
