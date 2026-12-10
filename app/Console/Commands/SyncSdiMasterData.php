<?php

namespace App\Console\Commands;

use App\Models\HakAksesModel;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

class SyncSdiMasterData extends Command
{
    protected $signature = 'ksdas:sync-sdi
                            {--token= : Bearer token dari API Users SDI (opsional, untuk sinkronisasi daftar pengguna)}
                            {--search= : Filter pencarian saat mengambil daftar pengguna dari API Users}';

    protected $description = 'Scrape data fakultas, prodi (API Kurikulum) dan pengguna (API Users) dari layanan SDI ke database KSDAS.';

    public function handle(): int
    {
        $kurikulumUrl = rtrim((string) config('sdi.api_kurikulum_url'), '/');
        $usersUrl = rtrim((string) config('sdi.api_users_url'), '/');

        if ($kurikulumUrl !== '') {
            $this->syncKurikulum($kurikulumUrl);
        } else {
            $this->warn('API_KURIKULUM_URL belum diatur.');
        }

        $token = (string) ($this->option('token') ?? '');
        if ($token !== '' && $usersUrl !== '') {
            $this->syncUsers($usersUrl, $token, (string) ($this->option('search') ?? ''));
        } elseif ($token === '') {
            $this->info('Lewati sinkronisasi API Users (gunakan --token=<bearer_token> bila ingin menarik daftar user SDI).');
        }

        return self::SUCCESS;
    }

    private function syncKurikulum(string $kurikulumUrl): void
    {
        $this->info("Mengambil data fakultas & prodi dari {$kurikulumUrl}/public/fakultas ...");

        $response = Http::acceptJson()->timeout(15)->get($kurikulumUrl.'/public/fakultas', [
            'with_prodi' => 'true',
        ]);

        if (! $response->successful()) {
            $this->error('Gagal mengambil data dari API Kurikulum: HTTP '.$response->status());

            return;
        }

        $faculties = $response->json('data', []);
        if (! is_array($faculties)) {
            $this->error('Format respons API Kurikulum tidak sesuai.');

            return;
        }

        $facultyCount = 0;
        $prodiCount = 0;
        $usesSdiFacultyId = Schema::hasColumn('faculties', 'sdi_faculty_id');
        $usesStudyPrograms = ! Schema::hasTable('prodi') && Schema::hasTable('study_programs');

        DB::transaction(function () use ($faculties, &$facultyCount, &$prodiCount, $usesSdiFacultyId, $usesStudyPrograms) {
            foreach ($faculties as $faculty) {
                $facultyId = $faculty['id'] ?? null;
                $facultyName = $faculty['nama'] ?? null;
                if (! $facultyId || ! $facultyName) {
                    continue;
                }

                if ($usesSdiFacultyId) {
                    DB::table('faculties')->updateOrInsert(
                        ['sdi_faculty_id' => $facultyId],
                        ['name' => $facultyName]
                    );
                    $localFacultyId = DB::table('faculties')
                        ->where('sdi_faculty_id', $facultyId)
                        ->value('id');
                } else {
                    DB::table('faculties')->updateOrInsert(
                        ['id' => $facultyId],
                        ['name' => $facultyName]
                    );
                    $localFacultyId = $facultyId;
                }
                $facultyCount++;

                foreach ($faculty['daftar_prodi'] ?? [] as $prodi) {
                    $prodiId = $prodi['id'] ?? null;
                    $prodiName = $prodi['nama'] ?? null;
                    if (! $prodiId || ! $prodiName) {
                        continue;
                    }

                    if ($usesStudyPrograms) {
                        DB::table('study_programs')->updateOrInsert(
                            ['sdi_prodi_id' => $prodiId],
                            [
                                'faculty_id' => $localFacultyId,
                                'name' => $prodiName,
                            ]
                        );
                    } else {
                        DB::table('prodi')->updateOrInsert(
                            ['id' => $prodiId],
                            [
                                'faculty_id' => $localFacultyId,
                                'name' => $prodiName,
                            ]
                        );
                    }
                    $prodiCount++;
                }
            }
        });

        $this->info("Sinkronisasi Kurikulum selesai: {$facultyCount} fakultas, {$prodiCount} prodi.");
    }

    private function syncUsers(string $usersUrl, string $token, string $search): void
    {
        $this->info("Mengambil data pengguna dari {$usersUrl}/users ...");

        $query = ['limit' => 200];
        if ($search !== '') {
            $query['search'] = $search;
        }

        $response = Http::withToken($token)->acceptJson()->timeout(20)->get($usersUrl.'/users', $query);

        if (! $response->successful()) {
            $this->error('Gagal mengambil data dari API Users: HTTP '.$response->status());

            return;
        }

        $users = $response->json('data.users', []);
        if (! is_array($users)) {
            $this->error('Format respons API Users tidak sesuai.');

            return;
        }

        $synced = 0;
        foreach ($users as $user) {
            $userId = $user['id'] ?? null;
            $username = $user['username'] ?? null;
            $name = $user['name'] ?? $username;
            $email = $user['email'] ?? null;
            $nim = $user['nim'] ?? null;
            $alias = $user['alias'] ?? 'Pengguna SDI';

            if (! $userId && ! $username && ! $nim) {
                continue;
            }

            $existing = HakAksesModel::query()
                ->when($userId, fn ($q) => $q->where('user_id', $userId))
                ->when($nim, fn ($q) => $q->orWhereRaw('LOWER(nim) = ?', [strtolower($nim)]))
                ->when($username, fn ($q) => $q->orWhereRaw('LOWER(username) = ?', [strtolower($username)]))
                ->first();

            if ($existing) {
                $existing->update(array_filter([
                    'user_id' => $existing->user_id ?: $userId,
                    'nim' => $existing->nim ?: $nim,
                    'username' => $username ?: $existing->username,
                    'name' => $name ?: $existing->name,
                    'email' => $email ?: $existing->email,
                ], fn ($v) => $v !== null && $v !== ''));
            } else {
                HakAksesModel::create([
                    'id' => Str::uuid()->toString(),
                    'user_id' => $userId,
                    'nim' => $nim,
                    'username' => $username,
                    'name' => $name ?: 'Pengguna SDI',
                    'email' => $email,
                    'akses' => '',
                    'peran' => strtolower((string) $alias) === 'dosen' ? 'pegawai' : 'pegawai',
                    'jabatan' => $alias ?: 'Pengguna SDI',
                    'cakupan' => 'Sesuai unit kerja',
                    'status' => 'active',
                    'is_master_admin' => false,
                ]);
            }

            $synced++;
        }

        $this->info("Sinkronisasi API Users selesai: {$synced} pengguna diproses ke m_hak_akses.");
    }
}
