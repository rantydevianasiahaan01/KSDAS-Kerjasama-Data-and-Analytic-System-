<?php

namespace App\Services;

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class GuideService
{
    /** Sasaran pengguna panduan. `admin_biro` tidak pernah dikirim ke halaman user. */
    public const AUDIENCES = ['admin_biro', 'dekan_kaprodi', 'kaprodi', 'pimpinan', 'umum'];

    private const ADMIN_AUDIENCE = 'admin_biro';

    public function __construct(
        private readonly AuditLogService $audit,
    ) {}

    public function ensureSeeded(): void
    {
        if (! Schema::hasTable('guides') || DB::table('guides')->exists()) {
            return;
        }

        $this->seedDefaults();
    }

    /** Menambahkan panduan awal yang judulnya belum ada. */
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
                'audience' => $guide['audience'],
                'summary' => $guide['summary'],
                'content' => collect($guide['steps'])->map(fn ($step, $i) => ($i + 1).". {$step}")->implode("\n"),
                'status' => 'Active',
                'created_by' => $creatorId,
                'updated_at' => $guide['updated_at'],
            ]);

            if ($guide['file']) {
                $contents = file_get_contents(database_path("seeders/files/panduan-sop/{$guide['file']}"));
                $path = 'guides/'.Str::uuid().'.pdf';
                Storage::disk('local')->put($path, $contents);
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
     * Admin menerima semua panduan; user hanya panduan aktif yang bukan untuk Admin Biro.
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
            ->when(! $forAdmin, fn ($q) => $q->where('status', 'Active')->where('audience', '!=', self::ADMIN_AUDIENCE))
            ->orderByDesc('updated_at')
            ->orderByDesc('id')
            ->get();

        $attachments = Schema::hasTable('guide_attachments')
            ? DB::table('guide_attachments')->whereIn('guide_id', $guides->pluck('id'))->orderBy('id')->get()->groupBy('guide_id')
            : collect();

        return $guides->map(fn ($g) => [
            'id' => $g->id,
            'title' => $g->title,
            'audience' => $g->audience,
            'summary' => $g->summary,
            'content' => $g->content,
            'status' => $g->status,
            'updatedAt' => $this->toIso($g->updated_at),
            'attachments' => ($attachments->get($g->id) ?? collect())->map(fn ($a) => [
                'id' => $a->id,
                'fileName' => $a->file_name,
                'fileSize' => $a->file_size === null ? null : (int) $a->file_size,
                'uploadedAt' => $this->toIso($a->uploaded_at),
                'downloadUrl' => "/panduan-sop/attachments/{$a->id}/download",
            ])->values()->all(),
        ])->values()->all();
    }

    /** Lampiran yang boleh diunduh peminta, atau null bila tidak ada / panduannya tidak tampil untuknya. */
    public function findDownloadable(int $attachmentId, bool $forAdmin): ?object
    {
        return DB::table('guide_attachments')
            ->join('guides', 'guides.id', '=', 'guide_attachments.guide_id')
            ->where('guide_attachments.id', $attachmentId)
            ->when(! $forAdmin, fn ($q) => $q->where('guides.status', 'Active')->where('guides.audience', '!=', self::ADMIN_AUDIENCE))
            ->first(['guide_attachments.file_name', 'guide_attachments.file_url']);
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function createGuide(array $data, ?UploadedFile $file, ?string $actorId, ?string $ip): array
    {
        $creatorId = $this->resolveValidUserId($actorId) ?? $this->resolveDefaultCreatorId();
        $fields = $this->fields($data);

        DB::transaction(function () use ($fields, $data, $file, $creatorId, $actorId, $ip) {
            $id = DB::table('guides')->insertGetId([
                ...$fields,
                'status' => $data['status'] ?? 'Active',
                'created_by' => $creatorId,
                'updated_at' => now(),
            ]);

            if ($file) {
                $this->insertAttachment($id, $file);
            }

            $this->audit->record(
                $actorId,
                'GUIDE_CREATE',
                'guides',
                (string) $id,
                null,
                [
                    'title' => $fields['title'],
                    'audience' => $fields['audience'],
                    'status' => $data['status'] ?? 'Active',
                    'file_name' => $file?->getClientOriginalName(),
                ],
                $ip,
            );
        });

        return $this->listGuides(true);
    }

    /**
     * `$file` menggantikan lampiran yang sedang tampil (terbaru); `$removeAttachment` hanya menghapusnya.
     *
     * @param  array<string, mixed>  $data
     */
    public function updateGuide(int $id, array $data, ?UploadedFile $file, bool $removeAttachment, ?string $actorId, ?string $ip): array
    {
        $existing = DB::table('guides')->where('id', $id)->first();
        abort_unless($existing, 404, 'Panduan tidak ditemukan.');

        $fields = $this->fields($data);
        $current = $file || $removeAttachment
            ? DB::table('guide_attachments')->where('guide_id', $id)->orderByDesc('id')->first()
            : null;

        DB::transaction(function () use ($id, $existing, $fields, $current, $file, $actorId, $ip) {
            DB::table('guides')->where('id', $id)->update([...$fields, 'updated_at' => now()]);

            if ($current) {
                DB::table('guide_attachments')->where('id', $current->id)->delete();
            }
            if ($file) {
                $this->insertAttachment($id, $file);
            }

            $old = collect($fields)->map(fn ($value, $key) => $existing->{$key})->all();
            $new = $fields;
            if ($current || $file) {
                $old['file_name'] = $current?->file_name;
                $new['file_name'] = $file?->getClientOriginalName();
            }

            $this->audit->record($actorId, 'GUIDE_UPDATE', 'guides', (string) $id, $old, $new, $ip);
        });

        // Berkas lama baru dibuang setelah perubahan database berhasil.
        if ($current?->file_url) {
            Storage::disk('local')->delete($current->file_url);
        }

        return $this->listGuides(true);
    }

    public function toggleStatus(int $id, ?string $actorId, ?string $ip): array
    {
        $existing = DB::table('guides')->where('id', $id)->first();
        abort_unless($existing, 404, 'Panduan tidak ditemukan.');

        $next = $existing->status === 'Active' ? 'Archived' : 'Active';
        DB::table('guides')->where('id', $id)->update([
            'status' => $next,
            'updated_at' => now(),
        ]);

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
        $existing = DB::table('guides')->where('id', $id)->first();
        abort_unless($existing, 404, 'Panduan tidak ditemukan.');

        $attachments = DB::table('guide_attachments')->where('guide_id', $id)->get();
        foreach ($attachments as $att) {
            if ($att->file_url && Storage::disk('local')->exists($att->file_url)) {
                Storage::disk('local')->delete($att->file_url);
            }
        }
        DB::table('guide_attachments')->where('guide_id', $id)->delete();
        DB::table('guides')->where('id', $id)->delete();

        $this->audit->record(
            $actorId,
            'GUIDE_DELETE',
            'guides',
            (string) $id,
            ['title' => $existing->title],
            null,
            $ip,
        );

        return $this->listGuides(true);
    }

    public function addAttachment(int $guideId, UploadedFile $file, ?string $actorId, ?string $ip): array
    {
        $guide = DB::table('guides')->where('id', $guideId)->first();
        abort_unless($guide, 404, 'Panduan tidak ditemukan.');

        $attId = $this->insertAttachment($guideId, $file);

        DB::table('guides')->where('id', $guideId)->update(['updated_at' => now()]);

        $this->audit->record(
            $actorId,
            'GUIDE_UPDATE',
            'guide_attachments',
            (string) $attId,
            null,
            ['guide_id' => $guideId, 'file_name' => $file->getClientOriginalName()],
            $ip,
        );

        return $this->listGuides(true);
    }

    public function deleteAttachment(int $attachmentId, ?string $actorId, ?string $ip): array
    {
        $att = DB::table('guide_attachments')->where('id', $attachmentId)->first();
        abort_unless($att, 404, 'Lampiran tidak ditemukan.');

        if ($att->file_url && Storage::disk('local')->exists($att->file_url)) {
            Storage::disk('local')->delete($att->file_url);
        }
        DB::table('guide_attachments')->where('id', $attachmentId)->delete();

        $this->audit->record(
            $actorId,
            'GUIDE_UPDATE',
            'guide_attachments',
            (string) $attachmentId,
            ['file_name' => $att->file_name],
            null,
            $ip,
        );

        return $this->listGuides(true);
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array{title: string, audience: string, summary: string, content: string}
     */
    private function fields(array $data): array
    {
        return [
            'title' => trim($data['title']),
            'audience' => $data['audience'],
            'summary' => trim($data['summary']),
            'content' => trim($data['content']),
        ];
    }

    private function insertAttachment(int $guideId, UploadedFile $file): int
    {
        return DB::table('guide_attachments')->insertGetId([
            'guide_id' => $guideId,
            'file_name' => $file->getClientOriginalName(),
            'file_url' => $file->store('guides', 'local'),
            'file_size' => $file->getSize(),
            'uploaded_at' => now(),
        ]);
    }

    private function toIso(?string $timestamp): ?string
    {
        return $timestamp ? Carbon::parse($timestamp)->toIso8601String() : null;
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
