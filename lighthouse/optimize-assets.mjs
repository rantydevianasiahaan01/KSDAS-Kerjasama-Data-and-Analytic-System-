import fs from 'node:fs';
import path from 'node:path';
import { fileURLToPath } from 'node:url';
import sharp from 'sharp';
import { optimize as optimizeSvg } from 'svgo';

const __dirname = path.dirname(fileURLToPath(import.meta.url));
const REPO_ROOT = path.resolve(__dirname, '..');

function fmtKB(bytes) {
    return `${(bytes / 1024).toFixed(2)} KB`;
}

function createIcoFromPngBuffer(png32Buffer, width = 32, height = 32) {
    // ICONDIR (6 bytes) + ICONDIRENTRY (16 bytes) + PNG payload (PNG-in-ICO, didukung semua browser modern & Windows)
    const header = Buffer.alloc(6);
    header.writeUInt16LE(0, 0); // reserved
    header.writeUInt16LE(1, 2); // type 1 = icon
    header.writeUInt16LE(1, 4); // count = 1

    const entry = Buffer.alloc(16);
    entry.writeUInt8(width >= 256 ? 0 : width, 0);
    entry.writeUInt8(height >= 256 ? 0 : height, 1);
    entry.writeUInt8(0, 2); // color palette
    entry.writeUInt8(0, 3); // reserved
    entry.writeUInt16LE(1, 4); // color planes
    entry.writeUInt16LE(32, 6); // bits per pixel
    entry.writeUInt32LE(png32Buffer.length, 8);
    entry.writeUInt32LE(22, 12); // image data offset

    return Buffer.concat([header, entry, png32Buffer]);
}

const reportRows = [];

async function convertImage({ srcRel, variants }) {
    const srcPath = path.join(REPO_ROOT, srcRel);
    if (!fs.existsSync(srcPath)) return;
    const origSize = fs.statSync(srcPath).size;
    const meta = await sharp(srcPath).metadata();

    for (const v of variants) {
        const outPath = path.join(REPO_ROOT, v.outRel);
        let pipeline = sharp(srcPath);
        if (v.width || v.height) {
            pipeline = pipeline.resize(v.width ?? null, v.height ?? null, { fit: v.fit ?? 'inside', withoutEnlargement: true });
        }
        if (v.format === 'avif') {
            pipeline = pipeline.avif({ quality: v.quality ?? 60, effort: 6 });
        } else if (v.format === 'webp') {
            pipeline = pipeline.webp({ quality: v.quality ?? 80, effort: 5 });
        } else if (v.format === 'png') {
            pipeline = pipeline.png({ compressionLevel: 9, palette: true });
        }
        await pipeline.toFile(outPath);
        const outSize = fs.statSync(outPath).size;
        reportRows.push({
            source: srcRel,
            sourceDim: `${meta.width}x${meta.height}`,
            sourceBytes: origSize,
            output: v.outRel,
            targetDim: v.width ? `${v.width}w` : `${meta.width}x${meta.height}`,
            outputBytes: outSize,
            ratio: `${(((origSize - outSize) / origSize) * 100).toFixed(1)}%`,
        });
    }
}

console.log('1. Mengoptimasi gambar ke AVIF & ukuran responsif...');

// Login background (light & dark): kompresi AVIF optimal untuk LCP mobile & desktop
for (const base of ['login-background', 'login-background-dark']) {
    await convertImage({
        srcRel: `public/images/ksdas/${base}.jpg`,
        variants: [
            { outRel: `public/images/ksdas/${base}-420.avif`, width: 420, format: 'avif', quality: 36 },
            { outRel: `public/images/ksdas/${base}-640.avif`, width: 640, format: 'avif', quality: 36 },
            { outRel: `public/images/ksdas/${base}-768.avif`, width: 768, format: 'avif', quality: 36 },
            { outRel: `public/images/ksdas/${base}.avif`, format: 'avif', quality: 40 },
        ],
    });
}

// Hero 3D (User Dashboard LCP image: 112px mobile, 200px tablet, 249px desktop -> 250w & 500w)
await convertImage({
    srcRel: 'public/images/ksdas/hero-3d.png',
    variants: [
        { outRel: 'public/images/ksdas/hero-3d-250.avif', width: 250, format: 'avif', quality: 62 },
        { outRel: 'public/images/ksdas/hero-3d.avif', width: 500, format: 'avif', quality: 62 },
        { outRel: 'public/images/ksdas/hero-3d-250.webp', width: 250, format: 'webp', quality: 82 },
        { outRel: 'public/images/ksdas/hero-3d.webp', width: 500, format: 'webp', quality: 82 },
    ],
});

// Logo Del (.jpg -> AVIF + WebP + 96px icon size)
await convertImage({
    srcRel: 'public/images/ksdas/logo-del.jpg',
    variants: [
        { outRel: 'public/images/ksdas/logo-del-sm.avif', width: 96, format: 'avif', quality: 65 },
        { outRel: 'public/images/ksdas/logo-del.avif', format: 'avif', quality: 65 },
        { outRel: 'public/images/ksdas/logo-del.webp', format: 'webp', quality: 82 },
    ],
});

// Peta Indonesia
await convertImage({
    srcRel: 'public/images/ksdas/peta-indonesia.png',
    variants: [
        { outRel: 'public/images/ksdas/peta-indonesia.avif', format: 'avif', quality: 60 },
        { outRel: 'public/images/ksdas/peta-indonesia.webp', format: 'webp', quality: 80 },
    ],
});

