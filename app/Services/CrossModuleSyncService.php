<?php

namespace App\Services;

use App\Helper\ToolsHelper;
use App\Models\HakAksesModel;
use App\Models\ModulB\Pengguna;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

/**
 * Menyelaraskan identitas pengguna, peran, fakultas, dan program studi
 * antara tabel terpadu Modul A/C (`users`, `roles`, `faculties`, `prodi`)
 * dan tabel jembatan Modul B (`pengguna`, `fakultas`, `modul_b_prodi`).
 */
class CrossModuleSyncService
{
    /**
     * Pilihan "Cakupan Data" di menu Hak Akses (resources/js/mocks/akademik.js) -> kode/nama unit di database.
     * Nama tanpa awalan "S1"/"Fakultas" = bentuk dari API Kurikulum SDI.
     */
    private const PRODI_SCOPES = [
        'informatika' => ['S1-IF', 'S1 Informatika', 'Informatika'],
        'sistem-informasi' => ['S1-SI', 'S1 Sistem Informasi', 'Sistem Informasi'],
        'teknik-elektro' => ['S1-TE', 'S1 Teknik Elektro', 'Teknik Elektro'],
        'manajemen-rekayasa' => ['S1-MR', 'S1 Manajemen Rekayasa', 'Manajemen Rekayasa'],
        'teknik-metalurgi' => ['S1-TM', 'S1 Teknik Metalurgi', 'Teknik Metalurgi'],
        'teknologi-informasi' => ['D3-TI', 'D3 Teknologi Informasi', 'Teknologi Informasi'],
        'teknologi-komputer' => ['D3-TK', 'D3 Teknologi Komputer', 'Teknologi Komputer'],
        'trpl' => ['S-TRPL', 'Sarjana Terapan Teknologi Rekayasa Perangkat Lunak', 'Teknologi Rekayasa Perangkat Lunak'],
        'teknik-bioproses' => ['S1-TB', 'S1 Teknik Bioproses', 'Teknik Bioproses'],
        'bioteknologi' => ['S1-BT', 'S1 Bioteknologi', 'Bioteknologi'],
    ];

    private const FACULTY_SCOPES = [
        'fite' => ['FITE', 'Fakultas Informatika dan Teknik Elektro', 'Informatika dan Teknik Elektro'],
        'fti' => ['FTI', 'Fakultas Teknologi Industri', 'Teknologi Industri'],
        'fb' => ['FB', 'Fakultas Bioteknologi', 'Bioteknologi'],
        'fv' => ['VOKASI', 'FV', 'Fakultas Vokasi', 'Vokasi'],
    ];

