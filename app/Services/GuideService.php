<?php

namespace App\Services;

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class GuideService
{
    public function __construct(
        private readonly AuditLogService $audit,
    ) {}

    public function ensureSeeded(): void
    {
        if (! Schema::hasTable('guides') || DB::table('guides')->count() > 0) {
            return;
        }

        $creatorId = $this->resolveDefaultCreatorId();
        if (! $creatorId) {
            return;
        }

        DB::table('guides')->insert([
            [
                'title' => 'Prosedur Pengajuan & Penandatanganan MoU',
                'content' => "1. Unit pengusul menyiapkan draf MoU dan profil mitra.\n2. Biro Kerja Sama (BKS) meninjau kelengkapan administratif dan kesesuaian visi IT Del.\n3. WR III dan Rektor menandatangani naskah MoU.\n4. Naskah yang telah ditandatangani diunggah ke KSDAS dalam format Excel & PDF.",
                'status' => 'Active',
                'created_by' => $creatorId,
                'updated_at' => now(),
            ],
            [
                'title' => 'Prosedur Perjanjian Kerja Sama (PKS) & Implementation Agreement (IA)',
                'content' => "1. PKS/IA dapat mengacu pada MoU induk atau berdiri sendiri.\n2. Dekan (untuk PKS) atau Kaprodi (untuk IA) berkoordinasi dengan BKS.\n3. Pastikan tanggal mulai dan tanggal berakhir terisi akurat untuk pemantauan H-30.",
                'status' => 'Active',
                'created_by' => $creatorId,
                'updated_at' => now(),
            ],
        ]);
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    public function listGuides(bool $includeArchived): array
    {
        if (! Schema::hasTable('guides')) {
            return [];
        }

        $this->ensureSeeded();

        $guides = DB::table('guides')
            ->when(! $includeArchived, fn ($q) => $q->where('status', 'Active'))
            ->orderByDesc('updated_at')
            ->orderByDesc('id')
            ->get();

        $attachments = Schema::hasTable('guide_attachments')
            ? DB::table('guide_attachments')->orderBy('id')->get()->groupBy('guide_id')
            : collect();

        return $guides->map(function ($g) use ($attachments) {
            $files = ($attachments->get($g->id) ?? collect())->map(fn ($a) => [
                'id' => $a->id,
                'fileName' => $a->file_name,
                'fileUrl' => $a->file_url,
                'downloadUrl' => "/panduan-sop/attachments/{$a->id}/download",
            ])->values()->all();

            return [
                'id' => $g->id,
                'title' => $g->title,
                'content' => $g->content,
                'status' => $g->status,
                'createdBy' => $g->created_by,
                'updatedAt' => $g->updated_at,
                'attachments' => $files,
            ];
        })->values()->all();
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function createGuide(array $data, ?string $actorId, ?string $ip): array
    {
        $creatorId = $this->resolveValidUserId($actorId) ?? $this->resolveDefaultCreatorId();

        $id = DB::table('guides')->insertGetId([
            'title' => trim($data['title']),
            'content' => trim($data['content']),
            'status' => $data['status'] ?? 'Active',
            'created_by' => $creatorId,
            'updated_at' => now(),
        ]);

        $this->audit->record(
            $actorId,
            'GUIDE_CREATE',
            'guides',
            (string) $id,
            null,
            ['title' => $data['title'], 'status' => $data['status'] ?? 'Active'],
            $ip,
        );

        return $this->listGuides(true);
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function updateGuide(int $id, array $data, ?string $actorId, ?string $ip): array
    {
        $existing = DB::table('guides')->where('id', $id)->first();
        abort_unless($existing, 404, 'Panduan tidak ditemukan.');

        DB::table('guides')->where('id', $id)->update([
            'title' => trim($data['title']),
            'content' => trim($data['content']),
            'updated_at' => now(),
        ]);

        $this->audit->record(
            $actorId,
            'GUIDE_UPDATE',
            'guides',
            (string) $id,
            ['title' => $existing->title, 'content' => $existing->content],
            ['title' => $data['title'], 'content' => $data['content']],
            $ip,
        );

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

        $path = $file->store('guides', 'local');
        $attId = DB::table('guide_attachments')->insertGetId([
            'guide_id' => $guideId,
            'file_name' => $file->getClientOriginalName(),
            'file_url' => $path,
        ]);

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
