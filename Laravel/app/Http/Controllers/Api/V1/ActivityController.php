<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Tenancy\TenantContext;
use Illuminate\Http\Request;
use Spatie\Activitylog\Models\Activity;

class ActivityController extends Controller
{
    public function index(Request $request): mixed
    {
        return Activity::query()
            ->where('properties->organization_id', app(TenantContext::class)->id())
            ->when($request->filled('period'), function ($query) use ($request): void {
                $start = match ($request->string('period')->toString()) {
                    'today' => now()->startOfDay(),
                    'week' => now()->startOfWeek(),
                    'month' => now()->startOfMonth(),
                    default => abort(422, 'Period must be today, week, or month.'),
                };
                $query->where('created_at', '>=', $start);
            })
            ->with('causer:id,name')
            ->latest()
            ->paginate(min(max($request->integer('per_page', 25), 1), 100));
    }
}
