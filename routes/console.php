<?php

use Illuminate\Support\Facades\Schedule;

Schedule::command('cve:telegram-report')
    ->hourly()
    ->timezone(config('app.timezone'))
    ->withoutOverlapping();

Schedule::command('cve:sync')
    ->hourly()
    ->timezone(config('app.timezone'))
    ->withoutOverlapping(55);

Schedule::command('cve:backfill-queue')
    ->everyTenMinutes()
    ->timezone(config('app.timezone'))
    ->withoutOverlapping(20);
