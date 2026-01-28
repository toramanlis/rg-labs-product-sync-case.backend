<?php

namespace Tests\Feature;

use App\Models\Provider;
use App\Services\Providers\Gateways\DummyJsonGateway;
use Illuminate\Support\Facades\App;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class DummyJsonGatewayTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        Cache::flush();
        Config::set('providers.sync.rate_tracking_key_prefix', 'test-rate-tracking');
    }

    public function test_it_fetches_products(): void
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

        $provider = new Provider();
        $provider->type = 'dummyjson';
        $provider->name = 'DummyJSON';
        $provider->config = [
            'base_url' => 'https://dummyjson.com',
            'timeout_seconds' => 10,
        ];
        $provider->is_active = true;

        $gateway = App::make(DummyJsonGateway::class, ['provider' => $provider]);

        $products = $gateway->fetchProducts();

        $this->assertCount(1, $products);
        $this->assertSame(1, $products[0]['id']);
    }

    public function test_it_respects_rate_limit_max_requests_per_period(): void
    {
        Http::fake([
            'https://dummyjson.com/*' => Http::response([
                'products' => [
                    ['id' => 1, 'title' => 'Phone', 'price' => 99.95, 'stock' => 12, 'description' => 'Nice phone'],
                ],
            ], 200),
        ]);

        $provider = new Provider();
        $provider->type = 'dummyjson';
        $provider->name = 'DummyJSON';
        $provider->config = [
            'base_url' => 'https://dummyjson.com',
            'timeout_seconds' => 10,
            'rate_tracking_period' => 1.0, // 1 second - minimum for reliable cache TTL
            'max_requests_per_period' => 3,
        ];
        $provider->is_active = true;

        $gateway = App::make(DummyJsonGateway::class, ['provider' => $provider]);

        // Make 3 requests quickly - should all succeed without delay
        $startTime = microtime(true);
        $gateway->fetchProducts();
        $gateway->fetchProducts();
        $gateway->fetchProducts();
        $elapsed = microtime(true) - $startTime;

        // Should be fast (no significant delay)
        $this->assertLessThan(0.1, $elapsed);

        // Verify cache has 3 entries
        $rateTrackingKey = Config::get('providers.sync.rate_tracking_key_prefix') . ':dummyjson';
        $rateTracking = Cache::get($rateTrackingKey, []);
        $this->assertCount(3, $rateTracking);
    }

    public function test_it_delays_when_rate_limit_is_reached(): void
    {
        Http::fake([
            'https://dummyjson.com/*' => Http::response([
                'products' => [
                    ['id' => 1, 'title' => 'Phone', 'price' => 99.95, 'stock' => 12, 'description' => 'Nice phone'],
                ],
            ], 200),
        ]);

        $provider = new Provider();
        $provider->type = 'dummyjson';
        $provider->name = 'DummyJSON';
        $provider->config = [
            'base_url' => 'https://dummyjson.com',
            'timeout_seconds' => 10,
            'rate_tracking_period' => 0.05, // 50ms
            'max_requests_per_period' => 2,
        ];
        $provider->is_active = true;

        $gateway = App::make(DummyJsonGateway::class, ['provider' => $provider]);

        // Make 2 requests to fill the limit
        $gateway->fetchProducts();
        $gateway->fetchProducts();

        // Third request should be delayed
        $startTime = microtime(true);
        $gateway->fetchProducts();
        $elapsed = microtime(true) - $startTime;

        // Should have delayed (at least some microseconds)
        // The delay should be close to the period minus time since oldest request
        // Since requests are made quickly, the delay should be close to the full period (50ms)
        $this->assertGreaterThan(0.001, $elapsed); // At least 1ms
        $this->assertLessThan(0.1, $elapsed); // Less than 100ms
    }

    public function test_it_removes_old_entries_after_period_expires(): void
    {
        Http::fake([
            'https://dummyjson.com/*' => Http::response([
                'products' => [
                    ['id' => 1, 'title' => 'Phone', 'price' => 99.95, 'stock' => 12, 'description' => 'Nice phone'],
                ],
            ], 200),
        ]);

        $provider = new Provider();
        $provider->type = 'dummyjson';
        $provider->name = 'DummyJSON';
        $provider->config = [
            'base_url' => 'https://dummyjson.com',
            'timeout_seconds' => 10,
            'rate_tracking_period' => 1.0, // 1 second - minimum for reliable cache TTL
            'max_requests_per_period' => 5,
        ];
        $provider->is_active = true;

        $gateway = App::make(DummyJsonGateway::class, ['provider' => $provider]);

        $rateTrackingKey = Config::get('providers.sync.rate_tracking_key_prefix') . ':dummyjson';

        // Make 3 requests quickly
        $gateway->fetchProducts();
        $gateway->fetchProducts();
        $gateway->fetchProducts();

        // Verify cache has 3 entries immediately
        $rateTracking = Cache::get($rateTrackingKey, []);
        $this->assertCount(3, $rateTracking);

        // Wait past the period for entries to expire
        usleep(1100000); // 1.1 seconds - slightly more than the 1 second period

        // Make another request - old entries should be cleaned up
        $gateway->fetchProducts();

        // Should only have 1 entry now (the new one, old ones expired)
        $rateTracking = Cache::get($rateTrackingKey, []);
        $this->assertCount(1, $rateTracking);
    }

    public function test_it_handles_config_change_reducing_max_requests(): void
    {
        Http::fake([
            'https://dummyjson.com/*' => Http::response([
                'products' => [
                    ['id' => 1, 'title' => 'Phone', 'price' => 99.95, 'stock' => 12, 'description' => 'Nice phone'],
                ],
            ], 200),
        ]);

        $provider = new Provider();
        $provider->type = 'dummyjson';
        $provider->name = 'DummyJSON';
        $provider->config = [
            'base_url' => 'https://dummyjson.com',
            'timeout_seconds' => 10,
            'rate_tracking_period' => 1.0, // 1 second - minimum for reliable cache TTL
            'max_requests_per_period' => 10, // Start with 10
        ];
        $provider->is_active = true;

        $gateway = App::make(DummyJsonGateway::class, ['provider' => $provider]);

        // Make 10 requests to fill the limit
        for ($i = 0; $i < 10; $i++) {
            $gateway->fetchProducts();
        }

        $rateTrackingKey = Config::get('providers.sync.rate_tracking_key_prefix') . ':dummyjson';
        $this->assertCount(10, Cache::get($rateTrackingKey, []));

        // Change config to reduce max to 5
        $config = $provider->config;
        $config['max_requests_per_period'] = 5;
        $provider->config = $config;

        // Create new gateway instance with new config
        $gateway = App::make(DummyJsonGateway::class, ['provider' => $provider]);

        // Make another request - should remove excess entries, keeping most recent 5
        $gateway->fetchProducts();

        $rateTracking = Cache::get($rateTrackingKey, []);
        // Should have 5 entries (4 old + 1 new, or 5 old if timing allows)
        $this->assertLessThanOrEqual(5, count($rateTracking));
        $this->assertGreaterThanOrEqual(4, count($rateTracking));
    }

    public function test_it_tracks_requests_in_cache(): void
    {
        Http::fake([
            'https://dummyjson.com/*' => Http::response([
                'products' => [
                    ['id' => 1, 'title' => 'Phone', 'price' => 99.95, 'stock' => 12, 'description' => 'Nice phone'],
                ],
            ], 200),
        ]);

        $provider = new Provider();
        $provider->type = 'dummyjson';
        $provider->name = 'DummyJSON';
        $provider->config = [
            'base_url' => 'https://dummyjson.com',
            'timeout_seconds' => 10,
            'rate_tracking_period' => 1.0, // 1 second - minimum for reliable cache TTL
            'max_requests_per_period' => 5,
        ];
        $provider->is_active = true;

        $gateway = App::make(DummyJsonGateway::class, ['provider' => $provider]);

        $rateTrackingKey = Config::get('providers.sync.rate_tracking_key_prefix') . ':dummyjson';

        // Before any requests, cache should be empty
        $this->assertEmpty(Cache::get($rateTrackingKey, []));

        // Make a request
        $gateway->fetchProducts();

        // Cache should have 1 entry
        $rateTracking = Cache::get($rateTrackingKey, []);
        $this->assertCount(1, $rateTracking);
        $this->assertInstanceOf(\Illuminate\Support\Carbon::class, $rateTracking[0]);
    }
}
