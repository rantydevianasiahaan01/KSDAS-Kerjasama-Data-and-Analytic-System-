<?php

return [
    /*
     * Login dummy (tanpa SSO) untuk pengembangan frontend.
     * Aktif otomatis saat APP_ENV=local; set KSDAS_DEMO_LOGIN=false untuk mematikan.
     * JANGAN diaktifkan di production.
     */
    'demo_login' => (bool) env('KSDAS_DEMO_LOGIN', env('APP_ENV', 'production') === 'local'),

    /*
     * Akun dummy. `roles` mengikuti bentuk UserApi::getMe() sehingga
     * ToolsHelper::hasFullMenuAccess() menentukan admin/user seperti login asli.
     */
    'demo_accounts' => [
        'admin' => [
            'password' => 'admin123',
            'id' => '00000000-0000-0000-0000-00000000d001',
            'name' => 'Admin',
            'username' => 'admin',
            'roles' => ['Admin'],
        ],
        'user' => [
            'password' => 'user123',
            'id' => '00000000-0000-0000-0000-00000000d002',
            'name' => 'User',
            'username' => 'user',
            'roles' => [],
        ],
    ],
];
