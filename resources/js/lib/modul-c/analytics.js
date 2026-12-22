import { daysUntil, formatTimeWib } from '../format';
import { documentCode } from './benefits';

/** Batas "akan berakhir" mengikuti kartu Beranda: ≤ 30 hari. */
const EXPIRING_DAYS = 30;

/** Pilihan dropdown "tanpa filter". */
export const ALL = 'Semua';

const TYPES = ['LoI', 'MoU', 'MoA', 'PKS', 'CA', 'IA'];
/** Jenis pada desain Figma; selalu tampil walau 0. Jenis lain tampil bila ada datanya. */
const MAIN_TYPES = ['MoU', 'PKS', 'IA'];

const STATUSES = ['active', 'expiring', 'expired'];

/**
 * Pilihan dropdown Status (Figma KSDAS 106:2451). Kode & label sama dengan NaskahAnalyticsService::STATUSES (BE).
 * ASUMSI: "Draft" ada di desain, tetapi status itu belum ada di data naskah (kolom status_validasi hanya
 * menunggu/valid/ditolak), jadi tidak ditampilkan sebagai pilihan. Label "Kedaluwarsa" mengikuti BE & KBBI
 * (desain menulis "Kadaluwarsa").
 */
export const STATUS_OPTIONS = [
    { value: ALL, label: 'Semua status' },
    { value: 'active', label: 'Aktif' },
    { value: 'expiring', label: 'Akan berakhir' },
    { value: 'expired', label: 'Kedaluwarsa' },
];

/**
 * Bidang (kategori) mitra: kode & label sama persis dengan NaskahAnalyticsService::CATEGORIES di BE, termasuk
 * "Lainnya" dari pilihan bidang Modul B (BUG-C-001).
 */
const PARTNER_CATEGORIES = [
    ['PENDIDIKAN', 'Pendidikan'],
    ['INDUSTRI', 'Industri'],
    ['PEMERINTAH', 'Pemerintah'],
    ['ORGANISASI', 'Organisasi'],
    ['LEMBAGA', 'Lembaga'],
    ['YAYASAN', 'Yayasan'],
    ['UMKM', 'UMKM'],
    ['LAINNYA', 'Lainnya'],
];

/** Skop (skala wilayah) mitra: kode & label sama persis dengan NaskahAnalyticsService::SCOPES di BE. */
const PARTNER_SCOPES = [
    ['nasional', 'Nasional'],
    ['lokal', 'Lokal'],
    ['internasional', 'Internasional'],
];

/**
 * Hitung naskah per nilai `key` (sama dengan AnalysisReportService::countBy di BE): semua label tetap tampil walau 0,
 * lalu baris `emptyLabel` bila ada naskah yang nilainya kosong. Nilai di luar daftar label tidak dihitung (seperti BE).
 */
function countByLabel(selected, key, labels, emptyLabel) {
    const items = labels.map(([id, label]) => ({ id, label, value: selected.filter((document) => document[key] === id).length }));
    const empty = selected.filter((document) => document[key] === null || document[key] === undefined).length;

    return empty > 0 ? [...items, { id: null, label: emptyLabel, value: empty }] : items;
}

const startYear = (document) => Number(document.startDate.slice(0, 4));

function yearRange(documents) {
    if (documents.length === 0) return [];
    const years = documents.map(startYear);
    const first = Math.min(...years);
    return Array.from({ length: Math.max(...years) - first + 1 }, (_, index) => first + index);
}

/**
 * Filter awal: semua jenis, semua status, semua tahun mulai. `programIds` kosong = semua prodi sesuai otorisasi.
 * `academicYear` = { id, name, startDate, endDate } atau null (= "Semua periode"); desain KSDAS memakai TA berjalan.
 */
export function emptyFilter(programIds = [], academicYear = null) {
    return { programIds, type: ALL, year: ALL, status: ALL, academicYear };
}

/** "TA 2025/2026" (Figma KSDAS 106:1194). */
export const academicYearLabel = (academicYear) => (academicYear ? `TA ${academicYear.name}` : 'Semua periode');

