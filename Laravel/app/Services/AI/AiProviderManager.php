<?php

namespace App\Services\AI;

use App\Models\AiProviderConnection;
use App\Services\AI\Providers\ClaudeProvider;
use App\Services\AI\Providers\GeminiProvider;
use App\Services\AI\Providers\OllamaProvider;
use App\Services\AI\Providers\OpenAiProvider;
use App\Services\AI\Providers\OpenRouterProvider;
use App\Services\Tenancy\UsageMeter;
use LogicException;
use UnexpectedValueException;

final class AiProviderManager
{
    /** @return array<string, AiProvider> */
    public function all(): array
    {
        $providers = [
            new GeminiProvider,
            new OpenRouterProvider,
            new ClaudeProvider,
            new OpenAiProvider,
            new OllamaProvider,
        ];

        $result = [];
        foreach ($providers as $provider) {
            $result[$provider->key()] = $provider;
        }

        return $result;
    }

    public function get(string $key): AiProvider
    {
        return $this->all()[$key]
            ?? throw new UnexpectedValueException('Unsupported AI provider.');
    }

    public function complete(string $key, string $prompt): AiCompletion
    {
        $provider = $this->get($key);
        $connection = AiProviderConnection::query()
            ->where('provider', $key)
            ->where('is_enabled', true)
            ->first();
        if (! $connection) {
            throw new LogicException('This AI provider is not enabled for the workspace.');
        }
        if ($provider->requiresCredentials() && ! $connection->credentials) {
            throw new LogicException('The AI provider credential is not configured.');
        }

        app(UsageMeter::class)->consume('ai_requests', context: ['provider' => $key]);

        return $provider->complete($connection, $prompt);
    }
}
