/** Tingkat bagan dari atas ke bawah (admin.pdf hlm. 2–4). */
export const LEVELS = ['rektor', 'wakil', 'unit', 'fakultas'];

/**
 * label: dropdown Tingkat; legend/legendShort: keterangan bawah bagan (mode penuh/ringkas);
 * noun: satuan pada banner "(3 unit · Periode …)"; swatch: warna kotak legenda.
 */
export const levelMeta = {
    rektor: { label: 'Rektor', legend: 'Rektor (Penandatangan MoU)', legendShort: 'Rektor (MoU)', noun: 'pejabat', swatch: 'bg-org-1' },
    wakil: { label: 'Wakil Rektor', legend: 'Wakil Rektor (I, II, III)', legendShort: 'Wakil Rektor (I–III)', noun: 'pejabat', swatch: 'bg-org-2' },
    unit: { label: 'Unit Mutu & Kemitraan', legend: 'Unit Mutu & Kemitraan', legendShort: 'Unit Mutu & Kemitraan', noun: 'unit', swatch: 'bg-org-3' },
    fakultas: { label: 'Fakultas & Prodi', legend: 'Fakultas (PKS)', legendShort: 'Fakultas (PKS)', noun: 'fakultas', swatch: 'bg-org-4' },
};

export const periodLabel = (period) => `${period.start}–${period.end}`;

const ROMAN = /^[IVX]+$/;

/** "WAKIL REKTOR III" → "Wakil Rektor III" (angka romawi dipertahankan). */
export function titleCase(text) {
    return text
        .toLowerCase()
        .split(' ')
        .map((word) => (ROMAN.test(word.toUpperCase()) && word.length <= 4 ? word.toUpperCase() : word.charAt(0).toUpperCase() + word.slice(1)))
        .join(' ');
}

/** Label singkat node untuk chip modal & log audit, mis. "Wakil Rektor I", "SPM", "FITE". */
export function nodeLabel(level, node) {
    if (level === 'rektor') return 'Rektor';
    if (level === 'wakil') return titleCase(node.title);
    if (level === 'fakultas') return node.code;
    return node.name.match(/\(([^)]+)\)\s*$/)?.[1] ?? node.name;
}

/** Teks yang bisa dicari per node: nama pejabat, jabatan, unit, dekan, prodi. */
function searchableText(node) {
    return [node.title, node.field, node.name, node.subtitle, node.duties, node.dean, node.code].filter(Boolean).join(' ').toLowerCase();
}

/**
 * Cocokkan node dengan kata kunci.
 * @returns {{ match: boolean, programIds: Set<string> }} programIds = prodi yang cocok (fakultas).
 */
export function matchNode(node, query) {
    const programIds = new Set((node.programs ?? []).filter((program) => program.name.toLowerCase().includes(query)).map((program) => program.id));
    return { match: searchableText(node).includes(query) || programIds.size > 0, programIds };
}
