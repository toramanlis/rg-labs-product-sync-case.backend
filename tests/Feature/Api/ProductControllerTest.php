<?php

namespace Tests\Feature\Api;

use App\Models\Product;
use App\Models\Provider;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ProductControllerTest extends TestCase
{
    use RefreshDatabase;

    public function test_it_returns_products_with_pagination(): void
    {
        $provider = Provider::query()->create([
            'type' => 'dummyjson',
            'name' => 'DummyJSON',
            'config' => ['base_url' => 'https://dummyjson.com'],
            'is_active' => true,
        ]);

        Product::query()->create([
            'provider_id' => $provider->getKey(),
            'external_id' => '1',
            'name' => 'Product 1',
            'price' => 99.99,
            'stock' => 10,
            'description' => 'Description 1',
            'data_hash' => 'hash1',
        ]);

        Product::query()->create([
            'provider_id' => $provider->getKey(),
            'external_id' => '2',
            'name' => 'Product 2',
            'price' => 199.99,
            'stock' => 5,
            'description' => 'Description 2',
            'data_hash' => 'hash2',
        ]);

        $response = $this->getJson('/api/products?per_page=1');

        $response->assertStatus(200)
            ->assertJson([
                'success' => true,
                'message' => 'Products retrieved successfully',
            ])
            ->assertJsonStructure([
                'success',
                'data' => [
                    '*' => [
                        'id',
                        'provider_id',
                        'provider',
                        'external_id',
                        'name',
                        'price',
                        'stock',
                        'description',
                    ],
                ],
                'meta' => [
                    'page',
                    'per_page',
                    'total',
                    'last_page',
                ],
                'message',
            ]);

        $this->assertCount(1, $response->json('data'));
        $this->assertEquals(2, $response->json('meta.total'));
    }

    public function test_it_filters_products_by_provider_id(): void
    {
        $provider1 = Provider::query()->create([
            'type' => 'dummyjson',
            'name' => 'DummyJSON',
            'config' => ['base_url' => 'https://dummyjson.com'],
            'is_active' => true,
        ]);

        $provider2 = Provider::query()->create([
            'type' => 'fakestoreapi',
            'name' => 'FakeStore API',
            'config' => ['base_url' => 'https://fakestoreapi.com'],
            'is_active' => true,
        ]);

        Product::query()->create([
            'provider_id' => $provider1->getKey(),
            'external_id' => '1',
            'name' => 'Product 1',
            'price' => 99.99,
            'stock' => 10,
            'description' => 'Description 1',
            'data_hash' => 'hash1',
        ]);

        Product::query()->create([
            'provider_id' => $provider2->getKey(),
            'external_id' => '2',
            'name' => 'Product 2',
            'price' => 199.99,
            'stock' => 5,
            'description' => 'Description 2',
            'data_hash' => 'hash2',
        ]);

        $response = $this->getJson("/api/products?provider_id={$provider1->getKey()}");

        $response->assertStatus(200);
        $this->assertCount(1, $response->json('data'));
        $this->assertEquals($provider1->getKey(), $response->json('data.0.provider_id'));
    }

    public function test_it_searches_products_by_name(): void
    {
        $provider = Provider::query()->create([
            'type' => 'dummyjson',
            'name' => 'DummyJSON',
            'config' => ['base_url' => 'https://dummyjson.com'],
            'is_active' => true,
        ]);

        Product::query()->create([
            'provider_id' => $provider->getKey(),
            'external_id' => '1',
            'name' => 'iPhone',
            'price' => 99.99,
            'stock' => 10,
            'description' => 'Apple phone',
            'data_hash' => 'hash1',
        ]);

        Product::query()->create([
            'provider_id' => $provider->getKey(),
            'external_id' => '2',
            'name' => 'Samsung Phone',
            'price' => 199.99,
            'stock' => 5,
            'description' => 'Samsung phone',
            'data_hash' => 'hash2',
        ]);

        Product::query()->create([
            'provider_id' => $provider->getKey(),
            'external_id' => '3',
            'name' => 'Laptop',
            'price' => 999.99,
            'stock' => 3,
            'description' => 'Gaming laptop',
            'data_hash' => 'hash3',
        ]);

        $response = $this->getJson('/api/products?search=Phone');

        $response->assertStatus(200);
        $this->assertCount(2, $response->json('data'));
        $this->assertStringContainsString('Phone', $response->json('data.0.name'));
        $this->assertStringContainsString('Phone', $response->json('data.1.name'));
    }

    public function test_it_searches_products_by_description(): void
    {
        $provider = Provider::query()->create([
            'type' => 'dummyjson',
            'name' => 'DummyJSON',
            'config' => ['base_url' => 'https://dummyjson.com'],
            'is_active' => true,
        ]);

        Product::query()->create([
            'provider_id' => $provider->getKey(),
            'external_id' => '1',
            'name' => 'Product 1',
            'price' => 99.99,
            'stock' => 10,
            'description' => 'Gaming laptop',
            'data_hash' => 'hash1',
        ]);

        Product::query()->create([
            'provider_id' => $provider->getKey(),
            'external_id' => '2',
            'name' => 'Product 2',
            'price' => 199.99,
            'stock' => 5,
            'description' => 'Office laptop',
            'data_hash' => 'hash2',
        ]);

        $response = $this->getJson('/api/products?search=laptop');

        $response->assertStatus(200);
        $this->assertCount(2, $response->json('data'));
    }

    public function test_it_respects_per_page_limit(): void
    {
        $response = $this->getJson('/api/products?per_page=200');

        $response->assertStatus(200);
        $this->assertEquals(100, $response->json('meta.per_page'));
    }

    public function test_it_returns_empty_list_when_no_products(): void
    {
        $response = $this->getJson('/api/products');

        $response->assertStatus(200)
            ->assertJson([
                'success' => true,
                'data' => [],
            ]);

        $this->assertEquals(0, $response->json('meta.total'));
    }

    public function test_it_combines_provider_filter_and_search(): void
    {
        $provider1 = Provider::query()->create([
            'type' => 'dummyjson',
            'name' => 'DummyJSON',
            'config' => ['base_url' => 'https://dummyjson.com'],
            'is_active' => true,
        ]);

        $provider2 = Provider::query()->create([
            'type' => 'fakestoreapi',
            'name' => 'FakeStore API',
            'config' => ['base_url' => 'https://fakestoreapi.com'],
            'is_active' => true,
        ]);

        Product::query()->create([
            'provider_id' => $provider1->getKey(),
            'external_id' => '1',
            'name' => 'iPhone',
            'price' => 99.99,
            'stock' => 10,
            'description' => 'Apple phone',
            'data_hash' => 'hash1',
        ]);

        Product::query()->create([
            'provider_id' => $provider2->getKey(),
            'external_id' => '2',
            'name' => 'iPhone Case',
            'price' => 19.99,
            'stock' => 20,
            'description' => 'Phone case',
            'data_hash' => 'hash2',
        ]);

        $response = $this->getJson("/api/products?provider_id={$provider1->getKey()}&search=iPhone");

        $response->assertStatus(200);
        $this->assertCount(1, $response->json('data'));
        $this->assertEquals($provider1->getKey(), $response->json('data.0.provider_id'));
    }
}
