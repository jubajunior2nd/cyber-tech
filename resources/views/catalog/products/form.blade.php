<x-layouts::app :title="$product ? __('Edit product') : __('Add product')">
    <div class="mx-auto flex w-full max-w-3xl flex-col gap-6 p-6">
        <div class="flex flex-wrap items-center justify-between gap-4">
            <div>
                <flux:heading size="xl">{{ $product ? __('Edit product') : __('Add product') }}</flux:heading>
                @if ($product)
                    <flux:text>{{ __('Manage sellable SKUs separately from product details.') }}</flux:text>
                @endif
            </div>
            <flux:button :href="route('catalog.products.index')" wire:navigate>{{ __('Back to products') }}</flux:button>
        </div>

        @if (session('status'))
            <flux:callout variant="success">{{ session('status') }}</flux:callout>
        @endif

        @if ($product)
            <flux:button :href="route('catalog.products.variants.index', $product)" wire:navigate>
                {{ __('Manage variants') }}
            </flux:button>
        @endif

        <form
            method="POST"
            action="{{ $product ? route('catalog.products.update', $product) : route('catalog.products.store') }}"
            class="flex flex-col gap-5 rounded-xl border border-zinc-200 p-6 dark:border-zinc-700"
        >
            @csrf
            @if ($product)
                @method('PUT')
            @endif

            <flux:input name="name" :label="__('Product name')" :value="old('name', $product?->name)" required maxlength="255" />

            <flux:field>
                <flux:label>{{ __('Description') }}</flux:label>
                <flux:textarea name="description" rows="5" maxlength="10000">{{ old('description', $product?->description) }}</flux:textarea>
                <flux:error name="description" />
            </flux:field>

            <flux:select name="brand_id" :label="__('Brand')">
                <option value="">{{ __('No brand') }}</option>
                @foreach ($brands as $brand)
                    <option value="{{ $brand->id }}" @selected((string) old('brand_id', $product?->brand_id) === (string) $brand->id)>{{ $brand->name }}</option>
                @endforeach
            </flux:select>

            @can('catalog.tax.assign')
                <flux:select name="tax_category_id" :label="__('VAT category')">
                    <option value="">{{ __('Choose a VAT category') }}</option>
                    @foreach ($taxCategories as $taxCategory)
                        <option value="{{ $taxCategory->id }}" @selected((string) old('tax_category_id', $product?->tax_category_id) === (string) $taxCategory->id)>
                            {{ $taxCategory->name }} ({{ $taxCategory->rate }}%)
                        </option>
                    @endforeach
                </flux:select>
                <flux:text>{{ __('Checkout remains unavailable for this product until an active VAT category is assigned.') }}</flux:text>
            @endcan

            <fieldset class="flex flex-col gap-2">
                <legend class="text-sm font-medium">{{ __('Categories') }}</legend>
                @php($selectedCategories = old('category_ids', $product?->categories->modelKeys() ?? []))
                @foreach ($categories as $category)
                    <label class="flex items-center gap-2 text-sm">
                        <input
                            type="checkbox"
                            name="category_ids[]"
                            value="{{ $category->id }}"
                            @checked(in_array($category->id, $selectedCategories))
                        >
                        <span>{{ $category->name }}</span>
                    </label>
                @endforeach
                <flux:error name="category_ids" />
            </fieldset>

            <flux:select name="status" :label="__('Status')" required>
                @foreach (\App\Models\Product::STATUSES as $status)
                    <option value="{{ $status }}" @selected(old('status', $product?->status ?? 'draft') === $status)>{{ str($status)->headline() }}</option>
                @endforeach
            </flux:select>

            <flux:field>
                <flux:label>{{ __('Reason for this catalog change') }}</flux:label>
                <flux:input name="reason" :value="old('reason')" required maxlength="1000" />
                <flux:error name="reason" />
            </flux:field>

            <div class="flex justify-end">
                <flux:button variant="primary" type="submit">{{ $product ? __('Save product') : __('Create product') }}</flux:button>
            </div>
        </form>

        @if ($product)
            <section class="flex flex-col gap-5 rounded-xl border border-zinc-200 p-6 dark:border-zinc-700" aria-labelledby="product-media-heading">
                <div>
                    <flux:heading id="product-media-heading" size="lg">{{ __('Product images') }}</flux:heading>
                    <flux:text>{{ __('Add up to 20 JPEG, PNG, or WebP images. Images must be no larger than 5 MB each.') }}</flux:text>
                </div>

                @if ($product->media->isNotEmpty())
                    <div class="grid gap-4 sm:grid-cols-2">
                        @foreach ($product->media as $media)
                            <article class="overflow-hidden rounded-xl border border-zinc-200 dark:border-zinc-700">
                                <img
                                    class="aspect-[4/3] w-full bg-zinc-100 object-cover"
                                    src="{{ \Illuminate\Support\Facades\Storage::disk('public')->url($media->path) }}"
                                    alt="{{ $media->alt_text }}"
                                >
                                <div class="flex flex-col gap-3 p-4">
                                    <p class="text-sm">{{ $media->alt_text }}</p>
                                    @can('catalog.products.update')
                                        <form
                                            method="POST"
                                            action="{{ route('catalog.products.media.destroy', [$product, $media]) }}"
                                            class="flex flex-col gap-3"
                                            data-confirm="{{ __('Remove this product image?') }}"
                                        >
                                            @csrf
                                            @method('DELETE')
                                            <flux:input name="reason" :label="__('Reason for removing this image')" required maxlength="1000" />
                                            <flux:button variant="danger" type="submit">{{ __('Remove image') }}</flux:button>
                                        </form>
                                    @endcan
                                </div>
                            </article>
                        @endforeach
                    </div>
                @else
                    <p class="text-sm text-zinc-500">{{ __('No product images have been added.') }}</p>
                @endif

                @can('catalog.products.update')
                    <form
                        method="POST"
                        action="{{ route('catalog.products.media.store', $product) }}"
                        enctype="multipart/form-data"
                        class="flex flex-col gap-4 border-t border-zinc-200 pt-5 dark:border-zinc-700"
                    >
                        @csrf
                        <label class="flex flex-col gap-2 text-sm font-medium">
                            <span>{{ __('Image file') }}</span>
                            <input
                                class="rounded-lg border border-zinc-300 p-2 text-sm dark:border-zinc-700"
                                type="file"
                                name="image"
                                accept="image/jpeg,image/png,image/webp"
                                required
                            >
                        </label>
                        <flux:error name="image" />
                        <flux:input name="alt_text" :label="__('Alternative text')" required maxlength="255" />
                        <flux:input name="reason" :label="__('Reason for adding this image')" required maxlength="1000" />
                        <div class="flex justify-end">
                            <flux:button variant="primary" type="submit">{{ __('Add image') }}</flux:button>
                        </div>
                    </form>
                @endcan
            </section>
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
    </div>
</x-layouts::app>
