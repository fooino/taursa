<?php

namespace App\Listeners;

use Illuminate\Auth\Events\Login;

final readonly class LogLoginListener
{
    public function handle(Login $event): void
    {
        activity(logName: 'auth')
            ->causedBy($event->user)
            ->performedOn($event->user)
            ->event(event: 'login')
            ->withProperties(properties: [
                'guard' => $event->guard,
                'ip'    => request()->ip(),
            ])
            ->log(description: 'Logged in');
    }
}
