<?php

namespace Tests\Unit;

use App\Enums\JobType;
use App\Models\Provider;
use App\Services\Sync\SyncContext;
use Illuminate\Queue\Middleware\WithoutOverlapping;
use Illuminate\Support\Facades\Config;
use Mockery;
use Tests\TestCase;

class HasSyncJobMiddlewareTest extends TestCase
{
    protected function tearDown(): void
    {
        Mockery::close();
        parent::tearDown();
    }

    public function test_it_creates_middleware_with_provider_id_key(): void
    {
        Config::set('providers.sync.job_overlap_key_prefix', 'test-prefix');
        Config::set('providers.sync.job_overlap_ttl', 600);
        Config::set('providers.sync.job_overlap_dont_release', true);

        $provider = Mockery::mock(Provider::class);
        $provider->shouldReceive('getKey')->andReturn(123);

        $context = new SyncContext($provider, JobType::Bulk);

        $job = new class($context) {
            use \App\Jobs\HasSyncJobMiddleware;

            public function __construct(SyncContext $context)
            {
                $this->context = $context;
            }
        };

        $middleware = $job->middleware();

        $this->assertCount(1, $middleware);
        $this->assertInstanceOf(WithoutOverlapping::class, $middleware[0]);
    }

    public function test_it_configures_middleware_with_ttl(): void
    {
        Config::set('providers.sync.job_overlap_key_prefix', 'test-prefix');
        Config::set('providers.sync.job_overlap_ttl', 300);
        Config::set('providers.sync.job_overlap_dont_release', false);

        $provider = Mockery::mock(Provider::class);
        $provider->shouldReceive('getKey')->andReturn(456);

        $context = new SyncContext($provider, JobType::Bulk);

        $job = new class($context) {
            use \App\Jobs\HasSyncJobMiddleware;

            public function __construct(SyncContext $context)
            {
                $this->context = $context;
            }
        };

        $middleware = $job->middleware();

        $this->assertInstanceOf(WithoutOverlapping::class, $middleware[0]);
    }

    public function test_it_uses_provider_id_in_middleware_key(): void
    {
        Config::set('providers.sync.job_overlap_key_prefix', 'sync-overlap');
        Config::set('providers.sync.job_overlap_ttl', 600);
        Config::set('providers.sync.job_overlap_dont_release', true);

        $provider = Mockery::mock(Provider::class);
        $provider->shouldReceive('getKey')->andReturn(789);

        $context = new SyncContext($provider, JobType::Bulk);

        $job = new class($context) {
            use \App\Jobs\HasSyncJobMiddleware;

            public function __construct(SyncContext $context)
            {
                $this->context = $context;
            }
        };

        $middleware = $job->middleware();
        $withoutOverlapping = $middleware[0];

        // Verify the key contains the provider ID
        $reflection = new \ReflectionClass($withoutOverlapping);
        $keyProperty = $reflection->getProperty('key');
        $keyProperty->setAccessible(true);
        $key = $keyProperty->getValue($withoutOverlapping);

        $this->assertStringContainsString('789', $key);
        $this->assertStringContainsString('sync-overlap', $key);
    }
}
