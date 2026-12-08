<?php

namespace App\Services;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class OrgStructureService
{
    public function __construct(
        private readonly AuditLogService $audit,
    ) {}

    public function ensureSeeded(): void
    {
        if (! Schema::hasTable('org_units') || DB::table('org_units')->count() > 0) {
            return;
        }

        DB::transaction(function (): void {
            $rektorId = DB::table('org_units')->insertGetId([
                'parent_id' => null,
                'name' => 'Rektor Institut Teknologi Del',
                'subtitle' => 'Penandatangan MoU & Pimpinan Tertinggi',
                'description' => 'Memimpin penyelenggaraan pendidikan, penelitian, pengabdian, dan kerja sama strategis institusi.',
                'level' => 1,
                'created_at' => now(),
            ]);
            $rektorPosId = DB::table('org_positions')->insertGetId([
                'unit_id' => $rektorId,
                'name' => 'Rektor',
            ]);
            DB::table('signatory_history')->insert([
                'position_id' => $rektorPosId,
                'officer_name' => 'Dr. Arnaldo Marulitua Sinaga, S.T., M.InfoTech.',
                'start_date' => '2023-01-01',
                'end_date' => null,
            ]);

            $wrData = [
                ['name' => 'Wakil Rektor I', 'subtitle' => 'Bidang Akademik dan Kemahasiswaan', 'officer' => 'Dr. Johannes Harungguan Sianipar, S.T., M.T.'],
                ['name' => 'Wakil Rektor II', 'subtitle' => 'Bidang Keuangan dan Sumber Daya', 'officer' => 'Rosni Lumbantoruan, Ph.D.'],
                ['name' => 'Wakil Rektor III', 'subtitle' => 'Bidang Kerja Sama, Inovasi, dan Kemahasiswaan', 'officer' => 'Humasak Tommy Argo Simanjuntak, S.T., M.ISD.'],
            ];

            foreach ($wrData as $wr) {
                $unitId = DB::table('org_units')->insertGetId([
                    'parent_id' => $rektorId,
                    'name' => $wr['name'],
                    'subtitle' => $wr['subtitle'],
                    'description' => 'Koordinasi kebijakan ' . strtolower($wr['subtitle']) . '.',
                    'level' => 2,
                    'created_at' => now(),
                ]);
                $posId = DB::table('org_positions')->insertGetId([
                    'unit_id' => $unitId,
                    'name' => $wr['name'],
                ]);
                DB::table('signatory_history')->insert([
                    'position_id' => $posId,
                    'officer_name' => $wr['officer'],
                    'start_date' => '2023-01-01',
                    'end_date' => null,
                ]);
            }

            $units = [
                ['name' => 'Biro Kerja Sama & Humas (BKS)', 'subtitle' => 'Pengelola Administrasi Kerja Sama', 'pos' => 'Kepala Biro Kerja Sama', 'officer' => 'Admin Biro Kerja Sama'],
                ['name' => 'Satuan Penjaminan Mutu (SPM)', 'subtitle' => 'Unit Mutu & AMI', 'pos' => 'Ketua SPM', 'officer' => 'Ketua Satuan Penjaminan Mutu'],
            ];

            foreach ($units as $u) {
                $unitId = DB::table('org_units')->insertGetId([
                    'parent_id' => $rektorId,
                    'name' => $u['name'],
                    'subtitle' => $u['subtitle'],
                    'description' => $u['subtitle'],
                    'level' => 3,
                    'created_at' => now(),
                ]);
                $posId = DB::table('org_positions')->insertGetId([
                    'unit_id' => $unitId,
                    'name' => $u['pos'],
                ]);
                DB::table('signatory_history')->insert([
                    'position_id' => $posId,
                    'officer_name' => $u['officer'],
                    'start_date' => '2023-01-01',
                    'end_date' => null,
                ]);
            }

            if (Schema::hasTable('faculties')) {
                $faculties = DB::table('faculties')->orderBy('id')->get();
                foreach ($faculties as $fac) {
                    $unitId = DB::table('org_units')->insertGetId([
                        'parent_id' => $rektorId,
                        'name' => $fac->name,
                        'subtitle' => $fac->abbreviation ?: $fac->name,
                        'description' => 'Fakultas penandatangan PKS & IA sesuai lingkup.',
                        'level' => 4,
                        'created_at' => now(),
                    ]);
                    $posId = DB::table('org_positions')->insertGetId([
                        'unit_id' => $unitId,
                        'name' => 'Dekan ' . ($fac->abbreviation ?: $fac->name),
                    ]);
                    DB::table('signatory_history')->insert([
                        'position_id' => $posId,
                        'officer_name' => 'Dekan ' . ($fac->abbreviation ?: $fac->name),
                        'start_date' => '2023-01-01',
                        'end_date' => null,
                    ]);
                }
            }
        });
    }

