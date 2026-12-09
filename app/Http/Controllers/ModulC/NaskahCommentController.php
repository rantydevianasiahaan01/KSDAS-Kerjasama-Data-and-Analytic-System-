<?php

namespace App\Http\Controllers\ModulC;

use App\Http\Controllers\Controller;
use App\Models\CommentModel;
use App\Services\ModulC\NaskahCommentService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

/**
 * Tindak lanjut komentar ketidaksesuaian dari lonceng notifikasi admin (US-5.4).
 *
 *   PATCH /modul-c/komentar/{commentId}/tindaklanjuti
 *
 * Admin menekan centang pada notifikasi KOMENTAR_BARU (notifications.comment_id):
 * komentar menjadi "Sudah Ditindaklanjuti", pelapor diberi tahu, dan notifikasi
 * komentar itu di semua admin ditandai terbaca. Idempoten: komentar yang sudah
 * ditindaklanjuti tetap 200 dengan changed: false.
 *
 * Respons:
 *   200 { ok: true, changed: bool, comment }
 *   403 { ok: false, message }   bukan admin
 *   404 { ok: false, message }   komentar tidak ada (mis. sudah dihapus pelapor)
 *
 * Identitas: pengguna login (attribute "auth" dari check.auth Modul A) bila ada;
 * Fase 1 tanpa login memakai ?sebagai=<uuid>, dan tanpa keduanya = pratinjau admin
 * (sama seperti endpoint Modul C lain). Pindahkan route ke grup check.auth saat SSO dipakai.
 */
class NaskahCommentController extends Controller
{
    public const FORBIDDEN = 'Hanya admin yang dapat menindaklanjuti komentar.';

    public function followUp(Request $request, string $commentId, NaskahCommentService $service): JsonResponse
    {
        [$isAdmin, $adminId] = $this->actor($request, $service);
        if (! $isAdmin) {
            return response()->json(['ok' => false, 'message' => self::FORBIDDEN], 403);
        }

        $comment = Str::isUuid($commentId) ? CommentModel::find($commentId) : null;
        if (! $comment) {
            return response()->json(['ok' => false, 'message' => 'Komentar tidak ditemukan.'], 404);
        }

        $updated = $comment->isLocked() ? null : $service->followUp($comment, $adminId);
        if (! $updated) {
            // Sudah ditindaklanjuti (mungkin oleh admin lain): cukup bersihkan lonceng.
            $service->closeAdminNotifications($comment->id);
        }

        return response()->json([
            'ok' => true,
            'changed' => $updated !== null,
            'comment' => $service->toEntry($updated ?? $comment->refresh(), null, true),
        ]);
    }

    /**
     * @return array{0: bool, 1: string|null} [admin?, id admin untuk kolom ditindaklanjuti_oleh]
     */
    private function actor(Request $request, NaskahCommentService $service): array
    {
        $auth = $request->attributes->get('auth');
        if (is_object($auth) && isset($auth->id) && is_string($auth->id)) {
            $user = $service->user($auth->id);
            $roles = array_map(fn ($role) => strtolower((string) $role), (array) ($auth->roles ?? []));
            $isAdmin = ! empty($auth->is_master_admin)
                || in_array(NaskahCommentService::ADMIN_ROLE, $roles, true)
                || ($user['role'] ?? null) === NaskahCommentService::ADMIN_ROLE;

            return [$isAdmin, $user['id'] ?? null];
        }

        $sebagai = $request->query('sebagai');
        if ($sebagai === null) {
            return [true, null];   // pratinjau admin Fase 1
        }

        $user = is_string($sebagai) ? $service->user($sebagai) : null;
        $isAdmin = ($user['role'] ?? null) === NaskahCommentService::ADMIN_ROLE;

        return [$isAdmin, $isAdmin ? $user['id'] : null];
    }
}
