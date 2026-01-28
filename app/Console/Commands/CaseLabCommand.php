<?php

namespace App\Console\Commands;

use App\Jobs\SyncAllProvidersJob;
use App\Jobs\SyncProductsJob;
use App\Jobs\SyncSingleProductJob;
use App\Models\Provider;
use Illuminate\Console\Command;

class CaseLabCommand extends Command
{
    protected $signature = 'case:lab';

    protected $description = 'Small lab experiments for the technical case';

    public function handle(): int
    {
        $provider = Provider::query()->first();

        if (! $provider) {
            $this->error('No provider found.');

            return Command::FAILURE;
        }

        $externalId = '10';

        // SyncSingleProductJob::dispatch($externalId, $provider->id, 'sync-key-123');
        SyncProductsJob::dispatch($provider->id);
        // SyncAllProvidersJob::dispatch();

        return Command::SUCCESS;
    }
}
