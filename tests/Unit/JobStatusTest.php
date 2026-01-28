<?php

namespace Tests\Unit;

use App\Enums\JobStatus;
use Tests\TestCase;

class JobStatusTest extends TestCase
{
    public function test_all_job_status_values_exist(): void
    {
        $this->assertSame(0, JobStatus::Pending->value);
        $this->assertSame(1, JobStatus::Running->value);
        $this->assertSame(2, JobStatus::Cancelled->value);
        $this->assertSame(3, JobStatus::Failed->value);
        $this->assertSame(4, JobStatus::Completed->value);

        $this->assertSame('Pending', JobStatus::Pending->name);
        $this->assertSame('Running', JobStatus::Running->name);
        $this->assertSame('Cancelled', JobStatus::Cancelled->name);
        $this->assertSame('Failed', JobStatus::Failed->name);
        $this->assertSame('Completed', JobStatus::Completed->name);
    }
}
