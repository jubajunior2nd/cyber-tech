<?php

namespace App\Listeners;

use Illuminate\Auth\Events\Failed;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;

class LogFailedAuthentication
{
    public function handle(Failed $event): void
    {
        $identifier = Str::lower((string) ($event->credentials['email'] ?? ''));

        Log::notice('Authentication failed.', [
            'event' => 'identity.auth.login_failed',
            'identifier_hash' => hash_hmac('sha256', $identifier, (string) config('app.key')),
        ]);
    }
}
