<?php

namespace App\Http\Controllers;

use App\Models\Organization;
use App\Models\Plan;
use App\Models\User;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Support\Facades\Log;
use Laravel\Cashier\Http\Controllers\WebhookController;

class BillingWebhookController extends WebhookController
{
    protected function handleCustomerSubscriptionCreated(array $payload)
    {
        $response = parent::handleCustomerSubscriptionCreated($payload);
        $this->syncOrganizationPlan($payload);

        return $response;
    }

    protected function handleCustomerSubscriptionUpdated(array $payload)
    {
        $response = parent::handleCustomerSubscriptionUpdated($payload);
        $this->syncOrganizationPlan($payload);

        return $response;
    }

    protected function handleCustomerSubscriptionDeleted(array $payload)
    {
        $response = parent::handleCustomerSubscriptionDeleted($payload);
        $this->setOwnerOrganizationsToFree($payload);

        return $response;
    }

    private function syncOrganizationPlan(array $payload): void
    {
        $object = $payload['data']['object'] ?? [];
        $priceId = $object['items']['data'][0]['price']['id'] ?? null;
        if (! $priceId) {
            return;
        }
        $plan = Plan::query()
            ->where('stripe_monthly_price_id', $priceId)
            ->orWhere('stripe_annual_price_id', $priceId)
            ->first();
        if (! $plan) {
            Log::warning('Stripe subscription price has no matching JobPilot plan.', ['price_id' => $priceId]);

            return;
        }
        $user = User::query()->where('stripe_id', $object['customer'] ?? null)->first();
        if (! $user) {
            return;
        }
        $this->updateOwnerPlans($user, $plan);
    }

    private function setOwnerOrganizationsToFree(array $payload): void
    {
        $customerId = $payload['data']['object']['customer'] ?? null;
        $user = User::query()->where('stripe_id', $customerId)->first();
        if (! $user) {
            return;
        }
        $activeSubscription = $user->subscriptions()
            ->whereIn('stripe_status', ['active', 'trialing'])
            ->latest()
            ->first();
        $activePlan = $activeSubscription
            ? Plan::query()
                ->where('stripe_monthly_price_id', $activeSubscription->stripe_price)
                ->orWhere('stripe_annual_price_id', $activeSubscription->stripe_price)
                ->first()
            : null;
        $plan = $activePlan ?? Plan::query()->where('key', 'free')->first();
        if ($plan) {
            $this->updateOwnerPlans($user, $plan);
        }
    }

    private function ownerOrganizations(User $user): BelongsToMany
    {
        return $user->organizations()->wherePivot('role', 'owner');
    }

    private function updateOwnerPlans(User $user, Plan $plan): void
    {
        $this->ownerOrganizations($user)->get()->each(
            static fn (Organization $organization) => $organization->update(['plan_id' => $plan->id]),
        );
    }
}
