<?php

namespace App\Services\ModulB;

use App\Helper\ToolsHelper;
use App\Models\ModulB\Fakultas;
use App\Models\ModulB\Mitra;
use App\Models\ModulB\Naskah;
use App\Models\ModulB\VNaskah;
use App\Services\CrossModuleSyncService;
use App\Services\DocumentModuleAService;
use Database\Seeders\ProvinceSeeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;

/**
 * Menjembatani data PostgreSQL Modul B ke bentuk props yang dibutuhkan
 * komponen React di resources/js/pages/modul-b/ dan resources/js/components/naskah/.
 */
class FrontendDataService
{
    private const JENIS_MAP = [
        'mou' => 'MoU',
        'pks' => 'PKS',
        'ia' => 'IA',
    ];

    private const ORIGIN_TO_FE = [
        'Internasional' => 'internasional',
        'Nasional' => 'nasional',
        'Lokal/Wilayah' => 'lokal',
        'Lokal' => 'lokal',
    ];

    private const TRIDHARMA_TO_FE = [
        'Pendidikan' => 'pendidikan',
        'Penelitian' => 'penelitian',
        'PKM' => 'pengabdian',
    ];

    public function listProps(string $jenisSlug): array
    {
        $jenis = $this->normalizeJenis($jenisSlug);
        $records = $this->loadNaskahByJenis($jenis);

        return [
            'type' => $jenisSlug,
            'asOf' => now()->toDateString(),
            'items' => $records->map(fn (VNaskah $row) => $this->mapItem($row))->values()->all(),
            'options' => $this->buildOptions(),
            'useApi' => true,
        ];
    }

    public function detailProps(string $jenisSlug, string $naskahId): array
    {
        $jenis = $this->normalizeJenis($jenisSlug);
        $records = $this->loadNaskahByJenis($jenis);
        $resolvedId = $this->resolveKodeDokumen($records, $naskahId);

        // Audit B12: halaman Detail/Edit/Adendum hanya memakai details[id], jadi detail lengkap
        // (adendum, riwayat, pembuat, tridharma) hanya dimuat untuk naskah yang dibuka.
        $details = $this->detailSatu($records, $resolvedId);

        return [
            'type' => $jenisSlug,
            'id' => $resolvedId,
            'asOf' => now()->toDateString(),
            'items' => $records->map(fn (VNaskah $row) => $this->mapItem($row))->values()->all(),
            'details' => $details,
            'parents' => $this->loadParentItems(),
            'relationNodes' => $this->loadRelationNodes(),
            'options' => $this->buildOptions(),
            'useApi' => true,
        ];
    }

    public function formProps(string $jenisSlug, string $naskahId = ''): array
    {
        $jenis = $this->normalizeJenis($jenisSlug);
        $records = $this->loadNaskahByJenis($jenis);
        $resolvedId = $naskahId !== '' ? $this->resolveKodeDokumen($records, $naskahId) : null;

        // Audit B12: form hanya memakai details[id] & draftInfo[id] untuk draf yang dilanjutkan;
        // form Catat baru tidak butuh detail sama sekali.
        $details = $resolvedId !== null ? $this->detailSatu($records, $resolvedId) : [];
        $draftInfo = [];
        $row = $resolvedId !== null ? $records->firstWhere('kode_dokumen', $resolvedId) : null;
        if ($row && $row->status === 'Draft') {
            $draftInfo[$row->kode_dokumen] = [
                'by' => $row->pembuat?->nama ?? 'Admin',
                'at' => ($row->diubah_pada ?? $row->dibuat_pada)?->toIso8601String(),
            ];
        }

        $props = [
            'type' => $jenisSlug,
            'items' => $records->map(fn (VNaskah $row) => $this->mapItem($row))->values()->all(),
            'details' => $details,
            'draftInfo' => $draftInfo,
            'relationCandidates' => $this->loadRelationCandidates($jenis),
            'options' => $this->buildOptions(),
            'useApi' => true,
        ];

        if ($resolvedId !== null) {
            $props['id'] = $resolvedId;
        }

        return $props;
    }

