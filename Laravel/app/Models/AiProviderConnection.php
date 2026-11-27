<?php

namespace App\Models;

use App\Models\Concerns\TenantModel;

class AiProviderConnection extends TenantModel
{
    protected function casts(): array
    {
        return [
            'credentials' => 'encrypted',
            'configuration' => 'array',
            'is_enabled' => 'boolean',
            'last_checked_at' => 'datetime',
        ];
    }

    protected $hidden = ['credentials'];
}
