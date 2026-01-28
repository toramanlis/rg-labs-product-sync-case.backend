<?php

namespace App\Services\Providers\Transformers;

class FakeStoreApiProductTransformer extends BaseProductTransformer
{
    public static function type(): string
    {
        return 'fakestoreapi';
    }

    public static function rules(): array
    {
        return [
            'id' => ['required'],
            'title' => ['required', 'string'],
            'price' => ['required', 'numeric'],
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
        return 0;
    }

    public function getDescription(): string
    {
        return $this->rawData['description'];
    }
}
