<?php

namespace App\Services\Providers\Transformers;

class DummyJsonProductTransformer extends BaseProductTransformer
{
    public static function type(): string
    {
        return 'dummyjson';
    }

    public static function rules(): array
    {
        return [
            'id' => ['required'],
            'title' => ['required', 'string'],
            'price' => ['required', 'numeric'],
            'stock' => ['required', 'integer'],
            'description' => ['required', 'string'],
        ];
    }

    public function getExternalId(): string
    {
        return (string) $this->rawData['id'];
    }

    public function getName(): string
    {
        return $this->rawData['title'];
    }

    public function getPrice(): float
    {
        return $this->rawData['price'];
    }

    public function getStock(): int
    {
        return $this->rawData['stock'];
    }

    public function getDescription(): string
    {
        return $this->rawData['description'];
    }
}
