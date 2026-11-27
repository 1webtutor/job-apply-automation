<?php

namespace App\Providers;

use App\Services\Jobs\PortalRegistry;
use App\Services\Jobs\TrackingPortalAdapter;
use App\Tenancy\TenantContext;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        $this->app->scoped(TenantContext::class);
        $this->app->singleton(PortalRegistry::class, function (): PortalRegistry {
            $registry = new PortalRegistry;
            foreach ([
                'Naukri' => ['naukri.com'],
                'Indeed' => ['indeed.com'],
                'Foundit' => ['foundit.in', 'monster.com'],
                'LinkedIn' => ['linkedin.com'],
                'Greenhouse' => ['greenhouse.io'],
                'Lever' => ['lever.co'],
                'Workday' => ['myworkdayjobs.com', 'workday.com'],
                'SuccessFactors' => ['successfactors.com'],
            ] as $name => $domains) {
                $registry->register(new TrackingPortalAdapter($name, $domains));
            }
            $registry->register(new TrackingPortalAdapter('Company site', []));

            return $registry;
        });
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        //
    }
}
