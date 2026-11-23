<?php

use Illuminate\Support\Facades\Schedule;

Schedule::command('afripay:update-rates')->everyMinute()->withoutOverlapping();
Schedule::command('afripay:reconcile')->everyFifteenMinutes()->withoutOverlapping();
Schedule::command('afripay:send-reminders')->dailyAt('09:00');
Schedule::command('afripay:generate-reports')->dailyAt('23:55');
