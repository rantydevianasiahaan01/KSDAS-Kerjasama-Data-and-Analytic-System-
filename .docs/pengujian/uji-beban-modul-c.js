// Uji beban Modul C dengan k6.
// Jalankan: k6 run -e BASE_URL=http://127.0.0.1:8000 -e SESSION=<isi cookie kerjasama_session> .docs/pengujian/uji-beban-modul-c.js
import http from 'k6/http';
import { check, sleep } from 'k6';
import exec from 'k6/execution';

const BASE_URL = __ENV.BASE_URL || 'http://127.0.0.1:8000';
const params = {
    headers: { Cookie: `kerjasama_session=${__ENV.SESSION}` },
    redirects: 0, // 302 ke halaman login = sesi tidak valid, harus terhitung gagal
};

export const options = {
    scenarios: {
        halaman_analisis: {
            executor: 'constant-vus', exec: 'analisis', vus: 10, duration: '1m',
        },
        ekspor_excel: {
            executor: 'constant-vus', exec: 'ekspor', vus: 3, duration: '1m',
        },
    },
    thresholds: {
        'http_req_failed': ['rate<0.01'],
        'http_req_duration{scenario:halaman_analisis}': ['p(95)<2000'],
        'http_req_duration{scenario:ekspor_excel}': ['p(95)<10000'],
    },
};

// Cek sekali sebelum uji: hentikan bila server mati atau sesi tidak valid, agar hasil tidak menyesatkan.
export function setup() {
    if (!__ENV.SESSION) {
        exec.test.abort('SESSION kosong: isi -e SESSION=<nilai cookie kerjasama_session>.');
    }
    const res = http.get(`${BASE_URL}/admin/analisis`, params);
    if (res.status === 0) {
        exec.test.abort(`Server tidak bisa dihubungi di ${BASE_URL} (${res.error}). Jalankan php artisan serve dulu.`);
    }
    if (res.status !== 200) {
        exec.test.abort(`Status ${res.status} dari /admin/analisis: cookie sesi tidak valid/kedaluwarsa atau akun bukan admin. Login ulang dan salin cookie baru.`);
    }
}

export function analisis() {
    const res = http.get(`${BASE_URL}/admin/analisis`, params);
    check(res, { 'analisis 200': (r) => r.status === 200 });
    sleep(1);
}

export function ekspor() {
    const res = http.get(`${BASE_URL}/modul-c/ekspor/naskah`, params);
    check(res, {
        'ekspor 200': (r) => r.status === 200,
        'ekspor berupa xlsx': (r) => String(r.headers['Content-Type']).includes('spreadsheetml'),
    });
    sleep(2);
}
