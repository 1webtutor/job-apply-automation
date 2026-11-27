<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Plan extends Model
{
    protected $guarded = ['id'];

    protected function casts(): array
    {
        return ['limits' => 'array', 'is_active' => 'boolean'];
    }

    public function organizations(): HasMany
    {
        return $this->hasMany(Organization::class);
    }
}
