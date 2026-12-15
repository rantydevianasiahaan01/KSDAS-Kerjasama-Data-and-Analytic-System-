<?php

namespace App\Http\Controllers;

use App\Services\ModuleADashboardService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

class ModuleANotificationController extends Controller
{
    public function index(Request $request, ModuleADashboardService $dashboard): JsonResponse
    {
        $auth = $request->attributes->get('auth');
        $userId = is_object($auth) && isset($auth->id) && is_scalar($auth->id) ? (string) $auth->id : '';

        return response()->json([
            'status' => 'success',
            'data' => $userId !== '' ? $dashboard->notificationsForUser($userId) : [],
        ]);
    }

    public function markRead(Request $request, string $notificationId): JsonResponse
    {
        if (! Str::isUuid($notificationId)) {
            return response()->json([
                'status' => 'error',
                'message' => 'Notifikasi tidak ditemukan.',
            ], 404);
        }

        $auth = $request->attributes->get('auth');
        $notification = DB::table('notifications')
            ->where('id', $notificationId)
            ->where('user_id', $auth->id)
            ->first(['id']);

        if (! $notification) {
            return response()->json([
                'status' => 'error',
                'message' => 'Notifikasi tidak ditemukan.',
            ], 404);
        }

        DB::table('notifications')
            ->where('id', $notificationId)
            ->where('user_id', $auth->id)
            ->update(['is_read' => true]);

        return response()->json([
            'status' => 'success',
            'data' => [
                'id' => $notificationId,
                'is_read' => true,
            ],
        ]);
    }

    public function updateTheme(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'theme' => 'required|string|in:light,dark',
        ]);

        $theme = $validated['theme'];
        session(['ksdas_theme_pref' => $theme]);

        $auth = $request->attributes->get('auth');
        if (! empty($auth->id) && Schema::hasTable('users') && Schema::hasColumn('users', 'theme_pref')) {
            DB::table('users')
                ->where('id', $auth->id)
                ->update(['theme_pref' => $theme]);
        }

        return response()->json([
            'status' => 'success',
            'theme' => $theme,
        ]);
    }
}
