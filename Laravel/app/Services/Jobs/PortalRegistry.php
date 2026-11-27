<?php

namespace App\Services\Jobs;

final class PortalRegistry
{
    /** @var list<PortalAdapter> */
    private array $adapters = [];

    public function register(PortalAdapter $adapter): void
    {
        $this->adapters[$adapter->key()] = $adapter;
    }

    public function identify(string $url): string
    {
        $host = strtolower((string) parse_url($url, PHP_URL_HOST));
        foreach ($this->adapters as $adapter) {
            foreach ($adapter->domains() as $domain) {
                if ($host === $domain || str_ends_with($host, '.'.strtolower($domain))) {
                    return $adapter->key();
                }
            }
        }

        return 'Company site';
    }

    public function availableAdapters(): array
    {
        return array_map(static fn (PortalAdapter $adapter): array => [
            'name' => $adapter->key(),
            'automation_enabled' => $adapter->automationEnabled(),
        ], array_values($this->adapters));
    }
}
