<?php

// Membuat sesi login demo admin untuk pengujian Postman lokal (database itdel_kerjasama)
// dan mencetak nilai cookie kerjasama_session yang siap ditempel ke environment "KSDAS Local".
// Jalankan: php artisan tinker --execute="require '.docs/pengujian/buat-sesi-postman.php';"
// Hanya berfungsi bila APP_ENV=local dan login demo aktif (config ksdas.demo_login).

use Illuminate\Cookie\CookieValuePrefix;
use Illuminate\Support\Facades\Crypt;

if (! app()->environment('local')) {
    throw new RuntimeException('Dihentikan: skrip ini hanya untuk lingkungan local.');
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
