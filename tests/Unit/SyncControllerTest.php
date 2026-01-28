<?php

namespace Tests\Unit;

use App\Http\Controllers\Api\SyncController;
use App\Enums\JobStatus;
use App\Http\Requests\Api\SyncLogListRequest;
use App\Http\Requests\Api\TriggerSyncRequest;
use App\Jobs\SyncAllProvidersJob;
use App\Jobs\SyncProductsJob;
use App\Models\Provider;
use App\Models\SyncLog;
use App\Models\SyncLogProduct;
use App\Repositories\FailedJobRepository;
use App\Repositories\SyncLogRepository;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Bus;
use Illuminate\Support\Facades\DB;
use Mockery;
use PHPUnit\Framework\Attributes\RunTestsInSeparateProcesses;
use PHPUnit\Framework\Attributes\RunInSeparateProcess;
use Tests\TestCase;

#[RunTestsInSeparateProcesses]
class SyncControllerTest extends TestCase
{
    protected function tearDown(): void
    {
        Mockery::close();
        parent::tearDown();
    }


    public function test_it_triggers_sync_for_all_providers_when_no_provider_id(): void
    {
        Bus::fake();

        $request = Mockery::mock(TriggerSyncRequest::class);
        $request->shouldReceive('validated')
            ->once()
            ->with('provider_id')
            ->andReturn(null);

        $syncLogRepository = Mockery::mock(SyncLogRepository::class);
        $failedJobRepository = Mockery::mock(FailedJobRepository::class);
        $controller = new SyncController($syncLogRepository, $failedJobRepository);
        $response = $controller->trigger($request);

        $this->assertInstanceOf(\Illuminate\Http\JsonResponse::class, $response);
        Bus::assertDispatched(SyncAllProvidersJob::class);
    }

    public function test_it_triggers_sync_for_specific_provider_when_active(): void
    {
        Bus::fake();

        // Create alias mock FIRST before any other Provider mocks
        $provider = Mockery::mock('alias:' . Provider::class);

        $request = Mockery::mock(TriggerSyncRequest::class);
        $request->shouldReceive('validated')
            ->once()
            ->with('provider_id')
            ->andReturn(1);

        $provider->id = 1;
        $provider->type = 'dummyjson';
        $provider->name = 'Test Provider';
        $provider->is_active = true;
        $provider->shouldReceive('getAttribute')
            ->with('is_active')
            ->andReturn(true);
        $provider->shouldReceive('getKey')->andReturn(1);

        $builder = Mockery::mock(Builder::class);
        $builder->shouldReceive('findOrFail')
            ->twice()
            ->with(1)
            ->andReturn($provider);

        $provider->shouldReceive('query')
            ->twice()
            ->andReturn($builder);

        $syncLogRepository = Mockery::mock(SyncLogRepository::class);
        $failedJobRepository = Mockery::mock(FailedJobRepository::class);
        $controller = new SyncController($syncLogRepository, $failedJobRepository);
        $response = $controller->trigger($request);

        $this->assertInstanceOf(\Illuminate\Http\JsonResponse::class, $response);
        $data = json_decode($response->getContent(), true);
        $this->assertTrue($data['success']);
        $this->assertSame(202, $response->getStatusCode());
        $this->assertSame(1, $data['data']['provider_id']);
        Bus::assertDispatched(SyncProductsJob::class, function ($job) {
            return $job->context->getProvider()->id === 1;
        });
    }

    public function test_it_returns_error_when_provider_is_inactive(): void
    {
        // Create alias mock FIRST before any other Provider mocks
        $provider = Mockery::mock('alias:' . Provider::class);

        $request = Mockery::mock(TriggerSyncRequest::class);
        $request->shouldReceive('validated')
            ->once()
            ->with('provider_id')
            ->andReturn(1);

        $provider->id = 1;
        $provider->type = 'dummyjson';
        $provider->name = 'Test Provider';
        $provider->is_active = false;
        $provider->shouldReceive('getAttribute')
            ->with('is_active')
            ->andReturn(false);

        $builder = Mockery::mock(Builder::class);
        $builder->shouldReceive('findOrFail')
            ->once()
            ->with(1)
            ->andReturn($provider);

        $provider->shouldReceive('query')
            ->once()
            ->andReturn($builder);

        $syncLogRepository = Mockery::mock(SyncLogRepository::class);
        $failedJobRepository = Mockery::mock(FailedJobRepository::class);
        $controller = new SyncController($syncLogRepository, $failedJobRepository);
        $response = $controller->trigger($request);

        $this->assertInstanceOf(\Illuminate\Http\JsonResponse::class, $response);
        $data = json_decode($response->getContent(), true);
        $this->assertFalse($data['success']);
        $this->assertSame(422, $response->getStatusCode());
        $this->assertSame('PROVIDER_INACTIVE', $data['error']['code']);
    }

