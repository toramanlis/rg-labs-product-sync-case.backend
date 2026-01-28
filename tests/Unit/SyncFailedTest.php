<?php

namespace Tests\Unit;

use App\Enums\JobType;
use App\Models\Provider;
use App\Services\Sync\SyncContext;
use RuntimeException;
use Tests\TestCase;

class SyncFailedTest extends TestCase
{
    public function test_it_creates_with_exception_and_completed_at(): void
    {
        $provider = new Provider();
        $provider->type = 'dummyjson';
        $context = new SyncContext($provider, JobType::Bulk);
        $exception = new RuntimeException('Test error');

        $event = new \App\Events\SyncFailed($context, $exception, ['1', '2']);

        $this->assertSame($exception, $event->getException());
        $this->assertNotNull($event->getCompletedAt());
        $this->assertNull($event->getStartedAt());
    }

    public function test_it_accepts_null_exception(): void
    {
        $provider = new Provider();
        $provider->type = 'dummyjson';
        $context = new SyncContext($provider, JobType::Bulk);

        $event = new \App\Events\SyncFailed($context, null, []);

        $this->assertNull($event->getException());
    }

    public function test_it_accepts_external_ids(): void
    {
        $provider = new Provider();
        $provider->type = 'dummyjson';
        $context = new SyncContext($provider, JobType::Bulk);
        $exception = new RuntimeException('Test error');

        $event = new \App\Events\SyncFailed($context, $exception, ['1', '2', '3']);

        $this->assertSame(['1', '2', '3'], $event->externalIds);
    }

    public function test_it_accepts_metadata(): void
    {
        $provider = new Provider();
        $provider->type = 'dummyjson';
        $context = new SyncContext($provider, JobType::Bulk);
        $exception = new RuntimeException('Test error');

        $metadata = ['error_code' => 'NETWORK_ERROR', 'retry_count' => 3];
        $event = new \App\Events\SyncFailed($context, $exception, [], $metadata);

        $this->assertSame($metadata, $event->metadata);
    }
}