    /**
     * Sinkronkan satu baris akun `users` (HakAksesModel) agar role_id, faculty_id, prodi_id,
     * serta tabel jembatan `pengguna` (Modul B) konsisten. Mengembalikan UUID `users.id`.
     *
     * @param  array<string, mixed>  $extra
     */
    public function syncHakAkses(HakAksesModel $record, array $extra = []): string
    {
        $userId = (string) $record->id;
        $isAdmin = ($record->akses === 'Kerjasama.Admin')
            || (bool) $record->is_master_admin
            || strtolower((string) $record->peran) === 'admin';

        $canonicalRole = $this->resolveCanonicalRoleName((string) $record->peran, $isAdmin);
        $roleId = $this->ensureRoleId($canonicalRole);
        [$facultyUuid, $prodiUuid] = $this->resolveAcademicScope($record, $extra);

        $updates = [];
        // Cakupan menu yang unitnya belum ada di database: lepas unit lama agar data unit lain tidak terbuka.
        $scopeKey = strtolower(trim((string) $record->scope));
        if ($facultyUuid === null && $prodiUuid === null && (isset(self::PRODI_SCOPES[$scopeKey]) || isset(self::FACULTY_SCOPES[$scopeKey]))) {
            $updates = array_filter(['faculty_id' => $record->faculty_id, 'prodi_id' => $record->prodi_id]);
            $updates = array_map(fn () => null, $updates);
        }
        if ($roleId !== null && Schema::hasColumn('users', 'role_id') && (int) $record->role_id !== $roleId) {
            $updates['role_id'] = $roleId;
        }
        if ($facultyUuid !== null && $record->faculty_id !== $facultyUuid && Schema::hasColumn('users', 'faculty_id')) {
            $updates['faculty_id'] = $facultyUuid;
        }
        if ($prodiUuid !== null && $record->prodi_id !== $prodiUuid && Schema::hasColumn('users', 'prodi_id')) {
            $updates['prodi_id'] = $prodiUuid;
        }
        if (array_key_exists('term_start', $extra) && $extra['term_start'] !== null) {
            $updates['term_start'] = $extra['term_start'];
        }
        if (array_key_exists('term_end', $extra)) {
            $updates['term_end'] = $extra['term_end'];
        }
        if (array_key_exists('cis_active', $extra)) {
            $updates['cis_active'] = (bool) $extra['cis_active'];
        }

        if ($updates !== []) {
            DB::table('users')->where('id', $userId)->update($updates);
            $record->fill($updates);
        }

        $finalFacultyUuid = $facultyUuid ?? ($record->faculty_id ? (string) $record->faculty_id : null);
        $finalProdiUuid = $prodiUuid ?? ($record->prodi_id ? (string) $record->prodi_id : null);

        if (Schema::hasTable('pengguna') && Schema::hasColumn('pengguna', 'user_id')) {
            $this->upsertPenggunaRow(
                $userId,
                (string) ($record->name ?: $record->username ?: $record->nim ?: 'Pengguna SDI'),
                $isAdmin,
                $record->position ? (string) $record->position : null,
                $finalFacultyUuid,
                $finalProdiUuid,
            );
        }

        return $userId;
    }

    /**
     * Sinkronkan identitas autentikasi eksternal ke users dan kembalikan
     * record hak akses canonical yang dipakai seluruh middleware.
     */
    public function syncExternalAuth(object $auth): ?HakAksesModel
    {
        if (
            ! Schema::hasTable('users')
            || ! Schema::hasColumns('users', ['nim', 'username', 'sso_user_id', 'is_active', 'is_master_admin'])
        ) {
            return null;
        }

        $rawUserId = isset($auth->id) ? (string) $auth->id : '';
        $userId = Str::isUuid($rawUserId) ? $rawUserId : null;
        $nim = ! empty($auth->nim) ? trim((string) $auth->nim) : null;
        $username = ! empty($auth->username) ? trim((string) $auth->username) : null;
        $name = ! empty($auth->name) ? trim((string) $auth->name) : ($username ?? $nim ?? 'Pengguna SDI');
        $email = ! empty($auth->email) ? trim((string) $auth->email) : null;

        if (! $userId && ! $nim && ! $username) {
            return null;
        }

        $record = $this->findExternalAccount($userId, $nim, $username, $email);

        if (! $record) {
            $roles = is_array($auth->roles ?? null) ? $auth->roles : [];
            $hasSdiAdmin = in_array('Admin', $roles, true) || in_array('Super.Admin', $roles, true);
            $newId = $userId ?: Str::uuid()->toString();
            $record = HakAksesModel::create([
                'id' => $newId,
                'sso_user_id' => $userId,
                'nim' => $nim,
                'username' => $username,
                'name' => $name,
                'email' => $email !== null ? $this->uniqueEmailForUser($newId, $email) : null,
                'akses' => $hasSdiAdmin ? 'Kerjasama.Admin' : '',
                'peran' => $hasSdiAdmin ? 'admin' : 'pegawai',
                'position' => $hasSdiAdmin ? 'Admin Kerja Sama' : 'Pengguna SDI',
                'cakupan' => $hasSdiAdmin ? 'Seluruh Institusi' : 'Struktur Organisasi (Read-Only)',
                'is_active' => true,
                'status' => $hasSdiAdmin ? 'Enrolled' : 'Limited',
                'is_master_admin' => false,
            ]);
        } else {
            // Akun dari menu Hak Akses menyimpan email sebagai username & sso_user_id sampai login SDI pertama.
            $updates = array_filter([
                'sso_user_id' => $userId && ! Str::isUuid((string) $record->sso_user_id) ? $userId : $record->sso_user_id,
                'nim' => $record->nim ?: $nim,
                'username' => $username && ! $this->takenByOther($record, 'username', $username) ? $username : $record->username,
                'name' => $name ?: $record->name,
                'email' => $email && ! $this->takenByOther($record, 'email', $email) ? $email : $record->email,
            ], fn ($v) => $v !== null && $v !== '');

            if ($updates !== []) {
                $record->update($updates);
            }
        }

        $record = $record->fresh();
        $syncedUserId = $this->syncHakAkses($record);
        $isActive = (bool) ($record->is_active ?? true) && strcasecmp((string) ($record->status ?? ''), 'Unenrolled') !== 0;
        $aksesList = $isActive
            ? array_values(array_filter(array_map('trim', explode(',', (string) $record->akses))))
            : [];

        if ($isActive && $record->is_master_admin && ! in_array('Kerjasama.Admin', $aksesList, true)) {
            $aksesList[] = 'Kerjasama.Admin';
        }

        $auth->id = $syncedUserId;
        $auth->hak_akses_id = $record->id;
        $auth->akses = $aksesList;
        $auth->is_master_admin = $isActive && (bool) $record->is_master_admin;
        $auth->peran = $record->peran;
        $auth->scope = $record->scope;
        $auth->is_active = $isActive;
        $auth->account_status = (string) ($record->status ?? ($isActive ? 'Enrolled' : 'Unenrolled'));

        $roles = $isActive && is_array($auth->roles ?? null) ? $auth->roles : [];
        if ($isActive && $auth->is_master_admin && ! in_array('Admin', $roles, true)) {
            $roles[] = 'Admin';
        }
        $auth->roles = $roles;
        $auth->limited_access = $isActive
            && ! $auth->is_master_admin
            && ! ToolsHelper::hasFullMenuAccess($roles, $aksesList)
            && strcasecmp((string) $record->status, 'Limited') === 0;

        return $record;
    }

