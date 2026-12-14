<?php

namespace App\Services\ModulC;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * Batas data prodi menurut peran pengguna (drill-down per peran, S4-05/S5-01).
 * Dipakai chart & analisis AMI serta Laporan Dikti. Data MoU/PKS/IA tidak dibatasi
 * (terbuka untuk semua pengguna login).
 *
 *   admin, wr        : semua prodi                 -> allowed = null
 *                      (admin = Admin Penuh: WR3/Kabiro/Staf Biro; wr = WR1/WR2, visibilitas rektor)
 *   dekan            : prodi di fakultasnya        -> allowed = [uuid, ...]
 *   kaprodi, dosen   : prodinya sendiri            -> allowed = [uuid]
 *   belum terhubung ke prodi/fakultas              -> allowed = [] + message
 *
 * Id = pengguna login non-admin (LoginUser::scopeUserId); admin dikirim null.
 * Pengguna login yang belum tercatat di tabel users belum dibatasi (Bagian 2, menunggu Modul A).
 */
class ProdiScope
{
    public const NO_PRODI_MESSAGE = 'Akun kaprodi belum terhubung ke prodi.';

    private const MESSAGES = [
        'kaprodi' => self::NO_PRODI_MESSAGE,
        'dosen' => 'Akun dosen belum terhubung ke prodi.',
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
        if (! is_string($userId) || ! Str::isUuid($userId)) {
            return ['allowed' => null, 'message' => null];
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
            ->first(['r.name as role', 'u.prodi_id', 'u.faculty_id']);

        if ($user === null) {
            return ['allowed' => null, 'message' => null];
        }

        $allowed = match ($user->role) {
            'kaprodi', 'dosen' => $user->prodi_id !== null ? [$user->prodi_id] : [],
            'dekan' => $user->faculty_id !== null
                ? DB::table('prodi')->where('faculty_id', $user->faculty_id)->orderBy('name')->pluck('id')->all()
                : [],
            default => null,
        };

        $message = null;
        if ($allowed === []) {
            $message = $user->role === 'dekan' && $user->faculty_id !== null
                ? 'Belum ada prodi di fakultas Anda.'
                : self::MESSAGES[$user->role];
        }

        return ['allowed' => $allowed, 'message' => $message];
    }
}
