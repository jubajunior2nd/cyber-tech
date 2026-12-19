<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" class="dark">
    <head>
        @include('partials.head')
    </head>
    <body class="auth-page min-h-screen bg-stone-100 antialiased dark:bg-neutral-950">
        <main class="auth-shell relative isolate flex min-h-svh items-center justify-center overflow-hidden px-4 py-8 sm:px-6">
            <div class="auth-grid absolute inset-0 -z-20 opacity-60" aria-hidden="true"></div>
            <div class="auth-glow absolute -left-28 -top-24 -z-10 size-72 rounded-full" aria-hidden="true"></div>
            <div class="auth-glow auth-glow--right absolute -bottom-28 -right-24 -z-10 size-80 rounded-full" aria-hidden="true"></div>

            <section class="auth-card w-full max-w-md rounded-xl border border-white/70 bg-white/95 p-5 shadow-[0_24px_70px_rgb(24_24_27/14%)] backdrop-blur sm:p-8">
                <a href="{{ route('home') }}" class="auth-logo mx-auto flex w-fit items-center justify-center rounded-lg" wire:navigate aria-label="{{ config('app.name', 'Cyber Tech') }} home">
                    <x-app-logo-icon class="h-10 w-auto max-w-56" />
                </a>
                <div class="mt-6">
                    {{ $slot }}
                </div>
            </section>
        </main>

        @persist('toast')
            <flux:toast.group>
                <flux:toast />
            </flux:toast.group>
        @endpersist

        @fluxScripts
    </body>
</html>
