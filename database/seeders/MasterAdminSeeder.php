<?php

namespace Database\Seeders;

use App\Models\HakAksesModel;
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
        foreach (self::MASTER_ADMIN_NIMS as $nim) {
            $existing = HakAksesModel::where('nim', $nim)->first();

            if ($existing) {
                $updates = [
                    'username' => $existing->username ?: $nim,
                    'akses' => 'Kerjasama.Admin',
                    'peran' => 'admin',
                    'jabatan' => 'Master Admin',
                    'cakupan' => 'Seluruh Institusi',
                    'status' => 'active',
                    'is_master_admin' => true,
                ];
                if (empty($existing->password)) {
                    $updates['password'] = Hash::make('admin123');
                }
                $existing->update($updates);
                continue;
            }

            HakAksesModel::create([
                'id' => Str::uuid()->toString(),
                'user_id' => null,
                'nim' => $nim,
                'username' => $nim,
                'name' => "Master Admin ({$nim})",
                'email' => null,
                'password' => Hash::make('admin123'),
                'akses' => 'Kerjasama.Admin',
                'peran' => 'admin',
                'scope' => null,
                'jabatan' => 'Master Admin',
                'cakupan' => 'Seluruh Institusi',
                'status' => 'active',
                'is_master_admin' => true,
            ]);
        }
    }
}
