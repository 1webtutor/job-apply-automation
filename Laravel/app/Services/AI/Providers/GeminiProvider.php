<?php

namespace App\Services\AI\Providers;

use App\Models\AiProviderConnection;
use App\Services\AI\AiCompletion;
use App\Services\AI\AiProvider;
use Illuminate\Support\Facades\Http;
use LogicException;
use UnexpectedValueException;

final class GeminiProvider implements AiProvider
{
    public function key(): string
    {
        return 'gemini';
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
        $model = $connection->configuration['model'] ?? 'gemini-2.0-flash';
        $response = Http::withHeaders(['x-goog-api-key' => $apiKey])
            ->acceptJson()
            ->connectTimeout(10)
            ->timeout(45)
            ->post('https://generativelanguage.googleapis.com/v1beta/models/'.$model.':generateContent', [
                'contents' => [['parts' => [['text' => $prompt]]]],
            ])
            ->throw()
            ->json();
        $parts = data_get($response, 'candidates.0.content.parts', []);
        $text = collect($parts)->pluck('text')->filter(fn ($part) => is_string($part))->implode("\n");
        if ($text === '') {
            throw new UnexpectedValueException('The AI provider returned no completion text.');
        }

        return new AiCompletion($text, $model, data_get($response, 'candidates.0.finishReason'));
    }
}
