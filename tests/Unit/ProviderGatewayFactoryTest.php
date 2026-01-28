<?php

namespace Tests\Unit;

use App\Models\Provider;
use App\Services\Providers\Gateways\DummyJsonGateway;
use App\Services\Providers\Gateways\FakeStoreApiGateway;
use App\Services\Providers\ProviderGatewayFactory;
use Illuminate\Contracts\Container\Container;
use InvalidArgumentException;
use Mockery;
use Tests\TestCase;

class ProviderGatewayFactoryTest extends TestCase
{
    public function test_it_creates_dummyjson_gateway(): void
    {
        $container = Mockery::mock(Container::class);
        $factory = new ProviderGatewayFactory($container);

        $provider = new Provider();
        $provider->type = 'dummyjson';

        $expectedGateway = Mockery::mock(DummyJsonGateway::class);
        $container->shouldReceive('make')
            ->once()
            ->with(DummyJsonGateway::class, ['provider' => $provider])
            ->andReturn($expectedGateway);

        $gateway = $factory->make($provider);

        $this->assertInstanceOf(DummyJsonGateway::class, $gateway);
    }

    public function test_it_creates_fakestoreapi_gateway(): void
    {
        $container = Mockery::mock(Container::class);
        $factory = new ProviderGatewayFactory($container);

        $provider = new Provider();
        $provider->type = 'fakestoreapi';

        $expectedGateway = Mockery::mock(FakeStoreApiGateway::class);
        $container->shouldReceive('make')
            ->once()
            ->with(FakeStoreApiGateway::class, ['provider' => $provider])
            ->andReturn($expectedGateway);

        $gateway = $factory->make($provider);

        $this->assertInstanceOf(FakeStoreApiGateway::class, $gateway);
    }

    public function test_it_throws_exception_for_unsupported_provider_type(): void
    {
        $container = Mockery::mock(Container::class);
        $factory = new ProviderGatewayFactory($container);

        $provider = new Provider();
        $provider->type = 'unsupported';

        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage('Unsupported provider type: unsupported');

        $factory->make($provider);
    }
}
