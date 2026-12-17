<x-layouts::storefront :title="__('Checkout quote')">
    <div class="mx-auto flex max-w-3xl flex-col gap-8 px-5 py-10 sm:px-8 sm:py-14">
        <div>
            <h1 class="text-3xl font-black tracking-tight">{{ __('Checkout quote') }}</h1>
            <p class="mt-2 text-sm text-zinc-600">{{ __('Delivery estimate: :estimate', ['estimate' => $quote['delivery_estimate']]) }}</p>
        </div>

        <section class="overflow-hidden rounded-2xl border border-stone-200 bg-white">
            <div class="divide-y divide-stone-100">
                @foreach ($quote['lines'] as $line)
                    <div class="flex flex-wrap justify-between gap-4 p-5">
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

        <form method="POST" action="{{ route('checkout.orders.store') }}" class="flex flex-col gap-5 rounded-2xl border border-stone-200 bg-white p-6 sm:p-8">
            @csrf
            @foreach ($details as $field => $value)
                @if ($value !== null)
                    <input type="hidden" name="{{ $field }}" value="{{ $value }}">
                @endif
            @endforeach
            <div class="rounded-xl border border-amber-300 bg-amber-50 p-4 text-sm text-amber-950">
                {{ __('This quote is refreshed when you place the order. Cash on delivery is due in full at delivery; the order does not mark payment as received until the delivery agent records collection and finance reconciles it.') }}
            </div>
            <p class="text-sm text-zinc-600">{{ __('Inventory is reserved for :hours hours while this order awaits fulfillment.', ['hours' => config('orders.reservation_hours')]) }}</p>
            <div class="flex flex-wrap justify-between gap-3">
                <a class="rounded-lg border border-stone-300 px-5 py-3 font-semibold" href="{{ route('cart.index') }}">{{ __('Return to cart') }}</a>
                <button class="rounded-lg bg-emerald-800 px-5 py-3 font-semibold text-white" type="submit">{{ __('Place COD order') }}</button>
            </div>
        </form>
    </div>
</x-layouts::storefront>
