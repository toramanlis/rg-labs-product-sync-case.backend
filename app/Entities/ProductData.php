<?php

namespace App\Entities;

/**
 * Canonical product entity after provider transformation.
 */
final readonly class ProductData
{
    public readonly string $hash;

    public function __construct(
        public readonly string $externalId,
        public readonly string $name,
        public readonly float $price,
        public readonly int $stock,
        public readonly string $description,
    ) {
        $payload = [
            'name' => $this->name,
            'price' => $this->price,
            'stock' => $this->stock,
            'description' => $this->description,
        ];

        $this->hash = hash('sha256', json_encode($payload) ?: '');
    }

    /**
     * @return array{external_id:string,name:string,price:float,stock:int,description:string}
     */
    public function toArray(): array
    {
        return [
            'external_id' => $this->externalId,
            'name' => $this->name,
            'price' => $this->price,
            'stock' => $this->stock,
            'description' => $this->description,
        ];
    }
}
