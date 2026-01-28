<?php

namespace Tests\Feature;

use App\Models\Provider;
use App\Services\Providers\Gateways\FakeStoreApiGateway;
use Illuminate\Support\Facades\App;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class FakeStoreApiGatewayTest extends TestCase
{
    public function test_it_fetches_products(): void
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

        $gateway = App::make(FakeStoreApiGateway::class, ['provider' => $provider]);

        $products = $gateway->fetchProducts();

        $this->assertCount(1, $products);
        $this->assertSame(1, $products[0]['id']);
        $this->assertSame('Fjallraven - Foldsack No. 1 Backpack', $products[0]['title']);
        $this->assertSame(109.95, $products[0]['price']);
    }

    public function test_it_fetches_single_product(): void
    {
        Http::fake([
            'https://fakestoreapi.com/products/1' => Http::response([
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

        $gateway = App::make(FakeStoreApiGateway::class, ['provider' => $provider]);

        $product = $gateway->fetchProduct('1');

        $this->assertSame(1, $product['id']);
        $this->assertSame('Fjallraven - Foldsack No. 1 Backpack', $product['title']);
        $this->assertSame(120, $product['rating']['count']);
    }
}
