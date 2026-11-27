<?php

namespace App\Policies;

use App\Models\Application;
use App\Models\User;
use App\Tenancy\TenantContext;

class ApplicationPolicy
{
    public function viewAny(User $user): bool
    {
        return $this->isMember($user);
    }

    public function view(User $user, Application $application): bool
    {
        return $this->isMember($user)
            && ($user->isOrganizationAdmin($application->organization_id)
                || $application->user_id === $user->id);
    }

    public function create(User $user): bool
    {
        return $this->isMember($user);
    }

    public function update(User $user, Application $application): bool
    {
        return $this->view($user, $application);
    }

    public function delete(User $user, Application $application): bool
    {
        return $this->view($user, $application);
    }

    private function isMember(User $user): bool
    {
        return $user->organizations()
            ->where('organizations.id', app(TenantContext::class)->id())
            ->exists();
    }
}
