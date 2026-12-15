<?php

namespace App\Http\Controllers\Api\ModulB;

use App\Http\Requests\ModulB\CekDuplikatNaskahRequest;
use App\Http\Requests\ModulB\PerpanjangNaskahRequest;
use App\Http\Requests\ModulB\StoreNaskahRequest;
use App\Http\Requests\ModulB\UpdateNaskahRequest;
use App\Http\Resources\ModulB\NaskahResource;
use App\Models\ModulB\Naskah;
use App\Models\ModulB\VNaskah;
use App\Services\AuditLogService;
use App\Services\ModulB\NaskahService;
use App\Services\ModulB\PenggunaContext;
use App\Services\ModulC\BenefitEvidenceService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;

class NaskahController extends ModulBController
{
    public function __construct(
        protected NaskahService $naskahService,
        protected PenggunaContext $penggunaContext,
        protected AuditLogService $auditLog,
<<<<<<< HEAD
=======
        protected BenefitEvidenceService $benefitEvidence,
>>>>>>> 46c33bb7f5956b935d7acd72dd943f1000b2dbc0
    ) {}

    public function index(Request $request): JsonResponse
    {
        $query = VNaskah::query()->with(['units.fakultas', 'units.prodi', 'tridharma']);

        if ($request->filled('jenis')) {
            $query->where('jenis', $request->string('jenis')->toString());
        }

        if ($request->filled('status')) {
            $query->where('status', $request->string('status')->toString());
        }

        if ($request->filled('status_terkini')) {
            $query->where('status_terkini', $request->string('status_terkini')->toString());
        }

        if ($request->filled('tingkat')) {
            $query->where('tingkat', $request->string('tingkat')->toString());
        }

        if ($request->filled('mitra_id')) {
            $query->where('mitra_id', (int) $request->query('mitra_id'));
        }

        if ($request->has('akan_berakhir') && $request->query('akan_berakhir') !== '') {
            $query->where('akan_berakhir', filter_var($request->query('akan_berakhir'), FILTER_VALIDATE_BOOLEAN));
        }

        if ($request->has('is_magang') && $request->query('is_magang') !== '') {
            $query->where('is_magang', filter_var($request->query('is_magang'), FILTER_VALIDATE_BOOLEAN));
        }

        if ($request->filled('fakultas_id')) {
            $fakultasId = (int) $request->query('fakultas_id');
            $query->whereHas('units', fn ($u) => $u->where('fakultas_id', $fakultasId));
        }

        if ($request->filled('prodi_id')) {
            $prodiId = (int) $request->query('prodi_id');
            $query->whereHas('units', fn ($u) => $u->where('prodi_id', $prodiId));
        }

        if ($request->filled('tridharma')) {
            $tridharma = $request->string('tridharma')->toString();
            $query->whereHas('tridharma', fn ($t) => $t->where('tridharma', $tridharma));
        }

        $q = trim((string) $request->query('q', ''));
        if ($q !== '') {
            $escapedLike = '%' . str_replace(['!', '%', '_'], ['!!', '!%', '!_'], $q) . '%';
            $hasAlnum = preg_match('/[[:alnum:]]/u', $q) === 1;

            $query->where(function ($sub) use ($q, $escapedLike, $hasAlnum): void {
                $sub->whereRaw("judul ILIKE ? ESCAPE '!'", [$escapedLike])
                    ->orWhereRaw("nomor_dokumen ILIKE ? ESCAPE '!'", [$escapedLike])
                    ->orWhereRaw("mitra_nama ILIKE ? ESCAPE '!'", [$escapedLike])
                    ->orWhereRaw("kode_dokumen ILIKE ? ESCAPE '!'", [$escapedLike]);

                if ($hasAlnum) {
                    $sub->orWhereRaw('similarity(COALESCE(judul, \'\'), ?) > 0.2', [$q])
                        ->orWhereRaw('similarity(COALESCE(nomor_dokumen, \'\'), ?) > 0.2', [$q])
                        ->orWhereRaw('similarity(COALESCE(mitra_nama, \'\'), ?) > 0.2', [$q]);
                }
            });
        }

        $query->orderByDesc('id');

        $perPage = $this->resolvePerPage($request, 15, 100);
        $paginator = $query->paginate($perPage);

        return $this->paginated($paginator, NaskahResource::class, 'Daftar naskah berhasil diambil.');
    }

