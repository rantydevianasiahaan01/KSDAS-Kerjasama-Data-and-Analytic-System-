<?php

namespace App\Http\Controllers;

use App\Models\HakAksesModel;
use App\Services\AuditLogService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

class HakAksesController extends Controller
{
    public function store(Request $request): JsonResponse
    {
        $this->authorizeMasterAdmin($request);

        $validated = $request->validate([
            'name' => 'required|string|max:150',
            'email' => 'required|string|max:150',
            'peran' => 'required|string|in:admin,pejabat,dekan,kaprodi,pegawai',
            'scope' => 'nullable|string|max:100',
            'akses' => 'required|string|in:admin,user',
            'jabatan' => 'required|string|max:150',
            'cakupan' => 'required|string|max:150',
            'term_start' => 'nullable|date',
            'term_end' => 'nullable|date|after_or_equal:term_start',
            'faculty_id' => 'nullable|integer',
            'study_program_id' => 'nullable|integer',
            'cis_active' => 'nullable|boolean',
        ]);

        $aksesString = $validated['akses'] === 'admin' ? 'Kerjasama.Admin' : '';
        $identifier = trim($validated['email']);

        $existing = HakAksesModel::query()
            ->whereRaw('LOWER(email) = ?', [strtolower($identifier)])
            ->orWhereRaw('LOWER(username) = ?', [strtolower($identifier)])
            ->orWhereRaw('LOWER(nim) = ?', [strtolower($identifier)])
            ->first();

        if ($existing) {
            return response()->json([
                'message' => 'Pengguna sudah terdaftar pada daftar hak akses.',
            ], 422);
        }

        $userId = Str::uuid()->toString();
        $record = HakAksesModel::create([
            'id' => Str::uuid()->toString(),
            'user_id' => $userId,
            'nim' => null,
            'username' => $identifier,
            'name' => trim($validated['name']),
            'email' => $identifier,
            'akses' => $aksesString,
            'peran' => $validated['peran'],
            'scope' => $validated['scope'] ?? null,
            'jabatan' => trim($validated['jabatan']),
            'cakupan' => trim($validated['cakupan']),
            'status' => 'active',
            'is_master_admin' => false,
        ]);

        $this->syncPdmUser($record, $validated);

        $auth = $request->attributes->get('auth');
        app(AuditLogService::class)->record(
            $auth->id ?? null,
            'ENROLL',
            'users',
            $userId,
            null,
            [
                'name' => $record->name,
                'email' => $record->email,
                'role' => $validated['akses'] === 'admin' ? 'Admin' : 'View Only',
                'term_start' => $validated['term_start'] ?? now()->toDateString(),
                'term_end' => $validated['term_end'] ?? null,
            ],
            $request->ip(),
        );

        return response()->json(['account' => $this->enrichAccount($record)], 201);
    }

    public function update(Request $request, string $id): JsonResponse
    {
        $this->authorizeMasterAdmin($request);

        $record = HakAksesModel::findOrFail($id);

        if ($record->is_master_admin) {
            return response()->json([
                'message' => 'Role akun Master Admin tidak dapat diubah.',
            ], 422);
        }

        $validated = $request->validate([
            'name' => 'required|string|max:150',
            'email' => 'required|string|max:150',
            'peran' => 'required|string|in:admin,pejabat,dekan,kaprodi,pegawai',
            'scope' => 'nullable|string|max:100',
            'akses' => 'required|string|in:admin,user',
            'jabatan' => 'required|string|max:150',
            'cakupan' => 'required|string|max:150',
            'term_start' => 'nullable|date',
            'term_end' => 'nullable|date|after_or_equal:term_start',
            'faculty_id' => 'nullable|integer',
            'study_program_id' => 'nullable|integer',
            'cis_active' => 'nullable|boolean',
        ]);

        $oldSnapshot = $record->toFrontendArray();

        $record->update([
            'name' => trim($validated['name']),
            'email' => trim($validated['email']),
            'akses' => $validated['akses'] === 'admin' ? 'Kerjasama.Admin' : '',
            'peran' => $validated['peran'],
            'scope' => $validated['scope'] ?? null,
            'jabatan' => trim($validated['jabatan']),
            'cakupan' => trim($validated['cakupan']),
        ]);

        $fresh = $record->fresh();
        $this->syncPdmUser($fresh, $validated);

        $auth = $request->attributes->get('auth');
        app(AuditLogService::class)->record(
            $auth->id ?? null,
            'ROLE_UPDATE',
            'users',
            (string) ($fresh->user_id ?: $fresh->id),
            $oldSnapshot,
            $this->enrichAccount($fresh),
            $request->ip(),
        );

        return response()->json(['account' => $this->enrichAccount($fresh)]);
    }

