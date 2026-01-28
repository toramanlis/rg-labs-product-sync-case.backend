<?php

namespace Tests\Unit;

use App\Enums\JobType;
use App\Models\Provider;
use App\Services\Sync\SyncContext;
use Tests\TestCase;

class SyncCompletedTest extends TestCase
{
    public function test_it_creates_with_completed_at_timestamp(): void
    {
        $provider = new Provider();
        $provider->type = 'dummyjson';
        $context = new SyncContext($provider, JobType::Bulk);

        $event = new \App\Events\SyncCompleted($context, ['1', '2']);

        $this->assertNotNull($event->getCompletedAt());
        $this->assertNull($event->getStartedAt());
    }

    public function test_it_accepts_external_ids(): void
    {
        $provider = new Provider();
        $provider->type = 'dummyjson';
        $context = new SyncContext($provider, JobType::Bulk);

        $event = new \App\Events\SyncCompleted($context, ['1', '2', '3']);

        $this->assertSame(['1', '2', '3'], $event->externalIds);
    }

    public function test_it_accepts_metadata(): void
    {
        $provider = new Provider();
        $provider->type = 'dummyjson';
        $context = new SyncContext($provider, JobType::Bulk);

        $metadata = ['duration' => 5.2, 'products_synced' => 10];
        $event = new \App\Events\SyncCompleted($context, [], $metadata);

        $this->assertSame($metadata, $event->metadata);
    }
}