/**
 * Naskah berlaku pada tahun akademik, sama dengan NaskahAnalyticsService::inAcademicYear (BE) dan aturan "naskah TS"
 * AMI: mulai <= akhir TA dan (tanpa tanggal berakhir / berakhir >= awal TA). Tanggal 'YYYY-MM-DD' dibandingkan sebagai teks.
 */
export function inAcademicYear(document, academicYear) {
    return document.startDate <= academicYear.endDate && (!document.endDate || document.endDate >= academicYear.startDate);
}

export function typeOptions(documents) {
    return [ALL, ...TYPES.filter((type) => MAIN_TYPES.includes(type) || documents.some((document) => document.type === type))];
}

export function yearOptions(documents) {
    return [ALL, ...yearRange(documents).map(String)];
}

/** Status saling lepas. Tanpa tanggal berakhir = tanpa batas waktu (aktif). */
export function documentStatus(document, now = new Date()) {
    if (!document.endDate) return 'active';
    const days = daysUntil(document.endDate, now);
    if (days < 0) return 'expired';
    return days <= EXPIRING_DAYS ? 'expiring' : 'active';
}

/**
 * Naskah yang lolos filter (sama dengan ekspor naskah di BE: NaskahAnalyticsService::filter + TA + status).
 * `programIds` kosong = semua prodi; `year` = tahun mulai berlaku; `academicYear` null = semua periode;
 * `status` dihitung pada `now`. Naskah lintas prodi masuk bila salah satu prodinya terpilih (dihitung satu kali).
 */
export function filterDocuments(documents, { programIds, type, year, status = ALL, academicYear = null }, now = new Date()) {
    return documents.filter(
        (document) =>
            (programIds.length === 0 || document.programIds.some((id) => programIds.includes(id))) &&
            (type === ALL || document.type === type) &&
            (year === ALL || startYear(document) === Number(year)) &&
            (!academicYear || inAcademicYear(document, academicYear)) &&
            (status === ALL || documentStatus(document, now) === status),
    );
}

/**
 * Ringkasan naskah sesuai filter (US-1.1).
 * `documents`: [{ id, type, startDate: 'YYYY-MM-DD', endDate: 'YYYY-MM-DD'|null, programIds: uuid[] }],
 * bentuk NaskahAnalyticsService::documents() di BE (field lain diabaikan). Aturan hitung di BE harus sama.
 * Naskah lintas prodi dihitung satu kali di total gabungan. Rentang tahun memakai seluruh data agar sumbu
 * tetap saat filter berubah.
 * `partners` = jumlah mitra unik (`partnerId`) dari naskah terpilih; naskah tanpa mitra tidak menambah hitungan.
 * `byCategory` / `byScope` = jumlah NASKAH per bidang mitra (`partnerCategory`) / skop mitra (`partnerScope`), sama dengan
 * `byCategory` / `byScope` di AnalysisReportService::build (BE).
 */
export function summarizeDocuments(documents, filter, now = new Date()) {
    const selected = filterDocuments(documents, filter, now);
    const countBy = (key, id) => selected.filter((document) => key(document) === id).length;

    return {
        total: selected.length,
        ...Object.fromEntries(STATUSES.map((id) => [id, countBy((document) => documentStatus(document, now), id)])),
        partners: new Set(selected.map((document) => document.partnerId).filter((id) => id !== null && id !== undefined)).size,
        byType: TYPES.map((id) => ({ id, label: id, value: countBy((document) => document.type, id) })).filter((item) => item.value > 0 || MAIN_TYPES.includes(item.id)),
        byYear: yearRange(documents).map((id) => ({ id, label: String(id), value: countBy(startYear, id) })),
        byCategory: countByLabel(selected, 'partnerCategory', PARTNER_CATEGORIES, 'Tanpa kategori'),
        byScope: countByLabel(selected, 'partnerScope', PARTNER_SCOPES, 'Belum diisi'),
    };
}

/** Berapa nama prodi yang ditulis di chip sebelum diringkas menjadi "+N prodi lain". */
const CHIP_NAMES = 2;

