<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Toramanlis\ImplicitMigrations\Attributes\CString;
use Toramanlis\ImplicitMigrations\Attributes\Index;
use Toramanlis\ImplicitMigrations\Attributes\UnsignedBigInteger;

#[Index(['sync_log_id', 'product_id'])]
#[Index(['sync_log_id', 'external_id'])]
class SyncLogProduct extends Model
{
    protected $table = 'sync_log_product';

    public $timestamps = false;

    #[UnsignedBigInteger]
    protected int $sync_log_id;

    #[UnsignedBigInteger]
    protected ?int $product_id;

    #[CString(length: 16)]
    protected string $external_id;

    protected $fillable = [
        'sync_log_id',
        'product_id',
        'external_id',
    ];

    public function syncLog(): BelongsTo
    {
        return $this->belongsTo(SyncLog::class);
    }

    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }
}