    /**
     * @return array{periods: array<int, array<string, mixed>>, signatories: array<int, array<string, mixed>>, positions: array<int, array<string, mixed>>, faculties: array<int, array<string, mixed>>}
     */
    public function getFrontendData(): array
    {
        $this->ensureSeeded();

        $units = Schema::hasTable('org_units')
            ? DB::table('org_units')->orderBy('level')->orderBy('id')->get()
            : collect();

        $positions = Schema::hasTable('org_positions')
            ? DB::table('org_positions')->orderBy('id')->get()
            : collect();

        $histories = Schema::hasTable('signatory_history')
            ? DB::table('signatory_history')->orderByDesc('start_date')->orderByDesc('id')->get()
            : collect();

        $faculties = Schema::hasTable('faculties')
            ? DB::table('faculties')->orderBy('id')->get()
            : collect();

        $programs = Schema::hasTable('study_programs')
            ? DB::table('study_programs')->orderBy('id')->get()
            : collect();

        $posByUnit = $positions->groupBy('unit_id');
        $histByPos = $histories->groupBy('position_id');

        $currentOfficer = function ($unitId) use ($posByUnit, $histByPos): array {
            $pos = ($posByUnit->get($unitId) ?? collect())->first();
            if (! $pos) {
                return ['name' => 'Belum ditetapkan', 'positionId' => null, 'historyId' => null, 'startDate' => null, 'endDate' => null];
            }
            $hList = $histByPos->get($pos->id) ?? collect();
            $active = $hList->first(fn ($h) => $h->end_date === null) ?? $hList->first();

            return [
                'name' => $active->officer_name ?? 'Belum ditetapkan',
                'positionId' => $pos->id,
                'positionName' => $pos->name,
                'historyId' => $active->id ?? null,
                'startDate' => $active->start_date ?? null,
                'endDate' => $active->end_date ?? null,
            ];
        };

        $levels = [
            'rektor' => [],
            'wakil' => [],
            'unit' => [],
            'fakultas' => [],
        ];

        foreach ($units as $unit) {
            $officer = $currentOfficer($unit->id);
            $lvl = (int) ($unit->level ?? 1);

            if ($lvl === 1) {
                $levels['rektor'][] = [
                    'id' => 'unit-' . $unit->id,
                    'dbId' => $unit->id,
                    'positionId' => $officer['positionId'],
                    'historyId' => $officer['historyId'],
                    'title' => $officer['positionName'] ?? 'Rektor',
                    'name' => $officer['name'],
                    'subtitle' => $unit->subtitle ?? '',
                    'duties' => $unit->description ?? '',
                    'startDate' => $officer['startDate'],
                    'endDate' => $officer['endDate'],
                ];
            } elseif ($lvl === 2) {
                $levels['wakil'][] = [
                    'id' => 'unit-' . $unit->id,
                    'dbId' => $unit->id,
                    'positionId' => $officer['positionId'],
                    'historyId' => $officer['historyId'],
                    'title' => strtoupper($unit->name),
                    'field' => $unit->subtitle ?? '',
                    'name' => $officer['name'],
                    'duties' => $unit->description ?? '',
                    'startDate' => $officer['startDate'],
                    'endDate' => $officer['endDate'],
                ];
            } elseif ($lvl === 3) {
                $levels['unit'][] = [
                    'id' => 'unit-' . $unit->id,
                    'dbId' => $unit->id,
                    'positionId' => $officer['positionId'],
                    'historyId' => $officer['historyId'],
                    'name' => $unit->name,
                    'subtitle' => $unit->subtitle ?? '',
                    'duties' => $unit->description ?? '',
                    'startDate' => $officer['startDate'],
                    'endDate' => $officer['endDate'],
                ];
            } else {
                $matchedFac = $faculties->first(fn ($f) => strcasecmp($f->name, $unit->name) === 0 || strcasecmp($f->abbreviation, (string) $unit->subtitle) === 0);
                $facPrograms = $matchedFac
                    ? $programs->where('faculty_id', $matchedFac->id)->map(fn ($p) => [
                        'id' => 'prodi-' . $p->id,
                        'dbId' => $p->id,
                        'name' => $p->name,
                        'abbreviation' => $p->abbreviation ?? '',
                        'source' => $p->source ?? 'API',
                    ])->values()->all()
                    : [];

                $levels['fakultas'][] = [
                    'id' => 'unit-' . $unit->id,
                    'dbId' => $unit->id,
                    'facultyId' => $matchedFac?->id,
                    'positionId' => $officer['positionId'],
                    'historyId' => $officer['historyId'],
                    'code' => $matchedFac?->abbreviation ?: ($unit->subtitle ?: $unit->name),
                    'name' => $unit->name,
                    'dean' => $officer['name'],
                    'programs' => $facPrograms,
                    'startDate' => $officer['startDate'],
                    'endDate' => $officer['endDate'],
                ];
            }
        }

        $currentYear = (int) date('Y');
        $periods = [
            [
                'id' => ($currentYear - 2) . '-' . ($currentYear + 2),
                'start' => $currentYear - 2,
                'end' => $currentYear + 2,
                'status' => 'aktif',
                'levels' => $levels,
            ],
        ];

        $posMap = $positions->keyBy('id');
        $unitMap = $units->keyBy('id');
        $signatories = $histories->map(function ($h) use ($posMap, $unitMap) {
            $pos = $posMap->get($h->position_id);
            $unit = $pos ? $unitMap->get($pos->unit_id) : null;

            return [
                'id' => $h->id,
                'positionId' => $h->position_id,
                'positionName' => $pos->name ?? '-',
                'unitName' => $unit->name ?? '-',
                'officerName' => $h->officer_name,
                'startDate' => $h->start_date,
                'endDate' => $h->end_date,
                'isActive' => $h->end_date === null,
            ];
        })->values()->all();

        $posList = $positions->map(function ($p) use ($unitMap) {
            $unit = $unitMap->get($p->unit_id);

            return [
                'id' => $p->id,
                'name' => $p->name,
                'unitName' => $unit->name ?? '-',
            ];
        })->values()->all();

        $facList = $faculties->map(fn ($f) => [
            'id' => $f->id,
            'name' => $f->name,
            'abbreviation' => $f->abbreviation ?? '',
        ])->values()->all();

        return [
            'periods' => $periods,
            'signatories' => $signatories,
            'positions' => $posList,
            'faculties' => $facList,
        ];
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function updateUnitAndOfficer(int $unitId, array $data, ?string $actorId, ?string $ip): array
    {
        $unit = DB::table('org_units')->where('id', $unitId)->first();
        abort_unless($unit, 404, 'Unit organisasi tidak ditemukan.');

        $old = (array) $unit;

        DB::table('org_units')->where('id', $unitId)->update(array_filter([
            'subtitle' => $data['subtitle'] ?? $unit->subtitle,
            'description' => $data['description'] ?? $unit->description,
        ], fn ($v) => $v !== null));

        if (! empty($data['officer_name'])) {
            $pos = DB::table('org_positions')->where('unit_id', $unitId)->first();
            if ($pos) {
                $active = DB::table('signatory_history')
                    ->where('position_id', $pos->id)
                    ->whereNull('end_date')
                    ->orderByDesc('start_date')
                    ->first();

                if ($active) {
                    DB::table('signatory_history')->where('id', $active->id)->update([
                        'officer_name' => trim($data['officer_name']),
                        'start_date' => $data['start_date'] ?? $active->start_date,
                        'end_date' => $data['end_date'] ?? $active->end_date,
                    ]);
                } else {
                    DB::table('signatory_history')->insert([
                        'position_id' => $pos->id,
                        'officer_name' => trim($data['officer_name']),
                        'start_date' => $data['start_date'] ?? now()->toDateString(),
                        'end_date' => $data['end_date'] ?? null,
                    ]);
                }
            }
        }

        $this->audit->record(
            $actorId,
            'ORG_UPDATE',
            'org_units',
            (string) $unitId,
            $old,
            $data,
            $ip,
        );

        return $this->getFrontendData();
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function addSignatory(array $data, ?string $actorId, ?string $ip): array
    {
        $id = DB::table('signatory_history')->insertGetId([
            'position_id' => $data['position_id'],
            'officer_name' => trim($data['officer_name']),
            'start_date' => $data['start_date'],
            'end_date' => $data['end_date'] ?? null,
        ]);

        $this->audit->record(
            $actorId,
            'SIGNATORY_CREATE',
            'signatory_history',
            (string) $id,
            null,
            $data,
            $ip,
        );

        return $this->getFrontendData();
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function updateSignatory(int $id, array $data, ?string $actorId, ?string $ip): array
    {
        $existing = DB::table('signatory_history')->where('id', $id)->first();
        abort_unless($existing, 404, 'Riwayat pejabat tidak ditemukan.');

        DB::table('signatory_history')->where('id', $id)->update([
            'officer_name' => trim($data['officer_name']),
            'start_date' => $data['start_date'],
            'end_date' => $data['end_date'] ?? null,
        ]);

        $this->audit->record(
            $actorId,
            'SIGNATORY_UPDATE',
            'signatory_history',
            (string) $id,
            (array) $existing,
            $data,
            $ip,
        );

        return $this->getFrontendData();
    }
}
