<?php

namespace App\Services\ModulC;

use App\Models\CommentModel;
use App\Services\AuditLogService;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

/**
 * Komentar ketidaksesuaian di Detail Naskah (Modul C #7, US-5.4, S4-03).
 *
 * Aturan (arahan PM 08/12/2026):
 *   - Hanya untuk naskah MoU, PKS, dan IA.
 *   - Semua peran selain admin boleh berkomentar (jenis & bagian naskah opsional).
 *     Komentar baru berstatus MENUNGGU ("Menunggu Konfirmasi") dan memberi
 *     notifikasi ke semua admin.
 *   - Admin tidak menghapus; tombolnya hanya "Tandai dibaca" (MENUNGGU -> DIBACA)
 *     dan "Ditindaklanjuti" (-> DITINDAKLANJUTI, "Sudah Ditindaklanjuti").
 *     Keduanya memberi notifikasi ke pelapor.
 *   - Pemilik boleh mengubah/menghapus selama belum DITINDAKLANJUTI.
 *   - "Nilai seharusnya" (H9) opsional, menunggu PM apakah wajib; ikut tertulis di notifikasi admin.
 *
 * Notifikasi ditulis langsung ke tabel notifications (milik Modul A) lewat
 * notify(); ganti isinya bila INotificationContract dari Modul A sudah tersedia.
 * Setiap notifikasi komentar menyimpan comment_id. Admin bisa menindaklanjuti
 * langsung dari lonceng (PATCH /modul-c/komentar/{id}/tindaklanjuti); setelah
 * ditindaklanjuti (atau komentar dihapus pemiliknya), notifikasi KOMENTAR_BARU
 * komentar itu di semua admin ditandai terbaca.
 */
class NaskahCommentService
{
    private ?bool $notificationsHaveCommentId = null;

    private ?bool $notificationsHaveNaskahId = null;

    public const MAX_LENGTH = 2000;

    /** Panjang kolom comments.nilai_seharusnya. */
    public const MAX_NILAI_LENGTH = 500;

    public const ADMIN_ROLE = 'admin';

    /** Jenis naskah yang boleh dikomentari. */
    public const COMMENTABLE_TYPES = NaskahAnalyticsService::MAIN_TYPES;

    public const NOTIFY_NEW = 'KOMENTAR_BARU';

    public const NOTIFY_READ = 'KOMENTAR_DIBACA';

    public const NOTIFY_FOLLOWED_UP = 'KOMENTAR_DITINDAKLANJUTI';

    /**
     * Pilihan "Jenis ketidaksesuaian" (6 pilihan, Figma 105:6937).
     * ASUMSI: hanya "Nama mitra / pihak keliru" yang terlihat di desain; sisanya
     * menyesuaikan kolom naskah. Samakan dengan Figma bila daftarnya sudah pasti
     * (cukup ubah daftar ini, tanpa migration).
     */
    public const JENIS_OPTIONS = [
        'Nama mitra / pihak keliru',
        'Jenis naskah keliru',
        'Tanggal berlaku / berakhir keliru',
        'Ruang lingkup kerja sama keliru',
        'Dokumen / lampiran tidak sesuai',
        'Lainnya',
    ];

    /**
     * Pilihan "Bagian naskah". ASUMSI: hanya "Para pihak" yang terlihat di desain.
     */
    public const BAGIAN_OPTIONS = [
        'Para pihak',
        'Judul naskah',
        'Masa berlaku',
        'Ruang lingkup',
        'Dokumen / lampiran',
        'Lainnya',
    ];

    public const STATUS_LABELS = [
        CommentModel::STATUS_MENUNGGU => 'Menunggu Konfirmasi',
        CommentModel::STATUS_DIBACA => 'Dibaca',
        CommentModel::STATUS_DITINDAKLANJUTI => 'Sudah Ditindaklanjuti',
    ];

    /**
     * Pengguna aktif beserta perannya, atau null bila tidak ada atau sudah dinonaktifkan (H7).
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
            ->where('u.is_active', true)
            ->first(['u.id', 'u.email', 'r.name as role']);

        return $row ? ['id' => $row->id, 'email' => $row->email, 'role' => $row->role] : null;
    }

    /** Pesan bila "nilai seharusnya" dari browser tidak valid; kosong diperbolehkan. */
    public static function nilaiError(mixed $value): ?string
    {
        if ($value === null || (is_string($value) && mb_strlen(trim($value)) <= self::MAX_NILAI_LENGTH)) {
            return null;
        }

        return 'Nilai seharusnya maksimal '.self::MAX_NILAI_LENGTH.' karakter.';
    }

