<?php

namespace App\Services\ModulC;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * Batas data prodi menurut peran pengguna, dipakai halaman Analisis, dasbor
 * Beranda, dan ekspor Excel agar aturannya sama di semua tempat.
 *
 *   null    = tidak dibatasi (admin, rektor, dekan, ...)
 *   [uuid]  = kaprodi: hanya prodinya sendiri
 *   []      = kaprodi yang belum terhubung ke prodi: tidak boleh melihat data
 *
 * Fase 1 pengguna berasal dari user contoh (?sebagai=); saat SSO dipakai,
 * cukup kirim id pengguna login.
 */
class ProdiScope
{
    public const NO_PRODI_MESSAGE = 'Akun kaprodi belum terhubung ke prodi.';

    /**
     * @return list<string>|null
     */
    public function allowedProgramIds(?string $userId): ?array
    {
        if (! is_string($userId) || ! Str::isUuid($userId)) {
            return null;
        }

        $user = DB::table('users as u')
            ->leftJoin('roles as r', 'r.id', '=', 'u.role_id')
            ->where('u.id', $userId)
            ->first(['r.name as role', 'u.prodi_id']);

        if ($user === null || $user->role !== 'kaprodi') {
            return null;
        }

        return $user->prodi_id !== null ? [$user->prodi_id] : [];
    }
}