/**
 * Teks chip "Menampilkan data: …" (Figma KSDAS 106:6687). Desain hanya memberi contoh 1 prodi;
 * aturan untuk lebih dari 1 prodi ditentukan FE (perlu dikonfirmasi ke UI/UX):
 * 1–2 prodi = nama lengkap; ≥ 3 = 2 nama + "+N prodi lain"; semua prodi (≥ 2) = "Semua program studi (n)".
 * `full` = semua nama, untuk tooltip & pembaca layar. Urutan mengikuti `programs`.
 */
export function describeProgramSelection(programs, programIds) {
    const names = programs.filter((program) => programIds.includes(program.id)).map((program) => program.name);
    const full = names.join(', ');

    // `programIds` kosong = semua prodi sesuai otorisasi (lihat emptyFilter).
    if (names.length === 0) {
        return { label: 'Semua program studi', full: 'Semua program studi' };
    }
    if (names.length >= 2 && names.length === programs.length) {
        return { label: `Semua program studi (${names.length})`, full };
    }
    if (names.length <= CHIP_NAMES) {
        return { label: full, full };
    }

    return { label: `${names.slice(0, CHIP_NAMES).join(', ')} +${names.length - CHIP_NAMES} prodi lain`, full };
}

/** "2 Des 2026 · 19.51 WIB" (Figma KSDAS 106:6691, teks "Diperbarui …"). */
export function formatUpdatedAt(value) {
    const date = new Intl.DateTimeFormat('id-ID', { timeZone: 'Asia/Jakarta', day: 'numeric', month: 'short', year: 'numeric' }).format(value);

    return `${date} · ${formatTimeWib(value)}`;
}

/** Inisial mitra (Figma 106:6819): huruf pertama dua kata pertama ("PT Umalo" → "PU"); satu kata = dua huruf pertama. */
export function partnerInitials(name) {
    const words = (name ?? '').trim().split(/\s+/).filter(Boolean);
    if (words.length === 0) return '?';

    return (words.length === 1 ? words[0].slice(0, 2) : words[0][0] + words[1][0]).toUpperCase();
}

const hasPartner = (document) => document.partnerId !== null && document.partnerId !== undefined;

/**
 * "Mitra Kerja Sama Teratas" (Figma 106:6815): mitra dengan naskah terbanyak di hasil filter, maksimal `limit`
 * (desain 4 baris). Seri diurutkan nama A–Z. Naskah tanpa mitra dilewati. Naskah lintas prodi dihitung satu kali.
 * Hasil: [{ id, name, initials, count, types: ['MoU', 'PKS'] }], `types` = jenis unik milik mitra itu.
 */
export function topPartners(documents, filter, limit = 4) {
    const byPartner = new Map();
    for (const document of filterDocuments(documents, filter).filter(hasPartner)) {
        const entry = byPartner.get(document.partnerId) ?? { id: document.partnerId, name: document.partner ?? '(Nama mitra belum diisi)', count: 0, types: new Set() };
        entry.count += 1;
        entry.types.add(document.type);
        byPartner.set(document.partnerId, entry);
    }

    return [...byPartner.values()]
        .sort((a, b) => b.count - a.count || a.name.localeCompare(b.name, 'id'))
        .slice(0, limit)
        .map((entry) => ({
            id: entry.id,
            name: entry.name,
            initials: partnerInitials(entry.name),
            count: entry.count,
            types: [...TYPES.filter((type) => entry.types.has(type)), ...[...entry.types].filter((type) => !TYPES.includes(type))],
        }));
}

/**
 * "Naskah Lintas Prodi" (Figma 106:6850, US-2.12): naskah hasil filter yang terhubung ke ≥ 2 prodi.
 * `programNames` = semua prodi terkait, karena naskah dihitung ×1 di setiap prodi itu. Diambil dari BE
 * (`programNames`); data mock tidak punya, jadi dicari di `programs`. Urutan: jumlah prodi terbanyak,
 * lalu tanggal mulai terbaru. Hasil: { total: jumlah naskah hasil filter, items: [...] }.
 */