    public function cekDuplikat(CekDuplikatNaskahRequest $request): JsonResponse
    {
        $validated = $request->validated();
        $duplikat = $this->naskahService->cekDuplikat(
            $validated,
            isset($validated['exclude_id']) ? (int) $validated['exclude_id'] : null
        );

        return $this->success([
            'terdeteksi_duplikat' => $duplikat->isNotEmpty(),
            'jumlah' => $duplikat->count(),
            'daftar_duplikat' => $duplikat->values()->all(),
        ], $duplikat->isNotEmpty() ? 'Terdeteksi potensi duplikat naskah.' : 'Tidak ditemukan duplikat naskah.');
    }

    public function store(StoreNaskahRequest $request): JsonResponse
    {
        $validated = $request->validated();

        // Audit B5 / TC-DUP-08: duplikat hanya boleh disimpan dengan alasan_tetap_simpan (dijaga server, bukan hanya FE).
        // Respons 409 membawa daftar naskah yang mirip untuk dialog Batal / Lihat / Tetap Simpan di FE.
        $duplikat = $this->naskahService->cekDuplikat($validated);
        if ($duplikat->isNotEmpty() && blank($validated['alasan_tetap_simpan'] ?? null)) {
            return response()->json([
                'success' => false,
                'message' => 'Terdeteksi potensi duplikat naskah. Isi alasan tetap simpan (5–1000 karakter) untuk tetap menyimpan.',
                'data' => [
                    'terdeteksi_duplikat' => true,
                    'jumlah' => $duplikat->count(),
                    'daftar_duplikat' => $duplikat->values()->all(),
                ],
                'meta' => (object) [],
            ], 409);
        }

        $penggunaId = $this->penggunaContext->resolveId($request);

        $naskah = $this->naskahService->create(
            $validated,
            $penggunaId,
            $request->file('berkas_pdf'),
            $request->file('berkas_lampiran'),
        );

        $viewRecord = $this->loadDetail($naskah->id);

        $this->auditLog->record(
            $this->penggunaContext->resolveUserUuid($request, $penggunaId),
            'CREATE_NASKAH',
            'naskah',
            (string) $naskah->id,
            null,
            [
                'kode_dokumen' => $viewRecord->kode_dokumen,
                'jenis' => $naskah->jenis,
                'judul' => $naskah->judul,
                'status' => $naskah->status,
            ],
            $request->ip(),
        );

        $this->catatPerubahanAlamatMitra($request, $this->penggunaContext->resolveUserUuid($request, $penggunaId));

        return $this->success(
            (new NaskahResource($viewRecord))->resolve(),
            $this->pesanStatus('Naskah berhasil disimpan.'),
            201,
            $this->metaStatus()
        );
    }

    public function show(int $id): JsonResponse
    {
        $viewRecord = $this->loadDetail($id);

        return $this->success(
            (new NaskahResource($viewRecord))->resolve(),
            'Detail naskah berhasil diambil.'
        );
    }

