<x-layouts::storefront :title="$address ? __('Edit address') : __('Add address')">
    <div class="address-entry-page mx-auto flex max-w-3xl flex-col gap-5 px-4 py-6 sm:px-8 sm:py-10">
        <div class="address-entry-hero relative overflow-hidden rounded-xl bg-zinc-950 px-5 py-6 text-white shadow-[0_16px_40px_rgb(24_24_27/14%)] sm:px-7">
            <a class="inline-flex items-center gap-2 text-sm font-bold text-emerald-300 hover:text-white" href="{{ route('account.addresses.index') }}">
                <svg class="size-4" viewBox="0 0 24 24" fill="none" aria-hidden="true"><path d="m15 18-6-6 6-6" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" /></svg>
                {{ __('Back to saved addresses') }}
            </a>
            <h1 class="mt-4 text-2xl font-black tracking-tight sm:text-3xl">{{ $address ? __('Edit address') : __('Add a delivery address') }}</h1>
            <p class="mt-2 max-w-xl text-sm leading-6 text-zinc-300">{{ __('Keep your delivery details accurate for faster checkout and easier order updates.') }}</p>
            <div class="absolute -right-14 -top-16 size-40 rounded-full border-[32px] border-emerald-400/10" aria-hidden="true"></div>
            <div class="mt-5 h-1 overflow-hidden rounded-full bg-white/10" aria-hidden="true">
                <div class="address-entry-progress h-full w-2/3 rounded-full bg-gradient-to-r from-emerald-400 to-sky-400"></div>
            </div>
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
            class="address-entry-form overflow-hidden rounded-xl border border-stone-200 bg-white shadow-[0_18px_50px_rgb(24_24_27/8%)]"
        >
            @csrf
            @if ($address)
                @method('PUT')
            @endif

            <div class="border-b border-stone-200 bg-stone-50/70 px-5 py-5 sm:px-7">
                <div class="flex items-center gap-3">
                    <span class="address-entry-step flex size-9 items-center justify-center rounded-full bg-emerald-100 text-sm font-black text-emerald-900 shadow-[0_6px_16px_rgb(16_185_129/18%)]">1</span>
                    <div>
                        <h2 class="font-black">{{ __('Address details') }}</h2>
                        <p class="mt-0.5 text-sm text-zinc-500">{{ __('Choose a label and delivery location') }}</p>
                    </div>
                </div>
            </div>

            <div class="grid gap-5 px-5 py-5 sm:grid-cols-2 sm:px-7">
            <label class="flex flex-col gap-1 text-sm font-medium sm:col-span-1">
                <span>{{ __('Address label') }}</span>
                <select class="min-h-11 rounded-lg border border-stone-300 bg-white px-3 py-2 outline-none transition focus:border-emerald-700 focus:ring-2 focus:ring-emerald-100" name="label" required>
                    @foreach (['Home', 'Office'] as $label)
                        <option value="{{ $label }}" @selected(old('label', $address?->label ?? 'Home') === $label)>{{ __($label) }}</option>
                    @endforeach
                </select>
            </label>
            <label class="flex flex-col gap-1 text-sm font-medium sm:col-span-1">
                <span>{{ __('Recipient name') }}</span>
                <input class="min-h-11 rounded-lg border border-stone-300 px-3 py-2 outline-none transition focus:border-emerald-700 focus:ring-2 focus:ring-emerald-100" name="recipient_name" value="{{ old('recipient_name', $address?->recipient_name ?? $accountUser?->name) }}" maxlength="255" autocomplete="name" required>
            </label>
            <div class="grid gap-5 sm:col-span-2 sm:grid-cols-2">
                <label class="flex flex-col gap-1 text-sm font-medium">
                    <span>{{ __('Recipient phone') }}</span>
                    <input class="min-h-11 rounded-lg border border-stone-300 px-3 py-2 outline-none transition focus:border-emerald-700 focus:ring-2 focus:ring-emerald-100" type="tel" name="recipient_phone" value="{{ old('recipient_phone', $address?->recipient_phone ?? $accountUser?->phone) }}" placeholder="01XXXXXXXXX" pattern="01[0-9]{9}" inputmode="numeric" autocomplete="tel" required>
                </label>
                <label class="flex flex-col gap-1 text-sm font-medium">
                    <span>{{ __('Recipient email') }} <span class="font-normal text-zinc-500">({{ __('Optional') }})</span></span>
                    <input class="min-h-11 rounded-lg border border-stone-300 px-3 py-2 outline-none transition focus:border-emerald-700 focus:ring-2 focus:ring-emerald-100" type="email" name="recipient_email" value="{{ old('recipient_email', $address?->recipient_email ?? $accountUser?->email) }}" placeholder="name@example.com" autocomplete="email">
                </label>
            </div>
            <label class="flex flex-col gap-1 text-sm font-medium sm:col-span-2">
                <span>{{ __('Detailed address') }}</span>
                <input class="min-h-11 rounded-lg border border-stone-300 px-3 py-2 outline-none transition focus:border-emerald-700 focus:ring-2 focus:ring-emerald-100" name="address_line1" value="{{ old('address_line1', $address?->address_line1 ?? $prefillAddress?->address_line1) }}" maxlength="255" autocomplete="address-line1" required>
            </label>
            <label class="flex flex-col gap-1 text-sm font-medium sm:col-span-2">
                <span>{{ __('Address line 2 (optional)') }}</span>
                <input class="min-h-11 rounded-lg border border-stone-300 px-3 py-2 outline-none transition focus:border-emerald-700 focus:ring-2 focus:ring-emerald-100" name="address_line2" value="{{ old('address_line2', $address?->address_line2 ?? $prefillAddress?->address_line2) }}" maxlength="255" autocomplete="address-line2">
            </label>
            <div class="grid gap-5 sm:col-span-2 sm:grid-cols-3">
                <label class="flex flex-col gap-1 text-sm font-medium">
                    <span>{{ __('Division') }}</span>
                    <select id="division" class="min-h-11 rounded-lg border border-stone-300 bg-white px-3 py-2 outline-none transition focus:border-emerald-700 focus:ring-2 focus:ring-emerald-100" name="division" required>
                        <option value="">{{ __('Select division') }}</option>
                        @foreach (array_keys(config('bangladesh-addresses', [])) as $division)
                            <option value="{{ $division }}" @selected(old('division', $address?->division ?? $prefillAddress?->division) === $division)>{{ $division }}</option>
                        @endforeach
                    </select>
                </label>
                <label class="flex flex-col gap-1 text-sm font-medium">
                    <span>{{ __('District') }}</span>
                    <select id="district" class="min-h-11 rounded-lg border border-stone-300 bg-white px-3 py-2 outline-none transition focus:border-emerald-700 focus:ring-2 focus:ring-emerald-100" name="district" required>
                        <option value="">{{ __('Select district') }}</option>
                    </select>
                </label>
                <label class="flex flex-col gap-1 text-sm font-medium">
                    <span>{{ __('Upazila / metropolitan area') }}</span>
                    <select id="city" class="min-h-11 rounded-lg border border-stone-300 bg-white px-3 py-2 outline-none transition focus:border-emerald-700 focus:ring-2 focus:ring-emerald-100" name="city" required>
                        <option value="">{{ __('Select upazila or area') }}</option>
                    </select>
                </label>
            </div>
            <label class="flex flex-col gap-1 text-sm font-medium sm:col-span-2">
                <span>{{ __('Postal code (optional)') }}</span>
                <input class="min-h-11 rounded-lg border border-stone-300 px-3 py-2 outline-none transition focus:border-emerald-700 focus:ring-2 focus:ring-emerald-100" name="postal_code" value="{{ old('postal_code', $address?->postal_code ?? $prefillAddress?->postal_code) }}" maxlength="24" autocomplete="postal-code">
            </label>
            </div>

            <div class="border-t border-stone-200 bg-stone-50/40 px-5 py-5 sm:px-7">
                <div class="mb-5 flex items-center gap-3">
                    <span class="address-entry-step flex size-9 items-center justify-center rounded-full bg-sky-100 text-sm font-black text-sky-900 shadow-[0_6px_16px_rgb(14_165_233/18%)]">2</span>
                    <div>
                        <h2 class="font-black">{{ __('Contact details') }}</h2>
                        <p class="mt-0.5 text-sm text-zinc-500">{{ __('Used for delivery updates') }}</p>
                    </div>
                </div>

                <label class="address-entry-default flex items-start gap-3 rounded-lg border border-sky-200/70 bg-white px-4 py-3 text-sm font-medium transition hover:border-sky-400 hover:bg-sky-50/40">
                <input class="mt-1 rounded border-stone-300" type="checkbox" name="is_default" value="1" @checked(old('is_default', $address?->is_default ?? false))>
                <span>{{ __('Make this my default delivery address') }}</span>
            </label>
            @unless ($address)
                <p class="text-xs text-zinc-500">{{ __('Your first saved address becomes the default automatically.') }}</p>
            @endunless
            </div>

            <div class="sticky bottom-0 grid grid-cols-[auto_1fr] items-center justify-end gap-3 border-t border-stone-200 bg-white/95 px-5 py-4 shadow-[0_-8px_24px_rgb(24_24_27/5%)] backdrop-blur sm:flex sm:px-7">
                <a href="{{ route('account.addresses.index') }}" class="rounded-lg border border-stone-300 px-4 py-3 text-sm font-bold text-zinc-700 hover:bg-stone-50">{{ __('Cancel') }}</a>
                <button class="address-entry-submit min-h-11 w-full rounded-lg bg-emerald-800 px-5 py-3 text-sm font-bold text-white shadow-[0_8px_20px_rgb(6_95_70/22%)] transition duration-200 hover:-translate-y-0.5 hover:bg-emerald-900 hover:shadow-[0_12px_24px_rgb(6_95_70/28%)] active:translate-y-0 sm:w-auto" type="submit">
                    {{ $address ? __('Save address') : __('Add address') }}
                </button>
            </div>
        </form>
    </div>

    <script>
        const bangladeshAddresses = @json(config('bangladesh-addresses', []));
        const divisionSelect = document.getElementById('division');
        const districtSelect = document.getElementById('district');
        const citySelect = document.getElementById('city');
        const selectedDistrict = @json(old('district', $address?->district ?? $prefillAddress?->district));
        const selectedCity = @json(old('city', $address?->city ?? $prefillAddress?->city));

        function fillDistricts(selected = '') {
            const division = divisionSelect.value;
            const districts = bangladeshAddresses[division] ? Object.keys(bangladeshAddresses[division]) : [];

            districtSelect.innerHTML = '<option value="">{{ __('Select district') }}</option>';
            districts.forEach((district) => {
                districtSelect.add(new Option(district, district, false, district === selected));
            });
            districtSelect.disabled = districts.length === 0;
            fillCities(selected === districtSelect.value ? selectedCity : '');
        }

        function fillCities(selected = '') {
            const division = divisionSelect.value;
            const district = districtSelect.value;
            const areas = bangladeshAddresses[division]?.[district] ?? [];

            citySelect.innerHTML = '<option value="">{{ __('Select upazila or area') }}</option>';
            areas.forEach((area) => {
                citySelect.add(new Option(area, area, false, area === selected));
            });
            citySelect.disabled = areas.length === 0;
        }

        divisionSelect.addEventListener('change', () => fillDistricts());
        districtSelect.addEventListener('change', () => fillCities());

        if (divisionSelect.value) {
            fillDistricts(selectedDistrict);
        } else {
            districtSelect.disabled = true;
            citySelect.disabled = true;
        }
    </script>
</x-layouts::storefront>
