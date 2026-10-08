<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

Schedule::command('tasks:send-daily')
    ->dailyAt('08:00')
    ->withoutOverlapping();

// No hay un worker de colas corriendo de forma permanente en este hosting, asi que
// procesamos los mailings/emails masivos pendientes en cada tick del cron (cada minuto).
Schedule::command('queue:work --queue=default --stop-when-empty --max-time=50 --tries=1')
    ->everyMinute()
    ->withoutOverlapping();
