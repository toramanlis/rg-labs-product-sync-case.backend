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

class SyncSingleProductJob implements ShouldQueue
{
    use HasSyncJobMiddleware;
    use Queueable;

    public readonly SyncContext $context;

    /**
     * Create a new job instance.
     */
    public function __construct(
        public readonly string $externalId,
        int $providerId,
        ?string $syncKey = null,
    ) {
        /** @var SyncContext $context */
        $context = App::make(SyncContext::class, [
            'provider' => Provider::query()->findOrFail($providerId),
            'jobType' => JobType::Single,

        ] + ($syncKey ? ['syncKey' => $syncKey] : []));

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
        $synchronizer->syncOne($this->externalId);
    }
}