    public function toggleStatus(Request $request, string $id): JsonResponse
    {
        $this->authorizeMasterAdmin($request);

        $record = HakAksesModel::findOrFail($id);

        if ($record->is_master_admin) {
            return response()->json([
                'message' => 'Status akun Master Admin tidak dapat dinonaktifkan.',
            ], 422);
        }

        $prev = $record->status ?? 'active';
        $next = $prev === 'active' ? 'inactive' : 'active';
        $record->update(['status' => $next]);

        $fresh = $record->fresh();
        $this->syncPdmUser($fresh, []);

        $auth = $request->attributes->get('auth');
        app(AuditLogService::class)->record(
            $auth->id ?? null,
            $next === 'active' ? 'ENROLL' : 'UNENROLL',
            'users',
            (string) ($fresh->user_id ?: $fresh->id),
            ['status' => $prev === 'active' ? 'Enrolled' : 'Unenrolled'],
            ['status' => $next === 'active' ? 'Enrolled' : 'Unenrolled'],
            $request->ip(),
        );

        return response()->json(['account' => $this->enrichAccount($fresh)]);
    }

    public function destroy(Request $request, string $id): JsonResponse
    {
        $this->authorizeMasterAdmin($request);

        $record = HakAksesModel::findOrFail($id);

        if ($record->is_master_admin) {
            return response()->json([
                'message' => 'Akun Master Admin tidak dapat dihapus.',
            ], 422);
        }

        $auth = $request->attributes->get('auth');
        $targetId = (string) ($record->user_id ?: $record->id);
        $oldSnapshot = $record->toFrontendArray();

        $record->delete();

        if ($targetId !== '' && Schema::hasTable('users') && Schema::hasColumn('users', 'status')) {
            DB::table('users')->where('id', $targetId)->update(['status' => 'Unenrolled']);
        }

        app(AuditLogService::class)->record(
            $auth->id ?? null,
            'UNENROLL',
            'users',
            $targetId,
            $oldSnapshot,
            null,
            $request->ip(),
        );

        return response()->json(['deleted' => true]);
    }

    public function updatePassword(Request $request): JsonResponse
    {
        $auth = $request->attributes->get('auth');
        $record = $this->resolveCurrentMasterAdmin($auth);

        if (! $record) {
            return response()->json([
                'message' => 'Hanya akun Master Admin yang dapat mengubah password lokal.',
            ], 403);
        }

        $validated = $request->validate([
            'current_password' => 'required|string',
            'new_password' => 'required|string|min:6|confirmed',
        ]);

        if (! $record->verifyPassword($validated['current_password'])) {
            return response()->json([
                'message' => 'Password saat ini tidak sesuai.',
            ], 422);
        }

        $record->update([
            'password' => Hash::make($validated['new_password']),
        ]);

        return response()->json([
            'message' => 'Password Master Admin berhasil diperbarui.',
        ]);
    }

    private function resolveCurrentMasterAdmin(?object $auth): ?HakAksesModel
    {
        if (! $auth) {
            return null;
        }

        if (! empty($auth->hak_akses_id)) {
            return HakAksesModel::where('id', $auth->hak_akses_id)
                ->where('is_master_admin', true)
                ->first();
        }

        $nim = ! empty($auth->nim) ? strtolower(trim((string) $auth->nim)) : null;
        $username = ! empty($auth->username) ? strtolower(trim((string) $auth->username)) : null;

        return HakAksesModel::query()
            ->where('is_master_admin', true)
            ->where(function ($q) use ($auth, $nim, $username) {
                if (! empty($auth->id)) {
                    $q->where('user_id', $auth->id);
                }
                if ($nim) {
                    $q->orWhereRaw('LOWER(nim) = ?', [$nim]);
                }
                if ($username) {
                    $q->orWhereRaw('LOWER(username) = ?', [$username]);
                }
            })
            ->first();
    }

