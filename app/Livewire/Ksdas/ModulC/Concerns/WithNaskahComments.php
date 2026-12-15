<?php

namespace App\Livewire\Ksdas\ModulC\Concerns;

use App\Helper\DemoAuthHelper;
use App\Helper\ToolsHelper;
use App\Http\Api\UserApi;
use App\Services\CrossModuleSyncService;
use App\Models\CommentModel;
use App\Services\ModulC\NaskahCommentService;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use Livewire\Attributes\Locked;
use Livewire\Attributes\Renderless;
use Throwable;

/**
 * Paket pasang panel komentar ketidaksesuaian sisi user (UI-C10, US-5.4) di halaman lain,
 * mis. halaman daftar MoU/PKS/IA Modul B. Admin tidak memakai panel ini: komentar
 * ditindaklanjuti dari notifikasi lonceng (arahan Panji 09/12).
 *
 * Cara pasang di komponen Livewire halaman (turunan ReactPageLivewire):
 *   use WithNaskahComments;
 *   protected function reactProps(): array
 *   {
 *       return [...props lain, 'naskahComments' => $this->naskahCommentProps('pks')];   // 'mou' | 'pks' | 'ia' | null
 *   }
 * Di halaman React: <NaskahCommentSection type="pks" {...naskahComments} />
 *   (resources/js/pages/modul-c/NaskahCommentSection.jsx)
 *
 * Aksi untuk React (useWire), semuanya Renderless:
 *   komentarMuat(naskahId)                       -> { ok, documentId, commentable, comments }   (hanya komentar milik sendiri)
 *   komentarKirim(naskahId, isi, jenis?, bagian?, nilaiSeharusnya?) -> { ok, comment }   status "Menunggu Konfirmasi", admin dapat notifikasi
 *   komentarUbah(id, isi, jenis?, bagian?, nilaiSeharusnya?)        -> { ok, comment }   pemilik, selama belum ditindaklanjuti
 *   komentarHapus(id)                             -> { ok }            pemilik, selama belum ditindaklanjuti
 * Gagal: { ok: false, message, errors: { content?|jenis?|bagian?|nilaiSeharusnya? } }; bukan pemilik / admin: + status 403;
 * komentar sudah ditindaklanjuti: + status 409. Selalu berupa pesan, bukan HTTP 403/409 (keputusan 14/12).
 *
 * Identitas = pengguna login (request attribute `auth` dari CheckAuthMiddleware; di halaman tanpa
 * check.auth dibaca lewat naskahCommentLogin()), dibaca sekali saat mount dan dikunci (#[Locked])
 * agar tidak bisa diganti dari browser. Halaman pratinjau boleh menimpa commentViewerId().
 *
 * Aturan & pesan sama dengan NaskahCommentLivewire (BE Dimas); data lewat NaskahCommentService.
 */
trait WithNaskahComments
{
    #[Locked]
    public ?string $naskahCommentUserId = null;

    /**
     * Hook mount khusus trait (Livewire: mount + nama trait). Livewire tidak melarang metode ini
     * dipanggil dari browser, jadi identitas yang sudah terisi tidak pernah ditimpa.
     */
    public function mountWithNaskahComments(): void
    {
        if ($this->naskahCommentUserId !== null) {
            return;
        }

        $auth = request()->attributes->get('auth') ?? $this->naskahCommentLogin();
        $id = is_object($auth) ? ($auth->id ?? null) : null;
        $this->naskahCommentUserId = is_string($id) && Str::isUuid($id) ? $id : null;
    }

    /**
     * Cadangan bila komponen dipakai di halaman yang tidak lewat middleware check.auth, sehingga tidak
     * punya attribute `auth`. Identitas dibaca dari sesi login dengan urutan yang sama
     * seperti CheckAuthMiddleware. Middleware itu sendiri tidak dipanggil: redirect() di dalamnya
     * akan ditangkap Livewire dan ikut mengalihkan halaman ke login.
     * Master Admin = admin (tidak boleh berkomentar), belum login, atau gagal = null: panel tetap
     * tampil dengan tombol Kirim nonaktif.
     */
    private function naskahCommentLogin(): ?object
    {
        try {
            if ($demo = DemoAuthHelper::user()) {
                return $demo;
            }
            $token = ToolsHelper::getAuthToken();
            $user = $token ? (UserApi::getMe($token)->data->user ?? null) : null;
            if (is_object($user)) {
                app(CrossModuleSyncService::class)->syncExternalAuth($user);
                if (! empty($user->is_master_admin)) {
                    return null;
                }
            }
        } catch (Throwable) {
            return null;
        }

        return is_object($user) ? $user : null;
    }

