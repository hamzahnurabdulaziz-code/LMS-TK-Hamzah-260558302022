<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

// Jadwal otomasi pencadangan harian & pembersihan token kedaluwarsa di produksi
Schedule::command('app:backup-db')
    ->dailyAt('02:00')
    ->timezone(config('app.timezone', 'Asia/Jakarta'))
    ->withoutOverlapping();

Schedule::command('auth:clear-resets')
    ->dailyAt('03:00')
    ->timezone(config('app.timezone', 'Asia/Jakarta'));
