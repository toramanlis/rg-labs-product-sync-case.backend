<?php

namespace Tests\Unit;

use App\Entities\ProductData;
use App\Services\Providers\Transformers\BaseProductTransformer;
use App\Services\Providers\Transformers\DummyJsonProductTransformer;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

class BaseProductTransformerTest extends TestCase
{
    public function test_it_validates_raw_data_on_set(): void
    {
        $transformer = new DummyJsonProductTransformer();

        $transformer->setRawData([
            'id' => 1,
            'title' => 'Test Product',
            'price' => 99.99,
            'stock' => 10,
            'description' => 'Test description',
        ]);

        $this->assertSame('1', $transformer->getExternalId());
        $this->assertSame('Test Product', $transformer->getName());
    }

    public function test_it_throws_validation_exception_for_invalid_data(): void
    {
        $transformer = new DummyJsonProductTransformer();

        $this->expectException(ValidationException::class);

        $transformer->setRawData([
            'id' => 1,
            // missing required fields
        ]);
    }

    public function test_it_converts_to_entity(): void
    {
        $transformer = new DummyJsonProductTransformer();

        $transformer->setRawData([
            'id' => 1,
            'title' => 'Test Product',
            'price' => 99.99,
            'stock' => 10,
            'description' => 'Test description',
        ]);

        $entity = $transformer->toEntity();

        $this->assertInstanceOf(ProductData::class, $entity);
        $this->assertSame('1', $entity->externalId);
        $this->assertSame('Test Product', $entity->name);
        $this->assertSame(99.99, $entity->price);
        $this->assertSame(10, $entity->stock);
        $this->assertSame('Test description', $entity->description);
    }

    public function test_set_raw_data_returns_self_for_fluent_interface(): void
    {
        $transformer = new DummyJsonProductTransformer();

        $result = $transformer->setRawData([
            'id' => 1,
            'title' => 'Test Product',
            'price' => 99.99,
            'stock' => 10,
            'description' => 'Test description',
        ]);

        $this->assertSame($transformer, $result);
    }
}
