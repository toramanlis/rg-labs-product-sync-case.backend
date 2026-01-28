<?php

return [
    'sync' => [
        'soft_delete_missing' => true,
        'job_overlap_ttl' => 600,
        'job_overlap_dont_release' => true,
        'job_overlap_key_prefix' => 'sync-products-job-overlap',
        'rate_tracking_key_prefix' => 'sync-products-rate-tracking',
        'job_max_attempts' => env('SYNC_JOB_MAX_ATTEMPTS', 3),
        'master_job_period_minutes' => env('SYNC_MASTER_JOB_PERIOD_MINUTES', 5),
        'alert_failure_threshold' => env('SYNC_ALERT_FAILURE_THRESHOLD', 3),
        'alert_failed_jobs_threshold' => env('SYNC_ALERT_FAILED_JOBS_THRESHOLD', 10),
        'alert_pending_jobs_threshold' => env('SYNC_ALERT_PENDING_JOBS_THRESHOLD', 10),
    ],
    'gateways' => [
        'dummyjson' => [
            'base_url' => env('DUMMYJSON_BASE_URL'),
            'timeout_seconds' => env('DUMMYJSON_TIMEOUT_SECONDS', 10),
            'backoff_factor' => env('DUMMYJSON_BACKOFF_FACTOR', 2),
            'max_attempts' => env('DUMMYJSON_MAX_ATTEMPTS', 5),
            'rate_tracking_period' => env('DUMMYJSON_RATE_TRACKING_PERIOD', 1),
            'max_requests_per_period' => env('DUMMYJSON_MAX_REQUESTS_PER_PERIOD', 5),
        ],
        'fakestoreapi' => [
            'base_url' => env('FAKESTOREAPI_BASE_URL', 'https://fakestoreapi.com'),
            'timeout_seconds' => env('FAKESTOREAPI_TIMEOUT_SECONDS', 10),
            'backoff_factor' => env('FAKESTOREAPI_BACKOFF_FACTOR', 2),
            'max_attempts' => env('FAKESTOREAPI_MAX_ATTEMPTS', 5),
            'rate_tracking_period' => env('FAKESTOREAPI_RATE_TRACKING_PERIOD', 1),
            'max_requests_per_period' => env('FAKESTOREAPI_MAX_REQUESTS_PER_PERIOD', 5),
        ],
    ],
];
