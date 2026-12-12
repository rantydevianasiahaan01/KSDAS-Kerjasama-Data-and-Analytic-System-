import { scopeSummary } from '../form/FakultasProdiPicker';

/**
 * Logika Adendum (Figma KSDAS halaman MODUL B: 594:44554 Form Adendum, 594:44734 Form Adendum Terisi,
 * 594:44925 Detail Riwayat Adendum; PKS 594:45100–45485; IA 594:46126, 594:45698, 594:45907).
 *
 * Adendum = naskah yang MASIH BERLAKU (Aktif / Akan berakhir) diubah dengan dokumen adendum baru.
 * Jenis dokumen, status, naskah induk, tanggal mulai, dan masa berlaku TIDAK bisa diubah
 * (masa berlaku hanya lewat Perpanjang). Data lama disimpan di `detail.addenda` (terbaru di atas).
 *
 * @typedef {{ key: string, label: string, old: string, new: string, delta?: boolean }} AddendumChange
 *   `delta`: nilai baru berupa selisih (Tri Dharma: "+ Pengabdian"), ditampilkan tanpa nilai lama di kartu Perubahan.
 * @typedef {{ number: number, date: string, reason: string, changes: AddendumChange[], pdf: object, by: string, at: string }} Addendum
 */

export const TRI_DHARMA_LABELS = {
    pendidikan: 'Pendidikan',
    penelitian: 'Penelitian',
    pengabdian: 'Pengabdian',
};
const DASH = '—';

/** Hanya naskah yang masih berlaku yang bisa diadendum. */
export function canAddendum(status) {
    return status === 'aktif' || status === 'akan-berakhir';
}

/** "Politeknik Negeri Media Kreatif (Polimedia)" → "Polimedia"; nama lain apa adanya (Figma banner). */
export function shortPartnerName(name = '') {
    return name.match(/\(([^)]+)\)\s*$/)?.[1] ?? name;
}

/** Kolom yang bisa diubah lewat adendum, dari naskah + rinciannya. */
export function addendumFormOf(item, detail) {
    return {
        title: item.title ?? '',
        documentNumber: item.documentNumber ?? '',
        partnerName: item.partner.name ?? '',
        origin: item.partner.origin ?? '',
        field: item.partner.field ?? '',
        partnerAddress: item.partner.address ?? '',
        scope: item.scope ?? {
            institutionLevel: false,
            fakultasIds: [],
            prodiIds: [],
        },
        triDharma: detail?.triDharma ?? [],
        internship: detail?.internship ?? null,
        signatoryItDel: detail?.signatoryItDel ?? '',
        signatoryPartner: detail?.signatoryPartner ?? '',
    };
}

const text = (value) => (value ?? '').trim() || DASH;
const optionLabel = (list, id) => list.find((option) => option.id === id)?.label ?? DASH;
const triDharmaText = (values) => (values?.length ? values.map((key) => TRI_DHARMA_LABELS[key]).join(', ') : DASH);
const internshipText = (value) => (value == null ? DASH : value ? 'Ya' : 'Tidak');
const sameList = (a = [], b = []) => a.length === b.length && a.every((value) => b.includes(value));
const sameScope = (a, b) => a.institutionLevel === b.institutionLevel && sameList(a.prodiIds, b.prodiIds) && sameList(a.fakultasIds, b.fakultasIds);

/** Teks cakupan untuk "Data lama" dan tabel perubahan. */
export function scopeText(scope, fakultas) {
    return scopeSummary(scope, fakultas) || DASH;
}

/**
 * Daftar perubahan lama → baru, urut sesuai form (Figma kartu "Perubahan").
 * @returns {AddendumChange[]}
 */
export function addendumChanges(before, after, options) {
    const changes = [];
    const push = (key, label, oldValue, newValue, extra = {}) => changes.push({ key, label, old: oldValue, new: newValue, ...extra });

    if (text(before.title) !== text(after.title)) push('title', 'Judul dokumen', text(before.title), text(after.title));
    if (text(before.documentNumber) !== text(after.documentNumber)) push('documentNumber', 'Nomor dokumen', text(before.documentNumber), text(after.documentNumber));
    if (text(before.partnerName) !== text(after.partnerName)) push('partnerName', 'Nama mitra', text(before.partnerName), text(after.partnerName));
    if (before.origin !== after.origin) push('origin', 'Asal mitra', optionLabel(options.asalMitra, before.origin), optionLabel(options.asalMitra, after.origin));
    if (before.field !== after.field) push('field', 'Bidang mitra', optionLabel(options.bidangMitra, before.field), optionLabel(options.bidangMitra, after.field));
    if (text(before.partnerAddress) !== text(after.partnerAddress)) push('partnerAddress', 'Alamat mitra', text(before.partnerAddress), text(after.partnerAddress));
    if (!sameScope(before.scope, after.scope)) push('scope', 'Fakultas / Prodi', scopeText(before.scope, options.fakultas), scopeText(after.scope, options.fakultas));
    if (!sameList(before.triDharma, after.triDharma)) {
        const added = after.triDharma.filter((key) => !before.triDharma.includes(key)).map((key) => `+ ${TRI_DHARMA_LABELS[key]}`);
        const removed = before.triDharma.filter((key) => !after.triDharma.includes(key)).map((key) => `− ${TRI_DHARMA_LABELS[key]}`);
        push('triDharma', 'Tri Dharma', triDharmaText(before.triDharma), [...added, ...removed].join(', '), { delta: true });
    }
    if (before.internship !== after.internship) push('internship', 'Kerjasama magang', internshipText(before.internship), internshipText(after.internship));
    if (text(before.signatoryItDel) !== text(after.signatoryItDel)) push('signatoryItDel', 'Penandatangan IT Del', text(before.signatoryItDel), text(after.signatoryItDel));
    if (text(before.signatoryPartner) !== text(after.signatoryPartner)) push('signatoryPartner', 'Penandatangan mitra', text(before.signatoryPartner), text(after.signatoryPartner));
    return changes;
}

/** Nilai lama per kolom untuk keterangan "Data lama: …" di bawah kolom yang diubah. */
export function oldValueText(key, before, options) {
    switch (key) {
        case 'origin':
            return optionLabel(options.asalMitra, before.origin);
        case 'field':
            return optionLabel(options.bidangMitra, before.field);
        case 'scope':
            return scopeText(before.scope, options.fakultas);
        case 'triDharma':
            return triDharmaText(before.triDharma);
        case 'internship':
            return internshipText(before.internship);
        default:
            return text(before[key]);
    }
}
