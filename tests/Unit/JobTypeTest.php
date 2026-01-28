<?php

namespace Tests\Unit;

use App\Enums\JobType;
use Tests\TestCase;

class JobTypeTest extends TestCase
{
    public function test_bulk_job_type_has_correct_value(): void
    {
        $this->assertSame('bulk', JobType::Bulk->value);
    }

    public function test_single_job_type_has_correct_value(): void
    {
        $this->assertSame('single', JobType::Single->value);
    }
}
