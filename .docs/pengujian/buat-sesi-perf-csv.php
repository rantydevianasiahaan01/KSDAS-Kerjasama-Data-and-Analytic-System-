<?php

// Membuat 120 sesi Admin terpisah di tabel sessions + file CSV (session_cookie, vu_ip, csrf_token)
// untuk Postman Performance Testing (--data-file) agar 100+ VU tidak berebut row lock sesi
// dan masing-masing memiliki X-CSRF-TOKEN sendiri (bebas race condition 419).
// Jalankan: php -d xdebug.mode=off artisan tinker --execute="require '.docs/pengujian/buat-sesi-perf-csv.php';"
// Output CSV: storage/framework/sesi-120-user.csv (tidak masuk Git).

use Illuminate\Cookie\CookieValuePrefix;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

if (! app()->environment('local')) {
    throw new RuntimeException('Dihentikan: skrip ini hanya untuk lingkungan local.');
}
if (! config('ksdas.demo_login')) {
    throw new RuntimeException('Login demo tidak aktif (config ksdas.demo_login).');
}

$outFile = storage_path('framework/sesi-120-user.csv');
$fp = fopen($outFile, 'w');
fputcsv($fp, ['session_cookie', 'vu_ip', 'csrf_token'], ',', '"', '');

$cookieName = config('session.cookie');
$key = app('encrypter')->getKey();
$now = time();

$batch = [];
// Satu CSRF token acak per sesi uji untuk ke-120 sesi terpisah agar iterasi berulang di Postman
// tidak memicu 419 saat Cookie Jar & CSV berganti baris antar iterasi.
$runCsrf = Str::random(40);
$runOctet2 = random_int(1, 250);
$runOctet3 = random_int(1, 250);
for ($i = 1; $i <= 120; $i++) {
    $sid = Str::random(40);
    $csrf = $runCsrf;
    $payload = base64_encode(serialize([
        '_token' => $csrf,
        'ksdas_demo_user' => 'admin',
    ]));
    $ip = '10.' . $runOctet2 . '.' . $runOctet3 . '.' . (($i % 250) + 1);
    $batch[] = [
        'id' => $sid,
        'user_id' => null,
        'ip_address' => $ip,
        'user_agent' => 'PostmanPerformanceTest/1.0',
        'payload' => $payload,
        'last_activity' => $now,
    ];

    $cookieVal = rawurlencode(Crypt::encrypt(CookieValuePrefix::create($cookieName, $key) . $sid, false));
    fputcsv($fp, [$cookieVal, $ip, $csrf], ',', '"', '');
}

DB::table('sessions')->insert($batch);
fclose($fp);

echo "Selesai! 120 sesi + CSRF token tersimpan di: {$outFile}", PHP_EOL;
