<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

Schedule::command('meta:generate-leads')
    ->dailyAt('00:00')
    ->timezone('Asia/Jakarta')
    ->withoutOverlapping();

Schedule::command('editor:laporan-minggu')
    ->sundays()
    ->at('06:00')
    ->timezone('Asia/Jakarta')
    ->withoutOverlapping();
