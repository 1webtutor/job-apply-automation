<?php

namespace App\Models\Concerns;

use Illuminate\Database\Eloquent\Model;

abstract class TenantModel extends Model
{
    use BelongsToTenant;

    protected $guarded = ['id', 'organization_id'];
}
