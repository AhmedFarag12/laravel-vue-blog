<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

// Gradually cool down trending scores every 30 minutes so the homepage
// "Trending" rail reflects what is hot right now, not all-time totals.
Schedule::command('trending:decay')->everyThirtyMinutes();
