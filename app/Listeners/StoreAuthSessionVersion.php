<?php

namespace App\Listeners;

use App\Models\User;
use App\Services\Identity\AuditLogger;
use Illuminate\Auth\Events\Login;

class StoreAuthSessionVersion
{
    public function __construct(private readonly AuditLogger $auditLogger) {}

    public function handle(Login $event): void
    {
        if (
            $event->guard !== 'web'
            || ! $event->user instanceof User
            || ! request()->hasSession()
        ) {
            return;
        }

        request()->session()->put('auth.session_version', $event->user->session_version);

        $this->auditLogger->record(
            $event->user,
            'identity.auth.login_succeeded',
            $event->user,
            null,
            null,
            'Successful web authentication.',
        );
    }
}
