<?php

namespace Tests\Feature\ModulC\Concerns;

use App\Http\Middleware\CheckAuthMiddleware;
use Illuminate\Support\Str;

/**
 * Login tiruan untuk tes halaman Modul C. Semua halaman berada di grup check.auth, jadi tanpa
 * login tes hanya mendapat 302 ke halaman login. Bentuk data login sama dengan attribute `auth`
 * dari CheckAuthMiddleware (id, roles, akses).
 *
 * Catatan: data yang tampil (prodi, naskah) masih ditentukan ?sebagai= sampai SSO dipakai;
 * login di sini hanya membuka pintu halaman (admin untuk /admin/*, siapa saja untuk halaman user).
 */
trait LoginUji
{
    /** Pasang middleware tiruan lalu login sebagai $userId; null = belum login. */
    protected function loginUji(?string $userId, array $roles = [], array $akses = []): void
    {
        $this->app->instance(CheckAuthMiddleware::class, new FakeCheckAuthMiddleware);
        FakeCheckAuthMiddleware::$auth = $userId === null ? null : (object) ['id' => $userId, 'roles' => $roles, 'akses' => $akses];
    }

    /** Admin menurut Modul A (ToolsHelper::hasFullMenuAccess): boleh membuka halaman /admin/*. */
    protected function loginAdminUji(): void
    {
        $this->loginUji((string) Str::uuid(), ['Admin']);
    }

    /** Pengguna biasa (bukan admin): hanya halaman user. */
    protected function loginUserUji(): void
    {
        $this->loginUji((string) Str::uuid(), ['Dosen']);
    }
}
