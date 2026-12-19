<x-layouts::storefront :title="__('My orders')">
    <div class="order-list-page mx-auto flex max-w-5xl flex-col gap-5 px-4 py-6 sm:px-8 sm:py-10">
        <div class="order-page-hero relative overflow-hidden rounded-xl bg-zinc-950 px-5 py-6 text-white shadow-[0_16px_40px_rgb(24_24_27/14%)] sm:px-7">
            <h1 class="text-3xl font-black tracking-tight">{{ __('My orders') }}</h1>
            <p class="mt-2 text-sm text-zinc-300">{{ __('Track status, totals, and delivery progress.') }}</p>
            <div class="absolute -right-14 -top-16 size-40 rounded-full border-[32px] border-emerald-400/10" aria-hidden="true"></div>
        </div>

        @if ($orders->isEmpty())
            <section class="order-empty rounded-xl border border-dashed border-stone-300 bg-white px-6 py-12 text-center shadow-sm">
                <p class="text-zinc-600">{{ __('You have not placed any orders yet.') }}</p>
                <a class="mt-5 inline-flex rounded-lg bg-emerald-800 px-5 py-3 font-semibold text-white" href="{{ route('home') }}">
                    {{ __('Browse products') }}
                </a>
            </section>
        @else
            <div class="grid gap-3">
                @foreach ($orders as $order)
                    <a class="order-card group grid gap-3 rounded-xl border border-stone-200 bg-gradient-to-br from-white to-stone-50/60 p-5 shadow-sm transition duration-200 hover:-translate-y-1 hover:border-emerald-400 hover:shadow-[0_18px_40px_rgb(24_24_27/10%)] sm:grid-cols-[1fr_auto] sm:items-center" href="{{ route('orders.show', ['orderNumber' => $order->order_number]) }}">
                        <div>
                            <h2 class="font-bold">{{ $order->order_number }}</h2>
                            <p class="mt-1 text-sm text-zinc-600">{{ $order->created_at->format('M j, Y H:i') }} · {{ __('Order: :status', ['status' => str_replace('_', ' ', $order->status)]) }}</p>
                            <div class="mt-2 flex flex-wrap gap-2">
                                <x-status-badge :status="$order->status" />
                                <x-status-badge :status="$order->payment_status" />
                                <x-status-badge :status="$order->fulfillment_status" />
                            </div>
                        </div>
                        <div class="flex items-center justify-between gap-4 sm:flex-col sm:items-end">
                            <p class="text-xs font-bold uppercase tracking-wider text-zinc-400">{{ __('Total') }}</p>
                            <p class="text-lg font-black text-zinc-950">{{ $order->currency }} {{ $order->grand_total }}</p>
                        </div>
                    </a>
                @endforeach
            </div>
            {{ $orders->links() }}
        @endif
    </div>
</x-layouts::storefront>
