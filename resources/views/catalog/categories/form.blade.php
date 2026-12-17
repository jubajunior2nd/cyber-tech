<x-layouts::app :title="$category ? __('Edit category') : __('Add category')">
    <div class="mx-auto flex w-full max-w-2xl flex-col gap-6 p-6">
        <div class="flex items-center justify-between gap-4">
            <flux:heading size="xl">{{ $category ? __('Edit category') : __('Add category') }}</flux:heading>
            <flux:button :href="route('catalog.categories.index')" wire:navigate>{{ __('Back to categories') }}</flux:button>
        </div>
        <form method="POST" action="{{ $category ? route('catalog.categories.update', $category) : route('catalog.categories.store') }}" class="flex flex-col gap-5 rounded-xl border border-zinc-200 p-6 dark:border-zinc-700">
            @csrf
            @if ($category)
                @method('PUT')
            @endif
            <flux:input name="name" :label="__('Category name')" :value="old('name', $category?->name)" required maxlength="255" />
            <flux:field>
                <flux:label>{{ __('Description') }}</flux:label>
                <flux:textarea name="description" rows="4" maxlength="5000">{{ old('description', $category?->description) }}</flux:textarea>
                <flux:error name="description" />
            </flux:field>
            <input type="hidden" name="is_active" value="0">
            <label class="flex items-center gap-2 text-sm">
                <input type="checkbox" name="is_active" value="1" @checked((bool) old('is_active', $category?->is_active ?? true))>
                <span>{{ __('Active') }}</span>
            </label>
            <flux:input name="reason" :label="__('Reason for this change')" :value="old('reason')" required maxlength="1000" />
            <div class="flex justify-end"><flux:button variant="primary" type="submit">{{ __('Save category') }}</flux:button></div>
        </form>
        @if ($errors->any())
            <flux:callout variant="danger"><ul class="list-inside list-disc">@foreach ($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul></flux:callout>
        @endif
    </div>
</x-layouts::app>
