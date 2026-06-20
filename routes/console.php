<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

// Schedule: Update overdue loans daily at midnight
Schedule::command('loans:update-overdue')
    ->daily()
    ->at('00:00')
    ->timezone('Africa/Kampala');

// Schedule: Send SMS repayment reminders every hour (command self-limits to peak hours)
Schedule::command('loans:send-reminders')
    ->hourly()
    ->timezone('Africa/Kampala');

// Schedule: Auto-approve and disburse pending loans older than 1 minute
Schedule::command('loans:auto-process')
    ->everyMinute()
    ->timezone('Africa/Kampala')
    ->withoutOverlapping();

// Schedule: Auto-pay fuel stations 1 minute after fuel is confirmed
Schedule::command('stations:auto-pay')
    ->everyMinute()
    ->timezone('Africa/Kampala')
    ->withoutOverlapping();
