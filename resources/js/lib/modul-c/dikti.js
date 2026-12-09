/**
 * Logika tampilan Laporan Dikti (S5-05, US-2.14, UI-C06). Isi laporan disusun BE (DiktiReportGenerator lewat
 * DiktiReportLivewire::pratinjau); fungsi di sini hanya membentuk alamat halaman dan memecah teks BE untuk tabel.
 */

/** Segmen alamat halaman laporan, di bawah halaman Analisis (/admin/analisis/laporan-dikti, /analisis/laporan-dikti). */
const REPORT_SEGMENT = 'laporan-dikti';

/**
 * Label layar per bagian (kunci `key` dari BE). Mengikuti desain Figma KSDAS 145:2217 ("Tabel 1.a Pendidikan");
 * berkas Excel BE memakai judul "Tabel 1-1 Kerja Sama Bidang Pendidikan" (dicatat untuk Cahaya/Dimas).
 * ASUMSI: judul kartu 1.b & 1.c tidak digambar di desain, dibuat sepola dengan 1.a.
 */
export const SECTION_LABELS = {
    pendidikan: { tab: 'Tabel 1.a Pendidikan', title: 'Tabel 1.a — Kerja Sama Pendidikan' },
    penelitian: { tab: 'Tabel 1.b Penelitian', title: 'Tabel 1.b — Kerja Sama Penelitian' },
    pengabdian: { tab: 'Tabel 1.c PkM', title: 'Tabel 1.c — Kerja Sama PkM' },
    belum_dikategorikan: { tab: 'Belum dikategorikan', title: 'Kerja Sama Belum Dikategorikan Tridharma' },
};

/** Label tab & judul kartu satu bagian; bagian yang tidak dikenal memakai judul dari BE. */
export function sectionLabel(section) {
    return SECTION_LABELS[section?.key] ?? { tab: section?.title ?? '', title: section?.title ?? '' };
}

/** Kolom tingkat di layar (singkatan legenda desain) → nilai `tingkat` dari BE. */
export const TINGKAT_COLUMNS = [
    { key: 'INT', label: 'Internasional' },
    { key: 'NAS', label: 'Nasional' },
    { key: 'LOK', label: 'Wilayah/Lokal' },
];

/** Kolom tingkat yang dicentang ('INT' | 'NAS' | 'LOK'); null bila BE menandai tingkat belum lengkap. */
export function tingkatColumn(row) {
    if (row?.missing?.includes('tingkat')) return null;

    return TINGKAT_COLUMNS.find((column) => column.label === row?.tingkat)?.key ?? null;
}

/** Apakah isian `field` baris ini kosong menurut BE (`rows[].missing`). */
export const isMissing = (row, field) => Boolean(row?.missing?.includes(field));

/**
 * Teks waktu BE "dd/mm/YYYY s.d. dd/mm/YYYY (x tahun y bulan)" dipecah menjadi rentang (baris tebal) dan
 * durasi (baris kecil), mengikuti dua baris desain. Teks tanpa kurung (mis. "… s.d. tanpa batas") = rentang saja.
 */
export function splitWaktu(text) {
    const match = /^(.*?)\s*\(([^()]+)\)\s*$/.exec(String(text ?? ''));

    return match ? { range: match[1], duration: match[2] } : { range: String(text ?? ''), duration: null };
}

/** Teks bukti BE "PKS No. x; tautan; nama berkas" → { main: 'PKS No. x', details: ['tautan', 'nama berkas'] }. */
export function splitBukti(text) {
    const [main = '', ...details] = String(text ?? '')
        .split('; ')
        .map((part) => part.trim())
        .filter(Boolean);

    return { main, details };
}

/** Jumlah baris kerja sama di semua bagian (= jumlah baris berkas Excel BE). */
export const reportRowCount = (report) => (report?.sections ?? []).reduce((total, section) => total + section.rows.length, 0);

/**
 * Jumlah sel tabel yang berlabel "Data belum lengkap". Kategori Tridharma yang kosong bukan sel (naskahnya masuk
 * bagian "Belum dikategorikan"), jadi dihitung terpisah oleh `uncategorizedCount`.
 */
export const missingCellCount = (report) =>
    (report?.sections ?? []).reduce((total, section) => total + section.rows.reduce((sum, row) => sum + (row.missing ?? []).filter((field) => field !== 'tridharma').length, 0), 0);