    public function update(UpdateNaskahRequest $request, int $id): JsonResponse
    {
        $naskah = Naskah::findOrFail($id);
        $validated = $request->validated();

        $viewRecord = VNaskah::find($naskah->id);
        $statusTerkini = $viewRecord?->status_terkini ?? $naskah->status;

        // 1. Nonaktif (termasuk yang sudah lewat tgl_berakhir / TC-STS-12): tidak boleh diedit, gunakan Perpanjang.
        if ($statusTerkini === 'Nonaktif') {
            return $this->error(
                'Naskah berstatus Nonaktif tidak dapat diubah. Gunakan fitur Perpanjang.',
                422
            );
        }

        // 2. Aktif & Akan berakhir: boleh koreksi data entry (typo), tetapi dokumen PDF yang sudah TTD tidak boleh diganti lewat Edit.
        if ($statusTerkini === 'Aktif') {
            if ($request->hasFile('berkas_pdf')) {
                return $this->error(
                    'Dokumen PDF naskah Aktif yang sudah ditandatangani tidak dapat diganti lewat Edit. Gunakan fitur Adendum untuk mengunggah dokumen perubahan.',
                    422
                );
            }

            if (isset($validated['status']) && $validated['status'] !== 'Aktif') {
                return $this->error(
                    'Status naskah Aktif tidak dapat diubah kembali menjadi ' . $validated['status'] . ' lewat Edit.',
                    422
                );
            }
        }

        $oldSnapshot = [
            'kode_dokumen' => $naskah->kode_dokumen,
            'jenis' => $naskah->jenis,
            'judul' => $naskah->judul,
            'status' => $naskah->status,
        ];

        $this->naskahService->update(
            $naskah,
            $validated,
            $request->file('berkas_pdf'),
            $request->file('berkas_lampiran'),
            $this->penggunaContext->resolveId($request),
        );

        $viewRecord = $this->loadDetail($naskah->id);

        $this->auditLog->record(
            $this->penggunaContext->resolveUserUuid($request, $naskah->dibuat_oleh),
            'UPDATE_NASKAH',
            'naskah',
            (string) $naskah->id,
            $oldSnapshot,
            [
                'kode_dokumen' => $viewRecord->kode_dokumen,
                'jenis' => $viewRecord->jenis,
                'judul' => $viewRecord->judul,
                'status' => $viewRecord->status,
            ],
            $request->ip(),
        );

        $this->catatPerubahanAlamatMitra($request, $this->penggunaContext->resolveUserUuid($request, $naskah->dibuat_oleh));

        return $this->success(
            (new NaskahResource($viewRecord))->resolve(),
            $this->pesanStatus('Naskah berhasil diperbarui.'),
            200,
            $this->metaStatus()
        );
    }

    /**
     * Audit #5: bila klien meminta Aktif tetapi data belum lengkap, naskah tersimpan sebagai Draft
     * dan pesan menyebut kolom yang masih harus dilengkapi.
     */
    protected function pesanStatus(string $pesanBerhasil): string
    {
        if (! $this->naskahService->diturunkanKeDraf) {
            return $pesanBerhasil;
        }

        return 'Data belum lengkap, naskah disimpan sebagai Draft. Lengkapi: '
            . $this->naskahService->teksKolomKurang($this->naskahService->kolomKurang) . '.';
    }

    /** @return array{diturunkan_ke_draf: bool, kolom_kurang: list<string>} */
    protected function metaStatus(): array
    {
        return [
            'diturunkan_ke_draf' => $this->naskahService->diturunkanKeDraf,
            'kolom_kurang' => $this->naskahService->kolomKurang,
        ];
    }

    /**
     * Audit B14: alamat mitra yang ikut berubah saat simpan naskah dicatat di audit log (menu Riwayat), lama -> baru.
     */
    protected function catatPerubahanAlamatMitra(Request $request, ?string $userUuid): void
    {
        $perubahan = $this->naskahService->perubahanAlamatMitra;
        if ($perubahan === null) {
            return;
        }

        $this->auditLog->record(
            $userUuid,
            'UPDATE_MITRA',
            'mitra',
            (string) $perubahan['mitra_id'],
            ['alamat' => $perubahan['lama']],
            ['alamat' => $perubahan['baru']],
            $request->ip(),
        );
    }

