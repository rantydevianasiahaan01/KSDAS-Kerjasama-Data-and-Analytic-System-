<?php

namespace App\Http\Controllers;

use App\Helper\ToolsHelper;
use App\Http\Api\UserApi;
use App\Models\HakAksesModel;
use App\Services\AuditLogService;
use App\Services\CrossModuleSyncService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

class HakAksesController extends Controller
{
    public function searchSdiUsers(Request $request): JsonResponse
    {
        $query = trim((string) $request->query('q', ''));
        $limit = max(1, min(50, (int) $request->query('limit', 30)));
        $auth = $request->attributes->get('auth');
        $authToken = ToolsHelper::getAuthToken();
        $isDemo = (bool) ($auth->is_demo ?? false);

        if (! $isDemo && ! empty($authToken)) {
            $result = UserApi::getUsers($authToken, search: $query, limit: $limit, alias: '');
            if (isset($result->data->users) && is_array($result->data->users)) {
                $users = collect($result->data->users)
                    ->map(function ($raw): ?array {
                        $u = is_object($raw) ? $raw : (object) $raw;
                        $id = trim((string) ($u->id ?? ''));
                        $username = trim((string) ($u->username ?? ''));
                        $rawEmail = trim((string) ($u->email ?? ''));
                        $email = str_contains($rawEmail, '@')
                            ? $rawEmail
                            : ($username !== '' ? "{$username}@del.ac.id" : $rawEmail);
                        $name = trim((string) ($u->name ?? $username));

                        if ($name === '' && $email === '') {
                            return null;
                        }

                        return [
                            'id' => $id !== '' ? $id : ($username !== '' ? $username : $email),
                            'sso_user_id' => $id !== '' ? $id : null,
                            'name' => $name !== '' ? $name : $email,
                            'email' => $email,
                            'username' => $username !== '' ? $username : null,
                            'nim' => trim((string) ($u->nim ?? '')) ?: null,
                            'alias' => trim((string) ($u->alias ?? '')) ?: null,
                        ];
                    })
                    ->filter()
                    ->values()
                    ->all();

                return response()->json([
                    'users' => $users,
                    'source' => 'sdi',
                ]);
            }

            return response()->json([
                'users' => $this->searchLocalDirectory($query, $limit),
                'source' => 'local',
                'warning' => 'API SDI tidak dapat dijangkau saat ini. Menampilkan pengguna dari database lokal.',
            ]);
        }

        return response()->json([
            'users' => $this->searchLocalDirectory($query, $limit),
            'source' => 'local',
            'warning' => 'Mode login demo tidak memiliki token SDI; menampilkan pengguna dari database lokal.',
        ]);
    }

