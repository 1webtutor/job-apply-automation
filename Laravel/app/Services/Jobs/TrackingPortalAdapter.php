<?php

namespace App\Services\Jobs;

final readonly class TrackingPortalAdapter implements PortalAdapter
{
    /**
     * @param  list<string>  $domains
     */
    public function __construct(
        private string $portal,
        private array $domains,
    ) {}

    public function key(): string
    {
        return $this->portal;
    }

    public function domains(): array
    {
        return $this->domains;
    }

    public function automationEnabled(): bool
    {
        return false;
    }
}
