<x-layouts::storefront :title="__('Checkout quote')">
    <div class="checkout-quote-page mx-auto flex max-w-4xl flex-col gap-5 px-4 py-6 sm:px-8 sm:py-10">
        <div class="checkout-quote-hero relative overflow-hidden rounded-xl bg-zinc-950 px-5 py-6 text-white shadow-[0_16px_40px_rgb(24_24_27/14%)] sm:px-7">
            <h1 class="text-3xl font-black tracking-tight">{{ __('Checkout quote') }}</h1>
            <p class="mt-2 text-sm text-zinc-300">{{ __('Delivery estimate: :estimate', ['estimate' => $quote['delivery_estimate']]) }}</p>
            <div class="mt-5 flex items-end justify-between gap-4 border-t border-white/10 pt-4">
                <span class="text-sm text-zinc-400">{{ __('Estimated total') }}</span>
                <span class="text-2xl font-black text-emerald-300">{{ $quote['currency'] }} {{ $quote['grand_total'] }}</span>
            </div>
            <div class="absolute -right-14 -top-16 size-40 rounded-full border-[32px] border-emerald-400/10" aria-hidden="true"></div>
        </div>

        <section class="checkout-quote-items overflow-hidden rounded-xl border border-stone-200 bg-white shadow-[0_12px_32px_rgb(24_24_27/6%)]">
            <div class="divide-y divide-stone-100">
                @foreach ($quote['lines'] as $line)
                    <div class="checkout-quote-line flex flex-wrap justify-between gap-4 p-5 transition hover:bg-emerald-50/40">
                        <div>
                            <p class="font-semibold">{{ $line['product'] }}</p>
                            <p class="mt-1 text-sm text-zinc-500">{{ __('SKU') }} · {{ $line['sku'] }} · {{ __('Quantity') }}: {{ $line['quantity'] }}</p>
                        </div>
                        <p class="font-semibold">{{ $quote['currency'] }} {{ $line['total'] }}</p>
                    </div>
                @endforeach
            </div>
            <dl class="flex flex-col gap-3 border-t border-stone-200 p-5">
                <div class="flex justify-between gap-4"><dt>{{ __('Products (VAT included)') }}</dt><dd>{{ $quote['currency'] }} {{ $quote['product_subtotal'] }}</dd></div>
                <div class="flex justify-between gap-4 text-zinc-600"><dt>{{ __('VAT included in products') }}</dt><dd>{{ $quote['currency'] }} {{ $quote['product_tax'] }}</dd></div>
                <div class="flex justify-between gap-4"><dt>{{ __('Flat-rate shipping') }}</dt><dd>{{ $quote['currency'] }} {{ $quote['shipping'] }}</dd></div>
                <div class="flex justify-between gap-4 text-zinc-600"><dt>{{ __('VAT on shipping') }}</dt><dd>{{ $quote['currency'] }} {{ $quote['shipping_tax'] }}</dd></div>
                <div class="flex justify-between gap-4 border-t border-stone-200 pt-3 font-bold"><dt>{{ __('Total tax') }}</dt><dd>{{ $quote['currency'] }} {{ $quote['tax_total'] }}</dd></div>
                <div class="flex justify-between gap-4 border-t border-stone-200 pt-3 text-lg font-black"><dt>{{ __('Estimated total') }}</dt><dd>{{ $quote['currency'] }} {{ $quote['grand_total'] }}</dd></div>
            </dl>
        </section>

        <form method="POST" action="{{ route('checkout.orders.store') }}" class="checkout-quote-actions overflow-hidden rounded-xl border border-stone-200 bg-white shadow-[0_12px_32px_rgb(24_24_27/6%)]">
            @csrf
            @foreach ($details as $field => $value)
                @if ($value !== null)
                    <input type="hidden" name="{{ $field }}" value="{{ $value }}">
                @endif
            @endforeach
            <div class="mx-5 mt-5 rounded-xl border border-amber-300 bg-amber-50 p-4 text-sm text-amber-950 sm:mx-7">
                {{ __('This quote is refreshed when you place the order. Cash on delivery is due in full at delivery; the order does not mark payment as received until the delivery agent records collection and finance reconciles it.') }}
            </div>
            <p class="mx-5 text-sm text-zinc-600 sm:mx-7">{{ __('Inventory is reserved for :hours hours while this order awaits fulfillment.', ['hours' => config('orders.reservation_hours')]) }}</p>
            <div class="sticky bottom-0 mt-5 flex flex-wrap items-center justify-between gap-3 border-t border-stone-200 bg-white/95 px-5 py-4 shadow-[0_-8px_24px_rgb(24_24_27/5%)] backdrop-blur sm:px-7">
                <a class="rounded-lg border border-stone-300 px-5 py-3 font-semibold" href="{{ route('cart.index') }}">{{ __('Return to cart') }}</a>
                <button class="checkout-place-order min-h-12 rounded-lg bg-emerald-800 px-5 py-3 font-bold text-white shadow-[0_10px_24px_rgb(6_95_70/18%)] transition duration-200 hover:-translate-y-0.5 hover:bg-emerald-900" type="submit">{{ __('Place COD order') }}</button>
            </div>
        </form>
    </div>
</x-layouts::storefront>
