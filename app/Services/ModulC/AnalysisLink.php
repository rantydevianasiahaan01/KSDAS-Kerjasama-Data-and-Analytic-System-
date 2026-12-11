<?php

namespace App\Services\ModulC;

/**
 * Alamat "Lihat Detail" dari Beranda ke halaman Analisis (S5-01).
 *
 *   admin -> /admin/analisis, peran lain -> /analisis
 *   ?prodi[]=<uuid>  prodi yang langsung tercentang (drill-down)
 *
 * Halaman Analisis tetap menyaring prodi itu dengan ProdiScope (pengguna login),
 * jadi alamat yang diubah tangan tidak membuka data di luar hak pengguna.
 */
class AnalysisLink
{
    /**
     * @param  list<string>  $programIds
     */
    public function url(string $role, array $programIds = []): string
    {
        $route = $role === 'admin' ? 'admin.analysis' : 'user.analysis';

        return route($route, $programIds === [] ? [] : ['prodi' => $programIds], false);
    }
}
