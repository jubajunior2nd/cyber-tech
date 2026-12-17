<?php

namespace App\Services\Catalog;

use App\Models\Product;
use App\Models\ProductMedia;
use App\Models\User;
use App\Services\Identity\AuditLogger;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use RuntimeException;

class StoreProductMedia
{
    private const MAX_MEDIA_PER_PRODUCT = 20;

    public function __construct(private readonly AuditLogger $auditLogger) {}

    /**
     * @param  array{alt_text: string, reason: string}  $data
     */
    public function handle(User $actor, Product $product, UploadedFile $image, array $data): ProductMedia
    {
        Gate::forUser($actor)->authorize('catalog.products.update');

        $altText = trim($data['alt_text']);
        $reason = trim($data['reason']);

        if ($altText === '') {
            throw ValidationException::withMessages(['alt_text' => __('Alternative text is required.')]);
        }

        if ($reason === '') {
            throw ValidationException::withMessages(['reason' => __('A reason is required.')]);
        }

        $productId = (int) $product->getKey();
        $path = $image->store("products/{$productId}", 'public');

        if (! is_string($path)) {
            throw new RuntimeException('Unable to store the uploaded product image.');
        }

        $persisted = false;

        try {
            $media = DB::transaction(function () use ($actor, $productId, $path, $altText, $reason): ProductMedia {
                Gate::forUser($actor)->authorize('catalog.products.update');

                $lockedProduct = Product::query()->lockForUpdate()->findOrFail($productId);

                if ($lockedProduct->media()->count() >= self::MAX_MEDIA_PER_PRODUCT) {
                    throw ValidationException::withMessages([
                        'image' => __('A product can have up to :count images.', ['count' => self::MAX_MEDIA_PER_PRODUCT]),
                    ]);
                }

                $sortOrder = (int) ($lockedProduct->media()->max('sort_order') ?? -1) + 1;
                $media = $lockedProduct->media()->create([
                    'created_by' => $actor->getKey(),
                    'disk' => 'public',
                    'path' => $path,
                    'alt_text' => $altText,
                    'sort_order' => $sortOrder,
                ]);

                $this->auditLogger->record(
                    $actor,
                    'catalog.product_media.created',
                    $media,
                    null,
                    [
                        'product_id' => $productId,
                        'alt_text' => $altText,
                        'sort_order' => $sortOrder,
                    ],
                    $reason,
                );

                return $media;
            });

            $persisted = true;

            return $media;
        } finally {
            if (! $persisted && ! Storage::disk('public')->delete($path)) {
                throw new RuntimeException('Unable to clean up the uploaded product image after a failed save.');
            }
        }
    }
}
