<?php

namespace Tests\Unit;

use App\Entities\ProductData;
use App\Models\Product;
use App\Models\Provider;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Collection;
use Mockery;
use PHPUnit\Framework\Attributes\RunTestsInSeparateProcesses;
use Tests\TestCase;

#[RunTestsInSeparateProcesses]
class ProductRepositoryTest extends TestCase
{

    public function test_it_returns_zero_when_incoming_is_empty(): void
    {
        $provider = Mockery::mock(Provider::class);
        $repository = new \App\Repositories\ProductRepository();

        $result = $repository->updateStaleProducts($provider, []);

        $this->assertSame(['created' => 0, 'updated' => 0], $result);
    }

    public function test_it_updates_stale_products_when_product_does_not_exist(): void
    {
        $provider = Mockery::mock(Provider::class);
        $provider->shouldReceive('getKey')->andReturn(1);

        $hasMany = Mockery::mock(HasMany::class);
        $builder = Mockery::mock(Builder::class);

        $provider->shouldReceive('products')
            ->once()
            ->andReturn($hasMany);

        $hasMany->shouldReceive('withTrashed')
            ->once()
            ->andReturn($builder);

        $builder->shouldReceive('whereIn')
            ->once()
            ->with('external_id', ['1'])
            ->andReturn($builder);

        $builder->shouldReceive('get')
            ->once()
            ->with(['external_id', 'data_hash', 'deleted_at'])
            ->andReturn(Collection::make([]));

        $product = new ProductData('1', 'Product 1', 10.0, 5, 'Description 1');

        $productAlias = Mockery::mock('alias:' . Product::class);
        $productAlias->shouldReceive('upsert')
            ->once()
            ->with(
                Mockery::on(function ($rows) {
                    return count($rows) === 1
                        && $rows[0]['external_id'] === '1'
                        && $rows[0]['name'] === 'Product 1';
                }),
                ['provider_id', 'external_id'],
                ['name', 'price', 'stock', 'description', 'data_hash', 'last_synced_at', 'deleted_at', 'updated_at']
            )
            ->andReturn(true);

        $repository = new \App\Repositories\ProductRepository();

        $result = $repository->updateStaleProducts($provider, ['1' => $product]);

        $this->assertSame(['created' => 1, 'updated' => 0], $result);
    }

    public function test_it_updates_stale_products_when_hash_is_different(): void
    {
        $provider = Mockery::mock(Provider::class);
        $provider->shouldReceive('getKey')->andReturn(1);

        $hasMany = Mockery::mock(HasMany::class);
        $builder = Mockery::mock(Builder::class);

        $provider->shouldReceive('products')
            ->once()
            ->andReturn($hasMany);

        $hasMany->shouldReceive('withTrashed')
            ->once()
            ->andReturn($builder);

        $builder->shouldReceive('whereIn')
            ->once()
            ->with('external_id', ['1'])
            ->andReturn($builder);

        $existingProduct = new \stdClass();
        $existingProduct->external_id = '1';
        $existingProduct->data_hash = 'old-hash';
        $existingProduct->deleted_at = null;

        $builder->shouldReceive('get')
            ->once()
            ->with(['external_id', 'data_hash', 'deleted_at'])
            ->andReturn(Collection::make([$existingProduct])->keyBy('external_id'));

        $product = new ProductData('1', 'Product 1 Updated', 15.0, 8, 'Description 1 Updated');

        $productAlias = Mockery::mock('alias:' . Product::class);
        $productAlias->shouldReceive('upsert')
            ->once()
            ->andReturn(true);

        $repository = new \App\Repositories\ProductRepository();

        $result = $repository->updateStaleProducts($provider, ['1' => $product]);

        $this->assertSame(['created' => 0, 'updated' => 1], $result);
    }

