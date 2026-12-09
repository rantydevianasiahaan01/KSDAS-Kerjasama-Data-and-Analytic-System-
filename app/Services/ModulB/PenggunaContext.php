<?php

namespace App\Services\ModulB;

use App\Models\ModulB\Pengguna;
use Illuminate\Http\Request;

class PenggunaContext
{
    /**
     * Mengambil ID pengguna aktif untuk kolom dibuat_oleh / pengguna_id.
     * Urutan prioritas:
     * 1. User terautentikasi (ketika Modul A sudah terintegrasi)
     * 2. Header X-Pengguna-Id atau input dibuat_oleh / pengguna_id
     * 3. Pengguna stub pertama di tabel `pengguna` (fallback development/testing)
     */
    public function resolveId(Request $request): int
    {
        $authUser = $request->user();
        if ($authUser && isset($authUser->id) && Pengguna::whereKey($authUser->id)->exists()) {
            return (int) $authUser->id;
        }

        $candidate = $request->header('X-Pengguna-Id')
            ?? $request->input('dibuat_oleh')
            ?? $request->input('pengguna_id');

        if ($candidate !== null && is_numeric($candidate)) {
            $id = (int) $candidate;
            if (Pengguna::whereKey($id)->exists()) {
                return $id;
            }
        }

        $default = Pengguna::query()->orderBy('id')->first();
        if ($default) {
            return (int) $default->id;
        }

        $created = Pengguna::create([
            'nama' => 'Admin Kerjasama IT Del',
            'peran' => 'Admin',
        ]);

        return (int) $created->id;
    }
}
