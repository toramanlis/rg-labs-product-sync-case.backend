<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\Api\SyncLogListRequest;
use App\Http\Requests\Api\TriggerSyncRequest;
use App\Http\Resources\ProductResource;
use App\Http\Resources\SyncLogResource;
use App\Http\Responses\ApiResponse;
use App\Jobs\SyncAllProvidersJob;
use App\Jobs\SyncProductsJob;
use App\Models\Provider;
use App\Models\SyncLog;
use App\Models\SyncLogProduct;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;

class SyncController extends Controller
{
    use ApiResponse;

    /**
     * Trigger manual synchronization.
     */
    public function trigger(TriggerSyncRequest $request): JsonResponse
    {
        $providerId = $request->validated('provider_id');

        if ($providerId) {
            $provider = Provider::query()->findOrFail($providerId);

            if (! $provider->is_active) {
                return $this->errorResponse(
                    'PROVIDER_INACTIVE',
                    'Provider is not active',
                    422
                );
            }

            SyncProductsJob::dispatch($provider->getKey());

            return $this->successResponse(
                ['provider_id' => $provider->getKey()],
                'Sync job dispatched for provider',
                202
            );
        }

        SyncAllProvidersJob::dispatch();

        return $this->successResponse(
            null,
            'Sync job dispatched for all active providers',
            202
        );
    }

    /**
     * Get active sync status.
     */
    public function status(): JsonResponse
    {
        $activeSyncs = SyncLog::query()
            ->whereIn('job_status', ['pending', 'running'])
            ->with('provider')
            ->orderBy('started_at', 'desc')
            ->get();

        return $this->successResponse(
            [
                'active_syncs' => SyncLogResource::collection($activeSyncs),
                'count' => $activeSyncs->count(),
            ],
            'Active sync status retrieved successfully'
        );
    }

    /**
     * Get sync history with pagination.
     */
    public function history(SyncLogListRequest $request): JsonResponse
    {
        $perPage = (int) $request->validated('per_page', 15);
        $perPage = min(max($perPage, 1), 100);

        $query = SyncLog::query()->with('provider');

        if ($request->has('provider_id')) {
            $query->where('provider_id', $request->validated('provider_id'));
        }

        if ($request->has('provider_type')) {
            $query->whereHas('provider', function ($q) use ($request) {
                $q->where('type', $request->validated('provider_type'));
            });
        }

        if ($request->has('external_id')) {
            $query->whereHas('products', function ($q) use ($request) {
                $q->where('sync_log_product.external_id', $request->validated('external_id'));
            });
        }

        if ($request->has('product_id')) {
            $query->whereHas('products', function ($q) use ($request) {
                $q->where('products.id', $request->validated('product_id'));
            });
        }

        $logs = $query->orderBy('created_at', 'desc')->paginate($perPage);

        return $this->paginatedResponse(
            SyncLogResource::collection($logs),
            'Sync history retrieved successfully'
        );
    }

    /**
     * Get failed jobs.
     */
    public function failedJobs(Request $request): JsonResponse
    {
        $perPage = (int) $request->get('per_page', 15);
        $perPage = min(max($perPage, 1), 100);

        $failedJobs = DB::table('failed_jobs')
            ->orderBy('failed_at', 'desc')
            ->paginate($perPage);

        $jobs = $failedJobs->map(function ($job) {
            $payload = json_decode($job->payload, true);
            $exception = json_decode($job->exception, true);

            return [
                'id' => $job->id,
                'uuid' => $job->uuid,
                'connection' => $job->connection,
                'queue' => $job->queue,
                'job_class' => $payload['displayName'] ?? null,
                'exception' => $exception['message'] ?? null,
                'exception_class' => $exception['exception'] ?? null,
                'failed_at' => $job->failed_at,
            ];
        });

        $paginator = new \Illuminate\Pagination\LengthAwarePaginator(
            $jobs,
            $failedJobs->total(),
            $failedJobs->perPage(),
            $failedJobs->currentPage(),
            ['path' => $request->url(), 'query' => $request->query()]
        );

        return $this->paginatedResponse(
            $paginator,
            'Failed jobs retrieved successfully'
        );
    }

    /**
     * Retry a failed job.
     */
    public function retry(string $jobId): JsonResponse
    {
        $job = DB::table('failed_jobs')->where('uuid', $jobId)->first();

        if (! $job) {
            return $this->errorResponse(
                'JOB_NOT_FOUND',
                'Failed job not found',
                404
            );
        }

        Artisan::call('queue:retry', ['id' => $jobId]);

        return $this->successResponse(
            ['job_id' => $jobId],
            'Job queued for retry',
            202
        );
    }

    /**
     * Get sync log details with associated products and missing external IDs.
     */
    public function show(string $identifier): JsonResponse
    {
        $syncLog = SyncLog::query()
            ->where(function ($query) use ($identifier) {
                $query->where('id', $identifier)
                    ->orWhere('sync_key', $identifier);
            })
            ->with(['provider', 'products'])
            ->first();

        if (! $syncLog) {
            return $this->errorResponse(
                'SYNC_LOG_NOT_FOUND',
                'Sync log not found',
                404
            );
        }

        $products = $syncLog->products;

        $missingExternalIds = SyncLogProduct::query()
            ->where('sync_log_id', $syncLog->getKey())
            ->whereNull('product_id')
            ->pluck('external_id')
            ->toArray();

        return $this->successResponse(
            [
                'sync_log' => new SyncLogResource($syncLog),
                'products' => ProductResource::collection($products),
                'missing_external_ids' => $missingExternalIds,
                'products_count' => $products->count(),
                'missing_count' => count($missingExternalIds),
            ],
            'Sync log details retrieved successfully'
        );
    }
}
