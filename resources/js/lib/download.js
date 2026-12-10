/**
 * Unduhan file dummy dari sisi klien (Fase 1, belum ada berkas di server):
 * PDF teks sederhana (Helvetica, A4, multi-halaman) dan CSV yang bisa dibuka Excel.
 */

export function downloadBlob(blob, filename) {
    const url = URL.createObjectURL(blob);
    const link = document.createElement('a');
    link.href = url;
    link.download = filename;
    document.body.appendChild(link);
    link.click();
    link.remove();
    window.setTimeout(() => URL.revokeObjectURL(url), 1000);
}

/** Karakter Unicode → byte WinAnsiEncoding; yang tidak tersedia ditransliterasi. */
const WIN_ANSI = { '–': 0x96, '—': 0x97, '•': 0x95, '“': 0x93, '”': 0x94, '‘': 0x91, '’': 0x92, '…': 0x85 };
const TRANSLITERATE = { '≥': '>=', '≤': '<=', '→': '->', '✓': 'v', '×': 'x', '⌘': 'Ctrl' };

function toWinAnsi(text) {
    let out = '';
    for (const char of text) {
        const mapped = TRANSLITERATE[char] ?? char;
        for (const piece of mapped) {
            const code = WIN_ANSI[piece] ?? piece.charCodeAt(0);
            out += code <= 0xff ? String.fromCharCode(code) : '?';
        }
    }
    return out;
}

const escapePdf = (text) => text.replace(/\\/g, '\\\\').replace(/\(/g, '\\(').replace(/\)/g, '\\)');

function wrap(text, maxChars) {
    const words = text.split(/\s+/);
    const lines = [];
    let line = '';
    for (const word of words) {
        if ((line + ' ' + word).trim().length > maxChars && line) {
            lines.push(line);
            line = word;
        } else {
            line = (line + ' ' + word).trim();
        }
    }
    if (line) lines.push(line);
    return lines.length ? lines : [''];
}

/**
 * @param {string} title
 * @param {Array<string | { heading: string }>} blocks  paragraf biasa atau subjudul
 * @returns {Blob}
 */
export function buildPdf(title, blocks) {
    const [width, height, margin] = [595, 842, 56];
    const rows = [{ font: 'F2', size: 16, text: title, gap: 26 }];
    for (const block of blocks) {
        if (typeof block === 'string') {
            wrap(block, 92).forEach((text) => rows.push({ font: 'F1', size: 10, text, gap: 14 }));
            rows.push({ font: 'F1', size: 10, text: '', gap: 4 });
        } else {
            rows.push({ font: 'F2', size: 12, text: block.heading, gap: 20 });
        }
    }

    const pages = [[]];
    let y = height - margin;
    for (const row of rows) {
        if (y - row.gap < margin) {
            pages.push([]);
            y = height - margin;
        }
        y -= row.gap;
        pages.at(-1).push(`BT /${row.font} ${row.size} Tf ${margin} ${y} Td (${escapePdf(toWinAnsi(row.text))}) Tj ET`);
    }

    // Objek: 1 katalog, 2 pages, 3–4 font, lalu pasangan (page, content) per halaman.
    const objects = [];
    const kids = pages.map((_, index) => `${5 + index * 2} 0 R`).join(' ');
    objects.push('<< /Type /Catalog /Pages 2 0 R >>');
    objects.push(`<< /Type /Pages /Kids [${kids}] /Count ${pages.length} >>`);
    objects.push('<< /Type /Font /Subtype /Type1 /BaseFont /Helvetica /Encoding /WinAnsiEncoding >>');
    objects.push('<< /Type /Font /Subtype /Type1 /BaseFont /Helvetica-Bold /Encoding /WinAnsiEncoding >>');
    pages.forEach((lines, index) => {
        const stream = lines.join('\n');
        objects.push(`<< /Type /Page /Parent 2 0 R /MediaBox [0 0 ${width} ${height}] /Resources << /Font << /F1 3 0 R /F2 4 0 R >> >> /Contents ${6 + index * 2} 0 R >>`);
        objects.push(`<< /Length ${stream.length} >>\nstream\n${stream}\nendstream`);
    });

    let pdf = '%PDF-1.4\n';
    const offsets = objects.map((body, index) => {
        const offset = pdf.length;
        pdf += `${index + 1} 0 obj\n${body}\nendobj\n`;
        return offset;
    });
    const xref = pdf.length;
    pdf += `xref\n0 ${objects.length + 1}\n0000000000 65535 f \n${offsets.map((offset) => `${String(offset).padStart(10, '0')} 00000 n \n`).join('')}`;
    pdf += `trailer\n<< /Size ${objects.length + 1} /Root 1 0 R >>\nstartxref\n${xref}\n%%EOF`;

    // Satu karakter = satu byte (WinAnsi), sehingga offset xref di atas tepat.
    const bytes = Uint8Array.from(pdf, (char) => char.charCodeAt(0));
    return new Blob([bytes], { type: 'application/pdf' });
}

/** Penanda BOM agar Excel membaca CSV sebagai UTF-8. */
const UTF8_BOM = String.fromCharCode(0xfeff);

/** CSV ber-BOM UTF-8 dengan pemisah ";" (default Excel berlokal Indonesia). */
export function buildCsv(rows) {
    const cell = (value) => `"${String(value ?? '').replace(/"/g, '""')}"`;
    return new Blob([`${UTF8_BOM}${rows.map((row) => row.map(cell).join(';')).join('\r\n')}`], { type: 'text/csv;charset=utf-8' });
}
