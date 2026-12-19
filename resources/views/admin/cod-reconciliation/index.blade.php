<x-layouts::app :title="__('COD reconciliation')">
    <div class="mx-auto flex w-full max-w-7xl flex-col gap-6 p-6">
        <div>
            <h1 class="text-2xl font-bold">{{ __('COD reconciliation') }}</h1>
            <p class="mt-1 text-sm text-zinc-600">{{ __('Confirm each cash handover against the delivery-agent collection. Customer contact details are not shown here.') }}</p>
        </div>

        @if (session('status'))
            <div class="rounded-lg border border-emerald-200 bg-emerald-50 p-4 text-emerald-900">{{ session('status') }}</div>
        @endif
        @if ($errors->any())
            <div class="rounded-lg border border-red-200 bg-red-50 p-4 text-red-900" role="alert">
                <ul class="list-inside list-disc">@foreach ($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul>
            </div>
        @endif

        <div class="flex flex-col gap-4">
            @forelse ($collections as $collection)
                <article class="rounded-xl border border-zinc-200 bg-white p-5">
                    <div class="flex flex-wrap justify-between gap-3">
                        <div>
                            <h2 class="font-bold">{{ $collection->order->order_number }}</h2>
                            <p class="mt-1 text-sm text-zinc-600">{{ __('Collected by') }} {{ $collection->collector?->name ?? __('Former staff member') }} · {{ $collection->collected_at->format('M j, Y H:i') }}</p>
                        </div>
                        <p class="font-bold">{{ $collection->order->currency }} {{ $collection->collected_amount }}</p>
                    </div>
                    <form
                        method="POST"
                        action="{{ route('admin.cod-reconciliation.reconcile', $collection) }}"
                        class="mt-5 grid gap-3 border-t border-zinc-200 pt-5 sm:grid-cols-[1fr_1fr_auto] sm:items-end"
                        data-confirm="{{ __('Reconcile this COD collection? This financial change is audited.') }}"
                    >
                        @csrf
                        <label class="flex flex-col gap-1 text-sm font-medium">
                            <span>{{ __('Cash handover amount') }} ({{ $collection->order->currency }})</span>
                            <input class="rounded-lg border border-zinc-300 px-3 py-2" name="amount" inputmode="decimal" required>
                        </label>
                        <label class="flex flex-col gap-1 text-sm font-medium">
                            <span>{{ __('Reconciliation reason') }}</span>
                            <input class="rounded-lg border border-zinc-300 px-3 py-2" name="reason" maxlength="1000" required>
                        </label>
                        <button class="rounded-lg bg-zinc-900 px-4 py-2 font-semibold text-white" type="submit">{{ __('Reconcile') }}</button>
                    </form>
                </article>
            @empty
                <div class="rounded-xl border border-zinc-200 bg-white p-6 text-zinc-600">{{ __('No COD collections are awaiting reconciliation.') }}</div>
            @endforelse
        </div>
        {{ $collections->links() }}
    </div>
</x-layouts::app>
