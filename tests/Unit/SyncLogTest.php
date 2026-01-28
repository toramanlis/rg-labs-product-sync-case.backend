<?php

namespace Tests\Unit;

use App\Models\Product;
use App\Models\Provider;
use App\Models\SyncLog;
use Tests\TestCase;

class SyncLogTest extends TestCase
{
    public function test_it_casts_datetime_fields(): void
    {
        $syncLog = new SyncLog();
        $casts = $syncLog->getCasts();

        $this->assertArrayHasKey('started_at', $casts);
        $this->assertSame('datetime', $casts['started_at']);
        $this->assertArrayHasKey('completed_at', $casts);
        $this->assertSame('datetime', $casts['completed_at']);
        $this->assertArrayHasKey('metadata', $casts);
        $this->assertSame('array', $casts['metadata']);
    }

    public function test_it_has_fillable_attributes(): void
    {
        $syncLog = new SyncLog();
        $fillable = [
            'sync_key',
            'provider_id',
            'job_type',
            'job_status',
            'log_level',
            'started_at',
            'completed_at',
            'error_message',
            'error_trace',
            'metadata',
        ];

        $this->assertSame($fillable, $syncLog->getFillable());
    }

    public function test_it_uses_sync_logs_table(): void
    {
        $syncLog = new SyncLog();

        $this->assertSame('sync_logs', $syncLog->getTable());
    }
}