    /**
     * Cari akun lokal milik pengguna SDI, dari kunci paling kuat: ID SDI, lalu NIM/username, lalu email.
     * Email dipakai untuk akun yang didaftarkan admin di menu Hak Akses sebelum pemiliknya pernah login.
     */
    private function findExternalAccount(?string $userId, ?string $nim, ?string $username, ?string $email): ?HakAksesModel
    {
        if ($userId) {
            $record = HakAksesModel::query()->where('id', $userId)->orWhere('sso_user_id', $userId)->first();
            if ($record) {
                return $record;
            }
        }

        $handles = array_values(array_unique(array_map('strtolower', array_filter([$nim, $username]))));
        if ($handles !== []) {
            $marks = implode(', ', array_fill(0, count($handles), '?'));
            $record = HakAksesModel::query()
                ->whereRaw("LOWER(nim) IN ({$marks})", $handles)
                ->orWhereRaw("LOWER(username) IN ({$marks})", $handles)
                ->orderByDesc('is_master_admin')
                ->first();
            if ($record) {
                return $record;
            }
        }

        if (! $email) {
            return null;
        }

        $record = HakAksesModel::query()->whereRaw('LOWER(email) = ?', [strtolower($email)])->first();

        // Akun yang sudah tertaut ke ID SDI lain tidak boleh diambil alih hanya karena emailnya sama.
        return $record && $userId && Str::isUuid((string) $record->sso_user_id) ? null : $record;
    }

    private function takenByOther(HakAksesModel $record, string $column, string $value): bool
    {
        return DB::table('users')
            ->whereRaw("LOWER({$column}) = ?", [strtolower($value)])
            ->where('id', '<>', $record->id)
            ->exists();
    }

