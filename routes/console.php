<?php

use Illuminate\Support\Facades\Schedule;

Schedule::command('cve:telegram-report')
    ->dailyAt('21:00')
    ->timezone('Europe/Lisbon')
    ->withoutOverlapping();

Schedule::command('cve:sync')
    ->hourly()
    ->timezone('Europe/Lisbon')
    ->withoutOverlapping(55);

Schedule::command('cve:backfill-queue')
    ->everyTenMinutes()
    ->timezone('Europe/Lisbon')
    ->withoutOverlapping(20);
