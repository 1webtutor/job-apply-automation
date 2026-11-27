<?php

namespace App\Exceptions;

use Symfony\Component\HttpKernel\Exception\HttpException;

final class PlanLimitExceeded extends HttpException
{
    public function __construct(
        public readonly string $metric,
        public readonly int $limit,
    ) {
        parent::__construct(429, "The organization has reached its {$metric} plan limit ({$limit}).");
    }
}
