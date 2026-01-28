<?php

namespace Tests\Unit;

use App\Entities\ProductData;
use App\Models\Provider;
use App\Services\Providers\Contracts\ProductProviderGateway;
use App\Services\Providers\Contracts\ProductTransformer;
use App\Services\Providers\ProductTransformerFactory;
use App\Services\Providers\ProviderAdapter;
use App\Services\Providers\ProviderGatewayFactory;
use Mockery;
use Tests\TestCase;

class ProviderAdapterTest extends TestCase
{
    protected function tearDown(): void
    {
        Mockery::close();
        parent::tearDown();
    }

    public function test_it_fetches_products_and_transforms_them(): void
    {
        $provider = Mockery::mock(Provider::class);
        $gatewayFactory = Mockery::mock(ProviderGatewayFactory::class);
        $transformerFactory = Mockery::mock(ProductTransformerFactory::class);

        $gateway = Mockery::mock(ProductProviderGateway::class);
        $transformer = Mockery::mock(ProductTransformer::class);

        $gatewayFactory->shouldReceive('make')
            ->once()
            ->with($provider)
            ->andReturn($gateway);

        $transformerFactory->shouldReceive('make')
            ->once()
            ->with($provider)
            ->andReturn($transformer);

        $rawData1 = ['id' => 1, 'title' => 'Product 1', 'price' => 10.0, 'stock' => 5, 'description' => 'Desc 1'];
        $rawData2 = ['id' => 2, 'title' => 'Product 2', 'price' => 20.0, 'stock' => 10, 'description' => 'Desc 2'];

        $gateway->shouldReceive('fetchProducts')
            ->once()
            ->andReturn([$rawData1, $rawData2]);

        $product1 = new ProductData('1', 'Product 1', 10.0, 5, 'Desc 1');
        $product2 = new ProductData('2', 'Product 2', 20.0, 10, 'Desc 2');

        $transformer->shouldReceive('setRawData')
            ->once()
            ->with($rawData1)
            ->andReturnSelf();

        $transformer->shouldReceive('setRawData')
            ->once()
            ->with($rawData2)
            ->andReturnSelf();

        $transformer->shouldReceive('toEntity')
            ->once()
            ->andReturn($product1);

        $transformer->shouldReceive('toEntity')
            ->once()
            ->andReturn($product2);

        $adapter = new ProviderAdapter($provider, $gatewayFactory, $transformerFactory);

        $result = $adapter->fetchProducts();

        $this->assertCount(2, $result);
        $this->assertInstanceOf(ProductData::class, $result[0]);
        $this->assertInstanceOf(ProductData::class, $result[1]);
    }

    public function test_it_handles_null_items_in_fetch_products(): void
    {
        $provider = Mockery::mock(Provider::class);
        $gatewayFactory = Mockery::mock(ProviderGatewayFactory::class);
        $transformerFactory = Mockery::mock(ProductTransformerFactory::class);

        $gateway = Mockery::mock(ProductProviderGateway::class);
        $transformer = Mockery::mock(ProductTransformer::class);

        $gatewayFactory->shouldReceive('make')
            ->once()
            ->with($provider)
            ->andReturn($gateway);

        $transformerFactory->shouldReceive('make')
            ->once()
            ->with($provider)
            ->andReturn($transformer);

        $rawData1 = ['id' => 1, 'title' => 'Product 1', 'price' => 10.0, 'stock' => 5, 'description' => 'Desc 1'];

        $gateway->shouldReceive('fetchProducts')
            ->once()
            ->andReturn([$rawData1, null]);

        $product1 = new ProductData('1', 'Product 1', 10.0, 5, 'Desc 1');

        $transformer->shouldReceive('setRawData')
            ->once()
            ->with($rawData1)
            ->andReturnSelf();

        $transformer->shouldReceive('setRawData')
            ->once()
            ->with([])
            ->andReturnSelf();

        $transformer->shouldReceive('toEntity')
            ->twice()
            ->andReturn($product1);

        $adapter = new ProviderAdapter($provider, $gatewayFactory, $transformerFactory);

        $result = $adapter->fetchProducts();

        $this->assertCount(2, $result);
    }

    public function test_it_fetches_single_product_and_transforms_it(): void
    {
        $provider = Mockery::mock(Provider::class);
        $gatewayFactory = Mockery::mock(ProviderGatewayFactory::class);
        $transformerFactory = Mockery::mock(ProductTransformerFactory::class);

        $gateway = Mockery::mock(ProductProviderGateway::class);
        $transformer = Mockery::mock(ProductTransformer::class);

        $gatewayFactory->shouldReceive('make')
            ->once()
            ->with($provider)
            ->andReturn($gateway);

        $transformerFactory->shouldReceive('make')
            ->once()
            ->with($provider)
            ->andReturn($transformer);

        $rawData = ['id' => 1, 'title' => 'Product 1', 'price' => 10.0, 'stock' => 5, 'description' => 'Desc 1'];

        $gateway->shouldReceive('fetchProduct')
            ->once()
            ->with('1')
            ->andReturn($rawData);

        $product = new ProductData('1', 'Product 1', 10.0, 5, 'Desc 1');

        $transformer->shouldReceive('setRawData')
            ->once()
            ->with($rawData)
            ->andReturnSelf();

        $transformer->shouldReceive('toEntity')
            ->once()
            ->andReturn($product);

        $adapter = new ProviderAdapter($provider, $gatewayFactory, $transformerFactory);

        $result = $adapter->fetchProduct('1');

        $this->assertInstanceOf(ProductData::class, $result);
        $this->assertSame('1', $result->externalId);
    }
}
