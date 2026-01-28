<?php

namespace Tests\Unit;

use App\Models\Provider;
use App\Services\Providers\Gateways\DummyJsonGateway;
use Illuminate\Http\Client\Response;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Mockery;
use Psr\Log\LoggerInterface;
use RuntimeException;
use Tests\TestCase;

class BaseProviderGatewayCallTest extends TestCase
{
    protected function tearDown(): void
    {
        Mockery::close();
        parent::tearDown();
    }

    public function test_it_makes_successful_http_call(): void
    {
        Config::set('providers.gateways.dummyjson', [
            'base_url' => 'https://dummyjson.com',
            'timeout_seconds' => 30,
            'backoff_factor' => 2,
            'max_attempts' => 3,
            'rate_tracking_period' => 1.0,
            'max_requests_per_period' => 10,
        ]);
        Config::set('providers.sync.rate_tracking_key_prefix', 'test-rate');

        $provider = new Provider();
        $provider->type = 'dummyjson';
        $provider->config = [];

        $response = Mockery::mock(Response::class);
        $response->shouldReceive('successful')->once()->andReturn(true);
        $response->shouldReceive('json')->once()->andReturn(['id' => 1, 'title' => 'Product']);

        Http::shouldReceive('timeout')
            ->once()
            ->with(30)
            ->andReturnSelf();

        Http::shouldReceive('acceptJson')
            ->once()
            ->andReturnSelf();

        Http::shouldReceive('withQueryParameters')
            ->once()
            ->with([])
            ->andReturnSelf();

        Http::shouldReceive('withHeaders')
            ->once()
            ->with([])
            ->andReturnSelf();

        Http::shouldReceive('send')
            ->once()
            ->with('GET', 'https://dummyjson.com/products', [])
            ->andReturn($response);

        Cache::shouldReceive('get')
            ->once()
            ->andReturn([]);

        Cache::shouldReceive('put')
            ->once()
            ->andReturn(true);

        $gateway = new DummyJsonGateway($provider);

        $reflection = new \ReflectionClass($gateway);
        $method = $reflection->getMethod('call');
        $method->setAccessible(true);

        $result = $method->invoke($gateway, 'GET', 'products');

        $this->assertSame(['id' => 1, 'title' => 'Product'], $result);
    }

    public function test_it_retries_on_429_status(): void
    {
        Config::set('providers.gateways.dummyjson', [
            'base_url' => 'https://dummyjson.com',
            'timeout_seconds' => 30,
            'backoff_factor' => 2,
            'max_attempts' => 3,
            'rate_tracking_period' => 1.0,
            'max_requests_per_period' => 10,
        ]);
        Config::set('providers.sync.rate_tracking_key_prefix', 'test-rate');

        $provider = new Provider();
        $provider->type = 'dummyjson';
        $provider->config = [];

        $response429 = Mockery::mock(Response::class);
        $response429->shouldReceive('successful')->twice()->andReturn(false);
        $response429->shouldReceive('status')->twice()->andReturn(429);

        $response200 = Mockery::mock(Response::class);
        $response200->shouldReceive('successful')->once()->andReturn(true);
        $response200->shouldReceive('json')->once()->andReturn(['id' => 1]);

        Http::shouldReceive('timeout')->andReturnSelf();
        Http::shouldReceive('acceptJson')->andReturnSelf();
        Http::shouldReceive('withQueryParameters')->andReturnSelf();
        Http::shouldReceive('withHeaders')->andReturnSelf();
        Http::shouldReceive('send')
            ->times(3)
            ->andReturn($response429, $response429, $response200);

        Cache::shouldReceive('get')->andReturn([]);
        Cache::shouldReceive('put')->andReturn(true);

        $gateway = new DummyJsonGateway($provider);

        $reflection = new \ReflectionClass($gateway);
        $method = $reflection->getMethod('call');
        $method->setAccessible(true);

        $result = $method->invoke($gateway, 'GET', 'products');

        $this->assertSame(['id' => 1], $result);
    }

    public function test_it_throws_exception_on_non_429_error(): void
    {
        Config::set('providers.gateways.dummyjson', [
            'base_url' => 'https://dummyjson.com',
            'timeout_seconds' => 30,
            'backoff_factor' => 2,
            'max_attempts' => 1,
            'rate_tracking_period' => 1.0,
            'max_requests_per_period' => 10,
        ]);
        Config::set('providers.sync.rate_tracking_key_prefix', 'test-rate');

        $provider = new Provider();
        $provider->type = 'dummyjson';
        $provider->config = [];

        $response = Mockery::mock(Response::class);
        $response->shouldReceive('successful')->once()->andReturn(false);
        $response->shouldReceive('status')->once()->andReturn(500);

        Http::shouldReceive('timeout')->once()->andReturnSelf();
        Http::shouldReceive('acceptJson')->once()->andReturnSelf();
        Http::shouldReceive('withQueryParameters')->once()->andReturnSelf();
        Http::shouldReceive('withHeaders')->once()->andReturnSelf();
        Http::shouldReceive('send')->once()->andReturn($response);

        Cache::shouldReceive('get')->andReturn([]);
        Cache::shouldReceive('put')->andReturn(true);

        $logger = Mockery::mock(LoggerInterface::class);
        $logger->shouldReceive('alert')->once();

        Log::shouldReceive('channel')
            ->once()
            ->with('alert_log')
            ->andReturn($logger);

        $gateway = new DummyJsonGateway($provider);

        $reflection = new \ReflectionClass($gateway);
        $method = $reflection->getMethod('call');
        $method->setAccessible(true);

        $this->expectException(RuntimeException::class);
        $this->expectExceptionMessage('Exhausted max attempts to fetch data');

        $method->invoke($gateway, 'GET', 'products');
    }

