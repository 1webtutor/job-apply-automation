<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\InterviewSession;
use App\Services\Interviews\InterviewHelperService;
use App\Tenancy\TenantContext;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class InterviewHelperController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $sessions = InterviewSession::query()
            ->where('user_id', $request->user()->id)
            ->withCount('turns')
            ->orderByDesc('id')
            ->paginate($request->integer('per_page', 20));

        return response()->json($sessions);
    }

    public function store(Request $request, InterviewHelperService $service): JsonResponse
    {
        $data = $request->validate([
            'application_id' => ['nullable', 'integer', 'exists:applications,id'],
            'job_id' => ['nullable', 'integer', 'exists:job_listings,id'],
            'title' => ['nullable', 'string', 'max:255'],
            'mode' => ['nullable', Rule::in(InterviewSession::MODES)],
            'ai_provider' => ['nullable', 'string', 'max:40'],
        ]);

        $session = $service->startSession($data, $request->user());

        return response()->json(['data' => $session], 201);
    }

    public function show(Request $request, InterviewSession $session): JsonResponse
    {
        abort_unless($session->organization_id === app(TenantContext::class)->id(), 404);
        abort_unless($session->user_id === $request->user()->id || $request->user()->isOrganizationAdmin($session->organization_id), 403);

        return response()->json(['data' => $session->load('turns')]);
    }

    public function ask(Request $request, InterviewSession $session, InterviewHelperService $service): JsonResponse
    {
        abort_unless($session->organization_id === app(TenantContext::class)->id(), 404);
        abort_unless($session->user_id === $request->user()->id, 403);

        $data = $request->validate([
            'source' => ['nullable', Rule::in(['audio', 'screen', 'manual'])],
            'mode' => ['nullable', Rule::in(InterviewSession::MODES)],
            'question' => ['nullable', 'string', 'max:8000'],
            'screen_context' => ['nullable', 'string', 'max:20000'],
        ]);

        if (empty($data['question']) && empty($data['screen_context'])) {
            return response()->json(['message' => 'Either question or screen_context is required.'], 422);
        }

        $turn = $service->ask($session, $data, $request->user());

        return response()->json(['data' => $turn], 201);
    }

    public function end(Request $request, InterviewSession $session, InterviewHelperService $service): JsonResponse
    {
        abort_unless($session->organization_id === app(TenantContext::class)->id(), 404);
        abort_unless($session->user_id === $request->user()->id, 403);

        return response()->json(['data' => $service->endSession($session)]);
    }
}
