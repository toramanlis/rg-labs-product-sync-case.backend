<?php

namespace Tests\Unit;

use App\Entities\ProductData;
use App\Enums\JobType;
use App\Events\SyncCompleted;
use App\Events\SyncFailed;
use App\Events\SyncStarted;
use App\Models\Provider;
use App\Repositories\ProductRepository;
use App\Services\Providers\ProviderAdapter;
use App\Services\Sync\ProductSynchronizer;
use App\Services\Sync\SyncContext;
use Illuminate\Support\Facades\App;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Event;
use Mockery;
use RuntimeException;
use Tests\TestCase;
use Throwable;

class ProductSynchronizerTest extends TestCase
{
    protected function tearDown(): void
    {
        Mockery::close();
        parent::tearDown();
    }

    public function test_it_synchronizes_all_products_successfully(): void
    {
        Event::fake();
        DB::shouldReceive('transaction')->once()->andReturnUsing(function ($callback) {
            return $callback();
        });

        $provider = Mockery::mock(Provider::class);
        $adapter = Mockery::mock(ProviderAdapter::class);
        $repository = Mockery::mock(ProductRepository::class);

        $product1 = new ProductData('1', 'Product 1', 10.0, 5, 'Description 1');
        $product2 = new ProductData('2', 'Product 2', 20.0, 10, 'Description 2');

        $adapter->shouldReceive('fetchProducts')
            ->once()
            ->andReturn([$product1, $product2]);

        $repository->shouldReceive('updateStaleProducts')
            ->once()
            ->with($provider, ['1' => $product1, '2' => $product2])
            ->andReturn(['created' => 2, 'updated' => 0]);

        $repository->shouldReceive('softDeleteMissingProducts')
            ->once()
            ->with($provider, ['1', '2'])
            ->andReturn(0);

        $context = new SyncContext($provider, JobType::Bulk);
        $syncStarted = new SyncStarted($context, []);
        App::shouldReceive('make')
            ->with(SyncStarted::class)
            ->once()
            ->andReturn($syncStarted);

        $syncCompleted = new SyncCompleted($context, ['1', '2'], ['report' => ['created' => 2, 'updated' => 0, 'soft_deleted' => 0]]);
        App::shouldReceive('make')
            ->with(SyncCompleted::class, Mockery::type('array'))
            ->once()
            ->andReturnUsing(function ($class, $args) use ($syncCompleted) {
                $this->assertSame([1, 2], $args['externalIds']);
                $this->assertArrayHasKey('metadata', $args);
                $this->assertArrayHasKey('report', $args['metadata']);
                return $syncCompleted;
            });

        Config::set('providers.sync.soft_delete_missing', true);

        $synchronizer = new ProductSynchronizer($provider, $adapter, $repository);

        $result = $synchronizer->synchronizeAll();

        $this->assertSame(2, $result['created']);
        $this->assertSame(0, $result['updated']);
        $this->assertSame(0, $result['soft_deleted']);

        Event::assertDispatched(SyncStarted::class);
        Event::assertDispatched(SyncCompleted::class);
        Event::assertNotDispatched(SyncFailed::class);
    }

    public function test_it_handles_fetch_products_failure(): void
    {
        Event::fake();

        $exception = new RuntimeException('Network error');
        $provider = Mockery::mock(Provider::class);
        $adapter = Mockery::mock(ProviderAdapter::class);
        $repository = Mockery::mock(ProductRepository::class);

        App::shouldReceive('make')
            ->with(SyncStarted::class)
            ->once()
            ->andReturn(Mockery::mock(SyncStarted::class));

        $context = new SyncContext($provider, JobType::Bulk);
        $syncFailed = new SyncFailed($context, $exception, []);
        App::shouldReceive('make')
            ->with(SyncFailed::class, Mockery::on(function ($args) {
                return isset($args['exception']) && isset($args['externalIds']) && $args['externalIds'] === [];
            }))
            ->once()
            ->andReturn($syncFailed);

        $adapter->shouldReceive('fetchProducts')
            ->once()
            ->andThrow($exception);

        $synchronizer = new ProductSynchronizer($provider, $adapter, $repository);

        $this->expectException(RuntimeException::class);
        $this->expectExceptionMessage('Network error');

        $synchronizer->synchronizeAll();

        Event::assertDispatched(SyncStarted::class);
        Event::assertDispatched(SyncFailed::class);
        Event::assertNotDispatched(SyncCompleted::class);
    }

