<?php

namespace App\Support;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

/** Tema tampilan (light/dark) yang tersimpan di akun pengguna. */
class ThemePreference
{
    public const SESSION_KEY = 'ksdas_theme_pref';

    private const THEMES = ['light', 'dark'];

    /** Tema akun, atau null bila belum login atau belum ada yang tersimpan. */
    public static function forUser(?object $auth): ?string
    {
        if (empty($auth->id)) {
            return null;
        }

        $theme = null;
        if (Str::isUuid($auth->id) && self::hasColumn()) {
            $theme = DB::table('users')->where('id', $auth->id)->value('theme_pref');
        }

        // Sesi hanya cadangan untuk akun yang tidak punya baris di `users`.
        $theme ??= session(self::SESSION_KEY);

        return in_array($theme, self::THEMES, true) ? $theme : null;
    }

    public static function save(?object $auth, string $theme): void
    {
        session([self::SESSION_KEY => $theme]);

        if (! empty($auth->id) && Str::isUuid($auth->id) && self::hasColumn()) {
            DB::table('users')->where('id', $auth->id)->update(['theme_pref' => $theme]);
        }
    }

    /** Dipanggil saat logout agar tema tidak terbawa ke akun berikutnya di sesi yang sama. */
    public static function forget(): void
    {
        session()->forget(self::SESSION_KEY);
    }

    private static function hasColumn(): bool
    {
        return Schema::hasColumn('users', 'theme_pref');
    }
}
