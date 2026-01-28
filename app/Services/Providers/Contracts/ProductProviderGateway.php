<?php

namespace App\Services\Providers\Contracts;

interface ProductProviderGateway
{
    /**
     * Returns provider "type" string (e.g. dummyjson).
     */
    public static function type(): string;

    /**
     * Fetch list of products from provider.
     *
     * @return array<int, array<string, mixed>>
     */
    public function fetchProducts(): array;

    /**
     * Fetch a single product by external id.
     *
     * @return array<string, mixed>
     */
    public function fetchProduct(string $externalId): array;
}
