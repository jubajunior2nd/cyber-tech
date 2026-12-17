<x-layouts::app :title="$variant ? __('Edit variant') : __('Add variant')">
    <div class="mx-auto flex w-full max-w-3xl flex-col gap-6 p-6">
        <div class="flex items-center justify-between gap-4">
            <div>
                <flux:heading size="xl">{{ $variant ? __('Edit variant') : __('Add variant') }}</flux:heading>
                <flux:text>{{ $product->name }}</flux:text>
            </div>
            <flux:button :href="route('catalog.products.variants.index', $product)" wire:navigate>{{ __('Back to variants') }}</flux:button>
        </div>
        <form
            method="POST"
            action="{{ $variant ? route('catalog.products.variants.update', [$product, $variant]) : route('catalog.products.variants.store', $product) }}"
            class="flex flex-col gap-5 rounded-xl border border-zinc-200 p-6 dark:border-zinc-700"
        >
            @csrf
            @if ($variant)
                @method('PUT')
            @endif

            <flux:input name="sku" :label="__('SKU')" :value="old('sku', $variant?->sku)" required maxlength="100" />
            <flux:input name="price" :label="__('Price (:currency)', ['currency' => config('shop.currency')])" :value="old('price', $variant?->price)" type="number" min="0" step="0.01" required />

            <div class="flex flex-col gap-3">
                <div class="flex items-center justify-between gap-2">
                    <span class="text-sm font-medium">{{ __('Variant options') }}</span>
                    <flux:button type="button" id="add-option">{{ __('Add option') }}</flux:button>
                </div>
                @php($options = old('options', $variant?->options->map(fn ($option) => ['name' => $option->name, 'value' => $option->value])->all() ?? [['name' => '', 'value' => '']]))
                <div id="options-container" class="flex flex-col gap-3">
                    @foreach ($options as $index => $option)
                        <div class="option-row grid gap-3 sm:grid-cols-[1fr_1fr_auto]">
                            <flux:input name="options[{{ $index }}][name]" :label="__('Option name')" :value="$option['name']" maxlength="80" />
                            <flux:input name="options[{{ $index }}][value]" :label="__('Option value')" :value="$option['value']" maxlength="120" />
                            <flux:button type="button" class="remove-option self-end">{{ __('Remove') }}</flux:button>
                        </div>
                    @endforeach
                </div>
                <template id="option-template">
                    <div class="option-row grid gap-3 sm:grid-cols-[1fr_1fr_auto]">
                        <flux:input name="options[__INDEX__][name]" :label="__('Option name')" maxlength="80" />
                        <flux:input name="options[__INDEX__][value]" :label="__('Option value')" maxlength="120" />
                        <flux:button type="button" class="remove-option self-end">{{ __('Remove') }}</flux:button>
                    </div>
                </template>
                <flux:error name="options" />
            </div>

            <input type="hidden" name="is_active" value="0">
            <label class="flex items-center gap-2 text-sm">
                <input type="checkbox" name="is_active" value="1" @checked((bool) old('is_active', $variant?->is_active ?? true))>
                <span>{{ __('Active') }}</span>
            </label>

            <flux:field>
                <flux:label>{{ __('Reason for this SKU or price change') }}</flux:label>
                <flux:input name="reason" :value="old('reason')" required maxlength="1000" />
                <flux:error name="reason" />
            </flux:field>

            <div class="flex justify-end"><flux:button variant="primary" type="submit">{{ __('Save variant') }}</flux:button></div>
        </form>

        @if ($errors->any())
            <flux:callout variant="danger">
                <ul class="list-inside list-disc">
                    @foreach ($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </flux:callout>
        @endif
    </div>

    <script>
        document.addEventListener('DOMContentLoaded', () => {
            const container = document.getElementById('options-container');
            const template = document.getElementById('option-template');
            let nextIndex = container.querySelectorAll('.option-row').length;

            document.getElementById('add-option').addEventListener('click', () => {
                container.insertAdjacentHTML('beforeend', template.innerHTML.replaceAll('__INDEX__', String(nextIndex++)));
            });

            container.addEventListener('click', (event) => {
                if (event.target.closest('.remove-option')) {
                    event.target.closest('.option-row').remove();
                }
            });
        });
    </script>
</x-layouts::app>
