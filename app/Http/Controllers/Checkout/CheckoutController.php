<?php

namespace App\Http\Controllers\Checkout;

use App\Http\Controllers\Controller;
use App\Http\Requests\Checkout\CheckoutValidationRequest;
use App\Models\CustomerAddress;
use App\Models\User;
use App\Services\Checkout\CartService;
use App\Services\Checkout\CheckoutQuoteService;
use App\Services\Orders\GuestOrderAccess;
use App\Services\Orders\PlaceCodOrder;
use App\Support\ShopCurrency;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class CheckoutController extends Controller
{
    public function show(
        Request $request,
        CartService $cartService,
        CheckoutQuoteService $quoteService,
    ): View|RedirectResponse {
        $cart = $cartService->current($request);

        if ($cart === null || $cart->items->isEmpty()) {
            return redirect()->route('cart.index')->withErrors([
                'cart' => __('Your cart is empty. Add a product before checkout.'),
            ]);
        }

        $user = $request->user();
        $selectedAddress = null;

        if ($request->query->has('address')) {
            $addressId = filter_var($request->query('address'), FILTER_VALIDATE_INT, [
                'options' => ['min_range' => 1],
            ]);

            abort_unless($user instanceof User && is_int($addressId), 404);
            $selectedAddress = $user->customerAddresses()->whereKey($addressId)->firstOrFail();
        } elseif ($user instanceof User) {
            $selectedAddress = $user->customerAddresses()
                ->whereNotNull('is_default')
                ->first();
        }

        $details = [
            'name' => $user instanceof User ? $user->name : '',
            'email' => $user instanceof User ? $user->email : '',
            'phone' => $user instanceof User ? $user->phone : '',
            'address_line1' => '',
            'address_line2' => '',
            'district' => '',
            'city' => '',
            'postal_code' => '',
        ];

        if ($selectedAddress instanceof CustomerAddress) {
            $details['name'] = $selectedAddress->recipient_name;
            $details['phone'] = $selectedAddress->recipient_phone;
            $details['address_line1'] = $selectedAddress->address_line1;
            $details['address_line2'] = $selectedAddress->address_line2 ?? '';
            $details['district'] = $selectedAddress->district;
            $details['city'] = $selectedAddress->city;
            $details['postal_code'] = $selectedAddress->postal_code ?? '';
        }

        return view('checkout.checkout', [
            'cart' => $cart,
            'configured' => $quoteService->configurationComplete($cart),
            'currency' => ShopCurrency::code(),
            'selectedAddress' => $selectedAddress,
            'details' => $details,
        ]);
    }

    public function validate(
        CheckoutValidationRequest $request,
        CheckoutQuoteService $quoteService,
    ): View|RedirectResponse {
        try {
            $quote = $quoteService->quote($request);
        } catch (ValidationException $exception) {
            return redirect()->route('checkout.show')->withErrors($exception->errors());
        }

        return view('checkout.quote', [
            'quote' => $quote,
            'details' => $request->safe()->only([
                'name',
                'email',
                'phone',
                'address_line1',
                'address_line2',
                'district',
                'city',
                'postal_code',
                'country_code',
            ]),
        ]);
    }

    public function store(
        CheckoutValidationRequest $request,
        PlaceCodOrder $placeCodOrder,
        GuestOrderAccess $guestOrderAccess,
    ): RedirectResponse {
        try {
            $placement = $placeCodOrder->handle($request, $request->orderDetails());
        } catch (ValidationException $exception) {
            return redirect()->route('checkout.show')->withErrors($exception->errors());
        }

        $order = $placement['order'];

        if ($placement['guest_lookup_token'] !== null) {
            $guestOrderAccess->grant($request, $order);
            $request->session()->flash(
                'guest_lookup_token.'.$order->getKey(),
                $placement['guest_lookup_token'],
            );
        }

        return redirect()->route('orders.show', ['orderNumber' => $order->order_number])
            ->with('status', __('Your COD order has been placed.'));
    }
}
