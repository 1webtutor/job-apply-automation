<?php

namespace App\Services\AI;

use App\Models\AiProviderConnection;
use Illuminate\Support\Facades\Http;
use UnexpectedValueException;

abstract class OpenAiCompatibleProvider implements AiProvider
{
    abstract protected function endpoint(): string;

    abstract protected function defaultModel(): string;

    public function requiresCredentials(): bool
    {
        return true;
    }

    public function complete(AiProviderConnection $connection, string $prompt): AiCompletion
    {
        $apiKey = $connection->credentials;
        if (! $apiKey) {
            throw new \LogicException('The AI provider credential is not configured.');
        }

        $model = $connection->configuration['model'] ?? $this->defaultModel();
        $response = Http::withToken($apiKey)
            ->acceptJson()
            ->asJson()
            ->connectTimeout(10)
            ->timeout(45)
            ->post($this->endpoint(), [
                'model' => $model,
                'messages' => [['role' => 'user', 'content' => $prompt]],
                'stream' => false,
            ])
            ->throw()
            ->json();
        $text = data_get($response, 'choices.0.message.content');
        if (! is_string($text) || trim($text) === '') {
            throw new UnexpectedValueException('The AI provider returned no completion text.');
        }

        return new AiCompletion(
            $text,
            data_get($response, 'model', $model),
            data_get($response, 'choices.0.finish_reason'),
        );
    }
}
