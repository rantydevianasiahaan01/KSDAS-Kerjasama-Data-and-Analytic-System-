<?php

namespace App\Livewire\Auth;

use App\Helper\DemoAuthHelper;
use App\Helper\ToolsHelper;
use App\Helper\WithComponentNameHelper;
use App\Http\Api\UserApi;
use App\Services\OidcService;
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

        $authToken = ToolsHelper::getAuthToken();
        if (!empty($authToken)) {
            $this->setup($authToken);
        }
    }

    public function render()
    {
        $data = [
            'oidcEnabled' => OidcService::configured(),
            'demoEnabled' => DemoAuthHelper::enabled(),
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

    /** Form username/password hanya untuk akun demo; akun lain masuk lewat SDI. */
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

        $this->addError('username', 'Username atau kata sandi akun demo tidak valid. Akun lain masuk lewat tombol "Masuk dengan akun SDI".');
    }
}
