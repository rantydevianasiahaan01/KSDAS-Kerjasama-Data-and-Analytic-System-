/**
 * Client REST API Backend Modul B (/api/modul-b/...) untuk komponen React.
 */

const JENIS_TO_API = {
    mou: 'MoU',
    pks: 'PKS',
    ia: 'IA',
};

const ORIGIN_TO_API = {
    internasional: 'Internasional',
    nasional: 'Nasional',
    lokal: 'Lokal/Wilayah',
};

const BIDANG_TO_API = {
    pendidikan: 'Pendidikan',
    industri: 'Industri',
    pemerintah: 'Pemerintah',
    lembaga: 'Lembaga',
    organisasi: 'Organisasi',
    yayasan: 'Yayasan',
    umkm: 'UMKM',
    lainnya: 'Lainnya',
};

const TRIDHARMA_TO_API = {
    pendidikan: 'Pendidikan',
    penelitian: 'Penelitian',
    pengabdian: 'PKM',
};

/**
 * Galat dari API Modul B. `status` = kode HTTP, `data` = isi `data` balasan (mis. daftar duplikat pada 409).
 */
export class ApiError extends Error {
    constructor(message, { status, data = null } = {}) {
        super(message);
        this.name = 'ApiError';
        this.status = status;
        this.data = data;
    }
}

/** True bila balasan 409 dari POST /naskah berisi calon duplikat (audit B5). */
export function isDuplicateError(err) {
    return err instanceof ApiError && err.status === 409 && Boolean(err.data?.terdeteksi_duplikat);
}

/** True bila sesi login habis (401). UI boleh menawarkan "Masuk kembali" di tab baru agar isian tidak hilang. */
export function isSessionExpired(err) {
    return err instanceof ApiError && err.status === 401;
}

const PESAN_SESI_HABIS = 'Sesi login Anda sudah berakhir. Masuk kembali di tab baru, lalu ulangi simpan. Isian di halaman ini tidak hilang.';
const PESAN_TANPA_AKSES = 'Anda tidak memiliki hak akses untuk tindakan ini. Hubungi Admin bila seharusnya bisa.';

/** Pesan rapi per kode HTTP bila server tidak memberi pesan yang bisa dipakai. */
function defaultMessage(status) {
    if (status === 401) return PESAN_SESI_HABIS;
    if (status === 403) return PESAN_TANPA_AKSES;
    if (status === 404) return 'Data tidak ditemukan. Mungkin sudah dihapus; muat ulang halaman.';
    if (status === 413) return 'Berkas terlalu besar untuk diunggah.';
    if (status === 419) return 'Halaman sudah kedaluwarsa. Muat ulang halaman lalu coba lagi.';
    if (status === 429) return 'Terlalu banyak permintaan. Tunggu sebentar lalu coba lagi.';
    if (status >= 500) return `Server sedang bermasalah (HTTP ${status}). Coba lagi beberapa saat.`;
    return `Permintaan gagal (HTTP ${status}).`;
}

/** fetch dengan cookie sesi; galat jaringan diubah menjadi ApiError berpesan rapi (status 0). */
async function apiFetch(url, options = {}) {
    try {
        return await fetch(url, { credentials: 'same-origin', ...options });
    } catch {
        throw new ApiError('Tidak dapat terhubung ke server. Periksa koneksi internet lalu coba lagi.', { status: 0 });
    }
}

/** True bila pesan dari server berupa galat database mentah, bukan kalimat untuk pengguna. */
function isRawDbMessage(message) {
    return typeof message === 'string' && /SQLSTATE|violates|foreign key|constraint|Integrity constraint|syntax error at|relation ".*" does not exist/i.test(message);
}

