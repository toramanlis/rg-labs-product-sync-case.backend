<?php

namespace App\Enums;

enum JobStatus: int
{
    case Pending = 0;
    case Running = 1;
    case Cancelled = 2;
    case Failed = 3;
    case Completed = 4;
}
