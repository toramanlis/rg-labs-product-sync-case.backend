<?php

namespace App\Jobs;

use App\Services\Sync\SyncContext;
use Illuminate\Queue\Middleware\WithoutOverlapping;
use Illuminate\Support\Facades\Config;

trait HasSyncJobMiddleware
{
    public readonly SyncContext $context;

    /**
     * Get the middleware the job should pass through.
     *
     * @return array<int, object>
     */
    public function middleware(): array
    {
        $keyPrefix = Config::get('providers.sync.job_overlap_key_prefix');
        $jobOverlapTtl = Config::get('providers.sync.job_overlap_ttl');
        $jobOverlapDontRelease = Config::get('providers.sync.job_overlap_dont_release');

        $providerId = $this->getProviderId();

        $dontOverlap = new WithoutOverlapping("{$keyPrefix}:{$providerId}");
        $dontOverlap->expireAfter($jobOverlapTtl);
        if ($jobOverlapDontRelease) {
            $dontOverlap->dontRelease();
        }

        return [$dontOverlap];
    }

    /**
     * Get the provider ID for the middleware key.
     */
    protected function getProviderId(): int
    {
        return $this->context->getProvider()->getKey();
    }
}