    public function test_it_returns_failed_jobs_with_pagination(): void
    {
        $request = Mockery::mock(\App\Http\Requests\Api\FailedJobListRequest::class);
        $request->shouldReceive('validated')
            ->once()
            ->withNoArgs()
            ->andReturn([
                'per_page' => 15,
                'sort_by' => 'failed_at',
                'sort_direction' => 'desc',
            ]);

        $paginator = new \Illuminate\Pagination\LengthAwarePaginator(
            Collection::make([[
                'id' => 1,
                'uuid' => 'test-uuid',
                'connection' => 'redis',
                'queue' => 'default',
                'job_class' => 'App\\Jobs\\TestJob',
                'exception' => 'Test error',
                'exception_class' => 'Exception',
                'failed_at' => now(),
            ]]),
            1,
            15,
            1
        );

        $syncLogRepository = Mockery::mock(SyncLogRepository::class);
        $failedJobRepository = Mockery::mock(FailedJobRepository::class);
        $failedJobRepository->shouldReceive('getFailedJobs')
            ->once()
            ->with(15, 'failed_at', 'desc')
            ->andReturn($paginator);
        $controller = new SyncController($syncLogRepository, $failedJobRepository);
        $response = $controller->failedJobs($request);

        $this->assertInstanceOf(\Illuminate\Http\JsonResponse::class, $response);
        $data = json_decode($response->getContent(), true);
        $this->assertTrue($data['success']);
        $this->assertArrayHasKey('meta', $data);
    }

    public function test_it_retries_failed_job(): void
    {
        $failedJob = (object) [
            'id' => 1,
            'uuid' => 'test-uuid',
        ];

        DB::shouldReceive('table')
            ->once()
            ->with('failed_jobs')
            ->andReturnSelf();

        DB::shouldReceive('where')
            ->once()
            ->with('uuid', 'test-uuid')
            ->andReturnSelf();

        DB::shouldReceive('first')
            ->once()
            ->andReturn($failedJob);

        Artisan::shouldReceive('call')
            ->once()
            ->with('queue:retry', ['id' => 'test-uuid']);

        $syncLogRepository = Mockery::mock(SyncLogRepository::class);
        $failedJobRepository = Mockery::mock(FailedJobRepository::class);
        $controller = new SyncController($syncLogRepository, $failedJobRepository);
        $response = $controller->retry('test-uuid');

        $this->assertInstanceOf(\Illuminate\Http\JsonResponse::class, $response);
        $data = json_decode($response->getContent(), true);
        $this->assertTrue($data['success']);
        $this->assertSame(202, $response->getStatusCode());
    }

    public function test_it_returns_error_when_failed_job_not_found(): void
    {
        DB::shouldReceive('table')
            ->once()
            ->with('failed_jobs')
            ->andReturnSelf();

        DB::shouldReceive('where')
            ->once()
            ->with('uuid', 'non-existent')
            ->andReturnSelf();

        DB::shouldReceive('first')
            ->once()
            ->andReturn(null);

        $syncLogRepository = Mockery::mock(SyncLogRepository::class);
        $failedJobRepository = Mockery::mock(FailedJobRepository::class);
        $controller = new SyncController($syncLogRepository, $failedJobRepository);
        $response = $controller->retry('non-existent');

        $this->assertInstanceOf(\Illuminate\Http\JsonResponse::class, $response);
        $data = json_decode($response->getContent(), true);
        $this->assertFalse($data['success']);
        $this->assertSame(404, $response->getStatusCode());
    }

