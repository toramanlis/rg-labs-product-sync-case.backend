<?php

namespace App\Repositories;

use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Pagination\LengthAwarePaginator as Paginator;
use Illuminate\Support\Facades\DB;

class FailedJobRepository
{
    public function getFailedJobs(int $perPage, string $sortBy, string $sortDirection): LengthAwarePaginator
    {
        $failedJobs = DB::table('failed_jobs')
            ->orderBy($sortBy, $sortDirection)
            ->paginate($perPage);

        $jobs = $failedJobs->map(function ($job) {
            $payload = json_decode($job->payload, true);
            $exception = json_decode($job->exception, true);

            return [
                'id' => $job->id,
                'uuid' => $job->uuid,
                'connection' => $job->connection,
                'queue' => $job->queue,
                'job_class' => $payload['displayName'] ?? null,
                'exception' => $exception['message'] ?? null,
                'exception_class' => $exception['exception'] ?? null,
                'failed_at' => $job->failed_at,
            ];
        });

        return new Paginator(
            $jobs,
            $failedJobs->total(),
            $failedJobs->perPage(),
            $failedJobs->currentPage(),
            ['path' => $failedJobs->path(), 'pageName' => $failedJobs->getPageName()]
        );
    }
}

