<?php

namespace App\Services;

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use stdClass;
use Throwable;

class GuideService
{
    /** Sasaran panduan (kolom guides.audience). Sama dengan resources/js/features/panduan-sop/guides.js. */
    public const AUDIENCES = ['admin_biro', 'dekan_kaprodi', 'kaprodi', 'pimpinan', 'umum'];

    /** Sasaran "Admin Biro": tidak pernah dikirim ke halaman user. */
    public const AUDIENCE_ADMIN = 'admin_biro';

    private const DISK = 'local';

    public function __construct(
        private readonly AuditLogService $audit,
    ) {}

    /** Isi panduan bawaan saat tabel masih kosong; tidak diisi ulang bila admin yang mengosongkannya. */
    public function ensureSeeded(): void
    {
        if (! Schema::hasTable('guides') || DB::table('guides')->exists()) {
            return;
        }
        if (Schema::hasTable('audit_logs') && DB::table('audit_logs')->where('action', 'GUIDE_DELETE')->exists()) {
            return;
        }

        $this->seedDefaults();
    }

    /** Menambahkan panduan awal (database/seeders/data/panduan-sop.php) yang judulnya belum ada, beserta PDF-nya. */
    public function seedDefaults(): void
    {
        $creatorId = $this->resolveDefaultCreatorId();
        if (! $creatorId) {
            return;
        }

        foreach (require database_path('seeders/data/panduan-sop.php') as $guide) {
            if (DB::table('guides')->where('title', $guide['title'])->exists()) {
                continue;
            }

            $id = DB::table('guides')->insertGetId([
                'title' => $guide['title'],
                'summary' => $guide['summary'],
                'audience' => $guide['audience'],
                'content' => implode("\n", array_map(fn (int $i, string $step) => ($i + 1).". {$step}", array_keys($guide['steps']), $guide['steps'])),
                'status' => 'Active',
                'created_by' => $creatorId,
                'updated_at' => $guide['updated_at'],
            ]);

            if ($guide['file']) {
                $contents = file_get_contents(database_path("seeders/files/panduan-sop/{$guide['file']}"));
                $path = 'guides/'.Str::uuid().'.pdf';
                Storage::disk(self::DISK)->put($path, $contents);
                DB::table('guide_attachments')->insert([
                    'guide_id' => $id,
                    'file_name' => $guide['file'],
                    'file_url' => $path,
                    'file_size' => strlen($contents),
                    'uploaded_at' => $guide['updated_at'],
                ]);
            }
        }
    }

    /**
     * Admin: semua panduan. User: hanya yang aktif dan bukan untuk Admin Biro.
     *
     * @return array<int, array<string, mixed>>
     */
    public function listGuides(bool $forAdmin): array
    {
        if (! Schema::hasTable('guides')) {
            return [];
        }

        $this->ensureSeeded();

        $guides = DB::table('guides')
            ->when(! $forAdmin, fn ($q) => $q->where('status', 'Active')->where('audience', '<>', self::AUDIENCE_ADMIN))
            ->orderByDesc('updated_at')
            ->orderByDesc('id')
            ->get();

        $attachments = DB::table('guide_attachments')
            ->whereIn('guide_id', $guides->pluck('id'))
            ->orderByDesc('id')
            ->get()
            ->groupBy('guide_id');

        return $guides->map(fn ($g) => [
            'id' => $g->id,
            'title' => $g->title,
            'summary' => $g->summary,
            'audience' => $g->audience,
            'content' => $g->content,
            'status' => $g->status,
            'updatedAt' => $this->iso($g->updated_at),
            'attachments' => ($attachments->get($g->id) ?? collect())->map(fn ($a) => [
                'id' => $a->id,
                'fileName' => $a->file_name,
                'size' => $this->attachmentSize($a),
                'uploadedAt' => $this->iso($a->uploaded_at),
                'downloadUrl' => "/panduan-sop/attachments/{$a->id}/download",
            ])->values()->all(),
        ])->values()->all();
    }

