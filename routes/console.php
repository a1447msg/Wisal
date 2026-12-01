<?php

use App\Models\SystemHeartbeat;
use Illuminate\Support\Facades\Schedule;

/*
| Shared hosting: one cron entry runs the scheduler every minute:
|   * * * * * php /path/to/app/artisan schedule:run >> /dev/null 2>&1
| The queue is processed by the scheduler (no permanent worker needed).
| On a VPS, prefer a supervised `php artisan queue:work` and remove the queue line below.
*/

Schedule::call(fn () => SystemHeartbeat::beat('scheduler'))->everyMinute()->name('heartbeat');

if (config('wisal.scheduler_runs_queue', true)) {
    Schedule::command('queue:work --stop-when-empty --max-time=50 --tries=3')
        ->everyMinute()->withoutOverlapping(5)
        ->after(fn () => SystemHeartbeat::beat('queue'));
}

Schedule::command('wisal:backup')->dailyAt('02:30')->timezone(config('wisal.display_timezone'))->withoutOverlapping(120);
Schedule::command('queue:prune-failed --hours=720')->weekly();
Schedule::command('auth:clear-resets')->everyFifteenMinutes();
