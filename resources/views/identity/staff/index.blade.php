<x-layouts::app :title="__('Staff')">
    <div class="mx-auto flex w-full max-w-6xl flex-col gap-6 p-6">
        <div>
            <flux:heading size="xl">{{ __('Staff') }}</flux:heading>
            <flux:text>{{ __('Review staff accounts and manage their assigned access.') }}</flux:text>
        </div>

        <div class="overflow-x-auto rounded-xl border border-zinc-200 dark:border-zinc-700">
            <table class="w-full text-left text-sm">
                <thead class="bg-zinc-50 dark:bg-zinc-900">
                    <tr>
                        <th class="px-4 py-3">{{ __('Staff member') }}</th>
                        <th class="px-4 py-3">{{ __('Job title') }}</th>
                        @can('identity.roles.view')
                            <th class="px-4 py-3">{{ __('Roles') }}</th>
                        @endcan
                        <th class="px-4 py-3">{{ __('Account status') }}</th>
                        <th class="px-4 py-3"><span class="sr-only">{{ __('Actions') }}</span></th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-zinc-200 dark:divide-zinc-700">
                    @forelse ($staffMembers as $staff)
                        <tr>
                            <td class="px-4 py-3 font-medium">{{ $staff->name }}</td>
                            <td class="px-4 py-3">{{ $staff->staffProfile->job_title ?? __('—') }}</td>
                            @can('identity.roles.view')
                                <td class="px-4 py-3">{{ $staff->getRoleNames()->map(fn ($role) => str($role)->replace('-', ' ')->title())->join(', ') ?: __('No roles') }}</td>
                            @endcan
                            <td class="px-4 py-3">
                                <span class="{{ $staff->is_active ? 'text-emerald-700 dark:text-emerald-400' : 'text-red-700 dark:text-red-400' }}">
                                    {{ $staff->is_active ? __('Active') : __('Inactive') }}
                                </span>
                            </td>
                            <td class="px-4 py-3 text-right">
                                <a class="font-semibold underline underline-offset-4" href="{{ route('identity.staff.show', $staff) }}">
                                    {{ __('Manage') }}
                                </a>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td class="px-4 py-8 text-center text-zinc-500" colspan="@can('identity.roles.view') 5 @else 4 @endcan">
                                {{ __('No staff accounts have been added yet.') }}
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        {{ $staffMembers->links() }}
    </div>
</x-layouts::app>
