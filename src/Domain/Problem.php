<?php

declare(strict_types=1);

namespace App\Domain;

use Symfony\Component\HttpKernel\Exception\HttpException;

final class Problem extends HttpException
{
    public function __construct(string $message, int $status = 400)
    {
        parent::__construct($status, $message);
    }
}
