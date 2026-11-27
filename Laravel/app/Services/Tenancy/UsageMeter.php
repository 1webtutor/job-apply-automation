<?php

namespace App\Services\Tenancy;

use App\Exceptions\PlanLimitExceeded;
use App\Models\Organization;
use App\Models\UsageEvent;
use App\Tenancy\TenantContext;
use Illuminate\Support\Facades\DB;
use LogicException;
use Symfony\Component\HttpKernel\Exception\AccessDeniedHttpException;

final class UsageMeter
{
    public function consume(string $metric, int $quantity = 1, array $context = []): UsageEvent
    {
        if ($quantity < 1) {
            throw new \InvalidArgumentException('Usage quantity must be positive.');
        }

        $organizationId = app(TenantContext::class)->id();

        return DB::transaction(function () use ($metric, $quantity, $context, $organizationId): UsageEvent {
            $organization = Organization::query()
                ->with('plan')
                ->lockForUpdate()
                ->findOrFail($organizationId);
            if ($organization->status !== 'active') {
                throw new AccessDeniedHttpException('This organization is not active.');
            }
            if (! $organization->plan || ! $organization->plan->is_active) {
                throw new LogicException('An active plan is required to record metered usage.');
            }

            $limit = $organization->plan->limits[$metric] ?? null;
            if ($limit !== null) {
                $used = UsageEvent::query()
                    ->where('organization_id', $organizationId)
                    ->where('metric', $metric)
                    ->where('recorded_at', '>=', now()->startOfMonth())
                    ->sum('quantity');
                if ($used + $quantity > (int) $limit) {
                    throw new PlanLimitExceeded($metric, (int) $limit);
                }
            }

            return UsageEvent::query()->create([
                'user_id' => auth()->id(),
                'metric' => $metric,
                'quantity' => $quantity,
                'context' => $context,
                'recorded_at' => now(),
            ]);
        });
    }
}
