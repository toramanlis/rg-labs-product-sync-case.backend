<?php

namespace App\Services\Providers\Transformers;

use App\Entities\ProductData;
use App\Services\Providers\Contracts\ProductTransformer;
use Illuminate\Support\Facades\Validator;
use InvalidArgumentException;

abstract class BaseProductTransformer implements ProductTransformer
{
    protected array $rawData;

    public function setRawData(array $rawData): static
    {
        $this->rawData = $rawData;
        if (! isset($this->rawData)) {
            throw new InvalidArgumentException('No raw data set. Call setData() before validateData().');
        }

        Validator::make($this->rawData, static::rules())->validate();
        return $this;
    }

    public function toEntity(): ProductData
    {
        return new ProductData(
            externalId: $this->getExternalId(),
            name: $this->getName(),
            price: $this->getPrice(),
            stock: $this->getStock(),
            description: $this->getDescription(),
        );
    }
}