    /**
     * Pastikan akun SSO/demo yang sudah berbentuk objek `$auth` memiliki baris di `users` & `pengguna`
     * bila ID-nya berupa UUID, tanpa menimpa data unit yang sudah ada.
     */
    public function ensureAuthUserSynced(object $auth): void
    {
        $userId = isset($auth->id) ? (string) $auth->id : '';
        if (! Str::isUuid($userId) || ! Schema::hasTable('users')) {
            return;
        }

        $roles = is_array($auth->roles ?? null) ? $auth->roles : [];
        $akses = is_array($auth->akses ?? null) ? $auth->akses : [];
        $isAdmin = ! empty($auth->is_master_admin)
            || in_array('Kerjasama.Admin', $akses, true)
            || in_array('Admin', $roles, true)
            || in_array('Super.Admin', $roles, true);

        $existingRow = DB::table('users')
            ->where('id', $userId)
            ->first(array_values(array_filter([
                'id',
                Schema::hasColumn('users', 'is_active') ? 'is_active' : null,
                Schema::hasColumn('users', 'status') ? 'status' : null,
            ])));

        if ($existingRow) {
            $rowActive = (bool) ($existingRow->is_active ?? true)
                && strcasecmp((string) ($existingRow->status ?? ''), 'Unenrolled') !== 0;
            $auth->is_active = $rowActive;
            $auth->limited_access = $rowActive
                && ! $isAdmin
                && strcasecmp((string) ($existingRow->status ?? ''), 'Limited') === 0;
        } else {
            $roleName = $this->inferRoleFromAuth($roles, $isAdmin);
            $roleId = $this->ensureRoleId($roleName);
            $identifier = trim((string) ($auth->username ?? $auth->nim ?? Str::substr($userId, 0, 8)));
            $rawEmail = trim((string) ($auth->email ?? ''));
            $email = $this->uniqueEmailForUser($userId, $rawEmail !== '' ? $rawEmail : "{$identifier}@ksdas.local");

            $row = [
                'id' => $userId,
                'email' => $email,
                'is_active' => true,
                'created_at' => now(),
            ];
            if (Schema::hasColumn('users', 'password_hash')) {
                $row['password_hash'] = '';
            }
            if ($roleId !== null && Schema::hasColumn('users', 'role_id')) {
                $row['role_id'] = $roleId;
            }
            if (Schema::hasColumn('users', 'name')) {
                $row['name'] = mb_substr(trim((string) ($auth->name ?? ($identifier ?: 'Pengguna'))), 0, 150);
            }
            if (Schema::hasColumn('users', 'sso_user_id') && $identifier !== '') {
                $ssoTaken = DB::table('users')->where('sso_user_id', $identifier)->exists();
                if (! $ssoTaken) {
                    $row['sso_user_id'] = mb_substr($identifier, 0, 64);
                }
            }
            if (Schema::hasColumn('users', 'status')) {
                $row['status'] = 'Enrolled';
            }
            if (Schema::hasColumn('users', 'cis_active')) {
                $row['cis_active'] = true;
            }
            if (Schema::hasColumn('users', 'theme_pref')) {
                $row['theme_pref'] = 'light';
            }

            DB::table('users')->insertOrIgnore($row);
        }

        if (Schema::hasTable('pengguna') && Schema::hasColumn('pengguna', 'user_id')) {
            $userRow = DB::table('users')->where('id', $userId)->first();
            if ($userRow) {
                $this->upsertPenggunaRow(
                    $userId,
                    trim((string) ($auth->name ?? ($userRow->name ?? 'Pengguna SDI'))) ?: 'Pengguna SDI',
                    $isAdmin,
                    isset($userRow->position) && $userRow->position !== '' ? (string) $userRow->position : null,
                    isset($userRow->faculty_id) && $userRow->faculty_id ? (string) $userRow->faculty_id : null,
                    isset($userRow->prodi_id) && $userRow->prodi_id ? (string) $userRow->prodi_id : null,
                );
            }
        }
    }

