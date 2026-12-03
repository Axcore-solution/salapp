<?php

use Illuminate\Support\Facades\Schedule;

Schedule::command('salapp:send-reminders')->everyThirtyMinutes()->withoutOverlapping();
Schedule::command('salapp:expire-holds')->everyMinute()->withoutOverlapping();