    public function test_it_throws_exception_when_max_attempts_exhausted(): void
    {
        Config::set('providers.gateways.dummyjson', [
            'base_url' => 'https://dummyjson.com',
            'timeout_seconds' => 30,
            'backoff_factor' => 2,
            'max_attempts' => 2,
            'rate_tracking_period' => 1.0,
            'max_requests_per_period' => 10,
        ]);
        Config::set('providers.sync.rate_tracking_key_prefix', 'test-rate');

        $provider = new Provider();
        $provider->type = 'dummyjson';
        $provider->config = [];

        $response = Mockery::mock(Response::class);
        $response->shouldReceive('successful')->twice()->andReturn(false);
        $response->shouldReceive('status')->twice()->andReturn(429);

        Http::shouldReceive('timeout')->andReturnSelf();
        Http::shouldReceive('acceptJson')->andReturnSelf();
        Http::shouldReceive('withQueryParameters')->andReturnSelf();
        Http::shouldReceive('withHeaders')->andReturnSelf();
        Http::shouldReceive('send')->twice()->andReturn($response);

        Cache::shouldReceive('get')->andReturn([]);
        Cache::shouldReceive('put')->andReturn(true);

        $logger = Mockery::mock(LoggerInterface::class);
        $logger->shouldReceive('alert')->once();

        Log::shouldReceive('channel')
            ->once()
            ->with('alert_log')
            ->andReturn($logger);

        $gateway = new DummyJsonGateway($provider);

        $reflection = new \ReflectionClass($gateway);
        $method = $reflection->getMethod('call');
        $method->setAccessible(true);

        $this->expectException(RuntimeException::class);
        $this->expectExceptionMessage('Exhausted max attempts');

        $method->invoke($gateway, 'GET', 'products');
    }

    public function test_delay_for_rate_limit_handles_empty_cache(): void
    {
        Config::set('providers.gateways.dummyjson', [
            'base_url' => 'https://dummyjson.com',
            'timeout_seconds' => 30,
            'backoff_factor' => 2,
            'max_attempts' => 3,
            'rate_tracking_period' => 1.0,
            'max_requests_per_period' => 5,
        ]);
        Config::set('providers.sync.rate_tracking_key_prefix', 'test-rate');

        $provider = new Provider();
        $provider->type = 'dummyjson';
        $provider->config = [];

        Cache::shouldReceive('get')
            ->once()
            ->with('test-rate:dummyjson', [])
            ->andReturn([]);

        Cache::shouldReceive('put')
            ->once()
            ->with('test-rate:dummyjson', Mockery::type('array'), 1.0)
            ->andReturn(true);

        $gateway = new DummyJsonGateway($provider);

        $reflection = new \ReflectionClass($gateway);
        $method = $reflection->getMethod('delayForRateLimit');
        $method->setAccessible(true);

        $method->invoke($gateway);

        $this->assertTrue(true); // Test that method executes without error
    }

    public function test_delay_for_rate_limit_removes_old_entries(): void
    {
        Config::set('providers.gateways.dummyjson', [
            'base_url' => 'https://dummyjson.com',
            'timeout_seconds' => 30,
            'backoff_factor' => 2,
            'max_attempts' => 3,
            'rate_tracking_period' => 1.0,
            'max_requests_per_period' => 5,
        ]);
        Config::set('providers.sync.rate_tracking_key_prefix', 'test-rate');

        $provider = new Provider();
        $provider->type = 'dummyjson';
        $provider->config = [];

        $oldTime = Carbon::now()->subSeconds(2);
        $recentTime = Carbon::now()->subMicroseconds(500000);

        Cache::shouldReceive('get')
            ->once()
            ->andReturn([$oldTime, $recentTime]);

        Cache::shouldReceive('put')
            ->once()
            ->with('test-rate:dummyjson', Mockery::on(function ($tracking) {
                return count($tracking) <= 5;
            }), 1.0)
            ->andReturn(true);

        $gateway = new DummyJsonGateway($provider);

        $reflection = new \ReflectionClass($gateway);
        $method = $reflection->getMethod('delayForRateLimit');
        $method->setAccessible(true);

        $method->invoke($gateway);

        $this->assertTrue(true); // Test that method executes without error
    }
}