    public function perpanjang(PerpanjangNaskahRequest $request, int $id): JsonResponse
    {
        $sumber = Naskah::findOrFail($id);
        $viewSumber = VNaskah::find($sumber->id);
        $statusTerkini = $viewSumber?->status_terkini ?? $sumber->status;

        if ($statusTerkini !== 'Nonaktif') {
            return $this->error(
                'Perpanjang hanya dapat dilakukan pada naskah yang sudah habis masa berlakunya (Nonaktif). Untuk dokumen yang masih berlaku, gunakan fitur Adendum.',
                422
            );
        }

        // Audit #8: satu naskah hanya bisa diperpanjang sekali (dijaga juga index unik di database).
        $perpanjangan = VNaskah::query()->where('perpanjangan_dari_id', $sumber->id)->first();
        if ($perpanjangan) {
            return response()->json([
                'success' => false,
                'message' => "Naskah ini sudah diperpanjang oleh {$perpanjangan->kode_dokumen}. Lanjutkan naskah perpanjangan tersebut.",
                'data' => [
                    'sudah_diperpanjang' => true,
                    'perpanjangan' => [
                        'id' => (int) $perpanjangan->id,
                        'kode_dokumen' => $perpanjangan->kode_dokumen,
                        'judul' => $perpanjangan->judul,
                        'status' => $perpanjangan->status,
                        'status_terkini' => $perpanjangan->status_terkini,
                    ],
                ],
                'meta' => (object) [],
            ], 409);
        }

        $penggunaId = $this->penggunaContext->resolveId($request);

        $baru = $this->naskahService->perpanjang(
            $sumber,
            $request->validated(),
            $penggunaId,
            $request->file('berkas_pdf'),
            $request->file('berkas_lampiran'),
        );

        $viewRecord = $this->loadDetail($baru->id);

        $this->auditLog->record(
            $this->penggunaContext->resolveUserUuid($request, $penggunaId),
            'EXTEND_NASKAH',
            'naskah',
            (string) $baru->id,
            ['perpanjangan_dari_id' => $sumber->id, 'kode_lama' => $sumber->kode_dokumen],
            [
                'kode_dokumen' => $viewRecord->kode_dokumen,
                'jenis' => $baru->jenis,
                'judul' => $baru->judul,
                'status' => $baru->status,
            ],
            $request->ip(),
        );

        return $this->success(
            (new NaskahResource($viewRecord))->resolve(),
            'Naskah perpanjangan berhasil dibuat.',
            201
        );
    }

    public function destroy(Request $request, int $id): JsonResponse
    {
        $naskah = Naskah::findOrFail($id);

        if ($naskah->status !== 'Draft') {
            return $this->error(
                'Naskah hanya dapat dihapus jika berstatus Draft.',
                422
            );
        }

        // Audit BUG-027: naskah yang masih dirujuk naskah lain (turunan PKS/IA atau perpanjangan) tidak bisa dihapus.
        // Dicek dulu agar pengguna mendapat pesan yang jelas, bukan galat foreign key dari database.
        $perujuk = Naskah::query()
            ->where('induk_id', $naskah->id)
            ->orWhere('perpanjangan_dari_id', $naskah->id)
            ->orderBy('id')
            ->get(['id', 'jenis', 'kode_dokumen', 'induk_id']);
        if ($perujuk->isNotEmpty()) {
            $turunan = $perujuk->where('induk_id', $naskah->id);
            $daftar = fn ($items) => $items->map(fn (Naskah $n) => $n->kode_dokumen ?: "{$n->jenis} #{$n->id}")->implode(', ');
            $pesan = $turunan->isNotEmpty()
                ? 'Naskah ini punya turunan ('.$daftar($turunan).'). Hapus turunannya dulu.'
                : 'Naskah ini punya naskah perpanjangan ('.$daftar($perujuk).'). Hapus naskah perpanjangannya dulu.';

            return $this->error($pesan, 422);
        }

        $oldSnapshot = [
            'kode_dokumen' => $naskah->kode_dokumen,
            'jenis' => $naskah->jenis,
            'judul' => $naskah->judul,
            'status' => $naskah->status,
        ];
        $ownerId = $naskah->dibuat_oleh;
        $pdfPath = $naskah->berkas_pdf_path;
        $lampiranPath = $naskah->berkas_lampiran_path;
        // QA B-06: PDF bukti manfaat Modul C. Barisnya ikut terhapus lewat cascade, filenya dihapus di bawah.
        $buktiPaths = $this->benefitEvidence->storedFilePathsOf($naskah->id);

        $naskah->delete();

        if ($pdfPath && Storage::disk('local')->exists($pdfPath)) {
            Storage::disk('local')->delete($pdfPath);
        }
        if ($lampiranPath && Storage::disk('local')->exists($lampiranPath)) {
            Storage::disk('local')->delete($lampiranPath);
        }
        $this->benefitEvidence->deleteFiles($buktiPaths);

        $this->auditLog->record(
            $this->penggunaContext->resolveUserUuid($request, $ownerId),
            'DELETE_NASKAH',
            'naskah',
            (string) $id,
            $oldSnapshot,
            null,
            $request->ip(),
        );

        $this->auditLog->record(
            $this->penggunaContext->resolveUserUuid($request, $ownerId),
            'DELETE_NASKAH',
            'naskah',
            (string) $id,
            $oldSnapshot,
            null,
            $request->ip(),
        );

        return $this->success(null, 'Naskah Draft berhasil dihapus.');
    }