async function parseJsonResponse(res) {
    const json = await res.json().catch(() => null);

    // Balasan bukan JSON padahal "berhasil" = dialihkan ke halaman login (HTML), anggap sesi habis.
    if (res.ok && json === null) {
        const toLogin = res.redirected && /\/(auth\/)?login/.test(res.url);
        throw new ApiError(toLogin ? PESAN_SESI_HABIS : 'Balasan server tidak dapat dibaca. Muat ulang halaman lalu coba lagi.', { status: toLogin ? 401 : res.status });
    }

    if (!res.ok) {
        const firstFieldErr = json?.errors ? Object.values(json.errors).flat()[0] : null;
        // 401/403: pakai pesan baku FE agar sama di semua halaman (pesan BE "Unauthenticated." dsb. tidak ramah).
        const serverMessage = firstFieldErr || json?.message;
        // Pesan galat database mentah (SQLSTATE, nama constraint) tidak ditampilkan ke pengguna (BUG-027).
        const message = res.status === 401 || res.status === 403 || isRawDbMessage(serverMessage) ? defaultMessage(res.status) : serverMessage || defaultMessage(res.status);
        throw new ApiError(message, {
            status: res.status,
            data: json?.data ?? null,
        });
    }
    return json;
}

/** Nama kolom kurang dari `meta.kolom_kurang` (sama dengan NaskahService::SYARAT_TERBIT di BE). */
export const KOLOM_KURANG_LABEL = {
    mitra_id: 'Mitra',
    nomor_dokumen: 'Nomor dokumen',
    judul: 'Judul dokumen',
    tgl_mulai: 'Tanggal mulai',
    tgl_berakhir: 'Tanggal berakhir',
    tingkat: 'Tingkat',
    induk_id: 'Naskah induk',
    units: 'Fakultas / Prodi',
    berkas_pdf: 'Dokumen PDF',
};

/** Rapikan nama mitra seperti BE: spasi di awal/akhir dibuang, spasi beruntun jadi satu (BUG-048). */
export function normalizeMitraName(name) {
    return (name || '').replace(/\s+/g, ' ').trim();
}

export async function findOrCreateMitra({ name, origin, field, address }) {
    const trimmed = normalizeMitraName(name);
    if (!trimmed) return null;
    const alamat = (address || '').trim();

    const searchRes = await apiFetch(`/api/modul-b/mitra?q=${encodeURIComponent(trimmed)}&per_page=50`, {
        headers: { Accept: 'application/json' },
    });
    const searchJson = await parseJsonResponse(searchRes);
    const norm = trimmed.toLowerCase();
    const existing = (searchJson.data ?? []).find((m) => normalizeMitraName(m.nama).toLowerCase() === norm);
    if (existing) {
        // Audit F12: mitra lama tidak diubah di sini. Alamat dari form dikirim bersama naskah (alamat_mitra),
        // lalu BE menerapkannya dalam transaksi simpan naskah dan mencatatnya di riwayat.
        return existing.id;
    }

    const createRes = await apiFetch('/api/modul-b/mitra', {
        method: 'POST',
        headers: {
            Accept: 'application/json',
            'Content-Type': 'application/json',
        },
        body: JSON.stringify({
            nama: trimmed,
            asal_mitra: origin ? (ORIGIN_TO_API[origin] ?? null) : null,
            bidang_mitra: field ? (BIDANG_TO_API[field] ?? null) : null,
            alamat: alamat || null,
        }),
    });
    const createJson = await parseJsonResponse(createRes);
    return createJson.data.id;
}

function buildUnitsPayload(scope, options) {
    if (!scope || scope.institutionLevel) return [];

    const fakultasList = options?.fakultas ?? [];
    const fakultasById = new Map(fakultasList.map((f) => [f.id, f]));
    const prodiById = new Map();
    for (const f of fakultasList) {
        for (const p of f.prodi ?? []) {
            prodiById.set(p.id, { ...p, fakultasDbId: p.fakultasDbId ?? f.dbId });
        }
    }

    const units = [];
    const coveredFakultas = new Set();

    for (const prodiCode of scope.prodiIds ?? []) {
        const p = prodiById.get(prodiCode);
        if (p?.dbId && p?.fakultasDbId) {
            units.push({ fakultas_id: p.fakultasDbId, prodi_id: p.dbId });
            coveredFakultas.add(p.fakultasDbId);
        }
    }

    for (const fakCode of scope.fakultasIds ?? []) {
        const f = fakultasById.get(fakCode);
        if (f?.dbId && !coveredFakultas.has(f.dbId)) {
            units.push({ fakultas_id: f.dbId, prodi_id: null });
        }
    }

    return units;
}

