<x-layouts::app :title="__('Shipment assignments')">
    <div class="mx-auto flex w-full max-w-7xl flex-col gap-6 p-6">
        <div>
            <h1 class="text-2xl font-bold">{{ __('Shipment assignments') }}</h1>
            <p class="mt-1 text-sm text-zinc-600">{{ __('Internal delivery only. Assign shipments to active staff with explicit delivery permissions.') }}</p>
        </div>

        @if (session('status'))
            <div class="rounded-lg border border-emerald-200 bg-emerald-50 p-4 text-emerald-900">{{ session('status') }}</div>
        @endif
        @if ($errors->any())
            <div class="rounded-lg border border-red-200 bg-red-50 p-4 text-red-900" role="alert">
                <ul class="list-inside list-disc">@foreach ($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul>
            </div>
        @endif

        <div class="flex flex-col gap-4">
            @forelse ($shipments as $shipment)
                <article class="rounded-xl border border-zinc-200 bg-white p-5">
                    <div class="flex flex-wrap justify-between gap-3">
                        <div>
                            <h2 class="font-bold">{{ $shipment->order->order_number }}</h2>
                            <p class="mt-1 text-sm text-zinc-600">{{ __('Shipment') }}: {{ str_replace('_', ' ', $shipment->status) }} · {{ __('Order') }}: {{ str_replace('_', ' ', $shipment->order->status) }}</p>
                            <p class="mt-1 text-sm">{{ __('COD due') }}: {{ $shipment->order->currency }} {{ $shipment->order->grand_total }}</p>
                        </div>
                        <p class="text-sm">{{ __('Assigned agent') }}: {{ $shipment->deliveryAgent?->name ?? __('Unassigned') }}</p>
                    </div>

                    @if (in_array($shipment->status, ['unassigned', 'assigned', 'failed'], true) && $shipment->order->status === 'placed')
                        <form method="POST" action="{{ route('admin.fulfillment.assign', $shipment) }}" class="mt-5 grid gap-3 border-t border-zinc-200 pt-5 sm:grid-cols-[1fr_1fr_auto] sm:items-end">
                            @csrf
                            <label class="flex flex-col gap-1 text-sm font-medium">
                                <span>{{ __('Delivery agent') }}</span>
                                <select class="rounded-lg border border-zinc-300 px-3 py-2" name="delivery_agent_id" required>
                                    <option value="">{{ __('Choose authorized staff') }}</option>
                                    @foreach ($agents as $agent)
                                        <option value="{{ $agent->id }}" @selected($shipment->delivery_agent_id === $agent->id)>{{ $agent->name }}</option>
                                    @endforeach
                                </select>
                            </label>
                            <label class="flex flex-col gap-1 text-sm font-medium">
                                <span>{{ __('Assignment reason') }}</span>
                                <input class="rounded-lg border border-zinc-300 px-3 py-2" name="reason" maxlength="1000" required>
                            </label>
                            <button class="rounded-lg bg-zinc-900 px-4 py-2 font-semibold text-white" type="submit">{{ __('Assign shipment') }}</button>
                        </form>
                    @endif
                </article>
            @empty
                <div class="rounded-xl border border-zinc-200 bg-white p-6 text-zinc-600">{{ __('There are no orders awaiting internal delivery.') }}</div>
            @endforelse
        </div>
        {{ $shipments->links() }}
    </div>
</x-layouts::app>
