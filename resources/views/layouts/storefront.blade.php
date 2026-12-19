<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        @include('partials.head')
    </head>
    <body class="min-h-screen bg-stone-50 text-zinc-900 antialiased storefront-layout">
        <a class="skip-link" href="#main-content">{{ __('Skip to main content') }}</a>
        <header class="storefront-desktop-header border-b border-stone-200 bg-white" data-storefront-header>
            <div class="mx-auto flex max-w-7xl items-center justify-between gap-6 px-5 py-5 sm:px-8">
                <a class="inline-flex items-center" href="{{ route('home') }}" aria-label="{{ config('app.name') }} home" @if (request()->routeIs('home')) aria-current="page" @endif>
                    <img src="{{ asset('images/cybertech-01.png') }}" alt="{{ config('app.name', 'Cyber Tech') }}" class="h-9 w-auto max-w-44 object-contain sm:h-11 sm:max-w-56" />
                </a>
                <nav class="flex items-center gap-5 text-sm font-medium">
                    <a class="hidden items-center gap-2 text-zinc-600 transition hover:text-zinc-950 sm:inline-flex" href="{{ route('home') }}#catalog" aria-label="{{ __('Shop') }}">
                        <svg class="storefront-nav-icon size-5" viewBox="0 0 24 24" fill="none" aria-hidden="true">
                            <path d="M4 10 5.5 4h13L20 10M5 10v10h14V10M3.5 10a2.5 2.5 0 0 0 5 0 2.5 2.5 0 0 0 5 0 2.5 2.5 0 0 0 5 0 2.5 2.5 0 0 0 5 0" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round"/>
                        </svg>
                        <span>{{ __('Shop') }}</span>
                    </a>
                    <a class="inline-flex items-center gap-2 text-zinc-600 transition hover:text-zinc-950" href="{{ route('cart.index') }}" aria-label="{{ __('Cart') }}" @if (request()->routeIs('cart.index')) aria-current="page" @endif>
                        <svg class="storefront-nav-icon size-5" viewBox="0 0 24 24" fill="none" aria-hidden="true">
                            <path d="M3 4h2l2.2 11.1a2 2 0 0 0 2 1.6h8.9a2 2 0 0 0 1.9-1.4L22 8H6" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round"/>
                            <circle cx="10" cy="20" r="1.2" fill="currentColor"/>
                            <circle cx="18" cy="20" r="1.2" fill="currentColor"/>
                        </svg>
                        <span>{{ __('Cart') }}</span>
                    </a>
                    @auth
                        <a class="hidden text-zinc-600 transition hover:text-zinc-950 sm:inline" href="{{ route('orders.index') }}" @if (request()->routeIs('orders.index')) aria-current="page" @endif>{{ __('My orders') }}</a>
                        <a class="hidden text-zinc-600 transition hover:text-zinc-950 sm:inline" href="{{ route('account.addresses.index') }}">{{ __('Addresses') }}</a>
                        <a class="hidden items-center gap-1.5 text-zinc-600 transition hover:text-zinc-950 sm:inline-flex" href="{{ route('profile.edit') }}" @if (request()->routeIs('profile.edit')) aria-current="page" @endif>
                            <svg class="size-4" viewBox="0 0 24 24" fill="none" aria-hidden="true">
                                <circle cx="12" cy="8" r="3.5" stroke="currentColor" stroke-width="1.7" />
                                <path d="M5 20c.7-3.5 3.2-5.2 7-5.2s6.3 1.7 7 5.2" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" />
                            </svg>
                            <span>{{ __('Profile') }}</span>
                        </a>
                    @else
                        <a class="hidden items-center gap-2 text-zinc-600 transition hover:text-zinc-950 sm:inline-flex" href="{{ route('orders.lookup') }}" aria-label="{{ __('Track order') }}">
                            <svg class="storefront-nav-icon size-5" viewBox="0 0 24 24" fill="none" aria-hidden="true">
                                <path d="M3 7h11v10H3zM14 10h4l3 3v4h-7z" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round"/>
                                <circle cx="7.5" cy="18" r="1.5" fill="white" stroke="currentColor" stroke-width="1.5"/>
                                <circle cx="18" cy="18" r="1.5" fill="white" stroke="currentColor" stroke-width="1.5"/>
                            </svg>
                            <span>{{ __('Track order') }}</span>
                        </a>
                    @endauth
                    @auth
                        <a class="rounded-full border border-zinc-300 px-4 py-2 transition hover:border-zinc-950 hover:bg-zinc-950 hover:text-white" href="{{ route('dashboard') }}" @if (request()->routeIs('dashboard')) aria-current="page" @endif>
                            {{ __('Account') }}
                        </a>
                    @else
                        <details class="storefront-account-menu storefront-account-menu--desktop" data-account-menu>
                            <summary
                                class="storefront-account-menu__trigger storefront-account-menu__trigger--desktop"
                                aria-label="{{ __('Account') }}"
                            >
                                <svg class="storefront-account-menu__icon size-4" viewBox="0 0 24 24" fill="none" aria-hidden="true">
                                    <circle cx="12" cy="8" r="3.5" stroke="currentColor" stroke-width="1.7"/>
                                    <path d="M5 20c.7-3.5 3.2-5.2 7-5.2s6.3 1.7 7 5.2" stroke="currentColor" stroke-width="1.7" stroke-linecap="round"/>
                                </svg>
                            </summary>
                            <div class="storefront-account-menu__options">
                                <a href="{{ route('login') }}">{{ __('Log in') }}</a>
                                @if (Route::has('register'))
                                    <a href="{{ route('register') }}">{{ __('Create account') }}</a>
                                @endif
                            </div>
                        </details>
                    @endguest
                </nav>
            </div>
        </header>

        <nav class="storefront-mobile-navigation" data-storefront-mobile-navigation aria-label="{{ __('Mobile navigation') }}">
            <a href="{{ route('home') }}" aria-label="{{ __('Home') }}" @if (request()->routeIs('home')) aria-current="page" @endif>
                <svg class="storefront-nav-icon size-5" viewBox="0 0 24 24" fill="none" aria-hidden="true">
                    <path d="m3 10 9-7 9 7M5 9v11h14V9M9 20v-6h6v6" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round"/>
                </svg>
                <span class="sr-only">{{ __('Home') }}</span>
            </a>
            <a href="{{ route('home') }}#catalog" aria-label="{{ __('Shop') }}">
                <svg class="storefront-nav-icon size-5" viewBox="0 0 24 24" fill="none" aria-hidden="true">
                    <path d="M4 10 5.5 4h13L20 10M5 10v10h14V10M3.5 10a2.5 2.5 0 0 0 5 0 2.5 2.5 0 0 0 5 0 2.5 2.5 0 0 0 5 0 2.5 2.5 0 0 0 5 0" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round"/>
                </svg>
                <span class="sr-only">{{ __('Shop') }}</span>
            </a>
            <a href="{{ route('cart.index') }}" aria-label="{{ __('Cart') }}" @if (request()->routeIs('cart.index')) aria-current="page" @endif>
                <svg class="storefront-nav-icon size-5" viewBox="0 0 24 24" fill="none" aria-hidden="true">
                    <path d="M3 4h2l2.2 11.1a2 2 0 0 0 2 1.6h8.9a2 2 0 0 0 1.9-1.4L22 8H6" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round"/>
                    <circle cx="10" cy="20" r="1.2" fill="currentColor"/>
                    <circle cx="18" cy="20" r="1.2" fill="currentColor"/>
                </svg>
                <span class="sr-only">{{ __('Cart') }}</span>
            </a>
            @auth
                <a href="{{ route('orders.index') }}" aria-label="{{ __('My orders') }}" @if (request()->routeIs('orders.index')) aria-current="page" @endif>
                    <svg class="storefront-nav-icon size-5" viewBox="0 0 24 24" fill="none" aria-hidden="true">
                        <path d="M6 3h12v18H6zM9 7h6M9 11h6M9 15h4" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round" />
                    </svg>
                    <span class="sr-only">{{ __('My orders') }}</span>
                </a>
                <a href="{{ route('dashboard') }}" aria-label="{{ __('Account') }}" @if (request()->routeIs('dashboard')) aria-current="page" @endif>
                    <svg class="storefront-nav-icon size-5" viewBox="0 0 24 24" fill="none" aria-hidden="true">
                        <circle cx="12" cy="8" r="3.5" stroke="currentColor" stroke-width="1.7" />
                        <path d="M5 20c.7-3.5 3.2-5.2 7-5.2s6.3 1.7 7 5.2" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" />
                    </svg>
                    <span class="sr-only">{{ __('Account') }}</span>
                </a>
            @else
                <a href="{{ route('orders.lookup') }}" aria-label="{{ __('Track order') }}" @if (request()->routeIs('orders.lookup')) aria-current="page" @endif>
                    <svg class="storefront-nav-icon size-5" viewBox="0 0 24 24" fill="none" aria-hidden="true">
                        <path d="M3 7h11v10H3zM14 10h4l3 3v4h-7z" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round"/>
                        <circle cx="7.5" cy="18" r="1.5" fill="white" stroke="currentColor" stroke-width="1.5"/>
                        <circle cx="18" cy="18" r="1.5" fill="white" stroke="currentColor" stroke-width="1.5"/>
                    </svg>
                    <span class="sr-only">{{ __('Track order') }}</span>
                </a>
                <details class="storefront-account-menu storefront-account-menu--mobile" data-account-menu>
                    <summary
                        class="storefront-account-menu__trigger storefront-account-menu__trigger--mobile"
                        aria-label="{{ __('Account') }}"
                    >
                        <svg class="storefront-account-menu__icon size-5" viewBox="0 0 24 24" fill="none" aria-hidden="true">
                            <circle cx="12" cy="8" r="3.5" stroke="currentColor" stroke-width="1.7"/>
                            <path d="M5 20c.7-3.5 3.2-5.2 7-5.2s6.3 1.7 7 5.2" stroke="currentColor" stroke-width="1.7" stroke-linecap="round"/>
                        </svg>
                    </summary>
                    <div class="storefront-account-menu__options">
                        <a href="{{ route('login') }}">{{ __('Log in') }}</a>
                        @if (Route::has('register'))
                            <a href="{{ route('register') }}">{{ __('Create account') }}</a>
                        @endif
                    </div>
                </details>
            @endauth
        </nav>

        <main id="main-content" tabindex="-1">
            {{ $slot }}
        </main>

        <footer class="mt-20 border-t border-stone-200 bg-white">
            <div class="mx-auto flex max-w-7xl flex-col gap-2 px-5 py-8 text-sm text-zinc-500 sm:px-8">
                <img src="{{ asset('images/cybertech-01.png') }}" alt="{{ config('app.name', 'Cyber Tech') }}" class="h-7 w-auto max-w-44 object-contain sm:h-8 sm:max-w-48" />
                <span>{{ __('Product prices include applicable VAT. Shipping is calculated at checkout.') }}</span>
            </div>
        </footer>
    </body>
</html>
