<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

use Illuminate\Support\Facades\Schedule;
Schedule::command('app:send-booking-reminders')->everyMinute();

// Auto-expire bookings every hour instead of during profile fetch
Schedule::call(function () {
    \App\Models\Booking::autoExpire();
})->hourly();