// Ikon menu / avatar / back / nav / stat di public/images/ksdas/
const smallKsdasPngs = fs
    .readdirSync(path.join(REPO_ROOT, 'public/images/ksdas'))
    .filter((f) => f.endsWith('.png') && !['hero-3d.png', 'peta-indonesia.png'].includes(f));
for (const f of smallKsdasPngs) {
    const stem = f.replace(/\.png$/, '');
    await convertImage({
        srcRel: `public/images/ksdas/${f}`,
        variants: [{ outRel: `public/images/ksdas/${stem}.avif`, format: 'avif', quality: 70 }],
    });
}

// Logo SDI & aset di public/img/ (termasuk versi 428px untuk legal/auth header & 152px loader)
for (const [file, widths] of [
    ['logo-dark-text.png', [428]],
    ['logo-light-text.png', [428]],
    ['logo-dark.png', [152]],
    ['logo-light.png', [152]],
    ['kim-photo-default.png', [256]],
    ['user-default.png', [256]],
    ['course-cover.jpg', [640]],
]) {
    const stem = file.replace(/\.(png|jpg)$/, '');
    const variants = [
        { outRel: `public/img/${stem}.avif`, format: 'avif', quality: 62 },
        { outRel: `public/img/${stem}.webp`, format: 'webp', quality: 82 },
    ];
    for (const w of widths) {
        variants.push({ outRel: `public/img/${stem}-sm.avif`, width: w, format: 'avif', quality: 64 });
        variants.push({ outRel: `public/img/${stem}-sm.webp`, width: w, format: 'webp', quality: 82 });
    }
    await convertImage({ srcRel: `public/img/${file}`, variants });
}

// Foto profil fallback
for (const profileFile of ['M.jpg', 'F.jpg']) {
    const rel = `public/assets/images/profile/${profileFile}`;
    const stem = profileFile.replace(/\.jpg$/, '');
    await convertImage({
        srcRel: rel,
        variants: [{ outRel: `public/assets/images/profile/${stem}.avif`, format: 'avif', quality: 65 }],
    });
}

// Favicon SVG/PNG -> favicon.ico valid (menggantikan 0-byte public/favicon.ico)
const logoSrc = path.join(REPO_ROOT, 'public/images/ksdas/logo-del.jpg');
if (fs.existsSync(logoSrc)) {
    const png32 = await sharp(logoSrc).resize(32, 32, { fit: 'contain', background: { r: 255, g: 255, b: 255, alpha: 0 } }).png().toBuffer();
    const icoBuf = createIcoFromPngBuffer(png32, 32, 32);
    const icoPath = path.join(REPO_ROOT, 'public/favicon.ico');
    fs.writeFileSync(icoPath, icoBuf);
    console.log(`   public/favicon.ico dibuat (${icoBuf.length} bytes)`);
}

console.log('\n2. Minifikasi SVG di resources/js/components/modul-c/icons/...');
const iconDir = path.join(REPO_ROOT, 'resources/js/components/modul-c/icons');
let svgBeforeTotal = 0;
let svgAfterTotal = 0;
let svgCount = 0;
if (fs.existsSync(iconDir)) {
    const files = fs.readdirSync(iconDir).filter((f) => f.endsWith('.svg'));
    for (const f of files) {
        const p = path.join(iconDir, f);
        const before = fs.readFileSync(p, 'utf8');
        const beforeBytes = Buffer.byteLength(before, 'utf8');
        const res = optimizeSvg(before, {
            path: p,
            multipass: true,
            plugins: [
                {
                    name: 'preset-default',
                    params: {
                        overrides: {
                            removeViewBox: false,
                        },
                    },
                },
            ],
        });
        const afterBytes = Buffer.byteLength(res.data, 'utf8');
        if (afterBytes < beforeBytes) {
            fs.writeFileSync(p, res.data, 'utf8');
            svgAfterTotal += afterBytes;
        } else {
            svgAfterTotal += beforeBytes;
        }
        svgBeforeTotal += beforeBytes;
        svgCount += 1;
    }
}

console.log(`   SVG (${svgCount} file): ${fmtKB(svgBeforeTotal)} -> ${fmtKB(svgAfterTotal)} (hemat ${fmtKB(svgBeforeTotal - svgAfterTotal)})`);

const mdLines = [
    '# Laporan Optimasi Aset Gambar & SVG',
    '',
    `- **Total SVG Modul C (${svgCount} file):** ${fmtKB(svgBeforeTotal)} → ${fmtKB(svgAfterTotal)} (hemat ${(((svgBeforeTotal - svgAfterTotal) / (svgBeforeTotal || 1)) * 100).toFixed(1)}%)`,
    '',
    '## Konversi Gambar Raster ke AVIF & Ukuran Responsif',
    '',
    '| Sumber | Dimensi Asli | Ukuran Asli | Output | Target | Ukuran Baru | Penghematan |',
    '| --- | --- | --- | --- | --- | --- | --- |',
];

for (const row of reportRows) {
    mdLines.push(`| \`${row.source}\` | ${row.sourceDim} | ${fmtKB(row.sourceBytes)} | \`${row.output}\` | ${row.targetDim} | ${fmtKB(row.outputBytes)} | ${row.ratio} |`);
}

fs.writeFileSync(path.join(__dirname, 'IMAGE_OPTIMIZATION.md'), `${mdLines.join('\n')}\n`, 'utf8');
console.log('\nRingkasan disimpan ke lighthouse/IMAGE_OPTIMIZATION.md');
