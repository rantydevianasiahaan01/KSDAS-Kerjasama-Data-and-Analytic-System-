<?php

namespace App\Livewire\Ksdas\ModulC;

use App\Livewire\Ksdas\RoleScopedLivewire;
use App\Models\CommentModel;
use App\Services\ModulC\NaskahCommentService;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use Livewire\Attributes\Locked;
use Livewire\Attributes\Renderless;
use Throwable;

/**
 * Backend kolom komentar ketidaksesuaian di Detail Naskah (Fitur #7 Modul C, US-5.4, S4-03).
 *
 * Dipasang dengan: @livewire('ksdas.modul-c.naskah-comment-livewire',
 *   ['role' => 'user', 'title' => '...', 'naskahId' => 12, 'actingUserId' => '<uuid>'])
 *
 * Dipanggil dari React lewat useWire():
 *   wire().call('kirim', isi)            -> semua peran selain admin
 *   wire().call('ubah', id, isi)         -> pemilik, selama status BARU
 *   wire().call('hapus', id)             -> pemilik, selama status BARU
 *   wire().call('tandaiDibaca', id)      -> admin saja; setelah itu komentar terkunci
 *
 * Setiap aksi mengembalikan:
 *   berhasil : { ok: true, comment }   (hapus: { ok: true })
 *   gagal    : { ok: false, message, errors: { content?: pesan } }
 */
class NaskahCommentLivewire extends RoleScopedLivewire
{
    /** Dikunci agar peran tidak bisa diganti dari browser. */
    #[Locked]
    public string $role = 'user';

    #[Locked]
    public ?int $naskahId = null;

    /**
     * Pengguna yang sedang berkomentar. Fase 1: dipilih dari user contoh di
     * halaman preview. Saat SSO dipakai, isi dari pengguna yang login.
     */
    #[Locked]
    public ?string $actingUserId = null;

    protected function reactPage(): string
    {
        return 'modul-c/naskah-comments';
    }

    protected function reactProps(): array
    {
        $props = parent::reactProps();

        if (! $this->databaseReady()) {
            return $props;
        }

        // FE (Panji, S4-03): daftar naskah untuk pilihan "Naskah" di form komentar (desain Figma KSDAS 105:6913).
        // Hanya dibaca; aksi & aturan komentar tidak berubah. Ikut dikirim saat naskah belum dipilih.
        $props['documents'] = $this->documents();

        if ($this->naskahId === null) {
            return $props;
        }

        $service = app(NaskahCommentService::class);
        $viewer = $this->viewer($service);

        return [
            ...$props,
            'documentId' => $this->naskahId,
            'comments' => $service->list($this->naskahId, $viewer['id'] ?? null, $this->isAdmin()),
            'viewer' => $viewer,
            'canComment' => $this->canComment($viewer),
            'commenters' => $service->commenters(),
            'maxLength' => NaskahCommentService::MAX_LENGTH,
        ];
    }

    /**
     * @return array<string, mixed>
     */
    #[Renderless]
    public function kirim(mixed $content, NaskahCommentService $service): array
    {
        $viewer = $this->viewer($service);
        if ($this->isAdmin()) {
            return $this->fail('Admin tidak dapat menambahkan komentar.');
        }
        if (! $this->canComment($viewer)) {
            return $this->fail('Pilih pengguna yang berkomentar terlebih dahulu.');
        }
        if ($this->naskahId === null || ! $service->documentExists($this->naskahId)) {
            return $this->fail('Naskah tidak ditemukan.');
        }

        $text = $this->text($content);
        if ($error = $this->validateText($text)) {
            return $this->invalid($error);
        }

        $comment = $service->create($this->naskahId, $viewer['id'], $text);

        return ['ok' => true, 'comment' => $service->toEntry($comment, $viewer['id'], false)];
    }

    /**
     * @return array<string, mixed>
     */
    #[Renderless]
    public function ubah(string $id, mixed $content, NaskahCommentService $service): array
    {
        $viewer = $this->viewer($service);
        $comment = $this->findComment($id);
        if (! $comment) {
            return $this->fail('Komentar tidak ditemukan.');
        }
        if (! $this->isOwner($comment, $viewer)) {
            return $this->fail('Anda hanya dapat mengubah komentar milik sendiri.');
        }
        if ($comment->isLocked()) {
            return $this->fail('Komentar sudah dibaca admin dan tidak dapat diubah.');
        }

        $text = $this->text($content);
        if ($error = $this->validateText($text)) {
            return $this->invalid($error);
        }

        if (! $service->update($comment, $text)) {
            return $this->fail('Komentar sudah dibaca admin dan tidak dapat diubah.');
        }

        return ['ok' => true, 'comment' => $service->toEntry($comment->refresh(), $viewer['id'], false)];
    }

