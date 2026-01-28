<?php

namespace Tests\Unit;

use App\Models\Provider;
use App\Models\SyncLog;
use Illuminate\Http\Request;
use Tests\TestCase;

class SyncLogResourceTest extends TestCase
{
    public function test_it_transforms_sync_log_to_array(): void
    {
        $provider = new Provider();
        $provider->id = 1;
        $provider->type = 'dummyjson';
        $provider->name = 'Test Provider';
        $provider->syncOriginal();

        $syncLog = new SyncLog();
        $syncLog->id = 1;
        $syncLog->sync_key = 'test-key-123';
        $syncLog->provider_id = 1;
        $syncLog->job_type = 'bulk';
        $syncLog->job_status = 'completed';
        $syncLog->log_level = 'INFO';
        $syncLog->started_at = now();
        $syncLog->completed_at = now();
        $syncLog->error_message = null;
        $syncLog->error_trace = null;
        $syncLog->metadata = ['key' => 'value'];
        $syncLog->created_at = now();
        $syncLog->updated_at = now();
        $syncLog->setRelation('provider', $provider);

        $resource = new \App\Http\Resources\SyncLogResource($syncLog);
        $array = $resource->toArray(new Request());

        $this->assertSame(1, $array['id']);
        $this->assertSame('test-key-123', $array['sync_key']);
        $this->assertSame(1, $array['provider_id']);
        $this->assertSame('bulk', $array['job_type']);
        $this->assertSame('completed', $array['job_status']);
        $this->assertArrayHasKey('provider', $array);
        $this->assertSame(1, $array['provider']['id']);
    }

}
