<?php

namespace App\Models\Concerns;

use App\Models\Organization;
use App\Tenancy\TenantContext;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use LogicException;

trait BelongsToTenant
{
    protected static function bootBelongsToTenant(): void
    {
        static::addGlobalScope('organization', function (Builder $builder): void {
            $context = app(TenantContext::class);
            $organizationId = $context->id();

            $builder->where(
                $builder->getModel()->qualifyColumn('organization_id'),
                $organizationId,
            );
        });

        static::creating(function (Model $model): void {
            $organizationId = app(TenantContext::class)->id();
            if ($model->organization_id && (int) $model->organization_id !== $organizationId) {
                throw new LogicException('The organization_id does not match the active tenant.');
            }

            $model->organization_id = $organizationId;
        });
    }

    public function organization(): BelongsTo
    {
        return $this->belongsTo(Organization::class);
    }
}