    /**
     * Props untuk NaskahCommentSection. `ready` false = tabel komentar/naskah Modul C belum ada
     * (panel tampil nonaktif, halaman tidak error).
     *
     * @param  string|null  $type  'mou' | 'pks' | 'ia' = hanya naskah jenis itu; null/tidak dikenal = MoU, PKS, dan IA
     * @return array<string, mixed>
     */
    protected function naskahCommentProps(?string $type = null): array
    {
        if (! $this->naskahCommentsReady()) {
            return ['ready' => false];
        }

        $viewer = $this->naskahCommentViewer();
        $documents = $this->naskahCommentDocuments($type);
        $service = app(NaskahCommentService::class);

        $initialDocumentId = null;
        $initialComments = [];
        $initialCommentable = true;
        $highlightCommentId = null;

        $requestedNaskah = $this->naskahCommentDocumentId(request()->query('naskah'));
        if ($requestedNaskah !== null && $service->documentExists($requestedNaskah)) {
            $initialDocumentId = $requestedNaskah;
            $initialCommentable = $service->documentCommentable($requestedNaskah);
            $initialComments = $service->list($requestedNaskah, $viewer['id'] ?? null, false);

            $requestedComment = request()->query('komentar');
            if (is_string($requestedComment) && Str::isUuid($requestedComment)) {
                $highlightCommentId = $requestedComment;
            }
        }

        return [
            'ready' => true,
            'documents' => $documents,
            'viewer' => $viewer,
            'canComment' => $this->canSendNaskahComment($viewer),
            'maxLength' => NaskahCommentService::MAX_LENGTH,
            'maxNilaiLength' => NaskahCommentService::MAX_NILAI_LENGTH,
            'jenisOptions' => NaskahCommentService::JENIS_OPTIONS,
            'bagianOptions' => NaskahCommentService::BAGIAN_OPTIONS,
            'statusLabels' => NaskahCommentService::STATUS_LABELS,
            'initialDocumentId' => $initialDocumentId,
            'initialComments' => $initialComments,
            'initialCommentable' => $initialCommentable,
            'highlightCommentId' => $highlightCommentId,
        ];
    }

