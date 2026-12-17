<x-layouts::storefront :title="$address ? __('Edit address') : __('Add address')">
    <div class="mx-auto flex max-w-3xl flex-col gap-6 px-5 py-10 sm:px-8 sm:py-14">
        <div>
            <a class="text-sm font-semibold text-emerald-800 underline" href="{{ route('account.addresses.index') }}">{{ __('Back to saved addresses') }}</a>
            <h1 class="mt-3 text-3xl font-black tracking-tight">{{ $address ? __('Edit address') : __('Add address') }}</h1>
            <p class="mt-2 text-sm text-zinc-600">{{ __('Addresses are private to your account and can be used to prefill checkout.') }}</p>
        </div>

        @if ($errors->any())
            <div class="rounded-xl border border-red-200 bg-red-50 p-4 text-red-900" role="alert">
                <ul class="list-inside list-disc">
                    @foreach ($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        <form
            method="POST"
            action="{{ $address ? route('account.addresses.update', $address) : route('account.addresses.store') }}"
            class="flex flex-col gap-5 rounded-2xl border border-stone-200 bg-white p-6 sm:p-8"
        >
            @csrf
            @if ($address)
                @method('PUT')
            @endif

            <label class="flex flex-col gap-1 text-sm font-medium">
                <span>{{ __('Address label') }}</span>
                <input class="rounded-lg border border-stone-300 px-3 py-2" name="label" value="{{ old('label', $address?->label) }}" maxlength="80" required>
            </label>
            <label class="flex flex-col gap-1 text-sm font-medium">
                <span>{{ __('Recipient name') }}</span>
                <input class="rounded-lg border border-stone-300 px-3 py-2" name="recipient_name" value="{{ old('recipient_name', $address?->recipient_name) }}" maxlength="255" autocomplete="name" required>
            </label>
            <label class="flex flex-col gap-1 text-sm font-medium">
                <span>{{ __('Recipient phone') }}</span>
                <input class="rounded-lg border border-stone-300 px-3 py-2" type="tel" name="recipient_phone" value="{{ old('recipient_phone', $address?->recipient_phone) }}" placeholder="+880..." autocomplete="tel" required>
            </label>
            <label class="flex flex-col gap-1 text-sm font-medium">
                <span>{{ __('Address line 1') }}</span>
                <input class="rounded-lg border border-stone-300 px-3 py-2" name="address_line1" value="{{ old('address_line1', $address?->address_line1) }}" maxlength="255" autocomplete="address-line1" required>
            </label>
            <label class="flex flex-col gap-1 text-sm font-medium">
                <span>{{ __('Address line 2 (optional)') }}</span>
                <input class="rounded-lg border border-stone-300 px-3 py-2" name="address_line2" value="{{ old('address_line2', $address?->address_line2) }}" maxlength="255" autocomplete="address-line2">
            </label>
            <div class="grid gap-5 sm:grid-cols-2">
                <label class="flex flex-col gap-1 text-sm font-medium">
                    <span>{{ __('District') }}</span>
                    <input class="rounded-lg border border-stone-300 px-3 py-2" name="district" value="{{ old('district', $address?->district) }}" maxlength="120" required>
                </label>
                <label class="flex flex-col gap-1 text-sm font-medium">
                    <span>{{ __('City / upazila') }}</span>
                    <input class="rounded-lg border border-stone-300 px-3 py-2" name="city" value="{{ old('city', $address?->city) }}" maxlength="120" required>
                </label>
            </div>
            <label class="flex flex-col gap-1 text-sm font-medium">
                <span>{{ __('Postal code (optional)') }}</span>
                <input class="rounded-lg border border-stone-300 px-3 py-2" name="postal_code" value="{{ old('postal_code', $address?->postal_code) }}" maxlength="24" autocomplete="postal-code">
            </label>
            <label class="flex items-start gap-3 text-sm font-medium">
                <input class="mt-1 rounded border-stone-300" type="checkbox" name="is_default" value="1" @checked(old('is_default', $address?->is_default ?? false))>
                <span>{{ __('Make this my default delivery address') }}</span>
            </label>
            @unless ($address)
                <p class="text-xs text-zinc-500">{{ __('Your first saved address becomes the default automatically.') }}</p>
            @endunless
            <button class="w-fit rounded-lg bg-emerald-800 px-5 py-3 font-semibold text-white" type="submit">
                {{ $address ? __('Save address') : __('Add address') }}
            </button>
        </form>
    </div>
</x-layouts::storefront>
