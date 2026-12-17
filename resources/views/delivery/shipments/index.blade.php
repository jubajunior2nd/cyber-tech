<x-layouts::app :title="__('Assigned deliveries')">
    <div class="mx-auto flex w-full max-w-5xl flex-col gap-6 p-6">
        <div>
            <h1 class="text-2xl font-bold">{{ __('Assigned deliveries') }}</h1>
            <p class="mt-1 text-sm text-zinc-600">{{ __('Only shipments assigned to your staff account appear here.') }}</p>
        </div>

        <div class="flex flex-col gap-3">
            @forelse ($shipments as $shipment)
                <a class="rounded-xl border border-zinc-200 bg-white p-5 hover:border-emerald-800" href="{{ route('delivery.shipments.show', $shipment) }}">
                    <div class="flex flex-wrap justify-between gap-3">
                        <div>
                            <h2 class="font-bold">{{ $shipment->order->order_number }}</h2>
                            <p class="mt-1 text-sm text-zinc-600">{{ __('Shipment') }}: {{ str_replace('_', ' ', $shipment->status) }}</p>
                        </div>
                        <p class="font-semibold">{{ $shipment->order->currency }} {{ $shipment->order->grand_total }}</p>
                    </div>
                </a>
            @empty
                <div class="rounded-xl border border-zinc-200 bg-white p-6 text-zinc-600">{{ __('No shipments are currently assigned to you.') }}</div>
            @endforelse
        </div>
        {{ $shipments->links() }}
    </div>
</x-layouts::app>
