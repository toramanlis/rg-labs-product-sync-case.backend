<?php

namespace App\Events\Traits;

use Throwable;

trait HasException
{
    protected ?Throwable $exception;

    public function getException(): ?Throwable
    {
        return $this->exception;
    }
}
