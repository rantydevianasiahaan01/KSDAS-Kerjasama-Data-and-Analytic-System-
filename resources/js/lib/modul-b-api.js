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

async function parseJsonResponse(res) {
    const json = await res.json().catch(() => null);
    if (!res.ok) {
        const firstFieldErr = json?.errors ? Object.values(json.errors).flat()[0] : null;
        throw new Error(firstFieldErr || json?.message || `Permintaan gagal (HTTP ${res.status}).`);
    }
    return json;
}

export async function findOrCreateMitra({ name, origin, field, address }) {
    const trimmed = (name || '').trim();
    if (!trimmed) return null;
    const alamat = (address || '').trim();

    const searchRes = await fetch(`/api/modul-b/mitra?q=${encodeURIComponent(trimmed)}&per_page=50`, {
        headers: { Accept: 'application/json' },
    });
    const searchJson = await parseJsonResponse(searchRes);
    const norm = trimmed.toLowerCase();
    const existing = (searchJson.data ?? []).find((m) => (m.nama || '').trim().toLowerCase() === norm);
    if (existing) {
        // Alamat diisi di form dan berbeda dari data mitra: perbarui alamat mitra yang sudah ada.
        if (alamat && alamat !== (existing.alamat ?? '').trim()) {
            const updateRes = await fetch(`/api/modul-b/mitra/${existing.id}`, {
                method: 'PUT',
                headers: { Accept: 'application/json', 'Content-Type': 'application/json' },
                body: JSON.stringify({ alamat }),
            });
            await parseJsonResponse(updateRes);
        }
        return existing.id;
    }

    const createRes = await fetch('/api/modul-b/mitra', {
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

export async function saveNaskahToApi({ type, item, form, options, relationCandidates, asDraft }) {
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
    if (indukDbId !== null) fd.append('induk_id', String(indukDbId));
    if (form.documentNumber?.trim()) fd.append('nomor_dokumen', form.documentNumber.trim());
    if (form.title?.trim()) fd.append('judul', form.title.trim());
    if (form.startDate) fd.append('tgl_mulai', form.startDate);
    if (form.endDate) fd.append('tgl_berakhir', form.endDate);
    if (tingkat) fd.append('tingkat', tingkat);
    fd.append('is_magang', form.internship ? '1' : '0');
    if (form.signatoryItDel?.trim()) fd.append('penandatangan_itdel', form.signatoryItDel.trim());
    if (form.signatoryPartner?.trim()) fd.append('penandatangan_mitra', form.signatoryPartner.trim());
    fd.append('status', asDraft ? 'Draft' : 'Aktif');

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
    const res = await fetch(url, {
        method: 'POST',
        headers: { Accept: 'application/json' },
        body: fd,
    });
    const json = await parseJsonResponse(res);
    return json.data;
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
    fd.append('mitra_nama', form.partnerName.trim());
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

    const res = await fetch(`/api/modul-b/naskah/${dbId}`, {
        method: 'POST',
        headers: { Accept: 'application/json' },
        body: fd,
    });
    const json = await parseJsonResponse(res);
    return json.data;
}

export async function deleteNaskahFromApi(dbId) {
    const res = await fetch(`/api/modul-b/naskah/${dbId}`, {
        method: 'DELETE',
        headers: { Accept: 'application/json' },
    });
    return parseJsonResponse(res);
}

export async function pratinjauImporToApi(type, file) {
    const fd = new FormData();
    fd.append('jenis', JENIS_TO_API[type] ?? 'MoU');
    fd.append('file', file);

    const res = await fetch('/api/modul-b/impor/pratinjau', {
        method: 'POST',
        headers: { Accept: 'application/json' },
        body: fd,
    });
    const json = await parseJsonResponse(res);
    return json.data;
}

export async function eksekusiImporToApi(batchId, modeImpor) {
    const res = await fetch(`/api/modul-b/impor/${batchId}/eksekusi`, {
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
    const res = await fetch(`/api/modul-b/impor/${batchId}/batal`, {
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

    const res = await fetch(`/api/modul-b/naskah/${dbId}/adendum`, {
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

    const res = await fetch(`/api/modul-b/naskah/${dbId}/perpanjang`, {
        method: 'POST',
        headers: { Accept: 'application/json' },
        body: fd,
    });
    const json = await parseJsonResponse(res);
    return json.data;
}
