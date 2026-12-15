<?php

namespace App\Services;

use App\Helper\ToolsHelper;
use App\Models\HakAksesModel;
use App\Services\ModulC\NaskahCommentService;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

class DocumentModuleAService
{
    /** @var array<string, array{peran: string, scope: ?string, faculty_id: ?string, prodi_id: ?string}> */
    private array $scopeCache = [];

    public function __construct(
        private readonly AuditLogService $audit,
    ) {}

    /**
     * @return array<int, array<string, mixed>>
     */
    public function listDocuments(?string $type, ?object $auth): array
    {
        if (! Schema::hasTable('naskah')) {
            return [];
        }

        $docs = DB::table('naskah')
            ->leftJoin('mitra', 'mitra.id', '=', 'naskah.mitra_id')
            ->when($type, fn ($q) => $q->whereRaw('LOWER(naskah.jenis) = ?', [strtolower($type)]))
            ->orderBy('naskah.tgl_berakhir')
            ->get([
                'naskah.id',
                'naskah.kode_dokumen',
                'naskah.judul',
                'naskah.jenis',
                'naskah.tgl_berakhir',
                'naskah.berkas_pdf_path',
                'naskah.status',
                'mitra.nama as partner_name',
            ]);

        $comments = Schema::hasTable('comments')
            ? DB::table('comments')
                ->leftJoin('users', 'users.id', '=', 'comments.user_id')
                ->select(['comments.*', 'users.name as author_name', 'users.position as author_position'])
                ->orderByDesc('comments.created_at')
                ->get()
                ->groupBy('naskah_id')
            : collect();

        $unitsByNaskah = Schema::hasTable('naskah_unit') && Schema::hasTable('fakultas')
            ? DB::table('naskah_unit')
                ->join('fakultas', 'fakultas.id', '=', 'naskah_unit.fakultas_id')
                ->leftJoin('modul_b_prodi', 'modul_b_prodi.id', '=', 'naskah_unit.prodi_id')
                ->get(['naskah_unit.naskah_id', 'fakultas.nama as faculty_name', 'modul_b_prodi.nama as prodi_name'])
                ->groupBy('naskah_id')
            : collect();

        return $docs->map(function ($doc) use ($comments, $unitsByNaskah, $auth) {
            $units = $unitsByNaskah->get($doc->id) ?? collect();
            $firstUnit = $units->first();

            $docComments = ($comments->get($doc->id) ?? collect())->map(function ($c) {
                $replies = [];
                if (! empty($c->reply_message)) {
                    $replies[] = [
                        'id' => $c->id . '-reply',
                        'authorName' => 'Admin Kerja Sama',
                        'message' => $c->reply_message,
                        'createdAt' => $c->ditindaklanjuti_pada ?? $c->updated_at,
                    ];
                }

                return [
                    'id' => $c->id,
                    'authorName' => $c->author_name ?? 'Pengguna',
                    'authorPosition' => $c->author_position ?? '',
                    'message' => $c->content,
                    'status' => $c->status,
                    'createdAt' => $c->created_at,
                    'replies' => $replies,
                ];
            })->values()->all();

            $mappedDoc = (object) [
                'id' => (int) $doc->id,
                'kode_dokumen' => $doc->kode_dokumen,
                'title' => $doc->judul ?: ($doc->kode_dokumen ?: "Naskah #{$doc->id}"),
                'type' => $doc->jenis,
                'status' => $doc->status,
                'partner_name' => $doc->partner_name ?: '-',
                'end_date' => $doc->tgl_berakhir,
                'pdf_file_url' => $doc->berkas_pdf_path,
                'excel_file_url' => null,
            ];

            return [
                'id' => (int) $doc->id,
                'kodeDokumen' => $doc->kode_dokumen,
                'title' => $mappedDoc->title,
                'type' => $doc->jenis,
                'partnerName' => $mappedDoc->partner_name,
                'facultyName' => $firstUnit?->faculty_name ?? 'Institusi',
                'prodiName' => $firstUnit?->prodi_name,
                'endDate' => $doc->tgl_berakhir,
                'canDownloadPdf' => $this->canDownload($mappedDoc, 'pdf', $auth),
                'canDownloadExcel' => $this->canDownload($mappedDoc, 'excel', $auth),
                'comments' => $docComments,
            ];
        })->values()->all();
    }

