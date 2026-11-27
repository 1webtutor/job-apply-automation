<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\UpdateCandidateProfileRequest;
use App\Models\CandidateProfile;
use App\Services\Profiles\CandidateProfileService;
use Illuminate\Http\JsonResponse;

class ProfileController extends Controller
{
    public function show(): JsonResponse
    {
        return response()->json(CandidateProfile::query()->where('user_id', auth()->id())->firstOrFail());
    }

    public function update(
        UpdateCandidateProfileRequest $request,
        CandidateProfileService $profiles,
    ): JsonResponse {
        $profile = $profiles->save($request->user(), $request->validated());

        return response()->json($profile);
    }
}