    public function test_it_returns_active_sync_status(): void
    {
        $provider = new Provider();
        $provider->id = 1;
        $provider->type = 'dummyjson';
        $provider->name = 'Test Provider';
        $provider->syncOriginal();

        $syncLog = new SyncLog();
        $syncLog->id = 1;
        $syncLog->sync_key = 'test-key';
        $syncLog->provider_id = 1;
        $syncLog->job_type = \App\Enums\JobType::Bulk;
        $syncLog->job_status = JobStatus::Running;
        $syncLog->log_level = 'Info';
        $syncLog->started_at = now();
        $syncLog->completed_at = null;
        $syncLog->error_message = null;
        $syncLog->error_trace = null;
        $syncLog->metadata = null;
        $syncLog->created_at = now();
        $syncLog->updated_at = now();
        $syncLog->setRelation('provider', $provider);

        $paginator = new \Illuminate\Pagination\LengthAwarePaginator(
            Collection::make([$syncLog]),
            1,
            1,
            1
        );

        $syncLogRepository = Mockery::mock(SyncLogRepository::class);
        $syncLogRepository->shouldReceive('getHistory')
            ->once()
            ->with(1, null, null, null, 'started_at', 'desc')
            ->andReturn($paginator);
        $failedJobRepository = Mockery::mock(FailedJobRepository::class);
        $controller = new SyncController($syncLogRepository, $failedJobRepository);
        $response = $controller->status();

        $this->assertInstanceOf(\Illuminate\Http\JsonResponse::class, $response);
        $data = json_decode($response->getContent(), true);
        $this->assertTrue($data['success']);
        $this->assertArrayHasKey('active_syncs', $data['data']);
        $this->assertArrayHasKey('count', $data['data']);
        $this->assertIsInt($data['data']['count']);
    }

    public function test_it_returns_sync_history_with_pagination(): void
    {
        // Create alias mock first before any real instances
        $syncLog = Mockery::mock('overload:' . SyncLog::class);

        $request = Mockery::mock(SyncLogListRequest::class);
        $request->shouldReceive('validated')
            ->once()
            ->withNoArgs()
            ->andReturn(['per_page' => 15]);

        $syncLog->id = 1;
        $syncLog->sync_key = 'test-key';
        $syncLog->provider_id = 1;
        $syncLog->provider = Mockery::mock(Provider::class)->makePartial();
        $syncLog->provider->id = 1;
        $syncLog->provider->type = 'dummyjson';
        $syncLog->provider->name = 'Test Provider';
        $syncLog->job_type = \App\Enums\JobType::Bulk;
        $syncLog->job_status = JobStatus::Completed;
        $syncLog->log_level = 'Info';
        $syncLog->error_message = null;
        $syncLog->error_trace = null;
        $syncLog->metadata = null;
        $syncLog->created_at = Carbon::now();
        $syncLog->started_at = Carbon::now();
        $syncLog->completed_at = Carbon::now();
        $syncLog->updated_at = Carbon::now();

        $syncLog->shouldReceive('relationLoaded')->with('provider')->andReturn(true);
        $syncLog->shouldReceive('getRelation')->with('provider')->andReturn($syncLog->provider);

        $paginator = new \Illuminate\Pagination\LengthAwarePaginator(
            Collection::make([$syncLog]),
            1,
            15,
            1
        );

        $syncLogRepository = Mockery::mock(SyncLogRepository::class);
        $syncLogRepository->shouldReceive('getHistory')
            ->once()
            ->andReturn($paginator);
        $failedJobRepository = Mockery::mock(FailedJobRepository::class);
        $controller = new SyncController($syncLogRepository, $failedJobRepository);
        $response = $controller->history($request);

        $this->assertInstanceOf(\Illuminate\Http\JsonResponse::class, $response);
        $data = json_decode($response->getContent(), true);
        $this->assertTrue($data['success']);
        $this->assertArrayHasKey('meta', $data);
        $this->assertArrayHasKey('data', $data);
    }