/** Jumlah naskah tanpa kategori Tridharma (baris bagian `belum_dikategorikan`). */
export const uncategorizedCount = (report) => (report?.sections ?? []).find((section) => section.key === 'belum_dikategorikan')?.rows.length ?? 0;

/**
 * Kalimat kelengkapan isian dari `report.progress` BE (DiktiReportGenerator::progress: isian terisi ÷ seluruh isian,
 * persen dibulatkan ke bawah): "Kelengkapan data 70% (14 dari 20 isian)." Kosong ('') bila BE tidak mengirim
 * `progress` atau laporan tanpa isian. ASUMSI: kalimat ini tidak ada di desain (keputusan Panji 08/12: di banner kuning).
 */
export function completenessSentence(report) {
    const progress = report?.progress;
    if (!progress || !(Number(progress.total) > 0)) return '';
    const number = (value) => Number(value).toLocaleString('id-ID');

    return `Kelengkapan data ${number(progress.percent)}% (${number(progress.filled)} dari ${number(progress.total)} isian).`;
}

/** Label pilihan periode: "2025/2026 (TS, TS-1, TS-2)" (desain: "TS 2026 (TS, TS-1, TS-2)"; BE menghitung TS-2 s.d. TS). */
export const periodOptionLabel = (year) => `${year.name} (TS, TS-1, TS-2)`;

/** Parameter `sebagai` (pengguna contoh pratinjau, sebelum SSO) dibawa ke halaman berikutnya. */
export function actingParam(search) {
    return new URLSearchParams(search ?? '').get('sebagai');
}

/**
 * Alamat halaman laporan dari halaman Analisis: `<path Analisis>/laporan-dikti?prodi=&tahun_akademik=[&sebagai=]`.
 * `location` = window.location (atau objek { pathname, search } saat diuji).
 */
export function reportPageUrl(location, { prodiId, academicYearId }) {
    const params = new URLSearchParams({ prodi: prodiId, tahun_akademik: String(academicYearId) });
    const acting = actingParam(location.search);
    if (acting) params.set('sebagai', acting);

    return `${location.pathname.replace(/\/+$/, '')}/${REPORT_SEGMENT}?${params.toString()}`;
}

/** Alamat kembali ke halaman Analisis dari halaman laporan (breadcrumb, Batal). */
export function analysisPageUrl(location) {
    const path = location.pathname.replace(/\/+$/, '').replace(new RegExp(`/${REPORT_SEGMENT}$`), '') || '/';
    const acting = actingParam(location.search);

    return acting ? `${path}?${new URLSearchParams({ sebagai: acting }).toString()}` : path;
}

/** Prodi & TA dari alamat halaman laporan; nilai yang tidak sah = null (BE tetap memeriksa ulang). */
export function readReportParams(search) {
    const params = new URLSearchParams(search ?? '');
    const prodiId = params.get('prodi');
    const year = Number(params.get('tahun_akademik'));

    return {
        prodiId: prodiId && prodiId.trim() !== '' ? prodiId : null,
        academicYearId: Number.isInteger(year) && year > 0 ? year : null,
    };
}

/** Alamat yang sama dengan prodi & TA baru (dipakai history.replaceState saat memilih ulang di halaman laporan). */
export function withReportParams(location, { prodiId, academicYearId }) {
    const params = new URLSearchParams(location.search ?? '');
    params.set('prodi', prodiId);
    params.set('tahun_akademik', String(academicYearId));

    return `${location.pathname}?${params.toString()}`;
}

/**
 * Pilihan prodi untuk SelectField (nilai = label). Nama yang sama diberi kode prodi agar tetap unik.
 * Hasil: [{ id, label }].
 */
export function programChoices(programs) {
    const counts = programs.reduce((map, program) => map.set(program.name, (map.get(program.name) ?? 0) + 1), new Map());

    return programs.map((program) => ({ id: program.id, label: counts.get(program.name) > 1 && program.kode ? `${program.name} (${program.kode})` : program.name }));
}

/**
 * Pilihan periode untuk SelectField, terbaru di atas: [{ id, label }]. Diurutkan dari `startDate` (AnalysisLivewire)
 * atau nama TA "2025/2026" (DiktiReportLivewire tidak mengirim tanggal).
 */
export function periodChoices(academicYears) {
    const sortKey = (year) => String(year.startDate ?? year.name);

    return [...academicYears].sort((a, b) => sortKey(b).localeCompare(sortKey(a))).map((year) => ({ id: year.id, label: periodOptionLabel(year) }));
}
