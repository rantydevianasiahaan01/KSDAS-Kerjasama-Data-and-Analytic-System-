<?php

namespace App\Http\Controllers\Api;

use App\Helper\ToolsHelper;
use App\Http\Controllers\Controller;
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

        $auditEntry = [
            'user_id' => DB::table('users')->where('id', $auth->id ?? null)->value('id'),
            'action' => 'directory.synced',
            'ip_address' => $request->ip(),
            'created_at' => now(),
        ];
        if (Schema::hasColumn('audit_logs', 'entity_name')) {
            $auditEntry['entity_name'] = 'faculties,prodi';
        } elseif (Schema::hasColumn('audit_logs', 'entity_affected')) {
            $auditEntry['entity_affected'] = 'faculties,study_programs';
        }
        foreach (['old_value', 'new_value'] as $column) {
            if (Schema::hasColumn('audit_logs', $column)) {
                $auditEntry[$column] = null;
            }
        }
        $auditIdType = Schema::getColumnType('audit_logs', 'id');
        if (DB::getDriverName() === 'sqlite' || in_array($auditIdType, ['uuid', 'string', 'char', 'varchar'], true)) {
            $auditEntry['id'] = (string) Str::uuid();
        }

        DB::table('audit_logs')->insert($auditEntry);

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
}
