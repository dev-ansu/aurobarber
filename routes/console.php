<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

Schedule::command('system:backup')
    ->twiceDaily(12, 23)
    ->withoutOverlapping();

Schedule::command('aurobarber:backup')
    ->dailyAt('03:00')
    ->withoutOverlapping();

Schedule::command('aurobarber:cleanup-restore-tests')
    ->dailyAt('04:00')
    ->withoutOverlapping();

Schedule::command('aurobarber:send-appointment-reminders')
    ->everyTenMinutes()
    ->withoutOverlapping();

Schedule::command('aurobarber:send-daily-finance-alerts')
    ->dailyAt('08:00')
    ->withoutOverlapping();

Schedule::command('aurobarber:send-birthday-messages')
    ->dailyAt('09:00')
    ->withoutOverlapping();

Schedule::command('aurobarber:send-daily-owner-summary')
    ->dailyAt('21:00')
    ->withoutOverlapping();

Schedule::command('aurobarber:check-whatsapp-health')
    ->everyThirtyMinutes()
    ->withoutOverlapping();

if ((bool) config('demo.enabled', true)) {
    Schedule::command('aurobarber:seed-demo-barbershop --reset')
        ->everyThreeHours()
        ->withoutOverlapping();
}
