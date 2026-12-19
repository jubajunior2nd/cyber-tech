<x-layouts::app :title="$staff->name">
    <div class="mx-auto flex w-full max-w-4xl flex-col gap-6 p-6">
        <div class="flex flex-wrap items-start justify-between gap-4">
            <div>
                <a class="text-sm font-medium underline underline-offset-4" href="{{ route('identity.staff.index') }}">
                    {{ __('Back to staff') }}
                </a>
                <flux:heading size="xl" class="mt-3">{{ $staff->name }}</flux:heading>
                <flux:text>{{ $staff->staffProfile->job_title ?? __('Staff account') }}</flux:text>
            </div>
            <x-status-badge :status="$staff->is_active ? 'active' : 'inactive'" />
        </div>

        @if (session('status'))
            <flux:callout variant="success">{{ session('status') }}</flux:callout>
        @endif

        <dl class="grid gap-4 rounded-xl border border-zinc-200 p-5 dark:border-zinc-700 sm:grid-cols-2">
            <div>
                <dt class="text-sm text-zinc-500">{{ __('Email') }}</dt>
                <dd class="mt-1 font-medium">{{ $staff->email }}</dd>
            </div>
            <div>
                <dt class="text-sm text-zinc-500">{{ __('Job title') }}</dt>
                <dd class="mt-1 font-medium">{{ $staff->staffProfile->job_title ?? __('—') }}</dd>
            </div>
            @can('identity.roles.view')
                <div class="sm:col-span-2">
                    <dt class="text-sm text-zinc-500">{{ __('Assigned roles') }}</dt>
                    <dd class="mt-1 font-medium">
                        {{ $staff->getRoleNames()->map(fn ($role) => str($role)->replace('-', ' ')->title())->join(', ') ?: __('No roles assigned') }}
                    </dd>
                </div>
            @endcan
        </dl>

        @if (auth()->id() !== $staff->id && ($staff->is_active ? auth()->user()->can('identity.staff.deactivate') : auth()->user()->can('identity.staff.activate')))
            <section class="rounded-xl border border-zinc-200 p-5 dark:border-zinc-700">
                <flux:heading>{{ __('Account access') }}</flux:heading>
                <flux:text class="mt-1">{{ __('Activation changes are audited and end existing sessions.') }}</flux:text>
                <form
                    method="POST"
                    action="{{ route('identity.staff.status.update', $staff) }}"
                    class="mt-4 flex flex-col gap-4"
                    data-confirm="{{ $staff->is_active ? __('Deactivate this staff account and end its sessions?') : __('Activate this staff account?') }}"
                >
                    @csrf
                    @method('PATCH')
                    <input type="hidden" name="is_active" value="{{ $staff->is_active ? '0' : '1' }}">
                    <flux:input name="reason" :label="__('Reason for this change')" required maxlength="1000" />
                    @error('reason')
                        <flux:text variant="danger">{{ $message }}</flux:text>
                    @enderror
                    <div>
                        <flux:button variant="{{ $staff->is_active ? 'danger' : 'primary' }}" type="submit">
                            {{ $staff->is_active ? __('Deactivate account') : __('Activate account') }}
                        </flux:button>
                    </div>
                </form>
            </section>
        @endif

        @can('identity.roles.assign')
            @can('identity.roles.view')
                @if (auth()->id() !== $staff->id)
                    <section class="rounded-xl border border-zinc-200 p-5 dark:border-zinc-700">
                        <flux:heading>{{ __('Role assignments') }}</flux:heading>
                        <flux:text class="mt-1">{{ __('You may grant only roles whose permissions you already hold. Every change requires a reason and is audited.') }}</flux:text>
                        <form
                            method="POST"
                            action="{{ route('identity.staff.roles.update', $staff) }}"
                            class="mt-4 flex flex-col gap-4"
                            data-confirm="{{ __('Save these role assignments? This access change is audited.') }}"
                        >
                            @csrf
                            @method('PUT')
                            <label for="staff-roles" class="text-sm font-medium">{{ __('Roles') }}</label>
                            <select
                                id="staff-roles"
                                name="roles[]"
                                multiple
                                size="{{ max(3, min(8, $assignableRoles->count())) }}"
                                class="rounded-lg border border-zinc-300 bg-white p-3 text-sm text-zinc-900 dark:border-zinc-700 dark:bg-zinc-900 dark:text-zinc-100"
                            >
                                @foreach ($assignableRoles as $role)
                                    <option value="{{ $role->name }}" @selected($staff->roles->contains('id', $role->id))>
                                        {{ str($role->name)->replace('-', ' ')->title() }}
                                    </option>
                                @endforeach
                            </select>
                            @error('roles')
                                <flux:text variant="danger">{{ $message }}</flux:text>
                            @enderror
                            @error('roles.*')
                                <flux:text variant="danger">{{ $message }}</flux:text>
                            @enderror
                            <flux:input name="reason" :label="__('Reason for this change')" required maxlength="1000" />
                            @error('reason')
                                <flux:text variant="danger">{{ $message }}</flux:text>
                            @enderror
                            <div>
                                <flux:button variant="primary" type="submit">{{ __('Save roles') }}</flux:button>
                            </div>
                        </form>
                    </section>
                @endif
            @endcan
        @endcan
    </div>
</x-layouts::app>
