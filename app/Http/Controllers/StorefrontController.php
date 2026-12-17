<?php

namespace App\Http\Controllers;

use App\Models\Category;
use App\Models\Product;
use App\Support\ShopCurrency;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use LogicException;

class StorefrontController extends Controller
{
    public function index(Request $request): View
    {
        $filters = $request->validate([
            'q' => ['nullable', 'string', 'max:100'],
            'category' => [
                'nullable',
                'string',
                'max:255',
                Rule::exists('categories', 'slug')->where('is_active', true),
            ],
        ]);

        $search = $filters['q'] ?? null;
        $categorySlug = $filters['category'] ?? null;

        if (($search !== null && ! is_string($search)) || ($categorySlug !== null && ! is_string($categorySlug))) {
            throw new LogicException('Validated storefront filters are malformed.');
        }

        $currency = ShopCurrency::code();
        $products = Product::query()
            ->where('status', 'active')
            ->whereHas('variants', fn (Builder $variants) => $variants
                ->where('is_active', true)
                ->where('currency', $currency))
            ->when($search !== null && $search !== '', function (Builder $products) use ($search): void {
                $products->where(function (Builder $query) use ($search): void {
                    $query->where('name', 'like', "%{$search}%")
                        ->orWhere('description', 'like', "%{$search}%");
                });
            })
            ->when($categorySlug !== null, fn (Builder $products) => $products->whereHas(
                'categories',
                fn (Builder $categories) => $categories
                    ->where('categories.slug', $categorySlug)
                    ->where('categories.is_active', true),
            ))
            ->with([
                'brand' => fn ($brand) => $brand->where('is_active', true),
                'categories' => fn ($categories) => $categories->where('categories.is_active', true),
                'media',
                'variants' => fn ($variants) => $variants
                    ->where('is_active', true)
                    ->where('currency', $currency)
                    ->orderBy('price'),
            ])
            ->latest()
            ->paginate(12)
            ->withQueryString();

        $products->getCollection()->each(
            fn (Product $product): Product => $product->setAttribute(
                'lowest_active_price',
                $product->variants->first()?->price,
            ),
        );

        return view('storefront.index', [
            'products' => $products,
            'categories' => Category::query()->where('is_active', true)->orderBy('name')->get(),
            'selectedCategory' => $categorySlug === null
                ? null
                : Category::query()->where('slug', $categorySlug)->where('is_active', true)->firstOrFail(),
            'search' => $search,
            'currency' => $currency,
        ]);
    }

    public function show(string $slug): View
    {
        $currency = ShopCurrency::code();

        $product = Product::query()
            ->where('slug', $slug)
            ->where('status', 'active')
            ->whereHas('variants', fn (Builder $variants) => $variants
                ->where('is_active', true)
                ->where('currency', $currency))
            ->with([
                'brand' => fn ($brand) => $brand->where('is_active', true),
                'categories' => fn ($categories) => $categories->where('categories.is_active', true),
                'media',
                'variants' => fn ($variants) => $variants
                    ->where('is_active', true)
                    ->where('currency', $currency)
                    ->with('options')
                    ->orderBy('sku'),
            ])
            ->firstOrFail();

        return view('storefront.show', [
            'product' => $product,
            'currency' => $currency,
        ]);
    }
}
