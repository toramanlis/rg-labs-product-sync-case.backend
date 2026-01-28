<?php

namespace Tests\Unit;

use App\Models\Product;
use App\Models\Provider;
use App\Models\SyncLog;
use Tests\TestCase;

class ProviderTest extends TestCase
{
    public function test_it_casts_config_to_array(): void
    {
        $provider = new Provider();
        $provider->config = ['key' => 'value'];

        $this->assertIsArray($provider->config);
        $this->assertSame('value', $provider->config['key']);
    }

    public function test_it_has_fillable_attributes(): void
    {
        $provider = new Provider();
        $fillable = ['type', 'name', 'config', 'is_active'];

        $this->assertSame($fillable, $provider->getFillable());
    }
}