    /** Lampiran yang boleh diunduh; null bila tidak ada atau panduannya tidak tampil untuk pengguna ini. */
    public function findAttachment(int $attachmentId, bool $forAdmin): ?object
    {
        return DB::table('guide_attachments as a')
            ->join('guides as g', 'g.id', '=', 'a.guide_id')
            ->where('a.id', $attachmentId)
            ->when(! $forAdmin, fn ($q) => $q->where('g.status', 'Active')->where('g.audience', '<>', self::AUDIENCE_ADMIN))
            ->first(['a.id', 'a.file_name', 'a.file_url']);
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function createGuide(array $data, ?UploadedFile $file, ?string $actorId, ?string $ip): array
    {
        $creatorId = $this->resolveValidUserId($actorId) ?? $this->resolveDefaultCreatorId();

        $this->withStoredFile($file, function (?string $path) use ($data, $file, $creatorId, $actorId, $ip) {
            $row = [...$this->fields($data), 'status' => $data['status'] ?? 'Active'];
            $id = (int) DB::table('guides')->insertGetId([...$row, 'created_by' => $creatorId, 'updated_at' => now()]);
            if ($path !== null) {
                $this->insertAttachment($id, $file, $path);
            }

            $this->audit->record($actorId, 'GUIDE_CREATE', 'guides', (string) $id, null, [
                'title' => $row['title'],
                'audience' => $row['audience'],
                'status' => $row['status'],
                'file_name' => $file?->getClientOriginalName(),
            ], $ip);
        });

        return $this->listGuides(true);
    }

    /**
     * Simpan perubahan panduan beserta lampirannya sekaligus: semua berhasil atau tidak ada yang berubah.
     *
     * @param  array<string, mixed>  $data
     * @param  list<int>  $removeAttachmentIds
     */
    public function updateGuide(int $id, array $data, ?UploadedFile $file, array $removeAttachmentIds, ?string $actorId, ?string $ip): array
    {
        $existing = $this->guideOrFail($id);
        $removed = DB::table('guide_attachments')->where('guide_id', $id)->whereIn('id', $removeAttachmentIds)->get();

        $this->withStoredFile($file, function (?string $path) use ($id, $data, $file, $existing, $removed, $actorId, $ip) {
            $row = $this->fields($data);
            DB::table('guides')->where('id', $id)->update([...$row, 'updated_at' => now()]);
            DB::table('guide_attachments')->whereIn('id', $removed->pluck('id'))->delete();
            if ($path !== null) {
                $this->insertAttachment($id, $file, $path);
            }

            $this->audit->record(
                $actorId,
                'GUIDE_UPDATE',
                'guides',
                (string) $id,
                [
                    'title' => $existing->title,
                    'summary' => $existing->summary,
                    'audience' => $existing->audience,
                    'content' => $existing->content,
                    ...($removed->isEmpty() ? [] : ['removed_files' => $removed->pluck('file_name')->all()]),
                ],
                [...$row, ...($file === null ? [] : ['added_file' => $file->getClientOriginalName()])],
                $ip,
            );
        });

        $this->deleteFiles($removed);

        return $this->listGuides(true);
    }

    /** $target = status yang diminta; tanpa $target status dibalik. */
    public function toggleStatus(int $id, ?string $target, ?string $actorId, ?string $ip): array
    {
        $existing = $this->guideOrFail($id);

        $next = $target ?? ($existing->status === 'Active' ? 'Archived' : 'Active');
        if ($next === $existing->status) {
            return $this->listGuides(true);
        }

        DB::table('guides')->where('id', $id)->update(['status' => $next, 'updated_at' => now()]);

        $this->audit->record(
            $actorId,
            'GUIDE_ARCHIVE',
            'guides',
            (string) $id,
            ['status' => $existing->status],
            ['status' => $next],
            $ip,
        );

        return $this->listGuides(true);
    }

    public function deleteGuide(int $id, ?string $actorId, ?string $ip): array
    {
        $existing = $this->guideOrFail($id);
        $attachments = DB::table('guide_attachments')->where('guide_id', $id)->get();

        DB::transaction(function () use ($id, $existing, $actorId, $ip) {
            DB::table('guide_attachments')->where('guide_id', $id)->delete();
            DB::table('guides')->where('id', $id)->delete();
            $this->audit->record($actorId, 'GUIDE_DELETE', 'guides', (string) $id, ['title' => $existing->title], null, $ip);
        });

        $this->deleteFiles($attachments);

        return $this->listGuides(true);
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array{title: string, summary: string, audience: string, content: string}
     */
    private function fields(array $data): array
    {
        return [
            'title' => trim($data['title']),
            'summary' => trim($data['summary']),
            'audience' => $data['audience'],
            'content' => trim($data['content']),
        ];
    }

    private function guideOrFail(int $id): object
    {
        $guide = DB::table('guides')->where('id', $id)->first();
        abort_unless($guide !== null, 404, 'Panduan tidak ditemukan.');

        return $guide;
    }

    /** Simpan berkas lalu jalankan $write dalam transaksi; berkas dihapus lagi bila transaksi gagal. */
    private function withStoredFile(?UploadedFile $file, callable $write): void
    {
        $path = $file?->store('guides', self::DISK);
        abort_if($path === false, 500, 'Berkas lampiran gagal disimpan.');

        try {
            DB::transaction(fn () => $write($path));
        } catch (Throwable $e) {
            if ($path !== null) {
                Storage::disk(self::DISK)->delete($path);
            }

            throw $e;
        }
    }

    private function insertAttachment(int $guideId, UploadedFile $file, string $path): void
    {
        DB::table('guide_attachments')->insert([
            'guide_id' => $guideId,
            'file_name' => mb_substr($file->getClientOriginalName(), -255),
            'file_url' => $path,
            'file_size' => $file->getSize() ?: null,
            'uploaded_at' => now(),
        ]);
    }

    /** @param  Collection<int, stdClass>  $attachments */
    private function deleteFiles(Collection $attachments): void
    {
        Storage::disk(self::DISK)->delete($attachments->pluck('file_url')->filter()->values()->all());
    }

    /** Lampiran lama belum menyimpan ukuran: dibaca dari berkasnya. */
    private function attachmentSize(object $attachment): ?int
    {
        if ($attachment->file_size !== null) {
            return (int) $attachment->file_size;
        }

        return $attachment->file_url && Storage::disk(self::DISK)->exists($attachment->file_url)
            ? Storage::disk(self::DISK)->size($attachment->file_url)
            : null;
    }

    private function iso(?string $value): ?string
    {
        return $value === null ? null : Carbon::parse($value)->toIso8601String();
    }

    private function resolveValidUserId(?string $userId): ?string
    {
        if (! $userId || ! Schema::hasTable('users')) {
            return null;
        }

        return DB::table('users')->where('id', $userId)->value('id');
    }

    private function resolveDefaultCreatorId(): ?string
    {
        if (! Schema::hasTable('users')) {
            return null;
        }

        $existing = DB::table('users')->value('id');
        if ($existing) {
            return $existing;
        }

        $roleId = Schema::hasTable('roles') ? DB::table('roles')->where('name', 'Admin')->value('id') : null;
        if ($roleId === null && Schema::hasTable('roles')) {
            $roleId = DB::table('roles')->insertGetId(['name' => 'Admin']);
        }

        $id = (string) Str::uuid();
        $row = [
            'id' => $id,
            'name' => 'System Admin',
            'email' => 'admin@del.ac.id',
            'role_id' => $roleId ?? 1,
            'created_at' => now(),
        ];
        if (Schema::hasColumn('users', 'sso_user_id')) {
            $row['sso_user_id'] = 'system-admin';
        }
        if (Schema::hasColumn('users', 'sdi_user_id')) {
            $row['sdi_user_id'] = 'system-admin';
        }
        if (Schema::hasColumn('users', 'position')) {
            $row['position'] = 'Admin Kerja Sama';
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
