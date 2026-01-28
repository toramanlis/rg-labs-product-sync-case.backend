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
            'log_level' => 'INFO',
            'started_at' => Carbon::now(),
            'metadata' => ['test' => 'data'],
        ]);

        $this->assertInstanceOf(SyncLog::class, $syncLog);
        $this->assertSame('test-sync-key-123', $syncLog->sync_key);
        $this->assertSame($provider->getKey(), $syncLog->provider_id);
        $this->assertSame(JobType::Bulk->value, $syncLog->job_type);
        $this->assertSame(JobStatus::Running->value, $syncLog->job_status);
        $this->assertSame('INFO', $syncLog->log_level);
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
            'log_level' => 'INFO',
        ]);

        $repository->linkProducts($syncLog, $provider, ['ext-1', 'ext-2']);

        $this->assertSame(2, $syncLog->products()->count());
        $this->assertTrue($syncLog->products()->where('products.external_id', '=', 'ext-1')->exists());
        $this->assertTrue($syncLog->products()->where('products.external_id', '=', 'ext-2')->exists());

        // Check pivot data
        $pivot1 = $syncLog->products()->where('products.external_id', 'ext-1')->first()->pivot;
        $this->assertSame('ext-1', $pivot1->external_id);

        $pivot2 = $syncLog->products()->where('products.external_id', 'ext-2')->first()->pivot;
        $this->assertSame('ext-2', $pivot2->external_id);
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
            'log_level' => 'INFO',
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
            'log_level' => 'INFO',
        ]);

        $repository->linkProducts($syncLog, $provider1, ['ext-1']);

        $this->assertSame(1, $syncLog->products()->count());
        $this->assertSame($product1->id, $syncLog->products()->first()->id);
        $this->assertNotSame($product2->id, $syncLog->products()->first()->id);
    }
}
