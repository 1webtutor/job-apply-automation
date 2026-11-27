<?php

namespace App\Models;

use App\Models\Concerns\TenantModel;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class InterviewTurn extends TenantModel
{
    protected function casts(): array
    {
        return [
            'question' => 'encrypted',
            'screen_context' => 'encrypted',
            'answer' => 'encrypted',
            'bullet_points' => 'array',
            'latency_ms' => 'integer',
        ];
    }

    public function session(): BelongsTo
    {
        return $this->belongsTo(InterviewSession::class, 'interview_session_id');
    }
}
