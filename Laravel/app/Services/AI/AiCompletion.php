<?php

namespace App\Services\AI;

final readonly class AiCompletion
{
    public function __construct(
        public string $text,
        public ?string $model = null,
        public ?string $finishReason = null,
    ) {}
}
