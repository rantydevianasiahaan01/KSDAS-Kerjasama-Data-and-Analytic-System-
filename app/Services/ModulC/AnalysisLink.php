<?php

namespace App\Services\ModulC;

/**
 * Alamat "Lihat Detail" dari Beranda ke halaman Analisis (S5-01).
 *
 *   admin -> /admin/analisis, peran lain -> /analisis
 *   ?prodi[]=<uuid>  prodi yang langsung tercentang (drill-down)
 *   ?sebagai=<uuid>  user contoh pratinjau, dibawa agar batas peran tetap sama
 *
 * Halaman Analisis tetap menyaring prodi itu dengan ProdiScope, jadi alamat
 * yang diubah tangan tidak membuka data di luar hak pengguna.
 */
class AnalysisLink
{
    /**
     * @param  list<string>  $programIds
     */
    public function url(string $role, array $programIds = [], ?string $actingUserId = null): string
    {
        $route = $role === 'admin' ? 'preview.admin.analysis' : 'preview.user.analysis';
        $query = array_filter([
            'prodi' => $programIds,
            'sebagai' => $actingUserId,
        ], fn ($value) => $value !== null && $value !== []);

        return route($route, $query, false);
    }
}
