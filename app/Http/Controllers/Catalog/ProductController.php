<?php

namespace App\Http\Controllers\Catalog;

use App\Http\Controllers\Controller;
use App\Http\Requests\Catalog\SaveProductRequest;
use App\Models\Brand;
use App\Models\Category;
use App\Models\Product;
use App\Models\TaxCategory;
use App\Services\Catalog\SaveProduct;
use App\Services\Catalog\ValidatedCatalogInput;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class ProductController extends Controller
{
    public function index(): View
    {
        return view('catalog.products.index', [
            'products' => Product::query()
                ->with(['brand', 'categories', 'media'])
                ->withCount(['variants' => fn ($query) => $query->where('is_active', true)])
                ->latest()
                ->paginate(20),
        ]);
    }

    public function create(): View
    {
        return view('catalog.products.form', [
            'product' => null,
            'brands' => Brand::query()->where('is_active', true)->orderBy('name')->get(),
            'categories' => Category::query()->where('is_active', true)->orderBy('name')->get(),
            'taxCategories' => $this->taxCategories(),
        ]);
    }

    public function store(SaveProductRequest $request, SaveProduct $saveProduct): RedirectResponse
    {
        $product = $saveProduct->handle($request->user(), null, ValidatedCatalogInput::product($request->validated()));

        return redirect()
            ->route('catalog.products.edit', $product)
            ->with('status', __('Product created. Add at least one variant before publishing.'));
    }

    public function edit(Product $product): View
    {
        $product->load(['brand', 'categories', 'variants', 'media']);

        return view('catalog.products.form', [
            'product' => $product,
            'brands' => Brand::query()->where('is_active', true)->orderBy('name')->get(),
            'categories' => Category::query()->where('is_active', true)->orderBy('name')->get(),
            'taxCategories' => $this->taxCategories(),
        ]);
    }

    public function update(
        SaveProductRequest $request,
        Product $product,
        SaveProduct $saveProduct,
    ): RedirectResponse {
        $product = $saveProduct->handle($request->user(), $product, ValidatedCatalogInput::product($request->validated()));

        return redirect()
            ->route('catalog.products.edit', $product)
            ->with('status', __('Product updated.'));
    }

    /**
     * @return Collection<int, TaxCategory>
     */
    private function taxCategories(): Collection
    {
        return request()->user()?->can('catalog.tax.assign')
            ? TaxCategory::query()->where('is_active', true)->orderBy('name')->get()
            : new Collection;
    }
}
