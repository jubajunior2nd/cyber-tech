<x-layouts::app :title="__('Order management')">
    <div class="order-admin-list mx-auto flex w-full max-w-7xl flex-col gap-6 p-4 sm:p-6">
        <div class="relative overflow-hidden rounded-xl bg-zinc-950 px-5 py-6 text-white shadow-[0_16px_40px_rgb(24_24_27/12%)]">
            <h1 class="text-2xl font-black">{{ __('Order management') }}</h1>
            <p class="mt-1 text-sm text-zinc-300">{{ __('Customer delivery and order snapshots. Payment is not considered received until COD reconciliation.') }}</p>
        </div>

        @if (session('status'))
            <div class="rounded-lg border border-emerald-200 bg-emerald-50 p-4 text-emerald-900">{{ session('status') }}</div>
        @endif

        <div class="overflow-x-auto rounded-xl border border-zinc-200 bg-white">
            <table class="w-full min-w-[720px] text-left text-sm">
                <thead class="border-b border-zinc-200 bg-zinc-50 text-zinc-600">
                    <tr>
                        <th class="p-4">{{ __('Order') }}</th>
                        <th class="p-4">{{ __('Customer') }}</th>
                        <th class="p-4">{{ __('Total') }}</th>
                        <th class="p-4">{{ __('Payment') }}</th>
                        <th class="p-4">{{ __('Fulfillment') }}</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-zinc-100">
                    @forelse ($orders as $order)
                        <tr>
                            <td class="p-4 font-semibold"><a class="text-emerald-800 underline" href="{{ route('admin.orders.show', ['orderNumber' => $order->order_number]) }}">{{ $order->order_number }}</a></td>
                            <td class="p-4">{{ $order->recipient_name }}</td>
                            <td class="p-4">{{ $order->currency }} {{ $order->grand_total }}</td>
                            <td class="p-4"><x-status-badge :status="$order->payment_status" /></td>
                            <td class="p-4"><x-status-badge :status="$order->fulfillment_status" /></td>
                        </tr>
                    @empty
                        <tr><td class="p-6 text-zinc-600" colspan="5">{{ __('No orders have been placed.') }}</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        {{ $orders->links() }}
    </div>
</x-layouts::app>
