<?php

namespace App\Livewire\Auth;

use App\Helper\DemoAuthHelper;
use App\Helper\ToolsHelper;
use App\Helper\WithComponentNameHelper;
use App\Http\Api\UserApi;
use App\Models\HakAksesModel;
use App\Services\AuditLogService;
use App\Services\CrossModuleSyncService;
use App\Services\OidcService;
use Illuminate\Support\Facades\Schema;
use Livewire\Component;

class LoginLivewire extends Component
{
    use WithComponentNameHelper;

    public $globalErrorMessage = '';

    public $username = '';

    public $password = '';

    public function rendered()
    {
        ToolsHelper::setErrorMessage('');
    }

    public function mount()
    {
        $this->globalErrorMessage = ToolsHelper::getErrorMessage();

        if (session('ksdas_master_admin_id')) {
            return redirect()->route('app.beranda');
        }

        $authToken = ToolsHelper::getAuthToken();
        if (!empty($authToken)) {
            $this->setup($authToken);
        }
    }

    public function render()
    {
        $data = [
            'oidcEnabled' => OidcService::configured(),
        ];

        return view('features.auth.login-livewire', $data);
    }

    public function setup($authToken)
    {
        $resLoginInfo = UserApi::getLoginInfo($authToken);
        if ($resLoginInfo->status != 'success') {
            ToolsHelper::setAuthToken('');
            $this->dispatch('invalidAuthToken');
            return;
        }

        ToolsHelper::setAuthToken($authToken);

        $response = UserApi::getMe($authToken);
        if ($response->status != 'success') {
            ToolsHelper::setAuthToken('');
            $this->dispatch('invalidAuthToken');
            return;
        }

        return redirect()->route('app.beranda');
    }

    public function demoLogin(string $account)
    {
        $this->resetErrorBag();

        if (! DemoAuthHelper::login(strtolower(trim($account)))) {
            $this->addError('demo', 'Login akun demo dinonaktifkan atau akun tidak ditemukan.');
            return;
        }

        return redirect()->route('app.beranda');
    }

    public function submit()
    {
        $this->resetErrorBag();

        $this->validate([
            'username' => 'required|string|max:100',
            'password' => 'required|string',
        ]);

        if (DemoAuthHelper::attempt($this->username, $this->password)) {
            return redirect()->route('app.beranda');
        }

        if (! Schema::hasTable('users') || ! Schema::hasColumns('users', ['nim', 'username', 'is_active', 'is_master_admin'])) {
            $this->addError('username', 'Tabel akun belum dimigrasi.');
            return;
        }

        $key = strtolower(trim((string) $this->username));

        $record = HakAksesModel::query()
            ->where('is_master_admin', true)
            ->where('is_active', true)
            ->where(function ($q) use ($key) {
                $q->whereRaw('LOWER(nim) = ?', [$key])
                    ->orWhereRaw('LOWER(username) = ?', [$key]);
            })
            ->first();

        if (! $record || ! $record->verifyPassword((string) $this->password)) {
            $this->addError('username', 'NIM/username atau kata sandi Master Admin tidak valid.');
            return;
        }

        session()->regenerate();
        session(['ksdas_master_admin_id' => $record->id]);

        $syncedUserId = app(CrossModuleSyncService::class)->syncHakAkses($record);
        app(AuditLogService::class)->record(
            $syncedUserId,
            'LOGIN',
            'users',
            $syncedUserId,
            null,
            [
                'name' => $record->name ?: "Master Admin ({$record->nim})",
                'email' => $record->email ?: "{$record->nim}@del.ac.id",
            ],
            request()?->ip(),
        );

        return redirect()->route('app.beranda');
    }
}
