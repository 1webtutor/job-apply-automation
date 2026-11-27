<?php

namespace App\Models;

use App\Models\Concerns\TenantModel;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class AutomationRun extends TenantModel
{
    public const MODES = ['assisted', 'auto'];

    public const STATUSES = [
        'queued',
        'claimed',
        'running',
        'paused',
        'ready_to_submit',
        'submitted',
        'failed',
        'cancelled',
    ];

    protected function casts(): array
    {
        return [
            'match_score' => 'integer',
            'filled_fields' => 'array',
            'unresolved_questions' => 'array',
            'logs' => 'array',
            'claimed_at' => 'datetime',
            'started_at' => 'datetime',
            'paused_at' => 'datetime',
            'completed_at' => 'datetime',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function job(): BelongsTo
    {
        return $this->belongsTo(Job::class, 'job_id');
    }

    public function application(): BelongsTo
    {
        return $this->belongsTo(Application::class);
    }

    public function resume(): BelongsTo
    {
        return $this->belongsTo(Document::class, 'resume_document_id');
    }
}
