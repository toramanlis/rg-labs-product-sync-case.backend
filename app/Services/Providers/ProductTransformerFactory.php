<?php

namespace App\Services\Providers;

use App\Models\Provider;
use App\Services\Providers\Contracts\ProductTransformer;
use App\Services\Providers\Transformers\DummyJsonProductTransformer;
use App\Services\Providers\Transformers\FakeStoreApiProductTransformer;
use Illuminate\Contracts\Container\Container;
use InvalidArgumentException;

class ProductTransformerFactory
{
    public function __construct(
        protected Container $container
    ) {
    }

    public function make(Provider $provider): ProductTransformer
    {
        return match ($provider->type) {
            DummyJsonProductTransformer::type() => $this->container->make(
                DummyJsonProductTransformer::class,
                ['provider' => $provider]
            ),
            FakeStoreApiProductTransformer::type() => $this->container->make(
                FakeStoreApiProductTransformer::class,
                ['provider' => $provider]
            ),
            default => throw new InvalidArgumentException("Unsupported provider type: {$provider->type}"),
        };
    }
}
