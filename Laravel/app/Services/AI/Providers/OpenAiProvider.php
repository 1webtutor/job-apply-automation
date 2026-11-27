<?php

namespace App\Services\AI\Providers;

use App\Services\AI\OpenAiCompatibleProvider;

final class OpenAiProvider extends OpenAiCompatibleProvider
{
    public function key(): string
    {
        return 'openai';
    }

    protected function endpoint(): string
    {
        return 'https://api.openai.com/v1/chat/completions';
    }

    protected function defaultModel(): string
    {
        return 'gpt-4o-mini';
    }
}
