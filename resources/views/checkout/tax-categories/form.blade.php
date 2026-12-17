<x-layouts::app :title="$category ? __('Edit VAT category') : __('Add VAT category')">
    <div class="mx-auto flex w-full max-w-3xl flex-col gap-6 p-6">
        <div>
            <flux:heading size="xl">{{ $category ? __('Edit VAT category') : __('Add VAT category') }}</flux:heading>
            <flux:text>{{ __('Product tax rates are inclusive of the catalog price. Deactivate a category instead of deleting it.') }}</flux:text>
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

        <form method="POST" action="{{ $category ? route('admin.checkout.tax-categories.update', $category) : route('admin.checkout.tax-categories.store') }}" class="flex flex-col gap-5 rounded-xl border border-zinc-200 p-6 dark:border-zinc-700">
            @csrf
            @if ($category)
                @method('PUT')
            @endif
            <flux:input name="code" :label="__('Code (lowercase, unique)')" :value="old('code', $category?->code)" maxlength="64" required />
            <flux:input name="name" :label="__('Category name')" :value="old('name', $category?->name)" maxlength="255" required />
            <flux:input name="rate" :label="__('VAT rate (%)')" :value="old('rate', $category?->rate)" type="number" min="0" max="100" step="0.01" required />
            <flux:select name="is_active" :label="__('Status')" required>
                <option value="1" @selected((string) old('is_active', $category?->is_active === false ? '0' : '1') === '1')>{{ __('Active') }}</option>
                <option value="0" @selected((string) old('is_active', $category?->is_active === false ? '0' : '1') === '0')>{{ __('Inactive') }}</option>
            </flux:select>
            <flux:input name="reason" :label="__('Reason for this change')" :value="old('reason')" maxlength="1000" required />
            <div class="flex justify-between gap-4">
                <flux:button :href="route('admin.checkout.tax-categories.index')" wire:navigate>{{ __('Back to VAT categories') }}</flux:button>
                <flux:button variant="primary" type="submit">{{ $category ? __('Save VAT category') : __('Create VAT category') }}</flux:button>
            </div>
        </form>
    </div>
</x-layouts::app>
