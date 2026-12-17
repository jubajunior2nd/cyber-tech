<?php

namespace App\Services\Catalog;

use App\Models\Category;
use App\Models\User;
use App\Services\Identity\AuditLogger;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Str;

class SaveCategory
{
    public function __construct(private readonly AuditLogger $auditLogger) {}

    /**
     * @param  array{name: string, description?: string|null, is_active: bool, reason: string}  $data
     */
    public function handle(User $actor, ?Category $category, array $data): Category
    {
        return DB::transaction(function () use ($actor, $category, $data): Category {
            Gate::forUser($actor)->authorize('catalog.categories.manage');

            if ($category !== null) {
                $category = Category::query()->lockForUpdate()->whereKey($category->getKey())->firstOrFail();
            } else {
                $category = new Category;
            }

            $before = $category->exists ? $this->snapshot($category) : null;
            $category->fill([
                'name' => $data['name'],
                'description' => $data['description'] ?? null,
                'is_active' => $data['is_active'],
            ]);

            if (! $category->exists) {
                $category->slug = (string) Str::uuid();
                $category->save();
                $category->slug = Str::slug($category->name).'-'.$category->getKey();
            }

            $category->save();

            $this->auditLogger->record(
                $actor,
                $before === null ? 'catalog.category.created' : 'catalog.category.updated',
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
    private function snapshot(Category $category): array
    {
        return [
            'name' => $category->name,
            'slug' => $category->slug,
            'description' => $category->description,
            'is_active' => $category->is_active,
        ];
    }
}
