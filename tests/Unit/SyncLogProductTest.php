<?php

namespace Tests\Unit;

use App\Models\Product;
use App\Models\SyncLog;
use App\Models\SyncLogProduct;
use Tests\TestCase;

class SyncLogProductTest extends TestCase
{
    public function test_it_has_fillable_attributes(): void
    {
        $syncLogProduct = new SyncLogProduct();
        $fillable = [
            'sync_log_id',
            'product_id',
            'external_id',
        ];

        $this->assertSame($fillable, $syncLogProduct->getFillable());
    }

    public function test_it_uses_sync_log_product_table(): void
    {
        $syncLogProduct = new SyncLogProduct();

        $this->assertSame('sync_log_product', $syncLogProduct->getTable());
    }

    public function test_it_has_no_timestamps(): void
    {
        $syncLogProduct = new SyncLogProduct();

        $this->assertFalse($syncLogProduct->usesTimestamps());
    }
}
