<?php

namespace Database\Seeders;

use App\Models\HakAksesModel;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

class MasterAdminSeeder extends Seeder
{
    public const MASTER_ADMIN_NIMS = [
        '11S24039',
        '11S24004',
        '11S24036',
        '11S24020',
        '11S24044',
        '11S24040',
        '11S24010',
        '11S24017',
        '11S24009',
        '11S24024',
        '11S24046',
        '11S24013',
        '11S24051',
        '11S24023',
        '11S24053',
        '11S24055',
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
