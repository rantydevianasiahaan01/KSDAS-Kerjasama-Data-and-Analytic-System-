/** Data & permintaan server untuk Panduan & SOP (GuideController, GuideService). */

/** Sasaran panduan. `value` sama dengan GuideService::AUDIENCES. */
export const audiences = [
    { value: 'admin_biro', label: 'Admin Biro' },
    { value: 'dekan_kaprodi', label: 'Dekan & Kaprodi' },
    { value: 'kaprodi', label: 'Kaprodi' },
    { value: 'pimpinan', label: 'Pimpinan' },
    { value: 'umum', label: 'Umum' },
];

export const audienceLabel = (value) => audiences.find((item) => item.value === value)?.label ?? 'Umum';

export const statusLabel = (status) => (status === 'Active' ? 'Aktif' : 'Arsip');

export const MAX_PDF_BYTES = 10 * 1024 * 1024;

/** "1,2 MB", "340 KB" */
export function formatFileSize(bytes) {
    const [value, unit] = bytes >= 1024 * 1024 ? [bytes / (1024 * 1024), 'MB'] : [Math.max(1, Math.round(bytes / 1024)), 'KB'];
    return `${new Intl.NumberFormat('id-ID', { maximumFractionDigits: 1 }).format(value)} ${unit}`;
}

const NUMBERED = /^\s*\d+[.)]\s+/;

/**
 * Isi panduan → daftar langkah. Baris bernomor = langkah baru; baris tanpa nomor setelahnya
 * adalah lanjutan langkah itu. Bila tidak ada nomor sama sekali, satu baris = satu langkah.
 */
export function parseSteps(content) {
    const lines = (content ?? '')
        .split(/\r?\n/)
        .map((line) => line.trim())
        .filter(Boolean);
    const hasNumbers = lines.some((line) => NUMBERED.test(line));
    const steps = [];
    for (const line of lines) {
        if (hasNumbers && !NUMBERED.test(line) && steps.length) steps[steps.length - 1] += ` ${line}`;
        else steps.push(line.replace(NUMBERED, ''));
    }
    return steps;
}

async function request(url, method, body) {
    const isForm = body instanceof FormData;
    const response = await fetch(url, {
        method,
        credentials: 'same-origin',
        headers: {
            Accept: 'application/json',
            'X-Requested-With': 'XMLHttpRequest',
            'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') ?? '',
            ...(body && !isForm ? { 'Content-Type': 'application/json' } : {}),
        },
        body: body && !isForm ? JSON.stringify(body) : body,
    });
    const json = await response.json().catch(() => null);
    if (!response.ok || !json?.guides) {
        const fallback = response.status === 413 ? 'Ukuran lampiran melebihi batas server.' : 'Gagal memproses panduan. Coba lagi.';
        // Galat validasi: pesan pertama per isian ditampilkan di isian itu.
        const fields = Object.fromEntries(Object.entries(json?.errors ?? {}).map(([key, messages]) => [key, messages[0]]));
        throw Object.assign(new Error(json?.message || fallback), { fields });
    }
    return json.guides;
}

/**
 * Tambah (tanpa `id`) atau ubah panduan beserta lampirannya dalam satu permintaan.
 * @returns {Promise<Array>} daftar panduan terbaru
 */
export function saveGuide(id, { title, audience, summary, content, file, removeAttachments = [] }) {
    const body = new FormData();
    body.append('title', title);
    body.append('audience', audience);
    body.append('summary', summary);
    body.append('content', content);
    if (file) body.append('file', file);
    removeAttachments.forEach((attachmentId) => body.append('remove_attachments[]', attachmentId));
    if (!id) return request('/admin/panduan-sop/guides', 'POST', body);

    // PHP tidak membaca berkas pada PUT, jadi dikirim sebagai POST dengan _method.
    body.append('_method', 'PUT');
    return request(`/admin/panduan-sop/guides/${id}`, 'POST', body);
}

export const setGuideStatus = (id, status) => request(`/admin/panduan-sop/guides/${id}/status`, 'PATCH', { status });

export const deleteGuide = (id) => request(`/admin/panduan-sop/guides/${id}`, 'DELETE');
