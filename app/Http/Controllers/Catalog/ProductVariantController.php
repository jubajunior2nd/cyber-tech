<?php

namespace App\Http\Controllers\Catalog;

use App\Http\Controllers\Controller;
use App\Http\Requests\Catalog\SaveProductVariantRequest;
use App\Models\Product;
use App\Models\ProductVariant;
use App\Services\Catalog\SaveProductVariant;
use App\Services\Catalog\ValidatedCatalogInput;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class ProductVariantController extends Controller
{
    public function index(Product $product): View
    {
        return view('catalog.variants.index', [
            'product' => $product,
            'variants' => $product->variants()->with('options')->orderBy('sku')->paginate(30),
        ]);
    }

    public function create(Product $product): View
    {
        return view('catalog.variants.form', [
            'product' => $product,
            'variant' => null,
        ]);
    }

    public function store(
        SaveProductVariantRequest $request,
        Product $product,
        SaveProductVariant $saveVariant,
    ): RedirectResponse {
        $variant = $saveVariant->handle($request->user(), $product, null, ValidatedCatalogInput::variant($request->validated()));

        return redirect()
            ->route('catalog.products.variants.edit', [$product, $variant])
            ->with('status', __('Product variant created.'));
    }

    public function edit(Product $product, ProductVariant $variant): View
    {
        abort_unless($variant->product_id === $product->getKey(), 404);
        $variant->load('options');

        return view('catalog.variants.form', [
            'product' => $product,
            'variant' => $variant,
        ]);
    }

    public function update(
        SaveProductVariantRequest $request,
        Product $product,
        ProductVariant $variant,
        SaveProductVariant $saveVariant,
    ): RedirectResponse {
        $variant = $saveVariant->handle($request->user(), $product, $variant, ValidatedCatalogInput::variant($request->validated()));

        return redirect()
            ->route('catalog.products.variants.edit', [$product, $variant])
            ->with('status', __('Product variant updated.'));
    }
}
