<?php

namespace App\Services\Catalog;

use App\Models\Product;
use App\Models\ProductMedia;
use App\Models\User;
use App\Services\Identity\AuditLogger;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use RuntimeException;

class DeleteProductMedia
{
    public function __construct(private readonly AuditLogger $auditLogger) {}

    public function handle(User $actor, Product $product, ProductMedia $media, string $reason): void
    {
        Gate::forUser($actor)->authorize('catalog.products.update');

        $reason = trim($reason);

        if ($reason === '') {
            throw ValidationException::withMessages(['reason' => __('A reason is required.')]);
        }

        $productId = (int) $product->getKey();
        $mediaId = (int) $media->getKey();

        $deletedMedia = DB::transaction(function () use ($actor, $productId, $mediaId, $reason): ProductMedia {
            Gate::forUser($actor)->authorize('catalog.products.update');

            $lockedProduct = Product::query()->lockForUpdate()->findOrFail($productId);
            $lockedMedia = $lockedProduct->media()->lockForUpdate()->findOrFail($mediaId);

            $this->auditLogger->record(
                $actor,
                'catalog.product_media.deleted',
                $lockedMedia,
                [
                    'product_id' => $productId,
                    'alt_text' => $lockedMedia->alt_text,
                    'sort_order' => $lockedMedia->sort_order,
                ],
                null,
                $reason,
            );

            $lockedMedia->delete();

            return $lockedMedia;
        });

        if ($deletedMedia->disk !== 'public') {
            throw new RuntimeException('Product media is configured on an unsupported storage disk.');
        }

        if (! Storage::disk('public')->delete($deletedMedia->path)) {
            throw new RuntimeException('Unable to remove the product image from storage.');
        }
    }
}
