<?php

namespace App\Models;

use App\Models\Concerns\TenantModel;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class AutomationRule extends TenantModel
{
    public const SUPPORTED_PORTALS = [
        'linkedin',
        'indeed',
        'naukri',
        'workday',
        'lever',
        'greenhouse',
    ];

    protected function casts(): array
    {
        return [
            'min_match_score' => 'integer',
            'max_daily_applies' => 'integer',
            'allowed_portals' => 'array',
            'pause_on_unknown_questions' => 'boolean',
            'pause_before_submit' => 'boolean',
            'auto_use_ai_answers' => 'boolean',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
