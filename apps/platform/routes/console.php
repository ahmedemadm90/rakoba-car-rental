<?php

declare(strict_types=1);

use Illuminate\Support\Facades\Schedule;

Schedule::command('reservations:expire-holds')
    ->everyMinute()
    ->withoutOverlapping(10)
    ->onOneServer()
    ->runInBackground();

Schedule::command('maintenance:generate-reminders')
    ->dailyAt('08:00')
    ->withoutOverlapping(30)
    ->onOneServer()
    ->runInBackground();