    private function authorizeMasterAdmin(Request $request): void
    {
        $auth = $request->attributes->get('auth');
        $allowed = (bool) ($auth->is_master_admin ?? false) || (bool) ($auth->is_demo ?? false);

        abort_unless($allowed, 403, 'Hanya Master Admin yang dapat mengubah hak akses.');
    }

    /**
     * @param  array<string, mixed>  $validated
     */
    private function syncPdmUser(HakAksesModel $record, array $validated): void
    {
        if (! Schema::hasTable('users') || ! Schema::hasColumn('users', 'sso_user_id')) {
            return;
        }

        $roleName = ($record->akses === 'Kerjasama.Admin' || $record->is_master_admin) ? 'Admin' : 'View Only';
        $roleId = null;
        if (Schema::hasTable('roles')) {
            $roleId = DB::table('roles')->where('name', $roleName)->value('id');
            if ($roleId === null) {
                $roleId = DB::table('roles')->insertGetId(['name' => $roleName]);
            }
        }

        $userId = $record->user_id ?: $record->id;
        $ssoId = $record->username ?: $record->email ?: $record->nim ?: $userId;

        $facultyId = $validated['faculty_id'] ?? null;
        $studyProgramId = $validated['study_program_id'] ?? null;
        if ($facultyId === null && ! empty($record->scope) && Schema::hasTable('faculties')) {
            $facultyId = DB::table('faculties')
                ->where('abbreviation', $record->scope)
                ->orWhere('name', $record->scope)
                ->value('id');
        }
        if ($studyProgramId === null && ! empty($record->scope) && Schema::hasTable('study_programs')) {
            $studyProgramId = DB::table('study_programs')
                ->where('abbreviation', $record->scope)
                ->orWhere('name', $record->scope)
                ->value('id');
        }

        $existing = DB::table('users')
            ->where('id', $userId)
            ->orWhere('sso_user_id', $ssoId)
            ->first();

        $payload = [
            'sso_user_id' => $ssoId,
            'name' => $record->name ?: 'Pengguna SDI',
            'email' => $record->email ?: $ssoId,
            'position' => $record->jabatan ?: 'Pengguna SDI',
            'role_id' => $roleId ?? ($existing->role_id ?? 1),
            'faculty_id' => $facultyId ?? ($existing->faculty_id ?? null),
            'study_program_id' => $studyProgramId ?? ($existing->study_program_id ?? null),
            'term_start' => $validated['term_start'] ?? ($existing->term_start ?? now()->toDateString()),
            'term_end' => array_key_exists('term_end', $validated) ? $validated['term_end'] : ($existing->term_end ?? null),
            'status' => ($record->status ?? 'active') === 'active' ? 'Enrolled' : 'Unenrolled',
            'cis_active' => array_key_exists('cis_active', $validated) ? (bool) $validated['cis_active'] : ($existing->cis_active ?? true),
        ];

        if ($existing) {
            DB::table('users')->where('id', $existing->id)->update($payload);
        } else {
            $payload['id'] = $userId;
            $payload['theme_pref'] = 'light';
            $payload['created_at'] = now();
            if (Schema::hasColumn('users', 'sdi_user_id')) {
                $payload['sdi_user_id'] = $ssoId;
            }
            if (Schema::hasColumn('users', 'password_hash')) {
                $payload['password_hash'] = '';
            }
            DB::table('users')->insert($payload);
        }
    }

    /**
     * @return array<string, mixed>
     */
    private function enrichAccount(HakAksesModel $record): array
    {
        $arr = $record->toFrontendArray();
        if (Schema::hasTable('users') && Schema::hasColumn('users', 'term_start')) {
            $user = DB::table('users')
                ->where('id', $record->user_id ?: $record->id)
                ->first(['term_start', 'term_end', 'status', 'cis_active', 'faculty_id', 'study_program_id']);
            if ($user) {
                $arr['termStart'] = $user->term_start;
                $arr['termEnd'] = $user->term_end;
                $arr['enrollStatus'] = $user->status;
                $arr['cisActive'] = (bool) $user->cis_active;
                $arr['facultyId'] = $user->faculty_id;
                $arr['studyProgramId'] = $user->study_program_id;
            }
        }

        return $arr;
    }
}
