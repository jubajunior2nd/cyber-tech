@props([
    'status',
])

@php
    $normalized = str($status)->lower()->replace([' ', '-'], '_')->value();
    $tone = match (true) {
        str_contains($normalized, 'inactive'),
        str_contains($normalized, 'failed'),
        str_contains($normalized, 'cancelled'),
        str_contains($normalized, 'rejected') => 'danger',
        str_contains($normalized, 'pending'),
        str_contains($normalized, 'awaiting'),
        str_contains($normalized, 'placed'),
        str_contains($normalized, 'assigned'),
        str_contains($normalized, 'unassigned') => 'warning',
        str_contains($normalized, 'active'),
        str_contains($normalized, 'paid'),
        str_contains($normalized, 'delivered'),
        str_contains($normalized, 'reconciled'),
        str_contains($normalized, 'complete') => 'success',
        default => 'neutral',
    };

    $classes = match ($tone) {
        'danger' => 'border-red-200 bg-red-50 text-red-800',
        'warning' => 'border-amber-200 bg-amber-50 text-amber-900',
        'success' => 'border-emerald-200 bg-emerald-50 text-emerald-800',
        default => 'border-zinc-200 bg-zinc-50 text-zinc-700',
    };
@endphp

<span
    class="inline-flex items-center rounded-full border px-2.5 py-1 text-xs font-bold {{ $classes }}"
    aria-label="{{ __('Status: :status', ['status' => str_replace('_', ' ', $normalized)]) }}"
>
    {{ str_replace('_', ' ', $normalized) }}
</span>