    public function importProps(string $jenisSlug): array
    {
        $jenis = $this->normalizeJenis($jenisSlug);
        $records = $this->loadNaskahByJenis($jenis);

        return [
            'type' => $jenisSlug,
            'items' => $records->map(fn (VNaskah $row) => $this->mapItem($row))->values()->all(),
            'options' => $this->buildOptions(),
            'useApi' => true,
        ];
    }

    /**
     * Identitas & cakupan akun login untuk daftar naskah User (bentuk PreviewRole di mocks/modul-b/peran.js).
     * Semua naskah non-Draft tetap bisa dilihat; datanya. `canDownload` per naskah menentukan hak
     * melihat & mengunduh PDF.
     */
    public function viewerProps(?object $auth): array
    {
        $isAdmin = $auth && ToolsHelper::hasFullMenuAccess($auth->roles ?? [], $auth->akses ?? []);
        $scope = $auth ? app(DocumentModuleAService::class)->userScope($auth) : ['peran' => 'pegawai', 'scope' => null, 'faculty_id' => null, 'prodi_id' => null];

        $fakultas = $scope['peran'] === 'dekan' && $scope['faculty_id'] !== null
            ? DB::table('faculties')->where('id', $scope['faculty_id'])->value('name')
            : null;
        $prodi = in_array($scope['peran'], ['kaprodi', 'dosen', 'pegawai'], true) && $scope['prodi_id'] !== null
            ? DB::table('prodi')->where('id', $scope['prodi_id'])->value('name')
            : null;

        $subtitle = $isAdmin ? 'Admin Kerja Sama' : match ($scope['peran']) {
            'pejabat', 'wr' => ($scope['scope'] === 'rektor' ? 'Rektor' : 'Pejabat').' · Seluruh Institusi',
            'dekan' => 'Dekan · '.($fakultas ?? 'belum terhubung ke fakultas'),
            'kaprodi' => 'Kaprodi · '.($prodi ?? 'belum terhubung ke prodi'),
            default => $prodi ? "Pegawai · {$prodi}" : 'Pegawai',
        };

        return [
            'user' => ['id' => $auth->id ?? null, 'name' => $auth->name ?? ($auth->username ?? 'Pengguna'), 'role' => 'user'],
            'subtitle' => $subtitle,
            'fakultasIds' => null,
            'lockedScope' => false,
            'download' => 'server',
        ];
    }

    public function userListProps(string $jenisSlug, ?object $auth): array
    {
        $documents = app(DocumentModuleAService::class);
        $jenis = $this->normalizeJenis($jenisSlug);
        // Daftar user memakai details[] untuk naskah mana pun yang diklik, jadi tetap dimuat lengkap.
        $records = $this->loadNaskahByJenis($jenis, lengkap: true)
            ->filter(fn (VNaskah $row) => $row->status !== 'Draft')
            ->values();

        $details = [];
        $allowed = [];
        foreach ($records as $row) {
            $allowed[$row->id] = $documents->canDownload((object) ['id' => $row->id, 'type' => $row->jenis, 'status' => $row->status], 'pdf', $auth);
            $details[$row->kode_dokumen] = $this->mapDetail($row);
            if (! $allowed[$row->id]) {
                // Nama & alamat berkas tidak dikirim ke browser bila dokumennya tidak boleh dilihat.
                $details[$row->kode_dokumen]['pdf'] = null;
            }
        }

        return [
            'type' => $jenisSlug,
            'viewer' => $this->viewerProps($auth),
            'asOf' => now()->toDateString(),
            'items' => $records->map(fn (VNaskah $row) => [
                ...$this->mapItem($row),
                'hasPdf' => (bool) $row->berkas_pdf_path,
                'canDownload' => $row->berkas_pdf_path && $allowed[$row->id],
            ])->values()->all(),
            'details' => $details,
            'parents' => $this->loadParentItems(),
            'relationNodes' => $this->loadRelationNodes(includeDraft: false),
            'options' => $this->buildOptions(),
            'useApi' => true,
        ];
    }

