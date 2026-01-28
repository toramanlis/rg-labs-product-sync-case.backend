<?php

namespace App\Events;

use App\Enums\JobStatus;
use App\Services\Sync\SyncContext;
use Illuminate\Support\Carbon;

class SyncCompleted extends GenericSyncEvent
{
    public const JOB_STATUS = JobStatus::Completed;

    protected ?Carbon $completedAt;

    /**
     * @param array<string> $externalIds External IDs of products that were synced
     */
    public function __construct(
        SyncContext $context,
        array $externalIds = [],
        ?array $metadata = null,
    ) {
        parent::__construct($context, $externalIds, $metadata);

        $this->completedAt = Carbon::now();
    }

    public function getCompletedAt(): ?Carbon
    {
        return $this->completedAt;
    }
}
