<?php

namespace Tests\Feature;

use App\Enums\JobStatus;
use App\Enums\JobType;
use App\Models\Provider;
use App\Models\SyncLog;
use App\Services\Sync\ProductSynchronizer;
use App\Services\Sync\SyncContext;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\App;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class SyncEventLoggingTest extends TestCase
{
    use RefreshDatabase;

    public function test_it_logs_sync_started_event_when_sync_begins(): void
    {
        Http::fake([
            'https://dummyjson.com/*' => Http::response([
                'products' => [
                    [
                        'id' => 1,
                        'title' => 'Phone',
                        'price' => 99.95,
                        'stock' => 12,
                        'description' => 'Nice phone',
                    ],
                ],
            ], 200),
        ]);

        $provider = Provider::query()->create([
            'type' => 'dummyjson',
            'name' => 'DummyJSON',
            'config' => [
                'base_url' => 'https://dummyjson.com',
                'timeout_seconds' => 10,
            ],
            'is_active' => true,
        ]);

        Carbon::setTestNow('2026-01-25 10:00:00');

        $context = App::make(SyncContext::class, [
            'provider' => $provider,
            'jobType' => JobType::Bulk,
        ]);
        App::instance(SyncContext::class, $context);

        $synchronizer = App::make(ProductSynchronizer::class);
        $synchronizer->synchronizeAll();

        $startedLog = SyncLog::query()
            ->where('sync_key', $context->getSyncKey())
            ->where('job_status', JobStatus::Running->value)
            ->firstOrFail();

        $this->assertSame($provider->getKey(), $startedLog->provider_id);
        $this->assertSame(JobType::Bulk, $startedLog->job_type);
        $this->assertSame(JobStatus::Running, $startedLog->job_status);
        $this->assertNotNull($startedLog->started_at);
    }

    public function test_it_logs_sync_completed_event_when_sync_succeeds(): void
    {
        Http::fake([
            'https://dummyjson.com/*' => Http::response([
                'products' => [
                    [
                        'id' => 1,
                        'title' => 'Phone',
                        'price' => 99.95,
                        'stock' => 12,
                        'description' => 'Nice phone',
                    ],
                    [
                        'id' => 2,
                        'title' => 'Laptop',
                        'price' => 999.99,
                        'stock' => 3,
                        'description' => 'Nice laptop',
                    ],
                ],
            ], 200),
        ]);

        $provider = Provider::query()->create([
            'type' => 'dummyjson',
            'name' => 'DummyJSON',
            'config' => [
                'base_url' => 'https://dummyjson.com',
                'timeout_seconds' => 10,
            ],
            'is_active' => true,
        ]);

        Carbon::setTestNow('2026-01-25 10:00:00');

        $context = App::make(SyncContext::class, [
            'provider' => $provider,
            'jobType' => JobType::Bulk,
        ]);
        App::instance(SyncContext::class, $context);

        $synchronizer = App::make(ProductSynchronizer::class);
        $synchronizer->synchronizeAll();

        $completedLog = SyncLog::query()
            ->where('sync_key', $context->getSyncKey())
            ->where('job_status', JobStatus::Completed->value)
            ->firstOrFail();

        $this->assertSame($provider->getKey(), $completedLog->provider_id);
        $this->assertSame(JobType::Bulk, $completedLog->job_type);
        $this->assertSame(JobStatus::Completed, $completedLog->job_status);
        $this->assertNotNull($completedLog->completed_at);
        $this->assertSame(2, $completedLog->products()->count());
    }

    public function test_it_logs_sync_failed_event_when_sync_fails(): void
    {
        Http::fake([
            'https://dummyjson.com/*' => Http::response([], 500),
        ]);

        $provider = Provider::query()->create([
            'type' => 'dummyjson',
            'name' => 'DummyJSON',
            'config' => [
                'base_url' => 'https://dummyjson.com',
                'timeout_seconds' => 10,
            ],
            'is_active' => true,
        ]);

        Carbon::setTestNow('2026-01-25 10:00:00');

        $context = App::make(SyncContext::class, [
            'provider' => $provider,
            'jobType' => JobType::Bulk,
        ]);
        App::instance(SyncContext::class, $context);

        $synchronizer = App::make(ProductSynchronizer::class);

        try {
            $synchronizer->synchronizeAll();
            $this->fail('Expected exception was not thrown');
        } catch (\Throwable $e) {
            // Expected
        }

        $failedLog = SyncLog::query()
            ->where('sync_key', $context->getSyncKey())
            ->where('job_status', JobStatus::Failed->value)
            ->firstOrFail();

        $this->assertSame($provider->getKey(), $failedLog->provider_id);
        $this->assertSame(JobType::Bulk, $failedLog->job_type);
        $this->assertSame(JobStatus::Failed, $failedLog->job_status);
        $this->assertNotNull($failedLog->completed_at);
    }

    public function test_it_creates_multiple_log_entries_for_single_sync_operation(): void
    {
        Http::fake([
            'https://dummyjson.com/*' => Http::response([
                'products' => [
                    [
                        'id' => 1,
                        'title' => 'Phone',
                        'price' => 99.95,
                        'stock' => 12,
                        'description' => 'Nice phone',
                    ],
                ],
            ], 200),
        ]);

        $provider = Provider::query()->create([
            'type' => 'dummyjson',
            'name' => 'DummyJSON',
            'config' => [
                'base_url' => 'https://dummyjson.com',
                'timeout_seconds' => 10,
            ],
            'is_active' => true,
        ]);

        Carbon::setTestNow('2026-01-25 10:00:00');

        $context = App::make(SyncContext::class, [
            'provider' => $provider,
            'jobType' => JobType::Bulk,
        ]);
        App::instance(SyncContext::class, $context);

        $synchronizer = App::make(ProductSynchronizer::class);
        $synchronizer->synchronizeAll();

        $logs = SyncLog::query()
            ->where('sync_key', $context->getSyncKey())
            ->get();

        $this->assertCount(2, $logs);

        $statuses = $logs->pluck('job_status')->map(fn (JobStatus $status) => $status->value)->toArray();
        $this->assertContains(JobStatus::Running->value, $statuses);
        $this->assertContains(JobStatus::Completed->value, $statuses);
    }

    public function test_it_links_products_to_completed_log_entry(): void
    {
        Http::fake([
            'https://dummyjson.com/*' => Http::response([
                'products' => [
                    [
                        'id' => 1,
                        'title' => 'Phone',
                        'price' => 99.95,
                        'stock' => 12,
                        'description' => 'Nice phone',
                    ],
                    [
                        'id' => 2,
                        'title' => 'Laptop',
                        'price' => 999.99,
                        'stock' => 3,
                        'description' => 'Nice laptop',
                    ],
                ],
            ], 200),
        ]);

        $provider = Provider::query()->create([
            'type' => 'dummyjson',
            'name' => 'DummyJSON',
            'config' => [
                'base_url' => 'https://dummyjson.com',
                'timeout_seconds' => 10,
            ],
            'is_active' => true,
        ]);

        Carbon::setTestNow('2026-01-25 10:00:00');

        $context = App::make(SyncContext::class, [
            'provider' => $provider,
            'jobType' => JobType::Bulk,
        ]);
        App::instance(SyncContext::class, $context);

        $synchronizer = App::make(ProductSynchronizer::class);
        $synchronizer->synchronizeAll();

        $completedLog = SyncLog::query()
            ->where('sync_key', $context->getSyncKey())
            ->where('job_status', JobStatus::Completed->value)
            ->firstOrFail();

        $this->assertSame(2, $completedLog->products()->count());

        $externalIds = $completedLog->products()->pluck('products.external_id')->toArray();
        $this->assertContains('1', $externalIds);
        $this->assertContains('2', $externalIds);
    }
}
