<x-layouts::app :title="__('Products')">
    <div class="mx-auto flex w-full max-w-6xl flex-col gap-6 p-6">
        <div class="flex flex-wrap items-center justify-between gap-4">
            <div>
                <flux:heading size="xl">{{ __('Products') }}</flux:heading>
                <flux:text>{{ __('Manage products, variants, and catalog status.') }}</flux:text>
            </div>
            <div class="flex gap-2">
                @can('catalog.categories.manage')
                    <flux:button :href="route('catalog.categories.index')" wire:navigate>{{ __('Categories') }}</flux:button>
                @endcan
                @can('catalog.brands.manage')
                    <flux:button :href="route('catalog.brands.index')" wire:navigate>{{ __('Brands') }}</flux:button>
                @endcan
                @can('catalog.products.create')
                    <flux:button variant="primary" :href="route('catalog.products.create')" wire:navigate>{{ __('Add product') }}</flux:button>
                @endcan
            </div>
        </div>

        @if (session('status'))
            <flux:callout variant="success">{{ session('status') }}</flux:callout>
        @endif

        <div class="overflow-x-auto rounded-xl border border-zinc-200 dark:border-zinc-700">
            <table class="w-full text-left text-sm">
                <thead class="bg-zinc-50 dark:bg-zinc-900">
                    <tr>
                        <th class="px-4 py-3">{{ __('Product') }}</th>
                        <th class="px-4 py-3">{{ __('Brand') }}</th>
                        <th class="px-4 py-3">{{ __('Categories') }}</th>
                        <th class="px-4 py-3">{{ __('Status') }}</th>
                        <th class="px-4 py-3">{{ __('Active variants') }}</th>
                        <th class="px-4 py-3"><span class="sr-only">{{ __('Actions') }}</span></th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-zinc-200 dark:divide-zinc-700">
                    @forelse ($products as $product)
                        <tr>
                            <td class="px-4 py-3 font-medium">
                                <div class="flex items-center gap-3">
                                    @if ($product->media->isNotEmpty())
                                        <img
                                            class="size-12 rounded-lg bg-zinc-100 object-cover"
                                            src="{{ \Illuminate\Support\Facades\Storage::disk('public')->url($product->media->first()->path) }}"
                                            alt="{{ $product->media->first()->alt_text }}"
                                            loading="lazy"
                                        >
                                    @endif
                                    <span>{{ $product->name }}</span>
                                </div>
                            </td>
                            <td class="px-4 py-3">{{ $product->brand?->name ?? __('—') }}</td>
                            <td class="px-4 py-3">{{ $product->categories->pluck('name')->join(', ') }}</td>
                            <td class="px-4 py-3">{{ str($product->status)->headline() }}</td>
                            <td class="px-4 py-3">{{ $product->variants_count }}</td>
                            <td class="px-4 py-3 text-right">
                                <div class="flex justify-end gap-3">
                                    <a class="underline" href="{{ route('catalog.products.variants.index', $product) }}">{{ __('Variants') }}</a>
                                    <a class="underline" href="{{ route('catalog.products.edit', $product) }}">{{ __('Edit') }}</a>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td class="px-4 py-8 text-center text-zinc-500" colspan="6">{{ __('No products have been added yet.') }}</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        {{ $products->links() }}
    </div>
</x-layouts::app>