    /**
     * Sinkronkan tabel jembatan `pengguna` (Modul B) dari baris `users` (UUID).
     */
    public function upsertPenggunaRow(
        string $userUuid,
        string $nama,
        bool $isAdmin,
        ?string $jabatan = null,
        ?string $facultyUuid = null,
        ?string $prodiUuid = null,
    ): int {
        $fakultasIntId = null;
        if ($facultyUuid && Schema::hasTable('fakultas') && Schema::hasColumn('fakultas', 'faculty_uuid')) {
            $fakultasIntId = DB::table('fakultas')->where('faculty_uuid', $facultyUuid)->value('id');
        }

        $prodiIntId = null;
        if ($prodiUuid && Schema::hasTable('modul_b_prodi') && Schema::hasColumn('modul_b_prodi', 'prodi_uuid')) {
            $mbProdi = DB::table('modul_b_prodi')->where('prodi_uuid', $prodiUuid)->first(['id', 'fakultas_id']);
            if ($mbProdi) {
                $prodiIntId = (int) $mbProdi->id;
                $fakultasIntId ??= (int) $mbProdi->fakultas_id;
            }
        }

        $payload = [
            'nama' => mb_substr(trim($nama) ?: 'Pengguna SDI', 0, 150),
            'peran' => $isAdmin ? 'Admin' : 'Pengguna',
            'user_id' => $userUuid,
        ];

        if (Schema::hasColumn('pengguna', 'jabatan') && $jabatan !== null && $jabatan !== '') {
            $payload['jabatan'] = mb_substr(trim($jabatan), 0, 100);
        }
        if (Schema::hasColumn('pengguna', 'fakultas_id') && $fakultasIntId !== null) {
            $payload['fakultas_id'] = (int) $fakultasIntId;
        }
        if (Schema::hasColumn('pengguna', 'prodi_id') && $prodiIntId !== null) {
            $payload['prodi_id'] = (int) $prodiIntId;
        }

        $existing = Pengguna::query()->where('user_id', $userUuid)->first();
        if ($existing) {
            $existing->fill($payload);
            $existing->save();

            return (int) $existing->id;
        }

        $created = Pengguna::create($payload);

        return (int) $created->id;
    }

    /**
     * Sinkronkan `faculties` & `prodi` (UUID) ke `fakultas` dan `modul_b_prodi` (Modul B).
     */
    public function syncAcademicUnits(): void
    {
        if (! Schema::hasTable('faculties')) {
            return;
        }

        $faculties = DB::table('faculties')->get();

        if (Schema::hasTable('fakultas') && Schema::hasColumn('fakultas', 'faculty_uuid')) {
            foreach ($faculties as $fac) {
                $facUuid = (string) $fac->id;
                if (! Str::isUuid($facUuid)) {
                    continue;
                }
                $already = DB::table('fakultas')->where('faculty_uuid', $facUuid)->first();
                if ($already) {
                    continue;
                }
                $byName = DB::table('fakultas')->whereRaw('LOWER(nama) = ?', [strtolower((string) $fac->name)])->first();
                if ($byName) {
                    DB::table('fakultas')->where('id', $byName->id)->update(['faculty_uuid' => $facUuid]);
                    continue;
                }
                $abbr = isset($fac->abbreviation) && trim((string) $fac->abbreviation) !== ''
                    ? strtoupper(trim((string) $fac->abbreviation))
                    : strtoupper(Str::substr(preg_replace('/[^A-Za-z0-9]/', '', (string) $fac->name) ?: 'FAK', 0, 6));
                $kode = $this->uniqueCode('fakultas', 'kode', $abbr, 10);
                DB::table('fakultas')->insert([
                    'kode' => $kode,
                    'nama' => mb_substr((string) $fac->name, 0, 100),
                    'faculty_uuid' => $facUuid,
                ]);
            }
        }

        if (! Schema::hasTable('prodi')) {
            return;
        }

        if (
            Schema::hasTable('modul_b_prodi')
            && Schema::hasColumn('modul_b_prodi', 'prodi_uuid')
            && Schema::hasTable('fakultas')
            && Schema::hasColumn('fakultas', 'faculty_uuid')
        ) {
            foreach (DB::table('prodi')->get() as $p) {
                $prodiUuid = (string) $p->id;
                $facUuid = (string) $p->faculty_id;

                if (! Str::isUuid($prodiUuid) || ! Str::isUuid($facUuid)) {
                    continue;
                }

                $fakultasIntId = DB::table('fakultas')->where('faculty_uuid', $facUuid)->value('id');
                if (! $fakultasIntId) {
                    continue;
                }

                if (DB::table('modul_b_prodi')->where('prodi_uuid', $prodiUuid)->exists()) {
                    continue;
                }

                $byName = DB::table('modul_b_prodi')->whereRaw('LOWER(nama) = ?', [strtolower((string) $p->name)])->first();
                if ($byName) {
                    DB::table('modul_b_prodi')->where('id', $byName->id)->update(['prodi_uuid' => $prodiUuid]);
                    continue;
                }

                $baseCode = isset($p->kode) && trim((string) $p->kode) !== ''
                    ? strtoupper(trim((string) $p->kode))
                    : (isset($p->abbreviation) && trim((string) $p->abbreviation) !== ''
                        ? strtoupper(trim((string) $p->abbreviation))
                        : strtoupper(Str::substr(preg_replace('/[^A-Za-z0-9-]/', '', (string) $p->name) ?: 'PRD', 0, 8)));

                DB::table('modul_b_prodi')->insert([
                    'fakultas_id' => (int) $fakultasIntId,
                    'kode' => $this->uniqueCode('modul_b_prodi', 'kode', $baseCode, 10),
                    'nama' => mb_substr((string) $p->name, 0, 100),
                    'prodi_uuid' => $prodiUuid,
                ]);
            }
        }
    }


