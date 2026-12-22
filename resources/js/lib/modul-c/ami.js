import { formatUpdatedAt } from './analytics';
import { formatShortDate } from './benefits';

/**
 * Logika tampilan halaman SPMI & AMI (S5-03, US-3.1/3.2/3.5/3.6). Angka & status tercapai SELALU dari BE
 * (AmiAnalysisLivewire: `detail`, `formulas`); file ini hanya memformat dan menyusun teks, tidak menghitung indikator.
 */

/** Entitas "seluruh institusi" dari BE (AmiService::INSTITUSI). */
export const INSTITUSI = 'INSTITUSI';

/** Kode indikator yang teks keterangannya khusus (kode dari tabel ami_indicators). */
const PARTNER_SCOPE = { 'IND-1': 'luar negeri', 'IND-2': 'nasional', 'IND-3': 'wilayah/lokal' };
const TREND_CODE = 'IND-5';

const OPERATORS = { '>=': '≥', '>': '>', '<=': '≤', '<': '<', '=': '=' };

/**
 * Boleh melihat tab "Capaian Indikator" & "Tren Antar Tahun". Keputusan PM 14/12: Admin (WR3, Kabiro, Staf Biro),
 * Pejabat (Rektor, WR1, WR2; peran 'wr'), Dekan, dan Kaprodi; isinya dibatasi prodi masing-masing (ProdiScope).
 * 1. Izin dari BE (`canViewCapaian: boolean`, AmiAnalysisLivewire → ModulCAccess::canViewCapaian). Kunci juga ada di BE:
 *    peran lain tidak menerima `detail`/`trend`, dan `muat`/`bukti`/ekspor AMI menjawab 403.
 * 2. Cadangan hanya untuk mode data contoh (mock, tanpa `canViewCapaian`): boleh bila ada pilihan entitas "Institusi".
 * Tidak memakai `role === 'admin'`: `role` hanya menandai tampilan admin/user dari route, bukan peran pengguna.
 */
export function canViewAchievement({ canViewCapaian, entities = [] } = {}) {
    if (typeof canViewCapaian === 'boolean') return canViewCapaian;

    return entities.some((entity) => entity.id === INSTITUSI);
}

/**
 * Alamat halaman SPMI & AMI dari halaman Analisis (tombol "Lihat SPMI & AMI →", Figma KSDAS 363:8189):
 * `/admin/analisis` → `/admin/spmi-ami`, `/analisis` → `/spmi-ami`. `location` = window.location (atau { pathname }).
 * ASUMSI: prodi & TA hasil Generate tidak dibawa (desain tidak menunjukkannya; halaman SPMI memakai pilihannya sendiri).
 */
export function spmiPageUrl(location) {
    return `${location.pathname.replace(/\/+$/, '').replace(/\/analisis$/, '')}/spmi-ami`;
}

/** Halaman SPMI & AMI admin; tujuan tautan kembali dari halaman impor. */
export const AMI_ADMIN_PAGE_URL = '/admin/spmi-ami';

/**
 * Alamat halaman Impor & Ekspor Data AMI (audit N20, keputusan PM 14/12): hanya admin (route admin + redirectIfNotAdmin;
 * impor & hitung di AmiImportLivewire juga khusus admin). Peran lain → null (tombol tidak tampil).
 */
export function amiImportPageUrl(role) {
    return role === 'admin' ? `${AMI_ADMIN_PAGE_URL}/impor` : null;
}

const numberFormat = (fractionDigits, signed = false) =>
    new Intl.NumberFormat('id-ID', { maximumFractionDigits: fractionDigits, signDisplay: signed ? 'exceptZero' : 'auto' });

/**
 * Desimal persen = presisi yang disimpan & dibandingkan BE (ami_results.value NUMERIC(12,2), AmiService membulatkan
 * ke 2 desimal sebelum dicek terhadap target). Dengan presisi yang sama, nilai di bawah target tidak pernah tampil sama
 * dengan target (BUG-C-005: 16,96 sempat tampil "17%" padahal Belum tercapai).
 */
const PERCENT_DIGITS = 2;

/** Nilai besar di kartu: jumlah = bilangan bulat ("3"); persen = maks. 2 desimal ("21%", "22,5%", "16,96%"); tren diberi tanda ("+12,5%"). */
export function formatIndicatorValue(indicator) {
    if (indicator.value === null || indicator.value === undefined) return '–';
    if (indicator.unit !== 'persen') return numberFormat(0).format(indicator.value);

    return `${numberFormat(PERCENT_DIGITS, indicator.code === TREND_CODE).format(indicator.value)}%`;
}

