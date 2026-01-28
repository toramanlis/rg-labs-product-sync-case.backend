<?php

namespace Tests\Feature;

use App\Enums\JobStatus;
use App\Enums\JobType;
use App\Jobs\SyncSingleProductJob;
use App\Models\Product;
use App\Models\Provider;
use App\Models\SyncLog;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Queue;
use Tests\TestCase;

class SyncSingleProductJobTest extends TestCase
{
    use RefreshDatabase;

    public function test_it_synchronizes_single_product_for_provider(): void
    {
        Http::fake([
            'https://dummyjson.com/products/1' => Http::response([
                'id' => 1,
                'title' => 'Phone',
                'price' => 99.95,
                'stock' => 12,
                'description' => 'Nice phone',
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

        $job = new SyncSingleProductJob('1', $provider->getKey());
        $job->handle();

        $this->assertSame(1, Product::query()->count());
        $this->assertSame(1, Product::query()->where('provider_id', $provider->getKey())->count());

        $product = Product::query()
            ->where('provider_id', $provider->getKey())
            ->where('external_id', '1')
            ->firstOrFail();

        $this->assertSame('Phone', $product->name);
        $this->assertSame(99.95, (float) $product->price);
        $this->assertSame(12, $product->stock);
        $this->assertSame('Nice phone', $product->description);
    }

    public function test_it_creates_sync_logs_with_single_job_type(): void
    {
        Http::fake([
            'https://dummyjson.com/products/1' => Http::response([
                'id' => 1,
                'title' => 'Phone',
                'price' => 99.95,
                'stock' => 12,
                'description' => 'Nice phone',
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

        $job = new SyncSingleProductJob('1', $provider->getKey());
        $job->handle();

        $logs = SyncLog::query()->where('provider_id', $provider->getKey())->get();
        $this->assertCount(2, $logs);

        $startedLog = $logs->first(fn (SyncLog $log) => $log->job_status === JobStatus::Running);
        $this->assertNotNull($startedLog);
        /** @var SyncLog $startedLog */
        $this->assertSame(JobType::Single, $startedLog->job_type);
        $this->assertNotNull($startedLog->started_at);

        $completedLog = $logs->first(fn (SyncLog $log) => $log->job_status === JobStatus::Completed);
        $this->assertNotNull($completedLog);
        /** @var SyncLog $completedLog */
        $this->assertSame(JobType::Single, $completedLog->job_type);
        $this->assertNotNull($completedLog->completed_at);
        $this->assertSame(1, $completedLog->products()->count());
    }

    public function test_it_handles_fetch_failure_gracefully(): void
    {
        Http::fake([
            'https://dummyjson.com/products/1' => Http::response([], 500),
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

        $job = new SyncSingleProductJob('1', $provider->getKey());

        try {
            $job->handle();
            $this->fail('Expected exception was not thrown');
        } catch (\Throwable $e) {
            // Expected - exception is thrown after logging
        }

        $this->assertSame(0, Product::query()->count());

        $logs = SyncLog::query()->where('provider_id', $provider->getKey())->get();
        $failedLog = $logs->first(fn (SyncLog $log) => $log->job_status === JobStatus::Failed);
        $this->assertNotNull($failedLog);
        $this->assertNotNull($failedLog->error_message);
        $this->assertStringContainsString('Failed to fetch product', $failedLog->error_message);
    }

    public function test_it_updates_existing_product(): void
    {
        $provider = Provider::query()->create([
            'type' => 'dummyjson',
            'name' => 'DummyJSON',
            'config' => [
                'base_url' => 'https://dummyjson.com',
                'timeout_seconds' => 10,
            ],
            'is_active' => true,
        ]);

        $existingProduct = Product::query()->create([
            'provider_id' => $provider->getKey(),
            'external_id' => '1',
            'name' => 'Old Phone',
            'price' => 50.00,
            'stock' => 5,
            'description' => 'Old description',
            'data_hash' => '',
        ]);

        Http::fake([
            'https://dummyjson.com/products/1' => Http::response([
                'id' => 1,
                'title' => 'New Phone',
                'price' => 99.95,
                'stock' => 12,
                'description' => 'New description',
            ], 200),
        ]);

        Carbon::setTestNow('2026-01-25 10:00:00');

        $job = new SyncSingleProductJob('1', $provider->getKey());
        $job->handle();

        $this->assertSame(1, Product::query()->count());

        $existingProduct->refresh();

        $this->assertSame('New Phone', $existingProduct->name);
        $this->assertSame(99.95, (float) $existingProduct->price);
        $this->assertSame(12, $existingProduct->stock);
        $this->assertSame('New description', $existingProduct->description);
    }

    public function test_it_can_be_dispatched_to_queue(): void
    {
        Queue::fake();

        $provider = Provider::query()->create([
            'type' => 'dummyjson',
            'name' => 'DummyJSON',
            'config' => [
                'base_url' => 'https://dummyjson.com',
                'timeout_seconds' => 10,
            ],
            'is_active' => true,
        ]);

        SyncSingleProductJob::dispatch('1', $provider->getKey());

        Queue::assertPushed(SyncSingleProductJob::class, function ($job) use ($provider) {
            return $job->externalId === '1'
                && $job->context->getProvider()->getKey() === $provider->getKey()
                && $job->context->getJobType() === JobType::Single;
        });
    }

    public function test_it_accepts_optional_sync_key(): void
    {
        Http::fake([
            'https://dummyjson.com/products/1' => Http::response([
                'id' => 1,
                'title' => 'Phone',
                'price' => 99.95,
                'stock' => 12,
                'description' => 'Nice phone',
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

        $customSyncKey = 'custom-sync-key-123';
        $job = new SyncSingleProductJob('1', $provider->getKey(), $customSyncKey);
        $job->handle();

        $logs = SyncLog::query()->where('sync_key', $customSyncKey)->get();
        $this->assertCount(2, $logs);
        $this->assertSame($customSyncKey, $job->context->getSyncKey());
    }
}