/**
 * Catat naskah baru (POST) atau simpan Lanjutkan Draf (PUT).
 * Mengembalikan `{ data, message, meta }`: `data.status` adalah status final dari server, dan
 * `meta.diturunkan_ke_draf` / `meta.kolom_kurang` terisi bila permintaan Aktif diturunkan ke Draft (audit #5).
 * Duplikat (409) dilempar sebagai ApiError; kirim ulang dengan `alasanTetapSimpan` (5–1000 karakter) untuk tetap menyimpan.
 */
export async function saveNaskahToApi({ type, item, form, options, relationCandidates, asDraft, alasanTetapSimpan = null }) {
    const mitraId = await findOrCreateMitra({
        name: form.partnerName,
        origin: form.origin,
        field: form.field,
        address: form.partnerAddress,
    });

    const units = buildUnitsPayload(form.scope, options);
    const tingkat = form.scope?.institutionLevel
        ? 'Institusi'
        : units.length > 0
          ? 'Unit'
          : asDraft
            ? ''
            : 'Institusi';

    let indukDbId = null;
    if (type === 'pks' && form.hasParent && form.parentIds?.[0]) {
        const cand = (relationCandidates ?? []).find((c) => c.id === form.parentIds[0]);
        indukDbId = cand?.dbId ?? item?.parentDbId ?? null;
    } else if (type === 'ia' && form.parentIds?.[0]) {
        const cand = (relationCandidates ?? []).find((c) => c.id === form.parentIds[0]);
        indukDbId = cand?.dbId ?? item?.parentDbId ?? null;
    }

    const fd = new FormData();
    const isUpdate = Boolean(item?.dbId);
    if (isUpdate) {
        fd.append('_method', 'PUT');
    } else {
        fd.append('jenis', JENIS_TO_API[type] ?? 'MoU');
    }

    if (mitraId !== null) fd.append('mitra_id', String(mitraId));
    // Audit B14/F12: alamat ikut transaksi simpan naskah. Kosong = alamat mitra lama dibiarkan.
    const alamatMitra = (form.partnerAddress ?? '').trim();
    if (mitraId !== null && alamatMitra) fd.append('alamat_mitra', alamatMitra);
    if (indukDbId !== null) fd.append('induk_id', String(indukDbId));
    // Lanjutkan Draf: induk yang dilepas (atau gugur karena mitra diganti, BUG-044) dikirim kosong agar BE tidak memakai
    // induk lama. IA lama yang tertaut langsung ke MoU tidak punya pilihan di form, jadi dibiarkan.
    else if (isUpdate && type !== 'mou' && !form.parentIds?.length && !(type === 'ia' && item.parentType === 'mou')) fd.append('induk_id', '');
    if (form.documentNumber?.trim()) fd.append('nomor_dokumen', form.documentNumber.trim());
    if (form.title?.trim()) fd.append('judul', form.title.trim());
    if (form.startDate) fd.append('tgl_mulai', form.startDate);
    // Audit #7: BE menolak tgl_berakhir terisi bersamaan dengan tanpa batas waktu. Pada Lanjutkan Draf (PUT) BE
    // menggabungkan data lama, jadi tanggal yang dikosongkan dikirim kosong secara eksplisit.
    if (form.endDate && !form.noEndDate) fd.append('tgl_berakhir', form.endDate);
    else if (isUpdate) fd.append('tgl_berakhir', '');
    fd.append('is_tanpa_batas_waktu', form.noEndDate ? '1' : '0');
    if (tingkat) fd.append('tingkat', tingkat);
    fd.append('is_magang', form.internship ? '1' : '0');
    if (form.signatoryItDel?.trim()) fd.append('penandatangan_itdel', form.signatoryItDel.trim());
    if (form.signatoryPartner?.trim()) fd.append('penandatangan_mitra', form.signatoryPartner.trim());
    // Status yang DIMINTA (Draft / Aktif). Server yang menentukan status akhir: permintaan Aktif dengan data
    // belum lengkap disimpan sebagai Draft. Tanpa kiriman ini BE menganggap Draft, jadi tetap dikirim.
    fd.append('status', asDraft ? 'Draft' : 'Aktif');
    if (alasanTetapSimpan?.trim()) fd.append('alasan_tetap_simpan', alasanTetapSimpan.trim());

    if (form.pdf?.file instanceof File) {
        fd.append('berkas_pdf', form.pdf.file);
    }
    if (form.excel?.file instanceof File) {
        fd.append('berkas_lampiran', form.excel.file);
    }

    units.forEach((u, idx) => {
        fd.append(`units[${idx}][fakultas_id]`, String(u.fakultas_id));
        if (u.prodi_id !== null) {
            fd.append(`units[${idx}][prodi_id]`, String(u.prodi_id));
        }
    });

    (form.triDharma ?? []).forEach((t, idx) => {
        const mapped = TRIDHARMA_TO_API[t];
        if (mapped) fd.append(`tridharma[${idx}]`, mapped);
    });

    const url = isUpdate ? `/api/modul-b/naskah/${item.dbId}` : '/api/modul-b/naskah';
    const res = await apiFetch(url, {
        method: 'POST',
        headers: { Accept: 'application/json' },
        body: fd,
    });
    const json = await parseJsonResponse(res);
    return { data: json.data, message: json.message ?? '', meta: json.meta ?? {} };
}

