<?php

namespace Tests\Unit;

use App\Models\Provider;
use App\Services\Providers\Gateways\DummyJsonGateway;
use ReflectionClass;
use ReflectionMethod;
use Tests\TestCase;

class DummyJsonGatewayTest extends TestCase
{
    public function test_it_returns_correct_type(): void
    {
        $this->assertSame('dummyjson', DummyJsonGateway::type());
    }

    public function test_get_rules_returns_validation_rules(): void
    {
        $provider = new Provider();
        $provider->type = 'dummyjson';
        $provider->config = [
            'base_url' => 'https://dummyjson.com',
            'timeout_seconds' => 30,
            'backoff_factor' => 2,
            'max_attempts' => 3,
            'rate_tracking_period' => 1.0,
            'max_requests_per_period' => 10,
        ];

        $gateway = new DummyJsonGateway($provider);

        $reflection = new ReflectionClass($gateway);
        $method = $reflection->getMethod('getRules');
        $method->setAccessible(true);

        $rules = $method->invoke($gateway);

        $this->assertIsArray($rules);
        $this->assertArrayHasKey('base_url', $rules);
        $this->assertArrayHasKey('timeout_seconds', $rules);
        $this->assertArrayHasKey('backoff_factor', $rules);
        $this->assertArrayHasKey('max_attempts', $rules);
        $this->assertArrayHasKey('rate_tracking_period', $rules);
        $this->assertArrayHasKey('max_requests_per_period', $rules);
    }
}
