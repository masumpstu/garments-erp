<?php

use Illuminate\Support\Facades\Schedule;

// One cPanel cron entry runs everything: * * * * * php artisan schedule:run
Schedule::call(fn () => cache()->forever('last_schedule_run', now()->toDateTimeString()))->everyMinute()->name('heartbeat');
Schedule::command('queue:work --stop-when-empty --tries=3 --max-time=55')->everyMinute()->withoutOverlapping(5);
Schedule::command('erp:backup')->dailyAt('02:00');
Schedule::command('erp:process-attendance --days=2')->hourly()->withoutOverlapping(30);
Schedule::command('erp:alerts')->dailyAt('08:00');
