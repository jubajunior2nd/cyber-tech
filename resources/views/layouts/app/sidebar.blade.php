<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" class="dark">
    <head>
        @include('partials.head')
    </head>
    <body class="min-h-screen bg-white dark:bg-zinc-800">
        <flux:sidebar sticky collapsible="mobile" class="border-e border-zinc-200 bg-zinc-50 dark:border-zinc-700 dark:bg-zinc-900">
            <flux:sidebar.header>
                <x-app-logo :sidebar="true" href="{{ route('dashboard') }}" wire:navigate />
                <flux:sidebar.collapse class="lg:hidden" />
            </flux:sidebar.header>

            <flux:sidebar.nav>
                <flux:sidebar.group :heading="__('Platform')" class="grid">
                    <flux:sidebar.item icon="home" :href="route('dashboard')" :current="request()->routeIs('dashboard')" wire:navigate>
                        {{ __('Dashboard') }}
                    </flux:sidebar.item>
                    <flux:sidebar.item icon="map-pin" :href="route('account.addresses.index')" :current="request()->routeIs('account.addresses.*')" wire:navigate>
                        {{ __('Saved addresses') }}
                    </flux:sidebar.item>
                </flux:sidebar.group>
                @can('catalog.products.view')
                    <flux:sidebar.group :heading="__('Catalog')" class="grid">
                        <flux:sidebar.item icon="tag" :href="route('catalog.products.index')" :current="request()->routeIs('catalog.products.*')" wire:navigate>
                            {{ __('Products') }}
                        </flux:sidebar.item>
                        @can('catalog.categories.manage')
                            <flux:sidebar.item icon="squares-2x2" :href="route('catalog.categories.index')" :current="request()->routeIs('catalog.categories.*')" wire:navigate>
                                {{ __('Categories') }}
                            </flux:sidebar.item>
                        @endcan
                        @can('catalog.brands.manage')
                            <flux:sidebar.item icon="building-storefront" :href="route('catalog.brands.index')" :current="request()->routeIs('catalog.brands.*')" wire:navigate>
                                {{ __('Brands') }}
                            </flux:sidebar.item>
                        @endcan
                    </flux:sidebar.group>
                @endcan
                @can('inventory.stock.view')
                    <flux:sidebar.group :heading="__('Inventory')" class="grid">
                        <flux:sidebar.item icon="archive-box" :href="route('inventory.stock.index')" :current="request()->routeIs('inventory.stock.*')" wire:navigate>
                            {{ __('Stock') }}
                        </flux:sidebar.item>
                        <flux:sidebar.item icon="clipboard-document-list" :href="route('inventory.movements.index')" :current="request()->routeIs('inventory.movements.*')" wire:navigate>
                            {{ __('Stock movements') }}
                        </flux:sidebar.item>
                    </flux:sidebar.group>
                @endcan
                @if (auth()->user()->can('checkout.settings.manage') || auth()->user()->can('checkout.tax.manage'))
                    <flux:sidebar.group :heading="__('Checkout')" class="grid">
                        @can('checkout.settings.manage')
                            <flux:sidebar.item icon="truck" :href="route('admin.checkout.settings.edit')" :current="request()->routeIs('admin.checkout.settings.*')" wire:navigate>
                                {{ __('Shipping and tax') }}
                            </flux:sidebar.item>
                        @endcan
                        @can('checkout.tax.manage')
                            <flux:sidebar.item icon="receipt-percent" :href="route('admin.checkout.tax-categories.index')" :current="request()->routeIs('admin.checkout.tax-categories.*')" wire:navigate>
                                {{ __('VAT categories') }}
                            </flux:sidebar.item>
                        @endcan
                    </flux:sidebar.group>
                @endif
                @can('orders.view')
                    <flux:sidebar.group :heading="__('Orders')" class="grid">
                        <flux:sidebar.item icon="receipt-percent" :href="route('admin.orders.index')" :current="request()->routeIs('admin.orders.*')" wire:navigate>
                            {{ __('Order management') }}
                        </flux:sidebar.item>
                    </flux:sidebar.group>
                @endcan
                @can('fulfillment.shipments.view')
                    <flux:sidebar.group :heading="__('Fulfillment')" class="grid">
                        @can('fulfillment.shipments.assign')
                            <flux:sidebar.item icon="truck" :href="route('admin.fulfillment.index')" :current="request()->routeIs('admin.fulfillment.*')" wire:navigate>
                                {{ __('Shipment assignments') }}
                            </flux:sidebar.item>
                        @else
                            <flux:sidebar.item icon="truck" :href="route('delivery.shipments.index')" :current="request()->routeIs('delivery.shipments.*')" wire:navigate>
                                {{ __('Assigned deliveries') }}
                            </flux:sidebar.item>
                        @endcan
                    </flux:sidebar.group>
                @endcan
                @can('fulfillment.cod.view')
                    <flux:sidebar.group :heading="__('Finance')" class="grid">
                        <flux:sidebar.item icon="banknotes" :href="route('admin.cod-reconciliation.index')" :current="request()->routeIs('admin.cod-reconciliation.*')" wire:navigate>
                            {{ __('COD reconciliation') }}
                        </flux:sidebar.item>
                    </flux:sidebar.group>
                @endcan
                @canany(['identity.staff.view', 'identity.users.view'])
                    <flux:sidebar.group :heading="__('Identity & Access')" class="grid">
                        @can('identity.users.view')
                            <flux:sidebar.item icon="users" :href="route('identity.users.index')" :current="request()->routeIs('identity.users.*')" wire:navigate>
                                {{ __('Core users') }}
                            </flux:sidebar.item>
                        @endcan
                        @can('identity.staff.view')
                            <flux:sidebar.item icon="users" :href="route('identity.staff.index')" :current="request()->routeIs('identity.staff.*')" wire:navigate>
                                {{ __('Staff') }}
                            </flux:sidebar.item>
                        @endcan
                    </flux:sidebar.group>
                @endcan
            </flux:sidebar.nav>

            <flux:spacer />

            <flux:sidebar.nav>
                <flux:sidebar.item icon="folder-git-2" href="https://github.com/laravel/livewire-starter-kit" target="_blank">
                    {{ __('Repository') }}
                </flux:sidebar.item>

                <flux:sidebar.item icon="book-open-text" href="https://laravel.com/docs/starter-kits#livewire" target="_blank">
                    {{ __('Documentation') }}
                </flux:sidebar.item>
            </flux:sidebar.nav>

            <x-desktop-user-menu class="hidden lg:block" :name="auth()->user()->name" />
        </flux:sidebar>

        <!-- Mobile User Menu -->
        <flux:header class="lg:hidden">
            <flux:sidebar.toggle class="lg:hidden" icon="bars-2" inset="left" />

            <flux:spacer />

            <flux:dropdown position="top" align="end">
                <flux:profile
                    :initials="auth()->user()->initials()"
                    icon-trailing="chevron-down"
                />

                <flux:menu>
                    <flux:menu.radio.group>
                        <div class="p-0 text-sm font-normal">
                            <div class="flex items-center gap-2 px-1 py-1.5 text-start text-sm">
                                <flux:avatar
                                    :name="auth()->user()->name"
                                    :initials="auth()->user()->initials()"
                                />

                                <div class="grid flex-1 text-start text-sm leading-tight">
                                    <flux:heading class="truncate">{{ auth()->user()->name }}</flux:heading>
                                    <flux:text class="truncate">{{ auth()->user()->email }}</flux:text>
                                </div>
                            </div>
                        </div>
                    </flux:menu.radio.group>

                    <flux:menu.separator />

                    <flux:menu.radio.group>
                        <flux:menu.item :href="route('profile.edit')" icon="cog" wire:navigate>
                            {{ __('Settings') }}
                        </flux:menu.item>
                    </flux:menu.radio.group>

                    <flux:menu.separator />

                    <form method="POST" action="{{ route('logout') }}" class="w-full">
                        @csrf
                        <flux:menu.item
                            as="button"
                            type="submit"
                            icon="arrow-right-start-on-rectangle"
                            class="w-full cursor-pointer"
                            data-test="logout-button"
                        >
                            {{ __('Log out') }}
                        </flux:menu.item>
                    </form>
                </flux:menu>
            </flux:dropdown>
        </flux:header>

        {{ $slot }}

        @persist('toast')
            <flux:toast.group>
                <flux:toast />
            </flux:toast.group>
        @endpersist

        @fluxScripts
    </body>
</html>
