<?php

namespace App\Livewire\Ksdas\ModulC;

use App\Livewire\Ksdas\ModulC\Concerns\WithNaskahComments;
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
 *   wire().call('kirim', isi, jenis?, bagian?, nilaiSeharusnya?)      -> semua peran selain admin; hanya naskah MoU/PKS/IA.
 *                                                      Status "Menunggu Konfirmasi", semua admin dapat notifikasi.
 *   wire().call('ubah', id, isi, jenis?, bagian?, nilaiSeharusnya?)   -> pemilik, selama belum ditindaklanjuti
 *   wire().call('hapus', id)                        -> pemilik, selama belum ditindaklanjuti
 *   wire().call('tandaiDibaca', id)                 -> admin; MENUNGGU -> DIBACA, pelapor dapat notifikasi
 *   wire().call('tindaklanjuti', id)                -> admin; -> DITINDAKLANJUTI ("Sudah Ditindaklanjuti"),
 *                                                      pelapor dapat notifikasi, komentar terkunci
 *
 * jenis & bagian harus salah satu dari props jenisOptions/bagianOptions (boleh kosong).
 *
 * FE (Panji, 09/12): halaman pratinjau /komentar-naskah memakai paket pasang WithNaskahComments
 * (prop `naskahComments` + aksi komentarMuat/komentarKirim/komentarUbah/komentarHapus), sama
 * seperti yang akan dipasang di halaman MoU/PKS/IA Modul B. Pengguna = pengguna login (commentViewerId()).
 * Halaman admin /admin/komentar-naskah dihapus: admin menindaklanjuti dari notifikasi lonceng.
 *
 * Setiap aksi mengembalikan:
 *   berhasil : { ok: true, comment }   (hapus: { ok: true })
 *   gagal    : { ok: false, message, errors: { content?|jenis?|bagian?|nilaiSeharusnya?: pesan } }
 *   ditolak karena bukan pemilik / bukan admin: { ok: false, status: 403, message, errors: {} }
 *   komentar sudah dibaca / ditindaklanjuti:    { ok: false, status: 409, message, errors: {} }
 */
class NaskahCommentLivewire extends RoleScopedLivewire
{
    use WithNaskahComments;

    private const LOCKED_EDIT = 'Komentar sudah ditindaklanjuti admin dan tidak dapat diubah.';

    private const LOCKED_DELETE = 'Komentar sudah ditindaklanjuti admin dan tidak dapat dihapus.';

    private const ADMIN_ONLY = 'Hanya admin yang dapat menindaklanjuti komentar.';

    /** Dikunci agar peran tidak bisa diganti dari browser. */
    #[Locked]
    public string $role = 'user';

    #[Locked]
    public ?int $naskahId = null;

    /**
     * Pengguna yang sedang berkomentar = pengguna login (diisi ModulCPageController).
     * Dikunci agar tidak bisa diganti dari browser.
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
        $props['naskahComments'] = $this->naskahCommentProps();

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
        $commentable = $service->documentCommentable($this->naskahId);

        return [
            ...$props,
            'documentId' => $this->naskahId,
            'documentCommentable' => $commentable,
            'comments' => $service->list($this->naskahId, $viewer['id'] ?? null, $this->isAdmin()),
            'viewer' => $viewer,
            'canComment' => $commentable && $this->canComment($viewer),
            'maxLength' => NaskahCommentService::MAX_LENGTH,
            'jenisOptions' => NaskahCommentService::JENIS_OPTIONS,
            'bagianOptions' => NaskahCommentService::BAGIAN_OPTIONS,
            'statusLabels' => NaskahCommentService::STATUS_LABELS,
        ];
    }

    /**
     * @return array<string, mixed>
     */
    #[Renderless]
    public function kirim(mixed $content, mixed $jenis = null, mixed $bagian = null, mixed $nilaiSeharusnya = null): array
    {
        $service = app(NaskahCommentService::class);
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
        if (! $service->documentCommentable($this->naskahId)) {
            return $this->fail('Komentar ketidaksesuaian hanya untuk naskah MoU, PKS, dan IA.');
        }

        $text = $this->text($content);
        if ($errors = $this->validateReport($text, $jenis, $bagian, $nilaiSeharusnya)) {
            return $this->invalid($errors);
        }

        $comment = $service->create($this->naskahId, $viewer['id'], $text, $this->option($jenis), $this->option($bagian), $this->option($nilaiSeharusnya));

        return ['ok' => true, 'comment' => $service->toEntry($comment, $viewer['id'], false)];
    }