    private function resolveCanonicalRoleName(string $peran, bool $isAdmin): string
    {
        if ($isAdmin) {
            return 'admin';
        }

        return match (strtolower(trim($peran))) {
            'pejabat', 'wr' => 'wr',
            'dekan' => 'dekan',
            'kaprodi' => 'kaprodi',
            default => 'dosen',
        };
    }

    /**
     * @param  array<int, string>  $roles
     */
    private function inferRoleFromAuth(array $roles, bool $isAdmin): string
    {
        if ($isAdmin) {
            return 'admin';
        }

        $lower = array_map(fn ($r) => strtolower((string) $r), $roles);
        foreach (['dekan', 'kaprodi', 'wr', 'dosen'] as $candidate) {
            if (in_array($candidate, $lower, true)) {
                return $candidate;
            }
        }

        return 'dosen';
    }

    private function ensureRoleId(string $roleName): ?int
    {
        if (! Schema::hasTable('roles')) {
            return null;
        }

        $id = DB::table('roles')->whereRaw('LOWER(name) = ?', [strtolower($roleName)])->value('id');
        if ($id !== null) {
            return (int) $id;
        }

        return (int) DB::table('roles')->insertGetId(['name' => $roleName]);
    }

    /**
     * @param  array<string, mixed>  $extra
     * @return array{0: ?string, 1: ?string}
     */
    private function resolveAcademicScope(HakAksesModel $record, array $extra): array
    {
        $facultyUuid = null;
        $prodiUuid = null;

        if (! empty($extra['faculty_id']) && Schema::hasTable('faculties')) {
            $candidate = (string) $extra['faculty_id'];
            if (Str::isUuid($candidate) && DB::table('faculties')->where('id', $candidate)->exists()) {
                $facultyUuid = $candidate;
            }
        }

        if (! empty($extra['prodi_id']) && Schema::hasTable('prodi')) {
            $candidate = (string) $extra['prodi_id'];
            if (Str::isUuid($candidate)) {
                $pRow = DB::table('prodi')->where('id', $candidate)->first(['id', 'faculty_id']);
                if ($pRow) {
                    $prodiUuid = (string) $pRow->id;
                    $facultyUuid ??= (string) $pRow->faculty_id;
                }
            }
        }

        $scopeText = trim((string) ($record->scope ?: $record->cakupan ?: ''));
        $scopeKey = strtolower($scopeText);
        if ($prodiUuid === null && isset(self::PRODI_SCOPES[$scopeKey]) && Schema::hasTable('prodi')) {
            $unit = $this->findUnit('prodi', self::PRODI_SCOPES[$scopeKey], ['kode', 'name']);
            if ($unit) {
                $prodiUuid = (string) $unit->id;
                $facultyUuid ??= (string) $unit->faculty_id;
            }
        } elseif ($facultyUuid === null && isset(self::FACULTY_SCOPES[$scopeKey]) && Schema::hasTable('faculties')) {
            $unit = $this->findUnit('faculties', self::FACULTY_SCOPES[$scopeKey], ['abbreviation', 'name']);
            $facultyUuid = $unit ? (string) $unit->id : null;
        } elseif ($scopeText !== '' && strcasecmp($scopeText, 'Seluruh Institusi') !== 0 && strcasecmp($scopeText, 'Sesuai unit kerja') !== 0) {
            if ($prodiUuid === null && Schema::hasTable('prodi')) {
                $pQuery = DB::table('prodi')->whereRaw('LOWER(name) = ?', [strtolower($scopeText)]);
                if (Schema::hasColumn('prodi', 'kode')) {
                    $pQuery->orWhereRaw('LOWER(kode) = ?', [strtolower($scopeText)]);
                }
                if (Schema::hasColumn('prodi', 'abbreviation')) {
                    $pQuery->orWhereRaw('LOWER(abbreviation) = ?', [strtolower($scopeText)]);
                }
                $matchedProdi = $pQuery->first(['id', 'faculty_id', 'name']);
                if ($matchedProdi) {
                    $prodiUuid = (string) $matchedProdi->id;
                    $facultyUuid ??= (string) $matchedProdi->faculty_id;
                }
            }

            if ($facultyUuid === null && Schema::hasTable('faculties')) {
                $fQuery = DB::table('faculties')->whereRaw('LOWER(name) = ?', [strtolower($scopeText)]);
                if (Schema::hasColumn('faculties', 'abbreviation')) {
                    $fQuery->orWhereRaw('LOWER(abbreviation) = ?', [strtolower($scopeText)]);
                }
                $matchedFac = $fQuery->value('id');
                if ($matchedFac) {
                    $facultyUuid = (string) $matchedFac;
                }
            }

            if ($facultyUuid === null && Schema::hasTable('fakultas') && Schema::hasColumn('fakultas', 'faculty_uuid')) {
                $matchedFacUuid = DB::table('fakultas')
                    ->whereRaw('LOWER(kode) = ?', [strtolower($scopeText)])
                    ->orWhereRaw('LOWER(nama) = ?', [strtolower($scopeText)])
                    ->value('faculty_uuid');
                if ($matchedFacUuid) {
                    $facultyUuid = (string) $matchedFacUuid;
                }
            }
        }

        return [$facultyUuid, $prodiUuid];
    }

