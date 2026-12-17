<?php

use Illuminate\Support\Facades\Route;

Route::middleware(['auth', 'account.active'])->group(function () {
    Route::livewire('settings/security', 'pages::settings.security')
        ->middleware([
            'password.confirm',
        ])
        ->name('security.edit');

    Route::middleware('staff.mfa')->group(function () {
        Route::redirect('settings', 'settings/profile');

        Route::livewire('settings/profile', 'pages::settings.profile')->name('profile.edit');
        Route::livewire('settings/appearance', 'pages::settings.appearance')->name('appearance.edit');
    });
});

Route::get('.well-known/passkey-endpoints', function () {
    return response()->json([
        'enroll' => route('security.edit'),
        'manage' => route('security.edit'),
    ]);
})->name('well-known.passkeys');
