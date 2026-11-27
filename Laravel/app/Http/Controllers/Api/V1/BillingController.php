<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\Plan;
use App\Services\Tenancy\TenantActivity;
use App\Tenancy\TenantContext;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class BillingController extends Controller
{
    public function plans(): JsonResponse
    {
        return response()->json([
            'data' => Plan::query()->where('is_active', true)->orderBy('monthly_price_cents')->get([
                'key', 'name', 'monthly_price_cents', 'annual_price_cents', 'limits',
            ]),
        ]);
    }

    public function subscription(Request $request): JsonResponse
    {
        $subscription = $request->user()->subscription('default');

        return response()->json([
            'data' => [
                'subscribed' => $request->user()->subscribed('default'),
                'status' => $subscription?->stripe_status,
                'price_id' => $subscription?->stripe_price,
                'trial_ends_at' => $subscription?->trial_ends_at,
                'ends_at' => $subscription?->ends_at,
            ],
        ]);
    }

    public function checkout(Request $request, TenantActivity $activity): JsonResponse
    {
        abort_unless($request->user()->isOrganizationAdmin(app(TenantContext::class)->id()), 403);
        $data = $request->validate([
            'plan' => ['required', 'string', Rule::exists('plans', 'key')->where('is_active', true)],
            'billing_period' => ['required', Rule::in(['monthly', 'annual'])],
        ]);
        $plan = Plan::query()->where('key', $data['plan'])->firstOrFail();
        $priceId = $data['billing_period'] === 'annual'
            ? $plan->stripe_annual_price_id
            : $plan->stripe_monthly_price_id;
        if (! $priceId) {
            throw ValidationException::withMessages([
                'plan' => 'Stripe Price IDs are not configured for this plan.',
            ]);
        }

        $checkout = $request->user()
            ->newSubscription('default', $priceId)
            ->trialDays($plan->trial_days)
            ->checkout([
                'success_url' => route('billing.success'),
                'cancel_url' => route('dashboard'),
                'metadata' => [
                    'organization_id' => app(TenantContext::class)->id(),
                    'plan_key' => $plan->key,
                ],
                'subscription_data' => [
                    'metadata' => [
                        'organization_id' => app(TenantContext::class)->id(),
                        'plan_key' => $plan->key,
                    ],
                ],
            ]);
        $activity->record('billing', 'Stripe checkout session created', $plan, [
            'plan' => $plan->key,
            'billing_period' => $data['billing_period'],
        ]);

        return response()->json(['checkout_url' => $checkout->url]);
    }

    public function cancel(Request $request, TenantActivity $activity): JsonResponse
    {
        abort_unless($request->user()->isOrganizationAdmin(app(TenantContext::class)->id()), 403);
        $subscription = $request->user()->subscription('default');
        if (! $subscription || ! $subscription->valid()) {
            return response()->json(['cancelled' => false], 409);
        }
        $subscription->cancel();
        $activity->record('billing', 'Subscription cancellation scheduled');

        return response()->json([
            'cancelled' => true,
            'ends_at' => $subscription->ends_at,
        ]);
    }
}
