<?php

namespace Tests\Feature;

use App\Enums\JobStatus;
use App\Enums\JobType;
use App\Events\SyncCompleted;
use App\Events\SyncFailed;
use App\Events\SyncStarted;
use App\Listeners\GenericSyncLogListener;
use App\Models\Product;
use App\Models\Provider;
use App\Models\SyncLog;
use App\Services\Sync\SyncContext;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Tests\TestCase;

class GenericSyncLogListenerTest extends TestCase
{
    use RefreshDatabase;

    public function test_it_creates_log_entry_for_sync_started_event(): void
    {
        $provider = Provider::query()->create([
            'type' => 'dummyjson',
            'name' => 'Test Provider',
            'config' => [],
            'is_active' => true,
        ]);

        Carbon::setTestNow('2026-01-25 10:00:00');

        $context = new SyncContext($provider, JobType::Bulk);
        $event = new SyncStarted($context, ['ext-1', 'ext-2']);

        $listener = new GenericSyncLogListener();
        $listener->handle($event);

        $syncLog = SyncLog::query()->where('sync_key', $context->getSyncKey())->firstOrFail();

        $this->assertSame($provider->getKey(), $syncLog->provider_id);
        $this->assertSame(JobType::Bulk->value, $syncLog->job_type);
        $this->assertSame(JobStatus::Running->value, $syncLog->job_status);
        $this->assertSame('INFO', $syncLog->log_level);
        $this->assertNotNull($syncLog->started_at);
        $this->assertNull($syncLog->completed_at);
        $this->assertNull($syncLog->error_message);
        $this->assertNull($syncLog->error_trace);
    }

    public function test_it_creates_log_entry_for_sync_completed_event(): void
    {
        $provider = Provider::query()->create([
            'type' => 'dummyjson',
            'name' => 'Test Provider',
            'config' => [],
            'is_active' => true,
        ]);

        $product = Product::query()->create([
            'provider_id' => $provider->getKey(),
            'external_id' => 'ext-1',
            'name' => 'Product 1',
            'price' => 10.00,
            'stock' => 5,
            'description' => 'Test product',
            'data_hash' => 'hash1',
        ]);

        Carbon::setTestNow('2026-01-25 10:00:00');

        $context = new SyncContext($provider, JobType::Bulk);
        $event = new SyncCompleted($context, ['ext-1']);

        $listener = new GenericSyncLogListener();
        $listener->handle($event);

        $syncLog = SyncLog::query()->where('sync_key', $context->getSyncKey())->firstOrFail();

        $this->assertSame($provider->getKey(), $syncLog->provider_id);
        $this->assertSame(JobType::Bulk->value, $syncLog->job_type);
        $this->assertSame(JobStatus::Completed->value, $syncLog->job_status);
        $this->assertSame('INFO', $syncLog->log_level);
        $this->assertNull($syncLog->started_at);
        $this->assertNotNull($syncLog->completed_at);
        $this->assertSame(1, $syncLog->products()->count());
        $this->assertTrue($syncLog->products()->where('products.external_id', 'ext-1')->exists());
    }

    public function test_it_creates_log_entry_for_sync_failed_event(): void
    {
        $provider = Provider::query()->create([
            'type' => 'dummyjson',
            'name' => 'Test Provider',
            'config' => [],
            'is_active' => true,
        ]);

        Carbon::setTestNow('2026-01-25 10:00:00');

        $context = new SyncContext($provider, JobType::Bulk);
        $exception = new \RuntimeException('Test error message');
        $event = new SyncFailed($context, $exception, ['ext-1']);

        $listener = new GenericSyncLogListener();
        $listener->handle($event);

        $syncLog = SyncLog::query()->where('sync_key', $context->getSyncKey())->firstOrFail();

        $this->assertSame($provider->getKey(), $syncLog->provider_id);
        $this->assertSame(JobType::Bulk->value, $syncLog->job_type);
        $this->assertSame(JobStatus::Failed->value, $syncLog->job_status);
        $this->assertSame('ERROR', $syncLog->log_level);
        $this->assertNull($syncLog->started_at);
        $this->assertNotNull($syncLog->completed_at);
        $this->assertSame('Test error message', $syncLog->error_message);
        $this->assertNotNull($syncLog->error_trace);
        $this->assertNotEmpty($syncLog->error_trace);
        $this->assertStringContainsString('test_it_creates_log_entry_for_sync_failed_event', $syncLog->error_trace);
    }

    public function test_it_uses_default_log_level_info(): void
    {
        $provider = Provider::query()->create([
            'type' => 'dummyjson',
            'name' => 'Test Provider',
            'config' => [],
            'is_active' => true,
        ]);

        $context = new SyncContext($provider, JobType::Bulk);
        $event = new SyncStarted($context, []);

        $listener = new GenericSyncLogListener();
        $listener->handle($event);

        $syncLog = SyncLog::query()->where('sync_key', $context->getSyncKey())->firstOrFail();

        $this->assertSame('INFO', $syncLog->log_level);
    }
}
