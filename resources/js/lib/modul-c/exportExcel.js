import { ALL } from './analytics';

/** Nama file cadangan bila server tidak mengirim nama di header Content-Disposition. */
const FALLBACK_NAME = 'analisis-kerjasama.xlsx';

const SESSION_EXPIRED = 'Sesi login berakhir. Muat ulang halaman lalu masuk kembali.';

const csrfToken = () => document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') ?? '';

/**
 * Alamat ekspor Excel naskah sesuai filter aktif (BE: GET /modul-c/ekspor/naskah, S4-04 + TA/status S4-05).
 * `prodi[]` = UUID prodi terpilih; `tahun_akademik` = id TA; jenis/tahun/status "Semua" & TA kosong tidak dikirim (= tanpa filter).
 */
export function buildExportUrl(baseUrl, { programIds, type, year, status = ALL, academicYear = null }) {
    const params = new URLSearchParams();
    programIds.forEach((id) => params.append('prodi[]', id));
    if (type !== ALL) params.set('jenis', type);
    if (year !== ALL) params.set('tahun', year);
    if (academicYear) params.set('tahun_akademik', String(academicYear.id));
    if (status !== ALL) params.set('status', status);

    const query = params.toString();
    return query ? `${baseUrl}?${query}` : baseUrl;
}

/**
 * Isi permintaan ekspor Excel dari daftar MoU/PKS/IA (audit N14). `id` berisi naskah yang sedang tampil (`item.dbId`),
 * jadi pencarian, tab status, dan semua filter daftar ikut. Ekspor dengan `id` mengikuti daftar: terbuka untuk
 * semua pengguna login dan tidak dipersempit ke prodi (keputusan PM 14/12); Draft tidak ikut.
 * Daftar kosong mengirim `id` kosong, sehingga file juga kosong (bukan semua naskah).
 * Dikirim lewat POST (BE: POST /modul-c/ekspor/naskah), karena ribuan id di alamat GET ditolak server (audit N26).
 */
export function buildListExportBody(items, typeCode) {
    const ids = items.map((item) => item.dbId).filter((id) => Number.isInteger(id) && id > 0);
    return { jenis: typeCode, id: ids.join(',') };
}

/** Unduh Excel naskah yang sedang tampil di daftar MoU/PKS/IA. Mengembalikan nama file; melempar Error bila gagal. */
export function downloadListExcel(items, typeCode, url = '/modul-c/ekspor/naskah') {
    return downloadExcel(url, FALLBACK_NAME, buildListExportBody(items, typeCode));
}

function fileNameFrom(disposition, fallbackName) {
    if (!disposition) return fallbackName;
    const encoded = /filename\*=UTF-8''([^;]+)/i.exec(disposition);
    if (encoded) return decodeURIComponent(encoded[1]);
    const plain = /filename="?([^";]+)"?/i.exec(disposition);
    return plain ? plain[1] : fallbackName;
}

/** Pesan error dari Laravel (JSON { message }) bila ada. */
async function errorMessage(response) {
    try {
        const body = await response.json();
        if (body?.message) return body.message;
    } catch {
        // Bukan JSON (mis. halaman error HTML).
    }
    return `Server menolak permintaan (HTTP ${response.status}).`;
}

/**
 * Ambil file .xlsx dari server lalu unduh di browser.
 * Mengembalikan nama file; melempar Error berisi pesan yang siap ditampilkan bila gagal.
 * `fallbackName` dipakai bila server tidak mengirim nama file (dipakai juga untuk template/ekspor AMI).
 * `body` (objek) = kirim sebagai POST JSON beserta token CSRF; tanpa `body` = GET.
 */
export async function downloadExcel(url, fallbackName = FALLBACK_NAME, body = null) {
    // Accept JSON agar error Laravel (mis. 422 filter tidak valid) dikirim sebagai { message }.
    const options = { headers: { Accept: 'application/json' }, credentials: 'same-origin' };
    if (body) {
        options.method = 'POST';
        options.headers = {
            ...options.headers,
            'Content-Type': 'application/json',
            'X-CSRF-TOKEN': csrfToken(),
            'X-Requested-With': 'XMLHttpRequest',
        };
        options.body = JSON.stringify(body);
    }

    let response;
    try {
        response = await fetch(url, options);
    } catch {
        throw new Error('Tidak dapat terhubung ke server. Coba lagi.');
    }
    // 419 = token CSRF kedaluwarsa, artinya sesi halaman sudah berakhir.
    if (response.status === 419) throw new Error(SESSION_EXPIRED);
    if (!response.ok) throw new Error(await errorMessage(response));
    // Rute unduhan wajib login: sesi habis = dialihkan ke halaman login (HTML 200), bukan berkas.
    if (response.redirected || (response.headers.get('Content-Type') ?? '').includes('text/html')) {
        throw new Error(SESSION_EXPIRED);
    }

    const name = fileNameFrom(response.headers.get('Content-Disposition'), fallbackName);
    const href = URL.createObjectURL(await response.blob());
    const link = document.createElement('a');
    link.href = href;
    link.download = name;
    document.body.append(link);
    link.click();
    link.remove();
    // Beri waktu browser memulai unduhan sebelum alamat sementara dilepas.
    setTimeout(() => URL.revokeObjectURL(href), 1000);

    return name;
}
