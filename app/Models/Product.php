<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Carbon;
use Toramanlis\ImplicitMigrations\Attributes\Char;
use Toramanlis\ImplicitMigrations\Attributes\Column;
use Toramanlis\ImplicitMigrations\Attributes\CString;
use Toramanlis\ImplicitMigrations\Attributes\Decimal;
use Toramanlis\ImplicitMigrations\Attributes\Index;
use Toramanlis\ImplicitMigrations\Attributes\Timestamp;
use Toramanlis\ImplicitMigrations\Attributes\Unique;
use Toramanlis\ImplicitMigrations\Attributes\UnsignedBigInteger;

#[Unique(['provider_id', 'external_id'])]
class Product extends Model
{
    use SoftDeletes;

    #[UnsignedBigInteger]
    protected int $provider_id;

    #[CString(length: 16)]
    protected string $external_id;

    #[CString(length: 500)]
    protected string $name;

    #[Decimal(total: 10, places: 2)]
    protected float $price;

    protected int $stock;

    #[Column('text', nullable: true)]
    protected ?string $description;

    #[Index]
    #[Char(length: 64)]
    protected string $data_hash;

    #[Index]
    #[Timestamp(nullable: true)]
    protected ?Carbon $last_synced_at;

    protected $fillable = [
        'provider_id',
        'external_id',
        'name',
        'price',
        'stock',
        'description',
        'data_hash',
        'last_synced_at',
    ];

    protected function casts(): array
    {
        return [
            'last_synced_at' => 'datetime',
        ];
    }

    public function provider(): BelongsTo
    {
        return $this->belongsTo(Provider::class);
    }

    public function logs(): BelongsToMany
    {
        return $this->belongsToMany(SyncLog::class, 'sync_log_product')
            ->withPivot('external_id');
    }
}
