<x-layouts::app :title="$type === 'staff' ? __('Add staff') : __('Add customer')">
    <div class="mx-auto flex w-full max-w-4xl flex-col gap-6 p-6">
        <div>
            <a class="text-sm font-medium underline underline-offset-4" href="{{ route('identity.users.index') }}" wire:navigate>
                {{ __('Back to core users') }}
            </a>
            <flux:heading size="xl" class="mt-3">{{ $type === 'staff' ? __('Add staff account') : __('Add customer account') }}</flux:heading>
            <flux:text>{{ __('A password setup link will be sent to the supplied email address. Account creation requires a non-logging mail transport.') }}</flux:text>
        </div>

        <div class="flex flex-wrap gap-3">
            @can('identity.customers.create')
                <flux:button :href="route('identity.users.create', ['type' => 'customer'])" :variant="$type === 'customer' ? 'primary' : 'filled'" wire:navigate>
                    {{ __('Customer') }}
                </flux:button>
            @endcan
            @can('identity.staff.create')
                @can('identity.roles.assign')
                    <flux:button :href="route('identity.users.create', ['type' => 'staff'])" :variant="$type === 'staff' ? 'primary' : 'filled'" wire:navigate>
                        {{ __('Staff') }}
                    </flux:button>
                @endcan
            @endcan
        </div>

        <form method="POST" action="{{ route('identity.users.store') }}" class="flex flex-col gap-5 rounded-xl border border-zinc-200 p-5 dark:border-zinc-700">
            @csrf
            <input type="hidden" name="type" value="{{ $type }}">
            @php($selectedRoles = is_array(old('roles')) ? old('roles') : [])
            <flux:input name="name" :label="__('Full name')" value="{{ old('name') }}" required maxlength="255" />
            @error('name')
                <flux:text variant="danger">{{ $message }}</flux:text>
            @enderror
            <flux:input name="email" type="email" :label="__('Email')" value="{{ old('email') }}" required maxlength="255" />
            @error('email')
                <flux:text variant="danger">{{ $message }}</flux:text>
            @enderror
            <flux:input name="phone" type="tel" :label="__('Mobile number')" value="{{ old('phone') }}" required maxlength="11" minlength="11" pattern="01[0-9]{9}" placeholder="01XXXXXXXXX" />
            @error('phone')
                <flux:text variant="danger">{{ $message }}</flux:text>
            @enderror

            @if ($type === 'staff')
                <flux:input name="job_title" :label="__('Job title')" value="{{ old('job_title') }}" required maxlength="255" />
                @error('job_title')
                    <flux:text variant="danger">{{ $message }}</flux:text>
                @enderror

                <fieldset class="flex flex-col gap-3">
                    <legend class="text-sm font-medium">{{ __('Assign roles') }}</legend>
                    @forelse ($assignableRoles as $role)
                        <label class="flex items-center gap-2 text-sm">
                            <input
                                type="checkbox"
                                name="roles[]"
                                value="{{ $role->name }}"
                                @checked(in_array($role->name, $selectedRoles, true))
                                class="rounded border-zinc-300"
                            >
                            {{ str($role->name)->replace('-', ' ')->title() }}
                        </label>
                    @empty
                        <flux:text variant="danger">{{ __('You have no roles that you are allowed to assign.') }}</flux:text>
                    @endforelse
                </fieldset>
                @error('roles')
                    <flux:text variant="danger">{{ $message }}</flux:text>
                @enderror
                @error('roles.*')
                    <flux:text variant="danger">{{ $message }}</flux:text>
                @enderror
            @endif

            <flux:textarea name="reason" :label="__('Reason for account creation')" required maxlength="1000">{{ old('reason') }}</flux:textarea>
            @error('reason')
                <flux:text variant="danger">{{ $message }}</flux:text>
            @enderror
            @error('type')
                <flux:text variant="danger">{{ $message }}</flux:text>
            @enderror
            <div>
                <flux:button type="submit" variant="primary">
                    {{ $type === 'staff' ? __('Create staff account') : __('Create customer account') }}
                </flux:button>
            </div>
        </form>
    </div>
</x-layouts::app>
