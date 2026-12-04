<?php

namespace App\Http\Controllers;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class ModuleANotificationController extends Controller
{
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
}
