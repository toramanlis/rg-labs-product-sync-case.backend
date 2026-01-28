<?php

namespace Tests\Unit;

use App\Models\Provider;
use App\Services\Providers\ProductTransformerFactory;
use App\Services\Providers\Transformers\DummyJsonProductTransformer;
use App\Services\Providers\Transformers\FakeStoreApiProductTransformer;
use Illuminate\Contracts\Container\Container;
use InvalidArgumentException;
use Mockery;
use Tests\TestCase;

class ProductTransformerFactoryTest extends TestCase
{
    public function test_it_creates_dummyjson_transformer(): void
    {
        $container = Mockery::mock(Container::class);
        $factory = new ProductTransformerFactory($container);

        $provider = new Provider();
        $provider->type = 'dummyjson';

        $expectedTransformer = new DummyJsonProductTransformer();
        $container->shouldReceive('make')
            ->once()
            ->with(DummyJsonProductTransformer::class, ['provider' => $provider])
            ->andReturn($expectedTransformer);

        $transformer = $factory->make($provider);

        $this->assertInstanceOf(DummyJsonProductTransformer::class, $transformer);
    }

    public function test_it_creates_fakestoreapi_transformer(): void
    {
        $container = Mockery::mock(Container::class);
        $factory = new ProductTransformerFactory($container);

        $provider = new Provider();
        $provider->type = 'fakestoreapi';

        $expectedTransformer = new FakeStoreApiProductTransformer($provider);
        $container->shouldReceive('make')
            ->once()
            ->with(FakeStoreApiProductTransformer::class, ['provider' => $provider])
            ->andReturn($expectedTransformer);

        $transformer = $factory->make($provider);

        $this->assertInstanceOf(FakeStoreApiProductTransformer::class, $transformer);
    }

    public function test_it_throws_exception_for_unsupported_provider_type(): void
    {
        $container = Mockery::mock(Container::class);
        $factory = new ProductTransformerFactory($container);

        $provider = new Provider();
        $provider->type = 'unsupported';

        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage('Unsupported provider type: unsupported');

        $factory->make($provider);
    }
}
