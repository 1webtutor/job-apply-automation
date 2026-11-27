<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreJobRequest;
use App\Http\Resources\JobResource;
use App\Models\CandidateProfile;
use App\Models\Job;
use App\Services\Jobs\JobMatchService;
use App\Services\Jobs\PortalRegistry;
use App\Services\Tenancy\TenantActivity;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Http\Response;

class JobController extends Controller
{
    public function index(Request $request): AnonymousResourceCollection
    {
        $jobs = Job::query()
            ->when($request->string('search')->isNotEmpty(), function ($query) use ($request): void {
                $search = '%'.$request->string('search')->toString().'%';
                $query->where(fn ($nested) => $nested
                    ->where('title', 'like', $search)
                    ->orWhere('company', 'like', $search)
                    ->orWhere('location', 'like', $search));
            })
            ->when($request->filled('platform'), fn ($query) => $query->where('platform', $request->string('platform')))
            ->latest('saved_at')
            ->paginate(min(max($request->integer('per_page', 20), 1), 100));

        return JobResource::collection($jobs);
    }

    public function store(
        StoreJobRequest $request,
        PortalRegistry $portals,
        TenantActivity $activity,
    ): JsonResponse {
        $data = $request->validated();
        $data['platform'] = $data['platform'] ?? $portals->identify($data['url']);
        $data['created_by'] = $request->user()->id;
        $data['saved_at'] = $data['saved_at'] ?? now();

        $job = Job::query()->create($data);
        $activity->record('jobs', 'Job saved', $job);

        return (new JobResource($job))->response()->setStatusCode(201);
    }

    public function show(Job $job): JobResource
    {
        return new JobResource($job);
    }

    public function update(
        StoreJobRequest $request,
        Job $job,
        PortalRegistry $portals,
        TenantActivity $activity,
    ): JobResource {
        abort_unless(
            $job->created_by === $request->user()->id
                || $request->user()->isOrganizationAdmin($job->organization_id),
            403,
        );
        $data = $request->validated();
        $data['platform'] = $data['platform'] ?? $portals->identify($data['url']);
        $job->update($data);
        $activity->record('jobs', 'Job details updated', $job);

        return new JobResource($job->refresh());
    }

    public function destroy(Job $job, TenantActivity $activity): Response
    {
        abort_unless(
            $job->created_by === auth()->id() || auth()->user()->isOrganizationAdmin($job->organization_id),
            403,
        );
        $activity->record('jobs', 'Job removed', $job);
        $job->delete();

        return response()->noContent();
    }

    public function match(Job $job, JobMatchService $matcher): JsonResponse
    {
        $profile = CandidateProfile::query()->where('user_id', auth()->id())->firstOrFail();

        return response()->json($matcher->score($job, $profile));
    }
}
