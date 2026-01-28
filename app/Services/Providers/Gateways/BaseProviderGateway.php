<?php

namespace App\Services\Providers\Gateways;

use App\Enums\AlertType;
use App\Models\Provider;
use App\Services\Providers\Contracts\ProductProviderGateway;
use Illuminate\Http\Client\Response;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Validator;
use InvalidArgumentException;
use RuntimeException;

abstract class BaseProviderGateway implements ProductProviderGateway
{
    protected array $config;

    /**
     * Get validation rules for the gateway config.
     *
     * @return array<string, string|array<string, mixed>>
     */
    abstract protected function getRules(): array;

    protected function validateConfig(): void
    {
        $validator = Validator::make($this->config, $this->getRules());

        if ($validator->fails()) {
            $errors = $validator->errors()->all();
            throw new InvalidArgumentException('Provider config validation failed: ' . implode(' ', $errors));
        }
    }

    public function __construct(
        protected readonly Provider $provider,
    ) {
        $defaultConfig = Config::get('providers.gateways.' . $provider->type) ?? [];
        $this->config = [...$defaultConfig, ...$provider->config];
        $this->validateConfig();
    }

    /**
     * @param array<string, mixed> $query
     * @param array<string, mixed> $data
     * @param array<string, string> $headers
     * @return array<string, mixed>
     */
    protected function call(
        string $method,
        string $path,
        array $query = [],
        array $data = [],
        array $headers = [],
    ): array {
        $baseUrl = rtrim($this->config['base_url'], '/');
        $path = ltrim($path, '/');
        $url = "{$baseUrl}/{$path}";

        for ($attempt = 0; $attempt < $this->config['max_attempts']; $attempt++) {
            $this->delayForRateLimit();

            /** @var Response $response */
            $response = Http::timeout($this->config['timeout_seconds'])
                ->acceptJson()
                ->withQueryParameters($query)
                ->withHeaders($headers)
                ->send($method, $url, $data);

            if ($response->successful()) {
                return $response->json();
            }

            if ($response->status() === 429) {
                usleep($this->config['backoff_factor'] ** $attempt * 1000000);
            }
        }

        Log::channel('alert_log')->alert('API gateway exhausted max attempts', [
            'alert_type' => AlertType::ConsecutiveApiErrors->value,
            'provider_id' => $this->provider->getKey(),
            'provider_name' => $this->provider->name,
            'provider_type' => $this->provider->type,
            'url' => $url,
            'method' => $method,
            'max_attempts' => $this->config['max_attempts'],
        ]);

        throw new RuntimeException('Exhausted max attempts to fetch data');
    }

    protected function delayForRateLimit(): void
    {
        $rateTrackingKey = Config::get('providers.sync.rate_tracking_key_prefix') . ':' . $this->provider->type;
        $rateTracking = Cache::get($rateTrackingKey, []);

        $now = Carbon::now();
        foreach ($rateTracking as $requestTime) {
            $timeSince = $now->diffInMicroseconds($requestTime);
            if ($timeSince > $this->config['rate_tracking_period'] * 1000000) {
                array_shift($rateTracking);
            }
        }

        while (count($rateTracking) > $this->config['max_requests_per_period']) {
            array_shift($rateTracking);
        }

        if (count($rateTracking) == $this->config['max_requests_per_period']) {
            $lastRequestTime = array_shift($rateTracking);
            $timeSince = $now->diffInMicroseconds($lastRequestTime);
            $delay = $this->config['rate_tracking_period'] * 1000000 - $timeSince;

            if ($delay > 0) {
                usleep($delay);
            }
        }

        $rateTracking[] = Carbon::now();
        Cache::put($rateTrackingKey, $rateTracking, $this->config['rate_tracking_period']);
    }
}
