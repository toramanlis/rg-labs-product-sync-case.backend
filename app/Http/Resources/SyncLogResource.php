<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class SyncLogResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'sync_key' => $this->sync_key,
            'provider_id' => $this->provider_id,
            'provider' => $this->whenLoaded('provider', [
                'id' => $this->provider->id,
                'type' => $this->provider->type,
                'name' => $this->provider->name,
            ]),
            'job_type' => $this->job_type->name,
            'job_status' => $this->job_status->name,
            'log_level' => $this->log_level,
            'started_at' => $this->started_at?->toIso8601String(),
            'completed_at' => $this->completed_at?->toIso8601String(),
            'error_message' => $this->error_message,
            'error_trace' => $this->error_trace,
            'metadata' => $this->metadata,
            'created_at' => $this->created_at?->toIso8601String(),
            'updated_at' => $this->updated_at?->toIso8601String(),
        ];
    }
}