    /**
     * @return array<string, mixed>
     */
    #[Renderless]
    public function hapus(string $id, NaskahCommentService $service): array
    {
        if ($this->isAdmin()) {
            return $this->fail('Admin tidak dapat menghapus komentar. Tandai sebagai dibaca.');
        }

        $viewer = $this->viewer($service);
        $comment = $this->findComment($id);
        if (! $comment) {
            return $this->fail('Komentar tidak ditemukan.');
        }
        if (! $this->isOwner($comment, $viewer)) {
            return $this->fail('Anda hanya dapat menghapus komentar milik sendiri.');
        }
        if ($comment->isLocked() || ! $service->delete($comment)) {
            return $this->fail('Komentar sudah dibaca admin dan tidak dapat dihapus.');
        }

        return ['ok' => true];
    }

    /**
     * @return array<string, mixed>
     */
    #[Renderless]
    public function tandaiDibaca(string $id, NaskahCommentService $service): array
    {
        if (! $this->isAdmin()) {
            return $this->fail('Hanya admin yang dapat menandai komentar sebagai dibaca.');
        }

        $comment = $this->findComment($id);
        if (! $comment) {
            return $this->fail('Komentar tidak ditemukan.');
        }

        // Fase 1: admin preview belum punya akun, jadi dibaca_oleh biasanya kosong.
        $viewer = $this->viewer($service);
        $adminId = $viewer !== null && $viewer['role'] === NaskahCommentService::ADMIN_ROLE ? $viewer['id'] : null;
        $comment = $service->markRead($comment, $adminId);

        return ['ok' => true, 'comment' => $service->toEntry($comment, null, true)];
    }

    private function isAdmin(): bool
    {
        return $this->role === NaskahCommentService::ADMIN_ROLE;
    }

    /**
     * @return array{id: string, email: string, role: string|null}|null
     */
    private function viewer(NaskahCommentService $service): ?array
    {
        return $service->user($this->actingUserId);
    }

    /**
     * @param  array{id: string, email: string, role: string|null}|null  $viewer
     */
    private function canComment(?array $viewer): bool
    {
        return ! $this->isAdmin() && $viewer !== null && $viewer['role'] !== NaskahCommentService::ADMIN_ROLE;
    }

    /**
     * @param  array{id: string, email: string, role: string|null}|null  $viewer
     */
    private function isOwner(CommentModel $comment, ?array $viewer): bool
    {
        return $this->canComment($viewer) && $comment->user_id === $viewer['id'];
    }

    private function findComment(string $id): ?CommentModel
    {
        if ($this->naskahId === null || ! Str::isUuid($id)) {
            return null;
        }

        return CommentModel::where('naskah_id', $this->naskahId)->find($id);
    }

    private function text(mixed $content): string
    {
        return is_string($content) ? trim($content) : '';
    }

    private function validateText(string $text): ?string
    {
        if ($text === '') {
            return 'Komentar wajib diisi.';
        }
        if (mb_strlen($text) > NaskahCommentService::MAX_LENGTH) {
            return 'Komentar maksimal '.NaskahCommentService::MAX_LENGTH.' karakter.';
        }

        return null;
    }

    private function databaseReady(): bool
    {
        try {
            return Schema::hasTable('comments');
        } catch (Throwable) {
            return false;
        }
    }

    /**
     * Pilihan naskah untuk form komentar: terbaru dulu (tanggal mulai), dengan jenis, judul, dan nama mitra.
     *
     * @return list<array{id: int, type: string, title: string, partner: string}>
     */
    private function documents(): array
    {
        return DB::table('naskah as n')
            ->leftJoin('mitra as m', 'm.mitra_id', '=', 'n.mitra_id')
            ->orderByDesc('n.tgl_mulai')
            ->orderByDesc('n.naskah_id')
            ->get(['n.naskah_id', 'n.jenis', 'n.judul', 'm.nama'])
            ->map(fn ($row) => ['id' => (int) $row->naskah_id, 'type' => $row->jenis, 'title' => $row->judul, 'partner' => $row->nama ?? '-'])
            ->all();
    }

    /**
     * @return array{ok: false, message: string, errors: array<string, string>}
     */
    private function invalid(string $message): array
    {
        return ['ok' => false, 'message' => 'Periksa kembali isian Anda.', 'errors' => ['content' => $message]];
    }

    /**
     * @return array{ok: false, message: string, errors: array<string, string>}
     */
    private function fail(string $message): array
    {
        return ['ok' => false, 'message' => $message, 'errors' => []];
    }
}
