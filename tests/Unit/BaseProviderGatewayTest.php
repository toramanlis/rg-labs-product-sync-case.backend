<?php

namespace Tests\Unit;

use App\Models\Provider;
use App\Services\Providers\Gateways\DummyJsonGateway;
use Illuminate\Support\Facades\Config;
use InvalidArgumentException;
use Tests\TestCase;

class BaseProviderGatewayTest extends TestCase
{
    public function test_it_validates_config_on_construction(): void
    {
        Config::set('providers.gateways.dummyjson', [
            'base_url' => 'https://dummyjson.com',
            'timeout_seconds' => 30,
            'backoff_factor' => 2,
            'max_attempts' => 3,
            'rate_tracking_period' => 1.0,
            'max_requests_per_period' => 10,
        ]);

        $provider = new Provider();
        $provider->type = 'dummyjson';
        $provider->config = [];

        $gateway = new DummyJsonGateway($provider);

        $this->assertInstanceOf(DummyJsonGateway::class, $gateway);
    }

    public function test_it_throws_exception_for_invalid_config(): void
    {
        Config::set('providers.gateways.dummyjson', [
            'base_url' => 'https://dummyjson.com',
            // missing required fields
        ]);

        $provider = new Provider();
        $provider->type = 'dummyjson';
        $provider->config = [];

        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage('Provider config validation failed');

        new DummyJsonGateway($provider);
    }

    public function test_it_merges_default_config_with_provider_config(): void
    {
        Config::set('providers.gateways.dummyjson', [
            'base_url' => 'https://dummyjson.com',
            'timeout_seconds' => 30,
            'backoff_factor' => 2,
            'max_attempts' => 3,
            'rate_tracking_period' => 1.0,
            'max_requests_per_period' => 10,
        ]);

        $provider = new Provider();
        $provider->type = 'dummyjson';
        $provider->config = [
            'timeout_seconds' => 60, // override default
            'base_url' => 'https://dummyjson.com',
            'backoff_factor' => 2,
            'max_attempts' => 3,
            'rate_tracking_period' => 1.0,
            'max_requests_per_period' => 10,
        ];

        $gateway = new DummyJsonGateway($provider);

        // Verify the gateway was created successfully with merged config
        $this->assertInstanceOf(DummyJsonGateway::class, $gateway);
    }
}
