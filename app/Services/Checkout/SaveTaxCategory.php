<?php

namespace App\Services\Checkout;

use App\Models\TaxCategory;
use App\Models\User;
use App\Services\Identity\AuditLogger;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;

class SaveTaxCategory
{
    public function __construct(private readonly AuditLogger $auditLogger) {}

    /**
     * @param  array{code: string, name: string, rate: string, is_active: bool|int|string, reason: string}  $data
     */
    public function handle(User $actor, ?TaxCategory $category, array $data): TaxCategory
    {
        return DB::transaction(function () use ($actor, $category, $data): TaxCategory {
            Gate::forUser($actor)->authorize('checkout.tax.manage');

            if ($category !== null) {
                $category = TaxCategory::query()->lockForUpdate()->whereKey($category->getKey())->firstOrFail();
            } else {
                $category = new TaxCategory;
            }

            $before = $category->exists ? $this->snapshot($category) : null;
            $category->fill([
                'code' => $data['code'],
                'name' => $data['name'],
                'rate' => $data['rate'],
                'is_active' => filter_var($data['is_active'], FILTER_VALIDATE_BOOLEAN),
                'updated_by' => $actor->getKey(),
            ]);

            if (! $category->exists) {
                $category->created_by = $actor->getKey();
            }

            $category->save();
            $this->auditLogger->record(
                $actor,
                $before === null ? 'checkout.tax-category.created' : 'checkout.tax-category.updated',
                $category,
                $before,
                $this->snapshot($category),
                $data['reason'],
            );

            return $category;
        });
    }

    /**
     * @return array<string, mixed>
     */
    private function snapshot(TaxCategory $category): array
    {
        return [
            'code' => $category->code,
            'name' => $category->name,
            'rate' => $category->rate,
            'is_active' => $category->is_active,
        ];
    }
}
