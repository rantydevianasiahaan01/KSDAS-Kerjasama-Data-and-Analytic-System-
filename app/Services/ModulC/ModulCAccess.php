<?php

namespace App\Services\ModulC;

use App\Services\AuditLogService;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * Hak akses fitur Modul C per peran (melengkapi ProdiScope yang mengatur batas prodi).
 *
 *   Capaian 6 indikator AMI (kartu, tren, drawer bukti, ekspor AMI) : admin, wr, dekan, kaprodi
 *   Laporan akreditasi Dikti (pratinjau, Excel, PDF)                : admin & kaprodi (AC US-2.14)
 *
 * Capaian AMI dibuka untuk semua peran yang dipakai (keputusan PM 14/12, menggantikan "admin saja" US-3.5):
 * Admin (WR3, Kabiro Kerja Sama, Staf Biro), Pejabat = 'wr' (Rektor, WR1, WR2), Dekan, dan Kaprodi.
 * Data tetap dibatasi ProdiScope. 'dosen' di tabel roles hanya nilai bawaan Modul A untuk akun tanpa jabatan,
 * bukan peran KSDAS, sehingga tidak didaftarkan; akun tanpa peran (SSO di luar tabel users) juga tetap ditolak.
 *
 * Peran pengguna login dari tabel users. Admin login dikirim tanpa id (LoginUser::scopeUserId),
 * sehingga dipakai peran route ('admin' untuk /admin/... dan admin login, selain itu bukan admin).
 * Bagian 2 (menunggu Modul A): peran Hak Akses (kaprodi/dekan + scope) dipetakan ke users.
 *
 * Kesepakatan dengan Modul A (07/12/2026), karena tabel users tidak menyimpan jabatan
 * dan memang tidak akan menyimpannya (di luar scope):
 *   - Admin Penuh (WR3, Kabiro, Staf Biro) SELALU dibuat dengan peran 'admin'.
 *   - WR1/WR2 dibuat dengan peran 'wr': user biasa dengan visibilitas setara rektor
 *     (semua prodi di ProdiScope), tetapi BUKAN admin.
 */
class ModulCAccess
{
    public const CAPAIAN_ROLES = ['admin', 'wr', 'dekan', 'kaprodi'];

    public const DIKTI_ROLES = ['admin', 'kaprodi'];

    public const CAPAIAN_MESSAGE = 'Capaian indikator AMI hanya dapat dilihat oleh Admin, Pejabat, Dekan, dan Kaprodi.';

    public const DIKTI_MESSAGE = 'Laporan Dikti hanya dapat dibuat oleh Admin atau Kaprodi.';

    public function role(?string $userId, string $routeRole): ?string
    {
        if (is_string($userId) && Str::isUuid($userId)) {
            $user = DB::table('users as u')->leftJoin('roles as r', 'r.id', '=', 'u.role_id')->where('u.id', $userId)->first(['r.name as role', 'u.is_active']);
            if ($user !== null && ! $user->is_active) {
                return null;   // akun dinonaktifkan tidak punya hak apa pun (H7)
            }
            if ($user?->role !== null) {
                return $user->role;
            }
        }

        return $routeRole === 'admin' ? 'admin' : null;
    }

    public function canViewCapaian(?string $userId, string $routeRole): bool
    {
        return in_array($this->role($userId, $routeRole), self::CAPAIAN_ROLES, true);
    }

    public function canGenerateDikti(?string $userId, string $routeRole): bool
    {
        return in_array($this->role($userId, $routeRole), self::DIKTI_ROLES, true);
    }

    /**
     * Catat percobaan akses yang ditolak karena peran ke audit_logs (H5).
     *
     * @param  string  $entityAffected  tabel data yang diminta: ami_results | accreditation_reports | benefits | evidence_files
     * @param  string  $action  aksi yang ditolak, mis. muat, bukti, ekspor
     * @param  mixed  $entityId  entitas dari browser; selain 'INSTITUSI' / UUID dicatat '-'
     */
    public function recordDenied(?string $userId, string $entityAffected, string $action, mixed $entityId = null): void
    {
        $known = is_string($entityId) && ($entityId === AmiService::INSTITUSI || Str::isUuid($entityId));

        app(AuditLogService::class)->record(
            $userId !== null && Str::isUuid($userId) ? $userId : null,
            'ACCESS_DENIED',
            $entityAffected,
            $known ? $entityId : '-',
            null,
            // user_id di audit_logs kosong bila akun tidak ada di tabel users, jadi id login dicatat juga di sini.
            ['action' => $action, 'status' => 403, 'login_id' => $userId],
            request()->ip(),
        );
    }
}
