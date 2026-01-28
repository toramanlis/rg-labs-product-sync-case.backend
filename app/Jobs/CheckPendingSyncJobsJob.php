<?php

namespace App\Jobs;

use App\Enums\AlertType;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Redis;

class CheckPendingSyncJobsJob implements ShouldQueue
{
    use Queueable;

    public function handle(): void
    {
        $threshold = (int) Config::get('providers.sync.alert_pending_jobs_threshold', 10);

        if ($threshold < 1) {
            return;
        }

        $syncJobClasses = [
            SyncProductsJob::class,
            SyncAllProvidersJob::class,
            SyncSingleProductJob::class,
        ];

        $queueName = config('queue.connections.redis.queue', 'default');
        $redisKey = config('queue.connections.redis.prefix', '') . 'queues:' . $queueName;

        $pendingSyncJobsCount = 0;

        if (Redis::exists($redisKey)) {
            $jobs = Redis::lrange($redisKey, 0, -1);

            foreach ($jobs as $jobPayload) {
                $decoded = json_decode($jobPayload, true);

                if (isset($decoded['displayName'])) {
                    foreach ($syncJobClasses as $jobClass) {
                        if (str_contains($decoded['displayName'], $jobClass)) {
                            $pendingSyncJobsCount++;
                            break;
                        }
                    }
                }
            }
        }

        if ($pendingSyncJobsCount <= $threshold) {
            return;
        }

        Log::channel('alert_log')->alert('Pending sync jobs count exceeded threshold', [
            'alert_type' => AlertType::ExcessivePendingJobs->value,
            'pending_jobs_count' => $pendingSyncJobsCount,
            'threshold' => $threshold,
        ]);
    }
}
