<?php

namespace Tests\Feature;

use App\Enums\JobStatus;
use App\Enums\JobType;
use App\Jobs\SyncProductsJob;
use App\Models\Product;
use App\Models\Provider;
use App\Models\SyncLog;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Queue;
use InvalidArgumentException;
use RuntimeException;
use Tests\TestCase;

class SyncProductsJobTest extends TestCase
{
    use RefreshDatabase;

    public function test_it_synchronizes_products_for_active_provider(): void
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
                    [
                        'id' => 2,
                        'title' => 'Laptop',
                        'price' => 999.99,
                        'stock' => 3,
                        'description' => 'Nice laptop',
                    ],
                ],
            ], 200),
        ]);

        $provider = Provider::query()->create([
            'type' => 'dummyjson',
            'name' => 'DummyJSON',
            'config' => [
                'base_url' => 'https://dummyjson.com',
                'timeout_seconds' => 10,
            ],
            'is_active' => true,
        ]);

        Carbon::setTestNow('2026-01-25 10:00:00');

        $job = new SyncProductsJob($provider->getKey());
        $job->handle();

        $this->assertSame(2, Product::query()->count());
        $this->assertSame(2, Product::query()->where('provider_id', $provider->getKey())->count());

        $p1 = Product::query()->where('provider_id', $provider->getKey())->where('external_id', '1')->firstOrFail();
        $this->assertSame('Phone', $p1->name);
        $this->assertSame(99.95, (float) $p1->price);
        $this->assertSame(12, $p1->stock);

        $p2 = Product::query()->where('provider_id', $provider->getKey())->where('external_id', '2')->firstOrFail();
        $this->assertSame('Laptop', $p2->name);
        $this->assertSame(999.99, (float) $p2->price);
        $this->assertSame(3, $p2->stock);
    }

    public function test_it_skips_inactive_providers(): void
    {
        $provider = Provider::query()->create([
            'type' => 'dummyjson',
            'name' => 'DummyJSON',
            'config' => [
                'base_url' => 'https://dummyjson.com',
                'timeout_seconds' => 10,
            ],
            'is_active' => false,
        ]);

        $this->expectException(InvalidArgumentException::class);
        new SyncProductsJob($provider->getKey());

        $this->assertSame(0, Product::query()->count());
        Http::assertNothingSent();
    }

    public function test_it_creates_sync_logs_with_bulk_job_type(): void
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

        $provider = Provider::query()->create([
            'type' => 'dummyjson',
            'name' => 'DummyJSON',
            'config' => [
                'base_url' => 'https://dummyjson.com',
                'timeout_seconds' => 10,
            ],
            'is_active' => true,
        ]);

        Carbon::setTestNow('2026-01-25 10:00:00');

        $job = new SyncProductsJob($provider->getKey());
        $job->handle();

        $logs = SyncLog::query()->where('provider_id', $provider->getKey())->get();
        $this->assertCount(2, $logs);

        $startedLog = $logs->first(fn (SyncLog $log) => $log->job_status === JobStatus::Running);
        $this->assertNotNull($startedLog);
        /** @var SyncLog $startedLog */
        $this->assertSame(JobType::Bulk, $startedLog->job_type);
        $this->assertNotNull($startedLog->started_at);

        $completedLog = $logs->first(fn (SyncLog $log) => $log->job_status === JobStatus::Completed);
        $this->assertNotNull($completedLog);
        /** @var SyncLog $completedLog */
        $this->assertSame(JobType::Bulk, $completedLog->job_type);
        $this->assertNotNull($completedLog->completed_at);
        $this->assertSame(1, $completedLog->products()->count());
    }

    public function test_it_can_be_dispatched_to_queue(): void
    {
        Queue::fake();

        $provider = Provider::query()->create([
            'type' => 'dummyjson',
            'name' => 'DummyJSON',
            'config' => [
                'base_url' => 'https://dummyjson.com',
                'timeout_seconds' => 10,
            ],
            'is_active' => true,
        ]);

        SyncProductsJob::dispatch($provider->getKey());

        Queue::assertPushed(SyncProductsJob::class, function ($job) use ($provider) {
            return $job->context->getProvider()->getKey() === $provider->getKey();
        });
    }

    public function test_it_handles_rate_limiting_with_backoff(): void
    {
        $attempts = 0;
        Http::fake(function ($request) use (&$attempts) {
            $attempts++;
            if ($attempts < 3) {
                return Http::response([], 429);
            }

            return Http::response([
                'products' => [
                    [
                        'id' => 1,
                        'title' => 'Phone',
                        'price' => 99.95,
                        'stock' => 12,
                        'description' => 'Nice phone',
                    ],
                ],
            ], 200);
        });

        $provider = Provider::query()->create([
            'type' => 'dummyjson',
            'name' => 'DummyJSON',
            'config' => [
                'base_url' => 'https://dummyjson.com',
                'timeout_seconds' => 10,
                'backoff_factor' => 1.1, // Small backoff for faster tests
                'max_attempts' => 5,
            ],
            'is_active' => true,
        ]);

        $job = new SyncProductsJob($provider->getKey());
        $job->handle();

        $this->assertSame(3, $attempts);
        $this->assertSame(1, Product::query()->count());
    }

    public function test_it_throws_exception_when_max_attempts_exhausted(): void
    {
        Http::fake([
            'https://dummyjson.com/*' => Http::response([], 429),
        ]);

        $provider = Provider::query()->create([
            'type' => 'dummyjson',
            'name' => 'DummyJSON',
            'config' => [
                'base_url' => 'https://dummyjson.com',
                'timeout_seconds' => 10,
                'backoff_factor' => 1.1, // Small backoff for faster tests
                'max_attempts' => 3,
            ],
            'is_active' => true,
        ]);

        $job = new SyncProductsJob($provider->getKey());

        $this->expectException(RuntimeException::class);
        $this->expectExceptionMessage('Exhausted max attempts to fetch data');

        $job->handle();
    }

    public function test_it_logs_failed_event_when_max_attempts_exhausted(): void
    {
        Http::fake([
            'https://dummyjson.com/*' => Http::response([], 429),
        ]);

        $provider = Provider::query()->create([
            'type' => 'dummyjson',
            'name' => 'DummyJSON',
            'config' => [
                'base_url' => 'https://dummyjson.com',
                'timeout_seconds' => 10,
                'backoff_factor' => 1.1, // Small backoff for faster tests
                'max_attempts' => 2,
            ],
            'is_active' => true,
        ]);

        Carbon::setTestNow('2026-01-25 10:00:00');

        $job = new SyncProductsJob($provider->getKey());

        try {
            $job->handle();
            $this->fail('Expected exception was not thrown');
        } catch (RuntimeException $e) {
            // Expected
        }

        $logs = SyncLog::query()->where('provider_id', $provider->getKey())->get();
        $this->assertCount(2, $logs);

        $startedLog = $logs->first(fn (SyncLog $log) => $log->job_status === JobStatus::Running);
        $this->assertNotNull($startedLog);

        $failedLog = $logs->first(fn (SyncLog $log) => $log->job_status === JobStatus::Failed);
        $this->assertNotNull($failedLog);
        $this->assertSame(JobType::Bulk, $failedLog->job_type);
        $this->assertNotNull($failedLog->completed_at);
        $this->assertNotNull($failedLog->error_message);
        $this->assertStringContainsString('Failed to fetch products', $failedLog->error_message);
    }

    public function test_it_configures_middleware_without_overlapping(): void
    {
        Config::set('providers.sync.job_overlap_key_prefix', 'test-prefix');
        Config::set('providers.sync.job_overlap_ttl', 300);
        Config::set('providers.sync.job_overlap_dont_release', false);

        $provider = Provider::query()->create([
            'type' => 'dummyjson',
            'name' => 'DummyJSON',
            'config' => [
                'base_url' => 'https://dummyjson.com',
                'timeout_seconds' => 10,
            ],
            'is_active' => true,
        ]);

        $job = new SyncProductsJob($provider->getKey());
        $middleware = $job->middleware();

        $this->assertCount(1, $middleware);
        $this->assertInstanceOf(\Illuminate\Queue\Middleware\WithoutOverlapping::class, $middleware[0]);
    }

    public function test_it_handles_non_429_errors_after_exhausting_attempts(): void
    {
        Http::fake([
            'https://dummyjson.com/*' => Http::response([], 500),
        ]);

        $provider = Provider::query()->create([
            'type' => 'dummyjson',
            'name' => 'DummyJSON',
            'config' => [
                'base_url' => 'https://dummyjson.com',
                'timeout_seconds' => 10,
                'max_attempts' => 5,
            ],
            'is_active' => true,
        ]);

        $job = new SyncProductsJob($provider->getKey());

        $this->expectException(RuntimeException::class);
        $this->expectExceptionMessage('Exhausted max attempts to fetch data');

        $job->handle();
    }
}
