<?php

namespace App\Models;

use App\Models\Concerns\TenantModel;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class CandidateProfile extends TenantModel
{
    protected function casts(): array
    {
        return [
            'full_name' => 'encrypted',
            'email' => 'encrypted',
            'phone' => 'encrypted',
            'address' => 'encrypted',
            'current_salary' => 'encrypted',
            'expected_salary' => 'encrypted',
            'technical_skills' => 'array',
            'databases' => 'array',
            'frameworks' => 'array',
            'cloud_technologies' => 'array',
            'devops_skills' => 'array',
            'soft_skills' => 'array',
            'education' => 'array',
            'certifications' => 'array',
            'total_experience_years' => 'decimal:2',
            'relevant_experience_years' => 'decimal:2',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