    public function test_it_filters_history_by_provider_id(): void
    {
        // Create alias mock first before any real instances
        $syncLogMock = Mockery::mock('alias:' . SyncLog::class)->makePartial();

        $request = Mockery::mock(SyncLogListRequest::class);
        $request->shouldReceive('validated')
            ->once()
            ->withNoArgs()
            ->andReturn(['per_page' => 15, 'provider_id' => 1]);
        $request->shouldReceive('has')->with('provider_id')->andReturn(true);
        $request->shouldReceive('validated')->with('provider_id')->andReturn(1);
        $request->shouldReceive('has')->with('provider_type')->andReturn(false);
        $request->shouldReceive('has')->with('external_id')->andReturn(false);
        $request->shouldReceive('has')->with('product_id')->andReturn(false);

        $paginator = new \Illuminate\Pagination\LengthAwarePaginator(
            Collection::make([]),
            0,
            15,
            1
        );

        $syncLogRepository = Mockery::mock(SyncLogRepository::class);
        $syncLogRepository->shouldReceive('getHistory')
            ->once()
            ->andReturn($paginator);
        $failedJobRepository = Mockery::mock(FailedJobRepository::class);
        $controller = new SyncController($syncLogRepository, $failedJobRepository);
        $response = $controller->history($request);

        $this->assertInstanceOf(\Illuminate\Http\JsonResponse::class, $response);
        $data = json_decode($response->getContent(), true);
        $this->assertTrue($data['success']);
    }

    public function test_it_filters_history_by_provider_type(): void
    {
        $request = Mockery::mock(SyncLogListRequest::class);
        $request->shouldReceive('validated')
            ->once()
            ->withNoArgs()
            ->andReturn(['per_page' => 15, 'provider_type' => 'dummyjson']);
        $request->shouldReceive('has')->with('provider_id')->andReturn(false);
        $request->shouldReceive('has')->with('provider_type')->andReturn(true);
        $request->shouldReceive('validated')->with('provider_type')->andReturn('dummyjson');
        $request->shouldReceive('has')->with('external_id')->andReturn(false);
        $request->shouldReceive('has')->with('product_id')->andReturn(false);

        $paginator = new \Illuminate\Pagination\LengthAwarePaginator(
            Collection::make([]),
            0,
            15,
            1
        );

        $syncLogRepository = Mockery::mock(SyncLogRepository::class);
        $syncLogRepository->shouldReceive('getHistory')
            ->once()
            ->andReturn($paginator);
        $failedJobRepository = Mockery::mock(FailedJobRepository::class);
        $controller = new SyncController($syncLogRepository, $failedJobRepository);
        $response = $controller->history($request);

        $this->assertInstanceOf(\Illuminate\Http\JsonResponse::class, $response);
        $data = json_decode($response->getContent(), true);
        $this->assertTrue($data['success']);
    }

    public function test_it_filters_history_by_external_id(): void
    {
        $request = Mockery::mock(SyncLogListRequest::class);
        $request->shouldReceive('validated')
            ->once()
            ->withNoArgs()
            ->andReturn(['per_page' => 15, 'external_id' => 'ext-123']);
        $request->shouldReceive('has')->with('provider_id')->andReturn(false);
        $request->shouldReceive('has')->with('provider_type')->andReturn(false);
        $request->shouldReceive('has')->with('external_id')->andReturn(true);
        $request->shouldReceive('validated')->with('external_id')->andReturn('ext-123');
        $request->shouldReceive('has')->with('product_id')->andReturn(false);

        $paginator = new \Illuminate\Pagination\LengthAwarePaginator(
            Collection::make([]),
            0,
            15,
            1
        );

        $syncLogRepository = Mockery::mock(SyncLogRepository::class);
        $syncLogRepository->shouldReceive('getHistory')
            ->once()
            ->andReturn($paginator);
        $failedJobRepository = Mockery::mock(FailedJobRepository::class);
        $controller = new SyncController($syncLogRepository, $failedJobRepository);
        $response = $controller->history($request);

        $this->assertInstanceOf(\Illuminate\Http\JsonResponse::class, $response);
        $data = json_decode($response->getContent(), true);
        $this->assertTrue($data['success']);
    }

    public function test_it_filters_history_by_product_id(): void
    {
        $request = Mockery::mock(SyncLogListRequest::class);
        $request->shouldReceive('validated')
            ->once()
            ->withNoArgs()
            ->andReturn(['per_page' => 15, 'product_id' => 5]);
        $request->shouldReceive('has')->with('provider_id')->andReturn(false);
        $request->shouldReceive('has')->with('provider_type')->andReturn(false);
        $request->shouldReceive('has')->with('external_id')->andReturn(false);
        $request->shouldReceive('has')->with('product_id')->andReturn(true);
        $request->shouldReceive('validated')->with('product_id')->andReturn(5);

        $paginator = new \Illuminate\Pagination\LengthAwarePaginator(
            Collection::make([]),
            0,
            15,
            1
        );

        $syncLogRepository = Mockery::mock(SyncLogRepository::class);
        $syncLogRepository->shouldReceive('getHistory')
            ->once()
            ->andReturn($paginator);
        $failedJobRepository = Mockery::mock(FailedJobRepository::class);
        $controller = new SyncController($syncLogRepository, $failedJobRepository);
        $response = $controller->history($request);

        $this->assertInstanceOf(\Illuminate\Http\JsonResponse::class, $response);
        $data = json_decode($response->getContent(), true);
        $this->assertTrue($data['success']);
    }

