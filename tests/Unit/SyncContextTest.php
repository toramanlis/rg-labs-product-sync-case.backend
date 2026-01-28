<?php

namespace Tests\Unit;

use App\Enums\JobType;
use App\Models\Provider;
use App\Services\Sync\SyncContext;
use Tests\TestCase;

class SyncContextTest extends TestCase
{
    public function test_it_creates_sync_context_with_provider(): void
    {
        $provider = new Provider();
        $provider->type = 'dummyjson';
        $provider->name = 'Test Provider';

        $context = new SyncContext($provider);

        $this->assertSame($provider, $context->getProvider());
        $this->assertSame(JobType::Bulk, $context->getJobType());
        $this->assertNotEmpty($context->getSyncKey());
        $this->assertIsString($context->getSyncKey());
    }

    public function test_it_creates_sync_context_with_custom_sync_key(): void
    {
        $provider = new Provider();
        $provider->type = 'dummyjson';

        $customKey = 'custom-sync-key-123';
        $context = new SyncContext($provider, JobType::Bulk, $customKey);

        $this->assertSame($customKey, $context->getSyncKey());
    }

    public function test_it_creates_sync_context_with_single_job_type(): void
    {
        $provider = new Provider();
        $provider->type = 'dummyjson';

        $context = new SyncContext($provider, JobType::Single);

        $this->assertSame(JobType::Single, $context->getJobType());
    }

    public function test_it_generates_unique_sync_keys_when_not_provided(): void
    {
        $provider = new Provider();
        $provider->type = 'dummyjson';

        $context1 = new SyncContext($provider);
        $context2 = new SyncContext($provider);

        $this->assertNotSame($context1->getSyncKey(), $context2->getSyncKey());
    }
}
