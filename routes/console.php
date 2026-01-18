<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

// Schedule news curation
Schedule::command('news:curate --analyze')
    ->daily()
    ->at(config('news-curator.schedule.time', '06:00'))
    ->withoutOverlapping()
    ->onSuccess(function () {
        Log::info('News curation completed successfully');
    })
    ->onFailure(function () {
        Log::error('News curation failed');
    });
