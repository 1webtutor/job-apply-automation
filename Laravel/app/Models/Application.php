<?php

namespace App\Models;

use App\Models\Concerns\TenantModel;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class Application extends TenantModel
{
    use SoftDeletes;

    public const STATUSES = [
        'saved', 'applied', 'viewed', 'screening', 'technical_round',
        'manager_round', 'hr_round', 'rejected', 'offer', 'accepted', 'declined',
    ];

    protected function casts(): array
    {
        return ['applied_at' => 'datetime', 'follow_up_at' => 'datetime'];
    }

    public function job(): BelongsTo
    {
        return $this->belongsTo(Job::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function resume(): BelongsTo
    {
        return $this->belongsTo(Document::class, 'resume_document_id');
    }

    public function coverLetter(): BelongsTo
    {
        return $this->belongsTo(Document::class, 'cover_letter_document_id');
    }

    public function statusHistory(): HasMany
    {
        return $this->hasMany(ApplicationStatusHistory::class)->orderByDesc('created_at');
    }

    public function interviews(): HasMany
    {
        return $this->hasMany(Interview::class)->orderBy('starts_at');
    }
}