export function crossProgramDocuments(documents, filter, programs = []) {
    const names = new Map(programs.map((program) => [program.id, program.name]));
    const selected = filterDocuments(documents, filter);
    const items = selected
        .filter((document) => document.programIds.length >= 2)
        .map((document) => ({
            id: document.id,
            type: document.type,
            title: document.title ?? '',
            partner: document.partner ?? null,
            startDate: document.startDate,
            programNames: document.programNames ?? document.programIds.map((id) => names.get(id) ?? 'Prodi lain'),
        }))
        .sort((a, b) => b.programNames.length - a.programNames.length || b.startDate.localeCompare(a.startDate) || b.id - a.id);

    return { total: selected.length, items };
}

/**
 * "Kontribusi per Program Studi" (Figma KSDAS 106:6786, US-2.12): untuk setiap prodi, jumlah naskah hasil filter yang
 * terhubung ke prodi itu. Naskah lintas prodi dihitung penuh (+1) di setiap prodi terkait, bukan dibagi (AC US-2.12).
 * ASUMSI (menunggu SA): yang tampil = SEMUA prodi yang ikut di naskah hasil filter, termasuk yang tidak dicentang,
 * mengikuti contoh desain (centang S1 Informatika saja, grafik juga memuat SI, TRPL, Elektro).
 * `onlySelected = true` = tafsiran lain: hanya prodi yang dicentang (bila SA memilih itu).
 * Nama prodi dari BE (`programNames`, urutan sama dengan `programIds`); data mock dicari di `programs`.
 * Hasil: [{ id, label, value }] urut nilai terbesar, lalu nama A–Z.
 */
export function programContribution(documents, filter, programs = [], { onlySelected = false } = {}) {
    const names = new Map(programs.map((program) => [program.id, program.name]));
    const counts = new Map();
    for (const document of filterDocuments(documents, filter)) {
        document.programIds.forEach((id, index) => {
            if (onlySelected && filter.programIds.length > 0 && !filter.programIds.includes(id)) return;
            const entry = counts.get(id) ?? { id, label: document.programNames?.[index] ?? names.get(id) ?? 'Prodi lain', value: 0 };
            entry.value += 1;
            counts.set(id, entry);
        });
    }

    return [...counts.values()].sort((a, b) => b.value - a.value || a.label.localeCompare(b.label, 'id'));
}

/** Status naskah yang dihitung "kerja sama aktif" di pin peta (label peta Beranda): Aktif & Akan berakhir. */
const ACTIVE_STATUSES = ['active', 'expiring'];

/**
 * Angka pin peta (MapPinMitra): untuk SETIAP mitra di `selected` (naskah yang SUDAH difilter), jumlah naskahnya yang
 * berstatus Aktif/Akan berakhir. Hasil: [{ partnerId, activeAgreements }], urutan = kemunculan pertama.
 * ASUMSI: mitra yang semua naskahnya kedaluwarsa tetap ikut dengan angka 0 (Beranda juga menampilkan mitra berangka 0).
 */
export function partnerActiveCounts(selected, now = new Date()) {
    const counts = new Map();
    for (const document of selected) {
        if (!hasPartner(document)) continue;
        const active = ACTIVE_STATUSES.includes(documentStatus(document, now)) ? 1 : 0;
        counts.set(document.partnerId, (counts.get(document.partnerId) ?? 0) + active);
    }

    return [...counts].map(([partnerId, activeAgreements]) => ({ partnerId, activeAgreements }));
}

/**
 * Hasil satu kali Generate di halaman Analisis (H3). Bentuknya = kontrak AnalysisLivewire::muat() yang dikirim ke BE
 * (Dimas, 14/12), supaya halaman memakai satu bentuk data dari mana pun asalnya:
 *   summary      : summarizeDocuments()
 *   topPartners  : [{ id, name, count, types }]   inisial TIDAK termasuk (dihitung saat tampil: partnerInitials)
 *   crossProgram : { total, items }               crossProgramDocuments()
 *   contribution : [{ id, label, value }]         programContribution()
 *   mapCounts    : [{ partnerId, activeAgreements }]   partnerActiveCounts()
 *   results      : halaman 1 tabel rincian (H10)      resultsPage()
 * Sejak H3 tahap 2 hanya dipakai untuk data contoh (mock) yang tidak punya server; mode database memakai jawaban
 * AnalysisLivewire::muat() dengan bentuk yang sama.
 */
