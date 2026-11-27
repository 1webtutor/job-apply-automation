<?php

namespace App\Services\Dashboard;

use App\Models\AnswerLibraryEntry;
use App\Models\Application;
use App\Models\Interview;
use App\Models\Job;
use App\Tenancy\TenantContext;
use Illuminate\Support\Facades\DB;
use Spatie\Activitylog\Models\Activity;

final class DashboardService
{
    public function summary(): array
    {
        $query = Application::query();
        $total = (clone $query)->count();
        $interviewStatuses = ['technical_round', 'manager_round', 'hr_round'];
        $interviews = (clone $query)->whereIn('status', $interviewStatuses)->count();
        $offers = (clone $query)->whereIn('status', ['offer', 'accepted'])->count();
        $applied = (clone $query)->whereNotNull('applied_at')->count();
        $driver = DB::connection()->getDriverName();
        $monthExpression = $driver === 'pgsql'
            ? "DATE_TRUNC('month', applied_at)::date"
            : "strftime('%Y-%m-01', applied_at)";

        return [
            'applications' => $total,
            'pending_applications' => (clone $query)->where('status', 'saved')->count(),
            'pending_answer_reviews' => AnswerLibraryEntry::query()->where('approval_status', 'pending')->count(),
            'unread_notifications' => auth()->user()->unreadNotifications()
                ->where('organization_id', app(TenantContext::class)->id())
                ->count(),
            'saved_jobs' => Job::query()->count(),
            'interviews' => $interviews,
            'offers' => $offers,
            'rejected' => (clone $query)->where('status', 'rejected')->count(),
            'success_rate' => $applied > 0 ? round($offers / $applied * 100, 1) : 0,
            'applications_by_day' => (clone $query)
                ->whereNotNull('applied_at')
                ->where('applied_at', '>=', now()->subDays(29)->startOfDay())
                ->selectRaw('DATE(applied_at) as period, COUNT(*) as total')
                ->groupByRaw('DATE(applied_at)')
                ->orderBy('period')
                ->get()
                ->toArray(),
            'applications_by_week' => (clone $query)
                ->whereNotNull('applied_at')
                ->where('applied_at', '>=', now()->subWeeks(11)->startOfWeek())
                ->selectRaw($driver === 'pgsql'
                    ? "DATE_TRUNC('week', applied_at)::date as period, COUNT(*) as total"
                    : "strftime('%Y-%W', applied_at) as period, COUNT(*) as total")
                ->groupByRaw($driver === 'pgsql'
                    ? "DATE_TRUNC('week', applied_at)"
                    : "strftime('%Y-%W', applied_at)")
                ->orderBy('period')
                ->get()
                ->toArray(),
            'applications_by_month' => (clone $query)
                ->whereNotNull('applied_at')
                ->where('applied_at', '>=', now()->subMonths(11)->startOfMonth())
                ->selectRaw("$monthExpression as period, COUNT(*) as total")
                ->groupByRaw($monthExpression)
                ->orderBy('period')
                ->get()
                ->toArray(),
            'by_platform' => (clone $query)
                ->selectRaw("COALESCE(platform, 'Unknown') as platform, COUNT(*) as total")
                ->groupBy('platform')
                ->orderByDesc('total')
                ->get()
                ->toArray(),
            'interview_conversion_rate' => $applied > 0 ? round($interviews / $applied * 100, 1) : 0,
            'upcoming_follow_ups' => (clone $query)
                ->with('job:id,title,company')
                ->whereNotNull('follow_up_at')
                ->whereBetween('follow_up_at', [now(), now()->addDays(30)])
                ->orderBy('follow_up_at')
                ->limit(8)
                ->get(),
            'upcoming_interviews' => Interview::query()
                ->with('application:id,title,company')
                ->where('starts_at', '>=', now())
                ->orderBy('starts_at')
                ->limit(8)
                ->get(),
            'latest_applications' => (clone $query)
                ->with('resume:id,name')
                ->orderByDesc('updated_at')
                ->limit(8)
                ->get(),
            'recent_activities' => $this->recentActivities(),
        ];
    }

    private function recentActivities(): array
    {
        $organizationId = app(TenantContext::class)->id();

        return Activity::query()
            ->where('properties->organization_id', $organizationId)
            ->with('causer:id,name')
            ->latest()
            ->limit(10)
            ->get()
            ->toArray();
    }
}
