<?php

namespace App\Enums;

enum JobType: string
{
    case Bulk = 'bulk';
    case Single = 'single';
}