export function buildAnalysisResult(documents, filter, programs = [], now = new Date()) {
    return {
        summary: summarizeDocuments(documents, filter, now),
        topPartners: topPartners(documents, filter).map(({ id, name, count, types }) => ({ id, name, count, types })),
        crossProgram: crossProgramDocuments(documents, filter, programs),
        contribution: programContribution(documents, filter, programs),
        mapCounts: partnerActiveCounts(filterDocuments(documents, filter, now), now),
        results: resultsPage(documents, filter, programs, 1, now),
    };
}

/** Baris per halaman tabel rincian; sama dengan AnalysisReportService::PER_PAGE (BE). */
export const RESULTS_PER_PAGE = 10;

/**
 * Satu halaman tabel rincian (H10) untuk data contoh (mock). Bentuk, urutan (tanggal mulai terbaru, lalu id terbesar),
 * dan pembulatan halaman sama dengan AnalysisReportService::results (BE); mode database memakai muat() / muatRincian().
 * @returns {{ items: { id, type, number, title, partner, status, startDate, endDate, programNames }[], total: number,
 *   page: number, perPage: number, lastPage: number }}
 */
export function resultsPage(documents, filter, programs = [], page = 1, now = new Date()) {
    const names = new Map(programs.map((program) => [program.id, program.name]));
    const selected = filterDocuments(documents, filter, now).sort((a, b) => b.startDate.localeCompare(a.startDate) || b.id - a.id);
    const lastPage = Math.max(1, Math.ceil(selected.length / RESULTS_PER_PAGE));
    const current = Math.min(Math.max(1, page), lastPage);

    return {
        items: selected.slice((current - 1) * RESULTS_PER_PAGE, current * RESULTS_PER_PAGE).map((document) => ({
            id: document.id,
            type: document.type,
            number: document.number ?? null,
            title: document.title ?? '',
            partner: document.partner ?? null,
            status: documentStatus(document, now),
            startDate: document.startDate,
            endDate: document.endDate ?? null,
            programNames: document.programNames ?? document.programIds.map((id) => names.get(id) ?? 'Prodi lain'),
        })),
        total: selected.length,
        page: current,
        perPage: RESULTS_PER_PAGE,
        lastPage,
    };
}

/**
 * Tujuan "Lihat detail" satu naskah (H10, saran audit; pola sama dengan tombol kembali BenefitEvidencePage):
 * admin → halaman detail Modul B `/admin/{jenis}/DOC-{id}`; peran lain → daftar naskah `/{jenis}`, karena Modul B belum
 * punya halaman detail untuk user (ASUMSI, menunggu keputusan PM). Jenis tanpa halaman di Modul B (LoI, MoA, CA) → null.
 */
export function documentDetailHref(document, role) {
    if (!MAIN_TYPES.includes(document.type)) return null;
    const type = document.type.toLowerCase();

    return role === 'admin' ? `/admin/${type}/${documentCode(document)}` : `/${type}`;
}

/**
 * Filter panel (bentuk emptyFilter) → input AnalysisLivewire::muat() sesuai kontrak H3: "Semua" → null,
 * tahun akademik → academicYearId. `year` (tahun mulai) tidak dikirim karena panel Analisis tidak punya pilihan itu.
 */
export function toServerFilter({ programIds, type, status = ALL, academicYear = null }) {
    return {
        programIds,
        type: type === ALL ? null : type,
        academicYearId: academicYear?.id ?? null,
        status: status === ALL ? null : status,
    };
}

/**
 * Kebalikan toServerFilter: `filter` jawaban muat() → bentuk filter panel (emptyFilter), untuk chip "Menampilkan data"
 * dan ekspor Excel. Filter ini sudah disaring ProdiScope di BE: untuk dekan/kaprodi, programIds kosong dikembalikan
 * sebagai daftar prodi yang boleh dilihat (Dimas 14/12). null → "Semua"; academicYearId → objek TA dari `academicYears`.
 */
export function fromServerFilter({ programIds = [], type = null, academicYearId = null, status = null } = {}, academicYears = []) {
    return {
        programIds,
        type: type ?? ALL,
        year: ALL,
        status: status ?? ALL,
        academicYear: academicYearId === null ? null : (academicYears.find((year) => year.id === academicYearId) ?? null),
    };
}
