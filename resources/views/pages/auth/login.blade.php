<x-layouts::auth :title="__('Log in')">
    <div class="auth-form flex flex-col gap-5">
        <x-auth-header :title="__('Log in to your account')" :description="__('Enter your email and password below to log in')" />

        <!-- Session Status -->
        <x-auth-session-status class="text-center" :status="session('status')" />

        <x-passkey-verify />

        <form method="POST" action="{{ route('login.store') }}" class="auth-form-fields flex flex-col gap-5">
            @csrf

            <!-- Email Address -->
            <flux:input
                name="email"
                :label="__('Email address')"
                :value="old('email')"
                type="email"
                required
                autofocus
                autocomplete="email"
                placeholder="email@example.com"
            />

            <!-- Password -->
            <flux:input
                name="password"
                :label="__('Password')"
                type="password"
                required
                autocomplete="current-password"
                :placeholder="__('Password')"
                viewable
            />

            <!-- Remember Me -->
            <label class="auth-remember-row flex cursor-pointer items-center gap-3 rounded-lg border border-zinc-200 bg-stone-50/70 px-3 py-3 transition duration-200 hover:border-emerald-300 hover:bg-emerald-50/50">
                <flux:checkbox name="remember" :checked="old('remember')" />
                <span class="text-sm font-bold text-zinc-700">{{ __('Remember me') }}</span>
            </label>

            <div class="flex items-center justify-end">
                <flux:button variant="primary" type="submit" class="auth-submit w-full" data-test="login-button">
                    {{ __('Log in') }}
                </flux:button>
            </div>

            @if (Route::has('password.request'))
                <div class="text-center">
                    <flux:link class="text-sm" :href="route('password.request')" wire:navigate>
                        {{ __('Forgot your password?') }}
                    </flux:link>
                </div>
            @endif
        </form>

        @if (Route::has('register'))
            <div class="auth-alt-link space-x-1 text-sm text-center rtl:space-x-reverse text-zinc-600 dark:text-zinc-400">
                <span>{{ __('Don\'t have an account?') }}</span>
                <flux:link :href="route('register')" wire:navigate>{{ __('Sign up') }}</flux:link>
            </div>
        @else
            <p class="text-sm text-center text-zinc-600 dark:text-zinc-400">
                {{ __('Account registration is currently unavailable.') }}
            </p>
        @endif
    </div>
</x-layouts::auth>
