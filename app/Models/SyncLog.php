<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Toramanlis\ImplicitMigrations\Attributes\Char;
use Toramanlis\ImplicitMigrations\Attributes\Column;
use Toramanlis\ImplicitMigrations\Attributes\Enum;
use Toramanlis\ImplicitMigrations\Attributes\Index;
use Toramanlis\ImplicitMigrations\Attributes\Timestamp;
use Toramanlis\ImplicitMigrations\Attributes\UnsignedBigInteger;

#[Index(['provider_id', 'job_type'])]
#[Index(['sync_key', 'log_level'])]
class SyncLog extends Model
{
    use SoftDeletes;

    protected $table = 'sync_logs';

    #[Char(length: 36)]
    protected string $sync_key;

    #[UnsignedBigInteger]
    protected int $provider_id;

    protected string $job_type;

    #[Enum(allowed: ['pending', 'running', 'completed', 'failed', 'cancelled'])]
    protected string $job_status;

    #[Enum(allowed: ['DEBUG', 'INFO', 'NOTICE', 'WARNING', 'ERROR', 'CRITICAL', 'ALERT', 'EMERGENCY'])]
    protected string $log_level;

    #[Index]
    #[Timestamp(nullable: true)]
    protected ?\Illuminate\Support\Carbon $started_at;

    #[Timestamp(nullable: true)]
    protected ?\Illuminate\Support\Carbon $completed_at;

    #[Column('text', nullable: true)]
    protected ?string $error_message;

    #[Column('text', nullable: true)]
    protected ?string $error_trace;

    #[Column('json', nullable: true)]
    protected ?array $metadata;

    protected $fillable = [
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

    protected function casts(): array
    {
        return [
            'started_at' => 'datetime',
            'completed_at' => 'datetime',
            'metadata' => 'array',
        ];
    }

    public function provider(): BelongsTo
    {
        return $this->belongsTo(Provider::class);
    }

    public function products(): BelongsToMany
    {
        return $this->belongsToMany(Product::class, 'sync_log_product')
                    ->withPivot('external_id');
    }
}
