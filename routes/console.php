<?php

use Illuminate\Support\Facades\Schedule;

Schedule::command('salapp:send-reminders')->everyThirtyMinutes()->withoutOverlapping();
Schedule::command('salapp:expire-holds')->everyMinute()->withoutOverlapping();
Schedule::command('salapp:trial-reminders')->dailyAt('08:00')->withoutOverlapping();
