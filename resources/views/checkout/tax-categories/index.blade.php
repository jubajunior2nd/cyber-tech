<x-layouts::app :title="__('VAT categories')">
    <div class="mx-auto flex w-full max-w-5xl flex-col gap-6 p-6">
        <div class="flex flex-wrap items-center justify-between gap-4">
            <div>
                <flux:heading size="xl">{{ __('VAT categories') }}</flux:heading>
                <flux:text>{{ __('Create product-specific VAT rates. Active products must have an active category before checkout.') }}</flux:text>
            </div>
            <flux:button variant="primary" :href="route('admin.checkout.tax-categories.create')" wire:navigate>{{ __('Add VAT category') }}</flux:button>
        </div>

        @if (session('status'))
            <flux:callout variant="success">{{ session('status') }}</flux:callout>
        @endif

        <div class="overflow-x-auto rounded-xl border border-zinc-200 dark:border-zinc-700">
            <table class="w-full text-left text-sm">
                <thead class="bg-zinc-50 dark:bg-zinc-900">
                    <tr>
                        <th class="p-4 font-semibold">{{ __('Code') }}</th>
                        <th class="p-4 font-semibold">{{ __('Name') }}</th>
                        <th class="p-4 font-semibold">{{ __('Rate') }}</th>
                        <th class="p-4 font-semibold">{{ __('Status') }}</th>
                        <th class="p-4"><span class="sr-only">{{ __('Actions') }}</span></th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-zinc-200 dark:divide-zinc-700">
                    @forelse ($categories as $category)
                        <tr>
                            <td class="p-4">{{ $category->code }}</td>
                            <td class="p-4">{{ $category->name }}</td>
                            <td class="p-4">{{ $category->rate }}%</td>
                            <td class="p-4">{{ $category->is_active ? __('Active') : __('Inactive') }}</td>
                            <td class="p-4 text-right"><a class="font-semibold text-emerald-700 underline" href="{{ route('admin.checkout.tax-categories.edit', $category) }}">{{ __('Edit') }}</a></td>
                        </tr>
                    @empty
                        <tr><td class="p-4 text-zinc-500" colspan="5">{{ __('No VAT categories configured.') }}</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        {{ $categories->links() }}
    </div>
</x-layouts::app>
