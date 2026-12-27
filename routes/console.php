<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

Schedule::command('app:backup')
    ->dailyAt('02:00')
    ->timezone(config('backup.timezone', 'Asia/Jakarta'))
    ->withoutOverlapping();

Schedule::command('orders:prune-design-files --days=30')
    ->weeklyOn(0, '03:00')
    ->timezone(config('backup.timezone', 'Asia/Jakarta'))
    ->withoutOverlapping();
