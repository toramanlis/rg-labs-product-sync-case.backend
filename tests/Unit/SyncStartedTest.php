<?php

namespace Tests\Unit;

use App\Enums\JobType;
use App\Models\Provider;
use App\Services\Sync\SyncContext;
use Tests\TestCase;

class SyncStartedTest extends TestCase
{
    public function test_it_creates_with_started_at_timestamp(): void
    {
        $provider = new Provider();
        $provider->type = 'dummyjson';
        $context = new SyncContext($provider, JobType::Bulk);

        $event = new \App\Events\SyncStarted($context, ['1', '2']);

        $this->assertNotNull($event->getStartedAt());
        $this->assertNull($event->getCompletedAt());
    }

    public function test_it_accepts_external_ids(): void
    {
        $provider = new Provider();
        $provider->type = 'dummyjson';
        $context = new SyncContext($provider, JobType::Bulk);

        $event = new \App\Events\SyncStarted($context, ['1', '2', '3']);

        $this->assertSame(['1', '2', '3'], $event->externalIds);
    }

    public function test_it_accepts_metadata(): void
    {
        $provider = new Provider();
        $provider->type = 'dummyjson';
        $context = new SyncContext($provider, JobType::Bulk);

        $metadata = ['source' => 'manual', 'user_id' => 123];
        $event = new \App\Events\SyncStarted($context, [], $metadata);

        $this->assertSame($metadata, $event->metadata);
    }
}