    public function unduhPdf(Request $request, int $id): StreamedResponse|JsonResponse
    {
        $naskah = Naskah::findOrFail($id);

        if ($tolak = $this->tolakUnduhan($request, $naskah)) {
            return $tolak;
        }

        if (! $naskah->berkas_pdf_path || ! Storage::disk('local')->exists($naskah->berkas_pdf_path)) {
            return $this->error('Berkas PDF naskah tidak ditemukan.', 404);
        }

        $filename = $naskah->kode_dokumen . '.pdf';

        $this->auditLog->record(
            $this->penggunaContext->resolveUserUuid($request),
            'DOWNLOAD_NASKAH',
            'naskah',
            (string) $naskah->id,
            null,
            [
                'kode_dokumen' => $naskah->kode_dokumen,
                'jenis' => $naskah->jenis,
                'judul' => $naskah->judul,
                'berkas' => $filename,
            ],
            $request->ip(),
        );

        return Storage::disk('local')->download($naskah->berkas_pdf_path, $filename);
    }

    public function unduhLampiran(Request $request, int $id): StreamedResponse|JsonResponse
    {
        $naskah = Naskah::findOrFail($id);

        if ($tolak = $this->tolakUnduhan($request, $naskah)) {
            return $tolak;
        }

        if (! $naskah->berkas_lampiran_path || ! Storage::disk('local')->exists($naskah->berkas_lampiran_path)) {
            return $this->error('Berkas lampiran naskah tidak ditemukan.', 404);
        }

        $ext = pathinfo($naskah->berkas_lampiran_path, PATHINFO_EXTENSION);
        $filename = $naskah->kode_dokumen . '-lampiran' . ($ext ? '.' . $ext : '');

        $this->auditLog->record(
            $this->penggunaContext->resolveUserUuid($request),
            'DOWNLOAD_NASKAH',
            'naskah',
            (string) $naskah->id,
            null,
            [
                'kode_dokumen' => $naskah->kode_dokumen,
                'jenis' => $naskah->jenis,
                'judul' => $naskah->judul,
                'berkas' => $filename,
            ],
            $request->ip(),
        );

        return Storage::disk('local')->download($naskah->berkas_lampiran_path, $filename);
    }

    protected function loadDetail(int $id): VNaskah
    {
        return VNaskah::query()
            ->with([
                'units.fakultas',
                'units.prodi',
                'tridharma',
                'induk',
                'anak',
                'perpanjanganDari',
                'perpanjanganBerikutnya',
                'adendum',
                'riwayat.pembuat',
            ])
            ->findOrFail($id);
    }
}
