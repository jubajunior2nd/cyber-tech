<x-layouts::storefront :title="$product->name">
    <div class="mx-auto flex max-w-7xl flex-col gap-10 px-5 py-10 sm:px-8 sm:py-14">
        <nav class="text-sm text-zinc-500" aria-label="{{ __('Breadcrumb') }}">
            <a class="hover:text-zinc-950" href="{{ route('home') }}">{{ __('Home') }}</a>
            <span class="mx-2" aria-hidden="true">/</span>
            <span class="text-zinc-800">{{ $product->name }}</span>
        </nav>

        <div class="grid gap-10 lg:grid-cols-2 lg:gap-16">
            <div class="flex flex-col gap-3">
                @if ($product->media->isNotEmpty())
                    <div class="grid min-h-80 place-items-center overflow-hidden rounded-3xl bg-stone-100 sm:min-h-[30rem]">
                        <img
                            class="max-h-[34rem] w-full object-contain"
                            src="{{ \Illuminate\Support\Facades\Storage::disk('public')->url($product->media->first()->path) }}"
                            alt="{{ $product->media->first()->alt_text }}"
                        >
                    </div>
                    @if ($product->media->count() > 1)
                        <div class="grid grid-cols-3 gap-3 sm:grid-cols-4">
                            @foreach ($product->media->skip(1) as $media)
                                <img
                                    class="aspect-square w-full rounded-xl border border-stone-200 bg-stone-100 object-cover"
                                    src="{{ \Illuminate\Support\Facades\Storage::disk('public')->url($media->path) }}"
                                    alt="{{ $media->alt_text }}"
                                    loading="lazy"
                                >
                            @endforeach
                        </div>
                    @endif
                @else
                    <div class="grid min-h-80 place-items-center rounded-3xl bg-gradient-to-br from-stone-100 via-stone-50 to-lime-100 sm:min-h-[30rem]">
                        <div class="grid size-32 place-items-center rounded-[2rem] border border-white bg-white/70 text-emerald-800 shadow-md">
                            <svg class="size-16" viewBox="0 0 48 48" fill="none" aria-hidden="true">
                                <path d="m8 16 16-9 16 9v20l-16 9-16-9V16Z" stroke="currentColor" stroke-width="2.2" stroke-linejoin="round"/>
                                <path d="m8.8 16.5 15.2 8.7 15.2-8.7M24 25.2V44" stroke="currentColor" stroke-width="2.2" stroke-linejoin="round"/>
                            </svg>
                        </div>
                    </div>
                @endif
            </div>

            <div class="flex flex-col justify-center">
                <div class="flex flex-wrap gap-2">
                    @foreach ($product->categories as $category)
                        <a class="rounded-full bg-lime-100 px-3 py-1 text-xs font-semibold text-emerald-900" href="{{ route('home', ['category' => $category->slug]) }}">
                            {{ $category->name }}
                        </a>
                    @endforeach
                    @if ($product->brand)
                        <span class="rounded-full bg-stone-200 px-3 py-1 text-xs font-semibold text-zinc-700">{{ $product->brand->name }}</span>
                    @endif
                </div>

                <h1 class="mt-5 text-4xl font-black tracking-tight sm:text-5xl">{{ $product->name }}</h1>
                @if ($product->description)
                    <p class="mt-5 whitespace-pre-line text-lg leading-8 text-zinc-600">{{ $product->description }}</p>
                @endif
                <p class="mt-3 text-sm text-zinc-500">{{ __('Prices include applicable VAT; shipping is calculated at checkout.') }}</p>

                <section class="mt-9" aria-labelledby="variants-heading">
                    <div class="flex items-end justify-between border-b border-stone-200 pb-3">
                        <div>
                            <h2 id="variants-heading" class="text-xl font-bold">{{ __('Available options') }}</h2>
                            <p class="mt-1 text-sm text-zinc-500">{{ __('Choose from the currently available product variants.') }}</p>
                        </div>
                    </div>
                    <div class="mt-4 flex flex-col gap-3">
                        @foreach ($product->variants as $variant)
                            <article class="rounded-2xl border border-stone-200 bg-white p-5 shadow-sm">
                                <div class="flex flex-wrap items-start justify-between gap-4">
                                    <div>
                                        <p class="text-xs font-semibold uppercase tracking-wide text-zinc-500">{{ __('SKU') }} · {{ $variant->sku }}</p>
                                        @if ($variant->options->isNotEmpty())
                                            <dl class="mt-3 flex flex-wrap gap-x-4 gap-y-2 text-sm">
                                                @foreach ($variant->options as $option)
                                                    <div class="flex gap-1">
                                                        <dt class="font-semibold text-zinc-700">{{ str($option->name)->headline() }}:</dt>
                                                        <dd class="text-zinc-600">{{ $option->value }}</dd>
                                                    </div>
                                                @endforeach
                                            </dl>
                                        @endif
                                    </div>
                                    <p class="text-lg font-bold text-zinc-950">{{ $variant->currency }} {{ $variant->price }}</p>
                                </div>
                                <form method="POST" action="{{ route('cart.items.store') }}" class="mt-4 flex flex-wrap items-end gap-3 border-t border-stone-100 pt-4">
                                    @csrf
                                    <input type="hidden" name="variant_id" value="{{ $variant->id }}">
                                    <label class="flex flex-col gap-1 text-sm font-medium">
                                        <span>{{ __('Quantity') }}</span>
                                        <input class="w-24 rounded-lg border border-stone-300 px-3 py-2" type="number" name="quantity" value="1" min="1" max="99" required>
                                    </label>
                                    <button class="rounded-lg bg-emerald-800 px-5 py-2.5 text-sm font-semibold text-white hover:bg-emerald-900" type="submit">
                                        {{ __('Add to cart') }}
                                    </button>
                                </form>
                            </article>
                        @endforeach
                    </div>
                </section>

                <a class="mt-8 inline-flex w-fit items-center gap-2 font-semibold text-emerald-800 underline underline-offset-4" href="{{ route('home') }}">
                    <span aria-hidden="true">←</span> {{ __('Back to the catalog') }}
                </a>
            </div>
        </div>
    </div>
</x-layouts::storefront>
