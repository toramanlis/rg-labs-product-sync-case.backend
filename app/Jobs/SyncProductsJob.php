<?php

namespace App\Jobs;

use App\Enums\JobType;
use App\Models\Provider;
use App\Services\Sync\ProductSynchronizer;
use App\Services\Sync\SyncContext;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Facades\App;
use Illuminate\Support\Facades\Config;
use InvalidArgumentException;

class SyncProductsJob implements ShouldQueue
{
    use HasSyncJobMiddleware;
    use Queueable;

    public readonly SyncContext $context;

    /**
     * Create a new job instance.
     */
    public function __construct(
        int $providerId,
    ) {
        $provider = Provider::query()->findOrFail($providerId);

        if (! $provider->is_active) {
            throw new InvalidArgumentException('Provider is not active');
        }

        /** @var SyncContext $context */
        $context = App::make(SyncContext::class, [
            'provider' => $provider,
            'jobType' => JobType::Bulk,
        ]);

        $this->context = $context;
    }

    /**
     * The number of times the job may be attempted.
     */
    public function tries(): int
    {
        return Config::get('providers.sync.job_max_attempts', 3);
    }

    /**
     * Execute the job.
     */
    public function handle(): void
    {
        App::instance(SyncContext::class, $this->context);

        /** @var ProductSynchronizer $synchronizer */
        $synchronizer = App::make(ProductSynchronizer::class);
        $synchronizer->synchronizeAll();
    }
}
