<?php

namespace Database\Seeders;

use App\Models\HakAksesModel;
use App\Services\CrossModuleSyncService;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

class MasterAdminSeeder extends Seeder
{
    public const MASTER_ADMIN_NIMS = [
        'ifs24039',
        'ifs24004',
        'ifs24036',
        'ifs24020',
        'ifs24044',
        'ifs24040',
        'ifs24010',
        'ifs24017',
        'ifs24009',
        'ifs24024',
        'ifs24046',
        'ifs24013',
        'ifs24051',
        'ifs24023',
        'ifs24053',
        'ifs24034',
        'ifs24021',
        'ifs24006',
        'ifs24026',
        'ifs24055',
    ];

    public function run(): void
    {
        $sync = app(CrossModuleSyncService::class);

        foreach (self::MASTER_ADMIN_NIMS as $nim) {
            $existing = HakAksesModel::whereRaw('LOWER(nim) = ?', [strtolower($nim)])->first();

            if ($existing) {
                $updates = [
                    'username' => $existing->username ?: $nim,
                    'sso_user_id' => $existing->sso_user_id ?: $nim,
                    'akses' => 'Kerjasama.Admin',
                    'peran' => 'admin',
                    'position' => 'Master Admin',
                    'cakupan' => 'Seluruh Institusi',
                    'is_active' => true,
                    'status' => 'Enrolled',
                    'is_master_admin' => true,
                ];
                if (empty($existing->password_hash)) {
                    $updates['password_hash'] = Hash::make('admin123');
                }
                $existing->update($updates);
                $sync->syncHakAkses($existing->fresh());
                continue;
            }

            $created = HakAksesModel::create([
                'id' => Str::uuid()->toString(),
                'nim' => $nim,
                'username' => $nim,
                'sso_user_id' => $nim,
                'name' => "Master Admin ({$nim})",
                'email' => "{$nim}@del.ac.id",
                'password_hash' => Hash::make('admin123'),
                'akses' => 'Kerjasama.Admin',
                'peran' => 'admin',
                'scope' => null,
                'position' => 'Master Admin',
                'cakupan' => 'Seluruh Institusi',
                'is_active' => true,
                'status' => 'Enrolled',
                'is_master_admin' => true,
            ]);

            $sync->syncHakAkses($created);
        }
    }
}
