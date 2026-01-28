<?php

namespace Tests\Unit;

use App\Enums\JobStatus;
use App\Enums\JobType;
use App\Models\Provider;
use App\Services\Sync\SyncContext;
use Tests\TestCase;

class GenericSyncEventTest extends TestCase
{
    public function test_it_stores_context_and_external_ids(): void
    {
        $provider = new Provider();
        $provider->type = 'dummyjson';
        $context = new SyncContext($provider, JobType::Bulk);

        $event = new \App\Events\SyncStarted($context, ['1', '2'], ['key' => 'value']);

        $this->assertSame($context, $event->context);
        $this->assertSame(['1', '2'], $event->externalIds);
        $this->assertSame(['key' => 'value'], $event->metadata);
    }

    public function test_it_provides_accessor_methods(): void
    {
        $provider = new Provider();
        $provider->type = 'dummyjson';
        $context = new SyncContext($provider, JobType::Bulk);

        $event = new \App\Events\SyncStarted($context, ['1', '2']);

        $this->assertSame($provider, $event->getProvider());
        $this->assertSame($context->getSyncKey(), $event->getSyncKey());
        $this->assertSame(JobType::Bulk, $event->getJobType());
        $this->assertSame(['1', '2'], $event->getExternalIds());
    }

    public function test_it_returns_job_status_from_constant(): void
    {
        $provider = new Provider();
        $provider->type = 'dummyjson';
        $context = new SyncContext($provider, JobType::Bulk);

        $startedEvent = new \App\Events\SyncStarted($context);
        $this->assertSame(JobStatus::Running, $startedEvent->getJobStatus());

        $completedEvent = new \App\Events\SyncCompleted($context);
        $this->assertSame(JobStatus::Completed, $completedEvent->getJobStatus());

        $failedEvent = new \App\Events\SyncFailed($context, null);
        $this->assertSame(JobStatus::Failed, $failedEvent->getJobStatus());
    }

    public function test_it_returns_null_for_started_at_and_completed_at_on_base_event(): void
    {
        $provider = new Provider();
        $provider->type = 'dummyjson';
        $context = new SyncContext($provider, JobType::Bulk);

        $event = new \App\Events\GenericSyncEvent($context, []);

        $this->assertNull($event->getStartedAt());
        $this->assertNull($event->getCompletedAt());
    }

    public function test_get_job_status_value_returns_constant_value(): void
    {
        $this->assertSame(JobStatus::Running, \App\Events\SyncStarted::getJobStatusValue());
        $this->assertSame(JobStatus::Completed, \App\Events\SyncCompleted::getJobStatusValue());
        $this->assertSame(JobStatus::Failed, \App\Events\SyncFailed::getJobStatusValue());
    }
}
