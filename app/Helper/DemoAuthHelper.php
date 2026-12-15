<?php

namespace App\Helper;

/**
 * Login dummy untuk pengembangan (config/ksdas.php). Sesi demo disimpan terpisah
 * dari auth_token SSO agar alur login asli tidak tersentuh.
 */
class DemoAuthHelper
{
    private const SESSION_KEY = 'ksdas_demo_user';

    public static function enabled(): bool
    {
        return (bool) config('ksdas.demo_login');
    }

    /** Akun demo bila username & password cocok, selain itu null. */
    public static function attempt(?string $username, ?string $password): ?string
    {
        if (! self::enabled()) {
            return null;
        }

        $key = strtolower(trim((string) $username));
        $account = config("ksdas.demo_accounts.{$key}");
        if (! $account || ! hash_equals((string) $account['password'], (string) $password)) {
            return null;
        }

        self::login($key);

        return $key;
    }

    public static function login(string $key): bool
    {
        if (! self::enabled() || ! config("ksdas.demo_accounts.{$key}")) {
            return false;
        }

        session()->regenerate();
        session([self::SESSION_KEY => $key]);

        return true;
    }

    public static function logout(): void
    {
        session()->forget(self::SESSION_KEY);
    }

    /** Objek auth berbentuk sama dengan UserApi::getMe()->data->user, atau null. */
    public static function user(): ?object
    {
        if (! self::enabled()) {
            return null;
        }

        $key = session(self::SESSION_KEY);
        $account = $key ? config("ksdas.demo_accounts.{$key}") : null;
        if (! $account) {
            return null;
        }

        return (object) [
            'id' => $account['id'],
            'name' => $account['name'],
            'username' => $account['username'],
            'roles' => $account['roles'],
            'akses' => [],
            'photo' => '/assets/images/profile/M.avif',
            'is_demo' => true,
        ];
    }

    /** @return array<int, array{username: string, password: string, label: string}> */
    public static function accounts(): array
    {
        if (! self::enabled()) {
            return [];
        }

        return collect(config('ksdas.demo_accounts'))
            ->map(fn ($account, $username) => [
                'username' => $username,
                'password' => $account['password'],
                'label' => ToolsHelper::hasFullMenuAccess($account['roles']) ? 'Admin' : 'User',
            ])
            ->values()
            ->all();
    }
}
