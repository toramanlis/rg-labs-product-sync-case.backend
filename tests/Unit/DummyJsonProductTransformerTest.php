<?php

namespace Tests\Unit;

use App\Services\Providers\Transformers\DummyJsonProductTransformer;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

class DummyJsonProductTransformerTest extends TestCase
{
    public function test_it_transforms_valid_dummyjson_product(): void
    {
        $transformer = new DummyJsonProductTransformer();

        $transformer->setRawData([
            'id' => 1,
            'title' => 'Phone',
            'price' => 99.95,
            'stock' => 12,
            'description' => 'Nice phone',
        ]);

        $this->assertSame('1', $transformer->getExternalId());
        $this->assertSame('Phone', $transformer->getName());
        $this->assertSame(99.95, $transformer->getPrice());
        $this->assertSame(12, $transformer->getStock());
        $this->assertSame('Nice phone', $transformer->getDescription());
    }

    public function test_it_throws_validation_exception_for_invalid_data(): void
    {
        $this->expectException(ValidationException::class);

        $transformer = new DummyJsonProductTransformer();
        $transformer->setRawData([
            'id' => 1,
            // missing title
            'price' => 99.95,
            'stock' => 12,
            'description' => 'Nice phone',
        ]);
    }
}
