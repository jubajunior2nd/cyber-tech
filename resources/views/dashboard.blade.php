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
                                    <td class="px-4 py-3">{{ $recentUser->is_active ? __('Active') : __('Inactive') }}</td>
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
        <div class="mx-auto flex max-w-5xl flex-col gap-6 px-5 py-10 sm:px-8 sm:py-14">
            <div>
                <h1 class="text-3xl font-black tracking-tight">{{ __('Welcome, :name', ['name' => auth()->user()->name]) }}</h1>
                <p class="mt-2 text-zinc-600">{{ __('Manage your customer account and recent activity.') }}</p>
            </div>
            <div class="grid gap-4 sm:grid-cols-3">
                <a class="rounded-2xl border border-stone-200 bg-white p-6 font-semibold text-emerald-900 hover:border-emerald-700" href="{{ route('orders.index') }}">{{ __('View my orders') }}</a>
                <a class="rounded-2xl border border-stone-200 bg-white p-6 font-semibold text-emerald-900 hover:border-emerald-700" href="{{ route('account.addresses.index') }}">{{ __('Manage saved addresses') }}</a>
                <a class="rounded-2xl border border-stone-200 bg-white p-6 font-semibold text-emerald-900 hover:border-emerald-700" href="{{ route('profile.edit') }}">{{ __('Edit profile') }}</a>
            </div>
        </div>
    @endif
</x-layouts::app>
