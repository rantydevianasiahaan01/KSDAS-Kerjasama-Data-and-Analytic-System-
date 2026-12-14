<?php

namespace App\Services\ModulB;

use App\Models\ModulB\Fakultas;
use App\Models\ModulB\Mitra;
use App\Models\ModulB\Naskah;
use App\Models\ModulB\VNaskah;
use App\Services\CrossModuleSyncService;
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

        $details = [];
        foreach ($records as $row) {
            $details[$row->kode_dokumen] = $this->mapDetail($row);
        }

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

        $details = [];
        $draftInfo = [];
        foreach ($records as $row) {
            $details[$row->kode_dokumen] = $this->mapDetail($row);
            if ($row->status === 'Draft') {
                $draftInfo[$row->kode_dokumen] = [
                    'by' => $row->pembuat?->nama ?? 'Admin',
                    'at' => ($row->diubah_pada ?? $row->dibuat_pada)?->toIso8601String(),
                ];
            }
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

        if ($naskahId !== '') {
            $props['id'] = $this->resolveKodeDokumen($records, $naskahId);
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

    public function userListProps(string $jenisSlug, string $peran): array
    {
        $jenis = $this->normalizeJenis($jenisSlug);
        $records = $this->loadNaskahByJenis($jenis)
            ->filter(fn (VNaskah $row) => $row->status !== 'Draft')
            ->values();

        $details = [];
        foreach ($records as $row) {
            $details[$row->kode_dokumen] = $this->mapDetail($row);
        }

        return [
            'type' => $jenisSlug,
            'role' => $peran,
            'asOf' => now()->toDateString(),
            'items' => $records->map(fn (VNaskah $row) => $this->mapItem($row))->values()->all(),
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

    protected function loadNaskahByJenis(string $jenis)
    {
        return VNaskah::query()
            ->with([
                'mitra:id,alamat',
                'units.fakultas',
                'units.prodi',
                'tridharma',
                'induk',
                'anak',
                'adendum.pembuat',
                'pembuat',
                'riwayat.pembuat',
            ])
            ->where('jenis', $jenis)
            ->orderByDesc('id')
            ->get();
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
            ->with('induk:id,kode_dokumen')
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
                'name' => basename($row->berkas_pdf_path),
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
                    'name' => basename($add->berkas_pdf_path),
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

        // "Lokal/Wilayah" tidak lagi bisa dipilih (permintaan tim). Data lama berasal Lokal tetap terbaca (ORIGIN_TO_FE).
        $asalMitra = [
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

        return DB::table('provinsi')
            ->orderBy('nama')
            ->get($hasLingkup ? ['kode', 'nama', 'lingkup'] : ['kode', 'nama'])
            ->map(fn ($row) => [
                'kode' => (string) $row->kode,
                'nama' => $row->nama,
                'lingkup' => $hasLingkup ? strtolower((string) $row->lingkup) : 'nasional',
            ])
            ->values()
            ->all();
    }
}