/**
 * Teks target di samping nilai: "target ≥ 2 / prodi", "target ≥ 17%", "target > 0% (tidak turun)" (AC US-3.2 & desain).
 * "/ prodi" hanya untuk entitas prodi (target AMI per prodi); untuk Institusi tidak ditulis (ASUMSI).
 */
export function formatTarget(indicator, { perProdi = true } = {}) {
    if (indicator.targetValue === null || indicator.targetValue === undefined) return 'target belum ditetapkan';
    const target = formatTargetShort(indicator, { perProdi });

    return indicator.code === TREND_CODE ? `target ${target} (tidak turun)` : `target ${target}`;
}

/**
 * Target ringkas untuk kolom TARGET tabel komparasi tren (desain 106:1333): "≥ 2 / prodi", "≥ 17%", "> 0%".
 * Target kosong → "–".
 */
export function formatTargetShort(indicator, { perProdi = true } = {}) {
    if (indicator.targetValue === null || indicator.targetValue === undefined) return '–';
    const operator = OPERATORS[indicator.targetOperator] ?? indicator.targetOperator;
    // Presisi sama dengan nilai (BUG-C-005), agar nilai dan target dibandingkan dengan angka yang sama di layar.
    const value = numberFormat(PERCENT_DIGITS).format(indicator.targetValue);

    if (indicator.unit === 'persen') return `${operator} ${value}%`;

    return `${operator} ${value}${perProdi ? ' / prodi' : ''}`;
}

/**
 * Panjang batang progres (0–100) = nilai ÷ target, maksimal 100 (desain: 5 dari 6 → 83%).
 * Target 0 (tren) tidak bisa dibagi: penuh bila tercapai, kosong bila belum (ASUMSI).
 */
export function progressPercent(indicator) {
    if (indicator.value === null || indicator.value === undefined) return 0;
    if (!indicator.targetValue || indicator.targetValue <= 0) return indicator.tercapai ? 100 : 0;

    return Math.max(0, Math.min(100, (indicator.value / indicator.targetValue) * 100));
}

/** Nama tahun akademik sebelum `academicYearId` (untuk keterangan tren TS-1 → TS); null bila tidak ada. */
function previousYearName(academicYears, academicYearId) {
    const index = academicYears.findIndex((year) => year.id === academicYearId);

    return index > 0 ? academicYears[index - 1].name : null;
}

/**
 * Keterangan kecil di bawah batang (desain 106:7242 dst.), disusun dari angka BE:
 * - jumlah: kurang dari target → "Kurang n naskah untuk memenuhi target"; sama → "Tepat memenuhi target minimal";
 *   lebih → "n naskah aktif dengan mitra luar negeri/nasional/wilayah/lokal".
 * - IND-4: "a dari b mitra terlibat pembelajaran luar kampus (MBKM)" — mengikuti rumus BE (mitra unik), bukan teks
 *   desain "mahasiswa aktif ikut program mitra" (ASUMSI, tanyakan ke Discha).
 * - IND-5: "b naskah aktif (TS-1) → a naskah (TS)" dengan nama tahun akademik bila ada.
 * - IND-6: "a dari b MoU sudah punya PKS/IA turunan".
 * - nilai kosong: penyebut 0 → "Tidak ada pembanding, …" (temuan N3); selain itu → "Belum ada data …".
 */
export function indicatorNote(indicator, { academicYears = [], academicYearId = null } = {}) {
    const { code, unit, value, targetValue, numerator, denominator } = indicator;
    if (value === null || value === undefined) {
        return denominator === 0 ? 'Tidak ada pembanding, persentase tidak dapat dihitung.' : 'Belum ada data pada tahun akademik ini.';
    }

    if (unit !== 'persen') {
        const gap = Math.ceil((targetValue ?? 0) - value);
        if (!indicator.tercapai) return gap > 0 ? `Kurang ${gap} naskah untuk memenuhi target` : 'Belum memenuhi target';
        if (value === targetValue) return 'Tepat memenuhi target minimal';
        const scope = PARTNER_SCOPE[code];

        return scope ? `${numberFormat(0).format(value)} naskah aktif dengan mitra ${scope}` : `${numberFormat(0).format(value)} naskah`;
    }

    if (numerator === null || numerator === undefined || denominator === null || denominator === undefined) return '';
    if (code === TREND_CODE) {
        const current = academicYears.find((year) => year.id === academicYearId)?.name ?? 'TS';
        const previous = previousYearName(academicYears, academicYearId) ?? 'TS-1';

        return `${denominator} naskah aktif (${previous}) → ${numerator} naskah (${current})`;
    }
    if (code === 'IND-4') return `${numerator} dari ${denominator} mitra terlibat pembelajaran luar kampus (MBKM)`;
    if (code === 'IND-6') return `${numerator} dari ${denominator} MoU sudah punya PKS/IA turunan`;

    return `${numerator} dari ${denominator}`;
}

