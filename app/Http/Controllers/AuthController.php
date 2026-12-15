<?php

namespace App\Http\Controllers;

use App\Helper\DemoAuthHelper;
use App\Helper\ToolsHelper;
use App\Http\Api\UserApi;
use App\Livewire\Auth\LoginLivewire;
use App\Services\AuditLogService;
use App\Services\CrossModuleSyncService;
use App\Services\OidcService;
use App\Support\Oidc\OidcException;
use App\Support\ThemePreference;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;

class AuthController extends Controller
{
    public function login()
    {
        $data = [
            'title' => 'Masuk',
            'livewire' => LoginLivewire::getComponentName()
        ];

        return view('pages.auth-ksdas', $data);
    }

    public function logout()
    {
        DemoAuthHelper::logout();
        ThemePreference::forget();

        $authToken = ToolsHelper::getAuthToken();
        if($authToken) {
            UserApi::postLogout($authToken);
        }
        ToolsHelper::setAuthToken('');
        return view('features.auth.logout-page');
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

        $record = app(CrossModuleSyncService::class)->syncExternalAuth($me->data->user);
        if ($record && (! (bool) ($record->is_active ?? true) || strcasecmp((string) ($record->status ?? ''), 'Unenrolled') === 0)) {
            UserApi::postLogout($result['access_token']);
            ToolsHelper::setAuthToken('');

            return $this->oidcFail('Akun Anda telah dinonaktifkan oleh Admin. Anda tidak dapat masuk ke dalam aplikasi.');
        }

        $request->session()->regenerate(); // cegah session fixation
        ToolsHelper::setAuthToken($result['access_token']);
        $this->recordLogin($me->data->user, $request->ip());

        return redirect()->route('app.beranda');
    }

    /** Catat LOGIN di riwayat. Kegagalan mencatat tidak boleh menggagalkan login. */
    private function recordLogin(object $user, ?string $ip): void
    {
        try {
            $record = app(CrossModuleSyncService::class)->syncExternalAuth($user);
            if ($record) {
                app(AuditLogService::class)->record($record->id, 'LOGIN', 'users', $record->id, null, [
                    'name' => $record->name,
                    'email' => $record->email,
                ], $ip);
            }
        } catch (\Throwable $e) {
            report($e);
        }
    }

    private function oidcFail(string $message)
    {
        ToolsHelper::setErrorMessage($message);

        return redirect()->route('auth.login');
    }
}
