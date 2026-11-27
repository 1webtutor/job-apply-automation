<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\AutomationRule;
use App\Models\AutomationRun;
use App\Services\Automation\AutomationService;
use App\Services\Automation\ExternalFormLoaderService;
use App\Tenancy\TenantContext;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class AutomationController extends Controller
{
    public function rules(Request $request, AutomationService $service): JsonResponse
    {
        return response()->json(['data' => $service->rulesFor($request->user())]);
    }

    public function updateRules(Request $request, AutomationService $service): JsonResponse
    {
        $data = $request->validate([
            'default_mode' => ['sometimes', Rule::in(AutomationRun::MODES)],
            'min_match_score' => ['sometimes', 'integer', 'between:0,100'],
            'max_daily_applies' => ['sometimes', 'integer', 'between:1,200'],
            'allowed_portals' => ['sometimes', 'array'],
            'allowed_portals.*' => ['string', Rule::in(AutomationRule::SUPPORTED_PORTALS)],
            'pause_on_unknown_questions' => ['sometimes', 'boolean'],
            'pause_before_submit' => ['sometimes', 'boolean'],
            'auto_use_ai_answers' => ['sometimes', 'boolean'],
            'preferred_ai_provider' => ['nullable', 'string', 'max:40'],
        ]);

        $rules = $service->rulesFor($request->user());
        $rules->update($data);

        return response()->json(['data' => $rules->refresh()]);
    }

    public function index(Request $request): JsonResponse
    {
        $runs = AutomationRun::query()
            ->where('user_id', $request->user()->id)
            ->when($request->filled('status'), fn ($q) => $q->where('status', $request->string('status')->toString()))
            ->orderByDesc('id')
            ->paginate($request->integer('per_page', 25));

        return response()->json($runs);
    }

    public function store(Request $request, AutomationService $service): JsonResponse
    {
        $data = $request->validate([
            'job_id' => ['nullable', 'integer', 'exists:job_listings,id'],
            'resume_document_id' => ['nullable', 'integer', 'exists:documents,id'],
            'portal' => ['nullable', 'string', 'max:50'],
            'job_url' => ['nullable', 'url', 'max:2048'],
            'job_title' => ['nullable', 'string', 'max:255'],
            'company_name' => ['nullable', 'string', 'max:255'],
            'mode' => ['nullable', Rule::in(AutomationRun::MODES)],
        ]);

        $run = $service->queueRun($data, $request->user());

        return response()->json(['data' => $run], 201);
    }

    public function claimPending(Request $request, AutomationService $service): JsonResponse
    {
        $run = $service->claimNextPending($request->user());

        return response()->json(['data' => $run]);
    }

    public function update(Request $request, AutomationRun $run, AutomationService $service): JsonResponse
    {
        abort_unless($run->organization_id === app(TenantContext::class)->id(), 404);
        abort_unless($run->user_id === $request->user()->id || $request->user()->isOrganizationAdmin($run->organization_id), 403);

        $data = $request->validate([
            'status' => ['sometimes', Rule::in(AutomationRun::STATUSES)],
            'pause_reason' => ['nullable', 'string', 'max:60'],
            'filled_fields' => ['nullable', 'array'],
            'unresolved_questions' => ['nullable', 'array'],
            'error_message' => ['nullable', 'string', 'max:4000'],
            'log_message' => ['nullable', 'string', 'max:1000'],
        ]);

        return response()->json(['data' => $service->updateRun($run, $data, $request->user())]);
    }

    public function approve(Request $request, AutomationRun $run, AutomationService $service): JsonResponse
    {
        abort_unless($run->organization_id === app(TenantContext::class)->id(), 404);
        abort_unless($run->user_id === $request->user()->id, 403);

        $updated = $service->updateRun($run, [
            'status' => 'submitted',
            'log_message' => 'User approved and marked application as submitted.',
        ], $request->user());

        return response()->json(['data' => $updated]);
    }

    public function resolveQuestions(Request $request, AutomationService $service): JsonResponse
    {
        $data = $request->validate([
            'questions' => ['required', 'array', 'min:1', 'max:50'],
            'questions.*.id' => ['required', 'string', 'max:100'],
            'questions.*.label' => ['required', 'string', 'max:1000'],
            'questions.*.type' => ['nullable', 'string', 'max:40'],
            'questions.*.options' => ['nullable', 'array'],
            'questions.*.options.*' => ['string', 'max:300'],
            'job_context' => ['nullable', 'string', 'max:4000'],
        ]);

        $resolved = $service->resolveQuestions(
            $data['questions'],
            $request->user(),
            $data['job_context'] ?? null,
        );

        return response()->json(['data' => $resolved]);
    }

    public function loadExternal(Request $request, ExternalFormLoaderService $loader): JsonResponse
    {
        $data = $request->validate([
            'job_url' => ['required', 'url', 'max:2048'],
        ]);

        return response()->json([
            'data' => $loader->loadAndAutoFill($data['job_url'], $request->user()),
        ]);
    }

    public function bulkQueue(Request $request, ExternalFormLoaderService $loader): JsonResponse
    {
        $data = $request->validate([
            'job_urls' => ['required', 'array', 'min:1', 'max:25'],
            'job_urls.*' => ['required', 'url', 'max:2048'],
            'mode' => ['nullable', Rule::in(AutomationRun::MODES)],
            'auto_fill' => ['sometimes', 'boolean'],
        ]);

        $runs = $loader->queueBulk(
            $data['job_urls'],
            $data['mode'] ?? 'auto',
            $request->user(),
            $data['auto_fill'] ?? true,
        );

        return response()->json(['data' => $runs], 201);
    }

    public function appliedSites(Request $request): JsonResponse
    {
        $runs = AutomationRun::query()
            ->where('user_id', $request->user()->id)
            ->where('status', 'submitted')
            ->with('application:id,title,company,status,applied_at,platform,job_url')
            ->latest('completed_at')
            ->paginate($request->integer('per_page', 30));

        $runs->getCollection()->transform(function (AutomationRun $run): array {
            return [
                'run_id' => $run->id,
                'portal' => $run->portal,
                'job_title' => $run->job_title ?: $run->application?->title,
                'company_name' => $run->company_name ?: $run->application?->company,
                'mode' => $run->mode,
                'job_url' => $run->job_url,
                'application_id' => $run->application_id,
                'details_url' => $run->application_id ? route('workspace.applications.show', $run->application_id) : null,
                'completed_at' => $run->completed_at?->toIso8601String(),
            ];
        });

        return response()->json($runs);
    }
}
