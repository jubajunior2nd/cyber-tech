<?php

namespace App\Http\Controllers\Catalog;

use App\Http\Controllers\Controller;
use App\Http\Requests\Catalog\DeleteProductMediaRequest;
use App\Http\Requests\Catalog\StoreProductMediaRequest;
use App\Models\Product;
use App\Models\ProductMedia;
use App\Services\Catalog\DeleteProductMedia;
use App\Services\Catalog\StoreProductMedia;
use App\Services\Catalog\ValidatedCatalogInput;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\UploadedFile;

class ProductMediaController extends Controller
{
    public function store(
        StoreProductMediaRequest $request,
        Product $product,
        StoreProductMedia $storeProductMedia,
    ): RedirectResponse {
        $image = $request->file('image');

        abort_unless($image instanceof UploadedFile, 422);

        $storeProductMedia->handle(
            $request->user(),
            $product,
            $image,
            ValidatedCatalogInput::productMedia($request->validated()),
        );

        return redirect()->route('catalog.products.edit', $product)->with('status', __('Product image added.'));
    }

    public function destroy(
        DeleteProductMediaRequest $request,
        Product $product,
        ProductMedia $media,
        DeleteProductMedia $deleteProductMedia,
    ): RedirectResponse {
        $deleteProductMedia->handle(
            $request->user(),
            $product,
            $media,
            ValidatedCatalogInput::productMediaDeletion($request->validated())['reason'],
        );

        return redirect()->route('catalog.products.edit', $product)->with('status', __('Product image removed.'));
    }
}