    public function test_it_updates_stale_products_when_product_is_soft_deleted(): void
    {
        $provider = Mockery::mock(Provider::class);
        $provider->shouldReceive('getKey')->andReturn(1);

        $hasMany = Mockery::mock(HasMany::class);
        $builder = Mockery::mock(Builder::class);

        $provider->shouldReceive('products')
            ->once()
            ->andReturn($hasMany);

        $hasMany->shouldReceive('withTrashed')
            ->once()
            ->andReturn($builder);

        $builder->shouldReceive('whereIn')
            ->once()
            ->with('external_id', ['1'])
            ->andReturn($builder);

        $existingProduct = new \stdClass();
        $existingProduct->external_id = '1';
        $existingProduct->data_hash = 'same-hash';
        $existingProduct->deleted_at = now();

        $builder->shouldReceive('get')
            ->once()
            ->with(['external_id', 'data_hash', 'deleted_at'])
            ->andReturn(Collection::make([$existingProduct])->keyBy('external_id'));

        $product = new ProductData('1', 'Product 1', 10.0, 5, 'Description 1');

        $productAlias = Mockery::mock('alias:' . Product::class);
        $productAlias->shouldReceive('upsert')
            ->once()
            ->andReturn(true);

        $repository = new \App\Repositories\ProductRepository();

        $result = $repository->updateStaleProducts($provider, ['1' => $product]);

        $this->assertSame(['created' => 0, 'updated' => 1], $result);
    }

    public function test_it_does_not_update_when_product_exists_and_hash_matches(): void
    {
        $provider = Mockery::mock(Provider::class);
        $provider->shouldReceive('getKey')->andReturn(1);

        $hasMany = Mockery::mock(HasMany::class);
        $builder = Mockery::mock(Builder::class);

        $provider->shouldReceive('products')
            ->once()
            ->andReturn($hasMany);

        $hasMany->shouldReceive('withTrashed')
            ->once()
            ->andReturn($builder);

        $builder->shouldReceive('whereIn')
            ->once()
            ->with('external_id', ['1'])
            ->andReturn($builder);

        $product = new ProductData('1', 'Product 1', 10.0, 5, 'Description 1');

        $existingProduct = new \stdClass();
        $existingProduct->external_id = '1';
        $existingProduct->data_hash = $product->hash;
        $existingProduct->deleted_at = null;

        $builder->shouldReceive('get')
            ->once()
            ->with(['external_id', 'data_hash', 'deleted_at'])
            ->andReturn(Collection::make([$existingProduct])->keyBy('external_id'));

        $productAlias = Mockery::mock('alias:' . Product::class);
        $productAlias->shouldNotReceive('upsert');

        $repository = new \App\Repositories\ProductRepository();

        $result = $repository->updateStaleProducts($provider, ['1' => $product]);

        $this->assertSame(['created' => 0, 'updated' => 0], $result);
    }

    public function test_it_soft_deletes_missing_products(): void
    {
        $provider = Mockery::mock(Provider::class);
        $hasMany = Mockery::mock(HasMany::class);

        $provider->shouldReceive('products')
            ->once()
            ->andReturn($hasMany);

        $hasMany->shouldReceive('whereNotIn')
            ->once()
            ->with('external_id', ['1', '2'])
            ->andReturnSelf();

        $hasMany->shouldReceive('whereNull')
            ->once()
            ->with('deleted_at')
            ->andReturnSelf();

        $hasMany->shouldReceive('update')
            ->once()
            ->with(Mockery::on(function ($data) {
                return isset($data['deleted_at']) && isset($data['updated_at']);
            }))
            ->andReturn(3);

        $repository = new \App\Repositories\ProductRepository();

        $result = $repository->softDeleteMissingProducts($provider, ['1', '2']);

        $this->assertSame(3, $result);
    }

    public function test_it_soft_deletes_all_products_when_incoming_is_empty(): void
    {
        $provider = Mockery::mock(Provider::class);
        $hasMany = Mockery::mock(HasMany::class);

        $provider->shouldReceive('products')
            ->once()
            ->andReturn($hasMany);

        $hasMany->shouldNotReceive('whereNotIn');

        $hasMany->shouldReceive('whereNull')
            ->once()
            ->with('deleted_at')
            ->andReturnSelf();

        $hasMany->shouldReceive('update')
            ->once()
            ->with(Mockery::on(function ($data) {
                return isset($data['deleted_at']) && isset($data['updated_at']);
            }))
            ->andReturn(5);

        $repository = new \App\Repositories\ProductRepository();

        $result = $repository->softDeleteMissingProducts($provider, []);

        $this->assertSame(5, $result);
    }
}
