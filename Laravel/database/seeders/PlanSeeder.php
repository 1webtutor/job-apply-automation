<?php

namespace Database\Seeders;

use App\Models\Plan;
use Illuminate\Database\Seeder;

class PlanSeeder extends Seeder
{
    public function run(): void
    {
        $plans = [
            ['key' => 'free', 'name' => 'Free', 'monthly_price_cents' => 0, 'annual_price_cents' => 0,
                'limits' => ['applications' => 25, 'resume_uploads' => 3, 'ai_requests' => 50]],
            ['key' => 'starter', 'name' => 'Starter', 'monthly_price_cents' => 900, 'annual_price_cents' => 9000,
                'limits' => ['applications' => 250, 'resume_uploads' => 25, 'ai_requests' => 500]],
            ['key' => 'pro', 'name' => 'Pro', 'monthly_price_cents' => 1900, 'annual_price_cents' => 19000,
                'limits' => ['applications' => 2000, 'resume_uploads' => 100, 'ai_requests' => 5000]],
            ['key' => 'enterprise', 'name' => 'Enterprise', 'monthly_price_cents' => 0, 'annual_price_cents' => 0,
                'limits' => ['applications' => null, 'resume_uploads' => null, 'ai_requests' => null]],
        ];

        foreach ($plans as $plan) {
            Plan::query()->updateOrCreate(['key' => $plan['key']], $plan);
        }
    }
}
