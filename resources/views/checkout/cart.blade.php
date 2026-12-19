<x-layouts::storefront :title="__('Your cart')">
    <div class="mx-auto flex max-w-5xl flex-col gap-8 px-5 py-10 sm:px-8 sm:py-14">
        <div>
            <h1 class="text-3xl font-black tracking-tight">{{ __('Your cart') }}</h1>
            <p class="mt-2 text-sm text-zinc-600">{{ __('Prices are read from the current catalog and include applicable VAT.') }}</p>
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
            <section class="rounded-2xl border border-stone-200 bg-white p-8 text-center">
                <p class="text-zinc-600">{{ __('Your cart is empty.') }}</p>
                <a class="mt-5 inline-flex rounded-lg bg-emerald-800 px-5 py-3 font-semibold text-white" href="{{ route('home') }}">
                    {{ __('Browse products') }}
                </a>
            </section>
        @else
            <div class="flex flex-col gap-4">
                @foreach ($lines as $line)
                    <article class="grid gap-4 rounded-2xl border border-stone-200 bg-white p-5 sm:grid-cols-[1fr_auto] sm:items-center">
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
                                    <input class="w-20 rounded-lg border border-stone-300 px-3 py-2" type="number" name="quantity" value="{{ $line['item']->quantity }}" min="1" max="99" required>
                                </label>
                                <button class="rounded-lg border border-stone-300 px-3 py-2 text-sm font-semibold hover:bg-stone-50" type="submit">{{ __('Update') }}</button>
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
                                <button class="rounded-lg px-3 py-2 text-sm font-semibold text-red-700 hover:bg-red-50" type="submit">{{ __('Remove') }}</button>
                            </form>
                        </div>
                    </article>
                @endforeach
            </div>

            <section class="ml-auto w-full max-w-md rounded-2xl border border-stone-200 bg-white p-6">
                <div class="flex justify-between gap-4">
                    <span class="text-zinc-600">{{ __('Products (VAT included)') }}</span>
                    <span class="font-semibold">{{ $currency }} {{ $subtotal }}</span>
                </div>
                <p class="mt-2 text-sm text-zinc-500">{{ __('Shipping and its applicable VAT are shown in the checkout quote.') }}</p>
                <a class="mt-6 flex justify-center rounded-lg bg-emerald-800 px-5 py-3 font-semibold text-white hover:bg-emerald-900" href="{{ route('checkout.show') }}">
                    {{ __('Continue to checkout') }}
                </a>
            </section>
        @endif
    </div>
</x-layouts::storefront>
