<x-layouts::storefront :title="__('Saved addresses')">
    <div class="mx-auto flex max-w-5xl flex-col gap-6 px-5 py-10 sm:px-8 sm:py-14">
        <div class="flex flex-wrap items-end justify-between gap-4">
            <div>
                <h1 class="text-3xl font-black tracking-tight">{{ __('Saved addresses') }}</h1>
                <p class="mt-2 text-sm text-zinc-600">{{ __('Manage delivery addresses for your account.') }}</p>
            </div>
            <a class="rounded-lg bg-emerald-800 px-5 py-3 font-semibold text-white" href="{{ route('account.addresses.create') }}">
                {{ __('Add address') }}
            </a>
        </div>

        @if (session('status'))
            <div class="rounded-xl border border-emerald-200 bg-emerald-50 p-4 text-emerald-900">{{ session('status') }}</div>
        @endif
        @if ($errors->any())
            <div class="rounded-xl border border-red-200 bg-red-50 p-4 text-red-900" role="alert">
                <ul class="list-inside list-disc">
                    @foreach ($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        <div class="flex flex-col gap-4">
            @forelse ($addresses as $address)
                <article class="rounded-2xl border border-stone-200 bg-white p-5">
                    <div class="flex flex-wrap items-start justify-between gap-4">
                        <div>
                            <h2 class="font-bold">{{ $address->label }}</h2>
                            @if ($address->is_default)
                                <span class="mt-2 inline-flex rounded-full bg-emerald-100 px-3 py-1 text-xs font-semibold text-emerald-900">{{ __('Default') }}</span>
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
                        <div class="flex flex-wrap gap-3 text-sm font-semibold">
                            <a class="text-emerald-800 underline" href="{{ route('account.addresses.edit', $address) }}">{{ __('Edit') }}</a>
                            <a class="text-emerald-800 underline" href="{{ route('checkout.show', ['address' => $address->id]) }}">{{ __('Use at checkout') }}</a>
                            <form
                                method="POST"
                                action="{{ route('account.addresses.destroy', $address) }}"
                                data-confirm="{{ __('Delete this saved address?') }}"
                            >
                                @csrf
                                @method('DELETE')
                                <button class="text-red-700 underline" type="submit">{{ __('Delete') }}</button>
                            </form>
                        </div>
                    </div>
                </article>
            @empty
                <div class="rounded-2xl border border-stone-200 bg-white p-6 text-zinc-600">
                    {{ __('You have not saved a delivery address yet.') }}
                </div>
            @endforelse
        </div>

        {{ $addresses->links() }}
    </div>
</x-layouts::storefront>
