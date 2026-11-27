<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreInterviewRequest;
use App\Models\Application;
use App\Models\Interview;
use App\Services\Tenancy\TenantActivity;
use App\Tenancy\TenantContext;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

class InterviewController extends Controller
{
    public function index(Request $request): LengthAwarePaginator
    {
        $isAdmin = $request->user()->isOrganizationAdmin(app(TenantContext::class)->id());

        return Interview::query()
            ->when(
                ! $isAdmin,
                fn ($query) => $query->whereHas(
                    'application',
                    fn ($applications) => $applications->where('user_id', $request->user()->id),
                ),
            )
            ->with('application:id,title,company')
            ->orderBy('starts_at')->paginate(50);
    }

    public function store(StoreInterviewRequest $request, TenantActivity $activity): Interview
    {
        $data = $request->validated();
        $application = Application::query()->findOrFail($data['application_id']);
        abort_unless(
            $application->user_id === $request->user()->id
                || $request->user()->isOrganizationAdmin($application->organization_id),
            403,
        );
        $interview = Interview::query()->create([
            ...$data,
            'created_by' => $request->user()->id,
        ]);
        $activity->record('interviews', 'Interview scheduled', $interview);

        return $interview;
    }

    public function destroy(Request $request, Interview $interview): Response
    {
        $application = $interview->application;
        abort_unless(
            $application->user_id === $request->user()->id
                || $request->user()->isOrganizationAdmin($interview->organization_id),
            403,
        );
        $interview->delete();

        return response()->noContent();
    }
}
