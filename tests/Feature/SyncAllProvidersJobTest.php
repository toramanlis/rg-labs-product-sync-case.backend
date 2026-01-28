<?php

namespace Tests\Feature;

use App\Jobs\SyncAllProvidersJob;
use App\Jobs\SyncProductsJob;
use App\Models\Provider;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\Queue;
use Tests\TestCase;

class SyncAllProvidersJobTest extends TestCase
{
    use RefreshDatabase;

    public function test_it_dispatches_sync_jobs_for_all_active_providers(): void
    {
        Queue::fake();

        $provider1 = Provider::query()->create([
            'type' => 'dummyjson',
            'name' => 'DummyJSON',
            'config' => ['base_url' => 'https://dummyjson.com', 'timeout_seconds' => 10],
            'is_active' => true,
        ]);

        $provider2 = Provider::query()->create([
            'type' => 'fakestoreapi',
            'name' => 'FakeStore API',
            'config' => ['base_url' => 'https://fakestoreapi.com', 'timeout_seconds' => 10],
            'is_active' => true,
        ]);

        Provider::query()->create([
            'type' => 'dummyjson',
            'name' => 'Inactive Provider',
            'config' => ['base_url' => 'https://dummyjson.com', 'timeout_seconds' => 10],
            'is_active' => false,
        ]);

        $job = new SyncAllProvidersJob();
        $job->handle();

        Queue::assertPushed(SyncProductsJob::class, 2);

        Queue::assertPushed(SyncProductsJob::class, function ($job) use ($provider1) {
            return $job->context->getProvider()->getKey() === $provider1->getKey();
        });

        Queue::assertPushed(SyncProductsJob::class, function ($job) use ($provider2) {
            return $job->context->getProvider()->getKey() === $provider2->getKey();
        });
    }

    public function test_it_dispatches_jobs_with_evenly_spaced_delays(): void
    {
        Queue::fake();

        Config::set('providers.sync.master_job_period_minutes', 5);

        $provider1 = Provider::query()->create([
            'type' => 'dummyjson',
            'name' => 'DummyJSON',
            'config' => ['base_url' => 'https://dummyjson.com', 'timeout_seconds' => 10],
            'is_active' => true,
        ]);

        $provider2 = Provider::query()->create([
            'type' => 'fakestoreapi',
            'name' => 'FakeStore API',
            'config' => ['base_url' => 'https://fakestoreapi.com', 'timeout_seconds' => 10],
            'is_active' => true,
        ]);

        $job = new SyncAllProvidersJob();
        $job->handle();

        // With 2 providers and 5 minute period, delay should be 150 seconds (2.5 minutes) between jobs
        $expectedDelay1 = 0; // First job starts immediately
        $expectedDelay2 = 150; // Second job delayed by 150 seconds

        Queue::assertPushed(SyncProductsJob::class, function ($job) use ($provider1, $expectedDelay1) {
            if ($job->context->getProvider()->getKey() !== $provider1->getKey()) {
                return false;
            }

            // Check that the job is scheduled with the correct delay (in seconds)
            $delay = is_int($job->delay) ? $job->delay : ($job->delay?->getTimestamp() - now()->getTimestamp());
            return abs($delay - $expectedDelay1) < 2; // Allow 2 second tolerance
        });

        Queue::assertPushed(SyncProductsJob::class, function ($job) use ($provider2, $expectedDelay2) {
            if ($job->context->getProvider()->getKey() !== $provider2->getKey()) {
                return false;
            }

            // Check that the job is scheduled with the correct delay (in seconds)
            $delay = is_int($job->delay) ? $job->delay : ($job->delay?->getTimestamp() - now()->getTimestamp());
            return abs($delay - $expectedDelay2) < 2; // Allow 2 second tolerance
        });
    }

    public function test_it_does_nothing_when_no_active_providers(): void
    {
        Queue::fake();

        Provider::query()->create([
            'type' => 'dummyjson',
            'name' => 'Inactive Provider',
            'config' => ['base_url' => 'https://dummyjson.com', 'timeout_seconds' => 10],
            'is_active' => false,
        ]);

        $job = new SyncAllProvidersJob();
        $job->handle();

        Queue::assertNothingPushed();
    }
}
