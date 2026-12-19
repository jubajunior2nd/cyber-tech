<x-layouts::app :title="__('Delivery :number', ['number' => $shipment->order->order_number])">
    <div class="mx-auto flex w-full max-w-5xl flex-col gap-6 p-6">
        @if (session('status'))
            <div class="rounded-lg border border-emerald-200 bg-emerald-50 p-4 text-emerald-900">{{ session('status') }}</div>
        @endif
        @if ($errors->any())
            <div class="rounded-lg border border-red-200 bg-red-50 p-4 text-red-900" role="alert">
                <ul class="list-inside list-disc">@foreach ($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul>
            </div>
        @endif

        <div>
            <a class="text-sm text-emerald-800 underline" href="{{ route('delivery.shipments.index') }}">{{ __('Back to assigned deliveries') }}</a>
            <h1 class="mt-2 text-2xl font-bold">{{ $shipment->order->order_number }}</h1>
            <p class="mt-1 text-sm text-zinc-600">{{ __('Shipment status') }}: {{ str_replace('_', ' ', $shipment->status) }}</p>
        </div>

        <section class="rounded-xl border border-zinc-200 bg-white p-5">
            <h2 class="text-lg font-bold">{{ __('Delivery details') }}</h2>
            <address class="mt-3 not-italic text-sm leading-6">
                {{ $shipment->order->recipient_name }}<br>
                {{ $shipment->order->recipient_phone }}<br>
                {{ $shipment->order->address_line1 }}<br>
                @if ($shipment->order->address_line2) {{ $shipment->order->address_line2 }}<br> @endif
                {{ $shipment->order->city }}, {{ $shipment->order->district }} {{ $shipment->order->postal_code }}<br>
                {{ __('Bangladesh') }}
            </address>
            <p class="mt-4 font-bold">{{ __('Collect exactly') }}: {{ $shipment->order->currency }} {{ $shipment->order->grand_total }}</p>
            <p class="mt-1 text-sm text-zinc-600">{{ __('This is a cash-on-delivery order. Never change its price or mark it reconciled.') }}</p>
        </section>

        <section class="rounded-xl border border-zinc-200 bg-white p-5">
            <h2 class="text-lg font-bold">{{ __('Items to deliver') }}</h2>
            <ul class="mt-3 flex flex-col gap-2 text-sm">
                @foreach ($shipment->order->items as $item)
                    <li>{{ $item->product_name }} · {{ $item->sku }} · {{ __('Quantity') }}: {{ $item->quantity }}</li>
                @endforeach
            </ul>
        </section>

        @if ($shipment->status === 'assigned')
            <form
                method="POST"
                action="{{ route('delivery.shipments.update', $shipment) }}"
                class="flex flex-col gap-3 rounded-xl border border-zinc-200 bg-white p-5"
                data-confirm="{{ __('Confirm delivery and record the exact COD collection?') }}"
            >
                @csrf
                <input type="hidden" name="status" value="out_for_delivery">
                <label class="flex flex-col gap-1 text-sm font-medium">
                    <span>{{ __('Dispatch note') }}</span>
                    <input class="rounded-lg border border-zinc-300 px-3 py-2" name="reason" maxlength="1000" required>
                </label>
                <button class="w-fit rounded-lg bg-zinc-900 px-4 py-2 font-semibold text-white" type="submit">{{ __('Mark out for delivery') }}</button>
            </form>
        @elseif ($shipment->status === 'out_for_delivery')
            <div class="grid gap-5 md:grid-cols-2">
                <form method="POST" action="{{ route('delivery.shipments.update', $shipment) }}" class="flex flex-col gap-3 rounded-xl border border-zinc-200 bg-white p-5">
                    @csrf
                    <input type="hidden" name="status" value="delivered">
                    <h2 class="font-bold">{{ __('Record exact COD collection') }}</h2>
                    <label class="flex flex-col gap-1 text-sm font-medium">
                        <span>{{ __('Amount collected') }} ({{ $shipment->order->currency }})</span>
                        <input class="rounded-lg border border-zinc-300 px-3 py-2" name="cod_amount" inputmode="decimal" value="{{ $shipment->order->grand_total }}" required>
                    </label>
                    <label class="flex flex-col gap-1 text-sm font-medium">
                        <span>{{ __('Delivery note') }}</span>
                        <input class="rounded-lg border border-zinc-300 px-3 py-2" name="reason" maxlength="1000" required>
                    </label>
                    <button class="w-fit rounded-lg bg-emerald-800 px-4 py-2 font-semibold text-white" type="submit">{{ __('Confirm delivery') }}</button>
                </form>

                <form method="POST" action="{{ route('delivery.shipments.update', $shipment) }}" class="flex flex-col gap-3 rounded-xl border border-zinc-200 bg-white p-5">
                    @csrf
                    <input type="hidden" name="status" value="failed">
                    <h2 class="font-bold">{{ __('Record a failed attempt') }}</h2>
                    <label class="flex flex-col gap-1 text-sm font-medium">
                        <span>{{ __('Failure reason') }}</span>
                        <input class="rounded-lg border border-zinc-300 px-3 py-2" name="reason" maxlength="1000" required>
                    </label>
                    <button class="w-fit rounded-lg border border-red-700 px-4 py-2 font-semibold text-red-800" type="submit">{{ __('Record failed attempt') }}</button>
                </form>
            </div>
        @else
            <div class="rounded-xl border border-zinc-200 bg-white p-5 text-sm text-zinc-600">{{ __('This shipment is not currently awaiting a delivery update.') }}</div>
        @endif

        <section class="rounded-xl border border-zinc-200 bg-white p-5">
            <h2 class="text-lg font-bold">{{ __('Shipment events') }}</h2>
            <ol class="mt-4 flex flex-col gap-3">
                @foreach ($shipment->events as $event)
                    <li class="border-l-2 border-emerald-700 pl-4">
                        <p class="font-semibold">{{ str_replace('_', ' ', $event->event_type) }}</p>
                        <p class="text-sm text-zinc-600">{{ $event->reason }} · {{ $event->created_at->format('M j, Y H:i') }}</p>
                    </li>
                @endforeach
            </ol>
        </section>
    </div>
</x-layouts::app>
