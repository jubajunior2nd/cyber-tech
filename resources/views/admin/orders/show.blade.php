<x-layouts::app :title="__('Order :number', ['number' => $order->order_number])">
    <div class="order-admin-detail mx-auto flex w-full max-w-7xl flex-col gap-6 p-4 sm:p-6">
        @if (session('status'))
            <div class="rounded-lg border border-emerald-200 bg-emerald-50 p-4 text-emerald-900">{{ session('status') }}</div>
        @endif
        @if ($errors->any())
            <div class="rounded-lg border border-red-200 bg-red-50 p-4 text-red-900" role="alert">
                <ul class="list-inside list-disc">@foreach ($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul>
            </div>
        @endif

        <div class="relative overflow-hidden rounded-xl bg-zinc-950 px-5 py-6 text-white shadow-[0_16px_40px_rgb(24_24_27/12%)]">
            <a class="text-sm font-bold text-emerald-300 hover:text-white" href="{{ route('admin.orders.index') }}">{{ __('Back to orders') }}</a>
            <h1 class="mt-2 text-2xl font-bold">{{ $order->order_number }}</h1>
        </div>

        <div class="grid gap-6 lg:grid-cols-2">
            <section class="rounded-xl border border-zinc-200 bg-white p-5">
                <h2 class="text-lg font-bold">{{ __('Order and payment') }}</h2>
                <dl class="mt-4 grid grid-cols-2 gap-3 text-sm">
                    <dt>{{ __('Order status') }}</dt><dd>{{ str_replace('_', ' ', $order->status) }}</dd>
                    <dt>{{ __('Payment status') }}</dt><dd>{{ str_replace('_', ' ', $order->payment_status) }}</dd>
                    <dt>{{ __('Fulfillment status') }}</dt><dd>{{ str_replace('_', ' ', $order->fulfillment_status) }}</dd>
                    <dt>{{ __('Reservation expires') }}</dt><dd>{{ $order->reservation_expires_at->format('M j, Y H:i') }}</dd>
                    <dt>{{ __('Total') }}</dt><dd class="font-bold">{{ $order->currency }} {{ $order->grand_total }}</dd>
                </dl>
                @if ($order->status === 'placed' && in_array($order->fulfillment_status, ['unassigned', 'assigned'], true))
                    <form
                        method="POST"
                        action="{{ route('admin.orders.cancel', ['orderNumber' => $order->order_number]) }}"
                        class="mt-5 flex flex-col gap-3 border-t border-zinc-200 pt-5"
                        data-confirm="{{ __('Cancel this order and release its reserved stock?') }}"
                    >
                        @csrf
                        <label class="flex flex-col gap-1 text-sm font-medium">
                            <span>{{ __('Cancellation reason') }}</span>
                            <input class="rounded-lg border border-zinc-300 px-3 py-2" name="reason" maxlength="1000" required>
                        </label>
                        <button class="w-fit rounded-lg bg-red-700 px-4 py-2 font-semibold text-white" type="submit">{{ __('Cancel order and release stock') }}</button>
                    </form>
                @endif
            </section>

            <section class="rounded-xl border border-zinc-200 bg-white p-5">
                <h2 class="text-lg font-bold">{{ __('Delivery contact') }}</h2>
                <address class="mt-3 not-italic text-sm leading-6">
                    {{ $order->recipient_name }}<br>
                    {{ $order->recipient_email }}<br>
                    {{ $order->recipient_phone }}<br>
                    {{ $order->address_line1 }}<br>
                    @if ($order->address_line2) {{ $order->address_line2 }}<br> @endif
                    {{ $order->city }}, {{ $order->district }} {{ $order->postal_code }}<br>
                    {{ __('Bangladesh') }}
                </address>
            </section>
        </div>

        <section class="overflow-x-auto rounded-xl border border-zinc-200 bg-white">
            <h2 class="p-5 text-lg font-bold">{{ __('Immutable item snapshots') }}</h2>
            <table class="w-full min-w-[680px] text-left text-sm">
                <thead class="border-y border-zinc-200 bg-zinc-50">
                    <tr><th class="p-4">{{ __('Product') }}</th><th class="p-4">{{ __('SKU') }}</th><th class="p-4">{{ __('Options') }}</th><th class="p-4">{{ __('Qty') }}</th><th class="p-4">{{ __('Unit price') }}</th><th class="p-4">{{ __('Line total') }}</th></tr>
                </thead>
                <tbody class="divide-y divide-zinc-100">
                    @foreach ($order->items as $item)
                        <tr>
                            <td class="p-4">{{ $item->product_name }}</td>
                            <td class="p-4">{{ $item->sku }}</td>
                            <td class="p-4">{{ collect($item->variant_options ?? [])->map(fn ($value, $name) => "{$name}: {$value}")->join(', ') }}</td>
                            <td class="p-4">{{ $item->quantity }}</td>
                            <td class="p-4">{{ $order->currency }} {{ $item->unit_price }}</td>
                            <td class="p-4">{{ $order->currency }} {{ $item->line_total }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </section>

        <section class="rounded-xl border border-zinc-200 bg-white p-5">
            <h2 class="text-lg font-bold">{{ __('Shipment history') }}</h2>
            @if ($order->shipment)
                <p class="mt-2 text-sm">{{ __('Current status') }}: {{ str_replace('_', ' ', $order->shipment->status) }} · {{ __('Assigned agent') }}: {{ $order->shipment->deliveryAgent?->name ?? __('Unassigned') }}</p>
                <ol class="mt-4 flex flex-col gap-3">
                    @foreach ($order->shipment->events as $event)
                        <li class="border-l-2 border-emerald-700 pl-4">
                            <p class="font-semibold">{{ str_replace('_', ' ', $event->event_type) }} · {{ $event->actor?->name ?? __('System') }}</p>
                            <p class="text-sm text-zinc-600">{{ $event->reason }} · {{ $event->created_at->format('M j, Y H:i') }}</p>
                        </li>
                    @endforeach
                </ol>
            @endif
        </section>

        @if ($order->codCollection)
            <section class="rounded-xl border border-zinc-200 bg-white p-5">
                <h2 class="text-lg font-bold">{{ __('COD collection') }}</h2>
                <p class="mt-2 text-sm">{{ $order->currency }} {{ $order->codCollection->collected_amount }} · {{ __('Collected by') }} {{ $order->codCollection->collector?->name ?? __('Former staff member') }}</p>
                <p class="mt-1 text-sm">{{ $order->codCollection->reconciliation ? __('Reconciled') : __('Awaiting finance reconciliation') }}</p>
            </section>
        @endif
    </div>
</x-layouts::app>
