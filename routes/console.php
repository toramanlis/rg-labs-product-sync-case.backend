<?php

use App\Jobs\CheckFailedJobsCountJob;
use App\Jobs\CheckPendingSyncJobsJob;
use App\Jobs\CheckRecentSyncFailuresJob;
use App\Jobs\SyncAllProvidersJob;
use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

$masterPeriodMinutes = Config::get('providers.sync.master_job_period_minutes', 5);
Schedule::job(SyncAllProvidersJob::class)
    ->cron("*/{$masterPeriodMinutes} * * * *");

Schedule::job(CheckRecentSyncFailuresJob::class)->everyMinute();
Schedule::job(CheckFailedJobsCountJob::class)->everyMinute();
Schedule::job(CheckPendingSyncJobsJob::class)->everyMinute();
