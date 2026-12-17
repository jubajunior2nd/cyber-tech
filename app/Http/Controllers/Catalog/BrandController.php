<?php

namespace App\Http\Controllers\Catalog;

use App\Http\Controllers\Controller;
use App\Http\Requests\Catalog\SaveBrandRequest;
use App\Models\Brand;
use App\Services\Catalog\SaveBrand;
use App\Services\Catalog\ValidatedCatalogInput;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class BrandController extends Controller
{
    public function index(): View
    {
        return view('catalog.brands.index', [
            'brands' => Brand::query()->orderBy('name')->paginate(30),
        ]);
    }

    public function create(): View
    {
        return view('catalog.brands.form', ['brand' => null]);
    }

    public function store(SaveBrandRequest $request, SaveBrand $saveBrand): RedirectResponse
    {
        $brand = $saveBrand->handle($request->user(), null, ValidatedCatalogInput::brand($request->validated()));

        return redirect()->route('catalog.brands.edit', $brand)->with('status', __('Brand created.'));
    }

    public function edit(Brand $brand): View
    {
        return view('catalog.brands.form', ['brand' => $brand]);
    }

    public function update(
        SaveBrandRequest $request,
        Brand $brand,
        SaveBrand $saveBrand,
    ): RedirectResponse {
        $brand = $saveBrand->handle($request->user(), $brand, ValidatedCatalogInput::brand($request->validated()));

        return redirect()->route('catalog.brands.edit', $brand)->with('status', __('Brand updated.'));
    }
}