    /**
     * @return array<string, mixed>
     */
    #[Renderless]
    public function komentarMuat(mixed $naskahId): array
    {
        if (! $this->naskahCommentsReady()) {
            return $this->naskahCommentFail('Komentar ketidaksesuaian belum tersedia.');
        }

        $service = app(NaskahCommentService::class);
        $id = $this->naskahCommentDocumentId($naskahId);
        if ($id === null || ! $service->documentExists($id)) {
            return $this->naskahCommentFail('Naskah tidak ditemukan.');
        }

        $viewer = $this->naskahCommentViewer();

        return [
            'ok' => true,
            'documentId' => $id,
            'commentable' => $service->documentCommentable($id),
            // Bukan admin: list() hanya mengembalikan komentar milik pengguna ini ([] bila belum login).
            'comments' => $service->list($id, $viewer['id'] ?? null, false),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    #[Renderless]
    public function komentarKirim(mixed $naskahId, mixed $content, mixed $jenis = null, mixed $bagian = null, mixed $nilaiSeharusnya = null): array
    {
        if (! $this->naskahCommentsReady()) {
            return $this->naskahCommentFail('Komentar ketidaksesuaian belum tersedia.');
        }

        $service = app(NaskahCommentService::class);
        $viewer = $this->naskahCommentViewer();
        if ($viewer === null) {
            return $this->naskahCommentFail('Masuk terlebih dahulu untuk mengirim komentar.');
        }
        if (! $this->canSendNaskahComment($viewer)) {
            return $this->naskahCommentForbidden('Admin tidak dapat menambahkan komentar.');
        }

        $id = $this->naskahCommentDocumentId($naskahId);
        if ($id === null || ! $service->documentExists($id)) {
            return $this->naskahCommentFail('Naskah tidak ditemukan.');
        }
        if (! $service->documentCommentable($id)) {
            return $this->naskahCommentFail('Komentar ketidaksesuaian hanya untuk naskah MoU, PKS, dan IA.');
        }

        $text = $this->naskahCommentText($content);
        if ($errors = $this->naskahCommentErrors($text, $jenis, $bagian, $nilaiSeharusnya)) {
            return $this->naskahCommentInvalid($errors);
        }

        $comment = $service->create($id, $viewer['id'], $text, $this->naskahCommentOption($jenis), $this->naskahCommentOption($bagian), $this->naskahCommentOption($nilaiSeharusnya));

        return ['ok' => true, 'comment' => $service->toEntry($comment, $viewer['id'], false)];
    }

    /**
     * @return array<string, mixed>
     */
    #[Renderless]
    public function komentarUbah(mixed $id, mixed $content, mixed $jenis = null, mixed $bagian = null, mixed $nilaiSeharusnya = null): array
    {
        if (! $this->naskahCommentsReady()) {
            return $this->naskahCommentFail('Komentar ketidaksesuaian belum tersedia.');
        }

        $service = app(NaskahCommentService::class);
        $viewer = $this->naskahCommentViewer();
        $comment = $this->findNaskahComment($id);
        if (! $comment) {
            return $this->naskahCommentFail('Komentar tidak ditemukan.');
        }
        if (! $this->ownsNaskahComment($comment, $viewer)) {
            return $this->naskahCommentForbidden('Anda hanya dapat mengubah komentar milik sendiri.');
        }
        if ($comment->isLocked()) {
            return $this->naskahCommentConflict('Komentar sudah ditindaklanjuti admin dan tidak dapat diubah.');
        }

        $text = $this->naskahCommentText($content);
        if ($errors = $this->naskahCommentErrors($text, $jenis, $bagian, $nilaiSeharusnya)) {
            return $this->naskahCommentInvalid($errors);
        }

        if (! $service->update($comment, $text, $this->naskahCommentOption($jenis), $this->naskahCommentOption($bagian), $this->naskahCommentOption($nilaiSeharusnya))) {
            return $this->naskahCommentConflict('Komentar sudah ditindaklanjuti admin dan tidak dapat diubah.');
        }

        return ['ok' => true, 'comment' => $service->toEntry($comment->refresh(), $viewer['id'], false)];
    }

    /**
     * @return array<string, mixed>
     */
    #[Renderless]
    public function komentarHapus(mixed $id): array
    {
        if (! $this->naskahCommentsReady()) {
            return $this->naskahCommentFail('Komentar ketidaksesuaian belum tersedia.');
        }

        $service = app(NaskahCommentService::class);
        $comment = $this->findNaskahComment($id);
        if (! $comment) {
            return $this->naskahCommentFail('Komentar tidak ditemukan.');
        }
        if (! $this->ownsNaskahComment($comment, $this->naskahCommentViewer())) {
            return $this->naskahCommentForbidden('Anda hanya dapat menghapus komentar milik sendiri.');
        }
        if ($comment->isLocked() || ! $service->delete($comment)) {
            return $this->naskahCommentConflict('Komentar sudah ditindaklanjuti admin dan tidak dapat dihapus.');
        }

        return ['ok' => true];
    }

    /** ID pengguna login yang berkomentar. Halaman pratinjau Modul C menimpanya dengan id login dari ModulCPageController. */
    protected function commentViewerId(): ?string
    {
        return $this->naskahCommentUserId;
    }

    /**
     * @return array{id: string, email: string, role: string|null}|null
     */
    private function naskahCommentViewer(): ?array
    {
        return app(NaskahCommentService::class)->user($this->commentViewerId());
    }

    /**
     * @param  array{id: string, email: string, role: string|null}|null  $viewer
     */
    private function canSendNaskahComment(?array $viewer): bool
    {
        return $viewer !== null && $viewer['role'] !== NaskahCommentService::ADMIN_ROLE;
    }

    /**
     * @param  array{id: string, email: string, role: string|null}|null  $viewer
     */
    private function ownsNaskahComment(CommentModel $comment, ?array $viewer): bool
    {
        return $this->canSendNaskahComment($viewer) && $comment->user_id === $viewer['id'];
    }

    private function findNaskahComment(mixed $id): ?CommentModel
    {
        return is_string($id) && Str::isUuid($id) ? CommentModel::find($id) : null;
    }

    private function naskahCommentDocumentId(mixed $value): ?int
    {
        $id = filter_var($value, FILTER_VALIDATE_INT);

        return $id !== false && $id > 0 ? $id : null;
    }

    /**
     * Pilihan naskah: hanya MoU/PKS/IA (atau satu jenis bila $type diisi), terbaru dulu.
     *
     * @return list<array{id: int, type: string, title: string, partner: string}>
     */
    private function naskahCommentDocuments(?string $type): array
    {
        $types = array_values(array_filter(
            NaskahCommentService::COMMENTABLE_TYPES,
            fn (string $known) => $type !== null && strcasecmp($known, trim($type)) === 0,
        ));

        return DB::table('naskah as n')
            ->leftJoin('mitra as m', 'm.id', '=', 'n.mitra_id')
            ->whereIn('n.jenis', $types !== [] ? $types : NaskahCommentService::COMMENTABLE_TYPES)
            ->orderByDesc('n.tgl_mulai')
            ->orderByDesc('n.id')
            ->get(['n.id as naskah_id', 'n.jenis', 'n.judul', 'm.nama'])
            ->map(fn ($row) => ['id' => (int) $row->naskah_id, 'type' => $row->jenis, 'title' => $row->judul, 'partner' => $row->nama ?? '-'])
            ->all();
    }

    /**
     * Tabel komentar versi Modul C (BE Dimas) dan tabel naskah Modul B sudah ada. Diperiksa per kolom
     * karena modul lain bisa membuat tabel bernama sama dengan struktur berbeda (comments Modul A).
     */
    private function naskahCommentsReady(): bool
    {
        try {
            return Schema::hasColumns('comments', ['naskah_id', 'status', 'jenis_ketidaksesuaian', 'nilai_seharusnya'])
                && Schema::hasColumns('naskah', ['id', 'jenis', 'judul'])
                && Schema::hasTable('mitra');
        } catch (Throwable) {
            return false;
        }
    }

    private function naskahCommentText(mixed $content): string
    {
        return is_string($content) ? trim($content) : '';
    }

    /**
     * @return array<string, string>
     */
    private function naskahCommentErrors(string $text, mixed $jenis, mixed $bagian, mixed $nilai): array
    {
        $errors = [];
        if ($text === '') {
            $errors['content'] = 'Komentar wajib diisi.';
        } elseif (mb_strlen($text) > NaskahCommentService::MAX_LENGTH) {
            $errors['content'] = 'Komentar maksimal '.NaskahCommentService::MAX_LENGTH.' karakter.';
        }
        if (! $this->naskahCommentValidOption($jenis, NaskahCommentService::JENIS_OPTIONS)) {
            $errors['jenis'] = 'Pilih jenis ketidaksesuaian dari daftar.';
        }
        if (! $this->naskahCommentValidOption($bagian, NaskahCommentService::BAGIAN_OPTIONS)) {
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
    private function naskahCommentValidOption(mixed $value, array $options): bool
    {
        return $value === null || $value === '' || (is_string($value) && in_array(trim($value), $options, true));
    }

    private function naskahCommentOption(mixed $value): ?string
    {
        return is_string($value) && trim($value) !== '' ? trim($value) : null;
    }

    /**
     * @param  array<string, string>  $errors
     * @return array{ok: false, message: string, errors: array<string, string>}
     */
    private function naskahCommentInvalid(array $errors): array
    {
        return ['ok' => false, 'message' => 'Periksa kembali isian Anda.', 'errors' => $errors];
    }

    /**
     * @return array{ok: false, status: 403, message: string, errors: array<string, string>}
     */
    private function naskahCommentForbidden(string $message): array
    {
        return ['ok' => false, 'status' => 403, 'message' => $message, 'errors' => []];
    }

    /**
     * Keadaan komentar sudah berubah (ditindaklanjuti admin, termasuk saat dua permintaan bersamaan). Berupa pesan, bukan
     * HTTP 409 (keputusan 14/12); status dipakai React untuk memuat ulang komentar (H9).
     *
     * @return array{ok: false, status: 409, message: string, errors: array<string, string>}
     */
    private function naskahCommentConflict(string $message): array
    {
        return ['ok' => false, 'status' => 409, 'message' => $message, 'errors' => []];
    }

    /**
     * @return array{ok: false, message: string, errors: array<string, string>}
     */
    private function naskahCommentFail(string $message): array
    {
        return ['ok' => false, 'message' => $message, 'errors' => []];
    }
}
