<x-layouts::app :title="__('Stock movements')">
    <div class="mx-auto flex w-full max-w-7xl flex-col gap-6 p-6">
        <div>
            <flux:heading size="xl">{{ __('Stock movements') }}</flux:heading>
            <flux:text>{{ __('Read-only history of adjustments and reservation changes.') }}</flux:text>
        </div>

        <div class="overflow-x-auto rounded-xl border border-zinc-200 dark:border-zinc-700">
            <table class="w-full text-left text-sm">
                <thead class="bg-zinc-50 dark:bg-zinc-900">
                    <tr>
                        <th class="px-4 py-3">{{ __('Date') }}</th>
                        <th class="px-4 py-3">{{ __('Product / SKU') }}</th>
                        <th class="px-4 py-3">{{ __('Type') }}</th>
                        <th class="px-4 py-3">{{ __('On-hand change') }}</th>
                        <th class="px-4 py-3">{{ __('Reserved change') }}</th>
                        <th class="px-4 py-3">{{ __('Actor') }}</th>
                        <th class="px-4 py-3">{{ __('Reason') }}</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-zinc-200 dark:divide-zinc-700">
                    @forelse ($movements as $movement)
                        <tr>
                            <td class="whitespace-nowrap px-4 py-3">{{ $movement->created_at?->format('Y-m-d H:i') }}</td>
                            <td class="px-4 py-3">
                                <span class="block font-medium">{{ $movement->stock->variant->product->name }}</span>
                                <span class="text-xs text-zinc-500">{{ __('SKU') }} · {{ $movement->stock->variant->sku }}</span>
                            </td>
                            <td class="px-4 py-3">{{ str($movement->type)->headline() }}</td>
                            <td class="px-4 py-3">{{ $movement->quantity_delta > 0 ? '+' : '' }}{{ $movement->quantity_delta }}</td>
                            <td class="px-4 py-3">{{ $movement->reserved_delta > 0 ? '+' : '' }}{{ $movement->reserved_delta }}</td>
                            <td class="px-4 py-3">{{ $movement->actor?->name ?? __('System') }}</td>
                            <td class="max-w-sm px-4 py-3">{{ $movement->reason }}</td>
                        </tr>
                    @empty
                        <tr>
                            <td class="px-4 py-8 text-center text-zinc-500" colspan="7">{{ __('No stock movements have been recorded.') }}</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        {{ $movements->links() }}
    </div>
</x-layouts::app>
