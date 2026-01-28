<?php

namespace Tests\Unit;

use App\Http\Controllers\Api\SyncController;
use App\Http\Requests\Api\SyncLogListRequest;
use App\Http\Requests\Api\TriggerSyncRequest;
use App\Jobs\SyncAllProvidersJob;
use App\Jobs\SyncProductsJob;
use App\Models\Provider;
use App\Models\SyncLog;
use App\Models\SyncLogProduct;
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

        $controller = new SyncController();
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

        $controller = new SyncController();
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

        $controller = new SyncController();
        $response = $controller->trigger($request);

        $this->assertInstanceOf(\Illuminate\Http\JsonResponse::class, $response);
        $data = json_decode($response->getContent(), true);
        $this->assertFalse($data['success']);
        $this->assertSame(422, $response->getStatusCode());
        $this->assertSame('PROVIDER_INACTIVE', $data['error']['code']);
    }

    public function test_it_returns_failed_jobs_with_pagination(): void
    {
        $request = Mockery::mock(Request::class);
        $request->shouldReceive('get')->with('per_page', 15)->andReturn(15);
        $request->shouldReceive('url')->andReturn('http://test.com/api/sync/failed-jobs');
        $request->shouldReceive('query')->andReturn([]);

        $failedJob = (object) [
            'id' => 1,
            'uuid' => 'test-uuid',
            'connection' => 'redis',
            'queue' => 'default',
            'payload' => json_encode(['displayName' => 'App\\Jobs\\TestJob']),
            'exception' => json_encode(['message' => 'Test error', 'exception' => 'Exception']),
            'failed_at' => now(),
        ];

        $paginator = new \Illuminate\Pagination\LengthAwarePaginator(
            Collection::make([$failedJob]),
            1,
            15,
            1
        );

        DB::shouldReceive('table')
            ->once()
            ->with('failed_jobs')
            ->andReturnSelf();

        DB::shouldReceive('orderBy')
            ->once()
            ->with('failed_at', 'desc')
            ->andReturnSelf();

        DB::shouldReceive('paginate')
            ->once()
            ->with(15)
            ->andReturn($paginator);

        $controller = new SyncController();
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

        $controller = new SyncController();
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

        $controller = new SyncController();
        $response = $controller->retry('non-existent');

        $this->assertInstanceOf(\Illuminate\Http\JsonResponse::class, $response);
        $data = json_decode($response->getContent(), true);
        $this->assertFalse($data['success']);
        $this->assertSame(404, $response->getStatusCode());
    }

    public function test_it_returns_active_sync_status(): void
    {
        // Create alias mock first before any real instances
        $syncLog = Mockery::mock('alias:' . SyncLog::class);

        $syncLog->id = 1;
        $syncLog->sync_key = 'test-key';
        $syncLog->provider_id = 1;
        $syncLog->job_type = 'bulk';
        $syncLog->job_status = 'running';
        $syncLog->log_level = 'INFO';
        $syncLog->started_at = now();
        $syncLog->completed_at = null;
        $syncLog->error_message = null;
        $syncLog->error_trace = null;
        $syncLog->metadata = null;
        $syncLog->created_at = now();
        $syncLog->updated_at = now();
        $syncLog->provider = Mockery::mock(Provider::class)->makePartial();
        $syncLog->provider->id = 1;
        $syncLog->provider->type = 'dummyjson';
        $syncLog->provider->name = 'Test Provider';
        $syncLog->shouldReceive('getKey')->andReturn(1);
        $syncLog->shouldReceive('relationLoaded')->with('provider')->andReturn(true);
        $syncLog->shouldReceive('getRelation')->with('provider')->andReturn($syncLog->provider);

        // Create minimal mock that satisfies the resource
        $syncLog->shouldReceive('__get')->andReturnUsing(function ($prop) {
            $values = [
                'id' => 1,
                'sync_key' => 'test-key',
                'provider_id' => 1,
                'job_type' => 'bulk',
                'job_status' => 'running',
                'log_level' => 'INFO',
                'started_at' => now(),
                'completed_at' => null,
                'error_message' => null,
                'error_trace' => null,
                'metadata' => null,
                'created_at' => now(),
                'updated_at' => now(),
            ];
            return $values[$prop] ?? null;
        });
        $syncLog->shouldReceive('relationLoaded')->with('provider')->andReturn(false);
        $syncLog->shouldIgnoreMissing();

        $syncLogCollection = Collection::make([$syncLog]);

        $builder = Mockery::mock(Builder::class);
        $builder->shouldReceive('whereIn')
            ->once()
            ->with('job_status', ['pending', 'running'])
            ->andReturnSelf();

        $builder->shouldReceive('with')
            ->once()
            ->with('provider')
            ->andReturnSelf();

        $builder->shouldReceive('orderBy')
            ->once()
            ->with('started_at', 'desc')
            ->andReturnSelf();

        $builder->shouldReceive('get')
            ->once()
            ->andReturn($syncLogCollection);

        $syncLog->shouldReceive('query')
            ->once()
            ->andReturn($builder);

        $controller = new SyncController();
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
            ->with('per_page', 15)
            ->andReturn(15);
        $request->shouldReceive('has')->with('provider_id')->andReturn(false);
        $request->shouldReceive('has')->with('provider_type')->andReturn(false);
        $request->shouldReceive('has')->with('external_id')->andReturn(false);
        $request->shouldReceive('has')->with('product_id')->andReturn(false);

        $syncLog->id = 1;
        $syncLog->sync_key = 'test-key';
        $syncLog->provider_id = 1;
        $syncLog->provider = Mockery::mock(Provider::class)->makePartial();
        $syncLog->provider->id = 1;
        $syncLog->provider->type = 'dummyjson';
        $syncLog->provider->name = 'Test Provider';
        $syncLog->job_type = 'bulk';
        $syncLog->job_status = 'completed';
        $syncLog->log_level = 'INFO';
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

        $builder = Mockery::mock(Builder::class);
        $builder->shouldReceive('with')->with('provider')->andReturnSelf();
        $builder->shouldReceive('orderBy')->with('created_at', 'desc')->andReturnSelf();
        $builder->shouldReceive('paginate')
            ->once()
            ->with(15)
            ->andReturn($paginator);

        $syncLog->shouldReceive('query')
            ->once()
            ->andReturn($builder);

        $controller = new SyncController();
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
            ->with('per_page', 15)
            ->andReturn(15);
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

        $builder = Mockery::mock(Builder::class);
        $builder->shouldReceive('with')->with('provider')->andReturnSelf();
        $builder->shouldReceive('where')
            ->once()
            ->with('provider_id', 1)
            ->andReturnSelf();
        $builder->shouldReceive('orderBy')->with('created_at', 'desc')->andReturnSelf();
        $builder->shouldReceive('paginate')->with(15)->andReturn($paginator);

        $syncLogMock->shouldReceive('query')
            ->once()
            ->andReturn($builder);

        $controller = new SyncController();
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
            ->with('per_page', 15)
            ->andReturn(15);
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

        $subBuilder = Mockery::mock(Builder::class);
        $subBuilder->shouldReceive('where')
            ->once()
            ->with('type', 'dummyjson')
            ->andReturnSelf();

        $builder = Mockery::mock(Builder::class);
        $builder->shouldReceive('with')->with('provider')->andReturnSelf();
        $builder->shouldReceive('whereHas')
            ->once()
            ->with('provider', Mockery::type('Closure'))
            ->andReturnUsing(function ($relation, $callback) use ($builder, $subBuilder) {
                $callback($subBuilder);
                return $builder;
            });
        $builder->shouldReceive('orderBy')->with('created_at', 'desc')->andReturnSelf();
        $builder->shouldReceive('paginate')->with(15)->andReturn($paginator);

        $syncLogMock = Mockery::mock('alias:' . SyncLog::class);
        $syncLogMock->shouldReceive('query')
            ->once()
            ->andReturn($builder);

        $controller = new SyncController();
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
            ->with('per_page', 15)
            ->andReturn(15);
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

        $subBuilder = Mockery::mock(Builder::class);
        $subBuilder->shouldReceive('where')
            ->once()
            ->with('sync_log_product.external_id', 'ext-123')
            ->andReturnSelf();

        $builder = Mockery::mock(Builder::class);
        $builder->shouldReceive('with')->with('provider')->andReturnSelf();
        $builder->shouldReceive('whereHas')
            ->once()
            ->with('products', Mockery::type('Closure'))
            ->andReturnUsing(function ($relation, $callback) use ($builder, $subBuilder) {
                $callback($subBuilder);
                return $builder;
            });
        $builder->shouldReceive('orderBy')->with('created_at', 'desc')->andReturnSelf();
        $builder->shouldReceive('paginate')->with(15)->andReturn($paginator);

        $syncLogMock = Mockery::mock('alias:' . SyncLog::class);
        $syncLogMock->shouldReceive('query')
            ->once()
            ->andReturn($builder);

        $controller = new SyncController();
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
            ->with('per_page', 15)
            ->andReturn(15);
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

        $subBuilder = Mockery::mock(Builder::class);
        $subBuilder->shouldReceive('where')
            ->once()
            ->with('products.id', 5)
            ->andReturnSelf();

        $builder = Mockery::mock(Builder::class);
        $builder->shouldReceive('with')->with('provider')->andReturnSelf();
        $builder->shouldReceive('whereHas')
            ->once()
            ->with('products', Mockery::type('Closure'))
            ->andReturnUsing(function ($relation, $callback) use ($builder, $subBuilder) {
                $callback($subBuilder);
                return $builder;
            });
        $builder->shouldReceive('orderBy')->with('created_at', 'desc')->andReturnSelf();
        $builder->shouldReceive('paginate')->with(15)->andReturn($paginator);

        $syncLogMock = Mockery::mock('alias:' . SyncLog::class);
        $syncLogMock->shouldReceive('query')
            ->once()
            ->andReturn($builder);

        $controller = new SyncController();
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
            ->with('per_page', 15)
            ->andReturn(200);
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

        $builder = Mockery::mock(Builder::class);
        $builder->shouldReceive('with')->with('provider')->andReturnSelf();
        $builder->shouldReceive('orderBy')->with('created_at', 'desc')->andReturnSelf();
        $builder->shouldReceive('paginate')
            ->once()
            ->with(100)
            ->andReturn($paginator);

        $syncLogMock = Mockery::mock('alias:' . SyncLog::class);
        $syncLogMock->shouldReceive('query')
            ->once()
            ->andReturn($builder);

        $controller = new SyncController();
        $response = $controller->history($request);

        $this->assertInstanceOf(\Illuminate\Http\JsonResponse::class, $response);
        $data = json_decode($response->getContent(), true);
        $this->assertTrue($data['success']);
        $this->assertSame(100, $data['meta']['per_page']);
    }

    public function test_it_returns_sync_log_details_by_id(): void
    {
        // Create alias mocks first before any real instances
        $syncLog = Mockery::mock('overload:' . SyncLog::class);
        $syncLogProductMock = Mockery::mock('alias:' . SyncLogProduct::class);

        $provider = Mockery::mock(Provider::class)->makePartial();
        $provider->shouldAllowMockingProtectedMethods();
        $provider->shouldIgnoreMissing();
        $provider->id = 1;
        $provider->type = 'dummyjson';
        $provider->name = 'Test Provider';

        $product = Mockery::mock(\App\Models\Product::class)->makePartial();
        $product->shouldAllowMockingProtectedMethods();
        $product->shouldIgnoreMissing();
        $product->id = 1;
        $product->external_id = '1';
        $product->provider = $provider;
        $product->created_at = Carbon::now();

        // Create mock SyncLog and Product instances that work with resources
        $syncLog->shouldAllowMockingProtectedMethods();
        $syncLog->shouldIgnoreMissing()->byDefault();
        $syncLog->id = 1;
        $syncLog->sync_key = 'test-key';
        $syncLog->provider_id = 1;
        $syncLog->job_type = 'bulk';
        $syncLog->job_status = 'completed';
        $syncLog->log_level = 'INFO';
        $syncLog->started_at = now();
        $syncLog->completed_at = now();
        $syncLog->error_message = null;
        $syncLog->error_trace = null;
        $syncLog->metadata = null;
        $syncLog->created_at = now();
        $syncLog->updated_at = now();
        $syncLog->products = Collection::make([$product]);
        $syncLog->provider = $provider;
        $syncLog->shouldReceive('getKey')->andReturn(1);
        $syncLog->shouldReceive('relationLoaded')->with('provider')->andReturn(true);
        $syncLog->shouldReceive('relationLoaded')->with('products')->andReturn(true);
        $syncLog->shouldReceive('getRelation')->with('provider')->andReturn($provider);
        $syncLog->shouldReceive('getRelation')->with('products')->andReturn(Collection::make([$product]));

        $product = Mockery::mock(\App\Models\Product::class)->makePartial();
        $product->shouldAllowMockingProtectedMethods();
        $product->shouldIgnoreMissing()->byDefault();
        $product->id = 1;
        $product->external_id = '1';

        $builder = Mockery::mock(Builder::class);
        $builder->shouldReceive('where')
            ->once()
            ->with(Mockery::type('Closure'))
            ->andReturnUsing(function ($callback) use ($builder) {
                $query = Mockery::mock(Builder::class);
                $query->shouldReceive('where')
                    ->once()
                    ->with('id', '1')
                    ->andReturnSelf();
                $query->shouldReceive('orWhere')
                    ->once()
                    ->with('sync_key', '1')
                    ->andReturnSelf();
                $callback($query);
                return $builder;
            });

        $builder->shouldReceive('with')
            ->once()
            ->with(['provider', 'products'])
            ->andReturnSelf();

        $builder->shouldReceive('first')
            ->once()
            ->andReturn($syncLog);

        $syncLog->shouldReceive('query')
            ->once()
            ->andReturn($builder);

        $syncLogProductBuilder = Mockery::mock(Builder::class);
        $syncLogProductBuilder->shouldReceive('where')
            ->once()
            ->with('sync_log_id', 1)
            ->andReturnSelf();

        $syncLogProductBuilder->shouldReceive('whereNull')
            ->once()
            ->with('product_id')
            ->andReturnSelf();

        $syncLogProductBuilder->shouldReceive('pluck')
            ->once()
            ->with('external_id')
            ->andReturn(Collection::make(['missing-1', 'missing-2']));

        $syncLogProductMock->shouldReceive('query')
            ->once()
            ->andReturn($syncLogProductBuilder);

        $controller = new SyncController();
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
        // Create alias mocks first before any real instances
        $syncLog = Mockery::mock('overload:' . SyncLog::class);
        $syncLogProductMock = Mockery::mock('alias:' . SyncLogProduct::class);

        // Create mock SyncLog instance that works with resources
        $syncLog->shouldAllowMockingProtectedMethods();
        $syncLog->shouldIgnoreMissing()->byDefault();
        $syncLog->id = 2;
        $syncLog->sync_key = 'test-sync-key';
        $syncLog->provider_id = 1;
        $syncLog->job_type = 'bulk';
        $syncLog->job_status = 'completed';
        $syncLog->log_level = 'INFO';
        $syncLog->started_at = now();
        $syncLog->completed_at = now();
        $syncLog->error_message = null;
        $syncLog->error_trace = null;
        $syncLog->metadata = null;
        $syncLog->created_at = now();
        $syncLog->updated_at = now();
        $syncLog->products = Collection::make([]);
        $syncLog->provider = Mockery::mock(Provider::class)->makePartial();
        $syncLog->provider->id = 1;
        $syncLog->provider->type = 'dummyjson';
        $syncLog->provider->name = 'Test Provider';
        $syncLog->shouldReceive('getKey')->andReturn(2);
        $syncLog->shouldReceive('relationLoaded')->with('provider')->andReturn(false);
        $syncLog->shouldReceive('relationLoaded')->with('products')->andReturn(true);
        $syncLog->shouldReceive('getRelation')->with('products')->andReturn(Collection::make([]));

        $builder = Mockery::mock(Builder::class);
        $builder->shouldReceive('where')
            ->once()
            ->with(Mockery::type('Closure'))
            ->andReturnUsing(function ($callback) use ($builder) {
                $query = Mockery::mock(Builder::class);
                $query->shouldReceive('where')
                    ->once()
                    ->with('id', 'test-sync-key')
                    ->andReturnSelf();
                $query->shouldReceive('orWhere')
                    ->once()
                    ->with('sync_key', 'test-sync-key')
                    ->andReturnSelf();
                $callback($query);
                return $builder;
            });

        $builder->shouldReceive('with')
            ->once()
            ->with(['provider', 'products'])
            ->andReturnSelf();

        $builder->shouldReceive('first')
            ->once()
            ->andReturn($syncLog);

        $syncLog->shouldReceive('query')
            ->once()
            ->andReturn($builder);

        $syncLogProductBuilder = Mockery::mock(Builder::class);
        $syncLogProductBuilder->shouldReceive('where')
            ->once()
            ->with('sync_log_id', 2)
            ->andReturnSelf();

        $syncLogProductBuilder->shouldReceive('whereNull')
            ->once()
            ->with('product_id')
            ->andReturnSelf();

        $syncLogProductBuilder->shouldReceive('pluck')
            ->once()
            ->with('external_id')
            ->andReturn(Collection::make([]));

        $syncLogProductMock->shouldReceive('query')
            ->once()
            ->andReturn($syncLogProductBuilder);

        $controller = new SyncController();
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
        // Create alias mock first before any real instances
        $syncLogMock = Mockery::mock('alias:' . SyncLog::class);

        $builder = Mockery::mock(Builder::class);
        $builder->shouldReceive('where')
            ->once()
            ->with(Mockery::type('Closure'))
            ->andReturnSelf();

        $builder->shouldReceive('with')
            ->once()
            ->with(['provider', 'products'])
            ->andReturnSelf();

        $builder->shouldReceive('first')
            ->once()
            ->andReturn(null);

        $syncLogMock->shouldReceive('query')
            ->once()
            ->andReturn($builder);

        $controller = new SyncController();
        $response = $controller->show('non-existent');

        $this->assertInstanceOf(\Illuminate\Http\JsonResponse::class, $response);
        $data = json_decode($response->getContent(), true);
        $this->assertFalse($data['success']);
        $this->assertSame(404, $response->getStatusCode());
        $this->assertSame('SYNC_LOG_NOT_FOUND', $data['error']['code']);
    }

    public function test_it_handles_failed_jobs_with_null_payload_and_exception(): void
    {
        $request = Mockery::mock(Request::class);
        $request->shouldReceive('get')->with('per_page', 15)->andReturn(15);
        $request->shouldReceive('url')->andReturn('http://test.com/api/sync/failed-jobs');
        $request->shouldReceive('query')->andReturn([]);

        $failedJob = (object) [
            'id' => 1,
            'uuid' => 'test-uuid',
            'connection' => 'redis',
            'queue' => 'default',
            'payload' => null,
            'exception' => null,
            'failed_at' => now(),
        ];

        $paginator = new \Illuminate\Pagination\LengthAwarePaginator(
            Collection::make([$failedJob]),
            1,
            15,
            1
        );

        DB::shouldReceive('table')
            ->once()
            ->with('failed_jobs')
            ->andReturnSelf();

        DB::shouldReceive('orderBy')
            ->once()
            ->with('failed_at', 'desc')
            ->andReturnSelf();

        DB::shouldReceive('paginate')
            ->once()
            ->with(15)
            ->andReturn($paginator);

        $controller = new SyncController();
        $response = $controller->failedJobs($request);

        $this->assertInstanceOf(\Illuminate\Http\JsonResponse::class, $response);
        $data = json_decode($response->getContent(), true);
        $this->assertTrue($data['success']);
        $this->assertNull($data['data'][0]['job_class']);
        $this->assertNull($data['data'][0]['exception']);
    }

}
