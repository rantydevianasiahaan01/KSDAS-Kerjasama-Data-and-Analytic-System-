<?php

namespace App\Services\ModulC;

use App\Helper\ToolsHelper;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * Pengguna login untuk Modul C: satu-satunya sumber identitas (request attribute `auth`
 * dari CheckAuthMiddleware / grup check.auth). Menggantikan `?sebagai=` pratinjau Fase 1.
 *
 *   isAdmin       : Master Admin lokal atau ToolsHelper::hasFullMenuAccess (sama dengan menu admin)
 *   scopeUserId() : null HANYA untuk admin (tidak dibatasi); id login untuk non-admin, dibaca
 *                   ProdiScope/ModulCAccess dari tabel users (peran & prodi/fakultas);
 *                   '' untuk non-admin tanpa id, sehingga ProdiScope menolaknya (H7)
 *   routeRole()   : 'admin' | 'user' untuk ModulCAccess::role()
 *   usersId()     : id login hanya bila tercatat di tabel users (FK export_logs.user_id,
 *                   accreditation_reports.generated_by); selain itu null
 *   name          : nama/username login, untuk jejak di log bila akun tidak ada di tabel users (M9)
 *
 * Akun SSO dicatat ke tabel users saat login (CrossModuleSyncService, Modul A); yang tetap tidak ada di sana ditolak.
 */
final class LoginUser
{
    private function __construct(
        public readonly ?string $id,
        public readonly bool $isAdmin,
        public readonly ?string $name = null,
    ) {}

    public static function from(Request $request): self
    {
        $auth = $request->attributes->get('auth');
        if (! is_object($auth)) {
            return new self(null, false);
        }

        $id = isset($auth->id) && is_scalar($auth->id) && (string) $auth->id !== '' ? (string) $auth->id : null;
        $isAdmin = ! empty($auth->is_master_admin)
            || ToolsHelper::hasFullMenuAccess($auth->roles ?? [], $auth->akses ?? []);

        $name = null;
        foreach (['name', 'username', 'email'] as $field) {
            if (isset($auth->{$field}) && is_scalar($auth->{$field}) && trim((string) $auth->{$field}) !== '') {
                $name = trim((string) $auth->{$field});
                break;
            }
        }

        return new self($id, $isAdmin, $name);
    }

    /** Id untuk ProdiScope/ModulCAccess: admin tidak dibatasi (null). */
    public function scopeUserId(): ?string
    {
        return $this->isAdmin ? null : (string) $this->id;
    }

    public function routeRole(): string
    {
        return $this->isAdmin ? 'admin' : 'user';
    }

    /** Akun tercatat di tabel users tetapi sudah dinonaktifkan admin (masih bisa login SSO, H7). */
    public function isDeactivated(): bool
    {
        $id = $this->usersId();

        return $id !== null && ! DB::table('users')->where('id', $id)->value('is_active');
    }

    /** Id login yang ada di tabel users (untuk kolom FK ke users), selain itu null. */
    public function usersId(): ?string
    {
        if ($this->id === null || ! Str::isUuid($this->id)) {
            return null;
        }

        return DB::table('users')->where('id', $this->id)->exists() ? $this->id : null;
    }
}
