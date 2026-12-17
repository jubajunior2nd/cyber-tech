<x-layouts::app :title="__('Categories')">
    <div class="mx-auto flex w-full max-w-5xl flex-col gap-6 p-6">
        <div class="flex items-center justify-between gap-4">
            <flux:heading size="xl">{{ __('Categories') }}</flux:heading>
            <flux:button variant="primary" :href="route('catalog.categories.create')" wire:navigate>{{ __('Add category') }}</flux:button>
        </div>
        @if (session('status'))
            <flux:callout variant="success">{{ session('status') }}</flux:callout>
        @endif
        <div class="overflow-x-auto rounded-xl border border-zinc-200 dark:border-zinc-700">
            <table class="w-full text-left text-sm">
                <thead class="bg-zinc-50 dark:bg-zinc-900">
                    <tr>
                        <th class="px-4 py-3">{{ __('Category') }}</th>
                        <th class="px-4 py-3">{{ __('Status') }}</th>
                        <th class="px-4 py-3"><span class="sr-only">{{ __('Actions') }}</span></th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-zinc-200 dark:divide-zinc-700">
                    @forelse ($categories as $category)
                        <tr>
                            <td class="px-4 py-3">{{ $category->name }}</td>
                            <td class="px-4 py-3">{{ $category->is_active ? __('Active') : __('Inactive') }}</td>
                            <td class="px-4 py-3 text-right"><a class="underline" href="{{ route('catalog.categories.edit', $category) }}">{{ __('Edit') }}</a></td>
                        </tr>
                    @empty
                        <tr><td class="px-4 py-8 text-center text-zinc-500" colspan="3">{{ __('No categories have been added yet.') }}</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        {{ $categories->links() }}
    </div>
</x-layouts::app>
