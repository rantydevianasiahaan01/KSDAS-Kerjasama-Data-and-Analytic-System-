/** Data & permintaan server untuk Panduan & SOP. Kunci sasaran = GuideService::AUDIENCES. */
export const audienceLabels = {
    admin_biro: 'Admin Biro',
    dekan_kaprodi: 'Dekan & Kaprodi',
    kaprodi: 'Kaprodi',
    pimpinan: 'Pimpinan',
    umum: 'Umum',
};

export const audienceOptions = Object.entries(audienceLabels).map(([value, label]) => ({ value, label }));

export const statusLabels = { Active: 'Aktif', Archived: 'Arsip' };

/** Isi panduan disimpan satu langkah per baris; nomor di awal baris boleh ada atau tidak. */
export function parseSteps(content) {
    return content
        .split('\n')
        .map((line) => line.trim().replace(/^\d+[.)]\s*/, ''))
        .filter(Boolean);
}

/** Ringkasan; panduan lama yang belum punya ringkasan memakai langkah pertamanya. */
export const summaryOf = (guide) => guide.summary || parseSteps(guide.content)[0] || '';

/** Lampiran yang ditampilkan: yang terbaru. */
export const attachmentOf = (guide) => guide?.attachments?.at(-1) ?? null;

/** "1,2 MB", "340 KB" */
export function formatFileSize(bytes) {
    const [value, unit] = bytes >= 1024 * 1024 ? [bytes / (1024 * 1024), 'MB'] : [Math.max(1, Math.round(bytes / 1024)), 'KB'];
    return `${new Intl.NumberFormat('id-ID', { maximumFractionDigits: 1 }).format(value)} ${unit}`;
}

async function request(path, method, body) {
    const form = body ?? new FormData();
    // PHP hanya membaca berkas multipart pada POST, jadi method asli dikirim lewat _method.
    if (method !== 'POST') form.append('_method', method);

    const res = await fetch(`/admin/panduan-sop/guides${path}`, {
        method: 'POST',
        credentials: 'same-origin',
        headers: {
            Accept: 'application/json',
            'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') ?? '',
            'X-Requested-With': 'XMLHttpRequest',
        },
        body: form,
    });
    const json = await res.json().catch(() => ({}));
    if (!res.ok) throw new Error(json.message || 'Gagal memproses panduan. Silakan coba lagi.');
    return json.guides;
}

/** Semua aksi mengembalikan daftar panduan terbaru. */
export const guideApi = {
    save(id, { title, audience, summary, content, file, removeAttachment }) {
        const form = new FormData();
        Object.entries({ title, audience, summary, content }).forEach(([key, value]) => form.append(key, value));
        if (file) form.append('file', file);
        if (removeAttachment) form.append('remove_attachment', '1');
        return id ? request(`/${id}`, 'PUT', form) : request('', 'POST', form);
    },
    toggleStatus: (id) => request(`/${id}/status`, 'PATCH'),
    remove: (id) => request(`/${id}`, 'DELETE'),
};
