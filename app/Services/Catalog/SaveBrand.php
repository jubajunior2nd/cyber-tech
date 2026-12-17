<?php

namespace App\Services\Catalog;

use App\Models\Brand;
use App\Models\User;
use App\Services\Identity\AuditLogger;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Str;

class SaveBrand
{
    public function __construct(private readonly AuditLogger $auditLogger) {}

    /**
     * @param  array{name: string, is_active: bool, reason: string}  $data
     */
    public function handle(User $actor, ?Brand $brand, array $data): Brand
    {
        return DB::transaction(function () use ($actor, $brand, $data): Brand {
            Gate::forUser($actor)->authorize('catalog.brands.manage');

            if ($brand !== null) {
                $brand = Brand::query()->lockForUpdate()->whereKey($brand->getKey())->firstOrFail();
            } else {
                $brand = new Brand;
            }

            $before = $brand->exists ? $this->snapshot($brand) : null;
            $brand->fill([
                'name' => $data['name'],
                'is_active' => $data['is_active'],
            ]);

            if (! $brand->exists) {
                $brand->slug = (string) Str::uuid();
                $brand->save();
                $brand->slug = Str::slug($brand->name).'-'.$brand->getKey();
            }

            $brand->save();

            $this->auditLogger->record(
                $actor,
                $before === null ? 'catalog.brand.created' : 'catalog.brand.updated',
                $brand,
                $before,
                $this->snapshot($brand),
                $data['reason'],
            );

            return $brand;
        });
    }

    /**
     * @return array<string, mixed>
     */
    private function snapshot(Brand $brand): array
    {
        return [
            'name' => $brand->name,
            'slug' => $brand->slug,
            'is_active' => $brand->is_active,
        ];
    }
}