/**
 * Ambil isi PDF untuk pratinjau (BUG-020). Endpoint unduh mengirim berkas sebagai lampiran, jadi isinya dibaca dulu
 * lalu ditampilkan dari blob; dengan begitu galat (401/403/404) juga bisa ditampilkan sebagai pesan.
 */
export async function fetchPdfBlob(url, { signal } = {}) {
    const res = await apiFetch(url, { signal, headers: { Accept: 'application/pdf, application/json' } });
    const toLogin = res.redirected && /\/(auth\/)?login/.test(res.url);
    if (res.status === 401 || toLogin) throw new ApiError('Sesi login Anda sudah berakhir. Masuk kembali, lalu buka pratinjau lagi.', { status: 401 });
    if (!res.ok) await parseJsonResponse(res);
    const data = await res.blob();
    if ((await data.slice(0, 1024).text()).includes('%PDF-')) return new Blob([data], { type: 'application/pdf' });
    throw new ApiError('Berkas ini bukan PDF yang valid, jadi tidak bisa ditampilkan.', { status: res.status });
}

/**
 * Edit (koreksi data) naskah Aktif / Akan berakhir: PUT /api/modul-b/naskah/{id}.
 * Hanya kolom yang boleh dikoreksi yang dikirim. Status, tanggal, naskah induk, dan PDF tidak dikirim
 * (BE menolak penggantian PDF naskah Aktif; tanggal & naskah induk terkunci). BE mencatat Riwayat "Data diedit: …".
 */
export async function updateNaskahToApi(dbId, { form, options }) {
    const units = buildUnitsPayload(form.scope, options);

    const fd = new FormData();
    fd.append('_method', 'PUT');
    // Koreksi data mitra yang terhubung (BE mengganti nama/asal/bidang/alamat mitra, atau memindah ke mitra yang sudah ada).
    fd.append('mitra_nama', normalizeMitraName(form.partnerName));
    fd.append('asal_mitra', form.origin ? (ORIGIN_TO_API[form.origin] ?? '') : '');
    fd.append('bidang_mitra', form.field ? (BIDANG_TO_API[form.field] ?? '') : '');
    fd.append('alamat_mitra', (form.partnerAddress ?? '').trim());
    fd.append('nomor_dokumen', form.documentNumber.trim());
    fd.append('judul', form.title.trim());
    fd.append('tingkat', form.scope?.institutionLevel || !units.length ? 'Institusi' : 'Unit');
    if (form.internship !== null) fd.append('is_magang', form.internship ? '1' : '0');
    fd.append('penandatangan_itdel', form.signatoryItDel.trim());
    fd.append('penandatangan_mitra', form.signatoryPartner.trim());
    units.forEach((u, idx) => {
        fd.append(`units[${idx}][fakultas_id]`, String(u.fakultas_id));
        if (u.prodi_id !== null) fd.append(`units[${idx}][prodi_id]`, String(u.prodi_id));
    });
    (form.triDharma ?? []).forEach((t, idx) => {
        const mapped = TRIDHARMA_TO_API[t];
        if (mapped) fd.append(`tridharma[${idx}]`, mapped);
    });

    const res = await apiFetch(`/api/modul-b/naskah/${dbId}`, {
        method: 'POST',
        headers: { Accept: 'application/json' },
        body: fd,
    });
    const json = await parseJsonResponse(res);
    return json.data;
}

