<?php

namespace App\Livewire;

use App\Helper\ToolsHelper;
use App\Helper\WithComponentNameHelper;
use App\Http\Middleware\CheckAuthMiddleware;
use App\Services\ModuleADashboardService;
use Livewire\Component;

/**
 * Pembungkus Livewire untuk halaman React.
 *
 * Livewire merender titik mount (wire:ignore), lalu resources/js/bridge/mount.jsx
 * me-mount halaman React yang terdaftar dengan nama reactPage().
 */
abstract class ReactPageLivewire extends Component
{
    use WithComponentNameHelper;

    /**
     * Data pengguna terautentikasi dari CheckAuthMiddleware, disimpan di properti
     * Livewire agar tetap tersedia saat komponen melakukan re-render via AJAX.
     *
     * @var array<string, mixed>
     */
    public array $authUser = [];

    public function mount(): void
    {
        $req = request();
        $auth = $req->attributes->get('auth');
        if (! $auth && $req->hasSession()) {
            $auth = app(CheckAuthMiddleware::class)->resolveSessionAuth();
            if ($auth) {
                $req->attributes->set('auth', $auth);
            }
        }
        if ($auth) {
            $isAdmin = ToolsHelper::hasFullMenuAccess($auth->roles ?? [], $auth->akses ?? []);

            $this->authUser = [
                'id' => $auth->id ?? null,
                'name' => $auth->name ?? ($auth->username ?? 'Pengguna'),
                'username' => $auth->username ?? null,
                'role' => $isAdmin ? 'admin' : 'user',
                'isMasterAdmin' => (bool) ($auth->is_master_admin ?? false),
                'limitedAccess' => (bool) ($auth->limited_access ?? false),
            ];
        }
    }

    /** Kunci halaman di resources/js/bridge/pages.js. */
    abstract protected function reactPage(): string;

    /**
     * Props untuk halaman React. Data backend dikirim di sini dan menimpa mock per kunci.
     *
     * @return array<string, mixed>
     */
    protected function reactProps(): array
    {
        return [];
    }

    public function render()
    {
        $props = $this->reactProps();

        if ($this->authUser !== []) {
            $userId = (string) ($this->authUser['id'] ?? '');
            if (! isset($props['layout'])) {
                $user = $this->authUser;
                if (isset($props['role']) && is_string($props['role']) && in_array($props['role'], ['admin', 'user'], true)) {
                    $user['role'] = $props['role'];
                }
                $props['layout'] = [
                    'user' => $user,
                    'notifications' => $userId !== '' ? app(ModuleADashboardService::class)->notificationsForUser($userId) : [],
                ];
            } else {
                if (isset($props['layout']['user']) && is_array($props['layout']['user']) && ! array_key_exists('isMasterAdmin', $props['layout']['user'])) {
                    $props['layout']['user']['isMasterAdmin'] = (bool) ($this->authUser['isMasterAdmin'] ?? false);
                }
                if (! array_key_exists('notifications', $props['layout'])) {
                    $props['layout']['notifications'] = $userId !== '' ? app(ModuleADashboardService::class)->notificationsForUser($userId) : [];
                }
            }
        }

        return view('components.react-page', [
            'page' => $this->reactPage(),
            'props' => $props,
        ]);
    }
}