    public function resolveNaskah(string $idOrKode): ?object
    {
        if (! Schema::hasTable('naskah')) {
            return null;
        }

        $query = DB::table('naskah')
            ->leftJoin('mitra', 'mitra.id', '=', 'naskah.mitra_id');

        if (ctype_digit($idOrKode)) {
            $query->where('naskah.id', (int) $idOrKode);
        } elseif (Schema::hasColumn('naskah', 'kode_dokumen')) {
            $query->whereRaw('LOWER(naskah.kode_dokumen) = ?', [strtolower($idOrKode)]);
        } else {
            return null;
        }

        $row = $query->first([
            'naskah.id',
            Schema::hasColumn('naskah', 'kode_dokumen') ? 'naskah.kode_dokumen' : DB::raw('NULL as kode_dokumen'),
            'naskah.judul',
            'naskah.jenis',
            'naskah.tgl_berakhir',
            'naskah.berkas_pdf_path',
            'naskah.status',
            'mitra.nama as partner_name',
        ]);

        if (! $row) {
            return null;
        }

        return (object) [
            'id' => (int) $row->id,
            'kode_dokumen' => $row->kode_dokumen,
            'title' => $row->judul ?: ($row->kode_dokumen ?: "Naskah #{$row->id}"),
            'type' => $row->jenis,
            'status' => $row->status,
            'partner_name' => $row->partner_name ?: '-',
            'end_date' => $row->tgl_berakhir,
            'pdf_file_url' => $row->berkas_pdf_path,
            'excel_file_url' => null,
        ];
    }

    /**
     * Aturan akses naskah (satu sumber untuk Modul A & Modul B). Melihat dan mengunduh PDF memakai aturan yang sama:
     *   Admin              : semua berkas, termasuk Draft (pengelola berkas)
     *   Data (excel)       : semua pengguna login, untuk MoU, PKS, dan IA
     *   PDF MoU            : semua pengguna login
     *   PDF PKS & IA       : tingkat prodi = Kaprodi prodi itu & Rektor; tingkat fakultas = Dekan fakultas itu & Rektor
     *
     * @param  object  $doc  butuh id, type (jenis), dan status
     */
    public function canDownload(object $doc, string $format, ?object $auth): bool
    {
        if (! $auth || ! in_array($format, ['pdf', 'excel'], true)) {
            return false;
        }

        if (ToolsHelper::hasFullMenuAccess($auth->roles ?? [], $auth->akses ?? [])) {
            return true;
        }

        if (($doc->status ?? 'Draft') === 'Draft') {
            return false;
        }

        if ($format === 'excel' || strcasecmp((string) $doc->type, 'MoU') === 0) {
            return true;
        }

        $scope = $this->userScope($auth);

        return match ($scope['peran']) {
            // Hanya Rektor; Wakil Rektor (scope wr-1..3) tidak termasuk.
            'pejabat' => $scope['scope'] === 'rektor',
            'dekan' => $scope['faculty_id'] !== null && $this->isFacultyDocument((int) $doc->id, $scope['faculty_id']),
            'kaprodi' => $scope['prodi_id'] !== null && $this->isProdiDocument((int) $doc->id, $scope['prodi_id']),
            default => false,
        };
    }

