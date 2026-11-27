<?php

namespace App\Services\AI;

use App\Models\AiProviderConnection;

interface AiProvider
{
    public function key(): string;

    public function requiresCredentials(): bool;

    public function complete(AiProviderConnection $connection, string $prompt): AiCompletion;
}
