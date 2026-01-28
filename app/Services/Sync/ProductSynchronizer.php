<?php

namespace App\Services\Sync;

use App\Events\SyncCompleted;
use App\Events\SyncFailed;
use App\Events\SyncStarted;
use App\Models\Provider;
use App\Repositories\ProductRepository;
use App\Services\Providers\ProviderAdapter;
use Illuminate\Support\Facades\App;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Event;
use RuntimeException;
use Throwable;

class ProductSynchronizer
{
    protected array $config;
    protected ?SyncContext $context = null;

    public function __construct(
        protected Provider $provider,
        protected ProviderAdapter $adapter,
        protected ProductRepository $repository,
    ) {
        $this->config = Config::get('providers.sync', []);
    }

    /**
     * Synchronize products for the provider.
     *
     * @return array{upserted:int,soft_deleted:int}
     */
    public function synchronizeAll(): array
    {
        Event::dispatch(App::make(SyncStarted::class));

        $externalIds = [];
        $report = [
            'upserted' => 0,
            'soft_deleted' => 0,
        ];

        try {
            $products = $this->adapter->fetchProducts();
        } catch (Throwable $e) {
            Event::dispatch(App::make(SyncFailed::class, [
                'exception' => new RuntimeException('Failed to fetch products', previous: $e),
                'externalIds' => [],
            ]));
            throw $e;
        }

        // De-dupe by external_id (last one wins) and keep as associative array.
        $incoming = [];
        foreach ($products as $product) {
            $incoming[$product->externalId] = $product;
        }

        $externalIds = array_keys($incoming);

        try {
            $report = DB::transaction(fn () => $this->persist($incoming));
        } catch (Throwable $e) {
            Event::dispatch(App::make(SyncFailed::class, [
                'exception' => new RuntimeException('Failed to persist products', previous: $e),
                'externalIds' => $externalIds,
            ]));
            throw $e;
        }

        Event::dispatch(App::make(SyncCompleted::class, [
            'externalIds' => $externalIds,
            'metadata' => ['report' => $report],
        ]));

        return $report;
    }

    public function syncOne(string $externalId): void
    {
        Event::dispatch(App::make(SyncStarted::class, [
            'externalIds' => [$externalId],
        ]));

        try {
            $incoming = [$externalId => $this->adapter->fetchProduct($externalId)];
        } catch (Throwable $e) {
            Event::dispatch(App::make(SyncFailed::class, [
                'exception' => new RuntimeException('Failed to fetch product', previous: $e),
                'externalIds' => [$externalId],
            ]));
            throw $e;
        }

        try {
            $report = DB::transaction(fn () => $this->persist($incoming));
        } catch (Throwable $e) {
            Event::dispatch(App::make(SyncFailed::class, [
                'exception' => new RuntimeException('Failed to persist product', previous: $e),
                'externalIds' => [$externalId],
            ]));
            throw $e;
        }

        Event::dispatch(App::make(SyncCompleted::class, [
            'externalIds' => [$externalId],
            'metadata' => ['report' => $report],
        ]));
    }

    protected function persist(array $incoming): array
    {
        $upsertResult = $this->repository->updateStaleProducts($this->provider, $incoming);

        $softDeleted = 0;
        if ($this->config['soft_delete_missing'] ?? true) {
            $incomingExternalIds = array_keys($incoming);
            $softDeleted = $this->repository->softDeleteMissingProducts($this->provider, $incomingExternalIds);
        }

        return [
            ...$upsertResult,
            'soft_deleted' => $softDeleted,
        ];
    }
}
