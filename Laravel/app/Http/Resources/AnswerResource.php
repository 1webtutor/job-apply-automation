<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class AnswerResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'question' => $this->question,
            'answer' => $this->answer,
            'category' => $this->category,
            'confidence' => (float) $this->confidence,
            'approval_status' => $this->approval_status,
            'usage_count' => $this->usage_count,
            'last_used_at' => $this->last_used_at,
            'created_at' => $this->created_at,
            'suggestion_similarity' => $this->when(isset($this->suggestion_similarity), $this->suggestion_similarity),
            'automatically_submitted' => false,
        ];
    }
}
