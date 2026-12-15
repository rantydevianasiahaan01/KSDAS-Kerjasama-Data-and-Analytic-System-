import { formatShortDate } from './benefits';

/**
 * Logika tampilan tab "Naskah Carry-over" (S5-03 sesi 3, US-3.1). Status tiap naskah SELALU dari BE; file ini hanya
 * menghitung jumlah baris per status, menyaring, dan menyusun teks.
 *
 * KONTRAK DATA (dipenuhi BE 862d6de, AmiAnalysisService::carryover). Kunci `carryover` dikirim di
 * AmiAnalysisLivewire::reactProps(), di hasil muat() (Admin), dan di hasil muatCarryover() (semua peran).
 * Kunci tidak ada (mode data contoh tanpa database) → data contoh (badge "Data contoh"); `null` → keadaan kosong.
 *   carryover: {
 *     academicYear:         { id: int, name: string },          // TS yang dihitung, mis. { id: 3, name: '2025/2026' }
 *     previousAcademicYear: { id: int, name: string } | null,   // TS-1
 *     documents: [{
 *       id: int,                          // naskah.naskah_id → tampil "DOC-{id}"
 *       type: 'MoU' | 'PKS' | 'IA',
 *       title: string,
 *       partner: string | null,
 *       startDate: 'YYYY-MM-DD' | null,
 *       endDate: 'YYYY-MM-DD' | null,
 *       unlimited: boolean,               // tanpa batas waktu
 *       sourceAcademicYear: { id: int, name: string } | null,   // document_year_carryovers.source_year_id ("Tercatat sejak")
 *       status: 'TERBAWA' | 'BARU' | 'KEDALUWARSA',               // ditentukan BE (aturan US-3.1)
 *     }]
 *   }
 * Batas entitas sama dengan `detail`: INSTITUSI = naskah unik semua prodi; prodi = lewat naskah_prodi.
 */

export const ALL_STATUS = 'SEMUA';

/** Status carry-over (desain 106:2874 / 106:2940 / 106:2959). `tone` dipetakan ke warna di CarryOverPanel. */
export const CARRYOVER_STATUS = {
    TERBAWA: { label: 'Terbawa otomatis', tone: 'navy' },
    BARU: { label: 'Baru', tone: 'green' },
    KEDALUWARSA: { label: 'Kedaluwarsa', tone: 'red' },
};

export const CARRYOVER_STATUSES = Object.keys(CARRYOVER_STATUS);

/** Status yang tidak ditampilkan ke peran selain Admin Penuh (keputusan Panji 07/12, desain Kaprodi 125:1485). */
const HIDDEN_FOR_COMPACT = ['KEDALUWARSA'];

/**
 * Sumber data tab: data BE bila kunci `carryover` dikirim (termasuk null = belum ada data), selain itu data contoh
 * dari mock (hanya saat tabel AMI belum ada di database, AmiAnalysisLivewire tidak mengirim kunci ini).
 * Cadangan `sampleCarryover` hanya ada saat `npm run dev` (mock Modul C tidak ikut build produksi, audit M3).
 */
export function resolveCarryover({ carryover, sampleCarryover } = {}) {
    if (carryover !== undefined) return { data: carryover ?? null, sample: false };

    return { data: sampleCarryover ?? null, sample: Boolean(sampleCarryover) };
}

/** Jumlah baris per status (angka kartu ringkasan & label filter). */
export function countByStatus(documents = []) {
    const counts = Object.fromEntries(CARRYOVER_STATUSES.map((status) => [status, 0]));
    documents.forEach((document) => {
        if (document.status in counts) counts[document.status] += 1;
    });

    return counts;
}

/** Baris tabel: tampilan ringkas (Kaprodi) tanpa Kedaluwarsa; filter status bila dipilih. */
export function visibleRows(documents = [], { compact = false, status = ALL_STATUS } = {}) {
    return documents.filter((document) => (!compact || !HIDDEN_FOR_COMPACT.includes(document.status)) && (status === ALL_STATUS || document.status === status));
}

/** Pilihan dropdown status; jumlah ditulis di label karena menu bersama tidak bisa memuat badge (desain 106:3017). */
export function statusOptions(counts) {
    return [{ value: ALL_STATUS, label: 'Semua status' }, ...CARRYOVER_STATUSES.map((status) => ({ value: status, label: `${CARRYOVER_STATUS[status].label} (${counts[status] ?? 0})` }))];
}

/** Masa berlaku dua baris (desain 106:2868): "15 Mar 2024 –" / "15 Mar 2028" atau "Tanpa batas waktu". */
export function formatValidity(document) {
    const start = document?.startDate ? `${formatShortDate(document.startDate)} –` : '–';
    const end = document?.endDate ? formatShortDate(document.endDate) : document?.unlimited ? 'Tanpa batas waktu' : '–';

    return { start, end };
}

/**
 * Kolom KETERANGAN (desain 106:2882 / 106:2945 / 106:2964): disusun dari status BE + tanggal berakhir.
 * `danger` = teks merah (Kedaluwarsa).
 */
export function carryoverNote(document) {
    const endYear = document?.endDate ? String(document.endDate).slice(0, 4) : null;
    if (document?.status === 'TERBAWA') {
        if (document.unlimited) return { text: 'Masih berlaku tanpa batas waktu', danger: false };

        return { text: endYear ? `Masih berlaku s.d. ${endYear}` : 'Masih berlaku', danger: false };
    }
    if (document?.status === 'BARU') return { text: 'Dicatat pada periode ini', danger: false };
    if (document?.status === 'KEDALUWARSA') {
        return { text: document.endDate ? `Berakhir ${formatShortDate(document.endDate)} · tidak dihitung` : 'Tidak dihitung', danger: true };
    }

    return { text: '–', danger: false };
}

/** "AMI 2025/2026"; kosong → "–". */
export const amiYearLabel = (year) => (year?.name ? `AMI ${year.name}` : '–');

/**
 * Teks banner (desain 106:2799). "tanggal_berakhir" di desain ditulis "tanggal berakhir".
 * Tanpa TS-1 dari BE: "dari tahun sebelumnya" (ASUMSI).
 */
export function carryoverBanner(data) {
    const previous = data?.previousAcademicYear?.name ? `di AMI ${data.previousAcademicYear.name}` : 'pada tahun sebelumnya';

    return `Perhitungan ${amiYearLabel(data?.academicYear)} dibuka: naskah yang tercatat ${previous} dan masih berlaku dihitung otomatis tanpa input ulang. Naskah otomatis berhenti dihitung setelah melewati tanggal berakhir (ditandai “Kedaluwarsa”).`;
}

/** Keterangan kartu ringkasan (desain 106:2805 / 106:2810 / 106:2815). */
export function summaryCards(data, counts) {
    const previous = data?.previousAcademicYear?.name ? `dari AMI ${data.previousAcademicYear.name}` : 'dari tahun sebelumnya';

    return [
        { status: 'TERBAWA', badge: 'Terbawa otomatis', value: counts.TERBAWA, caption: `${previous}, masih berlaku` },
        { status: 'BARU', badge: `Baru di ${amiYearLabel(data?.academicYear)}`, value: counts.BARU, caption: 'dicatat pada tahun ini' },
        { status: 'KEDALUWARSA', badge: 'Kedaluwarsa', value: counts.KEDALUWARSA, caption: 'berhenti dihitung otomatis' },
    ];
}