    protected function normalizeJenis(string $slug): string
    {
        return self::JENIS_MAP[strtolower($slug)] ?? 'MoU';
    }

    /** Relasi yang dipakai mapItem() (baris daftar). */
    private const RELASI_ITEM = ['mitra:id,alamat', 'units.fakultas', 'units.prodi', 'induk', 'anak'];

    /** Relasi tambahan yang hanya dipakai mapDetail() dan info draf. */
    private const RELASI_DETAIL = ['tridharma', 'adendum.pembuat', 'pembuat', 'riwayat.pembuat'];

    /**
     * Audit B12: bawaan hanya relasi untuk daftar; $lengkap = true bila detail semua naskah memang dikirim.
     */
    protected function loadNaskahByJenis(string $jenis, bool $lengkap = false)
    {
        return VNaskah::query()
            ->with($lengkap ? [...self::RELASI_ITEM, ...self::RELASI_DETAIL] : self::RELASI_ITEM)
            ->where('jenis', $jenis)
            ->orderByDesc('id')
            ->get();
    }

    /** Detail lengkap satu naskah (kunci kode_dokumen), atau [] bila tidak ditemukan. */
    protected function detailSatu($records, string $kodeDokumen): array
    {
        $row = $records->firstWhere('kode_dokumen', $kodeDokumen);
        if (! $row) {
            return [];
        }

        $row->loadMissing(self::RELASI_DETAIL);

        return [$row->kode_dokumen => $this->mapDetail($row)];
    }

    protected function loadParentItems(): array
    {
        return VNaskah::query()
            ->with(['mitra:id,alamat', 'units.fakultas', 'units.prodi', 'induk', 'anak'])
            ->whereIn('jenis', ['MoU', 'PKS'])
            ->orderByDesc('id')
            ->get()
            ->map(fn (VNaskah $row) => $this->mapItem($row))
            ->values()
            ->all();
    }

    /**
     * Semua naskah dalam bentuk ringkas (id = kode_dokumen, parentId = kode induk) untuk pohon relasi
     * MoU → PKS → IA di frontend. Pohon disusun di React dari daftar datar ini.
     */
    protected function loadRelationNodes(bool $includeDraft = true): array
    {
        return Naskah::query()
            ->with('induk:id,kode_dokumen')
            ->when(! $includeDraft, fn ($q) => $q->where('status', '!=', 'Draft'))
            ->orderBy('id')
            ->get()
            ->map(fn (Naskah $n): array => [
                'id' => $n->kode_dokumen,
                'dbId' => (int) $n->id,
                'type' => strtolower($n->jenis),
                'title' => $n->judul ?? '(Tanpa judul)',
                'startDate' => $n->tgl_mulai?->format('Y-m-d'),
                'endDate' => $n->tgl_berakhir?->format('Y-m-d'),
                'isDraft' => $n->status === 'Draft',
                'parentId' => $n->induk?->kode_dokumen,
            ])
            ->values()
            ->all();
    }

    protected function loadRelationCandidates(string $jenis): array
    {
        $targetJenis = match ($jenis) {
            'MoU' => ['PKS', 'IA'],
            'PKS' => ['MoU', 'IA'],
            'IA' => ['PKS', 'MoU'],
            default => ['MoU', 'PKS', 'IA'],
        };

        return Naskah::query()
            ->with(['induk:id,kode_dokumen', 'mitra:id,nama'])
            ->whereIn('jenis', $targetJenis)
            ->orderByDesc('id')
            ->get()
            ->map(function (Naskah $n): array {
                $startYear = $n->tgl_mulai?->format('Y');
                $endYear = $n->tgl_berakhir?->format('Y');
                $period = $startYear && $endYear ? "{$startYear}–{$endYear}" : ($startYear ?? '—');

                return [
                    'id' => $n->kode_dokumen,
                    'dbId' => (int) $n->id,
                    'type' => strtolower($n->jenis),
                    'title' => $n->judul ?? '(Tanpa judul)',
                    // Dipakai form untuk menyaring naskah induk/turunan per mitra (BUG-044).
                    'partnerName' => $n->mitra?->nama,
                    'period' => $period,
                    'isDraft' => $n->status === 'Draft',
                    'parentId' => $n->induk?->kode_dokumen,
                ];
            })
            ->values()
            ->all();
    }

