<?php

namespace App\Services\Providers;

use App\Models\Provider;
use App\Services\Providers\Contracts\ProductProviderGateway;
use App\Services\Providers\Gateways\DummyJsonGateway;
use App\Services\Providers\Gateways\FakeStoreApiGateway;
use Illuminate\Contracts\Container\Container;
use InvalidArgumentException;

class ProviderGatewayFactory
{
    public function __construct(
        protected Container $container
    ) {
    }

    public function make(Provider $provider): ProductProviderGateway
    {
        return match ($provider->type) {
            DummyJsonGateway::type() => $this->container->make(DummyJsonGateway::class, ['provider' => $provider]),
            FakeStoreApiGateway::type() => $this->container->make(FakeStoreApiGateway::class, ['provider' => $provider]),
            default => throw new InvalidArgumentException("Unsupported provider type: {$provider->type}"),
        };
    }
}
