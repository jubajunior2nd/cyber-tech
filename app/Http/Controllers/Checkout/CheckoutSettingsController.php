<?php

namespace App\Http\Controllers\Checkout;

use App\Http\Controllers\Controller;
use App\Http\Requests\Checkout\SaveShippingSettingsRequest;
use App\Models\CheckoutShippingSetting;
use App\Services\Checkout\SaveShippingSettings;
use App\Services\Checkout\ValidatedCheckoutInput;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class CheckoutSettingsController extends Controller
{
    public function edit(): View
    {
        $settings = CheckoutShippingSetting::query()->firstOrCreate(
            ['setting_key' => CheckoutShippingSetting::KEY],
            ['country_code' => 'BD'],
        );

        return view('checkout.settings.edit', ['settings' => $settings]);
    }

    public function update(
        SaveShippingSettingsRequest $request,
        SaveShippingSettings $saveShippingSettings,
    ): RedirectResponse {
        $saveShippingSettings->handle($request->user(), ValidatedCheckoutInput::shipping($request->validated()));

        return redirect()->route('admin.checkout.settings.edit')->with('status', __('Checkout settings saved.'));
    }
}
