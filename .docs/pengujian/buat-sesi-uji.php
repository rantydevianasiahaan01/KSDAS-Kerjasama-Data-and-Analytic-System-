<?php

// Membuat sesi login demo admin untuk uji performa (tanpa login lewat browser) dan mencetak nilai cookie kerjasama_session.
// Jalankan (database uji performa): $env:DB_DATABASE="itdel_kerjasama_perf"; php artisan tinker --execute="require '.docs/pengujian/buat-sesi-uji.php';"
// Hanya berfungsi bila login demo aktif (APP_ENV=local atau KSDAS_DEMO_LOGIN=true).

use Illuminate\Cookie\CookieValuePrefix;
use Illuminate\Support\Facades\Crypt;

if (! str_ends_with(DB::connection()->getDatabaseName(), '_perf')) {
    throw new RuntimeException('Dihentikan: jalankan dengan DB_DATABASE=itdel_kerjasama_perf.');
}
if (! config('ksdas.demo_login')) {
    throw new RuntimeException('Login demo tidak aktif (config ksdas.demo_login).');
}

$session = app('session')->driver();
$session->start();
$session->put('ksdas_demo_user', 'admin');
$session->save();

$cookie = config('session.cookie');
$value = Crypt::encrypt(CookieValuePrefix::create($cookie, app('encrypter')->getKey()).$session->getId(), false);

echo rawurlencode($value), PHP_EOL;
