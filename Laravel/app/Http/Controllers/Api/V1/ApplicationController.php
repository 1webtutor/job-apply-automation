<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreApplicationRequest;
use App\Http\Requests\UpdateApplicationRequest;
use App\Http\Resources\ApplicationResource;
use App\Models\Application;
use App\Repositories\ApplicationRepository;
use App\Services\Applications\ApplicationService;
use App\Tenancy\TenantContext;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Http\Response;
use Illuminate\Validation\Rule;

class ApplicationController extends Controller
{
    public function index(Request $request, ApplicationRepository $applications): AnonymousResourceCollection
    {
        $this->authorize('viewAny', Application::class);
        $filters = $request->validate([
            'status' => ['nullable', Rule::in(Application::STATUSES)],
            'platform' => ['nullable', 'string', 'max:80'],
            'search' => ['nullable', 'string', 'max:255'],
            'per_page' => ['nullable', 'integer', 'min:1', 'max:100'],
        ]);

        return ApplicationResource::collection(
            $applications->paginate($filters, $filters['per_page'] ?? 25, $request->user()),
        );
    }

    public function store(
        StoreApplicationRequest $request,
        ApplicationService $service,
    ): JsonResponse {
        $this->authorize('create', Application::class);

        return (new ApplicationResource($service->create($request->validated(), $request->user())))
            ->response()
            ->setStatusCode(201);
    }

    public function show(Application $application): ApplicationResource
    {
        abort_unless($application->organization_id === app(TenantContext::class)->id(), 404);
        $this->authorize('view', $application);

        return new ApplicationResource($application->load(['resume', 'coverLetter', 'statusHistory', 'interviews']));
    }

    public function update(
        UpdateApplicationRequest $request,
        Application $application,
        ApplicationService $service,
    ): ApplicationResource {
        abort_unless($application->organization_id === app(TenantContext::class)->id(), 404);
        $this->authorize('update', $application);

        return new ApplicationResource(
            $service->update($application, $request->validated(), $request->user()),
        );
    }

    public function destroy(Application $application): Response
    {
        abort_unless($application->organization_id === app(TenantContext::class)->id(), 404);
        $this->authorize('delete', $application);
        $application->delete();

        return response()->noContent();
    }
}
