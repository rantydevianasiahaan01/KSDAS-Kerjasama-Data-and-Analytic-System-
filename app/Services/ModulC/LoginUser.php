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
 *   scopeUserId() : null untuk admin (tidak dibatasi); id login untuk non-admin, dibaca
 *                   ProdiScope/ModulCAccess dari tabel users (peran & prodi/fakultas)
 *   routeRole()   : 'admin' | 'user' untuk ModulCAccess::role()
 *   usersId()     : id login hanya bila tercatat di tabel users (FK export_logs.user_id,
 *                   accreditation_reports.generated_by); selain itu null
 *
 * Bagian 2 (menunggu Modul A): peran & scope Hak Akses dipetakan ke prodi/fakultas, sehingga
 * Kaprodi/Dekan dari SSO yang belum ada di tabel users ikut dibatasi.
 */
final class LoginUser
{
    private function __construct(
        public readonly ?string $id,
        public readonly bool $isAdmin,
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

        return new self($id, $isAdmin);
    }

    /** Id untuk ProdiScope/ModulCAccess: admin tidak dibatasi (null). */
    public function scopeUserId(): ?string
    {
        return $this->isAdmin ? null : $this->id;
    }

    public function routeRole(): string
    {
        return $this->isAdmin ? 'admin' : 'user';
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
