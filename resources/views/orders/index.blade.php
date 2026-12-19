<x-layouts::storefront :title="__('My orders')">
    <div class="mx-auto flex max-w-5xl flex-col gap-6 px-5 py-10 sm:px-8 sm:py-14">
        <div>
            <h1 class="text-3xl font-black tracking-tight">{{ __('My orders') }}</h1>
            <p class="mt-2 text-sm text-zinc-600">{{ __('Orders placed by your signed-in account.') }}</p>
        </div>

        @if ($orders->isEmpty())
            <section class="rounded-2xl border border-stone-200 bg-white p-8 text-center">
                <p class="text-zinc-600">{{ __('You have not placed any orders yet.') }}</p>
                <a class="mt-5 inline-flex rounded-lg bg-emerald-800 px-5 py-3 font-semibold text-white" href="{{ route('home') }}">
                    {{ __('Browse products') }}
                </a>
            </section>
        @else
            <div class="flex flex-col gap-3">
                @foreach ($orders as $order)
                    <a class="grid gap-3 rounded-2xl border border-stone-200 bg-white p-5 transition hover:border-emerald-800 sm:grid-cols-[1fr_auto] sm:items-center" href="{{ route('orders.show', ['orderNumber' => $order->order_number]) }}">
                        <div>
                            <h2 class="font-bold">{{ $order->order_number }}</h2>
                            <p class="mt-1 text-sm text-zinc-600">{{ $order->created_at->format('M j, Y H:i') }} · {{ __('Order: :status', ['status' => str_replace('_', ' ', $order->status)]) }}</p>
                            <div class="mt-2 flex flex-wrap gap-2">
                                <x-status-badge :status="$order->status" />
                                <x-status-badge :status="$order->payment_status" />
                                <x-status-badge :status="$order->fulfillment_status" />
                            </div>
                        </div>
                        <p class="font-bold">{{ $order->currency }} {{ $order->grand_total }}</p>
                    </a>
                @endforeach
            </div>
            {{ $orders->links() }}
        @endif
    </div>
</x-layouts::storefront>
