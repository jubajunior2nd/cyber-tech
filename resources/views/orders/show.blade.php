<x-layouts::storefront :title="__('Order :number', ['number' => $order->order_number])">
    <div class="mx-auto flex max-w-5xl flex-col gap-6 px-5 py-10 sm:px-8 sm:py-14">
        @if (session('status'))
            <div class="rounded-xl border border-emerald-200 bg-emerald-50 p-4 text-emerald-900">{{ session('status') }}</div>
        @endif

        <div class="order-detail-hero relative overflow-hidden rounded-xl bg-zinc-950 px-5 py-6 text-white shadow-[0_16px_40px_rgb(24_24_27/12%)] sm:px-7">
            <p class="text-xs font-bold uppercase tracking-[0.2em] text-emerald-300">{{ __('Order confirmation') }}</p>
            <h1 class="mt-2 text-3xl font-black tracking-tight">{{ $order->order_number }}</h1>
            <p class="mt-2 text-sm text-zinc-300">{{ __('Placed :date', ['date' => $order->created_at->format('M j, Y H:i')]) }}</p>
            <div class="absolute -right-14 -top-16 size-40 rounded-full border-[32px] border-emerald-400/10" aria-hidden="true"></div>
        </div>

        @if ($guestLookupToken)
            <section class="rounded-xl border border-amber-300 bg-amber-50 p-5 text-amber-950">
                <h2 class="font-bold">{{ __('Save your private guest order token') }}</h2>
                <p class="mt-2 text-sm">{{ __('This token is displayed only once. Keep it private; you need it to look up this order from another session.') }}</p>
                <code class="mt-3 block break-all rounded-lg bg-white p-3 text-sm">{{ $guestLookupToken }}</code>
            </section>
        @endif

        <div class="grid gap-6 lg:grid-cols-[1.4fr_0.8fr]">
            <section class="order-detail-card overflow-hidden rounded-xl border border-stone-200 bg-white shadow-[0_12px_32px_rgb(24_24_27/6%)]">
                <h2 class="border-b border-stone-200 p-5 text-lg font-bold">{{ __('Items') }}</h2>
                <div class="divide-y divide-stone-100">
                    @foreach ($order->items as $item)
                        <article class="flex flex-wrap justify-between gap-4 p-5">
                            <div>
                                <h3 class="font-semibold">{{ $item->product_name }}</h3>
                                <p class="mt-1 text-sm text-zinc-500">{{ __('SKU') }} · {{ $item->sku }} · {{ __('Quantity') }}: {{ $item->quantity }}</p>
                                @if (! empty($item->variant_options))
                                    <p class="mt-1 text-sm text-zinc-500">{{ collect($item->variant_options)->map(fn ($value, $name) => "{$name}: {$value}")->join(', ') }}</p>
                                @endif
                            </div>
                            <p class="font-semibold">{{ $order->currency }} {{ $item->line_total }}</p>
                        </article>
                    @endforeach
                </div>
            </section>

            <aside class="flex flex-col gap-5">
                <section class="rounded-2xl border border-stone-200 bg-white p-5">
                    <h2 class="text-lg font-bold">{{ __('Order status') }}</h2>
                    <dl class="mt-4 flex flex-col gap-2 text-sm">
                        <div class="flex justify-between gap-3"><dt>{{ __('Order') }}</dt><dd class="font-medium">{{ str_replace('_', ' ', $order->status) }}</dd></div>
                        <div class="flex justify-between gap-3"><dt>{{ __('Payment') }}</dt><dd class="font-medium">{{ str_replace('_', ' ', $order->payment_status) }}</dd></div>
                        <div class="flex justify-between gap-3"><dt>{{ __('Fulfillment') }}</dt><dd class="font-medium">{{ str_replace('_', ' ', $order->fulfillment_status) }}</dd></div>
                    </dl>
                </section>

                <section class="rounded-2xl border border-stone-200 bg-white p-5">
                    <h2 class="text-lg font-bold">{{ __('Delivery details') }}</h2>
                    <address class="mt-3 not-italic text-sm leading-6 text-zinc-700">
                        {{ $order->recipient_name }}<br>
                        {{ $order->recipient_phone }}<br>
                        {{ $order->recipient_email }}<br>
                        {{ $order->address_line1 }}<br>
                        @if ($order->address_line2) {{ $order->address_line2 }}<br> @endif
                        {{ $order->city }}, {{ $order->district }} {{ $order->postal_code }}<br>
                        {{ __('Bangladesh') }}
                    </address>
                </section>

                <section class="rounded-2xl border border-stone-200 bg-white p-5">
                    <h2 class="text-lg font-bold">{{ __('Amount due at delivery') }}</h2>
                    <p class="mt-3 text-2xl font-black">{{ $order->currency }} {{ $order->grand_total }}</p>
                    <p class="mt-1 text-sm text-zinc-600">{{ __('Payment is not marked received until cash collection and finance reconciliation are complete.') }}</p>
                    <dl class="mt-4 flex flex-col gap-2 border-t border-stone-200 pt-4 text-sm">
                        <div class="flex justify-between gap-3"><dt>{{ __('Products') }}</dt><dd>{{ $order->currency }} {{ $order->product_subtotal }}</dd></div>
                        <div class="flex justify-between gap-3"><dt>{{ $order->shipping_tax_inclusive ? __('Shipping (VAT included)') : __('Shipping') }}</dt><dd>{{ $order->currency }} {{ $order->shipping_amount }}</dd></div>
                        <div class="flex justify-between gap-3"><dt>{{ __('Product tax included') }}</dt><dd>{{ $order->currency }} {{ $order->product_tax_total }}</dd></div>
                        <div class="flex justify-between gap-3"><dt>{{ $order->shipping_tax_inclusive ? __('Shipping VAT included') : __('Shipping VAT added') }}</dt><dd>{{ $order->currency }} {{ $order->shipping_tax_amount }}</dd></div>
                    </dl>
                </section>
            </aside>
        </div>

        <section class="rounded-2xl border border-stone-200 bg-white p-5">
            <h2 class="text-lg font-bold">{{ __('Order history') }}</h2>
            <ol class="mt-4 flex flex-col gap-3">
                @foreach ($order->statusHistory as $history)
                    <li class="border-l-2 border-emerald-700 pl-4">
                        <p class="font-semibold">{{ ucfirst($history->state_type) }} · {{ str_replace('_', ' ', $history->to_status) }}</p>
                        <p class="mt-1 text-sm text-zinc-600">{{ $history->created_at->format('M j, Y H:i') }}</p>
                    </li>
                @endforeach
            </ol>
        </section>

        @guest
            <a class="w-fit rounded-lg border border-stone-300 px-5 py-3 font-semibold" href="{{ route('orders.lookup') }}">{{ __('Look up another guest order') }}</a>
        @endguest
    </div>
</x-layouts::storefront>
