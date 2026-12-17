<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        @include('partials.head')
    </head>
    <body class="min-h-screen bg-stone-50 text-zinc-900 antialiased">
        <header class="border-b border-stone-200 bg-white">
            <div class="mx-auto flex max-w-7xl items-center justify-between gap-6 px-5 py-5 sm:px-8">
                <a class="text-xl font-black tracking-tight text-zinc-950" href="{{ route('home') }}" aria-label="{{ config('app.name') }} home">
                    {{ config('app.name', 'Cyber Tech') }}
                </a>
                <nav class="flex items-center gap-5 text-sm font-medium">
                    <a class="hidden text-zinc-600 transition hover:text-zinc-950 sm:inline" href="{{ route('home') }}#catalog">{{ __('Shop') }}</a>
                    <a class="text-zinc-600 transition hover:text-zinc-950" href="{{ route('cart.index') }}">{{ __('Cart') }}</a>
                    @auth
                        <a class="hidden text-zinc-600 transition hover:text-zinc-950 sm:inline" href="{{ route('orders.index') }}">{{ __('My orders') }}</a>
                        <a class="hidden text-zinc-600 transition hover:text-zinc-950 sm:inline" href="{{ route('account.addresses.index') }}">{{ __('Addresses') }}</a>
                        <a class="hidden text-zinc-600 transition hover:text-zinc-950 sm:inline" href="{{ route('profile.edit') }}">{{ __('Profile') }}</a>
                    @else
                        <a class="hidden text-zinc-600 transition hover:text-zinc-950 sm:inline" href="{{ route('orders.lookup') }}">{{ __('Track order') }}</a>
                    @endauth
                    @auth
                        <a class="rounded-full border border-zinc-300 px-4 py-2 transition hover:border-zinc-950 hover:bg-zinc-950 hover:text-white" href="{{ route('dashboard') }}">
                            {{ __('Account') }}
                        </a>
                    @else
                        <a class="rounded-full border border-zinc-300 px-4 py-2 transition hover:border-zinc-950 hover:bg-zinc-950 hover:text-white" href="{{ route('login') }}">
                            {{ __('Log in') }}
                        </a>
                    @endauth
                    @guest
                        @if (Route::has('register'))
                            <a class="hidden rounded-full bg-emerald-800 px-4 py-2 text-white sm:inline" href="{{ route('register') }}">{{ __('Create account') }}</a>
                        @endif
                    @endguest
                </nav>
            </div>
        </header>

        <main>
            {{ $slot }}
        </main>

        <footer class="mt-20 border-t border-stone-200 bg-white">
            <div class="mx-auto flex max-w-7xl flex-col gap-2 px-5 py-8 text-sm text-zinc-500 sm:px-8">
                <span class="font-semibold text-zinc-800">{{ config('app.name', 'Cyber Tech') }}</span>
                <span>{{ __('Product prices include applicable VAT. Shipping is calculated at checkout.') }}</span>
            </div>
        </footer>
    </body>
</html>
