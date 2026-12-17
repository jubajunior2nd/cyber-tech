<x-layouts::app :title="__('Core users')">
    <div class="mx-auto flex w-full max-w-6xl flex-col gap-6 p-6">
        <div class="flex flex-wrap items-start justify-between gap-4">
            <div>
                <flux:heading size="xl">{{ __('Core users') }}</flux:heading>
                <flux:text>{{ __('Manage customer accounts and staff onboarding. Staff accounts must be deactivated, not deleted.') }}</flux:text>
            </div>
            <div class="flex flex-wrap gap-3">
                @can('identity.customers.create')
                    <flux:button :href="route('identity.users.create', ['type' => 'customer'])" wire:navigate>
                        {{ __('Add customer') }}
                    </flux:button>
                @endcan
                @can('identity.staff.create')
                    @can('identity.roles.assign')
                        <flux:button variant="primary" :href="route('identity.users.create', ['type' => 'staff'])" wire:navigate>
                            {{ __('Add staff') }}
                        </flux:button>
                    @endcan
                @endcan
            </div>
        </div>

        @if (session('status'))
            <flux:callout variant="success">{{ session('status') }}</flux:callout>
        @endif
        @error('user')
            <flux:callout variant="danger">{{ $message }}</flux:callout>
        @enderror
        @error('reason')
            <flux:callout variant="danger">{{ $message }}</flux:callout>
        @enderror

        <div class="overflow-x-auto rounded-xl border border-zinc-200 dark:border-zinc-700">
            <table class="w-full text-left text-sm">
                <thead class="bg-zinc-50 dark:bg-zinc-900">
                    <tr>
                        <th class="px-4 py-3">{{ __('Name') }}</th>
                        <th class="px-4 py-3">{{ __('Email') }}</th>
                        <th class="px-4 py-3">{{ __('Account type') }}</th>
                        @can('identity.roles.view')
                            <th class="px-4 py-3">{{ __('Roles') }}</th>
                        @endcan
                        <th class="px-4 py-3">{{ __('Status') }}</th>
                        <th class="px-4 py-3"><span class="sr-only">{{ __('Actions') }}</span></th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-zinc-200 dark:divide-zinc-700">
                    @forelse ($users as $user)
                        <tr>
                            <td class="px-4 py-3 font-medium">{{ $user->name }}</td>
                            <td class="px-4 py-3">{{ $user->email }}</td>
                            <td class="px-4 py-3">{{ $user->staffProfile ? __('Staff') : __('Customer') }}</td>
                            @can('identity.roles.view')
                                <td class="px-4 py-3">
                                    {{ $user->getRoleNames()->map(fn ($role) => str($role)->replace('-', ' ')->title())->join(', ') ?: __('No roles') }}
                                </td>
                            @endcan
                            <td class="px-4 py-3">
                                <span class="{{ $user->is_active ? 'text-emerald-700 dark:text-emerald-400' : 'text-red-700 dark:text-red-400' }}">
                                    {{ $user->is_active ? __('Active') : __('Inactive') }}
                                </span>
                            </td>
                            <td class="px-4 py-3 text-right">
                                @if ($user->staffProfile)
                                    @can('identity.staff.view')
                                        <a class="font-semibold underline underline-offset-4" href="{{ route('identity.staff.show', $user) }}">
                                            {{ __('Manage staff') }}
                                        </a>
                                    @else
                                        <span class="text-zinc-500">{{ __('Managed as staff') }}</span>
                                    @endcan
                                @elseif (auth()->user()->can('identity.customers.delete'))
                                    @if ($user->orders_count === 0)
                                        <form
                                            method="POST"
                                            action="{{ route('identity.users.destroy', $user) }}"
                                            class="flex min-w-56 flex-col items-end gap-2"
                                            onsubmit="return confirm('{{ __('Permanently delete this customer account?') }}')"
                                        >
                                            @csrf
                                            @method('DELETE')
                                            <flux:input name="reason" :label="__('Deletion reason')" required maxlength="1000" />
                                            <flux:button type="submit" variant="danger" size="sm">
                                                {{ __('Delete customer') }}
                                            </flux:button>
                                        </form>
                                    @else
                                        <span class="text-zinc-500">{{ __('Retained: order history') }}</span>
                                    @endif
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td class="px-4 py-8 text-center text-zinc-500" colspan="@can('identity.roles.view') 6 @else 5 @endcan">
                                {{ __('No customer or staff accounts found.') }}
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        {{ $users->links() }}
    </div>
</x-layouts::app>
