<?php

namespace Tests\Unit;

use App\Jobs\CheckPendingSyncJobsJob;
use App\Jobs\SyncProductsJob;
use App\Models\Provider;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\Redis;
use Mockery;
use Psr\Log\LoggerInterface;
use Tests\TestCase;

class CheckPendingSyncJobsJobTest extends TestCase
{
    use RefreshDatabase;

    public function test_it_logs_when_pending_sync_jobs_count_exceeds_threshold(): void
    {
        Config::set('providers.sync.alert_pending_jobs_threshold', 10);
        Config::set('queue.connections.redis.queue', 'default');
        Config::set('queue.connections.redis.prefix', '');

        $provider = Provider::query()->create([
            'type' => 'dummyjson',
            'name' => 'DummyJSON',
            'config' => [],
            'is_active' => true,
        ]);

        // Mock Redis to return 11 sync jobs
        $mockJobs = [];
        for ($i = 0; $i < 11; $i++) {
            $mockJobs[] = json_encode([
                'displayName' => 'App\\Jobs\\SyncProductsJob',
                'job' => 'Illuminate\\Queue\\CallQueuedHandler@call',
                'data' => ['commandName' => 'App\\Jobs\\SyncProductsJob'],
            ]);
        }

        Redis::shouldReceive('exists')
            ->once()
            ->with('queues:default')
            ->andReturn(true);

        Redis::shouldReceive('lrange')
            ->once()
            ->with('queues:default', 0, -1)
            ->andReturn($mockJobs);

        $logger = Mockery::mock(LoggerInterface::class);
        $logger->shouldReceive('alert')
            ->once()
            ->with('Pending sync jobs count exceeded threshold', Mockery::on(function (array $context): bool {
                return isset($context['alert_type'])
                    && $context['alert_type'] === \App\Enums\AlertType::ExcessivePendingJobs->value
                    && isset($context['pending_jobs_count'])
                    && $context['pending_jobs_count'] === 11
                    && isset($context['threshold'])
                    && $context['threshold'] === 10;
            }));

        Log::shouldReceive('channel')
            ->once()
            ->with('alert_log')
            ->andReturn($logger);

        $job = new CheckPendingSyncJobsJob();
        $job->handle();

        $this->addToAssertionCount(1);
    }

    public function test_it_does_not_log_when_pending_jobs_count_is_below_threshold(): void
    {
        Config::set('providers.sync.alert_pending_jobs_threshold', 10);
        Config::set('queue.connections.redis.queue', 'default');
        Config::set('queue.connections.redis.prefix', '');

        // Mock Redis to return 9 sync jobs (below threshold)
        $mockJobs = [];
        for ($i = 0; $i < 9; $i++) {
            $mockJobs[] = json_encode([
                'displayName' => 'App\\Jobs\\SyncProductsJob',
                'job' => 'Illuminate\\Queue\\CallQueuedHandler@call',
                'data' => ['commandName' => 'App\\Jobs\\SyncProductsJob'],
            ]);
        }

        Redis::shouldReceive('exists')
            ->once()
            ->with('queues:default')
            ->andReturn(true);

        Redis::shouldReceive('lrange')
            ->once()
            ->with('queues:default', 0, -1)
            ->andReturn($mockJobs);

        $logger = Mockery::mock(LoggerInterface::class);
        $logger->shouldNotReceive('alert');

        Log::shouldReceive('channel')
            ->once()
            ->with('alert_log')
            ->andReturn($logger);

        $job = new CheckPendingSyncJobsJob();
        $job->handle();

        $this->addToAssertionCount(1);
    }

    public function test_it_does_not_log_when_pending_jobs_count_equals_threshold(): void
    {
        Config::set('providers.sync.alert_pending_jobs_threshold', 10);
        Config::set('queue.connections.redis.queue', 'default');
        Config::set('queue.connections.redis.prefix', '');

        // Mock Redis to return exactly 10 sync jobs (equals threshold)
        $mockJobs = [];
        for ($i = 0; $i < 10; $i++) {
            $mockJobs[] = json_encode([
                'displayName' => 'App\\Jobs\\SyncProductsJob',
                'job' => 'Illuminate\\Queue\\CallQueuedHandler@call',
                'data' => ['commandName' => 'App\\Jobs\\SyncProductsJob'],
            ]);
        }

        Redis::shouldReceive('exists')
            ->once()
            ->with('queues:default')
            ->andReturn(true);

        Redis::shouldReceive('lrange')
            ->once()
            ->with('queues:default', 0, -1)
            ->andReturn($mockJobs);

        $logger = Mockery::mock(LoggerInterface::class);
        $logger->shouldNotReceive('alert');

        Log::shouldReceive('channel')
            ->once()
            ->with('alert_log')
            ->andReturn($logger);

        $job = new CheckPendingSyncJobsJob();
        $job->handle();

        $this->addToAssertionCount(1);
    }
}
