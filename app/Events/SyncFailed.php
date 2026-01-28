<?php

namespace App\Events;

use App\Enums\JobStatus;
use App\Events\Interfaces\HasException as IHasException;
use App\Events\Traits\HasException;
use App\Services\Sync\SyncContext;
use Illuminate\Support\Carbon;
use Throwable;

class SyncFailed extends GenericSyncEvent implements IHasException
{
    use HasException;

    public const JOB_STATUS = JobStatus::Failed;

    protected ?Carbon $completedAt;

    /**
     * @param array<string> $externalIds External IDs of products that were being synced (may be empty if failure occurred before fetching)
     */
    public function __construct(
        SyncContext $context,
        protected ?Throwable $exception,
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
