<?php

namespace App\Services\ModulC;

use App\Models\CommentModel;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * Komentar ketidaksesuaian di Detail Naskah (US-5.4, S4-03).
 *
 * Aturan:
 *   - Semua peran selain admin boleh berkomentar.
 *   - Pemilik boleh mengubah/menghapus selama status BARU.
 *   - Admin tidak menghapus; admin menandai DIBACA, lalu komentar terkunci.
 */
class NaskahCommentService
{
    public const MAX_LENGTH = 2000;

    public const ADMIN_ROLE = 'admin';

    /**
     * Pengguna aktif beserta perannya, atau null bila tidak ada.
     *
     * @return array{id: string, email: string, role: string|null}|null
     */
    public function user(?string $userId): ?array
    {
        if (! is_string($userId) || ! Str::isUuid($userId)) {
            return null;
        }

        $row = DB::table('users as u')
            ->leftJoin('roles as r', 'r.id', '=', 'u.role_id')
            ->where('u.id', $userId)
            ->first(['u.id', 'u.email', 'r.name as role']);

        return $row ? ['id' => $row->id, 'email' => $row->email, 'role' => $row->role] : null;
    }

    /**
     * Pengguna non-admin yang bisa dipilih di halaman preview (sampai SSO dipakai).
     *
     * @return list<array{id: string, email: string, role: string|null}>
     */
    public function commenters(): array
    {
        return DB::table('users as u')
            ->leftJoin('roles as r', 'r.id', '=', 'u.role_id')
            ->where(fn ($query) => $query->whereNull('r.name')->orWhere('r.name', '<>', self::ADMIN_ROLE))
            ->orderBy('u.email')
            ->get(['u.id', 'u.email', 'r.name as role'])
            ->map(fn ($row) => ['id' => $row->id, 'email' => $row->email, 'role' => $row->role])
            ->all();
    }

    public function documentExists(int $naskahId): bool
    {
        return DB::table('naskah')->where('naskah_id', $naskahId)->exists();
    }

    /**
     * Komentar satu naskah yang boleh dilihat pengguna, terlama di atas.
     *
     * @return list<array<string, mixed>>
     */
    public function list(int $naskahId, ?string $viewerId, bool $viewerIsAdmin): array
    {
        // Admin melihat semua komentar; pengguna lain hanya komentarnya sendiri
        // (desain "Komentar yang Anda kirim"). Disaring di sini agar komentar
        // orang lain tidak ikut terkirim ke browser.
        if (! $viewerIsAdmin && $viewerId === null) {
            return [];
        }

        $comments = CommentModel::where('naskah_id', $naskahId)
            ->when(! $viewerIsAdmin, fn ($query) => $query->where('user_id', $viewerId))
            ->orderBy('created_at')
            ->orderBy('id')
            ->get();
        $authors = $this->authors($comments->pluck('user_id')->filter()->unique()->values()->all());

        return $comments
            ->map(fn (CommentModel $comment) => $this->toEntry($comment, $viewerId, $viewerIsAdmin, $authors))
            ->all();
    }

    public function create(int $naskahId, string $userId, string $content): CommentModel
    {
        return CommentModel::create([
            'naskah_id' => $naskahId,
            'user_id' => $userId,
            'content' => $content,
            'status' => CommentModel::STATUS_BARU,
        ])->refresh();
    }

    /**
     * Hanya berhasil selama status BARU, termasuk bila admin menandai dibaca
     * pada saat yang hampir bersamaan.
     */
    public function update(CommentModel $comment, string $content): bool
    {
        return CommentModel::whereKey($comment->id)
            ->where('status', CommentModel::STATUS_BARU)
            ->update(['content' => $content, 'updated_at' => now()]) === 1;
    }

    public function delete(CommentModel $comment): bool
    {
        return CommentModel::whereKey($comment->id)
            ->where('status', CommentModel::STATUS_BARU)
            ->delete() === 1;
    }

    public function markRead(CommentModel $comment, ?string $adminId): CommentModel
    {
        CommentModel::whereKey($comment->id)
            ->where('status', CommentModel::STATUS_BARU)
            ->update([
                'status' => CommentModel::STATUS_DIBACA,
                'dibaca_oleh' => $adminId,
                'dibaca_pada' => now(),
            ]);

        return $comment->refresh();
    }

    /**
     * Bentuk komentar untuk React. Hak tombol dihitung untuk pengguna yang melihat.
     *
     * @param  array<string, array{id: string, email: string, role: string|null}>|null  $authors
     * @return array<string, mixed>
     */
    public function toEntry(CommentModel $comment, ?string $viewerId, bool $viewerIsAdmin, ?array $authors = null): array
    {
        $authors ??= $this->authors(array_filter([$comment->user_id]));
        $isOwner = ! $viewerIsAdmin && $viewerId !== null && $comment->user_id === $viewerId;
        $isOpen = ! $comment->isLocked();

        return [
            'id' => $comment->id,
            'documentId' => $comment->naskah_id,
            'author' => $authors[$comment->user_id] ?? null,
            'content' => $comment->content,
            'status' => $comment->status,
            'createdAt' => $comment->created_at?->toIso8601String(),
            'updatedAt' => $comment->updated_at?->toIso8601String(),
            'isEdited' => $comment->updated_at !== null && $comment->created_at !== null
                && $comment->updated_at->gt($comment->created_at),
            'readAt' => $comment->dibaca_pada?->toIso8601String(),
            'canEdit' => $isOwner && $isOpen,
            'canDelete' => $isOwner && $isOpen,
            'canMarkRead' => $viewerIsAdmin && $isOpen,
        ];
    }

    /**
     * @param  list<string>  $userIds
     * @return array<string, array{id: string, email: string, role: string|null}>
     */
    private function authors(array $userIds): array
    {
        if ($userIds === []) {
            return [];
        }

        return DB::table('users as u')
            ->leftJoin('roles as r', 'r.id', '=', 'u.role_id')
            ->whereIn('u.id', $userIds)
            ->get(['u.id', 'u.email', 'r.name as role'])
            ->mapWithKeys(fn ($row) => [$row->id => ['id' => $row->id, 'email' => $row->email, 'role' => $row->role]])
            ->all();
    }
}
