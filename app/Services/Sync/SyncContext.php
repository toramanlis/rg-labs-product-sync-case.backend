<?php

namespace App\Services\Sync;

use App\Enums\JobType;
use App\Models\Provider;
use Illuminate\Support\Str;

class SyncContext
{
    private string $syncKey;

    public function __construct(
        private Provider $provider,
        private JobType $jobType = JobType::Bulk,
        ?string $syncKey = null,
    ) {
        $this->syncKey = $syncKey ?? Str::uuid()->toString();
    }

    public function getSyncKey(): string
    {
        return $this->syncKey;
    }

    public function getProvider(): Provider
    {
        return $this->provider;
    }

    public function getJobType(): JobType
    {
        return $this->jobType;
    }
}
