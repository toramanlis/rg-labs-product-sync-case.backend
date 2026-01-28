<?php

namespace Tests\Unit;

use App\Enums\AlertType;
use App\Enums\JobStatus;
use App\Enums\JobType;
use App\Jobs\CheckRecentSyncFailuresJob;
use App\Models\Provider;
use App\Models\SyncLog;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\Log;
use Mockery;
use Psr\Log\LoggerInterface;
use Tests\TestCase;

class CheckRecentSyncFailuresJobTest extends TestCase
{
    use RefreshDatabase;

    public function test_it_checks_each_provider_and_logs_for_each_that_meets_threshold(): void
    {
        $providerA = Provider::query()->create([
            'type' => 'dummyjson',
            'name' => 'Provider A',
            'config' => [
                'sync' => [
                    'alert_failure_threshold' => 3,
                ],
            ],
            'is_active' => true,
        ]);

        $providerB = Provider::query()->create([
            'type' => 'dummyjson',
            'name' => 'Provider B',
            'config' => [
                'sync' => [
                    'alert_failure_threshold' => 2,
                ],
            ],
            'is_active' => true,
        ]);

        SyncLog::query()->create([
            'sync_key' => '11111111-1111-1111-1111-111111111111',
            'provider_id' => $providerA->getKey(),
            'job_type' => JobType::Bulk,
            'job_status' => JobStatus::Failed,
            'log_level' => 'Error',
            'started_at' => now()->subMinutes(3),
        ]);

        SyncLog::query()->create([
            'sync_key' => '22222222-2222-2222-2222-222222222222',
            'provider_id' => $providerA->getKey(),
            'job_type' => JobType::Bulk,
            'job_status' => JobStatus::Failed,
            'log_level' => 'Error',
            'started_at' => now()->subMinutes(2),
        ]);

        SyncLog::query()->create([
            'sync_key' => 'aaaaaaaa-aaaa-aaaa-aaaa-aaaaaaaaaaaa',
            'provider_id' => $providerB->getKey(),
            'job_type' => JobType::Bulk,
            'job_status' => JobStatus::Failed,
            'log_level' => 'Error',
            'started_at' => now()->subMinutes(30),
        ]);

        SyncLog::query()->create([
            'sync_key' => 'bbbbbbbb-bbbb-bbbb-bbbb-bbbbbbbbbbbb',
            'provider_id' => $providerB->getKey(),
            'job_type' => JobType::Bulk,
            'job_status' => JobStatus::Failed,
            'log_level' => 'Error',
            'started_at' => now()->subMinutes(20),
        ]);

        $providerIdsLogged = [];

        $logger = Mockery::mock(LoggerInterface::class);
        $logger->shouldReceive('alert')
            ->once()
            ->withArgs(function (string $message, array $context) use (&$providerIdsLogged): bool {
                $providerIdsLogged[] = $context['provider_id'] ?? null;
                return $message === 'Consecutive sync failures detected'
                    && isset($context['alert_type'])
                    && $context['alert_type'] === AlertType::ConsecutiveFailures->value;
            });

        Log::shouldReceive('channel')
            ->once()
            ->with('alert_log')
            ->andReturn($logger);

        $job = new CheckRecentSyncFailuresJob();
        $job->handle(app()->make(\App\Repositories\SyncLogRepository::class));

        sort($providerIdsLogged);
        $this->assertSame([$providerB->getKey()], $providerIdsLogged);
    }
}

