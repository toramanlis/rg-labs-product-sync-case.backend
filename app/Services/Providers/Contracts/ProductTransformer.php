<?php

namespace App\Services\Providers\Contracts;

use App\Entities\ProductData;

interface ProductTransformer
{
    public static function type(): string;

    public static function rules(): array;

    public function setRawData(array $rawData): static;

    public function getExternalId(): string;

    public function getName(): string;

    public function getPrice(): float;

    public function getStock(): int;

    public function getDescription(): string;

    public function toEntity(): ProductData;
}
