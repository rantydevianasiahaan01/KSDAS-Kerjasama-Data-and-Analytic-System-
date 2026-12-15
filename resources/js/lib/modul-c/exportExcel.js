import { ALL } from './analytics';

/** Nama file cadangan bila server tidak mengirim nama di header Content-Disposition. */
const FALLBACK_NAME = 'analisis-kerjasama.xlsx';

const SESSION_EXPIRED = 'Sesi login berakhir. Muat ulang halaman lalu masuk kembali.';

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
 * Alamat ekspor Excel dari daftar MoU/PKS/IA (audit N14). `id=` berisi naskah yang sedang tampil (`item.dbId`),
 * jadi pencarian, tab status, dan semua filter daftar ikut. Ekspor dengan `id=` mengikuti daftar: terbuka untuk
 * semua pengguna login dan tidak dipersempit ke prodi (keputusan PM 14/12); Draft tidak ikut.
 * Daftar kosong mengirim `id=` kosong, sehingga file juga kosong (bukan semua naskah).
 */
export function buildListExportUrl(items, typeCode, baseUrl = '/modul-c/ekspor/naskah') {
    const ids = items.map((item) => item.dbId).filter((id) => Number.isInteger(id) && id > 0);
    const params = new URLSearchParams({ jenis: typeCode, id: ids.join(',') });
    return `${baseUrl}?${params.toString().replaceAll('%2C', ',')}`;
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
 */
export async function downloadExcel(url, fallbackName = FALLBACK_NAME) {
    let response;
    try {
        // Accept JSON agar error Laravel (mis. 422 filter tidak valid) dikirim sebagai { message }.
        response = await fetch(url, { headers: { Accept: 'application/json' }, credentials: 'same-origin' });
    } catch {
        throw new Error('Tidak dapat terhubung ke server. Coba lagi.');
    }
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
