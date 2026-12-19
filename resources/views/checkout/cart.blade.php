<x-layouts::storefront :title="__('Your cart')">
    <div class="cart-page mx-auto flex max-w-5xl flex-col gap-5 px-4 py-6 sm:px-8 sm:py-10">
        <div class="cart-page-hero relative overflow-hidden rounded-xl bg-zinc-950 px-5 py-6 text-white shadow-[0_16px_40px_rgb(24_24_27/14%)] sm:px-7">
            <h1 class="text-3xl font-black tracking-tight">{{ __('Your cart') }}</h1>
            <p class="mt-2 text-sm text-zinc-300">{{ __('Prices are read from the current catalog and include applicable VAT.') }}</p>
            <div class="absolute -right-14 -top-16 size-40 rounded-full border-[32px] border-emerald-400/10" aria-hidden="true"></div>
        </div>

        @if (session('status'))
            <div class="rounded-xl border border-emerald-200 bg-emerald-50 p-4 text-emerald-900">{{ session('status') }}</div>
        @endif
        @if ($errors->any())
            <div class="rounded-xl border border-red-200 bg-red-50 p-4 text-red-900" role="alert">
                <ul class="list-inside list-disc">
                    @foreach ($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        @if ($lines->isEmpty())
            <section class="cart-empty rounded-xl border border-dashed border-stone-300 bg-white px-6 py-12 text-center shadow-sm">
                <p class="text-zinc-600">{{ __('Your cart is empty.') }}</p>
                <a class="mt-5 inline-flex rounded-lg bg-emerald-800 px-5 py-3 font-semibold text-white" href="{{ route('home') }}">
                    {{ __('Browse products') }}
                </a>
            </section>
        @else
            <div class="grid gap-4">
                @foreach ($lines as $line)
                    <article class="cart-line grid gap-4 rounded-xl border border-stone-200 bg-gradient-to-br from-white to-stone-50/60 p-5 shadow-[0_10px_30px_rgb(24_24_27/5%)] transition duration-200 sm:grid-cols-[1fr_auto] sm:items-center hover:-translate-y-0.5 hover:border-emerald-300 hover:shadow-[0_18px_40px_rgb(24_24_27/9%)]">
                        <div>
                            <h2 class="font-bold">{{ $line['product']?->name ?? __('Unavailable product') }}</h2>
                            <p class="mt-1 text-sm text-zinc-500">{{ __('SKU') }} · {{ $line['variant']?->sku }}</p>
                            <p class="mt-2 text-sm">{{ $currency }} {{ $line['variant']?->price }} {{ __('each') }}</p>
                            @unless ($line['available'])
                                <p class="mt-2 text-sm font-medium text-red-700">{{ __('Currently unavailable in the required quantity.') }}</p>
                            @endunless
                        </div>
                        <div class="flex flex-wrap items-end gap-3 sm:justify-end">
                            <form method="POST" action="{{ route('cart.items.update', $line['item']) }}" class="flex items-end gap-2">
                                @csrf
                                @method('PATCH')
                                <label class="flex flex-col gap-1 text-sm font-medium">
                                    <span>{{ __('Quantity') }}</span>
                                    <input class="min-h-11 w-24 rounded-lg border border-stone-300 px-3 py-2 outline-none transition focus:border-emerald-700 focus:ring-2 focus:ring-emerald-100" type="number" name="quantity" value="{{ $line['item']->quantity }}" min="1" max="99" required>
                                </label>
                                <button class="cart-update min-h-11 rounded-lg border border-stone-300 px-4 py-2 text-sm font-bold transition hover:border-emerald-300 hover:bg-emerald-50 hover:text-emerald-800" type="submit">{{ __('Update') }}</button>
                            </form>
                            <div class="min-w-24 text-right">
                                <p class="text-xs text-zinc-500">{{ __('Line total') }}</p>
                                <p class="font-bold">{{ $currency }} {{ $line['line_total'] }}</p>
                            </div>
                            <form
                                method="POST"
                                action="{{ route('cart.items.destroy', $line['item']) }}"
                                data-confirm="{{ __('Remove this item from your cart?') }}"
                            >
                                @csrf
                                @method('DELETE')
                                <button class="min-h-11 rounded-lg px-3 py-2 text-sm font-bold text-red-700 transition hover:bg-red-50" type="submit">{{ __('Remove') }}</button>
                            </form>
                        </div>
                    </article>
                @endforeach
            </div>

            <section class="cart-summary ml-auto w-full max-w-md rounded-xl border border-stone-200 bg-white p-6 shadow-[0_14px_36px_rgb(24_24_27/8%)]">
                <div class="flex justify-between gap-4">
                    <span class="text-zinc-600">{{ __('Products (VAT included)') }}</span>
                    <span class="font-semibold">{{ $currency }} {{ $subtotal }}</span>
                </div>
                <p class="mt-2 text-sm text-zinc-500">{{ __('Shipping and its applicable VAT are shown in the checkout quote.') }}</p>
                <a class="cart-checkout mt-6 flex min-h-12 justify-center items-center rounded-lg bg-emerald-800 px-5 py-3 font-bold text-white shadow-[0_10px_24px_rgb(6_95_70/18%)] transition duration-200 hover:-translate-y-0.5 hover:bg-emerald-900 hover:shadow-[0_14px_28px_rgb(6_95_70/24%)]" href="{{ route('checkout.show') }}">
                    {{ __('Continue to checkout') }}
                </a>
            </section>
        @endif
    </div>
</x-layouts::storefront>
