<?php

namespace App\Events\Interfaces;

use Throwable;

interface HasException
{
    public function getException(): ?Throwable;
}
