<?php

namespace App\Repositories;

use App\Entities\ProductData;
use App\Models\Product;
use App\Models\Provider;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;

class ProductRepository
{
    /**
     * Update products that are stale (don't exist, have different hash, or are soft-deleted).
     *
     * @param Provider $provider
     * @param array<string, ProductData> $incoming Products keyed by external_id
     * @return array<string, int> Number of products created and updated
     */
    public function updateStaleProducts(Provider $provider, array $incoming): array
    {
        if (empty($incoming)) {
            return ['created' => 0, 'updated' => 0];
        }

        $incomingExternalIds = array_keys($incoming);

        // Get existing products from DB for the incoming external_ids
        $existingProductsControlData = $this->getExistingProductsControlData($provider, $incomingExternalIds);

        $now = Carbon::now();
        $upsertRows = [];
        foreach ($incoming as $externalId => $product) {
            $existingProduct = $existingProductsControlData->get($externalId);

            // Update if:
            // 1. Product doesn't exist
            // 2. Hash is different
            // 3. Product is soft-deleted
            if ($existingProduct === null
                || $existingProduct->data_hash !== $product->hash
                || $existingProduct->deleted_at !== null
            ) {
                $upsertRows[] = [
                    'provider_id' => $provider->getKey(),
                    'external_id' => $product->externalId,
                    'name' => $product->name,
                    'price' => $product->price,
                    'stock' => $product->stock,
                    'description' => $product->description,
                    'data_hash' => $product->hash,
                    'last_synced_at' => $now,
                    'deleted_at' => null,
                    'created_at' => $now,
                    'updated_at' => $now,
                ];
            }
        }

        if (empty($upsertRows)) {
            return ['created' => 0, 'updated' => 0];
        }

        Product::upsert(
            $upsertRows,
            ['provider_id', 'external_id'],
            ['name', 'price', 'stock', 'description', 'data_hash', 'last_synced_at', 'deleted_at', 'updated_at']
        );

        $updated = count($existingProductsControlData);
        return ['created' => count($upsertRows) - $updated, 'updated' => $updated];
    }

    protected function getExistingProductsControlData(Provider $provider, array $incomingExternalIds): Collection
    {
        return $provider->products()
            ->withTrashed()
            ->whereIn('external_id', $incomingExternalIds)
            ->get(['external_id', 'data_hash', 'deleted_at'])
            ->keyBy('external_id');
    }

    /**
     * Soft delete products that are missing from the incoming external IDs.
     *
     * @param Provider $provider
     * @param array<string> $incomingExternalIds
     * @return int Number of products soft-deleted
     */
    public function softDeleteMissingProducts(Provider $provider, array $incomingExternalIds): int
    {
        $query = $provider->products();

        if (!empty($incomingExternalIds)) {
            $query->whereNotIn('external_id', $incomingExternalIds);
        }

        $now = Carbon::now();
        return $query
            ->whereNull('deleted_at')
            ->update([
                'deleted_at' => $now,
                'updated_at' => $now,
            ]);
    }
}
