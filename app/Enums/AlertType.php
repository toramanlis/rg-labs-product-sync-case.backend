<?php

namespace App\Enums;

enum AlertType: string
{
    case ConsecutiveFailures = 'Consecutive failures';
    case ExcessiveFailedJobs = 'Excessive failed jobs';
    case ExcessivePendingJobs = 'Excessive pending jobs';
    case ConsecutiveApiErrors = 'Consecutive API errors';
}