    protected function resolveKodeDokumen($records, string $naskahId): string
    {
        if (ctype_digit($naskahId)) {
            $found = $records->firstWhere('id', (int) $naskahId);
            if ($found) {
                return $found->kode_dokumen;
            }
        }

        return $naskahId;
    }

    protected function mapItem(VNaskah $row): array
    {
        $fakultasIds = [];
        $prodiIds = [];

        foreach ($row->units as $unit) {
            if ($unit->fakultas) {
                $fakCode = strtolower($unit->fakultas->kode);
                if (! in_array($fakCode, $fakultasIds, true)) {
                    $fakultasIds[] = $fakCode;
                }
            }
            if ($unit->prodi) {
                $prodiCode = strtolower($unit->prodi->kode);
                if (! in_array($prodiCode, $prodiIds, true)) {
                    $prodiIds[] = $prodiCode;
                }
            }
        }

        $pksCount = $row->anak->where('jenis', 'PKS')->count();
        $iaCount = $row->anak->where('jenis', 'IA')->count();

        $flags = [];
        if ($row->label_draf === 'Perlu PDF') {
            $flags[] = 'perlu-pdf';
        } elseif ($row->label_draf === 'Belum lengkap') {
            $flags[] = 'belum-lengkap';
        }

        $item = [
            'id' => $row->kode_dokumen,
            'dbId' => (int) $row->id,
            'type' => strtolower($row->jenis),
            'documentNumber' => $row->nomor_dokumen,
            'title' => $row->judul ?? '',
            'partner' => [
                'id' => $row->mitra_id ? (int) $row->mitra_id : null,
                'name' => $row->mitra_nama ?? '',
                'origin' => $row->asal_mitra ? (self::ORIGIN_TO_FE[$row->asal_mitra] ?? strtolower($row->asal_mitra)) : null,
                'field' => $row->bidang_mitra ? strtolower($row->bidang_mitra) : null,
                'address' => $row->mitra?->alamat,
            ],
            'startDate' => $row->tgl_mulai?->format('Y-m-d'),
            'endDate' => $row->tgl_berakhir?->format('Y-m-d'),
            // Audit #7: tanpa batas waktu. endDateText dipakai FE saat endDate kosong ("s.d. Tanpa batas waktu").
            'noEndDate' => (bool) $row->is_tanpa_batas_waktu,
            'endDateText' => $row->is_tanpa_batas_waktu ? 'Tanpa batas waktu' : null,
            // Audit #8: null | 'Proses perpanjangan' | 'Diperpanjang'.
            'renewalStatus' => $row->status_perpanjangan ?? null,
            'renewalDbId' => $row->perpanjangan_id ? (int) $row->perpanjangan_id : null,
            'scope' => [
                'institutionLevel' => $row->tingkat === 'Institusi',
                'fakultasIds' => $fakultasIds,
                'prodiIds' => $prodiIds,
            ],
            'derivatives' => [
                'pks' => $pksCount,
                'ia' => $iaCount,
            ],
            'isDraft' => $row->status === 'Draft',
            'validationStatus' => null,
            'flags' => $flags,
        ];

        if ($row->induk) {
            $item['parentId'] = $row->induk->kode_dokumen;
            $item['parentDbId'] = (int) $row->induk->id;
            $item['parentType'] = strtolower($row->induk->jenis);
        }

        return $item;
    }

