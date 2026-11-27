<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\AiProviderConnection;
use App\Services\AI\AiProviderManager;
use App\Services\Tenancy\TenantActivity;
use App\Tenancy\TenantContext;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;

class AiProviderController extends Controller
{
    public function index(AiProviderManager $providers): JsonResponse
    {
        $connections = AiProviderConnection::query()->get()->keyBy('provider');
        $available = [];
        foreach ($providers->all() as $key => $provider) {
            $connection = $connections->get($key);
            $available[] = [
                'provider' => $key,
                'enabled' => $connection?->is_enabled ?? false,
                'configured' => $connection !== null
                    && (! $provider->requiresCredentials() || filled($connection->credentials)),
                'model' => $connection?->configuration['model'] ?? null,
                'credential' => $connection && filled($connection->credentials) ? 'stored' : 'missing',
            ];
        }

        return response()->json(['data' => $available]);
    }

    public function update(
        Request $request,
        string $providerKey,
        AiProviderManager $providers,
        TenantActivity $activity,
    ): JsonResponse {
        abort_unless($request->user()->isOrganizationAdmin(app(TenantContext::class)->id()), 403);
        $provider = $providers->get($providerKey);
        $data = $request->validate([
            'enabled' => ['required', 'boolean'],
            'credential' => ['nullable', 'string', 'min:10', 'max:4096'],
            'remove_credential' => ['sometimes', 'boolean'],
            'model' => ['nullable', 'string', 'max:120', 'regex:/^[A-Za-z0-9._:\/-]+$/'],
        ]);
        $connection = AiProviderConnection::query()->firstOrNew(['provider' => $providerKey]);
        if ($data['enabled'] && $provider->requiresCredentials()
            && (empty($data['credential'])
                && (empty($connection->credentials) || ! empty($data['remove_credential'])))
        ) {
            throw ValidationException::withMessages([
                'credential' => 'A provider API key is required before enabling this provider.',
            ]);
        }
        if (! empty($data['credential'])) {
            $connection->credentials = $data['credential'];
        } elseif (! empty($data['remove_credential'])) {
            $connection->credentials = null;
        }
        $connection->created_by ??= $request->user()->id;
        $connection->configuration = array_filter([
            ...($connection->configuration ?? []),
            'model' => $data['model'] ?? ($connection->configuration['model'] ?? null),
        ], static fn ($value) => $value !== null);
        $connection->is_enabled = $data['enabled'];
        $connection->save();
        $activity->record('ai-providers', 'AI provider configuration updated', $connection, [
            'provider' => $providerKey,
            'enabled' => $connection->is_enabled,
        ]);

        return response()->json([
            'data' => [
                'provider' => $providerKey,
                'enabled' => $connection->is_enabled,
                'configured' => ! $provider->requiresCredentials() || filled($connection->credentials),
                'model' => $connection->configuration['model'] ?? null,
                'credential' => filled($connection->credentials) ? 'stored' : 'missing',
            ],
        ]);
    }
}