/** Gabung nama: "A", "A & B", "A, B & C" (seperti desain "Nasional & MoU ditindaklanjuti"). */
const joinNames = (names) => (names.length <= 1 ? names.join('') : `${names.slice(0, -1).join(', ')} & ${names[names.length - 1]}`);

/**
 * Ringkasan (desain 106:7178): jumlah tercapai, lebar batang kelengkapan, dan kalimat indikator yang belum memenuhi.
 * Indikator bernilai kosong dibedakan seperti keterangan kartu (`indicatorNote`, temuan N5):
 * - penyebut 0 → "tanpa pembanding" (persentase tidak dapat dihitung; BE menandainya belum tercapai, keputusan PM 13/12);
 * - selain itu → "belum ada data".
 * Kalimat "tanpa pembanding" tidak ada di desain (ASUMSI, mengikuti teks keterangan kartu).
 * `tone`: 'danger' (ada yang belum) | 'success' (semua tercapai) | 'muted' (belum ada data).
 */
export function summarizeDetail(detail) {
    const indicators = detail?.indicators ?? [];
    const total = detail?.total ?? indicators.length;
    if (!detail?.hasData) {
        return { achieved: 0, total, percent: 0, note: 'Belum ada hasil perhitungan AMI pada pilihan ini.', tone: 'muted' };
    }

    const achieved = detail.achieved ?? indicators.filter((indicator) => indicator.tercapai).length;
    const isEmpty = (indicator) => indicator.value === null || indicator.value === undefined;
    const failing = indicators.filter((indicator) => !isEmpty(indicator) && !indicator.tercapai);
    const noComparison = indicators.filter((indicator) => isEmpty(indicator) && indicator.denominator === 0);
    const empty = indicators.filter((indicator) => isEmpty(indicator) && indicator.denominator !== 0);
    const names = (list) => joinNames(list.map((indicator) => indicator.name));
    const parts = [];
    if (failing.length > 0) parts.push(`${failing.length} indikator belum memenuhi target: ${names(failing)}`);
    if (noComparison.length > 0) parts.push(`${noComparison.length} indikator tanpa pembanding (persentase tidak dapat dihitung): ${names(noComparison)}`);
    if (empty.length > 0) parts.push(`${empty.length} indikator belum ada data`);

    return {
        achieved,
        total,
        percent: total > 0 ? (achieved / total) * 100 : 0,
        note: parts.length > 0 ? parts.join('; ') : 'Semua indikator memenuhi target.',
        tone: parts.length > 0 ? 'danger' : 'success',
    };
}

/** Sumber hasil di ami_results.sumber: KALKULASI (otomatis dari naskah) atau IMPOR (Excel). */
export function describeSource(source) {
    if (source === 'IMPOR') return { badge: 'Hasil impor Excel', line: 'Sumber data: impor Excel data perhitungan AMI', automatic: false };

    return { badge: 'Dihitung otomatis', line: 'Sumber data tunggal: Naskah Kerja Sama aktif', automatic: true };
}

/** "2026-12-06 08:13:22" (zona waktu aplikasi = Asia/Jakarta) → "6 Des 2026 · 08.13 WIB"; null bila kosong/tidak valid. */
export function formatCalculatedAt(value) {
    if (!value) return null;
    const date = new Date(`${String(value).replace(' ', 'T').slice(0, 19)}+07:00`);

    return Number.isNaN(date.getTime()) ? null : formatUpdatedAt(date);
}

/** Label pilihan TA: "AMI 2025/2026 (TS)" untuk tahun sekarang, "AMI 2024/2025" untuk lainnya. */
export function academicYearOptionLabel(year, currentAcademicYearId) {
    return `AMI ${year.name}${year.id === currentAcademicYearId ? ' (TS)' : ''}`;
}

/**
 * Alamat ekspor Excel AMI (BE: GET /modul-c/ekspor/ami?tahun_akademik=&prodi=).
 * Entitas Institusi tidak mengirim `prodi` → BE mengekspor semua baris tahun itu (institusi + semua prodi).
 */
export function buildAmiAnalysisExportUrl(baseUrl, { academicYearId = null, entity = null } = {}) {
    const params = new URLSearchParams();
    if (academicYearId !== null && academicYearId !== undefined) params.set('tahun_akademik', String(academicYearId));
    if (entity && entity !== INSTITUSI) params.set('prodi', entity);
    const query = params.toString();

    return query ? `${baseUrl}?${query}` : baseUrl;
}