    public function store(Request $request): JsonResponse
    {
        $this->authorizeMasterAdmin($request);

        $validated = $request->validate([
            'name' => 'required|string|max:150',
            'email' => 'required|string|max:150',
            'sso_user_id' => 'nullable|string|max:100',
            'username' => 'nullable|string|max:100',
            'nim' => 'nullable|string|max:32',
            'peran' => 'required|string|in:admin,pejabat,dekan,kaprodi,pegawai',
            'scope' => 'nullable|string|max:100',
            'akses' => 'required|string|in:admin,user',
            'jabatan' => 'required|string|max:150',
            'cakupan' => 'required|string|max:150',
            'term_start' => 'nullable|date',
            'term_end' => 'nullable|date|after_or_equal:term_start',
            'faculty_id' => 'nullable',
            'prodi_id' => 'nullable|uuid',
            'study_program_id' => 'nullable|integer',
            'cis_active' => 'nullable|boolean',
        ]);

        $aksesString = $validated['akses'] === 'admin' ? 'Kerjasama.Admin' : '';
        $identifier = trim($validated['email']);
        $username = trim((string) ($validated['username'] ?? '')) ?: $identifier;
        $ssoUserId = trim((string) ($validated['sso_user_id'] ?? '')) ?: null;
        $nim = trim((string) ($validated['nim'] ?? '')) ?: null;

        $existing = HakAksesModel::query()
            ->where(function ($q) use ($identifier, $username, $ssoUserId, $nim): void {
                $q->whereRaw('LOWER(email) = ?', [strtolower($identifier)])
                    ->orWhereRaw('LOWER(username) = ?', [strtolower($username)])
                    ->orWhereRaw('LOWER(nim) = ?', [strtolower($identifier)]);

                if ($ssoUserId !== null) {
                    $q->orWhere('sso_user_id', $ssoUserId);
                }
                if ($nim !== null) {
                    $q->orWhereRaw('LOWER(nim) = ?', [strtolower($nim)]);
                }
            })
            ->first();

        if ($existing && strcasecmp((string) ($existing->status ?? ''), 'Limited') !== 0) {
            return response()->json([
                'message' => 'Pengguna sudah terdaftar pada daftar hak akses.',
            ], 422);
        }

        if ($existing) {
            $userId = (string) $existing->id;
            $existing->update([
                'sso_user_id' => $ssoUserId ?: $existing->sso_user_id,
                'nim' => $nim ?: $existing->nim,
                'username' => $username ?: $existing->username,
                'name' => trim($validated['name']),
                'email' => $identifier,
                'akses' => $aksesString,
                'peran' => $validated['peran'],
                'scope' => $validated['scope'] ?? null,
                'position' => trim($validated['jabatan']),
                'cakupan' => trim($validated['cakupan']),
                'is_active' => true,
                'status' => 'Enrolled',
            ]);
            $record = $existing->fresh();
        } else {
            $userId = Str::uuid()->toString();
            $record = HakAksesModel::create([
                'id' => $userId,
                'sso_user_id' => $ssoUserId,
                'nim' => $nim,
                'username' => $username,
                'name' => trim($validated['name']),
                'email' => $identifier,
                'akses' => $aksesString,
                'peran' => $validated['peran'],
                'scope' => $validated['scope'] ?? null,
                'position' => trim($validated['jabatan']),
                'cakupan' => trim($validated['cakupan']),
                'is_active' => true,
                'status' => 'Enrolled',
                'is_master_admin' => false,
            ]);
        }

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
            'faculty_id' => 'nullable',
            'prodi_id' => 'nullable|uuid',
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
            'position' => trim($validated['jabatan']),
            'cakupan' => trim($validated['cakupan']),
        ]);

        $fresh = $record->fresh();
        $this->syncPdmUser($fresh, $validated);

        $auth = $request->attributes->get('auth');
        app(AuditLogService::class)->record(
            $auth->id ?? null,
            'ROLE_UPDATE',
            'users',
            (string) $fresh->id,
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

        $wasActive = (bool) ($record->is_active ?? true);
        $nextActive = ! $wasActive;
        $record->update([
            'is_active' => $nextActive,
            'status' => $nextActive ? 'Enrolled' : 'Unenrolled',
        ]);

        $fresh = $record->fresh();
        $this->syncPdmUser($fresh, []);

        $auth = $request->attributes->get('auth');
        app(AuditLogService::class)->record(
            $auth->id ?? null,
            $nextActive ? 'ENROLL' : 'UNENROLL',
            'users',
            (string) $fresh->id,
            ['status' => $wasActive ? 'Enrolled' : 'Unenrolled'],
            ['status' => $nextActive ? 'Enrolled' : 'Unenrolled'],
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
        $targetId = (string) $record->id;
        $oldSnapshot = $record->toFrontendArray();

        $record->delete();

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
        app(CrossModuleSyncService::class)->syncHakAkses($record, $validated);
    }

    /**
     * Pencarian fallback ke tabel `users` lokal saat sesi demo atau API SDI sedang tidak dapat dijangkau.
     *
     * @return array<int, array<string, ?string>>
     */
    private function searchLocalDirectory(string $query, int $limit): array
    {
        $builder = HakAksesModel::query()->orderBy('name');

        if ($query !== '') {
            $pattern = '%'.strtolower($query).'%';
            $builder->where(function ($q) use ($pattern): void {
                $q->whereRaw('LOWER(COALESCE(name, \'\')) LIKE ?', [$pattern])
                    ->orWhereRaw('LOWER(COALESCE(email, \'\')) LIKE ?', [$pattern])
                    ->orWhereRaw('LOWER(COALESCE(username, \'\')) LIKE ?', [$pattern])
                    ->orWhereRaw('LOWER(COALESCE(nim, \'\')) LIKE ?', [$pattern]);
            });
        }

        return $builder
            ->limit($limit)
            ->get(['id', 'sso_user_id', 'name', 'email', 'username', 'nim', 'position'])
            ->map(function (HakAksesModel $record): array {
                return [
                    'id' => (string) $record->id,
                    'sso_user_id' => $record->sso_user_id ? (string) $record->sso_user_id : null,
                    'name' => (string) ($record->name ?: ($record->username ?: $record->email ?: 'Pengguna')),
                    'email' => (string) ($record->email ?: ($record->username ?: '')),
                    'username' => $record->username ? (string) $record->username : null,
                    'nim' => $record->nim ? (string) $record->nim : null,
                    'alias' => $record->position ? (string) $record->position : null,
                ];
            })
            ->values()
            ->all();
    }

    /**
     * @return array<string, mixed>
     */
    private function enrichAccount(HakAksesModel $record): array
    {
        $arr = $record->toFrontendArray();
        if (Schema::hasTable('users') && Schema::hasColumn('users', 'term_start')) {
            $user = DB::table('users')
                ->where('id', $record->id)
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
