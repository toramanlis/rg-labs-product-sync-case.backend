<?php

namespace Tests\Feature;

use App\Enums\JobType;
use App\Models\Product;
use App\Models\Provider;
use App\Services\Sync\ProductSynchronizer;
use App\Services\Sync\SyncContext;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\App;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class ProductSynchronizerTest extends TestCase
{
    use RefreshDatabase;

    public function test_it_synchronizes_products(): void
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

        // Initialize SyncContext and store as singleton instance
        $context = App::make(SyncContext::class, [
            'provider' => $provider,
            'jobType' => JobType::Bulk,
        ]);
        App::instance(SyncContext::class, $context);

        $synchronizer = App::make(ProductSynchronizer::class);
        $result = $synchronizer->synchronizeAll();

        $this->assertSame(['created' => 2, 'updated' => 0, 'soft_deleted' => 0], $result);
        $this->assertSame(2, Product::query()->count());

        $p1 = Product::query()->where('provider_id', $provider->getKey())->where('external_id', '1')->firstOrFail();
        $p2 = Product::query()->where('provider_id', $provider->getKey())->where('external_id', '2')->firstOrFail();

        $this->assertSame('Phone', $p1->name);
        $this->assertSame(99.95, (float) $p1->price);
        $this->assertSame(12, $p1->stock);
        $this->assertSame('Nice phone', $p1->description);

        $this->assertSame('Laptop', $p2->name);
        $this->assertSame(999.99, (float) $p2->price);
        $this->assertSame(3, $p2->stock);
        $this->assertSame('Nice laptop', $p2->description);
    }

    public function test_it_resolves_provider_from_sync_context_when_available(): void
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

        // Initialize SyncContext and store as singleton instance
        $context = App::make(SyncContext::class, [
            'provider' => $provider,
            'jobType' => JobType::Bulk,
        ]);
        App::instance(SyncContext::class, $context);

        // Resolve ProductSynchronizer without explicit Provider parameter
        // Should automatically get Provider from SyncContext
        $synchronizer = App::make(ProductSynchronizer::class);
        $result = $synchronizer->synchronizeAll();

        $this->assertSame(['created' => 1, 'updated' => 0, 'soft_deleted' => 0], $result);
        $this->assertSame(1, Product::query()->count());
    }

    public function test_it_synchronizes_single_product(): void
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

        $context = App::make(SyncContext::class, [
            'provider' => $provider,
            'jobType' => JobType::Bulk,
        ]);
        App::instance(SyncContext::class, $context);

        $synchronizer = App::make(ProductSynchronizer::class);
        $synchronizer->syncOne('1');

        $this->assertSame(1, Product::query()->count());

        $product = Product::query()
            ->where('provider_id', $provider->getKey())
            ->where('external_id', '1')
            ->firstOrFail();

        $this->assertSame('Phone', $product->name);
        $this->assertSame(99.95, (float) $product->price);
        $this->assertSame(12, $product->stock);
        $this->assertSame('Nice phone', $product->description);
    }

    public function test_it_handles_fetch_failure_gracefully_when_syncing_one(): void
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

        $context = App::make(SyncContext::class, [
            'provider' => $provider,
            'jobType' => JobType::Bulk,
        ]);
        App::instance(SyncContext::class, $context);

        $synchronizer = App::make(ProductSynchronizer::class);

        try {
            $synchronizer->syncOne('1');
            $this->fail('Expected exception was not thrown');
        } catch (\Throwable $e) {
            // Expected - exception is thrown after logging
        }

        $this->assertSame(0, Product::query()->count());

        $failedLog = \App\Models\SyncLog::query()
            ->where('sync_key', $context->getSyncKey())
            ->where('job_status', \App\Enums\JobStatus::Failed->value)
            ->firstOrFail();

        $this->assertNotNull($failedLog->error_message);
        $this->assertStringContainsString('Failed to fetch product', $failedLog->error_message);
    }

    public function test_it_updates_existing_product_when_syncing_one(): void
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

        $context = App::make(SyncContext::class, [
            'provider' => $provider,
            'jobType' => JobType::Bulk,
        ]);
        App::instance(SyncContext::class, $context);

        $synchronizer = App::make(ProductSynchronizer::class);
        $synchronizer->syncOne('1');

        $this->assertSame(1, Product::query()->count());

        $existingProduct->refresh();

        $this->assertSame('New Phone', $existingProduct->name);
        $this->assertSame(99.95, (float) $existingProduct->price);
        $this->assertSame(12, $existingProduct->stock);
        $this->assertSame('New description', $existingProduct->description);
    }
}
