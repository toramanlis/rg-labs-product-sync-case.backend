<?php

namespace App\Services\Providers\Gateways;

class DummyJsonGateway extends BaseProviderGateway
{
    public static function type(): string
    {
        return 'dummyjson';
    }

    public function fetchProducts(): array
    {
        return $this->call('GET', 'products')['products'] ?? [];
    }

    public function fetchProduct(string $externalId): array
    {
        return $this->call('GET', 'products/' . urlencode($externalId));
    }

    /**
     * Get validation rules for the gateway config.
     *
     * @return array<string, string|array<string, mixed>>
     */
    protected function getRules(): array
    {
        return [
            'base_url' => ['required', 'string', 'url'],
            'timeout_seconds' => ['required', 'integer', 'min:1'],
            'backoff_factor' => ['required', 'numeric', 'min:1'],
            'max_attempts' => ['required', 'integer', 'min:1'],
            'rate_tracking_period' => ['required', 'numeric', 'min:0.01'],
            'max_requests_per_period' => ['required', 'integer', 'min:1'],
        ];
    }
}
