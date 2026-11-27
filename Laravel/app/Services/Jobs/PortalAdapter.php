<?php

namespace App\Services\Jobs;

interface PortalAdapter
{
    public function key(): string;

    /** @return list<string> */
    public function domains(): array;

    public function automationEnabled(): bool;
}
