<x-layouts::storefront :title="__('Saved addresses')">
    <div class="address-list-page mx-auto flex max-w-5xl flex-col gap-5 px-4 py-6 sm:px-8 sm:py-10">
        <div class="address-list-hero relative flex flex-wrap items-end justify-between gap-5 overflow-hidden rounded-xl bg-zinc-950 px-5 py-6 text-white shadow-[0_16px_40px_rgb(24_24_27/14%)] sm:px-7">
            <div>
                <h1 class="text-3xl font-black tracking-tight">{{ __('Saved addresses') }}</h1>
                <p class="mt-2 text-sm text-zinc-300">{{ __('Manage delivery addresses for your account.') }}</p>
            </div>
            <a class="address-list-add inline-flex min-h-11 items-center gap-2 rounded-lg bg-emerald-400 px-5 py-3 text-sm font-bold text-zinc-950 shadow-[0_8px_20px_rgb(52_211_153/16%)] transition duration-200 hover:-translate-y-1 hover:bg-emerald-300 hover:shadow-[0_12px_26px_rgb(52_211_153/24%)]" href="{{ route('account.addresses.create') }}">
                <svg class="size-4" viewBox="0 0 24 24" fill="none" aria-hidden="true"><path d="M12 5v14M5 12h14" stroke="currentColor" stroke-width="2" stroke-linecap="round" /></svg>
                {{ __('Add address') }}
            </a>
            <div class="absolute -right-14 -top-16 size-40 rounded-full border-[32px] border-emerald-400/10" aria-hidden="true"></div>
            <div class="absolute bottom-0 left-0 h-1 w-full bg-gradient-to-r from-emerald-400 via-sky-400 to-transparent opacity-70" aria-hidden="true"></div>
        </div>

        @if (session('status'))
            <div class="address-list-status rounded-xl border border-emerald-200 bg-emerald-50/90 p-4 text-emerald-900 shadow-sm">{{ session('status') }}</div>
        @endif
        @if ($errors->any())
            <div class="address-list-status rounded-xl border border-red-200 bg-red-50/90 p-4 text-red-900 shadow-sm" role="alert">
                <ul class="list-inside list-disc">
                    @foreach ($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        <div class="grid gap-4 md:grid-cols-2">
            @forelse ($addresses as $address)
                <article class="address-card group relative overflow-hidden rounded-xl border border-stone-200 bg-gradient-to-br from-white to-stone-50/60 p-5 shadow-[0_10px_30px_rgb(24_24_27/5%)] transition duration-200 hover:-translate-y-1.5 hover:border-emerald-300 hover:shadow-[0_22px_44px_rgb(24_24_27/12%)]">

                    <div class="flex flex-wrap items-start justify-between gap-4">
                        <div>
                            <div class="flex items-center gap-2">
                                <span class="flex size-10 items-center justify-center rounded-lg bg-emerald-100/80 text-emerald-700 ring-1 ring-emerald-200/60 transition duration-200 group-hover:rotate-3 group-hover:scale-105">
                                    @if ($address->label === 'Office')
                                        <svg class="size-5" viewBox="0 0 24 24" fill="none" aria-hidden="true"><path d="M4 21V5h10v16M14 9h6v12M8 9h2M8 13h2M8 17h2M16 13h2M16 17h2" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round" /></svg>
                                    @else
                                        <svg class="size-5" viewBox="0 0 24 24" fill="none" aria-hidden="true"><path d="m3 11 9-7 9 7M5 10v10h14V10M9 20v-6h6v6" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round" /></svg>
                                    @endif
                                </span>
                                <h2 class="font-black">{{ $address->label }}</h2>
                            </div>
                            @if ($address->is_default)
                                <span class="mt-2 inline-flex rounded-full border border-emerald-200 bg-emerald-100 px-3 py-1 text-xs font-semibold text-emerald-900 shadow-sm">{{ __('Default') }}</span>
                            @endif
                            <address class="mt-3 not-italic text-sm leading-6 text-zinc-700">
                                {{ $address->recipient_name }}<br>
                                {{ $address->recipient_phone }}<br>
                                @if ($address->recipient_email) {{ $address->recipient_email }}<br> @endif
                                {{ $address->address_line1 }}<br>
                                @if ($address->address_line2) {{ $address->address_line2 }}<br> @endif
                                {{ $address->city }}, {{ $address->district }}{{ $address->division ? ', '.$address->division : '' }} {{ $address->postal_code }}<br>
                                {{ __('Bangladesh') }}
                            </address>
                        </div>
                        <div class="flex w-full flex-wrap gap-2 border-t border-stone-100 pt-4 text-sm font-bold sm:w-auto sm:border-0 sm:pt-0">
                            <a class="inline-flex min-h-10 items-center justify-center rounded-lg border border-stone-200 px-3 text-emerald-800 transition hover:border-emerald-300 hover:bg-emerald-50" href="{{ route('account.addresses.edit', $address) }}">{{ __('Edit') }}</a>
                            <a class="inline-flex min-h-10 items-center justify-center rounded-lg bg-zinc-950 px-3 text-white shadow-sm transition hover:-translate-y-0.5 hover:bg-emerald-800" href="{{ route('checkout.show', ['address' => $address->id]) }}">{{ __('Use at checkout') }}</a>
                            <form
                                method="POST"
                                action="{{ route('account.addresses.destroy', $address) }}"
                                data-confirm="{{ __('Delete this saved address?') }}"
                            >
                                @csrf
                                @method('DELETE')
                                <button class="min-h-10 rounded-lg px-3 text-red-700 transition hover:bg-red-50" type="submit">{{ __('Delete') }}</button>
                            </form>
                        </div>
                    </div>
                </article>
            @empty
                <div class="address-empty col-span-full rounded-xl border border-dashed border-stone-300 bg-white px-6 py-12 text-center text-zinc-600">
                    <div class="mx-auto mb-4 flex size-12 items-center justify-center rounded-full bg-emerald-50 text-emerald-700">
                        <svg class="size-6" viewBox="0 0 24 24" fill="none" aria-hidden="true"><path d="M20 10c0 5-8 11-8 11S4 15 4 10a8 8 0 1 1 16 0Z" stroke="currentColor" stroke-width="1.7" /><circle cx="12" cy="10" r="2.5" stroke="currentColor" stroke-width="1.7" /></svg>
                    </div>
                    <p class="font-bold text-zinc-900">{{ __('No saved addresses') }}</p>
                    <p class="mt-1 text-sm">{{ __('Add your first delivery address to checkout faster.') }}</p>
                </div>
            @endforelse
        </div>

        {{ $addresses->links() }}
    </div>
</x-layouts::storefront>
