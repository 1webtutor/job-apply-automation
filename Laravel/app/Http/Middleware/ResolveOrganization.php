<?php

namespace App\Http\Middleware;

use App\Tenancy\TenantContext;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

final class ResolveOrganization
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();
        abort_unless($user, 401);

        $requestedId = $request->header('X-Organization-ID');
        $organization = $user->organizations()
            ->when($requestedId, fn ($query) => $query->where('organizations.id', $requestedId))
            ->orderBy('organizations.id')
            ->first();
        abort_unless($organization, 403, 'Your account is not part of an organization.');
        abort_unless($organization->status === 'active', 403, 'This organization is not active.');

        app(TenantContext::class)->set($organization->id);

        return $next($request);
    }
}