export const PESAN_HAPUS_ADA_TURUNAN = 'Draft ini tidak bisa dihapus karena masih menjadi induk naskah lain (PKS/IA). Hapus atau lepaskan naskah turunannya dulu.';

export async function deleteNaskahFromApi(dbId) {
    const res = await apiFetch(`/api/modul-b/naskah/${dbId}`, {
        method: 'DELETE',
        headers: { Accept: 'application/json' },
    });
    // Galat relasi (foreign key) dari database berarti Draft masih punya turunan (BUG-027).
    if (!res.ok && (res.status === 409 || res.status >= 500)) {
        const json = await res.clone().json().catch(() => null);
        const raw = `${json?.message ?? ''} ${json?.exception ?? ''}`;
        if (res.status === 409 || /23503|foreign key|violates/i.test(raw)) {
            throw new ApiError(res.status === 409 && json?.message && !isRawDbMessage(json.message) ? json.message : PESAN_HAPUS_ADA_TURUNAN, { status: res.status, data: json?.data ?? null });
        }
    }
    return parseJsonResponse(res);
}

export async function pratinjauImporToApi(type, file) {
    const fd = new FormData();
    fd.append('jenis', JENIS_TO_API[type] ?? 'MoU');
    fd.append('file', file);

    const res = await apiFetch('/api/modul-b/impor/pratinjau', {
        method: 'POST',
        headers: { Accept: 'application/json' },
        body: fd,
    });
    const json = await parseJsonResponse(res);
    return json.data;
}

export async function eksekusiImporToApi(batchId, modeImpor) {
    const res = await apiFetch(`/api/modul-b/impor/${batchId}/eksekusi`, {
        method: 'POST',
        headers: {
            Accept: 'application/json',
            'Content-Type': 'application/json',
        },
        body: JSON.stringify({ mode_impor: modeImpor }),
    });
    const json = await parseJsonResponse(res);
    return json.data;
}

export async function batalImporToApi(batchId) {
    const res = await apiFetch(`/api/modul-b/impor/${batchId}/batal`, {
        method: 'POST',
        headers: { Accept: 'application/json' },
    });
    const json = await parseJsonResponse(res);
    return json.data;
}

export async function createAdendumToApi(dbId, { nomor, tanggal, keterangan, pdfFile }) {
    const fd = new FormData();
    if (nomor?.trim()) fd.append('nomor', nomor.trim());
    if (tanggal) fd.append('tanggal', tanggal);
    if (keterangan?.trim()) fd.append('keterangan', keterangan.trim());
    if (pdfFile instanceof File) fd.append('berkas_pdf', pdfFile);

    const res = await apiFetch(`/api/modul-b/naskah/${dbId}/adendum`, {
        method: 'POST',
        headers: { Accept: 'application/json' },
        body: fd,
    });
    const json = await parseJsonResponse(res);
    return json.data;
}

export async function perpanjangNaskahToApi(dbId, { nomor_dokumen, judul, tgl_mulai, tgl_berakhir, pdfFile, status }) {
    const fd = new FormData();
    if (nomor_dokumen?.trim()) fd.append('nomor_dokumen', nomor_dokumen.trim());
    if (judul?.trim()) fd.append('judul', judul.trim());
    if (tgl_mulai) fd.append('tgl_mulai', tgl_mulai);
    if (tgl_berakhir) fd.append('tgl_berakhir', tgl_berakhir);
    fd.append('status', status || 'Draft');
    if (pdfFile instanceof File) fd.append('berkas_pdf', pdfFile);

    const res = await apiFetch(`/api/modul-b/naskah/${dbId}/perpanjang`, {
        method: 'POST',
        headers: { Accept: 'application/json' },
        body: fd,
    });
    const json = await parseJsonResponse(res);
    return json.data;
}