    protected function mapDetail(VNaskah $row): array
    {
        $triDharma = $row->tridharma
            ->map(fn ($t) => self::TRIDHARMA_TO_FE[$t->tridharma] ?? strtolower($t->tridharma))
            ->values()
            ->all();

        $pdf = null;
        if ($row->berkas_pdf_path) {
            $sizeBytes = Storage::disk('local')->exists($row->berkas_pdf_path)
                ? Storage::disk('local')->size($row->berkas_pdf_path)
                : 0;
            $pdf = [
                // Nama yang sama dengan berkas unduhan; nama acak di penyimpanan tidak ditampilkan (BUG-037).
                'name' => $row->kode_dokumen.'.pdf',
                'sizeBytes' => $sizeBytes,
                'uploadedAt' => ($row->diubah_pada ?? $row->dibuat_pada)?->toIso8601String(),
                'downloadUrl' => url("/api/modul-b/naskah/{$row->id}/unduh-pdf"),
            ];
        }

        $history = [
            [
                'title' => $row->status === 'Draft' ? 'Disimpan sebagai draf' : "Dicatat, status {$row->status}",
                'actor' => $row->pembuat?->nama ?? 'Admin',
                'at' => $row->dibuat_pada?->toIso8601String(),
            ],
        ];

        // Audit F11: adendum dari database ikut dikirim ke Detail (kartu "Riwayat adendum", jumlah, dan PDF adendum).
        // Nomor "Adendum ke-N" mengikuti urutan tanggal (relasi adendum sudah urut tanggal, id); FE menampilkan terbaru di atas.
        $addenda = [];
        foreach ($row->adendum->values() as $index => $add) {
            $number = $index + 1;
            $actor = $add->pembuat?->nama ?? 'Admin';
            $at = $add->dibuat_pada?->toIso8601String();

            $history[] = [
                'title' => "Adendum ke-{$number} disimpan",
                'actor' => $actor,
                'at' => $at,
            ];

            $addenda[] = [
                'dbId' => (int) $add->id,
                'number' => $number,
                'documentNumber' => $add->nomor,
                'date' => $add->tanggal?->format('Y-m-d'),
                'reason' => $add->keterangan,
                // Perubahan data naskah dicatat terpisah di Riwayat ("Data diedit: …", naskah_riwayat).
                'changes' => [],
                'pdf' => $add->berkas_pdf_path ? [
                    'name' => "adendum-{$add->id}.pdf",
                    'sizeBytes' => Storage::disk('local')->exists($add->berkas_pdf_path) ? Storage::disk('local')->size($add->berkas_pdf_path) : 0,
                    'uploadedAt' => $at,
                    'downloadUrl' => url("/api/modul-b/adendum/{$add->id}/unduh-pdf"),
                ] : null,
                'by' => $actor,
                'at' => $at,
            ];
        }
        $addenda = array_reverse($addenda);

        foreach ($row->riwayat as $riwayat) {
            $history[] = [
                'title' => $riwayat->ringkasan,
                'actor' => $riwayat->pembuat?->nama ?? 'Admin',
                'at' => $riwayat->dibuat_pada?->toIso8601String(),
            ];
        }

        // Terbaru di atas, sama dengan simulasi FE (entri "Data diedit: …" disisipkan di depan).
        // Dibalik dulu agar entri dengan waktu sama tetap urut: yang dicatat belakangan tampil lebih dulu.
        $history = array_reverse($history);
        usort($history, fn (array $a, array $b) => strcmp((string) $b['at'], (string) $a['at']));

        $children = $row->anak->map(fn (Naskah $child) => [
            'id' => $child->kode_dokumen,
            'dbId' => (int) $child->id,
            'type' => strtolower($child->jenis),
            'title' => $child->judul ?? '(Tanpa judul)',
            'startDate' => $child->tgl_mulai?->format('Y-m-d'),
            'endDate' => $child->tgl_berakhir?->format('Y-m-d'),
            'isDraft' => $child->status === 'Draft',
        ])->values()->all();

        return [
            'triDharma' => $triDharma ?: null,
            'internship' => (bool) $row->is_magang,
            'signatoryItDel' => $row->penandatangan_itdel,
            'signatoryPartner' => $row->penandatangan_mitra,
            'pdf' => $pdf,
            'completeness' => null,
            'history' => $history,
            'children' => $children,
            'addenda' => $addenda,
        ];
    }

