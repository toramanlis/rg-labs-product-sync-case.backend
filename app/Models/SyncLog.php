<?php

namespace App\Models;

use App\Enums\JobStatus;
use App\Enums\JobType;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Monolog\Level;
use Toramanlis\ImplicitMigrations\Attributes\Char;
use Toramanlis\ImplicitMigrations\Attributes\Column;
use Toramanlis\ImplicitMigrations\Attributes\Enum;
use Toramanlis\ImplicitMigrations\Attributes\Index;
use Toramanlis\ImplicitMigrations\Attributes\Timestamp;
use Toramanlis\ImplicitMigrations\Attributes\UnsignedBigInteger;
use Toramanlis\ImplicitMigrations\Attributes\UnsignedTinyInteger;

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

    #[Enum(allowed: [
        JobType::Bulk->value,
        JobType::Single->value,
    ])]
    protected JobType $job_type;

    #[UnsignedTinyInteger]
    protected JobStatus $job_status;

    #[Enum(allowed: [
        Level::Debug->name,
        Level::Info->name,
        Level::Notice->name,
        Level::Warning->name,
        Level::Error->name,
        Level::Critical->name,
        Level::Alert->name,
        Level::Emergency->name,
    ])]
    protected Level $log_level;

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
            'job_status' => JobStatus::class,
            'job_type' => JobType::class,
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

    public function missingProducts(): HasMany
    {
        return $this->hasMany(SyncLogProduct::class)->whereNull('product_id');
    }
}
