<x-layouts::storefront :title="__('Checkout details')">
    <div class="checkout-page mx-auto flex max-w-4xl flex-col gap-5 px-4 py-6 sm:px-8 sm:py-10">
        <div class="checkout-hero relative overflow-hidden rounded-xl bg-zinc-950 px-5 py-6 text-white shadow-[0_16px_40px_rgb(24_24_27/14%)] sm:px-7">
            <h1 class="text-3xl font-black tracking-tight">{{ __('Checkout details') }}</h1>
            <p class="mt-2 text-sm text-zinc-300">{{ __('Delivery is available across Bangladesh. Prices are VAT-inclusive.') }}</p>
            <div class="absolute -right-14 -top-16 size-40 rounded-full border-[32px] border-emerald-400/10" aria-hidden="true"></div>
            @auth
                <p class="mt-2 text-sm text-zinc-600">
                    @if ($selectedAddress)
                        {{ __('Prefilled from saved address: :label', ['label' => $selectedAddress->label]) }}
                    @else
                        {{ __('You can save this address to your account after signing in.') }}
                    @endif
                    <a class="font-bold text-emerald-300 underline-offset-4 hover:underline" href="{{ route('account.addresses.index') }}">{{ __('Manage saved addresses') }}</a>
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

        <form method="POST" action="{{ route('checkout.validate') }}" class="checkout-form overflow-hidden rounded-xl border border-stone-200 bg-white shadow-[0_18px_50px_rgb(24_24_27/8%)]">
            @csrf
            <div class="border-b border-stone-200 bg-stone-50/70 px-5 py-5 sm:px-7">
                <div class="flex items-center gap-3">
                    <span class="flex size-9 items-center justify-center rounded-full bg-emerald-100 text-sm font-black text-emerald-900">1</span>
                    <div>
                        <h2 class="text-lg font-black">{{ __('Contact and delivery address') }}</h2>
                        <p class="mt-0.5 text-sm text-zinc-500">{{ __('Confirm who receives this order') }}</p>
                    </div>
                </div>
            </div>
            <div class="grid gap-5 px-5 py-5 sm:grid-cols-2 sm:px-7">

            <label class="flex flex-col gap-1 text-sm font-medium">
                <span>{{ __('Full name') }}</span>
                <input class="checkout-control min-h-11 rounded-lg border border-stone-300 px-3 py-2 outline-none" name="name" value="{{ old('name', $details['name']) }}" maxlength="255" autocomplete="name" required>
            </label>
            <label class="flex flex-col gap-1 text-sm font-medium">
                <span>{{ __('Email address') }}</span>
                <input class="checkout-control min-h-11 rounded-lg border border-stone-300 px-3 py-2 outline-none" type="email" name="email" value="{{ old('email', $details['email']) }}" maxlength="255" autocomplete="email" required>
            </label>
            <label class="flex flex-col gap-1 text-sm font-medium">
                <span>{{ __('Phone number') }}</span>
                <input class="checkout-control min-h-11 rounded-lg border border-stone-300 px-3 py-2 outline-none" type="tel" name="phone" value="{{ old('phone', $details['phone']) }}" placeholder="01XXXXXXXXX" pattern="01[0-9]{9}" autocomplete="tel" required>
            </label>
            <label class="flex flex-col gap-1 text-sm font-medium">
                <span>{{ __('Address line 1') }}</span>
                <input class="checkout-control min-h-11 rounded-lg border border-stone-300 px-3 py-2 outline-none sm:col-span-2" name="address_line1" value="{{ old('address_line1', $details['address_line1']) }}" maxlength="255" autocomplete="address-line1" required>
            </label>
            <label class="flex flex-col gap-1 text-sm font-medium">
                <span>{{ __('Address line 2 (optional)') }}</span>
                <input class="checkout-control min-h-11 rounded-lg border border-stone-300 px-3 py-2 outline-none sm:col-span-2" name="address_line2" value="{{ old('address_line2', $details['address_line2']) }}" maxlength="255" autocomplete="address-line2">
            </label>
            <div class="grid gap-5 sm:col-span-2 sm:grid-cols-2">
                <label class="flex flex-col gap-1 text-sm font-medium">
                    <span>{{ __('District') }}</span>
                    <input class="checkout-control min-h-11 rounded-lg border border-stone-300 px-3 py-2 outline-none" name="district" value="{{ old('district', $details['district']) }}" maxlength="120" required>
                </label>
                <label class="flex flex-col gap-1 text-sm font-medium">
                    <span>{{ __('City / upazila') }}</span>
                    <input class="checkout-control min-h-11 rounded-lg border border-stone-300 px-3 py-2 outline-none" name="city" value="{{ old('city', $details['city']) }}" maxlength="120" required>
                </label>
            </div>
            </div>
            <div class="border-t border-stone-200 bg-stone-50/40 px-5 py-5 sm:px-7">
            <label class="flex flex-col gap-1 text-sm font-medium">
                <span>{{ __('Postal code (optional)') }}</span>
                <input class="checkout-control min-h-11 rounded-lg border border-stone-300 px-3 py-2 outline-none" name="postal_code" value="{{ old('postal_code', $details['postal_code']) }}" maxlength="24" autocomplete="postal-code">
            </label>

            </div>
            <p class="border-t border-stone-200 px-5 py-4 text-sm text-zinc-500 sm:px-7">{{ __('This step only validates details and displays a current price quote. It does not create an order or take payment.') }}</p>
            <div class="sticky bottom-0 flex flex-wrap justify-between gap-3 border-t border-stone-200 bg-white/95 px-5 py-4 shadow-[0_-8px_24px_rgb(24_24_27/5%)] backdrop-blur sm:px-7">
                <a class="rounded-lg border border-stone-300 px-5 py-3 font-semibold" href="{{ route('cart.index') }}">{{ __('Back to cart') }}</a>
                <button class="checkout-submit min-h-12 rounded-lg bg-emerald-800 px-5 py-3 font-bold text-white shadow-[0_10px_24px_rgb(6_95_70/18%)] transition duration-200 hover:-translate-y-0.5 hover:bg-emerald-900 disabled:cursor-not-allowed disabled:opacity-50" type="submit" @disabled(! $configured)>
                    {{ __('Validate and view quote') }}
                </button>
            </div>
        </form>
    </div>
</x-layouts::storefront>
