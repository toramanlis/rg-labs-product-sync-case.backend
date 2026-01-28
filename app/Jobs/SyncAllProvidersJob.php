<?php

namespace App\Jobs;

use App\Models\Provider;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Facades\Config;

class SyncAllProvidersJob implements ShouldQueue
{
    use Queueable;

    /**
     * The number of times the job may be attempted.
     */
    public function tries(): int
    {
        return Config::get('providers.sync.job_max_attempts', 3);
    }

    /**
     * Execute the job.
     */
    public function handle(): void
    {
        $activeProviders = Provider::query()
            ->where('is_active', true)
            ->get();

        if ($activeProviders->isEmpty()) {
            return;
        }

        $masterPeriodMinutes = Config::get('providers.sync.master_job_period_minutes', 5);
        $masterPeriodSeconds = $masterPeriodMinutes * 60;
        $providerCount = $activeProviders->count();
        $delayBetweenJobs = $masterPeriodSeconds / $providerCount;

        foreach ($activeProviders as $index => $provider) {
            $delay = (int) ($index * $delayBetweenJobs);

            SyncProductsJob::dispatch($provider->getKey())
                ->delay($delay);
        }
    }
}