    public function test_it_deduplicates_products_by_external_id(): void
    {
        Event::fake();
        DB::shouldReceive('transaction')->once()->andReturnUsing(function ($callback) {
            return $callback();
        });

        $provider = Mockery::mock(Provider::class);
        $adapter = Mockery::mock(ProviderAdapter::class);
        $repository = Mockery::mock(ProductRepository::class);

        $product1 = new ProductData('1', 'Product 1', 10.0, 5, 'Description 1');
        $product2 = new ProductData('1', 'Product 1 Updated', 15.0, 8, 'Description 1 Updated');

        $adapter->shouldReceive('fetchProducts')
            ->once()
            ->andReturn([$product1, $product2]);

        $repository->shouldReceive('updateStaleProducts')
            ->once()
            ->with($provider, ['1' => $product2])
            ->andReturn(['created' => 0, 'updated' => 1]);

        $repository->shouldReceive('softDeleteMissingProducts')
            ->once()
            ->with($provider, ['1'])
            ->andReturn(0);

        $context = new SyncContext($provider, JobType::Bulk);
        $syncStarted = new SyncStarted($context, []);
        App::shouldReceive('make')
            ->with(SyncStarted::class)
            ->once()
            ->andReturn($syncStarted);

        $syncCompleted = new SyncCompleted($context, ['1'], ['report' => ['created' => 0, 'updated' => 1, 'soft_deleted' => 0]]);
        App::shouldReceive('make')
            ->with(SyncCompleted::class, Mockery::type('array'))
            ->once()
            ->andReturnUsing(function ($class, $args) use ($syncCompleted) {
                $this->assertSame([1], $args['externalIds']);
                $this->assertArrayHasKey('metadata', $args);
                $this->assertArrayHasKey('report', $args['metadata']);
                return $syncCompleted;
            });

        Config::set('providers.sync.soft_delete_missing', true);

        $synchronizer = new ProductSynchronizer($provider, $adapter, $repository);

        $result = $synchronizer->synchronizeAll();

        $this->assertSame(0, $result['created']);
        $this->assertSame(1, $result['updated']);
    }

    public function test_it_syncs_single_product_successfully(): void
    {
        Event::fake();
        DB::shouldReceive('transaction')->once()->andReturnUsing(function ($callback) {
            return $callback();
        });

        $provider = Mockery::mock(Provider::class);
        $adapter = Mockery::mock(ProviderAdapter::class);
        $repository = Mockery::mock(ProductRepository::class);

        $product = new ProductData('1', 'Product 1', 10.0, 5, 'Description 1');

        $context = new SyncContext($provider, JobType::Single);
        $syncStarted = new SyncStarted($context, ['1']);
        App::shouldReceive('make')
            ->with(SyncStarted::class, ['externalIds' => ['1']])
            ->once()
            ->andReturn($syncStarted);

        $adapter->shouldReceive('fetchProduct')
            ->once()
            ->with('1')
            ->andReturn($product);

        $repository->shouldReceive('updateStaleProducts')
            ->once()
            ->with($provider, ['1' => $product])
            ->andReturn(['created' => 1, 'updated' => 0]);

        $repository->shouldReceive('softDeleteMissingProducts')
            ->once()
            ->with($provider, ['1'])
            ->andReturn(0);

        $syncCompleted = new SyncCompleted($context, ['1'], ['report' => ['created' => 1, 'updated' => 0, 'soft_deleted' => 0]]);
        App::shouldReceive('make')
            ->with(SyncCompleted::class, Mockery::on(function ($args) {
                return isset($args['externalIds']) && $args['externalIds'] === ['1'] && isset($args['metadata']);
            }))
            ->once()
            ->andReturn($syncCompleted);

        Config::set('providers.sync.soft_delete_missing', true);

        $synchronizer = new ProductSynchronizer($provider, $adapter, $repository);

        $synchronizer->syncOne('1');

        Event::assertDispatched(SyncStarted::class);
        Event::assertDispatched(SyncCompleted::class);
        Event::assertNotDispatched(SyncFailed::class);
    }

    public function test_it_respects_soft_delete_missing_config(): void
    {
        Event::fake();
        DB::shouldReceive('transaction')->once()->andReturnUsing(function ($callback) {
            return $callback();
        });

        $provider = Mockery::mock(Provider::class);
        $adapter = Mockery::mock(ProviderAdapter::class);
        $repository = Mockery::mock(ProductRepository::class);

        $product = new ProductData('1', 'Product 1', 10.0, 5, 'Description 1');

        $adapter->shouldReceive('fetchProducts')
            ->once()
            ->andReturn([$product]);

        $repository->shouldReceive('updateStaleProducts')
            ->once()
            ->andReturn(['created' => 1, 'updated' => 0]);

        $repository->shouldNotReceive('softDeleteMissingProducts');

        $context = new SyncContext($provider, JobType::Bulk);
        $syncStarted = new SyncStarted($context, []);
        App::shouldReceive('make')
            ->with(SyncStarted::class)
            ->once()
            ->andReturn($syncStarted);

        $syncCompleted = new SyncCompleted($context, ['1'], ['report' => ['created' => 1, 'updated' => 0, 'soft_deleted' => 0]]);
        App::shouldReceive('make')
            ->with(SyncCompleted::class, Mockery::type('array'))
            ->once()
            ->andReturnUsing(function ($class, $args) use ($syncCompleted) {
                $this->assertSame([1], $args['externalIds']);
                $this->assertArrayHasKey('metadata', $args);
                $this->assertArrayHasKey('report', $args['metadata']);
                return $syncCompleted;
            });

        Config::set('providers.sync.soft_delete_missing', false);

        $synchronizer = new ProductSynchronizer($provider, $adapter, $repository);

        $result = $synchronizer->synchronizeAll();

        $this->assertSame(0, $result['soft_deleted']);
    }
}
