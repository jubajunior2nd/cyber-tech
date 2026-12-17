<x-layouts::storefront :title="__('Home')">
    <section class="overflow-hidden bg-zinc-950 text-white">
        <div class="mx-auto grid max-w-7xl items-center gap-10 px-5 py-16 sm:px-8 sm:py-24 lg:grid-cols-[1.2fr_0.8fr]">
            <div class="max-w-2xl">
                <span class="inline-flex rounded-full border border-white/20 px-3 py-1 text-xs font-semibold uppercase tracking-[0.18em] text-lime-300">
                    {{ config('app.name', 'Cyber Tech') }}
                </span>
                <h1 class="mt-6 text-4xl font-black tracking-tight sm:text-6xl">{{ __('Discover something useful.') }}</h1>
                <p class="mt-5 max-w-xl text-lg leading-8 text-zinc-300">
                    {{ __('Browse products currently available in our catalog, with clear options and pricing.') }}
                </p>
                <a class="mt-8 inline-flex rounded-full bg-lime-300 px-6 py-3 font-bold text-zinc-950 transition hover:bg-lime-200" href="#catalog">
                    {{ __('Browse the catalog') }}
                </a>
            </div>
            <div class="relative hidden min-h-64 items-center justify-center lg:flex" aria-hidden="true">
                <div class="absolute size-64 rounded-full bg-lime-300/20 blur-3xl"></div>
                <div class="relative grid size-56 place-items-center rounded-[2.5rem] border border-white/15 bg-white/[0.04] shadow-2xl shadow-lime-300/10">
                    <svg class="size-24 text-lime-300" viewBox="0 0 96 96" fill="none" xmlns="http://www.w3.org/2000/svg">
                        <path d="M22 29.5 48 16l26 13.5v37L48 80 22 66.5v-37Z" stroke="currentColor" stroke-width="3" stroke-linejoin="round"/>
                        <path d="m22.5 30 25.5 14 25.5-14M48 44v35M35 22.8l26 14" stroke="currentColor" stroke-width="3" stroke-linejoin="round"/>
                    </svg>
                </div>
                <span class="absolute bottom-5 right-4 rounded-full border border-white/15 bg-zinc-900 px-4 py-2 text-sm text-zinc-300">
                    {{ __('A considered catalog') }}
                </span>
            </div>
        </div>
    </section>

    @if (app()->environment('local'))
        <aside class="mx-auto max-w-7xl px-5 pt-6 sm:px-8" aria-label="{{ __('Local preview notice') }}">
            <div class="flex flex-col gap-1 rounded-2xl border border-amber-300 bg-amber-50 px-5 py-4 text-amber-950 sm:flex-row sm:items-center sm:justify-between">
                <span class="text-sm font-bold uppercase tracking-wide">{{ __('Local demo preview') }}</span>
                <p class="text-sm">{{ __('Demo catalog, pricing, VAT and shipping data may be fictional. No order or payment is processed in this preview.') }}</p>
            </div>
        </aside>
    @endif

    @if ($categories->isNotEmpty())
        <section class="mx-auto flex max-w-7xl flex-col gap-6 px-5 pt-12 sm:px-8" aria-labelledby="category-heading">
            <div class="flex flex-wrap items-end justify-between gap-4">
                <div>
                    <span class="text-sm font-bold uppercase tracking-[0.16em] text-emerald-700">{{ __('Explore collections') }}</span>
                    <h2 id="category-heading" class="mt-2 text-3xl font-bold tracking-tight">{{ __('Browse by category') }}</h2>
                    <p class="mt-2 max-w-2xl text-zinc-600">{{ __('Start with a collection, then compare product details and available options.') }}</p>
                </div>
                <a class="font-semibold text-emerald-800 underline underline-offset-4" href="#catalog">{{ __('View the full catalog') }}</a>
            </div>

            <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
                @foreach ($categories->take(6) as $category)
                    <a class="group flex min-h-44 flex-col rounded-2xl border border-stone-200 bg-white p-6 shadow-sm transition hover:-translate-y-1 hover:border-emerald-700 hover:shadow-md" href="{{ route('home', ['category' => $category->slug]) }}">
                        <span class="grid size-11 place-items-center rounded-xl bg-lime-100 text-emerald-900 transition group-hover:bg-lime-200" aria-hidden="true">
                            <svg class="size-6" viewBox="0 0 24 24" fill="none">
                                <path d="M3.5 7.5h6l2 2h9v9.75a1.25 1.25 0 0 1-1.25 1.25h-15a1.25 1.25 0 0 1-1.25-1.25V8.75A1.25 1.25 0 0 1 4.25 7.5Z" stroke="currentColor" stroke-width="1.6" stroke-linejoin="round"/>
                                <path d="M3.75 10h16.5" stroke="currentColor" stroke-width="1.6"/>
                            </svg>
                        </span>
                        <h3 class="mt-4 text-lg font-bold text-zinc-950 group-hover:text-emerald-800">{{ $category->name }}</h3>
                        <p class="mt-2 line-clamp-2 text-sm leading-6 text-zinc-600">{{ $category->description ?: __('Explore products in this collection.') }}</p>
                        <span class="mt-auto pt-4 text-sm font-semibold text-emerald-800">{{ __('Explore category') }} <span aria-hidden="true">→</span></span>
                    </a>
                @endforeach
            </div>
        </section>
    @endif

    <section class="mx-auto max-w-7xl px-5 pt-14 sm:px-8" aria-labelledby="shopping-steps-heading">
        <div class="rounded-3xl bg-zinc-100 p-6 sm:p-9">
            <div class="max-w-2xl">
                <span class="text-sm font-bold uppercase tracking-[0.16em] text-emerald-700">{{ __('A simple way to explore') }}</span>
                <h2 id="shopping-steps-heading" class="mt-2 text-3xl font-bold tracking-tight">{{ __('Know what to expect') }}</h2>
            </div>
            <div class="mt-7 grid gap-6 md:grid-cols-3">
                <article class="rounded-2xl border border-white bg-white p-5">
                    <span class="text-sm font-bold text-emerald-700">{{ __('01 / Browse') }}</span>
                    <h3 class="mt-2 text-lg font-bold">{{ __('Find published products') }}</h3>
                    <p class="mt-2 text-sm leading-6 text-zinc-600">{{ __('Search the catalog or choose a category to narrow down what is currently listed.') }}</p>
                </article>
                <article class="rounded-2xl border border-white bg-white p-5">
                    <span class="text-sm font-bold text-emerald-700">{{ __('02 / Compare') }}</span>
                    <h3 class="mt-2 text-lg font-bold">{{ __('Review options and prices') }}</h3>
                    <p class="mt-2 text-sm leading-6 text-zinc-600">{{ __('Open a product to see its active variants, available options and current catalog prices.') }}</p>
                </article>
                <article class="rounded-2xl border border-white bg-white p-5">
                    <span class="text-sm font-bold text-emerald-700">{{ __('03 / Preview') }}</span>
                    <h3 class="mt-2 text-lg font-bold">{{ __('Check a checkout quote') }}</h3>
                    <p class="mt-2 text-sm leading-6 text-zinc-600">{{ __('The quote checks current stock, VAT and shipping. It is not an order and does not take payment.') }}</p>
                </article>
            </div>
        </div>
    </section>

    <section id="catalog" class="mx-auto flex max-w-7xl flex-col gap-8 px-5 py-14 sm:px-8">
        <div class="flex flex-col gap-2">
            <span class="text-sm font-bold uppercase tracking-[0.16em] text-emerald-700">{{ __('Find your pick') }}</span>
            <h2 class="text-3xl font-bold tracking-tight">{{ __('Shop the catalog') }}</h2>
            <p class="max-w-2xl text-zinc-600">{{ __('Search products or browse by category. Only currently published products are shown.') }}</p>
        </div>

        <form method="GET" action="{{ route('home') }}" class="grid gap-3 rounded-2xl border border-stone-200 bg-white p-4 shadow-sm md:grid-cols-[1fr_260px_auto]">
            <label class="sr-only" for="catalog-search">{{ __('Search products') }}</label>
            <input
                class="min-h-12 rounded-xl border border-stone-300 bg-white px-4 text-zinc-900 outline-none transition placeholder:text-zinc-400 focus:border-emerald-700 focus:ring-2 focus:ring-emerald-700/20"
                id="catalog-search"
                name="q"
                type="search"
                maxlength="100"
                value="{{ $search }}"
                placeholder="{{ __('Search products…') }}"
            >
            <label class="sr-only" for="catalog-category">{{ __('Filter by category') }}</label>
            <select
                class="min-h-12 rounded-xl border border-stone-300 bg-white px-4 text-zinc-900 outline-none transition focus:border-emerald-700 focus:ring-2 focus:ring-emerald-700/20"
                id="catalog-category"
                name="category"
            >
                <option value="">{{ __('All categories') }}</option>
                @foreach ($categories as $category)
                    <option value="{{ $category->slug }}" @selected($selectedCategory?->id === $category->id)>{{ $category->name }}</option>
                @endforeach
            </select>
            <button class="min-h-12 rounded-xl bg-zinc-950 px-6 font-semibold text-white transition hover:bg-emerald-800" type="submit">
                {{ __('Search') }}
            </button>
        </form>

        @if ($categories->isNotEmpty())
            <nav class="flex flex-wrap gap-2" aria-label="{{ __('Product categories') }}">
                <a
                    class="rounded-full border px-4 py-2 text-sm font-medium transition {{ $selectedCategory === null ? 'border-zinc-950 bg-zinc-950 text-white' : 'border-stone-300 bg-white text-zinc-700 hover:border-zinc-950' }}"
                    href="{{ route('home', array_filter(['q' => $search], fn ($value) => $value !== null && $value !== '')) }}"
                >{{ __('All') }}</a>
                @foreach ($categories as $category)
                    <a
                        class="rounded-full border px-4 py-2 text-sm font-medium transition {{ $selectedCategory?->id === $category->id ? 'border-zinc-950 bg-zinc-950 text-white' : 'border-stone-300 bg-white text-zinc-700 hover:border-zinc-950' }}"
                        href="{{ route('home', array_filter(['category' => $category->slug, 'q' => $search], fn ($value) => $value !== null && $value !== '')) }}"
                    >{{ $category->name }}</a>
                @endforeach
            </nav>
        @endif

        <div class="flex items-end justify-between gap-4 border-b border-stone-200 pb-4">
            <div>
                <h3 class="text-xl font-bold">
                    @if ($selectedCategory)
                        {{ $selectedCategory->name }}
                    @elseif ($search)
                        {{ __('Search results') }}
                    @else
                        {{ __('Available products') }}
                    @endif
                </h3>
                <p class="mt-1 text-sm text-zinc-500">{{ trans_choice(':count product|:count products', $products->total(), ['count' => $products->total()]) }}</p>
            </div>
            @if ($search || $selectedCategory)
                <a class="text-sm font-semibold text-emerald-800 underline underline-offset-4" href="{{ route('home') }}">{{ __('Clear filters') }}</a>
            @endif
        </div>

        @if ($products->isNotEmpty())
            <div class="grid gap-5 sm:grid-cols-2 lg:grid-cols-3 xl:grid-cols-4">
                @foreach ($products as $product)
                    <article class="group overflow-hidden rounded-2xl border border-stone-200 bg-white shadow-sm transition hover:-translate-y-1 hover:shadow-lg">
                        <a class="block" href="{{ route('storefront.products.show', $product->slug) }}">
                            <div class="aspect-[4/3] overflow-hidden bg-gradient-to-br from-stone-100 via-stone-50 to-lime-100">
                                @if ($product->media->isNotEmpty())
                                    <img
                                        class="size-full object-cover transition group-hover:scale-105"
                                        src="{{ \Illuminate\Support\Facades\Storage::disk('public')->url($product->media->first()->path) }}"
                                        alt="{{ $product->media->first()->alt_text }}"
                                        loading="lazy"
                                    >
                                @else
                                    <div class="grid size-full place-items-center">
                                        <div class="grid size-20 place-items-center rounded-3xl border border-white bg-white/70 text-emerald-800 shadow-sm transition group-hover:scale-105">
                                            <svg class="size-9" viewBox="0 0 32 32" fill="none" aria-hidden="true">
                                                <path d="M6 10.5 16 5l10 5.5v13L16 29 6 23.5v-13Z" stroke="currentColor" stroke-width="1.7" stroke-linejoin="round"/>
                                                <path d="m6.5 11 9.5 5.3 9.5-5.3M16 16.3v12" stroke="currentColor" stroke-width="1.7" stroke-linejoin="round"/>
                                            </svg>
                                        </div>
                                    </div>
                                @endif
                            </div>
                            <div class="flex min-h-52 flex-col p-5">
                                <div class="flex items-center justify-between gap-3 text-xs font-semibold uppercase tracking-wide text-emerald-800">
                                    <span>{{ $product->brand?->name ?? config('app.name', 'Cyber Tech') }}</span>
                                    <span>{{ $product->categories->first()?->name }}</span>
                                </div>
                                <h4 class="mt-3 text-lg font-bold text-zinc-950 group-hover:text-emerald-800">{{ $product->name }}</h4>
                                <p class="mt-2 line-clamp-2 text-sm leading-6 text-zinc-600">{{ $product->description }}</p>
                                <div class="mt-auto flex items-center justify-between gap-3 pt-5">
                                    <span class="font-bold text-zinc-950">{{ $currency }} {{ $product->lowest_active_price }}</span>
                                    <span class="text-sm font-semibold text-emerald-800">{{ __('View details') }} <span aria-hidden="true">→</span></span>
                                </div>
                            </div>
                        </a>
                    </article>
                @endforeach
            </div>
            <div>{{ $products->links() }}</div>
        @else
            <div class="rounded-3xl border border-dashed border-stone-300 bg-white px-6 py-16 text-center">
                <div class="mx-auto grid size-14 place-items-center rounded-2xl bg-lime-100 text-emerald-800">
                    <svg class="size-7" viewBox="0 0 24 24" fill="none" aria-hidden="true">
                        <path d="M4 8.5 12 4l8 4.5v9L12 22l-8-4.5v-9Z" stroke="currentColor" stroke-width="1.6" stroke-linejoin="round"/>
                        <path d="m4.5 9 7.5 4.2L19.5 9M12 13.2V22" stroke="currentColor" stroke-width="1.6" stroke-linejoin="round"/>
                    </svg>
                </div>
                <h3 class="mt-5 text-xl font-bold">{{ __('Nothing to show just yet') }}</h3>
                <p class="mx-auto mt-2 max-w-md text-zinc-600">
                    {{ $search || $selectedCategory ? __('Try a different search or category.') : __('Our catalog is being prepared. Please check back soon.') }}
                </p>
                @if ($search || $selectedCategory)
                    <a class="mt-5 inline-flex font-semibold text-emerald-800 underline underline-offset-4" href="{{ route('home') }}">{{ __('View all products') }}</a>
                @endif
            </div>
        @endif
    </section>
</x-layouts::storefront>
