<?php

namespace App\Events;

use App\Enums\JobStatus;
use App\Services\Sync\SyncContext;
use Illuminate\Support\Carbon;

class SyncStarted extends GenericSyncEvent
{
    public const JOB_STATUS = JobStatus::Running;

    protected ?Carbon $startedAt;

    /**
     * @param array<string> $externalIds External IDs of products that will be synced
     */
    public function __construct(
        SyncContext $context,
        array $externalIds = [],
        ?array $metadata = null,
    ) {
        parent::__construct($context, $externalIds, $metadata);

        $this->startedAt = Carbon::now();
    }

    public function getStartedAt(): ?Carbon
    {
        return $this->startedAt;
    }
}