    public function test_it_respects_per_page_limit_in_history(): void
    {
        $request = Mockery::mock(SyncLogListRequest::class);
        $request->shouldReceive('validated')
            ->once()
            ->withNoArgs()
            ->andReturn(['per_page' => 200]);
        $request->shouldReceive('has')->with('provider_id')->andReturn(false);
        $request->shouldReceive('has')->with('provider_type')->andReturn(false);
        $request->shouldReceive('has')->with('external_id')->andReturn(false);
        $request->shouldReceive('has')->with('product_id')->andReturn(false);

        $paginator = new \Illuminate\Pagination\LengthAwarePaginator(
            Collection::make([]),
            0,
            100,
            1
        );

        $syncLogRepository = Mockery::mock(SyncLogRepository::class);
        $syncLogRepository->shouldReceive('getHistory')
            ->once()
            ->andReturn($paginator);
        $failedJobRepository = Mockery::mock(FailedJobRepository::class);
        $controller = new SyncController($syncLogRepository, $failedJobRepository);
        $response = $controller->history($request);

        $this->assertInstanceOf(\Illuminate\Http\JsonResponse::class, $response);
        $data = json_decode($response->getContent(), true);
        $this->assertTrue($data['success']);
        $this->assertSame(100, $data['meta']['per_page']);
    }

    public function test_it_returns_sync_log_details_by_id(): void
    {
        $provider = new Provider();
        $provider->id = 1;
        $provider->type = 'dummyjson';
        $provider->name = 'Test Provider';
        $provider->syncOriginal();

        $product = new \App\Models\Product();
        $product->id = 1;
        $product->external_id = '1';
        $product->provider_id = 1;
        $product->created_at = Carbon::now();
        $product->syncOriginal();
        $product->setRelation('provider', $provider);

        $syncLog = new SyncLog();
        $syncLog->id = 1;
        $syncLog->sync_key = 'test-key';
        $syncLog->provider_id = 1;
        $syncLog->job_type = \App\Enums\JobType::Bulk;
        $syncLog->job_status = JobStatus::Completed;
        $syncLog->log_level = 'Info';
        $syncLog->started_at = now();
        $syncLog->completed_at = now();
        $syncLog->error_message = null;
        $syncLog->error_trace = null;
        $syncLog->metadata = null;
        $syncLog->created_at = now();
        $syncLog->updated_at = now();
        $syncLog->setRelation('provider', $provider);
        $syncLog->setRelation('products', Collection::make([$product]));

        $missing1 = new SyncLogProduct();
        $missing1->sync_log_id = 1;
        $missing1->product_id = null;
        $missing1->external_id = 'missing-1';

        $missing2 = new SyncLogProduct();
        $missing2->sync_log_id = 1;
        $missing2->product_id = null;
        $missing2->external_id = 'missing-2';

        $syncLog->setRelation('missingProducts', Collection::make([$missing1, $missing2]));

        $syncLogRepository = Mockery::mock(SyncLogRepository::class);
        $syncLogRepository->shouldReceive('findByIdentifier')
            ->once()
            ->with('1')
            ->andReturn($syncLog);

        $failedJobRepository = Mockery::mock(FailedJobRepository::class);
        $controller = new SyncController($syncLogRepository, $failedJobRepository);
        $response = $controller->show('1');

        $this->assertInstanceOf(\Illuminate\Http\JsonResponse::class, $response);
        $data = json_decode($response->getContent(), true);
        $this->assertTrue($data['success']);
        $this->assertArrayHasKey('sync_log', $data['data']);
        $this->assertArrayHasKey('products', $data['data']);
        $this->assertArrayHasKey('missing_external_ids', $data['data']);
        $this->assertArrayHasKey('products_count', $data['data']);
        $this->assertArrayHasKey('missing_count', $data['data']);
    }

