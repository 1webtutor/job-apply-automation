<?php

namespace App\Services\AI\Providers;

use App\Services\AI\OpenAiCompatibleProvider;

final class OpenRouterProvider extends OpenAiCompatibleProvider
{
    public function key(): string
    {
        return 'openrouter';
    }

    protected function endpoint(): string
    {
        return 'https://openrouter.ai/api/v1/chat/completions';
    }

    protected function defaultModel(): string
    {
        return 'google/gemini-2.0-flash-001';
    }
}
