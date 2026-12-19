@props([
    'sidebar' => false,
])

<a
    {{ $attributes->merge(['class' => 'inline-flex h-10 max-w-48 items-center rounded-md focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-emerald-600']) }}
    aria-label="{{ config('app.name', 'Cyber Tech') }} home"
>
    @if ($sidebar)
        <span data-app-logo-full>
            <x-app-logo-icon class="h-8 w-auto max-w-48" />
        </span>
        <span data-app-logo-icon class="hidden size-9 items-center justify-center rounded-lg bg-zinc-950 text-sm font-black text-white transition hover:bg-emerald-700 dark:bg-white dark:text-zinc-950 dark:hover:bg-emerald-300" aria-hidden="true">
            CT
        </span>
    @else
        <x-app-logo-icon class="h-8 w-auto max-w-48" />
    @endif
    <span class="sr-only">{{ config('app.name', 'Cyber Tech') }}</span>
</a>
