<?php

namespace App\Models;

use App\Models\Concerns\TenantModel;

class AutomationConnection extends TenantModel
{
    protected function casts(): array
    {
        return ['configuration' => 'array'];
    }
}
