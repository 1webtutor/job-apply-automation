<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\ReviewAnswerRequest;
use App\Http\Requests\StoreAnswerRequest;
use App\Http\Resources\AnswerResource;
use App\Models\AnswerLibraryEntry;
use App\Services\Answers\AnswerLibraryService;
use App\Services\Tenancy\TenantActivity;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Http\Response;

class AnswerController extends Controller
{
    public function index(Request $request, AnswerLibraryService $answers): AnonymousResourceCollection
    {
        return AnswerResource::collection($answers->search(
            $request->string('search')->toString(),
            $request->filled('category') ? $request->string('category')->toString() : null,
            $request->integer('per_page', 25),
        ));
    }

    public function suggest(
        Request $request,
        AnswerLibraryService $answers,
    ): JsonResponse {
        $data = $request->validate(['question' => ['required', 'string', 'min:3', 'max:4000']]);
        $suggestion = $answers->suggest($data['question']);

        return $suggestion
            ? (new AnswerResource($suggestion))->response()
            : response()->json(['data' => null]);
    }

    public function store(
        StoreAnswerRequest $request,
        AnswerLibraryService $answers,
        TenantActivity $activity,
    ): JsonResponse {
        $data = $request->validated();
        $entry = AnswerLibraryEntry::query()->create([
            ...$data,
            'user_id' => $request->user()->id,
            'normalized_question' => $answers->normalize($data['question']),
            'approval_status' => 'pending',
        ]);
        $activity->record('answer-library', 'Answer submitted for approval', $entry);

        return (new AnswerResource($entry))->response()->setStatusCode(201);
    }

    public function update(Request $request, AnswerLibraryEntry $answer, AnswerLibraryService $answers): AnswerResource
    {
        abort_unless(
            $answer->user_id === $request->user()->id
                || $request->user()->isOrganizationAdmin($answer->organization_id),
            403,
        );
        $data = $request->validate([
            'question' => ['sometimes', 'required', 'string', 'min:3', 'max:4000'],
            'answer' => ['sometimes', 'required', 'string', 'max:20000'],
            'category' => ['sometimes', 'string', 'max:100'],
            'confidence' => ['sometimes', 'numeric', 'between:0,1'],
        ]);
        if (array_key_exists('question', $data)) {
            $data['normalized_question'] = $answers->normalize($data['question']);
        }
        if ($answer->approval_status === 'approved' && $answer->user_id === $request->user()->id) {
            $data['approval_status'] = 'pending';
            $data['approved_by'] = null;
            $data['approved_at'] = null;
        }
        $answer->update($data);

        return new AnswerResource($answer->refresh());
    }

    public function review(ReviewAnswerRequest $request, AnswerLibraryEntry $answer, TenantActivity $activity): AnswerResource
    {
        $decision = $request->validated('decision');
        $answer->update([
            'approval_status' => $decision,
            'approved_by' => $decision === 'approved' ? $request->user()->id : null,
            'approved_at' => $decision === 'approved' ? now() : null,
        ]);
        $activity->record('answer-library', 'Answer '.$decision, $answer);

        return new AnswerResource($answer->refresh());
    }

    public function destroy(Request $request, AnswerLibraryEntry $answer): Response
    {
        abort_unless(
            $answer->user_id === $request->user()->id
                || $request->user()->isOrganizationAdmin($answer->organization_id),
            403,
        );
        $answer->delete();

        return response()->noContent();
    }
}