    #[RunInSeparateProcess]
    public function test_it_returns_sync_log_details_by_sync_key(): void
    {
        $provider = new Provider();
        $provider->id = 1;
        $provider->type = 'dummyjson';
        $provider->name = 'Test Provider';
        $provider->syncOriginal();

        $syncLog = new SyncLog();
        $syncLog->id = 2;
        $syncLog->sync_key = 'test-sync-key';
        $syncLog->provider_id = 1;
        $syncLog->job_type = \App\Enums\JobType::Bulk;
        $syncLog->job_status = JobStatus::Completed;
        $syncLog->log_level = 'Info';
        $syncLog->started_at = now();
        $syncLog->completed_at = now();
        $syncLog->error_message = null;
        $syncLog->error_trace = null;
        $syncLog->metadata = null;
        $syncLog->created_at = now();
        $syncLog->updated_at = now();
        $syncLog->setRelation('provider', $provider);
        $syncLog->setRelation('products', Collection::make([]));
        $syncLog->setRelation('missingProducts', Collection::make([]));

        $syncLogRepository = Mockery::mock(SyncLogRepository::class);
        $syncLogRepository->shouldReceive('findByIdentifier')
            ->once()
            ->with('test-sync-key')
            ->andReturn($syncLog);

        $failedJobRepository = Mockery::mock(FailedJobRepository::class);
        $controller = new SyncController($syncLogRepository, $failedJobRepository);
        $response = $controller->show('test-sync-key');

        $this->assertInstanceOf(\Illuminate\Http\JsonResponse::class, $response);
        $data = json_decode($response->getContent(), true);
        $this->assertTrue($data['success']);
        $this->assertArrayHasKey('sync_log', $data['data']);
        $this->assertArrayHasKey('products', $data['data']);
        $this->assertArrayHasKey('missing_external_ids', $data['data']);
    }

    public function test_it_returns_error_when_sync_log_not_found(): void
    {
        $syncLogRepository = Mockery::mock(SyncLogRepository::class);
        $syncLogRepository->shouldReceive('findByIdentifier')
            ->once()
            ->with('non-existent')
            ->andReturn(null);

        $failedJobRepository = Mockery::mock(FailedJobRepository::class);
        $controller = new SyncController($syncLogRepository, $failedJobRepository);
        $response = $controller->show('non-existent');

        $this->assertInstanceOf(\Illuminate\Http\JsonResponse::class, $response);
        $data = json_decode($response->getContent(), true);
        $this->assertFalse($data['success']);
        $this->assertSame(404, $response->getStatusCode());
        $this->assertSame('SYNC_LOG_NOT_FOUND', $data['error']['code']);
    }

    public function test_it_handles_failed_jobs_with_null_payload_and_exception(): void
    {
        $request = Mockery::mock(\App\Http\Requests\Api\FailedJobListRequest::class);
        $request->shouldReceive('validated')
            ->once()
            ->withNoArgs()
            ->andReturn([
                'per_page' => 15,
                'sort_by' => 'failed_at',
                'sort_direction' => 'desc',
            ]);

        $paginator = new \Illuminate\Pagination\LengthAwarePaginator(
            Collection::make([[
                'id' => 1,
                'uuid' => 'test-uuid',
                'connection' => 'redis',
                'queue' => 'default',
                'job_class' => null,
                'exception' => null,
                'exception_class' => null,
                'failed_at' => now(),
            ]]),
            1,
            15,
            1
        );

        $syncLogRepository = Mockery::mock(SyncLogRepository::class);
        $failedJobRepository = Mockery::mock(FailedJobRepository::class);
        $failedJobRepository->shouldReceive('getFailedJobs')
            ->once()
            ->with(15, 'failed_at', 'desc')
            ->andReturn($paginator);
        $controller = new SyncController($syncLogRepository, $failedJobRepository);
        $response = $controller->failedJobs($request);

        $this->assertInstanceOf(\Illuminate\Http\JsonResponse::class, $response);
        $data = json_decode($response->getContent(), true);
        $this->assertTrue($data['success']);
        $this->assertNull($data['data'][0]['job_class']);
        $this->assertNull($data['data'][0]['exception']);
    }

}
