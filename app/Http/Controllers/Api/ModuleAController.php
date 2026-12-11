<?php

namespace App\Http\Controllers\Api;

use App\Helper\ToolsHelper;
use App\Http\Controllers\Controller;
use App\Services\AuditLogService;
use App\Services\CrossModuleSyncService;
use App\Services\ModuleADirectorySyncService;
use App\Services\ModuleADashboardService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use RuntimeException;
use Illuminate\Support\Str;

class ModuleAController extends Controller
{
    public function directory(): JsonResponse
    {
        if (! Schema::hasTable('prodi') && Schema::hasTable('study_programs')) {
            $faculties = DB::table('faculties')
                ->orderBy('name')
                ->get()
                ->map(function ($faculty) {
                    $faculty->prodi = DB::table('study_programs')
                        ->where('faculty_id', $faculty->id)
                        ->orderBy('name')
                        ->get()
                        ->map(fn ($program) => [
                            'id' => $program->sdi_prodi_id ?: (string) $program->id,
                            'faculty_id' => $faculty->sdi_faculty_id ?: (string) $faculty->id,
                            'name' => $program->name,
                        ]);
                    $faculty->id = $faculty->sdi_faculty_id ?: (string) $faculty->id;

                    return $faculty;
                });

            return response()->json([
                'status' => 'success',
                'data' => ['faculties' => $faculties],
            ]);
        }

        $faculties = DB::table('faculties')
            ->orderBy('name')
            ->get()
            ->map(function ($faculty) {
                $faculty->prodi = DB::table('prodi')
                    ->where('faculty_id', $faculty->id)
                    ->orderBy('name')
                    ->get(['id', 'faculty_id', 'name']);

                return $faculty;
            });

        return response()->json([
            'status' => 'success',
            'data' => ['faculties' => $faculties],
        ]);
    }

    public function syncDirectory(Request $request, ModuleADirectorySyncService $sync): JsonResponse
    {
        $auth = $request->attributes->get('auth');
        if (! ToolsHelper::hasFullMenuAccess($auth->roles ?? [], $auth->akses ?? [])) {
            return response()->json([
                'status' => 'error',
                'message' => 'Hanya admin yang dapat menyinkronkan direktori.',
            ], 403);
        }

        try {
            $counts = $sync->sync((string) $request->bearerToken());
        } catch (RuntimeException $exception) {
            report($exception);

            return response()->json([
                'status' => 'error',
                'message' => 'Sinkronisasi direktori dari API Kurikulum gagal.',
                'details' => config('app.debug') ? $exception->getMessage() : null,
            ], 502);
        }

        $entity = (! Schema::hasTable('prodi') && Schema::hasTable('study_programs'))
            ? 'faculties,study_programs'
            : 'faculties,prodi';

        app(AuditLogService::class)->record(
            $auth->id ?? null,
            'directory.synced',
            $entity,
            'sync',
            null,
            $counts,
            $request->ip(),
        );

        return response()->json([
            'status' => 'success',
            'message' => 'Direktori fakultas dan program studi berhasil disinkronkan.',
            'data' => $counts,
        ]);
    }

    public function partnerMap(ModuleADashboardService $dashboard): JsonResponse
    {
        return response()->json([
            'status' => 'success',
            'data' => $dashboard->partnerMap(),
        ]);
    }

    public function storeManualStudyProgram(Request $request): JsonResponse
    {
        $auth = $request->attributes->get('auth');
        if (! ToolsHelper::hasFullMenuAccess($auth->roles ?? [], $auth->akses ?? [])) {
            return response()->json([
                'status' => 'error',
                'message' => 'Hanya admin yang dapat menambahkan program studi manual.',
            ], 403);
        }

        $validated = $request->validate([
            'faculty_id' => 'required|uuid|exists:faculties,id',
            'name' => 'required|string|max:150',
            'abbreviation' => 'required|string|max:20',
        ]);

        $cleanName = trim($validated['name']);
        $cleanAbbr = strtoupper(trim($validated['abbreviation']));
        $prodiId = (string) Str::uuid();

        $prodiRow = [
            'id' => $prodiId,
            'faculty_id' => (string) $validated['faculty_id'],
            'name' => $cleanName,
        ];
        if (Schema::hasColumn('prodi', 'sdi_prodi_id')) {
            $prodiRow['sdi_prodi_id'] = null;
        }
        if (Schema::hasColumn('prodi', 'abbreviation')) {
            $prodiRow['abbreviation'] = $cleanAbbr;
        }
        if (Schema::hasColumn('prodi', 'source')) {
            $prodiRow['source'] = 'MANUAL';
        }
        if (Schema::hasColumn('prodi', 'kode') && ! DB::table('prodi')->where('kode', $cleanAbbr)->exists()) {
            $prodiRow['kode'] = $cleanAbbr;
        }

        DB::table('prodi')->insert($prodiRow);
        app(CrossModuleSyncService::class)->syncAcademicUnits();

        $program = DB::table('prodi')->where('id', $prodiId)->first();

        app(AuditLogService::class)->record(
            $auth->id ?? null,
            'PRODI_CREATE',
            'prodi',
            $prodiId,
            null,
            (array) $program,
            $request->ip(),
        );

        return response()->json([
            'status' => 'success',
            'data' => $program,
        ], 201);
    }
}
