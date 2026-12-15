<?php

namespace App\Services\ModulC;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * Batas data prodi menurut peran pengguna (drill-down per peran, S4-05/S5-01).
 * Dipakai halaman Analisis, dasbor Beranda, chart AMI, ekspor Excel, dan unduhan laporan
 * Bukti Manfaat agar aturannya sama di semua tempat.
 *
 *   admin, wr        : semua prodi                 -> allowed = null
 *                      (admin = Admin Penuh: WR3/Kabiro/Staf Biro; wr = Pejabat: Rektor, WR1, WR2)
 *   dekan            : prodi di fakultasnya        -> allowed = [uuid, ...]
 *   kaprodi          : prodinya sendiri            -> allowed = [uuid]
 *   belum terhubung ke prodi/fakultas              -> allowed = [] + message
 *   tidak dikenal (H7): tidak ada di tabel users,
 *   peran kosong/tak dikenal, id bukan UUID        -> allowed = [] + UNKNOWN_MESSAGE
 *                      ('dosen' termasuk di sini: nilai bawaan Modul A untuk akun tanpa jabatan, bukan peran KSDAS)
 *   akun dinonaktifkan (users.is_active = false)   -> allowed = [] + INACTIVE_MESSAGE, apa pun perannya. Akun itu
 *                                                     masih bisa login SSO; Modul A hanya mengosongkan roles & akses.
 *
 * Hanya id null yang berarti "tidak dibatasi": dikirim untuk admin (LoginUser::scopeUserId, halaman /admin).
 * Non-admin tanpa id dikirim sebagai '' sehingga ikut ditolak.
 */
class ProdiScope
{
    public const NO_PRODI_MESSAGE = 'Akun kaprodi belum terhubung ke prodi.';

    public const UNKNOWN_MESSAGE = 'Akun Anda belum memiliki peran untuk melihat data ini. Hubungi admin.';

    public const INACTIVE_MESSAGE = 'Akun Anda sudah dinonaktifkan. Hubungi admin.';

    private const MESSAGES = [
        'kaprodi' => self::NO_PRODI_MESSAGE,
        'dekan' => 'Akun dekan belum terhubung ke fakultas.',
    ];

    /** @var array<string, array{allowed: list<string>|null, message: ?string}> */
    private array $cache = [];

    /**
     * @return list<string>|null
     */
    public function allowedProgramIds(?string $userId): ?array
    {
        return $this->resolve($userId)['allowed'];
    }

    /** Pesan bila pengguna tidak boleh melihat data apa pun, selain itu null. */
    public function message(?string $userId): ?string
    {
        return $this->resolve($userId)['message'];
    }

    /**
     * Apakah pengguna boleh mengambil dokumen milik satu naskah. Prodi naskah dibaca dari naskah_prodi, sama dengan
     * halaman Analisis; naskah tanpa prodi hanya untuk pengguna yang tidak dibatasi.
     */
    public function allowsNaskah(?string $userId, int $naskahId): bool
    {
        $allowed = $this->allowedProgramIds($userId);

        return $allowed === null
            || ($allowed !== [] && DB::table('naskah_prodi')->where('naskah_id', $naskahId)->whereIn('prodi_id', $allowed)->exists());
    }

    /**
     * Pilihan prodi dari browser dipersempit ke yang diizinkan. Bila tidak ada
     * yang tersisa (atau tidak memilih), dipakai semua prodi yang diizinkan.
     *
     * @param  list<string>  $requested
     * @param  list<string>|null  $allowed
     * @return list<string>
     */
    public function narrow(array $requested, ?array $allowed): array
    {
        if ($allowed === null) {
            return array_values(array_unique($requested));
        }

        $kept = array_values(array_intersect(array_unique($requested), $allowed));

        return $kept !== [] ? $kept : $allowed;
    }

    /**
     * @return array{allowed: list<string>|null, message: ?string}
     */
    private function resolve(?string $userId): array
    {
        if ($userId === null) {
            return ['allowed' => null, 'message' => null];
        }
        if (! Str::isUuid($userId)) {
            return ['allowed' => [], 'message' => self::UNKNOWN_MESSAGE];
        }

        return $this->cache[$userId] ??= $this->lookup($userId);
    }

    /**
     * @return array{allowed: list<string>|null, message: ?string}
     */
    private function lookup(string $userId): array
    {
        $user = DB::table('users as u')
            ->leftJoin('roles as r', 'r.id', '=', 'u.role_id')
            ->where('u.id', $userId)
            ->first(['r.name as role', 'u.prodi_id', 'u.faculty_id', 'u.is_active']);

        if ($user !== null && ! $user->is_active) {
            return ['allowed' => [], 'message' => self::INACTIVE_MESSAGE];
        }

        $allowed = match ($user?->role) {
            'admin', 'wr' => null,
            'kaprodi' => $user->prodi_id !== null ? [$user->prodi_id] : [],
            'dekan' => $user->faculty_id !== null
                ? DB::table('prodi')->where('faculty_id', $user->faculty_id)->orderBy('name')->pluck('id')->all()
                : [],
            default => [],
        };

        $message = null;
        if ($allowed === []) {
            $message = $user?->role === 'dekan' && $user->faculty_id !== null
                ? 'Belum ada prodi di fakultas Anda.'
                : self::MESSAGES[$user->role ?? ''] ?? self::UNKNOWN_MESSAGE;
        }

        return ['allowed' => $allowed, 'message' => $message];
    }
}
