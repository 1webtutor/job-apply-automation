<?php

namespace App\Repositories;

use App\Models\Application;
use App\Models\User;
use App\Tenancy\TenantContext;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;

final class ApplicationRepository
{
    public function paginate(array $filters, int $perPage, User $actor): LengthAwarePaginator
    {
        return Application::query()
            ->when(
                ! $actor->isOrganizationAdmin(app(TenantContext::class)->id()),
                fn ($query) => $query->where('user_id', $actor->id),
            )
            ->with(['job:id,title,company,url,platform', 'resume:id,name', 'coverLetter:id,name'])
            ->when($filters['status'] ?? null, fn ($query, $status) => $query->where('status', $status))
            ->when($filters['platform'] ?? null, fn ($query, $platform) => $query->where('platform', $platform))
            ->when($filters['search'] ?? null, function ($query, $search): void {
                $query->where(function ($subQuery) use ($search): void {
                    $subQuery->where('title', 'like', '%'.$search.'%')
                        ->orWhere('company', 'like', '%'.$search.'%');
                });
            })
            ->orderByDesc('updated_at')
            ->paginate(min(max($perPage, 1), 100));
    }

    public function find(int $id): Application
    {
        return Application::query()
            ->with(['job', 'resume', 'coverLetter', 'statusHistory', 'interviews'])
            ->findOrFail($id);
    }
}
