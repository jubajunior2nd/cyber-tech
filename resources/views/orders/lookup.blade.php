<x-layouts::storefront :title="__('Track a guest order')">
    <div class="mx-auto flex max-w-xl flex-col gap-6 px-5 py-10 sm:px-8 sm:py-14">
        <div>
            <h1 class="text-3xl font-black tracking-tight">{{ __('Track a guest order') }}</h1>
            <p class="mt-2 text-sm text-zinc-600">{{ __('Enter the private lookup token shown when your guest order was placed.') }}</p>
        </div>

        @if ($errors->any())
            <div class="rounded-xl border border-red-200 bg-red-50 p-4 text-red-900" role="alert">
                {{ __('The order lookup details could not be verified.') }}
            </div>
        @endif

        <form method="POST" action="{{ route('orders.lookup.store') }}" class="flex flex-col gap-4 rounded-2xl border border-stone-200 bg-white p-6">
            @csrf
            <label class="flex flex-col gap-1 text-sm font-medium">
                <span>{{ __('Private order lookup token') }}</span>
                <input class="rounded-lg border border-stone-300 px-3 py-2" name="token" autocomplete="off" spellcheck="false" maxlength="64" required>
            </label>
            <button class="rounded-lg bg-emerald-800 px-5 py-3 font-semibold text-white" type="submit">{{ __('Find order') }}</button>
        </form>

        <p class="text-sm text-zinc-500">{{ __('This token is a private credential. Do not share it. The system never sends guest order tokens by email or SMS.') }}</p>
    </div>
</x-layouts::storefront>
