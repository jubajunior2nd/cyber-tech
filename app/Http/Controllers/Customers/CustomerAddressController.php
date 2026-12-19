<?php

namespace App\Http\Controllers\Customers;

use App\Http\Controllers\Controller;
use App\Http\Requests\Customers\SaveCustomerAddressRequest;
use App\Models\CustomerAddress;
use App\Models\User;
use App\Services\Customers\ManageCustomerAddresses;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class CustomerAddressController extends Controller
{
    public function index(Request $request): View
    {
        $user = $request->user();
        abort_unless($user instanceof User, 403);

        return view('account.addresses.index', [
            'addresses' => $user->customerAddresses()->paginate(20),
        ]);
    }

    public function create(Request $request): View
    {
        $user = $request->user();
        abort_unless($user instanceof User, 403);

        $defaultAddress = $user->customerAddresses()
            ->whereNotNull('is_default')
            ->first();

        return view('account.addresses.form', [
            'address' => null,
            'prefillAddress' => $defaultAddress,
            'accountUser' => $user,
        ]);
    }

    public function store(
        SaveCustomerAddressRequest $request,
        ManageCustomerAddresses $manageCustomerAddresses,
    ): RedirectResponse {
        $user = $request->user();
        abort_unless($user instanceof User, 403);
        $manageCustomerAddresses->create($user, $request->addressData());

        return redirect()->route('account.addresses.index')
            ->with('status', __('Delivery address saved.'));
    }

    public function edit(Request $request, CustomerAddress $address): View
    {
        $user = $request->user();
        abort_unless($user instanceof User, 403);
        $address = $user->customerAddresses()->whereKey($address->getKey())->firstOrFail();

        return view('account.addresses.form', [
            'address' => $address,
            'prefillAddress' => null,
            'accountUser' => $user,
        ]);
    }

    public function update(
        SaveCustomerAddressRequest $request,
        CustomerAddress $address,
        ManageCustomerAddresses $manageCustomerAddresses,
    ): RedirectResponse {
        $user = $request->user();
        abort_unless($user instanceof User, 403);
        $manageCustomerAddresses->update(
            $user,
            (int) $address->getKey(),
            $request->addressData(),
        );

        return redirect()->route('account.addresses.index')
            ->with('status', __('Delivery address updated.'));
    }

    public function destroy(
        Request $request,
        CustomerAddress $address,
        ManageCustomerAddresses $manageCustomerAddresses,
    ): RedirectResponse {
        $user = $request->user();
        abort_unless($user instanceof User, 403);
        $manageCustomerAddresses->delete($user, (int) $address->getKey());

        return redirect()->route('account.addresses.index')
            ->with('status', __('Delivery address deleted.'));
    }
}
