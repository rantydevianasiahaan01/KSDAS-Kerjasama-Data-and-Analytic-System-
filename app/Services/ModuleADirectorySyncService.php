<?php

namespace App\Services;

use App\Http\Api\KurikulumApi;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use RuntimeException;
use UnexpectedValueException;

class ModuleADirectorySyncService
{
    /**
     * @return array{faculties: int, prodi: int}
     */
    public function sync(string $authToken): array
    {
        $facultyResponse = KurikulumApi::getInformasiUmumFakultas($authToken, 'true');
        $prodiResponse = KurikulumApi::getInformasiUmumProdi($authToken, 'true');

        $faculties = $this->responseList($facultyResponse, 'daftar_fakultas', 'fakultas');
        $programs = $this->responseList($prodiResponse, 'daftar_prodi', 'program studi');
        $usesLegacyTables = ! Schema::hasTable('prodi') && Schema::hasTable('study_programs');

        return DB::transaction(function () use ($faculties, $programs, $usesLegacyTables): array {
            foreach ($faculties as $faculty) {
                $id = $this->requiredString($faculty, 'id', 'fakultas');
                $name = $this->requiredString($faculty, 'nama', "fakultas {$id}");

                if ($usesLegacyTables) {
                    DB::table('faculties')->updateOrInsert(
                        ['sdi_faculty_id' => $id],
                        ['name' => $name],
                    );
                } else {
                    DB::table('faculties')->updateOrInsert(
                        ['id' => $id],
                        ['name' => $name],
                    );
                }
            }

            foreach ($programs as $program) {
                $id = $this->requiredString($program, 'id', 'program studi');
                $name = $this->requiredString($program, 'nama', "program studi {$id}");
                $facultyId = $this->programFacultyId($program, $id);

                if ($usesLegacyTables) {
                    $localFacultyId = DB::table('faculties')
                        ->where('sdi_faculty_id', $facultyId)
                        ->value('id');
                    if ($localFacultyId === null) {
                        throw new UnexpectedValueException("Fakultas {$facultyId} untuk program studi {$id} tidak ditemukan.");
                    }

                    DB::table('study_programs')->updateOrInsert(
                        ['sdi_prodi_id' => $id],
                        [
                            'faculty_id' => $localFacultyId,
                            'name' => $name,
                        ],
                    );
                } else {
                    DB::table('prodi')->updateOrInsert(
                        ['id' => $id],
                        [
                            'faculty_id' => $facultyId,
                            'name' => $name,
                        ],
                    );
                }
            }

            if (! $usesLegacyTables) {
                app(CrossModuleSyncService::class)->syncAcademicUnits();
            }

            return [
                'faculties' => count($faculties),
                'prodi' => count($programs),
            ];
        });
    }

    /**
     * @return array<int, object>
     */
    private function responseList(?object $response, string $key, string $label): array
    {
        if (($response->status ?? null) !== 'success') {
            $message = $response->message ?? "Gagal mengambil data {$label} dari API Kurikulum.";
            throw new RuntimeException($message);
        }

        $items = $response->data->{$key} ?? null;
        if (! is_array($items)) {
            throw new UnexpectedValueException("Format respons API Kurikulum untuk {$label} tidak sesuai dokumentasi.");
        }

        return $items;
    }

    private function requiredString(object $item, string $key, string $label): string
    {
        $value = $item->{$key} ?? null;
        if (! is_string($value) || trim($value) === '') {
            throw new UnexpectedValueException("Field {$key} pada {$label} kosong atau tidak valid.");
        }

        return trim($value);
    }

    private function programFacultyId(object $program, string $programId): string
    {
        $faculty = $program->fakultas ?? null;
        $value = $program->fakultas_id
            ?? $program->faculty_id
            ?? (is_object($faculty) ? ($faculty->id ?? null) : null);

        if (! is_string($value) || trim($value) === '') {
            throw new UnexpectedValueException("Field fakultas pada program studi {$programId} kosong atau tidak valid.");
        }

        return trim($value);
    }
}
