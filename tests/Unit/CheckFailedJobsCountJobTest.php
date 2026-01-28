<?php

namespace Tests\Unit;

use App\Enums\AlertType;
use App\Jobs\CheckFailedJobsCountJob;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Mockery;
use Psr\Log\LoggerInterface;
use Tests\TestCase;

class CheckFailedJobsCountJobTest extends TestCase
{
    use RefreshDatabase;

    public function test_it_logs_when_failed_jobs_count_exceeds_threshold(): void
    {
        Config::set('providers.sync.alert_failed_jobs_threshold', 10);

        // Create 11 failed jobs
        for ($i = 0; $i < 11; $i++) {
            DB::table('failed_jobs')->insert([
                'uuid' => \Illuminate\Support\Str::uuid()->toString(),
                'connection' => 'database',
                'queue' => 'default',
                'payload' => json_encode(['displayName' => 'App\\Jobs\\TestJob']),
                'exception' => json_encode(['message' => 'Test exception']),
                'failed_at' => now(),
            ]);
        }

        $logger = Mockery::mock(LoggerInterface::class);
        $logger->shouldReceive('alert')
            ->once()
            ->with('Failed jobs count exceeded threshold', Mockery::on(function (array $context): bool {
                return isset($context['alert_type'])
                    && $context['alert_type'] === AlertType::ExcessiveFailedJobs->value
                    && isset($context['failed_jobs_count'])
                    && $context['failed_jobs_count'] === 11
                    && isset($context['threshold'])
                    && $context['threshold'] === 10;
            }));

        Log::shouldReceive('channel')
            ->once()
            ->with('alert_log')
            ->andReturn($logger);

        $job = new CheckFailedJobsCountJob();
        $job->handle();

        $this->addToAssertionCount(1);
    }

    public function test_it_does_not_log_when_failed_jobs_count_is_below_threshold(): void
    {
        Config::set('providers.sync.alert_failed_jobs_threshold', 10);

        // Create 9 failed jobs (below threshold)
        for ($i = 0; $i < 9; $i++) {
            DB::table('failed_jobs')->insert([
                'uuid' => \Illuminate\Support\Str::uuid()->toString(),
                'connection' => 'database',
                'queue' => 'default',
                'payload' => json_encode(['displayName' => 'App\\Jobs\\TestJob']),
                'exception' => json_encode(['message' => 'Test exception']),
                'failed_at' => now(),
            ]);
        }

        $logger = Mockery::mock(LoggerInterface::class);
        $logger->shouldNotReceive('alert');

        Log::shouldReceive('channel')
            ->once()
            ->with('alert_log')
            ->andReturn($logger);

        $job = new CheckFailedJobsCountJob();
        $job->handle();

        $this->addToAssertionCount(1);
    }

    public function test_it_does_not_log_when_failed_jobs_count_equals_threshold(): void
    {
        Config::set('providers.sync.alert_failed_jobs_threshold', 10);

        // Create exactly 10 failed jobs (equals threshold)
        for ($i = 0; $i < 10; $i++) {
            DB::table('failed_jobs')->insert([
                'uuid' => \Illuminate\Support\Str::uuid()->toString(),
                'connection' => 'database',
                'queue' => 'default',
                'payload' => json_encode(['displayName' => 'App\\Jobs\\TestJob']),
                'exception' => json_encode(['message' => 'Test exception']),
                'failed_at' => now(),
            ]);
        }

        $logger = Mockery::mock(LoggerInterface::class);
        $logger->shouldNotReceive('alert');

        Log::shouldReceive('channel')
            ->once()
            ->with('alert_log')
            ->andReturn($logger);

        $job = new CheckFailedJobsCountJob();
        $job->handle();

        $this->addToAssertionCount(1);
    }
}
