<?php

namespace App\Services\Tenancy;

use App\Models\CandidateProfile;
use App\Models\Organization;
use App\Models\Plan;
use App\Models\User;
use App\Tenancy\TenantContext;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

final class OrganizationProvisioner
{
    public function createFor(User $user, ?string $organizationName = null): Organization
    {
        return DB::transaction(function () use ($user, $organizationName): Organization {
            $name = trim($organizationName ?: $user->name."'s workspace");
            $plan = Plan::query()->firstOrCreate(
                ['key' => 'free'],
                [
                    'name' => 'Free',
                    'monthly_price_cents' => 0,
                    'annual_price_cents' => 0,
                    'limits' => ['applications' => 25, 'resume_uploads' => 3, 'ai_requests' => 50],
                    'is_active' => true,
                ],
            );

            $organization = Organization::query()->create([
                'name' => $name,
                'slug' => Str::slug($name).'-'.Str::lower(Str::random(6)),
                'owner_id' => $user->id,
                'plan_id' => $plan?->id,
                'status' => 'active',
            ]);

            $organization->members()->attach($user->id, [
                'role' => 'owner',
                'joined_at' => now(),
            ]);

            app(TenantContext::class)->set($organization->id);
            CandidateProfile::query()->create([
                'user_id' => $user->id,
                'full_name' => $user->name,
                'email' => $user->email,
            ]);

            return $organization;
        });
    }
}
