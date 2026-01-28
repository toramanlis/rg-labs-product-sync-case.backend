<?php

namespace App\Providers;

use App\Console\Commands\CaseLabCommand;
use App\Events\SyncCompleted;
use App\Events\SyncFailed;
use App\Events\SyncStarted;
use App\Listeners\GenericSyncLogListener;
use App\Models\Provider;
use App\Repositories\ProductRepository;
use App\Repositories\SyncLogRepository;
use App\Services\Providers\ProviderAdapter;
use App\Services\Providers\ProductTransformerFactory;
use App\Services\Providers\ProviderGatewayFactory;
use App\Services\Sync\ProductSynchronizer;
use App\Services\Sync\SyncContext;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\ServiceProvider;
use RuntimeException;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        $this->app->singleton(ProviderGatewayFactory::class);
        $this->app->singleton(ProductTransformerFactory::class);
        $this->app->singleton(SyncContext::class);

        // Bind Provider to resolve from SyncContext if available
        $this->app->bind(Provider::class, function ($app) {
            try {
                $context = $app->make(SyncContext::class);
                return $context->getProvider();
            } catch (\Throwable $e) {
                throw new RuntimeException(
                    'Provider cannot be auto-resolved. Either initialize SyncContext or use make(Provider::class, [...]) with explicit parameters.',
                    0,
                    $e
                );
            }
        });

        $this->app->bind(ProviderAdapter::class);
        $this->app->bind(ProductRepository::class);
        $this->app->bind(SyncLogRepository::class);
        $this->app->bind(ProductSynchronizer::class);
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        if ($this->app->runningInConsole()) {
            $this->commands([
                CaseLabCommand::class,
            ]);
        }

        // Register sync event listeners - use generic listener for all sync events
        Event::listen(SyncStarted::class, GenericSyncLogListener::class);
        Event::listen(SyncCompleted::class, GenericSyncLogListener::class);
        Event::listen(SyncFailed::class, GenericSyncLogListener::class);
    }
}
