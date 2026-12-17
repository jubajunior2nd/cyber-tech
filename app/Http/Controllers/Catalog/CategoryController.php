<?php

namespace App\Http\Controllers\Catalog;

use App\Http\Controllers\Controller;
use App\Http\Requests\Catalog\SaveCategoryRequest;
use App\Models\Category;
use App\Services\Catalog\SaveCategory;
use App\Services\Catalog\ValidatedCatalogInput;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class CategoryController extends Controller
{
    public function index(): View
    {
        return view('catalog.categories.index', [
            'categories' => Category::query()->orderBy('name')->paginate(30),
        ]);
    }

    public function create(): View
    {
        return view('catalog.categories.form', ['category' => null]);
    }

    public function store(SaveCategoryRequest $request, SaveCategory $saveCategory): RedirectResponse
    {
        $category = $saveCategory->handle($request->user(), null, ValidatedCatalogInput::category($request->validated()));

        return redirect()->route('catalog.categories.edit', $category)->with('status', __('Category created.'));
    }

    public function edit(Category $category): View
    {
        return view('catalog.categories.form', ['category' => $category]);
    }

    public function update(
        SaveCategoryRequest $request,
        Category $category,
        SaveCategory $saveCategory,
    ): RedirectResponse {
        $category = $saveCategory->handle($request->user(), $category, ValidatedCatalogInput::category($request->validated()));

        return redirect()->route('catalog.categories.edit', $category)->with('status', __('Category updated.'));
    }
}
