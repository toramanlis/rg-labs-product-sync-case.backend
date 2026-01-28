<?php

namespace Tests\Feature;

use App\Enums\JobStatus;
use App\Enums\JobType;
use App\Models\Product;
use App\Models\Provider;
use App\Models\SyncLog;
use App\Repositories\SyncLogRepository;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class SyncLogRepositoryTest extends TestCase
{
    use RefreshDatabase;

    public function test_it_creates_sync_log_entry(): void
    {
        $provider = Provider::query()->create([
            'type' => 'dummyjson',
            'name' => 'Test Provider',
            'config' => [],
            'is_active' => true,
        ]);

        $repository = new SyncLogRepository();

        Carbon::setTestNow('2026-01-25 10:00:00');

        $syncLog = $repository->create([
            'sync_key' => 'test-sync-key-123',
            'provider_id' => $provider->getKey(),
            'job_type' => JobType::Bulk->value,
            'job_status' => JobStatus::Running->value,
            'log_level' => 'Info',
            'started_at' => Carbon::now(),
            'metadata' => ['test' => 'data'],
        ]);

        $this->assertInstanceOf(SyncLog::class, $syncLog);
        $this->assertSame('test-sync-key-123', $syncLog->sync_key);
        $this->assertSame($provider->getKey(), $syncLog->provider_id);
        $this->assertSame(JobType::Bulk, $syncLog->job_type);
        $this->assertSame(JobStatus::Running, $syncLog->job_status);
        $this->assertSame('Info', $syncLog->log_level);
        $this->assertNotNull($syncLog->started_at);
        $this->assertSame(['test' => 'data'], $syncLog->metadata);
    }

    public function test_it_links_products_to_sync_log(): void
    {
        $provider = Provider::query()->create([
            'type' => 'dummyjson',
            'name' => 'Test Provider',
            'config' => [],
            'is_active' => true,
        ]);

        $product1 = Product::query()->create([
            'provider_id' => $provider->getKey(),
            'external_id' => 'ext-1',
            'name' => 'Product 1',
            'price' => 10.00,
            'stock' => 5,
            'description' => 'Test product 1',
            'data_hash' => 'hash1',
        ]);

        $product2 = Product::query()->create([
            'provider_id' => $provider->getKey(),
            'external_id' => 'ext-2',
            'name' => 'Product 2',
            'price' => 20.00,
            'stock' => 10,
            'description' => 'Test product 2',
            'data_hash' => 'hash2',
        ]);

        $repository = new SyncLogRepository();

        $syncLog = $repository->create([
            'sync_key' => 'test-sync-key',
            'provider_id' => $provider->getKey(),
            'job_type' => JobType::Bulk->value,
            'job_status' => JobStatus::Completed->value,
            'log_level' => 'Info',
        ]);

        $repository->linkProducts($syncLog, $provider, ['ext-1', 'ext-2']);

        $this->assertSame(2, $syncLog->products()->count());
        $this->assertTrue($syncLog->products()->where('products.external_id', '=', 'ext-1')->exists());
        $this->assertTrue($syncLog->products()->where('products.external_id', '=', 'ext-2')->exists());

        // Check pivot data
        $pivot1 = $syncLog->products()->where('products.external_id', 'ext-1')->first()?->pivot;
        $this->assertSame('ext-1', $pivot1?->external_id);

        $pivot2 = $syncLog->products()->where('products.external_id', 'ext-2')->first()?->pivot;
        $this->assertSame('ext-2', $pivot2?->external_id);
    }

    public function test_it_handles_empty_external_ids_when_linking_products(): void
    {
        $provider = Provider::query()->create([
            'type' => 'dummyjson',
            'name' => 'Test Provider',
            'config' => [],
            'is_active' => true,
        ]);

        $repository = new SyncLogRepository();

        $syncLog = $repository->create([
            'sync_key' => 'test-sync-key',
            'provider_id' => $provider->getKey(),
            'job_type' => JobType::Bulk->value,
            'job_status' => JobStatus::Completed->value,
            'log_level' => 'Info',
        ]);

        $repository->linkProducts($syncLog, $provider, []);

        $this->assertSame(0, $syncLog->products()->count());
    }

    public function test_it_only_links_products_for_given_provider(): void
    {
        $provider1 = Provider::query()->create([
            'type' => 'dummyjson',
            'name' => 'Provider 1',
            'config' => [],
            'is_active' => true,
        ]);

        $provider2 = Provider::query()->create([
            'type' => 'dummyjson',
            'name' => 'Provider 2',
            'config' => [],
            'is_active' => true,
        ]);

        $product1 = Product::query()->create([
            'provider_id' => $provider1->getKey(),
            'external_id' => 'ext-1',
            'name' => 'Product 1',
            'price' => 10.00,
            'stock' => 5,
            'description' => 'Test product 1',
            'data_hash' => 'hash1',
        ]);

        $product2 = Product::query()->create([
            'provider_id' => $provider2->getKey(),
            'external_id' => 'ext-1', // Same external_id but different provider
            'name' => 'Product 2',
            'price' => 20.00,
            'stock' => 10,
            'description' => 'Test product 2',
            'data_hash' => 'hash2',
        ]);

        $repository = new SyncLogRepository();

        $syncLog = $repository->create([
            'sync_key' => 'test-sync-key',
            'provider_id' => $provider1->getKey(),
            'job_type' => JobType::Bulk->value,
            'job_status' => JobStatus::Completed->value,
            'log_level' => 'Info',
        ]);

        $repository->linkProducts($syncLog, $provider1, ['ext-1']);

        $this->assertSame(1, $syncLog->products()->count());
        $this->assertSame($product1->id, $syncLog->products()->first()?->id);
        $this->assertNotSame($product2->id, $syncLog->products()->first()?->id);
    }

    public function test_it_groups_sync_logs_by_sync_key_and_job_type(): void
    {
        $provider = Provider::query()->create([
            'type' => 'dummyjson',
            'name' => 'Test Provider',
            'config' => [],
            'is_active' => true,
        ]);

        $repository = new SyncLogRepository();

        // Group A: same sync_key + job_type, mixed statuses + nulls.
        $repository->create([
            'sync_key' => 'sync-a',
            'provider_id' => $provider->getKey(),
            'job_type' => JobType::Bulk->value,
            'job_status' => JobStatus::Pending->value,
            'log_level' => 'Info',
            'started_at' => null,
            'completed_at' => null,
        ]);

        $repository->create([
            'sync_key' => 'sync-a',
            'provider_id' => $provider->getKey(),
            'job_type' => JobType::Bulk->value,
            'job_status' => JobStatus::Running->value,
            'log_level' => 'Info',
            'started_at' => Carbon::parse('2026-01-25 09:00:00'),
            'completed_at' => null,
        ]);

        $repository->create([
            'sync_key' => 'sync-a',
            'provider_id' => $provider->getKey(),
            'job_type' => JobType::Bulk->value,
            'job_status' => JobStatus::Failed->value,
            'log_level' => 'Error',
            'started_at' => Carbon::parse('2026-01-25 10:00:00'),
            'completed_at' => Carbon::parse('2026-01-25 10:30:00'),
        ]);

        // Group B: different job_type.
        $repository->create([
            'sync_key' => 'sync-a',
            'provider_id' => $provider->getKey(),
            'job_type' => JobType::Single->value,
            'job_status' => JobStatus::Completed->value,
            'log_level' => 'Info',
            'started_at' => Carbon::parse('2026-01-25 11:00:00'),
            'completed_at' => Carbon::parse('2026-01-25 11:05:00'),
        ]);

        $grouped = $repository->getHistory(100);

        $this->assertCount(2, $grouped->items());

        $groupA = collect($grouped->items())->first(function ($item) {
            return $item->job_type === JobType::Bulk->value ||
                   ($item->job_type instanceof JobType && $item->job_type === JobType::Bulk);
        });
        $this->assertNotNull($groupA);
        $this->assertSame('sync-a', $groupA?->sync_key);
        $jobTypeA = $groupA?->job_type instanceof JobType ? $groupA?->job_type->value : $groupA?->job_type;
        $this->assertSame(JobType::Bulk->value, $jobTypeA);
        $jobStatusA = $groupA?->job_status instanceof JobStatus
            ? strtolower($groupA->job_status->name)
            : strtolower(JobStatus::tryFrom((int) $groupA?->job_status)?->name ?? '');
        $this->assertSame('failed', $jobStatusA); // max(JobStatus) = Failed(3)
        $this->assertSame($provider->getKey(), $groupA->provider_id);
        $this->assertSame('2026-01-25 09:00:00', Carbon::parse($groupA->started_at)->format('Y-m-d H:i:s'));
        $this->assertSame('2026-01-25 10:30:00', Carbon::parse($groupA->completed_at)->format('Y-m-d H:i:s'));
        $this->assertIsInt($groupA->id ?? $groupA->max_id ?? null);

        $groupB = collect($grouped->items())->first(function ($item) {
            return $item->job_type === JobType::Single->value ||
                   ($item->job_type instanceof JobType && $item->job_type === JobType::Single);
        });
        $this->assertNotNull($groupB);
        $this->assertSame('sync-a', $groupB?->sync_key);
        $jobTypeB = $groupB?->job_type instanceof JobType ? $groupB?->job_type->value : $groupB?->job_type;
        $this->assertSame(JobType::Single->value, $jobTypeB);
        $jobStatusB = $groupB->job_status instanceof JobStatus
            ? strtolower($groupB->job_status->name)
            : strtolower(JobStatus::tryFrom((int) $groupB->job_status)?->name ?? '');
        $this->assertSame('completed', $jobStatusB);
        $this->assertSame($provider->getKey(), $groupB->provider_id);
    }
}
