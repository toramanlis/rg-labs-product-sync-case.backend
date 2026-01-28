<?php

namespace App\Repositories;

use App\Models\Product;
use App\Models\Provider;
use App\Models\SyncLog;
use Illuminate\Contracts\Pagination\Paginator;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

class SyncLogRepository
{
    /**
     * Create a new SyncLog entry.
     *
     * @param array<string, mixed> $attributes
     */
    public function create(array $attributes): SyncLog
    {
        return SyncLog::query()->create($attributes);
    }

    /**
     * Link products to a sync log via pivot table.
     *
     * @param array<string> $externalIds External IDs of products to link
     */
    public function linkProducts(SyncLog $syncLog, Provider $provider, array $externalIds): void
    {
        if (empty($externalIds)) {
            return;
        }

        // Get product IDs for the external IDs
        $products = Product::query()
            ->where('provider_id', $provider->getKey())
            ->whereIn('external_id', $externalIds)
            ->get(['id', 'external_id']);

        // Attach products to sync log via pivot table
        $pivotData = $products->map(fn (Product $product) => [
            'product_id' => $product->id,
            'external_id' => $product->external_id,
        ])->toArray();

        if (! empty($pivotData)) {
            $syncLog->products()->sync(
                Collection::make($pivotData)->keyBy('product_id')->map(fn (array $data) => [
                    'external_id' => $data['external_id'],
                ])->toArray()
            );
        }
    }

    public function getHistory(
        $perPage = 15,
        $provider = null,
        $jobType = null,
        $status = null,
        $sortBy = 'created_at',
        $sortDirection = 'desc'
    ): Paginator {
        $subQuery = SyncLog::query()->select([
            'sync_key',
            'job_type',
            DB::raw('MAX(provider_id) as provider_id'),
            DB::raw('MAX(id) as id'),
            DB::raw('MIN(started_at) as started_at'),
            DB::raw('MAX(completed_at) as completed_at'),
            DB::raw('MAX(job_status) as job_status'),
            DB::raw('MIN(created_at) as created_at'),
            DB::raw('MAX(updated_at) as updated_at'),
            DB::raw('MAX(log_level) as log_level'),
            DB::raw('null as deleted_at'),
            DB::raw('JSON_AGG(metadata) as metadata'),
        ]);

        if ($provider) {
            $subQuery->where('provider_id', $provider);
        }

        if ($jobType) {
            $subQuery->where('job_type', $jobType);
        }

        if ($status) {
            $subQuery->where('job_status', $status);
        }

        $subQuery->groupBy('sync_key', 'job_type');

        $query = SyncLog::query()->with('provider')
            ->fromSub($subQuery, (new SyncLog())->getTable());

        $query->orderBy($sortBy, $sortDirection);
        return $query->paginate($perPage);
    }

    public function findByIdentifier(string $identifier): ?SyncLog
    {
        return SyncLog::query()
            ->where(function ($query) use ($identifier) {
                $query->where('id', $identifier)
                    ->orWhere('sync_key', $identifier);
            })
            ->with(['provider', 'products'])
            ->first();
    }
}