    /**
     * @return array<string, mixed>
     */
    #[Renderless]
    public function ubah(string $id, mixed $content, mixed $jenis = null, mixed $bagian = null, mixed $nilaiSeharusnya = null): array
    {
        $service = app(NaskahCommentService::class);
        $viewer = $this->viewer($service);
        $comment = $this->findComment($id);
        if (! $comment) {
            return $this->fail('Komentar tidak ditemukan.');
        }
        if (! $this->isOwner($comment, $viewer)) {
            return $this->forbidden('Anda hanya dapat mengubah komentar milik sendiri.');
        }
        if ($comment->isLocked()) {
            return $this->conflict(self::LOCKED_EDIT);
        }

        $text = $this->text($content);
        if ($errors = $this->validateReport($text, $jenis, $bagian, $nilaiSeharusnya)) {
            return $this->invalid($errors);
        }

        if (! $service->update($comment, $text, $this->option($jenis), $this->option($bagian), $this->option($nilaiSeharusnya))) {
            return $this->conflict(self::LOCKED_EDIT);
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
            return $this->forbidden('Admin tidak dapat menghapus komentar.');
        }

        $viewer = $this->viewer($service);
        $comment = $this->findComment($id);
        if (! $comment) {
            return $this->fail('Komentar tidak ditemukan.');
        }
        if (! $this->isOwner($comment, $viewer)) {
            return $this->forbidden('Anda hanya dapat menghapus komentar milik sendiri.');
        }
        if ($comment->isLocked() || ! $service->delete($comment)) {
            return $this->conflict(self::LOCKED_DELETE);
        }

        return ['ok' => true];
    }

    /**
     * "Tandai dibaca" (hanya dari Menunggu Konfirmasi).
     *
     * @return array<string, mixed>
     */
    #[Renderless]
    public function tandaiDibaca(string $id, NaskahCommentService $service): array
    {
        if (! $this->isAdmin()) {
            return $this->forbidden(self::ADMIN_ONLY);
        }

        $comment = $this->findComment($id);
        if (! $comment) {
            return $this->fail('Komentar tidak ditemukan.');
        }

        $updated = $comment->status === CommentModel::STATUS_MENUNGGU
            ? $service->markRead($comment, $this->adminId($service))
            : null;

        return $updated
            ? ['ok' => true, 'comment' => $service->toEntry($updated, null, true)]
            : $this->conflict('Komentar sudah dibaca atau sudah ditindaklanjuti.');
    }

    /**
     * "Ditindaklanjuti": status menjadi Sudah Ditindaklanjuti dan komentar terkunci.
     *
     * @return array<string, mixed>
     */
    #[Renderless]
    public function tindaklanjuti(string $id, NaskahCommentService $service): array
    {
        if (! $this->isAdmin()) {
            return $this->forbidden(self::ADMIN_ONLY);
        }

        $comment = $this->findComment($id);
        if (! $comment) {
            return $this->fail('Komentar tidak ditemukan.');
        }

        $updated = $comment->isLocked() ? null : $service->followUp($comment, $this->adminId($service));

        return $updated
            ? ['ok' => true, 'comment' => $service->toEntry($updated, null, true)]
            : $this->conflict('Komentar sudah ditindaklanjuti.');
    }