    /**
     * @param  list<string>  $candidates
     * @param  list<string>  $columns
     */
    private function findUnit(string $table, array $candidates, array $columns): ?object
    {
        $columns = array_filter($columns, fn (string $column) => Schema::hasColumn($table, $column));
        $names = array_map('strtolower', $candidates);
        $marks = implode(', ', array_fill(0, count($names), '?'));

        return DB::table($table)->where(function ($query) use ($columns, $names, $marks) {
            foreach ($columns as $column) {
                $query->orWhereRaw("LOWER({$column}) IN ({$marks})", $names);
            }
        })->first();
    }

    private function uniqueEmailForUser(string $userId, string $candidate): string
    {
        $clean = strtolower(trim($candidate));
        if ($clean === '' || ! str_contains($clean, '@')) {
            $clean = ($clean !== '' ? preg_replace('/\s+/', '.', $clean) : Str::substr($userId, 0, 8)).'@ksdas.local';
        }

        $taken = DB::table('users')
            ->whereRaw('LOWER(email) = ?', [$clean])
            ->where('id', '<>', $userId)
            ->exists();

        if (! $taken) {
            return $clean;
        }

        return Str::substr($userId, 0, 8).'.'.$clean;
    }

    private function uniqueCode(string $table, string $column, string $base, int $maxLength): string
    {
        $candidate = mb_substr($base !== '' ? $base : 'UNIT', 0, $maxLength);
        $suffix = 1;

        while (DB::table($table)->where($column, $candidate)->exists()) {
            $tag = (string) $suffix++;
            $candidate = mb_substr($base, 0, max(1, $maxLength - strlen($tag))).$tag;
        }

        return $candidate;
    }
}
