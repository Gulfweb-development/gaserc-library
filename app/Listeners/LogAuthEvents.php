<?php

namespace App\Listeners;

use Illuminate\Auth\Events\Failed;
use Illuminate\Auth\Events\Lockout;
use Illuminate\Auth\Events\Logout;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

/**
 * Discovered automatically by Laravel from the handle* type hints. Logins are logged by filament-logger.
 */
class LogAuthEvents
{
    public function handleFailed(Failed $event): void
    {
        $this->log('Login Failed', $event->user, $event->credentials['email'] ?? null);
    }

    public function handleLockout(Lockout $event): void
    {
        $this->log('Login Locked', null, $event->request->input('email'));
    }

    public function handleLogout(Logout $event): void
    {
        $this->log('Logout', $event->user);
    }

    private function log(string $event, mixed $user, mixed $email = null): void
    {
        $activity = activity()
            ->useLog('Access')
            ->event($event)
            ->withProperties(array_filter([
                'ip' => request()->ip(),
                'user_agent' => Str::limit((string) request()->userAgent(), 255, ''),
                'email' => is_string($email) ? Str::limit($email, 255, '') : null,
            ]));

        if ($user instanceof Model) {
            $activity->performedOn($user);
        }

        $activity->log($event);
    }
}
