<x-layouts::app :title="$brand ? __('Edit brand') : __('Add brand')">
    <div class="mx-auto flex w-full max-w-2xl flex-col gap-6 p-6">
        <div class="flex items-center justify-between gap-4">
            <flux:heading size="xl">{{ $brand ? __('Edit brand') : __('Add brand') }}</flux:heading>
            <flux:button :href="route('catalog.brands.index')" wire:navigate>{{ __('Back to brands') }}</flux:button>
        </div>
        <form method="POST" action="{{ $brand ? route('catalog.brands.update', $brand) : route('catalog.brands.store') }}" class="flex flex-col gap-5 rounded-xl border border-zinc-200 p-6 dark:border-zinc-700">
            @csrf
            @if ($brand)
                @method('PUT')
            @endif
            <flux:input name="name" :label="__('Brand name')" :value="old('name', $brand?->name)" required maxlength="255" />
            <input type="hidden" name="is_active" value="0">
            <label class="flex items-center gap-2 text-sm">
                <input type="checkbox" name="is_active" value="1" @checked((bool) old('is_active', $brand?->is_active ?? true))>
                <span>{{ __('Active') }}</span>
            </label>
            <flux:input name="reason" :label="__('Reason for this change')" :value="old('reason')" required maxlength="1000" />
            <div class="flex justify-end"><flux:button variant="primary" type="submit">{{ __('Save brand') }}</flux:button></div>
        </form>
        @if ($errors->any())
            <flux:callout variant="danger"><ul class="list-inside list-disc">@foreach ($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul></flux:callout>
        @endif
    </div>
</x-layouts::app>
