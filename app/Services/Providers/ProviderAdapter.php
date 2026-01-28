<?php

namespace App\Services\Providers;

use App\Entities\ProductData;
use App\Models\Provider;
use App\Services\Providers\Contracts\ProductProviderGateway;
use App\Services\Providers\Contracts\ProductTransformer;

class ProviderAdapter
{
    protected ProductProviderGateway $gateway;
    protected ProductTransformer $transformer;

    public function __construct(
        protected Provider $provider,
        ProviderGatewayFactory $gatewayFactory,
        ProductTransformerFactory $transformerFactory,
    ) {
        $this->gateway = $gatewayFactory->make($provider);
        $this->transformer = $transformerFactory->make($provider);
    }

    protected function transform(array $rawData): ProductData
    {
        $this->transformer->setRawData($rawData);
        return $this->transformer->toEntity();
    }

    /**
     * @return array<int, ProductData>
     */
    public function fetchProducts(): array
    {
        $rawData = $this->gateway->fetchProducts();

        $transformedData = [];
        foreach ($rawData as $item) {
            $transformedData[] = $this->transform($item ?? []);
        }

        return $transformedData;
    }

    public function fetchProduct(string $externalId): ProductData
    {
        $rawData = $this->gateway->fetchProduct($externalId);
        return $this->transform($rawData);
    }
}