    public function documentExists(int $naskahId): bool
    {
        return DB::table('naskah')->where('id', $naskahId)->exists();
    }

    /** Naskah ada dan berjenis MoU/PKS/IA. */
    public function documentCommentable(int $naskahId): bool
    {
        return DB::table('naskah')
            ->where('id', $naskahId)
            ->whereIn('jenis', self::COMMENTABLE_TYPES)
            ->exists();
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

    /** Simpan komentar baru (Menunggu Konfirmasi) dan beri tahu semua admin. */
    public function create(int $naskahId, string $userId, string $content, ?string $jenis = null, ?string $bagian = null, ?string $nilai = null): CommentModel
    {
        return DB::transaction(function () use ($naskahId, $userId, $content, $jenis, $bagian, $nilai) {
            $comment = CommentModel::create([
                'naskah_id' => $naskahId,
                'user_id' => $userId,
                'content' => $content,
                'jenis_ketidaksesuaian' => $jenis,
                'bagian_naskah' => $bagian,
                'nilai_seharusnya' => $nilai,
                'status' => CommentModel::STATUS_MENUNGGU,
            ])->refresh();

            $document = $this->document($naskahId);
            $reporter = $this->user($userId)['email'] ?? 'Pengguna';
            $this->notify(
                $this->adminIds(),
                'Komentar ketidaksesuaian baru',
                $reporter.' melaporkan ketidaksesuaian pada '.$document.': '.Str::limit($content, 150)
                    .($nilai !== null ? ' (seharusnya: '.Str::limit($nilai, 150).')' : ''),
                self::NOTIFY_NEW,
                $comment->id,
                $naskahId,
            );

            app(AuditLogService::class)->record(
                $userId,
                'COMMENT_CREATE',
                'comments',
                (string) $comment->id,
                null,
                [
                    'naskah_id' => $naskahId,
                    'document' => $document,
                    'content' => Str::limit($content, 200),
                    'nilai_seharusnya' => $nilai,
                    'status' => $comment->status,
                ],
                request()->ip(),
            );

            return $comment;
        });
    }

    /**
     * Hanya berhasil selama Menunggu Konfirmasi (M7), termasuk bila admin
     * membaca atau menindaklanjuti pada saat yang hampir bersamaan.
     */
    public function update(CommentModel $comment, string $content, ?string $jenis = null, ?string $bagian = null, ?string $nilai = null): bool
    {
        return CommentModel::whereKey($comment->id)
            ->whereIn('status', CommentModel::EDITABLE_STATUSES)
            ->update([
                'content' => $content,
                'jenis_ketidaksesuaian' => $jenis,
                'bagian_naskah' => $bagian,
                'nilai_seharusnya' => $nilai,
                'updated_at' => now(),
            ]) === 1;
    }

    public function delete(CommentModel $comment): bool
    {
        return DB::transaction(function () use ($comment) {
            $deleted = CommentModel::whereKey($comment->id)
                ->whereIn('status', CommentModel::EDITABLE_STATUSES)
                ->delete() === 1;
            if ($deleted) {
                // Komentarnya sudah tidak ada; jangan biarkan admin menindaklanjuti dari lonceng.
                $this->closeAdminNotifications($comment->id);
            }

            return $deleted;
        });
    }

    /**
     * "Tandai dibaca": MENUNGGU -> DIBACA, pelapor diberi tahu.
     * Mengembalikan null bila komentar sudah dibaca/ditindaklanjuti.
     */
    public function markRead(CommentModel $comment, ?string $adminId): ?CommentModel
    {
        return $this->transition(
            $comment,
            [CommentModel::STATUS_MENUNGGU],
            ['status' => CommentModel::STATUS_DIBACA, 'dibaca_oleh' => $adminId, 'dibaca_pada' => now()],
            'Komentar Anda sudah dibaca',
            'sudah dibaca admin',
            self::NOTIFY_READ,
        );
    }

    /**
     * "Ditindaklanjuti": MENUNGGU/DIBACA -> DITINDAKLANJUTI, pelapor diberi tahu.
     * Bila belum ditandai dibaca, waktu dibaca ikut diisi. Mengembalikan null
     * bila komentar sudah ditindaklanjuti.
     *
     * Satu-satunya jalur tindak lanjut, juga untuk halaman naskah Modul A (PATCH /admin/comments/{id}/decision, audit M6):
     * $reply = balasan admin (kolom reply_message), $decision = keputusan Modul A (ACCEPT/REJECT). Keduanya ikut
     * di notifikasi pelapor dan audit log.
     */
    public function followUp(CommentModel $comment, ?string $adminId, ?string $reply = null, ?string $decision = null): ?CommentModel
    {
        $now = now();
        $reply = $reply !== null && trim($reply) !== '' ? trim($reply) : null;
        $changes = [
            'status' => CommentModel::STATUS_DITINDAKLANJUTI,
            'ditindaklanjuti_oleh' => $adminId,
            'ditindaklanjuti_pada' => $now,
        ];
        if ($reply !== null && Schema::hasColumn('comments', 'reply_message')) {
            $changes['reply_message'] = $reply;
        }

        return $this->transition(
            $comment,
            CommentModel::OPEN_STATUSES,
            $changes,
            'Komentar Anda sudah ditindaklanjuti',
            'sudah ditindaklanjuti admin'.($decision !== null ? " ({$decision})" : '').($reply !== null ? ': '.Str::limit($reply, 150) : ''),
            self::NOTIFY_FOLLOWED_UP,
            function () use ($comment, $adminId, $now) {
                // toBase(): updated_at tidak ikut berubah, karena updated_at hanya untuk perubahan isi oleh pemilik (BUG-C-002).
                CommentModel::whereKey($comment->id)
                    ->whereNull('dibaca_pada')
                    ->toBase()
                    ->update(['dibaca_oleh' => $adminId, 'dibaca_pada' => $now]);
                $this->closeAdminNotifications($comment->id);
            },
            array_filter(['decision' => $decision, 'reply' => $reply], fn ($value) => $value !== null),
        );
    }

    /**
     * Tandai terbaca notifikasi "komentar baru" satu komentar di semua admin.
     * Mengembalikan jumlah notifikasi yang berubah (0 bila kolom comment_id belum ada).
     */
    public function closeAdminNotifications(string $commentId): int
    {
        if (! $this->notificationsHaveCommentId()) {
            return 0;
        }

        return DB::table('notifications')
            ->where('comment_id', $commentId)
            ->where('type', self::NOTIFY_NEW)
            ->where('is_read', false)
            ->update(['is_read' => true]);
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
        $isEditable = $isOwner && $comment->isEditable();

        return [
            'id' => $comment->id,
            'documentId' => $comment->naskah_id,
            'author' => $authors[$comment->user_id] ?? null,
            'content' => $comment->content,
            'jenis' => $comment->jenis_ketidaksesuaian,
            'bagian' => $comment->bagian_naskah,
            'nilaiSeharusnya' => $comment->nilai_seharusnya,
            'replyMessage' => $comment->reply_message ?? null,
            'status' => $comment->status,
            'statusLabel' => self::STATUS_LABELS[$comment->status] ?? $comment->status,
            'createdAt' => $comment->created_at?->toIso8601String(),
            'updatedAt' => $comment->updated_at?->toIso8601String(),
            'isEdited' => $comment->updated_at !== null && $comment->created_at !== null
                && $comment->updated_at->gt($comment->created_at),
            'readAt' => $comment->dibaca_pada?->toIso8601String(),
            'followedUpAt' => $comment->ditindaklanjuti_pada?->toIso8601String(),
            'canEdit' => $isEditable,
            'canDelete' => $isEditable,
            'canMarkRead' => $viewerIsAdmin && $comment->status === CommentModel::STATUS_MENUNGGU,
            'canFollowUp' => $viewerIsAdmin && $isOpen,
        ];
    }

    /**
     * Ubah status secara bersyarat (aman bila dua admin menekan bersamaan),
     * lalu beri tahu pelapor di transaksi yang sama.
     *
     * @param  list<string>  $from
     * @param  array<string, mixed>  $changes
     * @param  (callable(): mixed)|null  $after  dijalankan bila status berhasil diubah
     */
    /**
     * @param  array<string, string>  $audit  data tambahan untuk audit log tindak lanjut
     */
    private function transition(CommentModel $comment, array $from, array $changes, string $title, string $phrase, string $type, ?callable $after = null, array $audit = []): ?CommentModel
    {
        $done = DB::transaction(function () use ($comment, $from, $changes, $title, $phrase, $type, $after, $audit) {
            // toBase(): update lewat Eloquent ikut mengisi updated_at sehingga komentar tampil "diubah" (isEdited)
            // padahal isinya tidak diubah pemilik. Perubahan status admin tidak boleh menyentuh updated_at (BUG-C-002).
            $count = CommentModel::whereKey($comment->id)->whereIn('status', $from)->toBase()->update($changes);
            if ($count === 1 && $after !== null) {
                $after();
            }

            if ($count === 1 && $comment->user_id !== null) {
                $bagianSuffix = ! empty($comment->bagian_naskah) ? ' (Bagian: '.$comment->bagian_naskah.')' : '';
                $this->notify(
                    [$comment->user_id],
                    $title,
                    'Komentar Anda pada '.$this->document($comment->naskah_id).$bagianSuffix.' '.$phrase.'.',
                    $type,
                    $comment->id,
                    (int) $comment->naskah_id,
                );
            }

            if ($count === 1 && $type === self::NOTIFY_FOLLOWED_UP) {
                app(AuditLogService::class)->record(
                    $changes['ditindaklanjuti_oleh'] ?? null,
                    'COMMENT_FOLLOW_UP',
                    'comments',
                    (string) $comment->id,
                    ['status' => $comment->status],
                    [
                        'naskah_id' => $comment->naskah_id,
                        'document' => $this->document($comment->naskah_id),
                        'status' => CommentModel::STATUS_DITINDAKLANJUTI,
                        ...$audit,
                    ],
                    request()->ip(),
                );
            }

            return $count === 1;
        });

        return $done ? $comment->refresh() : null;
    }

    /**
     * Satu notifikasi untuk tiap penerima (tabel notifications, Modul A).
     *
     * @param  list<string>  $userIds
     */
    private function notify(array $userIds, string $title, string $message, string $type, string $commentId, ?int $naskahId = null): void
    {
        if ($userIds === []) {
            return;
        }

        $now = now();
        $withCommentId = $this->notificationsHaveCommentId();
        $withNaskahId = $naskahId !== null && $this->notificationsHaveNaskahId();
        DB::table('notifications')->insert(array_map(fn (string $userId) => [
            'user_id' => $userId,
            'title' => $title,
            'message' => $message,
            'type' => $type,
            'is_read' => false,
            'created_at' => $now,
            ...($withCommentId ? ['comment_id' => $commentId] : []),
            ...($withNaskahId ? ['naskah_id' => $naskahId] : []),
        ], $userIds));
    }

    /** Kolom comment_id dibuat migrasi Modul C 2026_12_09_000001 (dan Modul A). */
    private function notificationsHaveCommentId(): bool
    {
        return $this->notificationsHaveCommentId ??= Schema::hasColumn('notifications', 'comment_id');
    }

    private function notificationsHaveNaskahId(): bool
    {
        return $this->notificationsHaveNaskahId ??= Schema::hasColumn('notifications', 'naskah_id');
    }

    /**
     * @return list<string>
     */
    private function adminIds(): array
    {
        return DB::table('users as u')
            ->leftJoin('roles as r', 'r.id', '=', 'u.role_id')
            // Akun admin nonaktif tidak bisa membuka komentar (ProdiScope menolaknya), jadi tidak diberi notifikasi (N35).
            ->where('u.is_active', true)
            ->where(function ($query) {
                $query->whereRaw('LOWER(r.name) = ?', [self::ADMIN_ROLE]);
                if (Schema::hasColumn('users', 'is_master_admin')) {
                    $query->orWhere('u.is_master_admin', true);
                }
                if (Schema::hasColumn('users', 'akses')) {
                    $query->orWhere('u.akses', 'like', '%Kerjasama.Admin%');
                }
            })
            ->distinct()
            ->orderBy('u.id')
            ->pluck('u.id')
            ->all();
    }

    /** Contoh: PKS "Kerja sama magang". */
    private function document(?int $naskahId): string
    {
        $row = DB::table('naskah')->where('id', $naskahId)->first(['jenis', 'judul']);

        return $row ? $row->jenis.' "'.$row->judul.'"' : 'naskah';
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
