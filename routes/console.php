<?php

use App\Jobs\FetchArticlesJob;
use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

// Schedule article fetching every hour
Schedule::call(function () {
    FetchArticlesJob::dispatch();
})->hourly();
