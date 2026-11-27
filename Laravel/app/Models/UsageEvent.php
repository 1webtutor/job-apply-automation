<?php

namespace App\Models;

use App\Models\Concerns\TenantModel;

class UsageEvent extends TenantModel
{
    public $timestamps = false;

    protected $guarded = ['id', 'organization_id'];

    protected function casts(): array
    {
        return ['context' => 'array', 'recorded_at' => 'datetime'];
    }
}
