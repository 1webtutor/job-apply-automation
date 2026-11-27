<?php

namespace App\Tenancy;

use LogicException;

final class TenantContext
{
    private ?int $organizationId = null;

    public function set(int $organizationId): void
    {
        $this->organizationId = $organizationId;
    }

    public function id(): int
    {
        return $this->organizationId
            ?? throw new LogicException('An organization context is required for tenant data.');
    }
}
