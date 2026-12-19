<x-layouts::app :title="__('Dashboard')">
    @if (auth()->user()->staffProfile()->exists())
        @if ($userManagement !== null)
            <div class="mx-auto flex w-full max-w-6xl flex-col gap-6 p-6">
                <div class="flex flex-wrap items-start justify-between gap-4">
                    <div>
                        <flux:heading size="xl">{{ __('User management') }}</flux:heading>
                        <flux:text>{{ __('Manage customer and staff accounts, invitations, access, and retention.') }}</flux:text>
                    </div>
                    <div class="flex flex-wrap gap-3">
                        <flux:button variant="primary" :href="route('identity.users.index')" wire:navigate>
                            {{ __('Manage all users') }}
                        </flux:button>
                        @can('identity.customers.create')
                            <flux:button :href="route('identity.users.create', ['type' => 'customer'])" wire:navigate>
                                {{ __('Add customer') }}
                            </flux:button>
                        @endcan
                        @can('identity.staff.create')
                            @can('identity.roles.assign')
                                <flux:button :href="route('identity.users.create', ['type' => 'staff'])" wire:navigate>
                                    {{ __('Add staff') }}
                                </flux:button>
                            @endcan
                        @endcan
                    </div>
                </div>

                <div class="grid gap-4 sm:grid-cols-3">
                    <div class="rounded-xl border border-zinc-200 p-5 dark:border-zinc-700">
                        <flux:text>{{ __('Customers') }}</flux:text>
                        <p class="mt-2 text-3xl font-semibold">{{ $userManagement['customers'] }}</p>
                    </div>
                    <div class="rounded-xl border border-zinc-200 p-5 dark:border-zinc-700">
                        <flux:text>{{ __('Staff accounts') }}</flux:text>
                        <p class="mt-2 text-3xl font-semibold">{{ $userManagement['staff'] }}</p>
                    </div>
                    <div class="rounded-xl border border-zinc-200 p-5 dark:border-zinc-700">
                        <flux:text>{{ __('Inactive accounts') }}</flux:text>
                        <p class="mt-2 text-3xl font-semibold">{{ $userManagement['inactive'] }}</p>
                    </div>
                </div>

                <section class="overflow-x-auto rounded-xl border border-zinc-200 dark:border-zinc-700">
                    <div class="flex items-center justify-between gap-4 p-5">
                        <div>
                            <flux:heading>{{ __('Recently added users') }}</flux:heading>
                            <flux:text>{{ __('Latest five customer and staff accounts.') }}</flux:text>
                        </div>
                        <a class="font-semibold underline underline-offset-4" href="{{ route('identity.users.index') }}" wire:navigate>
                            {{ __('View all') }}
                        </a>
                    </div>
                    <table class="w-full text-left text-sm">
                        <thead class="bg-zinc-50 dark:bg-zinc-900">
                            <tr>
                                <th class="px-4 py-3">{{ __('Name') }}</th>
                                <th class="px-4 py-3">{{ __('Email') }}</th>
                                <th class="px-4 py-3">{{ __('Account type') }}</th>
                                <th class="px-4 py-3">{{ __('Status') }}</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-zinc-200 dark:divide-zinc-700">
                            @forelse ($recentUsers as $recentUser)
                                <tr>
                                    <td class="px-4 py-3 font-medium">{{ $recentUser->name }}</td>
                                    <td class="px-4 py-3">{{ $recentUser->email }}</td>
                                    <td class="px-4 py-3">{{ $recentUser->staffProfile ? __('Staff') : __('Customer') }}</td>
                                    <td class="px-4 py-3">
                                        <x-status-badge :status="$recentUser->is_active ? 'active' : 'inactive'" />
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td class="px-4 py-8 text-center text-zinc-500" colspan="4">
                                        {{ __('No additional accounts yet. Use the actions above to add a customer or staff member.') }}
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </section>
            </div>
        @else
            <div class="flex h-full w-full flex-1 flex-col gap-4 rounded-xl">
                <div class="grid auto-rows-min gap-4 md:grid-cols-3">
                    <div class="relative aspect-video overflow-hidden rounded-xl border border-neutral-200 dark:border-neutral-700">
                        <x-placeholder-pattern class="absolute inset-0 size-full stroke-gray-900/20 dark:stroke-neutral-100/20" />
                    </div>
                    <div class="relative aspect-video overflow-hidden rounded-xl border border-neutral-200 dark:border-neutral-700">
                        <x-placeholder-pattern class="absolute inset-0 size-full stroke-gray-900/20 dark:stroke-neutral-100/20" />
                    </div>
                    <div class="relative aspect-video overflow-hidden rounded-xl border border-neutral-200 dark:border-neutral-700">
                        <x-placeholder-pattern class="absolute inset-0 size-full stroke-gray-900/20 dark:stroke-neutral-100/20" />
                    </div>
                </div>
                <div class="relative h-full flex-1 overflow-hidden rounded-xl border border-neutral-200 dark:border-neutral-700">
                    <x-placeholder-pattern class="absolute inset-0 size-full stroke-gray-900/20 dark:stroke-neutral-100/20" />
                </div>
            </div>
        @endif
    @else
        <div class="customer-dashboard mx-auto flex w-full max-w-5xl flex-col gap-4 px-4 py-5 sm:gap-6 sm:px-8 sm:py-10">
            <section class="customer-dashboard-hero relative overflow-hidden rounded-xl border border-zinc-800 bg-zinc-950 px-5 py-5 text-white shadow-[0_18px_44px_rgb(24_24_27/12%)] sm:px-8 sm:py-8">
                <div class="relative z-10 flex flex-col gap-6 sm:flex-row sm:items-center sm:justify-between">
                    <div class="max-w-xl">
                        <p class="text-sm font-semibold text-emerald-300">{{ __('Customer account') }}</p>
                        <h1 class="mt-2 text-2xl font-black leading-tight sm:text-3xl">{{ __('Welcome, :name', ['name' => auth()->user()->name]) }}</h1>
                        <p class="mt-2 max-w-lg text-sm leading-6 text-zinc-300">{{ __('Everything you need for orders, addresses, and profile settings.') }}</p>
                    </div>
                    <a href="{{ route('orders.index') }}" wire:navigate class="customer-dashboard-primary inline-flex h-11 w-full shrink-0 items-center justify-center gap-2 rounded-lg bg-emerald-400 px-5 text-sm font-bold text-zinc-950 shadow-[0_10px_24px_rgb(52_211_153/18%)] transition duration-200 hover:-translate-y-1 hover:bg-emerald-300 hover:shadow-[0_14px_28px_rgb(52_211_153/24%)] focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-emerald-300 sm:w-auto">
                        {{ __('View my orders') }}
                        <svg class="size-4" viewBox="0 0 24 24" fill="none" aria-hidden="true"><path d="m9 18 6-6-6-6" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" /></svg>
                    </a>
                </div>
                <div class="absolute -right-14 -top-20 size-48 rounded-full border-[36px] border-emerald-400/10" aria-hidden="true"></div>
                <div class="absolute right-20 bottom-[-68px] size-40 rounded-full bg-sky-400/5 blur-2xl" aria-hidden="true"></div>
            </section>

            <div class="grid gap-4 sm:grid-cols-3">
                <a href="{{ route('orders.index') }}" wire:navigate class="customer-summary-card customer-summary-card--emerald group flex min-h-28 flex-col justify-between rounded-xl border border-zinc-200 bg-gradient-to-br from-white to-emerald-50/40 p-4 transition duration-200 hover:-translate-y-1.5 hover:border-emerald-400 hover:shadow-[0_18px_36px_rgb(16_185_129/12%)] focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-emerald-600 sm:min-h-36 sm:p-5 dark:border-zinc-700 dark:from-zinc-900 dark:to-emerald-950/20">
                    <div class="flex items-center justify-between">
                        <span class="flex size-10 items-center justify-center rounded-md bg-emerald-50 text-emerald-700 dark:bg-emerald-950 dark:text-emerald-300">
                            <svg class="size-5" viewBox="0 0 24 24" fill="none" aria-hidden="true"><path d="M6 3h12v18H6zM9 7h6M9 11h6M9 15h4" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round" /></svg>
                        </span>
                        <span class="text-3xl font-black">{{ $customerSummary['orders'] ?? 0 }}</span>
                    </div>
                    <div>
                        <p class="font-semibold">{{ __('My orders') }}</p>
                        <p class="mt-1 text-sm text-zinc-500">{{ __('Track status and history') }}</p>
                    </div>
                </a>

                <a href="{{ route('account.addresses.index') }}" wire:navigate class="customer-summary-card customer-summary-card--sky group flex min-h-28 flex-col justify-between rounded-xl border border-zinc-200 bg-gradient-to-br from-white to-sky-50/50 p-4 transition duration-200 hover:-translate-y-1.5 hover:border-sky-400 hover:shadow-[0_18px_36px_rgb(14_165_233/12%)] focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-sky-600 sm:min-h-36 sm:p-5 dark:border-zinc-700 dark:from-zinc-900 dark:to-sky-950/20">
                    <div class="flex items-center justify-between">
                        <span class="flex size-10 items-center justify-center rounded-md bg-sky-50 text-sky-700 dark:bg-sky-950 dark:text-sky-300">
                            <svg class="size-5" viewBox="0 0 24 24" fill="none" aria-hidden="true"><path d="M20 10c0 5-8 11-8 11S4 15 4 10a8 8 0 1 1 16 0Z" stroke="currentColor" stroke-width="1.7" /><circle cx="12" cy="10" r="2.5" stroke="currentColor" stroke-width="1.7" /></svg>
                        </span>
                        <span class="text-3xl font-black">{{ $customerSummary['addresses'] ?? 0 }}</span>
                    </div>
                    <div>
                        <p class="font-semibold">{{ __('Saved addresses') }}</p>
                        <p class="mt-1 text-sm text-zinc-500">{{ __('Manage delivery locations') }}</p>
                    </div>
                </a>

                <a href="{{ route('profile.edit') }}" wire:navigate class="customer-summary-card customer-summary-card--amber group flex min-h-28 flex-col justify-between rounded-xl border border-zinc-200 bg-gradient-to-br from-white to-amber-50/60 p-4 transition duration-200 hover:-translate-y-1.5 hover:border-amber-400 hover:shadow-[0_18px_36px_rgb(245_158_11/12%)] focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-amber-600 sm:min-h-36 sm:p-5 dark:border-zinc-700 dark:from-zinc-900 dark:to-amber-950/20">
                    <div class="flex size-10 items-center justify-center rounded-md bg-amber-50 text-amber-700 dark:bg-amber-950 dark:text-amber-300">
                        <svg class="size-5" viewBox="0 0 24 24" fill="none" aria-hidden="true"><circle cx="12" cy="8" r="3.5" stroke="currentColor" stroke-width="1.7" /><path d="M5 20c.7-3.5 3.2-5.2 7-5.2s6.3 1.7 7 5.2" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" /></svg>
                    </div>
                    <div>
                        <p class="font-semibold">{{ __('Profile settings') }}</p>
                        <p class="mt-1 text-sm text-zinc-500">{{ __('Update your account details') }}</p>
                    </div>
                </a>
            </div>

            <section class="customer-recent-orders overflow-hidden rounded-xl border border-zinc-200 bg-white shadow-[0_12px_32px_rgb(24_24_27/6%)] dark:border-zinc-700 dark:bg-zinc-900">
                <div class="flex items-center justify-between border-b border-zinc-200 px-5 py-4 dark:border-zinc-700">
                    <div>
                        <h2 class="font-bold">{{ __('Recent orders') }}</h2>
                        <p class="mt-1 text-sm text-zinc-500">{{ __('Your latest purchase activity') }}</p>
                    </div>
                    <a href="{{ route('orders.index') }}" wire:navigate class="text-sm font-bold text-emerald-700 hover:underline dark:text-emerald-300">{{ __('View all') }}</a>
                </div>

                @if ($recentOrders->isEmpty())
                    <div class="px-5 py-8 text-center">
                        <p class="font-semibold">{{ __('No orders yet') }}</p>
                        <p class="mt-1 text-sm text-zinc-500">{{ __('Your new orders will appear here.') }}</p>
                    </div>
                @else
                    <div class="divide-y divide-zinc-200 dark:divide-zinc-700">
                        @foreach ($recentOrders as $order)
                            <a href="{{ route('orders.show', ['orderNumber' => $order->order_number]) }}" wire:navigate class="grid gap-3 px-5 py-4 transition hover:bg-zinc-50 sm:grid-cols-[1fr_auto] sm:items-center dark:hover:bg-zinc-800">
                                <div class="min-w-0">
                                    <p class="truncate font-bold">{{ $order->order_number }}</p>
                                    <p class="mt-1 text-sm text-zinc-500">{{ $order->created_at->format('M j, Y') }} · {{ str_replace('_', ' ', $order->fulfillment_status) }}</p>
                                </div>
                                <div class="flex items-center justify-between gap-3 sm:justify-end">
                                    <x-status-badge :status="$order->status" />
                                    <p class="font-bold">{{ $order->currency }} {{ $order->grand_total }}</p>
                                </div>
                            </a>
                        @endforeach
                    </div>
                @endif
            </section>

            <a href="{{ route('home') }}" wire:navigate class="flex items-center justify-between rounded-lg border border-zinc-200 bg-white px-5 py-4 text-sm transition hover:border-emerald-600 hover:text-emerald-700 dark:border-zinc-700 dark:bg-zinc-900">
                <div>
                    <p class="font-semibold">{{ __('Continue shopping') }}</p>
                    <p class="mt-1 text-zinc-500">{{ __('Explore the latest products') }}</p>
                </div>
                <svg class="size-5" viewBox="0 0 24 24" fill="none" aria-hidden="true"><path d="m9 18 6-6-6-6" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" /></svg>
            </a>
        </div>
    @endif
</x-layouts::app>