    /** Paket pasang WithNaskahComments di halaman pratinjau: pengguna login dari ModulCPageController. */
    protected function commentViewerId(): ?string
    {
        return $this->actingUserId;
    }

    /** Admin login yang tercatat di tabel users dengan peran admin; selain itu null. */
    private function adminId(NaskahCommentService $service): ?string
    {
        $viewer = $this->viewer($service);

        return $viewer !== null && $viewer['role'] === NaskahCommentService::ADMIN_ROLE ? $viewer['id'] : null;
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

    /**
     * @return array<string, string>
     */
    private function validateReport(string $text, mixed $jenis, mixed $bagian, mixed $nilai): array
    {
        $errors = [];
        if ($text === '') {
            $errors['content'] = 'Komentar wajib diisi.';
        } elseif (mb_strlen($text) > NaskahCommentService::MAX_LENGTH) {
            $errors['content'] = 'Komentar maksimal '.NaskahCommentService::MAX_LENGTH.' karakter.';
        }
        if (! $this->validOption($jenis, NaskahCommentService::JENIS_OPTIONS)) {
            $errors['jenis'] = 'Pilih jenis ketidaksesuaian dari daftar.';
        }
        if (! $this->validOption($bagian, NaskahCommentService::BAGIAN_OPTIONS)) {
            $errors['bagian'] = 'Pilih bagian naskah dari daftar.';
        }
        if ($message = NaskahCommentService::nilaiError($nilai)) {
            $errors['nilaiSeharusnya'] = $message;
        }

        return $errors;
    }

    /**
     * @param  list<string>  $options
     */
    private function validOption(mixed $value, array $options): bool
    {
        return $value === null || $value === '' || (is_string($value) && in_array(trim($value), $options, true));
    }

    private function option(mixed $value): ?string
    {
        return is_string($value) && trim($value) !== '' ? trim($value) : null;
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
     * Pilihan naskah (hanya MoU/PKS/IA) untuk form komentar: terbaru dulu (tanggal mulai), dengan jenis, judul, dan nama mitra.
     *
     * @return list<array{id: int, type: string, title: string, partner: string}>
     */
    private function documents(): array
    {
        return DB::table('naskah as n')
            ->leftJoin('mitra as m', 'm.id', '=', 'n.mitra_id')
            ->whereIn('n.jenis', NaskahCommentService::COMMENTABLE_TYPES)
            ->orderByDesc('n.tgl_mulai')
            ->orderByDesc('n.id')
            ->get(['n.id as naskah_id', 'n.jenis', 'n.judul', 'm.nama'])
            ->map(fn ($row) => ['id' => (int) $row->naskah_id, 'type' => $row->jenis, 'title' => $row->judul, 'partner' => $row->nama ?? '-'])
            ->all();
    }

    /**
     * @param  array<string, string>  $errors
     * @return array{ok: false, message: string, errors: array<string, string>}
     */
    private function invalid(array $errors): array
    {
        return ['ok' => false, 'message' => 'Periksa kembali isian Anda.', 'errors' => $errors];
    }

    /**
     * @return array{ok: false, status: 403, message: string, errors: array<string, string>}
     */
    private function forbidden(string $message): array
    {
        return ['ok' => false, 'status' => 403, 'message' => $message, 'errors' => []];
    }

    /**
     * Keadaan komentar sudah berubah (ditindaklanjuti admin, termasuk saat dua permintaan bersamaan). Berupa pesan, bukan
     * HTTP 409 (keputusan 14/12); status dipakai React untuk memuat ulang komentar (H9).
     *
     * @return array{ok: false, status: 409, message: string, errors: array<string, string>}
     */
    private function conflict(string $message): array
    {
        return ['ok' => false, 'status' => 409, 'message' => $message, 'errors' => []];
    }

    /**
     * @return array{ok: false, message: string, errors: array<string, string>}
     */
    private function fail(string $message): array
    {
        return ['ok' => false, 'message' => $message, 'errors' => []];
    }
}
