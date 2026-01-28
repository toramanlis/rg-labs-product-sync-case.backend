<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Toramanlis\ImplicitMigrations\Attributes\Column;
use Toramanlis\ImplicitMigrations\Attributes\CString;
use Toramanlis\ImplicitMigrations\Attributes\Index;

#[Index(['type', 'is_active'])]
class Provider extends Model
{
    use SoftDeletes;

    #[CString(length: 50)]
    protected string $type;

    protected string $name;

    #[Column('json')]
    protected array $config;

    protected bool $is_active = false;

    protected $fillable = [
        'type',
        'name',
        'config',
        'is_active',
    ];

    protected function casts(): array
    {
        return [
            'config' => 'array',
        ];
    }

    public function products(): HasMany
    {
        return $this->hasMany(Product::class);
    }

    public function logs(): HasMany
    {
        return $this->hasMany(SyncLog::class);
    }
}
