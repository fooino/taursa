<?php

use Illuminate\Support\Facades\Schedule;

Schedule::command('news:sync')->everyThirtyMinutes()->withoutOverlapping();
Schedule::command('accounts:refresh-prop-drawdowns')->everyMinute()->withoutOverlapping();
Schedule::command('accounts:recalculate-balance')->everyFiveMinutes()->withoutOverlapping();

Schedule::command('horizon:snapshot')->everyFiveMinutes();

Schedule::command('activitylog:clean --days=30')->hourly()->withoutOverlapping();
Schedule::command('telescope:prune --hours=72')->hourly()->withoutOverlapping();
