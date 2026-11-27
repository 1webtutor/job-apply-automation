<?php

namespace App\Services\Tenancy;

use App\Tenancy\TenantContext;
use Illuminate\Database\Eloquent\Model;
use Spatie\Activitylog\Models\Activity;

final class TenantActivity
{
    public function record(string $event, string $description, ?Model $subject = null, array $properties = []): Activity
    {
        return activity($event)
            ->causedBy(auth()->user())
            ->performedOn($subject)
            ->withProperties([
                ...$properties,
                'organization_id' => app(TenantContext::class)->id(),
            ])
            ->log($description);
    }
}
