<?php

namespace App\Jobs;

use App\Enums\AlertType;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class CheckFailedJobsCountJob implements ShouldQueue
{
    use Queueable;

    public function handle(): void
    {
        $threshold = (int) Config::get('providers.sync.alert_failed_jobs_threshold', 10);

        if ($threshold < 1) {
            return;
        }

        $failedJobsCount = DB::table('failed_jobs')->count();

        if ($failedJobsCount <= $threshold) {
            return;
        }

        Log::channel('alert_log')->alert('Failed jobs count exceeded threshold', [
            'alert_type' => AlertType::ExcessiveFailedJobs->value,
            'failed_jobs_count' => $failedJobsCount,
            'threshold' => $threshold,
        ]);
    }
}
