<x-layouts::app :title="__('Product variants')">
    <div class="mx-auto flex w-full max-w-5xl flex-col gap-6 p-6">
        <div class="flex flex-wrap items-center justify-between gap-4">
            <div>
                <flux:heading size="xl">{{ __('Variants for :product', ['product' => $product->name]) }}</flux:heading>
                <flux:text>{{ __('Each active variant has its own SKU and price. Stock is managed separately.') }}</flux:text>
            </div>
            <div class="flex gap-2">
                <flux:button :href="route('catalog.products.edit', $product)" wire:navigate>{{ __('Edit product') }}</flux:button>
                <flux:button variant="primary" :href="route('catalog.products.variants.create', $product)" wire:navigate>{{ __('Add variant') }}</flux:button>
            </div>
        </div>
        @if (session('status'))
            <flux:callout variant="success">{{ session('status') }}</flux:callout>
        @endif
        <div class="overflow-x-auto rounded-xl border border-zinc-200 dark:border-zinc-700">
            <table class="w-full text-left text-sm">
                <thead class="bg-zinc-50 dark:bg-zinc-900">
                    <tr>
                        <th class="px-4 py-3">{{ __('SKU') }}</th>
                        <th class="px-4 py-3">{{ __('Options') }}</th>
                        <th class="px-4 py-3">{{ __('Price') }}</th>
                        <th class="px-4 py-3">{{ __('Status') }}</th>
                        <th class="px-4 py-3"><span class="sr-only">{{ __('Actions') }}</span></th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-zinc-200 dark:divide-zinc-700">
                    @forelse ($variants as $variant)
                        <tr>
                            <td class="px-4 py-3 font-medium">{{ $variant->sku }}</td>
                            <td class="px-4 py-3">
                                {{ $variant->options->map(fn ($option) => $option->name.': '.$option->value)->join(', ') ?: __('—') }}
                            </td>
                            <td class="px-4 py-3">{{ $variant->currency }} {{ $variant->price }}</td>
                            <td class="px-4 py-3">{{ $variant->is_active ? __('Active') : __('Inactive') }}</td>
                            <td class="px-4 py-3 text-right">
                                <a class="underline" href="{{ route('catalog.products.variants.edit', [$product, $variant]) }}">{{ __('Edit') }}</a>
                            </td>
                        </tr>
                    @empty
                        <tr><td class="px-4 py-8 text-center text-zinc-500" colspan="5">{{ __('No variants have been added yet.') }}</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        {{ $variants->links() }}
    </div>
</x-layouts::app>
