<x-layouts::storefront :title="__('Checkout details')">
    <div class="mx-auto flex max-w-3xl flex-col gap-8 px-5 py-10 sm:px-8 sm:py-14">
        <div>
            <h1 class="text-3xl font-black tracking-tight">{{ __('Checkout details') }}</h1>
            <p class="mt-2 text-sm text-zinc-600">{{ __('Delivery is available across Bangladesh. Prices are VAT-inclusive.') }}</p>
            @auth
                <p class="mt-2 text-sm text-zinc-600">
                    @if ($selectedAddress)
                        {{ __('Prefilled from saved address: :label', ['label' => $selectedAddress->label]) }}
                    @else
                        {{ __('You can save this address to your account after signing in.') }}
                    @endif
                    <a class="font-semibold text-emerald-800 underline" href="{{ route('account.addresses.index') }}">{{ __('Manage saved addresses') }}</a>
                </p>
            @endauth
        </div>

        @if ($errors->any())
            <div class="rounded-xl border border-red-200 bg-red-50 p-4 text-red-900" role="alert">
                <ul class="list-inside list-disc">
                    @foreach ($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        @unless ($configured)
            <div class="rounded-xl border border-amber-300 bg-amber-50 p-4 text-amber-950" role="status">
                {{ __('Checkout is temporarily unavailable because shipping, VAT, or product tax categories have not been fully configured.') }}
            </div>
        @endunless

        <form method="POST" action="{{ route('checkout.validate') }}" class="flex flex-col gap-5 rounded-2xl border border-stone-200 bg-white p-6 sm:p-8">
            @csrf
            <input type="hidden" name="country_code" value="BD">
            <h2 class="text-xl font-bold">{{ __('Contact and delivery address') }}</h2>

            <label class="flex flex-col gap-1 text-sm font-medium">
                <span>{{ __('Full name') }}</span>
                <input class="rounded-lg border border-stone-300 px-3 py-2" name="name" value="{{ old('name', $details['name']) }}" maxlength="255" autocomplete="name" required>
            </label>
            <label class="flex flex-col gap-1 text-sm font-medium">
                <span>{{ __('Email address') }}</span>
                <input class="rounded-lg border border-stone-300 px-3 py-2" type="email" name="email" value="{{ old('email', $details['email']) }}" maxlength="255" autocomplete="email" required>
            </label>
            <label class="flex flex-col gap-1 text-sm font-medium">
                <span>{{ __('Phone number') }}</span>
                <input class="rounded-lg border border-stone-300 px-3 py-2" type="tel" name="phone" value="{{ old('phone', $details['phone']) }}" placeholder="+880..." autocomplete="tel" required>
            </label>
            <label class="flex flex-col gap-1 text-sm font-medium">
                <span>{{ __('Address line 1') }}</span>
                <input class="rounded-lg border border-stone-300 px-3 py-2" name="address_line1" value="{{ old('address_line1', $details['address_line1']) }}" maxlength="255" autocomplete="address-line1" required>
            </label>
            <label class="flex flex-col gap-1 text-sm font-medium">
                <span>{{ __('Address line 2 (optional)') }}</span>
                <input class="rounded-lg border border-stone-300 px-3 py-2" name="address_line2" value="{{ old('address_line2', $details['address_line2']) }}" maxlength="255" autocomplete="address-line2">
            </label>
            <div class="grid gap-5 sm:grid-cols-2">
                <label class="flex flex-col gap-1 text-sm font-medium">
                    <span>{{ __('District') }}</span>
                    <input class="rounded-lg border border-stone-300 px-3 py-2" name="district" value="{{ old('district', $details['district']) }}" maxlength="120" required>
                </label>
                <label class="flex flex-col gap-1 text-sm font-medium">
                    <span>{{ __('City / upazila') }}</span>
                    <input class="rounded-lg border border-stone-300 px-3 py-2" name="city" value="{{ old('city', $details['city']) }}" maxlength="120" required>
                </label>
            </div>
            <label class="flex flex-col gap-1 text-sm font-medium">
                <span>{{ __('Postal code (optional)') }}</span>
                <input class="rounded-lg border border-stone-300 px-3 py-2" name="postal_code" value="{{ old('postal_code', $details['postal_code']) }}" maxlength="24" autocomplete="postal-code">
            </label>

            <p class="text-sm text-zinc-500">{{ __('This step only validates details and displays a current price quote. It does not create an order or take payment.') }}</p>
            <div class="flex flex-wrap justify-between gap-3">
                <a class="rounded-lg border border-stone-300 px-5 py-3 font-semibold" href="{{ route('cart.index') }}">{{ __('Back to cart') }}</a>
                <button class="rounded-lg bg-emerald-800 px-5 py-3 font-semibold text-white disabled:cursor-not-allowed disabled:opacity-50" type="submit" @disabled(! $configured)>
                    {{ __('Validate and view quote') }}
                </button>
            </div>
        </form>
    </div>
</x-layouts::storefront>
