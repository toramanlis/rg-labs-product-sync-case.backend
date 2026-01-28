<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\Api\FailedJobListRequest;
use App\Http\Requests\Api\SyncLogListRequest;
use App\Http\Requests\Api\TriggerSyncRequest;
use App\Http\Resources\ProductResource;
use App\Http\Resources\SyncLogResource;
use App\Http\Responses\ApiResponse;
use App\Jobs\SyncAllProvidersJob;
use App\Jobs\SyncProductsJob;
use App\Models\Provider;
use App\Repositories\FailedJobRepository;
use App\Repositories\SyncLogRepository;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;

class SyncController extends Controller
{
    use ApiResponse;

    public function __construct(
        protected SyncLogRepository $syncLogRepository,
        protected FailedJobRepository $failedJobRepository,
    ) {
    }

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
        $logs = $this->syncLogRepository->getHistory(
            perPage: 1,
            provider: null,
            jobType: null,
            status: null,
            sortBy: 'started_at',
            sortDirection: 'desc',
        );

        $activeSyncs = $logs->items();

        return $this->successResponse(
            [
                'active_syncs' => SyncLogResource::collection($activeSyncs),
                'count' => count($activeSyncs),
            ],
            'Active sync status retrieved successfully'
        );
    }

    /**
     * Get sync history with pagination.
     */
    public function history(SyncLogListRequest $request): JsonResponse
    {
        $filters = $request->validated();

        $logs = $this->syncLogRepository->getHistory(
            $filters['per_page'] ?? 15,
            $filters['provider_id'] ?? null,
            $filters['job_type'] ?? null,
            $filters['status'] ?? null,
            $filters['sort_by'] ?? 'created_at',
            $filters['sort_direction'] ?? 'desc'
        );

        return $this->paginatedResponse(
            SyncLogResource::collection($logs),
            'Sync history retrieved successfully',
            $filters['sort_by'] ?? 'created_at',
            $filters['sort_direction'] ?? 'desc'
        );
    }

    /**
     * Get failed jobs.
     */
    public function failedJobs(FailedJobListRequest $request): JsonResponse
    {
        $params = $request->validated();
        $paginator = $this->failedJobRepository->getFailedJobs(
            $params['per_page'] ?? 15,
            $params['sort_by'] ?? 'failed_at',
            $params['sort_direction'] ?? 'desc',
        );

        return $this->paginatedResponse(
            $paginator,
            'Failed jobs retrieved successfully',
            $params['sort_by'] ?? 'failed_at',
            $params['sort_direction'] ?? 'desc'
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
        $syncLog = $this->syncLogRepository->findByIdentifier($identifier);

        if (! $syncLog) {
            return $this->errorResponse(
                'SYNC_LOG_NOT_FOUND',
                'Sync log not found',
                404
            );
        }

        $products = $syncLog->products;

        $missingExternalIds = $syncLog->missingProducts
            ->pluck('external_id');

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
