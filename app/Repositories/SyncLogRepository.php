<?php

namespace App\Repositories;

use App\Models\Product;
use App\Models\Provider;
use App\Models\SyncLog;
use Illuminate\Support\Collection;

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
}
