<?php

namespace Tests\Unit;

use App\Entities\ProductData;
use Tests\TestCase;

class ProductDataTest extends TestCase
{
    public function test_it_creates_product_data_with_all_properties(): void
    {
        $productData = new ProductData(
            externalId: '123',
            name: 'Test Product',
            price: 99.99,
            stock: 10,
            description: 'Test description'
        );

        $this->assertSame('123', $productData->externalId);
        $this->assertSame('Test Product', $productData->name);
        $this->assertSame(99.99, $productData->price);
        $this->assertSame(10, $productData->stock);
        $this->assertSame('Test description', $productData->description);
        $this->assertNotEmpty($productData->hash);
    }

    public function test_it_generates_consistent_hash_for_same_data(): void
    {
        $productData1 = new ProductData(
            externalId: '123',
            name: 'Test Product',
            price: 99.99,
            stock: 10,
            description: 'Test description'
        );

        $productData2 = new ProductData(
            externalId: '123',
            name: 'Test Product',
            price: 99.99,
            stock: 10,
            description: 'Test description'
        );

        $this->assertSame($productData1->hash, $productData2->hash);
    }

    public function test_it_generates_different_hash_for_different_data(): void
    {
        $productData1 = new ProductData(
            externalId: '123',
            name: 'Test Product',
            price: 99.99,
            stock: 10,
            description: 'Test description'
        );

        $productData2 = new ProductData(
            externalId: '123',
            name: 'Test Product',
            price: 100.00,
            stock: 10,
            description: 'Test description'
        );

        $this->assertNotSame($productData1->hash, $productData2->hash);
    }

    public function test_it_converts_to_array(): void
    {
        $productData = new ProductData(
            externalId: '123',
            name: 'Test Product',
            price: 99.99,
            stock: 10,
            description: 'Test description'
        );

        $array = $productData->toArray();

        $this->assertIsArray($array);
        $this->assertSame('123', $array['external_id']);
        $this->assertSame('Test Product', $array['name']);
        $this->assertSame(99.99, $array['price']);
        $this->assertSame(10, $array['stock']);
        $this->assertSame('Test description', $array['description']);
    }

    public function test_hash_excludes_external_id(): void
    {
        $productData1 = new ProductData(
            externalId: '123',
            name: 'Test Product',
            price: 99.99,
            stock: 10,
            description: 'Test description'
        );

        $productData2 = new ProductData(
            externalId: '456',
            name: 'Test Product',
            price: 99.99,
            stock: 10,
            description: 'Test description'
        );

        $this->assertSame($productData1->hash, $productData2->hash);
    }
}
