<?php

namespace App\Http\Controllers;

use App\Helper\ApiHelper;
use App\Helper\DemoAuthHelper;
use App\Helper\ToolsHelper;
use App\Livewire\Auth\LoginLivewire;
use App\Livewire\Auth\LoginQrCodeLivewire;
use App\Livewire\Auth\RegisterLivewire;
use App\Livewire\Auth\TotpLivewire;
use App\Services\OidcService;
use App\Support\Oidc\OidcException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use App\Http\Api\UserApi;

class AuthController extends Controller
{
    public function loginRedirect($redirectToken)
    {
        $response = UserApi::postLoginRedirectVerify($redirectToken);
        if (! isset($response->data->token)) {
            return redirect()->route('auth.login');
        }

        ToolsHelper::setAuthToken($response->data->token);

        return redirect()->route('app.beranda');
    }


    public function register()
    {
         $data = [
            'title' => 'Register',
            'livewire' => RegisterLivewire::getComponentName()
        ];

        return view('pages.auth', $data);
    }

    public function login()
    {
        $data = [
            'title' => 'Masuk',
            'livewire' => LoginLivewire::getComponentName()
        ];

        return view('pages.auth-ksdas', $data);
    }

    public function loginQRCode()
    {
        $data = [
            'title' => 'Login QRCode',
            'livewire' => LoginQrCodeLivewire::getComponentName()
        ];

        return view('pages.auth', $data);
    }

    public function totp()
    {
        $data = [
            'title' => 'TOTP',
            'livewire' => TotpLivewire::getComponentName()
        ];

        return view('pages.auth', $data);
    }

    public function logout()
    {
        DemoAuthHelper::logout();

        $authToken = ToolsHelper::getAuthToken();
        if($authToken) {
            UserApi::postLogout($authToken);
        }
        ToolsHelper::setAuthToken('');
        return view('features.auth.logout-page');
    }

    // SSO Callback
    public function ssoCallback(Request $request)
    {
        $code = $request->query('code');
        if (!$code) {
            return redirect()->route('auth.login')->with('error', 'Kode otorisasi tidak ditemukan');
        }

        $urlToken = config('sdi.sso_token_url');
        $clientId = config('sdi.sso_client_id');
        $clientSecret = config('sdi.sso_client_secret');

        $data = [
            'client_id' => $clientId,
            'client_secret' => $clientSecret,
            'code' => $code,
        ];

        $response = ApiHelper::sendRequest($urlToken, 'POST', $data);

        if (!isset($response->access_token)) {
            ToolsHelper::setErrorMessage(isset($response->message) ? $response->message : 'Gagal mendapatkan token akses dari SSO');
            return redirect()->route('auth.login');
        }

        // Simpan token akses di sesi atau cookie
        ToolsHelper::setAuthToken($response->access_token);
        return redirect()->route('app.beranda');
    }

    // Login OIDC SDI: mulai (redirect ke authorize + PKCE)
    public function oidcLogin(OidcService $oidc)
    {
        if (! OidcService::configured()) {
            return $this->oidcFail('Login SDI belum dikonfigurasi. Hubungi pengelola aplikasi.');
        }

        try {
            return redirect()->away($oidc->begin());
        } catch (\Throwable $e) {
            Log::warning('OIDC begin gagal', ['error' => get_class($e)]);

            return $this->oidcFail('Layanan login SDI tidak dapat dihubungi. Silakan coba lagi.');
        }
    }

    // Login OIDC SDI: callback dari IdP
    public function oidcCallback(Request $request, OidcService $oidc)
    {
        try {
            $result = $oidc->complete($request->query());
        } catch (OidcException $e) {
            Log::warning('OIDC callback gagal', ['detail' => $e->detail]);

            return $this->oidcFail($e->getMessage());
        }

        // access_token terbukti diterima API Users: pastikan akunnya terbaca sebelum membuat sesi.
        $me = UserApi::getMe($result['access_token']);
        if (! isset($me->data->user->id)) {
            return $this->oidcFail('Data akun dari layanan pengguna SDI tidak dapat dibaca. Silakan coba lagi.');
        }

        $request->session()->regenerate(); // cegah session fixation
        ToolsHelper::setAuthToken($result['access_token']);

        return redirect()->route('app.beranda');
    }

    private function oidcFail(string $message)
    {
        ToolsHelper::setErrorMessage($message);

        return redirect()->route('auth.login');
    }
}
