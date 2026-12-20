<?php

namespace App\Listeners;

use Illuminate\Auth\Events\Logout;

final readonly class LogLogoutListener
{
    public function handle(Logout $event): void
    {
        if ($event->user === null) {
            return;
        }

        activity(logName: 'auth')
            ->causedBy($event->user)
            ->performedOn($event->user)
            ->event(event: 'logout')
            ->withProperties(properties: [
                'guard' => $event->guard,
                'ip'    => request()->ip(),
            ])
            ->log(description: 'Logged out');
    }
}
