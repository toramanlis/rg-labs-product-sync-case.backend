<?php

namespace Database\Seeders;

use App\Models\Provider;
use Illuminate\Database\Seeder;

class ProviderSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        Provider::query()->updateOrCreate(
            ['type' => 'dummyjson'],
            [
                'name' => 'DummyJSON',
                'config' => [
                    'base_url' => env('DUMMYJSON_BASE_URL', 'https://dummyjson.com'),
                    'timeout_seconds' => (int) env('DUMMYJSON_TIMEOUT_SECONDS', 10),
                ],
                'is_active' => true,
            ]
        );

        Provider::query()->updateOrCreate(
            ['type' => 'fakestoreapi'],
            [
                'name' => 'FakeStore API',
                'config' => [
                    'base_url' => env('FAKESTOREAPI_BASE_URL', 'https://fakestoreapi.com'),
                    'timeout_seconds' => (int) env('FAKESTOREAPI_TIMEOUT_SECONDS', 10),
                ],
                'is_active' => true,
            ]
        );
    }
}
