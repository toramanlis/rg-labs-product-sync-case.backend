<?php

namespace App\Listeners;

use App\Events\GenericSyncEvent;
use App\Events\Interfaces\HasException as IHasException;
use App\Events\SyncCompleted;
use App\Events\SyncFailed;
use App\Events\SyncStarted;
use Illuminate\Support\Facades\Log;
use Monolog\Level;
use Throwable;

class GenericSyncLogListener
{
    /**
     * Handle any sync event by logging it through Laravel's logging system.
     */
    public function handle(GenericSyncEvent $event): void
    {
        $logLevel = $this->getLogLevel($event)->toPsrLogLevel();

        Log::channel('sync')->log($logLevel, 'Sync event', [
            'event' => $event,
            'exception' => $this->getException($event),
        ]);
    }

    /**
     * Get the log level for the sync event. Can be overridden by subclasses.
     */
    protected function getLogLevel(GenericSyncEvent $event): Level
    {
        return match ($event::class) {
            SyncStarted::class => Level::Info,
            SyncCompleted::class => Level::Info,
            SyncFailed::class => Level::Error,
            default => Level::Info,
        };
    }

    protected function getException(GenericSyncEvent $event): ?Throwable
    {
        if ($event instanceof IHasException) {
            return $event->getException();
        }

        return null;
    }
}
