<?php

namespace App\Services\AI\Providers;

use App\Models\AiProviderConnection;
use App\Services\AI\AiCompletion;
use App\Services\AI\AiProvider;
use Illuminate\Support\Facades\Http;
use LogicException;
use UnexpectedValueException;

final class ClaudeProvider implements AiProvider
{
    public function key(): string
    {
        return 'claude';
    }

    public function requiresCredentials(): bool
    {
        return true;
    }

    public function complete(AiProviderConnection $connection, string $prompt): AiCompletion
    {
        $apiKey = $connection->credentials;
        if (! $apiKey) {
            throw new LogicException('The AI provider credential is not configured.');
        }
        $model = $connection->configuration['model'] ?? 'claude-3-5-haiku-latest';
        $response = Http::withHeaders([
            'x-api-key' => $apiKey,
            'anthropic-version' => '2023-06-01',
        ])->acceptJson()
            ->asJson()
            ->connectTimeout(10)
            ->timeout(45)
            ->post('https://api.anthropic.com/v1/messages', [
                'model' => $model,
                'max_tokens' => 2048,
                'messages' => [['role' => 'user', 'content' => $prompt]],
            ])
            ->throw()
            ->json();
        $text = collect(data_get($response, 'content', []))
            ->where('type', 'text')
            ->pluck('text')
            ->filter(fn ($part) => is_string($part))
            ->implode("\n");
        if ($text === '') {
            throw new UnexpectedValueException('The AI provider returned no completion text.');
        }

        return new AiCompletion($text, data_get($response, 'model', $model), data_get($response, 'stop_reason'));
    }
}
