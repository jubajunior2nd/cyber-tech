<?php

namespace App\Http\Controllers\Checkout;

use App\Http\Controllers\Controller;
use App\Http\Requests\Checkout\SaveTaxCategoryRequest;
use App\Models\TaxCategory;
use App\Services\Checkout\SaveTaxCategory;
use App\Services\Checkout\ValidatedCheckoutInput;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class TaxCategoryController extends Controller
{
    public function index(): View
    {
        return view('checkout.tax-categories.index', [
            'categories' => TaxCategory::query()->orderBy('name')->paginate(20),
        ]);
    }

    public function create(): View
    {
        return view('checkout.tax-categories.form', ['category' => null]);
    }

    public function store(SaveTaxCategoryRequest $request, SaveTaxCategory $saveTaxCategory): RedirectResponse
    {
        $category = $saveTaxCategory->handle(
            $request->user(),
            null,
            ValidatedCheckoutInput::taxCategory($request->validated()),
        );

        return redirect()->route('admin.checkout.tax-categories.edit', $category)
            ->with('status', __('Tax category created.'));
    }

    public function edit(TaxCategory $taxCategory): View
    {
        return view('checkout.tax-categories.form', ['category' => $taxCategory]);
    }

    public function update(
        SaveTaxCategoryRequest $request,
        TaxCategory $taxCategory,
        SaveTaxCategory $saveTaxCategory,
    ): RedirectResponse {
        $category = $saveTaxCategory->handle(
            $request->user(),
            $taxCategory,
            ValidatedCheckoutInput::taxCategory($request->validated()),
        );

        return redirect()->route('admin.checkout.tax-categories.edit', $category)
            ->with('status', __('Tax category updated.'));
    }
}
