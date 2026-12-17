<x-layouts::app :title="__('Checkout configuration')">
    <div class="mx-auto flex w-full max-w-3xl flex-col gap-6 p-6">
        <div>
            <flux:heading size="xl">{{ __('Checkout configuration') }}</flux:heading>
            <flux:text>{{ __('Set the Bangladesh flat-rate shipping fee, delivery promise, and shipping VAT treatment. Checkout stays blocked until all values are configured.') }}</flux:text>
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

        <form method="POST" action="{{ route('admin.checkout.settings.update') }}" class="flex flex-col gap-5 rounded-xl border border-zinc-200 p-6 dark:border-zinc-700">
            @csrf
            @method('PUT')
            <flux:input name="coverage" :label="__('Shipping coverage')" value="Bangladesh (BD)" readonly />
            <flux:input name="flat_rate" :label="__('Flat shipping fee (:currency)', ['currency' => config('shop.currency')])" :value="old('flat_rate', $settings->flat_rate)" type="number" min="0" step="0.01" required />
            <flux:input name="delivery_estimate" :label="__('Delivery estimate shown to customers')" :value="old('delivery_estimate', $settings->delivery_estimate)" maxlength="255" placeholder="{{ __('For example: 2-5 business days') }}" required />
            <flux:input name="tax_rate" :label="__('VAT rate applied to shipping (%)')" :value="old('tax_rate', $settings->tax_rate)" type="number" min="0" max="100" step="0.01" required />

            <fieldset class="flex flex-col gap-2">
                <legend class="text-sm font-medium">{{ __('Is the configured shipping fee VAT-inclusive?') }}</legend>
                <label class="flex items-center gap-2 text-sm">
                    <input type="radio" name="tax_inclusive" value="1" @checked(old('tax_inclusive', $settings->tax_inclusive) === true || old('tax_inclusive', $settings->tax_inclusive) === 1 || old('tax_inclusive', $settings->tax_inclusive) === '1') required>
                    <span>{{ __('Yes, the fee already includes VAT') }}</span>
                </label>
                <label class="flex items-center gap-2 text-sm">
                    <input type="radio" name="tax_inclusive" value="0" @checked(old('tax_inclusive', $settings->tax_inclusive) === false || old('tax_inclusive', $settings->tax_inclusive) === 0 || old('tax_inclusive', $settings->tax_inclusive) === '0') required>
                    <span>{{ __('No, add VAT to the configured fee') }}</span>
                </label>
                <flux:error name="tax_inclusive" />
            </fieldset>

            <flux:input name="reason" :label="__('Reason for this configuration change')" :value="old('reason')" maxlength="1000" required />
            <div class="flex justify-end">
                <flux:button variant="primary" type="submit">{{ __('Save checkout configuration') }}</flux:button>
            </div>
        </form>
    </div>
</x-layouts::app>
