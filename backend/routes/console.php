<?php

use App\Jobs\ExpireBookingHoldsJob;
use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

Schedule::job(new ExpireBookingHoldsJob)->everyMinute()->withoutOverlapping();
Schedule::command('deposits:process-due-transfers')->everyFifteenMinutes()->withoutOverlapping();
Schedule::command('stripe:prune-webhook-payloads')->daily()->withoutOverlapping();
