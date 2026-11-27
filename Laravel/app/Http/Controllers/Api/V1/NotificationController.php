<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Tenancy\TenantContext;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Notifications\DatabaseNotification;

class NotificationController extends Controller
{
    public function index(Request $request): mixed
    {
        return $request->user()->notifications()
            ->where('organization_id', app(TenantContext::class)->id())
            ->latest()
            ->paginate(25);
    }

    public function read(Request $request, string $notification): DatabaseNotification
    {
        $item = $request->user()->notifications()
            ->where('organization_id', app(TenantContext::class)->id())
            ->whereKey($notification)
            ->firstOrFail();
        $item->markAsRead();

        return $item;
    }

    public function readAll(Request $request): JsonResponse
    {
        $request->user()->unreadNotifications()
            ->where('organization_id', app(TenantContext::class)->id())
            ->update(['read_at' => now()]);

        return response()->json(['updated' => true]);
    }
}
