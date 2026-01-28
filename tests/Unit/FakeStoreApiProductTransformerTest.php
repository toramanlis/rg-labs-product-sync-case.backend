<?php

namespace Tests\Unit;

use App\Entities\ProductData;
use App\Models\Provider;
use App\Services\Providers\Transformers\FakeStoreApiProductTransformer;
use Illuminate\Support\Facades\App;
use Tests\TestCase;

class FakeStoreApiProductTransformerTest extends TestCase
{
    public function test_it_transforms_product_data(): void
    {
        $provider = new Provider();
        $provider->type = 'fakestoreapi';

        $transformer = App::make(FakeStoreApiProductTransformer::class, ['provider' => $provider]);

        $rawData = [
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
        ];

        $transformer->setRawData($rawData);
        $entity = $transformer->toEntity();

        $this->assertInstanceOf(ProductData::class, $entity);
        $this->assertSame('1', $entity->externalId);
        $this->assertSame('Fjallraven - Foldsack No. 1 Backpack', $entity->name);
        $this->assertSame(109.95, $entity->price);
        $this->assertSame(0, $entity->stock); // Always returns 0
        $this->assertSame('Your perfect pack for everyday use', $entity->description);
    }
}
