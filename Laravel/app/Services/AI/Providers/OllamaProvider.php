<?php

namespace App\Services\AI\Providers;

use App\Models\AiProviderConnection;
use App\Services\AI\AiCompletion;
use App\Services\AI\AiProvider;
use Illuminate\Support\Facades\Http;
use UnexpectedValueException;

final class OllamaProvider implements AiProvider
{
    public function key(): string
    {
        return 'ollama';
    }

    public function requiresCredentials(): bool
    {
        return false;
    }

    public function complete(AiProviderConnection $connection, string $prompt): AiCompletion
    {
        $endpoint = rtrim((string) config('services.ollama.url'), '/');
        if ($endpoint === '') {
            throw new \LogicException('OLLAMA_BASE_URL must be configured by the server administrator.');
        }
        $model = $connection->configuration['model'] ?? 'llama3.2';
        $response = Http::acceptJson()
            ->asJson()
            ->connectTimeout(10)
            ->timeout(120)
            ->post($endpoint.'/api/chat', [
                'model' => $model,
                'messages' => [['role' => 'user', 'content' => $prompt]],
                'stream' => false,
            ])
            ->throw()
            ->json();
        $text = data_get($response, 'message.content');
        if (! is_string($text) || trim($text) === '') {
            throw new UnexpectedValueException('The AI provider returned no completion text.');
        }

        return new AiCompletion($text, data_get($response, 'model', $model), data_get($response, 'done_reason'));
    }
}
