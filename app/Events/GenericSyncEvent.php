<?php

namespace App\Events;

use App\Enums\JobStatus;
use App\Models\Provider;
use App\Services\Sync\SyncContext;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Carbon;

class GenericSyncEvent
{
    use Dispatchable;
    use SerializesModels;
    protected JobStatus $jobStatus;

    public const JOB_STATUS = JobStatus::Running;

    /**
     * Get the job status value from the constant.
     */
    public static function getJobStatusValue(): JobStatus
    {
        return static::JOB_STATUS;
    }

    /**
     * @param array<string> $externalIds External IDs of products involved in this sync event
     * @param array<string, mixed>|null $metadata Optional metadata for the log entry
     */
    public function __construct(
        public readonly SyncContext $context,
        public readonly array $externalIds = [],
        public readonly ?array $metadata = null,
    ) {
        $this->jobStatus = static::getJobStatusValue();
    }

    public function getProvider(): Provider
    {
        return $this->context->getProvider();
    }

    public function getSyncKey(): string
    {
        return $this->context->getSyncKey();
    }

    public function getJobType(): \App\Enums\JobType
    {
        return $this->context->getJobType();
    }

    public function getJobStatus(): JobStatus
    {
        return $this->jobStatus;
    }

    public function getStartedAt(): ?Carbon
    {
        return null;
    }

    public function getCompletedAt(): ?Carbon
    {
        return null;
    }

    public function getExternalIds(): array
    {
        return $this->externalIds;
    }
}
