<?php

namespace App\Listeners;

use Illuminate\Auth\Events\Failed;
use Illuminate\Auth\Events\Lockout;
use Illuminate\Auth\Events\Login;
use Illuminate\Auth\Events\Logout;
use Illuminate\Support\Facades\Log;

/**
 * Writes login activity to storage/logs/laravel.log (Member 5, pen test finding S-02).
 * Never logs passwords. Laravel registers the handle* methods automatically (event discovery).
 */
class LogAuthenticationEvents
{
    public function handleFailed(Failed $event): void
    {
        Log::warning('Failed login', [
            'email' => $event->credentials['email'] ?? null,
            'ip' => request()->ip(),
        ]);
    }

    public function handleLockout(Lockout $event): void
    {
        Log::warning('Login locked out after too many attempts', [
            'email' => $event->request->input('email'),
            'ip' => $event->request->ip(),
        ]);
    }

    public function handleLogin(Login $event): void
    {
        Log::info('User logged in', ['user_id' => $event->user->getAuthIdentifier(), 'ip' => request()->ip()]);
    }

    public function handleLogout(Logout $event): void
    {
        Log::info('User logged out', ['user_id' => $event->user?->getAuthIdentifier()]);
    }
}
