<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class ApiTokenController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        return response()->json([
            'data' => $request->user()->tokens()
                ->latest()
                ->get(['id', 'name', 'abilities', 'last_used_at', 'expires_at', 'created_at']),
        ]);
    }

    public function store(Request $request): JsonResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:100'],
        ]);
        $token = $request->user()->createToken(
            $data['name'],
            ['*'],
            now()->addDays(30),
        );

        return response()->json([
            'data' => [
                'id' => $token->accessToken->id,
                'name' => $token->accessToken->name,
                'expires_at' => $token->accessToken->expires_at,
                'token' => $token->plainTextToken,
            ],
        ], 201);
    }

    public function destroy(Request $request, int $token): JsonResponse
    {
        $request->user()->tokens()->findOrFail($token)->delete();

        return response()->json(['revoked' => true]);
    }
}
