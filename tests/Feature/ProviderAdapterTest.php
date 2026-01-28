<?php

namespace Tests\Feature;

use App\Enums\JobType;
use App\Entities\ProductData;
use App\Models\Provider;
use App\Services\Providers\ProviderAdapter;
use App\Services\Sync\SyncContext;
use Illuminate\Support\Facades\App;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class ProviderAdapterTest extends TestCase
{
    public function test_it_fetches_and_transforms_products(): void
    {
        Http::fake([
            'https://dummyjson.com/*' => Http::response([
                'products' => [
                    [
                        'id' => 1,
                        'title' => 'Phone',
                        'price' => 99.95,
                        'stock' => 12,
                        'description' => 'Nice phone',
                    ],
                    [
                        'id' => 2,
                        'title' => 'Laptop',
                        'price' => 999.99,
                        'stock' => 3,
                        'description' => 'Nice laptop',
                    ],
                ],
            ], 200),
        ]);

        $provider = new Provider();
        $provider->type = 'dummyjson';
        $provider->name = 'DummyJSON';
        $provider->config = [
            'base_url' => 'https://dummyjson.com',
            'timeout_seconds' => 10,
        ];
        $provider->is_active = true;

        $adapter = App::make(ProviderAdapter::class, ['provider' => $provider]);
        $products = $adapter->fetchProducts();

        $this->assertCount(2, $products);
        $this->assertInstanceOf(ProductData::class, $products[0]);

        $this->assertSame([
            'external_id' => '1',
            'name' => 'Phone',
            'price' => 99.95,
            'stock' => 12,
            'description' => 'Nice phone',
        ], $products[0]->toArray());
    }

    public function test_it_resolves_provider_from_sync_context_when_available(): void
    {
        Http::fake([
            'https://dummyjson.com/*' => Http::response([
                'products' => [
                    [
                        'id' => 1,
                        'title' => 'Phone',
                        'price' => 99.95,
                        'stock' => 12,
                        'description' => 'Nice phone',
                    ],
                ],
            ], 200),
        ]);

        $provider = new Provider();
        $provider->type = 'dummyjson';
        $provider->name = 'DummyJSON';
        $provider->config = [
            'base_url' => 'https://dummyjson.com',
            'timeout_seconds' => 10,
        ];
        $provider->is_active = true;

        // Initialize SyncContext and store as singleton instance
        $context = App::make(SyncContext::class, [
            'provider' => $provider,
            'jobType' => JobType::Bulk,
        ]);
        App::instance(SyncContext::class, $context);

        // Resolve ProviderAdapter without explicit Provider parameter
        // Should automatically get Provider from SyncContext
        $adapter = App::make(ProviderAdapter::class);
        $products = $adapter->fetchProducts();

        $this->assertCount(1, $products);
        $this->assertInstanceOf(ProductData::class, $products[0]);
    }

    public function test_it_fetches_and_transforms_products_from_fakestoreapi(): void
    {
        Http::fake([
            'https://fakestoreapi.com/*' => Http::response([
                [
                    'id' => 1,
                    'title' => 'Fjallraven - Foldsack No. 1 Backpack',
                    'price' => 109.95,
                    'description' => 'Your perfect pack for everyday use',
                    'category' => "men's clothing",
                    'image' => 'https://fakestoreapi.com/img/81fPKd-2AYL._AC_SL1500_t.png',
                    'rating' => [
                        'rate' => 3.9,
                        'count' => 120,
                    ],
                ],
            ], 200),
        ]);

        $provider = new Provider();
        $provider->type = 'fakestoreapi';
        $provider->name = 'FakeStore API';
        $provider->config = [
            'base_url' => 'https://fakestoreapi.com',
            'timeout_seconds' => 10,
        ];
        $provider->is_active = true;

        $adapter = App::make(ProviderAdapter::class, ['provider' => $provider]);
        $products = $adapter->fetchProducts();

        $this->assertCount(1, $products);
        $this->assertInstanceOf(ProductData::class, $products[0]);

        $this->assertSame([
            'external_id' => '1',
            'name' => 'Fjallraven - Foldsack No. 1 Backpack',
            'price' => 109.95,
            'stock' => 0,
            'description' => 'Your perfect pack for everyday use',
        ], $products[0]->toArray());
    }
}
