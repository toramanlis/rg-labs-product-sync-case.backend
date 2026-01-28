<?php

namespace Tests\Unit;

use App\Enums\JobStatus;
use Tests\TestCase;

class JobStatusTest extends TestCase
{
    public function test_all_job_status_values_exist(): void
    {
        $this->assertSame('pending', JobStatus::Pending->value);
        $this->assertSame('running', JobStatus::Running->value);
        $this->assertSame('completed', JobStatus::Completed->value);
        $this->assertSame('failed', JobStatus::Failed->value);
        $this->assertSame('cancelled', JobStatus::Cancelled->value);
    }
}
