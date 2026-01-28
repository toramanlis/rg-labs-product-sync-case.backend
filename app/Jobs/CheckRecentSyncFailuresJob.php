<?php

namespace App\Jobs;

use App\Enums\AlertType;
use App\Enums\JobStatus;
use App\Models\Provider;
use App\Repositories\SyncLogRepository;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\Log;

class CheckRecentSyncFailuresJob implements ShouldQueue
{
    use Queueable;

    public function handle(SyncLogRepository $syncLogRepository): void
    {
        Provider::query()
            ->where('is_active', true)
            ->get()
            ->each(fn (Provider $provider) => $this->checkProvider($syncLogRepository, $provider));
    }

    protected function checkProvider(SyncLogRepository $syncLogRepository, Provider $provider): void
    {
        $threshold = $this->getProviderFailureThreshold($provider);

        if ($threshold < 1) {
            return;
        }

        $paginator = $syncLogRepository->getHistory(
            $threshold,
            $provider->getKey(),
            null,
            null,
            'started_at',
            'desc',
        );

        $items = $paginator->items();

        if (count($items) < $threshold) {
            return;
        }

        $allFailed = collect($items)->every(function ($syncLog): bool {
            $status = $syncLog->job_status;

            if ($status instanceof JobStatus) {
                return $status === JobStatus::Failed;
            }

            return (int) $status === JobStatus::Failed->value;
        });

        if (! $allFailed) {
            return;
        }

        Log::channel('alert_log')->alert('Consecutive sync failures detected', [
            'alert_type' => AlertType::ConsecutiveFailures->value,
            'provider_id' => $provider->getKey(),
            'provider_name' => $provider->name,
            'threshold' => $threshold,
            'sync_keys' => collect($items)->pluck('sync_key')->values()->all(),
            'started_at' => collect($items)->pluck('started_at')->values()->all(),
        ]);
    }

    protected function getProviderFailureThreshold(Provider $provider): int
    {
        $providerConfig = $provider->config ?? [];

        $threshold = $providerConfig['sync']['alert_failure_threshold']
            ?? $providerConfig['alert_failure_threshold']
            ?? Config::get('providers.sync.alert_failure_threshold', 3);

        return (int) $threshold;
    }
}