    public function addComment(string $idOrKode, string $message, object $auth, ?string $ip): array
    {
        $doc = $this->resolveNaskah($idOrKode);
        abort_unless($doc, 404, 'Dokumen tidak ditemukan.');

        $userId = $this->resolveValidUserId($auth->id ?? null, $auth);
        $commentId = (string) Str::uuid();

        DB::table('comments')->insert([
            'id' => $commentId,
            'naskah_id' => $doc->id,
            'user_id' => $userId,
            'content' => trim($message),
            'status' => 'MENUNGGU',
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        if (Schema::hasTable('notifications') && Schema::hasTable('users')) {
            $admins = DB::table('users')
                ->leftJoin('roles', 'roles.id', '=', 'users.role_id')
                ->where(function ($q) {
                    $q->whereRaw("LOWER(roles.name) = 'admin'");
                    if (Schema::hasColumn('users', 'is_master_admin')) {
                        $q->orWhere('users.is_master_admin', true);
                    }
                    if (Schema::hasColumn('users', 'akses')) {
                        $q->orWhere('users.akses', 'like', '%Kerjasama.Admin%');
                    }
                })
                ->distinct()
                ->pluck('users.id');

            $hasNaskahId = Schema::hasColumn('notifications', 'naskah_id');
            foreach ($admins as $adminId) {
                $notif = [
                    'id' => (string) Str::uuid(),
                    'user_id' => $adminId,
                    'comment_id' => $commentId,
                    'type' => NaskahCommentService::NOTIFY_NEW,
                    'title' => 'Komentar baru pada ' . $doc->type,
                    'message' => ($auth->name ?? 'Pengguna') . ' mengomentari "' . $doc->title . '": ' . Str::limit(trim($message), 120),
                    'is_read' => false,
                    'created_at' => now(),
                ];
                if ($hasNaskahId) {
                    $notif['naskah_id'] = $doc->id;
                }
                DB::table('notifications')->insert($notif);
            }
        }

        $this->audit->record(
            $userId,
            'COMMENT_CREATE',
            'comments',
            $commentId,
            null,
            ['naskah_id' => $doc->id, 'document' => $doc->title, 'content' => trim($message), 'status' => 'MENUNGGU'],
            $ip,
        );

        return ['id' => $commentId];
    }

    public function followUpComment(string $commentId, string $decision, ?string $replyMessage, object $auth, ?string $ip): void
    {
        $comment = DB::table('comments')->where('id', $commentId)->first();
        abort_unless($comment, 404, 'Komentar tidak ditemukan.');

        $doc = DB::table('naskah')->where('id', $comment->naskah_id)->first();
        $adminUserId = $this->resolveValidUserId($auth->id ?? null, $auth);
        $oldStatus = $comment->status;
        $now = now();

        $updates = [
            'status' => 'DITINDAKLANJUTI',
            'ditindaklanjuti_oleh' => $adminUserId,
            'ditindaklanjuti_pada' => $now,
            'updated_at' => $now,
        ];
        if (empty($comment->dibaca_pada)) {
            $updates['dibaca_oleh'] = $adminUserId;
            $updates['dibaca_pada'] = $now;
        }
        if (Schema::hasColumn('comments', 'reply_message')) {
            $updates['reply_message'] = $replyMessage !== null && trim($replyMessage) !== '' ? trim($replyMessage) : null;
        }

        DB::table('comments')->where('id', $commentId)->update($updates);
        app(NaskahCommentService::class)->closeAdminNotifications($commentId);

        if (Schema::hasTable('notifications') && $comment->user_id) {
            $docTitle = $doc ? ($doc->judul ?: ($doc->kode_dokumen ?: "Naskah #{$doc->id}")) : 'dokumen';
            $bagianSuffix = ! empty($comment->bagian_naskah) ? " (Bagian: {$comment->bagian_naskah})" : '';
            $replyText = ($replyMessage !== null && trim($replyMessage) !== '') ? ' — ' . trim($replyMessage) : '';
            $notif = [
                'id' => (string) Str::uuid(),
                'user_id' => $comment->user_id,
                'comment_id' => $commentId,
                'type' => NaskahCommentService::NOTIFY_FOLLOWED_UP,
                'title' => "Tindak lanjut komentar ({$decision})",
                'message' => "Admin menetapkan {$decision} pada komentar Anda di \"{$docTitle}\"{$bagianSuffix}{$replyText}",
                'is_read' => false,
                'created_at' => $now,
            ];
            if (Schema::hasColumn('notifications', 'naskah_id') && $comment->naskah_id) {
                $notif['naskah_id'] = (int) $comment->naskah_id;
            }
            DB::table('notifications')->insert($notif);
        }

        $this->audit->record(
            $adminUserId,
            'COMMENT_DECISION',
            'comments',
            $commentId,
            ['status' => $oldStatus],
            ['status' => 'DITINDAKLANJUTI', 'decision' => $decision, 'reply' => $replyMessage],
            $ip,
        );
    }

    /** Naskah tingkat fakultas: unit fakultas tanpa prodi. */
    private function isFacultyDocument(int $naskahId, string $facultyUuid): bool
    {
        return DB::table('naskah_unit as nu')
            ->join('fakultas as f', 'f.id', '=', 'nu.fakultas_id')
            ->where('nu.naskah_id', $naskahId)
            ->whereNull('nu.prodi_id')
            ->where('f.faculty_uuid', $facultyUuid)
            ->exists();
    }

    /**
     * Naskah tingkat prodi: unit pelaksana di naskah_unit menunjuk prodi itu secara langsung.
     * naskah_prodi tidak dipakai bila naskah punya naskah_unit, karena trigger Modul B (migrasi 2026_12_14_000003)
     * juga menyalin naskah tingkat fakultas ke semua prodi di fakultasnya; dokumen PKS/IA fakultas tetap hanya
     * untuk Dekan & Rektor (audit N25). naskah_prodi hanya dibaca untuk naskah tanpa naskah_unit (data lama).
     */
    private function isProdiDocument(int $naskahId, string $prodiUuid): bool
    {
        if (DB::table('naskah_unit')->where('naskah_id', $naskahId)->exists()) {
            return DB::table('naskah_unit as nu')
                ->join('modul_b_prodi as mbp', 'mbp.id', '=', 'nu.prodi_id')
                ->where('nu.naskah_id', $naskahId)
                ->where('mbp.prodi_uuid', $prodiUuid)
                ->exists();
        }

        return DB::table('naskah_prodi')->where('naskah_id', $naskahId)->where('prodi_id', $prodiUuid)->exists();
    }

    /**
     * Peran & unit pengguna login, dibaca sekali per pengguna (dipanggil untuk setiap naskah di daftar).
     *
     * @return array{peran: string, scope: ?string, faculty_id: ?string, prodi_id: ?string}
     */
    public function userScope(object $auth): array
    {
        return $this->scopeCache[(string) ($auth->id ?? '')] ??= $this->resolveUserScope($auth);
    }

    /**
     * @return array{peran: string, scope: ?string, faculty_id: ?string, prodi_id: ?string}
     */
    private function resolveUserScope(object $auth): array
    {
        $peran = 'pegawai';
        $scope = null;
        $facultyId = null;
        $prodiId = null;

        if (! empty($auth->id) && Schema::hasTable('users')) {
            $cols = ['position', 'faculty_id', 'prodi_id', 'is_active'];
            if (Schema::hasColumn('users', 'peran')) {
                $cols[] = 'peran';
            }
            if (Schema::hasColumn('users', 'scope')) {
                $cols[] = 'scope';
            }
            $u = DB::table('users')->where('id', $auth->id)->first($cols);
            if ($u && ! $u->is_active) {
                // Akun yang dinonaktifkan tidak lagi membawa peran & unitnya.
                return ['peran' => 'pegawai', 'scope' => null, 'faculty_id' => null, 'prodi_id' => null];
            }
            if ($u) {
                $scope = strtolower(trim((string) ($u->scope ?? ''))) ?: null;
                $facultyId = $u->faculty_id ? (string) $u->faculty_id : null;
                $prodiId = $u->prodi_id ? (string) $u->prodi_id : null;
                if (! empty($u->peran) && $u->peran !== 'pegawai') {
                    $peran = strtolower((string) $u->peran);
                } else {
                    $pos = strtolower((string) $u->position);
                    if (str_contains($pos, 'rektor') || str_contains($pos, 'wr')) {
                        $peran = 'pejabat';
                    } elseif (str_contains($pos, 'dekan')) {
                        $peran = 'dekan';
                    } elseif (str_contains($pos, 'kaprodi')) {
                        $peran = 'kaprodi';
                    }
                }
            }
        }

        if (! empty($auth->id) && class_exists(HakAksesModel::class)) {
            $hak = HakAksesModel::where('id', $auth->id)->first();
            if ($hak) {
                if ($peran === 'pegawai' && ! empty($hak->peran)) {
                    $peran = strtolower((string) $hak->peran);
                }
                if ($facultyId === null && $hak->scope && Schema::hasTable('faculties')) {
                    $f = DB::table('faculties')
                        ->whereRaw('LOWER(abbreviation) = ?', [strtolower($hak->scope)])
                        ->orWhereRaw('LOWER(name) = ?', [strtolower($hak->scope)])
                        ->value('id');
                    $facultyId = $f ? (string) $f : null;
                }
                if ($prodiId === null && $hak->scope && Schema::hasTable('prodi')) {
                    $pQuery = DB::table('prodi')
                        ->whereRaw('LOWER(name) = ?', [strtolower($hak->scope)]);
                    if (Schema::hasColumn('prodi', 'kode')) {
                        $pQuery->orWhereRaw('LOWER(kode) = ?', [strtolower($hak->scope)]);
                    }
                    if (Schema::hasColumn('prodi', 'abbreviation')) {
                        $pQuery->orWhereRaw('LOWER(abbreviation) = ?', [strtolower($hak->scope)]);
                    }
                    $p = $pQuery->value('id');
                    $prodiId = $p ? (string) $p : null;
                }
            }
        }

        return [
            'peran' => $peran,
            'scope' => $scope,
            'faculty_id' => $facultyId,
            'prodi_id' => $prodiId,
        ];
    }

    private function resolveValidUserId(?string $userId, object $auth): string
    {
        if ($userId && Schema::hasTable('users')) {
            $existing = DB::table('users')->where('id', $userId)->value('id');
            if ($existing) {
                return $existing;
            }
        }

        $fallback = Schema::hasTable('users') ? DB::table('users')->value('id') : null;
        if ($fallback) {
            return $fallback;
        }

        $id = $userId ?: (string) Str::uuid();
        $roleId = Schema::hasTable('roles') ? (DB::table('roles')->value('id') ?? 1) : 1;
        $row = [
            'id' => $id,
            'name' => $auth->name ?? 'Pengguna',
            'email' => $auth->email ?? 'user@del.ac.id',
            'role_id' => $roleId,
            'created_at' => now(),
        ];
        if (Schema::hasColumn('users', 'sso_user_id')) {
            $row['sso_user_id'] = $auth->username ?? $id;
        }
        if (Schema::hasColumn('users', 'position')) {
            $row['position'] = 'Pengguna';
        }
        if (Schema::hasColumn('users', 'term_start')) {
            $row['term_start'] = now()->toDateString();
        }
        if (Schema::hasColumn('users', 'status')) {
            $row['status'] = 'Enrolled';
        }
        if (Schema::hasColumn('users', 'cis_active')) {
            $row['cis_active'] = true;
        }
        if (Schema::hasColumn('users', 'theme_pref')) {
            $row['theme_pref'] = 'light';
        }
        if (Schema::hasColumn('users', 'password_hash')) {
            $row['password_hash'] = '';
        }

        DB::table('users')->insert($row);

        return $id;
    }
}
