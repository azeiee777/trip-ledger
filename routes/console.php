<?php

use Illuminate\Support\Facades\Schedule;

// Runs when the server's cron calls `php artisan schedule:run` every minute.
// deploy/post-deploy.sh sets that up where the host allows it.
Schedule::command('ledger:backup')->dailyAt('02:30')->timezone(config('ledger.timezone'))->withoutOverlapping();
