<x-layouts::app :title="__('Inventory stock')">
    <div class="mx-auto flex w-full max-w-7xl flex-col gap-6 p-6">
        <div>
            <flux:heading size="xl">{{ __('Inventory stock') }}</flux:heading>
            <flux:text>{{ __('Stock at :warehouse. Available quantity excludes active reservations.', ['warehouse' => $warehouse->name]) }}</flux:text>
        </div>

        @if (session('status'))
            <flux:callout variant="success">{{ session('status') }}</flux:callout>
        @endif

        @if ($errors->any())
            <flux:callout variant="danger">
                <ul class="list-inside list-disc">
                    @foreach ($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </flux:callout>
        @endif

        <div class="overflow-x-auto rounded-xl border border-zinc-200 dark:border-zinc-700">
            <table class="w-full text-left text-sm">
                <thead class="bg-zinc-50 dark:bg-zinc-900">
                    <tr>
                        <th class="px-4 py-3">{{ __('Product / SKU') }}</th>
                        <th class="px-4 py-3">{{ __('On hand') }}</th>
                        <th class="px-4 py-3">{{ __('Reserved') }}</th>
                        <th class="px-4 py-3">{{ __('Available') }}</th>
                        @can('inventory.stock.adjust')
                            <th class="px-4 py-3">{{ __('Adjust stock') }}</th>
                        @endcan
                    </tr>
                </thead>
                <tbody class="divide-y divide-zinc-200 dark:divide-zinc-700">
                    @forelse ($variants as $variant)
                        @php($stock = $variant->inventoryStocks->first())
                        @php($quantity = $stock?->quantity ?? 0)
                        @php($reserved = $stock?->reserved_quantity ?? 0)
                        <tr>
                            <td class="px-4 py-3">
                                <span class="block font-medium">{{ $variant->product->name }}</span>
                                <span class="text-xs text-zinc-500">{{ __('SKU') }} · {{ $variant->sku }}</span>
                            </td>
                            <td class="px-4 py-3">{{ $quantity }}</td>
                            <td class="px-4 py-3">{{ $reserved }}</td>
                            <td class="px-4 py-3 font-semibold">{{ $quantity - $reserved }}</td>
                            @can('inventory.stock.adjust')
                                <td class="px-4 py-3">
                                    <form
                                        method="POST"
                                        action="{{ route('inventory.stock.adjust', $variant) }}"
                                        class="flex min-w-72 flex-col gap-2"
                                        data-confirm="{{ __('Apply this stock adjustment? This change is audited and cannot be edited later.') }}"
                                    >
                                        @csrf
                                        <label class="sr-only" for="quantity-delta-{{ $variant->id }}">{{ __('Quantity change') }}</label>
                                        <input
                                            id="quantity-delta-{{ $variant->id }}"
                                            class="rounded-lg border border-zinc-300 px-3 py-2 dark:border-zinc-700"
                                            type="number"
                                            name="quantity_delta"
                                            min="-1000000"
                                            max="1000000"
                                            step="1"
                                            placeholder="{{ __('+/- quantity') }}"
                                            required
                                        >
                                        <label class="sr-only" for="reason-{{ $variant->id }}">{{ __('Reason for adjustment') }}</label>
                                        <input
                                            id="reason-{{ $variant->id }}"
                                            class="rounded-lg border border-zinc-300 px-3 py-2 dark:border-zinc-700"
                                            type="text"
                                            name="reason"
                                            maxlength="1000"
                                            placeholder="{{ __('Reason for adjustment') }}"
                                            required
                                        >
                                        <flux:button variant="primary" type="submit">{{ __('Apply adjustment') }}</flux:button>
                                    </form>
                                </td>
                            @endcan
                        </tr>
                    @empty
                        <tr>
                            <td class="px-4 py-8 text-center text-zinc-500" colspan="{{ auth()->user()->can('inventory.stock.adjust') ? 5 : 4 }}">
                                {{ __('No product variants have been added yet.') }}
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        {{ $variants->links() }}
    </div>
</x-layouts::app>