    protected function buildOptions(): array
    {
        if (Schema::hasTable('fakultas') && Fakultas::query()->count() === 0 && Schema::hasTable('faculties') && DB::table('faculties')->exists()) {
            app(CrossModuleSyncService::class)->syncAcademicUnits();
        }

        $fakultas = Fakultas::query()
            ->with(['prodi' => fn ($q) => $q->orderBy('id')])
            ->orderBy('id')
            ->get()
            ->map(fn (Fakultas $f) => [
                'id' => strtolower($f->kode),
                'dbId' => (int) $f->id,
                'code' => strtoupper($f->kode),
                'name' => $f->nama,
                'prodi' => $f->prodi->map(fn ($p) => [
                    'id' => strtolower($p->kode),
                    'dbId' => (int) $p->id,
                    'fakultasDbId' => (int) $p->fakultas_id,
                    'label' => $p->nama,
                ])->values()->all(),
            ])->values()->all();

        $bidangMitra = array_map(
            fn (string $label) => ['id' => strtolower($label), 'label' => $label, 'dbValue' => $label],
            Mitra::BIDANG_OPTIONS
        );

        // Alamat mitra mengikuti asal: Lokal = Sumatera Utara saja, Nasional = provinsi, Internasional = negara.
        $asalMitra = [
            ['id' => 'lokal', 'label' => 'Lokal', 'dbValue' => 'Lokal/Wilayah'],
            ['id' => 'nasional', 'label' => 'Nasional', 'dbValue' => 'Nasional'],
            ['id' => 'internasional', 'label' => 'Internasional', 'dbValue' => 'Internasional'],
        ];

        return [
            'fakultas' => $fakultas,
            'bidangMitra' => $bidangMitra,
            'asalMitra' => $asalMitra,
            'wilayah' => $this->loadWilayah(),
        ];
    }

    /**
     * Pilihan "Alamat mitra": provinsi (Nasional) dan negara (Internasional) dari tabel referensi `provinsi`
     * milik Modul A (juga dipakai peta Beranda). Kolom `lingkup` ('nasional' | 'internasional') disiapkan Modul A;
     * selama kolom itu belum ada, semua baris dianggap provinsi nasional.
     *
     * @return list<array{kode: string, nama: string, lingkup: string}>
     */
    protected function loadWilayah(): array
    {
        if (! Schema::hasTable('provinsi')) {
            return [];
        }

        $hasLingkup = Schema::hasColumn('provinsi', 'lingkup');

        $rows = DB::table('provinsi')
            ->orderBy('nama')
            ->get($hasLingkup ? ['kode', 'nama', 'lingkup'] : ['kode', 'nama'])
            ->map(fn ($row) => [
                'kode' => (string) $row->kode,
                'nama' => $row->nama,
                'lingkup' => $hasLingkup ? strtolower((string) $row->lingkup) : 'nasional',
            ]);

        // Basis data yang belum menjalankan migration `lingkup` + ProvinceSeeder Modul A belum punya baris negara.
        // Agar Asal mitra Internasional tetap punya pilihan, daftar negara dibaca (hanya baca) dari ProvinceSeeder.
        if (! $rows->contains('lingkup', 'internasional') && class_exists(ProvinceSeeder::class) && defined(ProvinceSeeder::class.'::WILAYAH_INTERNASIONAL')) {
            $negara = collect(ProvinceSeeder::WILAYAH_INTERNASIONAL)
                ->map(fn (array $data, $kode) => ['kode' => (string) $kode, 'nama' => $data[0], 'lingkup' => 'internasional'])
                ->reject(fn (array $row) => $rows->contains('nama', $row['nama']))
                ->sortBy('nama');
            $rows = $rows->concat($negara);
        }

        return $rows->values()->all();
    }
}
