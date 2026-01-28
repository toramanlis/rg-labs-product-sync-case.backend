<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class FailedJobSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $failedJobs = [
            [
                'uuid' => Str::uuid()->toString(),
                'connection' => 'redis',
                'queue' => 'default',
                'payload' => json_encode([
                    'uuid' => Str::uuid()->toString(),
                    'displayName' => 'App\\Jobs\\SyncProductsJob',
                    'job' => 'Illuminate\\Queue\\CallQueuedHandler@call',
                    'maxTries' => 3,
                    'data' => [
                        'commandName' => 'App\\Jobs\\SyncProductsJob',
                    ],
                ]),
                'exception' => json_encode([
                    'exception' => 'Illuminate\\Http\\Client\\ConnectionException',
                    'message' => 'Connection timeout after 10 seconds',
                    'file' => '/var/www/html/backend/vendor/laravel/framework/src/Illuminate/Http/Client/Connection.php',
                    'line' => 145,
                    'trace' => [
                        '#0 /var/www/html/backend/app/Services/Sync/ProductSynchronizer.php(62): Illuminate\\Http\\Client\\Connection->send()',
                        '#1 /var/www/html/backend/app/Jobs/SyncProductsJob.php(60): App\\Services\\Sync\\ProductSynchronizer->synchronizeAll()',
                    ],
                ]),
                'failed_at' => now()->subHours(2),
            ],
            [
                'uuid' => Str::uuid()->toString(),
                'connection' => 'redis',
                'queue' => 'default',
                'payload' => json_encode([
                    'uuid' => Str::uuid()->toString(),
                    'displayName' => 'App\\Jobs\\SyncSingleProductJob',
                    'job' => 'Illuminate\\Queue\\CallQueuedHandler@call',
                    'maxTries' => 3,
                    'data' => [
                        'commandName' => 'App\\Jobs\\SyncSingleProductJob',
                    ],
                ]),
                'exception' => json_encode([
                    'exception' => 'Illuminate\\Http\\Client\\RequestException',
                    'message' => 'HTTP request returned status code 404',
                    'file' => '/var/www/html/backend/vendor/laravel/framework/src/Illuminate/Http/Client/Response.php',
                    'line' => 312,
                    'trace' => [
                        '#0 /var/www/html/backend/app/Services/Sync/ProductSynchronizer.php(45): Illuminate\\Http\\Client\\Response->throw()',
                        '#1 /var/www/html/backend/app/Jobs/SyncSingleProductJob.php(55): App\\Services\\Sync\\ProductSynchronizer->synchronizeSingle()',
                    ],
                ]),
                'failed_at' => now()->subDays(1),
            ],
            [
                'uuid' => Str::uuid()->toString(),
                'connection' => 'redis',
                'queue' => 'default',
                'payload' => json_encode([
                    'uuid' => Str::uuid()->toString(),
                    'displayName' => 'App\\Jobs\\SyncAllProvidersJob',
                    'job' => 'Illuminate\\Queue\\CallQueuedHandler@call',
                    'maxTries' => 3,
                    'data' => [
                        'commandName' => 'App\\Jobs\\SyncAllProvidersJob',
                    ],
                ]),
                'exception' => json_encode([
                    'exception' => 'Illuminate\\Database\\QueryException',
                    'message' => 'SQLSTATE[23000]: Integrity constraint violation: 1062 Duplicate entry',
                    'file' => '/var/www/html/backend/vendor/laravel/framework/src/Illuminate/Database/Connection.php',
                    'line' => 838,
                    'trace' => [
                        '#0 /var/www/html/backend/app/Repositories/SyncLogRepository.php(48): Illuminate\\Database\\Connection->statement()',
                        '#1 /var/www/html/backend/app/Jobs/SyncAllProvidersJob.php(42): App\\Repositories\\SyncLogRepository->linkProducts()',
                    ],
                ]),
                'failed_at' => now()->subHours(5),
            ],
            [
                'uuid' => Str::uuid()->toString(),
                'connection' => 'redis',
                'queue' => 'high',
                'payload' => json_encode([
                    'uuid' => Str::uuid()->toString(),
                    'displayName' => 'App\\Jobs\\SyncProductsJob',
                    'job' => 'Illuminate\\Queue\\CallQueuedHandler@call',
                    'maxTries' => 3,
                    'data' => [
                        'commandName' => 'App\\Jobs\\SyncProductsJob',
                    ],
                ]),
                'exception' => json_encode([
                    'exception' => 'GuzzleHttp\\Exception\\ServerException',
                    'message' => 'Server error: `500 Internal Server Error`',
                    'file' => '/var/www/html/backend/vendor/guzzlehttp/guzzle/src/Exception/RequestException.php',
                    'line' => 113,
                    'trace' => [
                        '#0 /var/www/html/backend/vendor/guzzlehttp/guzzle/src/Middleware.php(66): GuzzleHttp\\Exception\\RequestException::create()',
                        '#1 /var/www/html/backend/app/Services/Sync/ProductSynchronizer.php(58): GuzzleHttp\\Middleware::GuzzleHttp\\{closure}()',
                    ],
                ]),
                'failed_at' => now()->subMinutes(30),
            ],
            [
                'uuid' => Str::uuid()->toString(),
                'connection' => 'database',
                'queue' => 'default',
                'payload' => json_encode([
                    'uuid' => Str::uuid()->toString(),
                    'displayName' => 'App\\Jobs\\SyncSingleProductJob',
                    'job' => 'Illuminate\\Queue\\CallQueuedHandler@call',
                    'maxTries' => 3,
                    'data' => [
                        'commandName' => 'App\\Jobs\\SyncSingleProductJob',
                    ],
                ]),
                'exception' => json_encode([
                    'exception' => 'InvalidArgumentException',
                    'message' => 'Provider is not active',
                    'file' => '/var/www/html/backend/app/Jobs/SyncProductsJob.php',
                    'line' => 31,
                    'trace' => [
                        '#0 /var/www/html/backend/app/Jobs/SyncSingleProductJob.php(35): App\\Jobs\\SyncProductsJob->__construct()',
                    ],
                ]),
                'failed_at' => now()->subDays(2),
            ],
        ];

        foreach ($failedJobs as $job) {
            DB::table('failed_jobs')->insert($job);
        }
    }
}
