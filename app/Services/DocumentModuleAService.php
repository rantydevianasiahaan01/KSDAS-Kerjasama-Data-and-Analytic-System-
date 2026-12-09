<?php

namespace App\Services;

use App\Helper\ToolsHelper;
use App\Models\HakAksesModel;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

class DocumentModuleAService
{
    public function __construct(
        private readonly AuditLogService $audit,
    ) {}

    public function ensureSeeded(): void
    {
        if (! Schema::hasTable('documents') || DB::table('documents')->count() > 0) {
            return;
        }

        $facultyId = Schema::hasTable('faculties') ? DB::table('faculties')->value('id') : null;
        if ($facultyId === null && Schema::hasTable('faculties')) {
            $facultyId = DB::table('faculties')->insertGetId([
                'sdi_faculty_id' => 'fite-seed',
                'name' => 'Fakultas Informatika dan Teknik Elektro',
                'abbreviation' => 'FITE',
            ]);
        }

        $prodiId = Schema::hasTable('study_programs')
            ? DB::table('study_programs')->where('faculty_id', $facultyId)->value('id')
            : null;

        DB::table('documents')->insert([
            [
                'id' => (string) Str::uuid(),
                'title' => 'MoU Kerja Sama Pendidikan & Riset AI',
                'type' => 'MoU',
                'partner_name' => 'PT Telkom Indonesia Tbk',
                'faculty_id' => $facultyId,
                'study_program_id' => null,
                'end_date' => now()->addDays(30)->toDateString(),
                'excel_file_url' => null,
                'pdf_file_url' => null,
            ],
            [
                'id' => (string) Str::uuid(),
                'title' => 'PKS Magang Industri & Capstone Project',
                'type' => 'PKS',
                'partner_name' => 'PT Bank Central Asia Tbk',
                'faculty_id' => $facultyId,
                'study_program_id' => $prodiId,
                'end_date' => now()->addDays(15)->toDateString(),
                'excel_file_url' => null,
                'pdf_file_url' => null,
            ],
            [
                'id' => (string) Str::uuid(),
                'title' => 'IA Pertukaran Dosen & Kuliah Tamu',
                'type' => 'IA',
                'partner_name' => 'Universitas Gadjah Mada',
                'faculty_id' => $facultyId,
                'study_program_id' => $prodiId,
                'end_date' => now()->addDays(120)->toDateString(),
                'excel_file_url' => null,
                'pdf_file_url' => null,
            ],
        ]);
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    public function listDocuments(?string $type, ?object $auth): array
    {
        if (! Schema::hasTable('documents')) {
            return [];
        }

        $this->ensureSeeded();

        $faculties = Schema::hasTable('faculties')
            ? DB::table('faculties')->get()->keyBy('id')
            : collect();
        $programs = Schema::hasTable('study_programs')
            ? DB::table('study_programs')->get()->keyBy('id')
            : collect();

        $docs = DB::table('documents')
            ->when($type, fn ($q) => $q->whereRaw('LOWER(type) = ?', [strtolower($type)]))
            ->orderBy('end_date')
            ->get();

        $comments = Schema::hasTable('document_comments')
            ? DB::table('document_comments')
                ->leftJoin('users', 'users.id', '=', 'document_comments.user_id')
                ->select(['document_comments.*', 'users.name as author_name', 'users.position as author_position'])
                ->orderByDesc('document_comments.created_at')
                ->get()
                ->groupBy('document_id')
            : collect();

        $replies = Schema::hasTable('comment_replies')
            ? DB::table('comment_replies')
                ->leftJoin('users', 'users.id', '=', 'comment_replies.user_id')
                ->select(['comment_replies.*', 'users.name as author_name'])
                ->orderBy('comment_replies.created_at')
                ->get()
                ->groupBy('comment_id')
            : collect();

        return $docs->map(function ($doc) use ($faculties, $programs, $comments, $replies, $auth) {
            $fac = $doc->faculty_id ? $faculties->get($doc->faculty_id) : null;
            $prodi = $doc->study_program_id ? $programs->get($doc->study_program_id) : null;

            $docComments = ($comments->get($doc->id) ?? collect())->map(function ($c) use ($replies) {
                $cReplies = ($replies->get($c->id) ?? collect())->map(fn ($r) => [
                    'id' => $r->id,
                    'authorName' => $r->author_name ?? 'Admin',
                    'message' => $r->message,
                    'createdAt' => $r->created_at,
                ])->values()->all();

                return [
                    'id' => $c->id,
                    'authorName' => $c->author_name ?? 'Pengguna',
                    'authorPosition' => $c->author_position ?? '',
                    'message' => $c->message,
                    'status' => strtoupper((string) $c->status),
                    'createdAt' => $c->created_at,
                    'replies' => $cReplies,
                ];
            })->values()->all();

            return [
                'id' => $doc->id,
                'title' => $doc->title,
                'type' => $doc->type,
                'partnerName' => $doc->partner_name,
                'facultyName' => $fac->name ?? '-',
                'facultyAbbr' => $fac->abbreviation ?? '',
                'studyProgramName' => $prodi->name ?? '-',
                'endDate' => $doc->end_date,
                'canDownloadPdf' => $auth ? $this->canDownload($doc, 'pdf', $auth) : false,
                'canDownloadExcel' => $auth ? $this->canDownload($doc, 'excel', $auth) : false,
                'comments' => $docComments,
            ];
        })->values()->all();
    }

    public function canDownload(object $doc, string $format, object $auth): bool
    {
        $isAdmin = ToolsHelper::hasFullMenuAccess($auth->roles ?? [], $auth->akses ?? []);
        if ($isAdmin) {
            return in_array($format, ['pdf', 'excel'], true);
        }

        // View Only cannot download Excel and cannot download MoU
        if ($format !== 'pdf' || strcasecmp((string) $doc->type, 'MoU') === 0) {
            return false;
        }

        $scope = $this->resolveUserScope($auth);
        if ($scope['peran'] === 'pejabat') {
            return true;
        }

        if ($scope['peran'] === 'dekan' && $scope['faculty_id'] !== null) {
            return (string) $doc->faculty_id === (string) $scope['faculty_id'];
        }

        if ($scope['peran'] === 'kaprodi' && $scope['study_program_id'] !== null) {
            return (string) $doc->study_program_id === (string) $scope['study_program_id'];
        }

        return false;
    }

    public function addComment(string $documentId, string $message, object $auth, ?string $ip): array
    {
        $doc = DB::table('documents')->where('id', $documentId)->first();
        abort_unless($doc, 404, 'Dokumen tidak ditemukan.');

        $userId = $this->resolveValidUserId($auth->id ?? null, $auth);
        $commentId = (string) Str::uuid();

        DB::table('document_comments')->insert([
            'id' => $commentId,
            'document_id' => $documentId,
            'user_id' => $userId,
            'message' => trim($message),
            'status' => 'BELUM',
            'created_at' => now(),
        ]);

        // Notify all Admin users
        if (Schema::hasTable('notifications') && Schema::hasTable('users') && Schema::hasTable('roles')) {
            $adminRoleId = DB::table('roles')->where('name', 'Admin')->value('id');
            if ($adminRoleId) {
                $admins = DB::table('users')->where('role_id', $adminRoleId)->pluck('id');
                foreach ($admins as $adminId) {
                    DB::table('notifications')->insert([
                        'id' => (string) Str::uuid(),
                        'user_id' => $adminId,
                        'document_id' => $documentId,
                        'comment_id' => $commentId,
                        'type' => 'NEW_COMMENT',
                        'title' => 'Komentar baru pada ' . $doc->type,
                        'message' => ($auth->name ?? 'Pengguna') . ' mengomentari "' . $doc->title . '": ' . Str::limit(trim($message), 120),
                        'is_read' => false,
                        'created_at' => now(),
                    ]);
                }
            }
        }

        $this->audit->record(
            $userId,
            'COMMENT_CREATE',
            'document_comments',
            $commentId,
            null,
            ['document_id' => $documentId, 'message' => trim($message), 'status' => 'BELUM'],
            $ip,
        );

        return ['id' => $commentId];
    }

    public function followUpComment(string $commentId, string $decision, ?string $replyMessage, object $auth, ?string $ip): void
    {
        $comment = DB::table('document_comments')->where('id', $commentId)->first();
        abort_unless($comment, 404, 'Komentar tidak ditemukan.');

        $doc = DB::table('documents')->where('id', $comment->document_id)->first();
        $adminUserId = $this->resolveValidUserId($auth->id ?? null, $auth);
        $oldStatus = $comment->status;

        DB::table('document_comments')
            ->where('id', $commentId)
            ->update(['status' => $decision]);

        if ($replyMessage !== null && trim($replyMessage) !== '') {
            DB::table('comment_replies')->insert([
                'id' => (string) Str::uuid(),
                'comment_id' => $commentId,
                'user_id' => $adminUserId,
                'message' => trim($replyMessage),
                'created_at' => now(),
            ]);
        }

        // Notify comment author
        if (Schema::hasTable('notifications') && $comment->user_id) {
            $docTitle = $doc ? $doc->title : 'dokumen';
            $replyText = ($replyMessage !== null && trim($replyMessage) !== '') ? ' — ' . trim($replyMessage) : '';
            DB::table('notifications')->insert([
                'id' => (string) Str::uuid(),
                'user_id' => $comment->user_id,
                'document_id' => $comment->document_id,
                'comment_id' => $commentId,
                'type' => 'REPLY_COMMENT',
                'title' => "Tindak lanjut komentar ({$decision})",
                'message' => "Admin menetapkan {$decision} pada komentar Anda di \"{$docTitle}\"{$replyText}",
                'is_read' => false,
                'created_at' => now(),
            ]);
        }

        $this->audit->record(
            $adminUserId,
            'COMMENT_DECISION',
            'document_comments',
            $commentId,
            ['status' => $oldStatus],
            ['status' => $decision, 'reply' => $replyMessage],
            $ip,
        );
    }

    /**
     * @return array{peran: string, faculty_id: ?int, study_program_id: ?int}
     */
    private function resolveUserScope(object $auth): array
    {
        $peran = 'pegawai';
        $facultyId = null;
        $prodiId = null;

        if (! empty($auth->id) && Schema::hasTable('users')) {
            $u = DB::table('users')->where('id', $auth->id)->first(['position', 'faculty_id', 'study_program_id']);
            if ($u) {
                $facultyId = $u->faculty_id ? (int) $u->faculty_id : null;
                $prodiId = $u->study_program_id ? (int) $u->study_program_id : null;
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

        if ($peran === 'pegawai' && ! empty($auth->id)) {
            $hak = HakAksesModel::where('user_id', $auth->id)->orWhere('id', $auth->id)->first();
            if ($hak) {
                $peran = (string) ($hak->peran ?? 'pegawai');
                if ($facultyId === null && $hak->scope && Schema::hasTable('faculties')) {
                    $f = DB::table('faculties')->where('abbreviation', $hak->scope)->orWhere('name', $hak->scope)->value('id');
                    $facultyId = $f ? (int) $f : null;
                }
                if ($prodiId === null && $hak->scope && Schema::hasTable('study_programs')) {
                    $p = DB::table('study_programs')->where('abbreviation', $hak->scope)->orWhere('name', $hak->scope)->value('id');
                    $prodiId = $p ? (int) $p : null;
                }
            }
        }

        return [
            'peran' => $peran,
            'faculty_id' => $facultyId,
            'study_program_id' => $prodiId,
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
        if (Schema::hasColumn('users', 'sdi_user_id')) {
            $row['sdi_user_id'] = $auth->username ?? $id;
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
