<?php

namespace App\Logging;

use App\Events\GenericSyncEvent;
use App\Repositories\SyncLogRepository;
use Monolog\Handler\AbstractProcessingHandler;
use Monolog\Level;
use Monolog\LogRecord;

class SyncLogHandler extends AbstractProcessingHandler
{
    public function __construct(
        protected SyncLogRepository $repository,
        Level $level = Level::Debug,
        bool $bubble = true,
    ) {
        parent::__construct($level, $bubble);
    }

    /**
     * Write the log record to the sync log repository.
     */
    protected function write(LogRecord $record): void
    {
        $context = $record->context;

        // Only process if the context contains a GenericSyncEvent
        if (! isset($context['event']) || ! $context['event'] instanceof GenericSyncEvent) {
            // Handler called but no event in context - this is expected for non-sync logs
            return;
        }

        $event = $context['event'];
        $errorMessage = $context['exception']?->getMessage() ?? null;
        $errorTrace = $context['exception']?->getTraceAsString() ?? null;

        $syncLog = $this->repository->create([
            'sync_key' => $event->getSyncKey(),
            'provider_id' => $event->getProvider()->getKey(),
            'job_type' => $event->getJobType()->value,
            'job_status' => $event->getJobStatus()->value,
            'log_level' => $record->level->getName(),
            'started_at' => $event->getStartedAt(),
            'completed_at' => $event->getCompletedAt(),
            'error_message' => $errorMessage,
            'error_trace' => $errorTrace,
            'metadata' => $event->metadata,
        ]);

        $this->repository->linkProducts($syncLog, $event->getProvider(), $event->getExternalIds());
    }
}
