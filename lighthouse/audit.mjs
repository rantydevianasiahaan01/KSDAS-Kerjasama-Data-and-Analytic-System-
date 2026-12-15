import path from 'node:path';
import { PAGE_INVENTORY } from './lib/pages-inventory.mjs';
import { LIGHTHOUSE_DIR, runAuditSuite } from './lib/runner.mjs';

function parseArgs(argv) {
    const opts = {
        url: 'https://kerjasama.del.ac.id',
        tag: 'baseline',
        runs: 3,
        filter: null,
        role: null,
        group: null,
        resume: false,
    };

    for (const arg of argv) {
        if (arg.startsWith('--url=')) opts.url = arg.slice(6);
        else if (arg.startsWith('--tag=')) opts.tag = arg.slice(6);
        else if (arg.startsWith('--runs=')) opts.runs = Math.max(1, Number.parseInt(arg.slice(7), 10) || 3);
        else if (arg.startsWith('--filter=')) opts.filter = new Set(arg.slice(9).split(',').map((s) => s.trim()).filter(Boolean));
        else if (arg.startsWith('--role=')) opts.role = arg.slice(7);
        else if (arg.startsWith('--group=')) opts.group = arg.slice(8);
        else if (arg === '--resume') opts.resume = true;
    }
    return opts;
}

const opts = parseArgs(process.argv.slice(2));
const today = new Date().toISOString().slice(0, 10);
const reportDir = path.join(LIGHTHOUSE_DIR, 'reports', today, opts.tag);

let pages = PAGE_INVENTORY;
if (opts.role) pages = pages.filter((p) => p.role === opts.role);
if (opts.group) pages = pages.filter((p) => p.group === opts.group);
if (opts.filter) pages = pages.filter((p) => opts.filter.has(p.slug));

if (!pages.length) {
    console.error('Tidak ada halaman yang cocok dengan filter.');
    process.exit(1);
}

console.log(`Menjalankan audit Lighthouse (${pages.length} halaman, ${opts.runs}x per perangkat) ke ${opts.url}`);
console.log(`Laporan disimpan ke: ${reportDir}`);

await runAuditSuite({
    baseUrl: opts.url,
    pages,
    reportDir,
    runs: opts.runs,
    label: `Remote ${opts.tag} (${today})`,
    resume: opts.resume,
});

console.log('Selesai. Ringkasan:', path.join(reportDir, 'SUMMARY.md'));