/*
 * Drawer "Lihat dokumen bukti" (S5-03 sesi 2, US-3.2 drill-down; bukti kegiatan S5-04/US-2.15).
 * Data dari AmiAnalysisLivewire::bukti → { source, documents[] }; tiap naskah punya `activities[]` (entri bukti manfaat
 * naskah itu + IA turunannya, ditambah `naskahTitle`).
 */

/**
 * Keadaan isi drawer:
 * - 'none'  : belum ada hasil indikator ini pada entitas + TA (source null)
 * - 'impor' : hasil dari impor Excel, tidak punya daftar naskah
 * - 'empty' : dihitung otomatis tetapi tidak ada naskah yang dihitung (mis. nilai 0)
 * - 'list'  : ada daftar naskah
 */
export function evidenceState(result) {
    if (!result?.source) return 'none';
    if (result.source === 'IMPOR') return 'impor';

    return (result.documents ?? []).length > 0 ? 'list' : 'empty';
}

/** Jenis naskah yang boleh punya bukti kegiatan (BE: BenefitEvidenceService::EVIDENCE_DOCUMENT_TYPES). */
const EVIDENCE_DOCUMENT_TYPE = 'IA';

/**
 * Jenis naskah sumber satu entri bukti, dari data bukti():
 * 1. `activity.naskahType` dikirim BE (862d6de) untuk setiap entri → itu yang dipakai.
 * 2. Cadangan (data contoh tanpa `naskahType`): entri milik naskah itu sendiri (`documentId` = `document.id`) →
 *    `document.type`; entri dari naskah lain = IA turunan (AmiAnalysisService::withActivities hanya mengambil turunan IA).
 * Tidak memakai `editable`: itu izin ubah, bukan jenis naskah.
 */
export function activitySourceType(activity, document) {
    if (typeof activity?.naskahType === 'string' && activity.naskahType !== '') return activity.naskahType;

    return Number(activity?.documentId) === Number(document?.id) ? (document?.type ?? null) : EVIDENCE_DOCUMENT_TYPE;
}

/**
 * Bukti kegiatan yang ditampilkan: hanya entri dari naskah IA (keputusan Panji 07/12, aturan S5-04).
 * Entri lama di naskah non-IA (mis. PKS) disembunyikan di drawer. Logika BE tidak diubah.
 */
export const iaActivities = (document) => (document?.activities ?? []).filter((activity) => activitySourceType(activity, document) === EVIDENCE_DOCUMENT_TYPE);

/**
 * Masa berlaku naskah (format tanggal tabel bukti manfaat): "12 Jan 2025 – 11 Jan 2028",
 * "Mulai 12 Jan 2025 · tanpa batas waktu", "Mulai 12 Jan 2025" (tanggal berakhir belum diisi), atau "-" bila kosong.
 */
export function formatDocumentPeriod(document) {
    const start = document?.startDate ? formatShortDate(document.startDate) : null;
    if (document?.unlimited) return start ? `Mulai ${start} · tanpa batas waktu` : 'Tanpa batas waktu';
    const end = document?.endDate ? formatShortDate(document.endDate) : null;
    if (start && end) return `${start} – ${end}`;
    if (start) return `Mulai ${start}`;

    return end ? `Sampai ${end}` : '-';
}

/** Skala wilayah mitra dari BE ("INTERNASIONAL", "nasional", …) → "Internasional"; null bila kosong. */
export function partnerScopeLabel(scope) {
    if (!scope) return null;
    const text = String(scope).trim().toLowerCase();

    return text ? text.charAt(0).toUpperCase() + text.slice(1) : null;
}

/**
 * Status naskah → teks singkat; nilai lain ditampilkan apa adanya.
 * Sejak 09/12 BE mengirim status naskah Modul B (Draft/Aktif/Nonaktif); enum lama menunggu/valid/ditolak tetap dikenali (data mock).
 */
export function validationLabel(status) {
    const labels = {
        draft: 'Draft',
        aktif: 'Aktif',
        nonaktif: 'Nonaktif',
        menunggu: 'Menunggu validasi',
        valid: 'Tervalidasi',
        ditolak: 'Ditolak',
    };
    if (!status) return null;

    return labels[String(status).toLowerCase()] ?? status;
}

/** "1 · Kerja sama internasional" (isi kotak INDIKATOR AMI di kartu Jejak, desain 154:2301). */
export function indicatorTraceLabel(indicator) {
    if (!indicator) return '';
    const number = /^IND-(\d+)$/.exec(indicator.code ?? '')?.[1] ?? indicator.code;

    return `${number} · ${indicator.name}`;
}
