import fs from 'node:fs';
import path from 'node:path';
import { fileURLToPath } from 'node:url';
import puppeteer from 'puppeteer-core';
import lighthouse from 'lighthouse';
import desktopConfig from 'lighthouse/core/config/desktop-config.js';

const __dirname = path.dirname(fileURLToPath(import.meta.url));
export const LIGHTHOUSE_DIR = path.resolve(__dirname, '..');
export const REPO_ROOT = path.resolve(LIGHTHOUSE_DIR, '..');

export function resolveChromePath() {
    const candidates = [
        process.env.CHROME_PATH,
        'C:\\Program Files\\Google\\Chrome\\Application\\chrome.exe',
        'C:\\Program Files (x86)\\Google\\Chrome\\Application\\chrome.exe',
        'C:\\Program Files (x86)\\Microsoft\\Edge\\Application\\msedge.exe',
        'C:\\Program Files\\Microsoft\\Edge\\Application\\msedge.exe',
    ].filter(Boolean);

    const found = candidates.find((p) => fs.existsSync(p));
    if (!found) {
        throw new Error('Tidak menemukan executable Chrome/Edge. Set CHROME_PATH terlebih dahulu.');
    }
    return found;
}

export function getCredentials(role) {
    if (role === 'admin') {
        const user = process.env.LH_ADMIN_USER;
        const pass = process.env.LH_ADMIN_PASS;
        if (!user || !pass) {
            throw new Error('Env var LH_ADMIN_USER dan LH_ADMIN_PASS wajib diisi untuk mengaudit halaman admin.');
        }
        return { user, pass };
    }
    if (role === 'user') {
        const user = process.env.LH_USER_USER;
        const pass = process.env.LH_USER_PASS;
        if (!user || !pass) {
            throw new Error('Env var LH_USER_USER dan LH_USER_PASS wajib diisi untuk mengaudit halaman user.');
        }
        return { user, pass };
    }
    return null;
}

export async function loginViaForm(page, baseUrl, role) {
    const creds = getCredentials(role);
    if (!creds) return;

    const loginUrl = new URL('/auth/login', baseUrl).toString();
    await page.goto(loginUrl, { waitUntil: 'networkidle2', timeout: 45000 });

    // Jika sesi masih aktif, logout terlebih dahulu agar bersih antar-peran
    if (!page.url().includes('/auth/login')) {
        await page.goto(new URL('/auth/logout', baseUrl).toString(), { waitUntil: 'networkidle2', timeout: 30000 });
        await page.goto(loginUrl, { waitUntil: 'networkidle2', timeout: 45000 });
    }

    await page.waitForSelector('#login-username', { timeout: 15000 });
    await page.$eval('#login-username', (el) => { el.value = ''; });
    await page.$eval('#login-password', (el) => { el.value = ''; });
    await page.type('#login-username', creds.user, { delay: 10 });
    await page.type('#login-password', creds.pass, { delay: 10 });

    await Promise.all([
        page.waitForNavigation({ waitUntil: 'networkidle2', timeout: 45000 }).catch(() => null),
        page.click('button[type="submit"]'),
    ]);
    await new Promise((r) => setTimeout(r, 800));

    if (page.url().includes('/auth/login')) {
        const alertText = await page.evaluate(() => document.body.innerText.slice(0, 400));
        throw new Error(`Login gagal untuk peran ${role} (${creds.user}). Halaman tetap di /auth/login: ${alertText}`);
    }
}

export async function discoverDynamicParams(page, baseUrl) {
    const params = {
        mouId: '1',
        mouDraftId: '1',
        pksId: '1',
        iaId: '1',
    };

    for (const [jenis, key, draftKey] of [
        ['MOU', 'mouId', 'mouDraftId'],
        ['PKS', 'pksId', null],
        ['IA', 'iaId', null],
    ]) {
        try {
            const payload = await page.evaluate(async (base, j) => {
                const res = await fetch(`${base}/api/modul-b/naskah?jenis=${j}&per_page=20`, { credentials: 'include' });
                if (!res.ok) return null;
                return await res.json();
            }, baseUrl, jenis);

            const rows = Array.isArray(payload?.data) ? payload.data : [];
            if (rows.length > 0) {
                const activeOrAny = rows.find((r) => r.status === 'Aktif' || r.status === 'Akan berakhir') || rows[0];
                if (activeOrAny?.id) params[key] = String(activeOrAny.id);
                if (draftKey) {
                    const draft = rows.find((r) => r.status === 'Draft');
                    params[draftKey] = String(draft?.id || activeOrAny?.id || '1');
                }
            }
        } catch {
            // fallback ke default '1'
        }
    }

    return params;
}

export function resolvePageUrl(entry, baseUrl, dynamicParams) {
    let routePath = entry.path;
    if (!routePath && entry.pathTemplate) {
        routePath = entry.pathTemplate.replace(/\{(\w+)\}/g, (_, k) => dynamicParams[k] ?? '1');
    }
    return new URL(routePath || entry.defaultPath || '/', baseUrl).toString();
}

function medianIndex(items, selector) {
    const valid = items
        .map((item, idx) => ({ idx, val: selector(item), hasScore: typeof item.metrics.performance === 'number' }))
        .filter((x) => x.hasScore);
    const pool = valid.length ? valid : items.map((item, idx) => ({ idx, val: selector(item) }));
    pool.sort((a, b) => a.val - b.val);
    return pool[Math.floor(pool.length / 2)].idx;
}

function score100(category) {
    return typeof category?.score === 'number' ? Math.round(category.score * 100) : null;
}

function extractMetrics(lhr) {
    const audits = lhr.audits || {};
    const num = (id) => audits[id]?.numericValue ?? null;
    const disp = (id) => audits[id]?.displayValue ?? '-';
    const transferBytes = audits['total-byte-weight']?.numericValue ?? null;

    return {
        performance: score100(lhr.categories?.performance),
        accessibility: score100(lhr.categories?.accessibility),
        bestPractices: score100(lhr.categories?.['best-practices']),
        seo: score100(lhr.categories?.seo),
        lcpMs: num('largest-contentful-paint'),
        lcpDisplay: disp('largest-contentful-paint'),
        cls: num('cumulative-layout-shift'),
        clsDisplay: disp('cumulative-layout-shift'),
        tbtMs: num('total-blocking-time'),
        tbtDisplay: disp('total-blocking-time'),
        fcpMs: num('first-contentful-paint'),
        fcpDisplay: disp('first-contentful-paint'),
        siMs: num('speed-index'),
        siDisplay: disp('speed-index'),
        transferBytes,
        transferDisplay: transferBytes != null ? `${(transferBytes / 1024).toFixed(1)} KiB` : '-',
        finalUrl: lhr.finalDisplayedUrl || lhr.requestedUrl,
        fetchStatus: lhr.audits?.['http-status-code']?.numericValue ?? null,
    };
}

function extractFailingAudits(lhr) {
    const fails = [];
    const seen = new Set();
    for (const [catId, cat] of Object.entries(lhr.categories || {})) {
        for (const ref of cat.auditRefs || []) {
            if (!ref.weight && catId !== 'performance') continue;
            const audit = lhr.audits?.[ref.id];
            if (!audit || seen.has(`${catId}:${audit.id}`)) continue;
            if (audit.score !== null && audit.score < 1 && audit.scoreDisplayMode !== 'notApplicable' && audit.scoreDisplayMode !== 'informative') {
                seen.add(`${catId}:${audit.id}`);
                fails.push({
                    category: catId,
                    id: audit.id,
                    title: audit.title,
                    score: Math.round(audit.score * 100),
                    displayValue: audit.displayValue || '',
                    weight: ref.weight || 0,
                });
            }
        }
    }
    fails.sort((a, b) => (b.weight - a.weight) || (a.score - b.score));
    return fails;
}

async function runSingleAudit(page, url, formFactor) {
    const client = await page.createCDPSession();
    await client.send('Network.clearBrowserCache');
    await client.detach();

    const flags = {
        logLevel: 'error',
        output: ['json', 'html'],
        disableStorageReset: true,
        onlyCategories: ['performance', 'accessibility', 'best-practices', 'seo'],
    };

    const config = formFactor === 'desktop'
        ? desktopConfig
        : undefined; // default Lighthouse config = mobile throttling & Moto G Power emulation

    const result = await lighthouse(url, flags, config, page);
    if (!result?.lhr) {
        throw new Error(`Lighthouse gagal menghasilkan LHR untuk ${url} (${formFactor})`);
    }
    return {
        lhr: result.lhr,
        jsonReport: result.report[0],
        htmlReport: result.report[1],
        metrics: extractMetrics(result.lhr),
    };
}

export async function runAuditSuite({
    baseUrl,
    pages,
    reportDir,
    runs = 3,
    label = 'Audit',
    resume = false,
}) {
    fs.mkdirSync(reportDir, { recursive: true });
    const summaryPath = path.join(reportDir, 'summary.json');
    let results = [];
    if (resume && fs.existsSync(summaryPath)) {
        try {
            const prev = JSON.parse(fs.readFileSync(summaryPath, 'utf8'));
            if (Array.isArray(prev?.results)) {
                results = prev.results;
            }
        } catch {
            results = [];
        }
    }
    const doneSlugs = new Set(results.map((r) => r.slug));
    const pendingPages = resume ? pages.filter((p) => !doneSlugs.has(p.slug)) : pages;
    if (!pendingPages.length) {
        console.log('[resume] Semua halaman pada target ini sudah selesai di summary.json.');
        writeSummaryFiles({ reportDir, baseUrl, runs, label, results });
        return results;
    }

    const chromePath = resolveChromePath();
    const browser = await puppeteer.launch({
        executablePath: chromePath,
        headless: 'new',
        args: ['--no-sandbox', '--disable-dev-shm-usage', '--disable-gpu'],
    });

    let currentRole = null;
    let dynamicParams = { mouId: '1', mouDraftId: '1', pksId: '1', iaId: '1' };

    try {
        let context = await browser.createBrowserContext();
        let page = await context.newPage();

        for (const entry of pendingPages) {
            if (entry.role !== currentRole) {
                await page.close().catch(() => {});
                await context.close().catch(() => {});
                context = await browser.createBrowserContext();
                page = await context.newPage();

                if (entry.role === 'admin' || entry.role === 'user') {
                    console.log(`[auth] Login sebagai ${entry.role}...`);
                    await loginViaForm(page, baseUrl, entry.role);
                    if (entry.role === 'admin') {
                        dynamicParams = await discoverDynamicParams(page, baseUrl);
                        console.log('[auth] Parameter dinamis terdeteksi:', dynamicParams);
                    }
                }
                currentRole = entry.role;
            }

            const targetUrl = resolvePageUrl(entry, baseUrl, dynamicParams);
            const devices = ['mobile', 'desktop'];
            const pageResult = {
                slug: entry.slug,
                role: entry.role,
                path: new URL(targetUrl).pathname,
                note: entry.note,
                devices: {},
            };

            for (const device of devices) {
                const attempts = [];
                console.log(`[run] ${entry.slug} (${device}) -> ${targetUrl} (${runs}x)`);
                for (let i = 0; i < runs; i += 1) {
                    let run = await runSingleAudit(page, targetUrl, device);
                    if (run.metrics.performance === null) {
                        console.log(`   run ${i + 1}/${runs} mengembalikan skor null (${run.lhr.runtimeError?.message || 'unknown'}), mengulang 1x...`);
                        await new Promise((r) => setTimeout(r, 1500));
                        run = await runSingleAudit(page, targetUrl, device);
                    }
                    attempts.push(run);
                    console.log(
                        `   run ${i + 1}/${runs}: P=${run.metrics.performance} A=${run.metrics.accessibility} BP=${run.metrics.bestPractices} SEO=${run.metrics.seo} LCP=${run.metrics.lcpDisplay} CLS=${run.metrics.clsDisplay} TBT=${run.metrics.tbtDisplay}`
                    );
                }

                // Ambil median berdasarkan skor Performance (lalu LCP sebagai tie-breaker)
                const medIdx = medianIndex(attempts, (a) => ((a.metrics.performance ?? 0) * 1e6) - (a.metrics.lcpMs ?? 0));
                const med = attempts[medIdx];

                const jsonPath = path.join(reportDir, `${entry.slug}-${device}.json`);
                const htmlPath = path.join(reportDir, `${entry.slug}-${device}.html`);
                fs.writeFileSync(jsonPath, med.jsonReport, 'utf8');
                fs.writeFileSync(htmlPath, med.htmlReport, 'utf8');

                pageResult.devices[device] = {
                    medianRunIndex: medIdx + 1,
                    metrics: med.metrics,
                    runsSummary: attempts.map((a) => ({
                        performance: a.metrics.performance,
                        accessibility: a.metrics.accessibility,
                        bestPractices: a.metrics.bestPractices,
                        seo: a.metrics.seo,
                        lcpMs: Math.round(a.metrics.lcpMs ?? 0),
                        cls: a.metrics.cls,
                        tbtMs: Math.round(a.metrics.tbtMs ?? 0),
                    })),
                    failingAudits: extractFailingAudits(med.lhr),
                    jsonFile: path.basename(jsonPath),
                    htmlFile: path.basename(htmlPath),
                };
            }

            results.push(pageResult);
            writeSummaryFiles({ reportDir, baseUrl, runs, label, results });
        }
    } finally {
        await browser.close().catch(() => {});
    }

    return results;
}

export function writeSummaryFiles({ reportDir, baseUrl, runs, label, results }) {
    const jsonSummaryPath = path.join(reportDir, 'summary.json');
    fs.writeFileSync(
        jsonSummaryPath,
        JSON.stringify({ label, baseUrl, runs, generatedAt: new Date().toISOString(), results }, null, 2),
        'utf8'
    );

    const lines = [
        `# Ringkasan Audit Lighthouse — ${label}`,
        '',
        `- **Target URL:** \`${baseUrl}\``,
        `- **Jumlah pengulangan per halaman × perangkat:** ${runs}x (diambil nilai median)`,
        `- **Waktu dibuat:** ${new Date().toISOString()}`,
        '',
        '## Tabel Skor Median (Halaman × Kategori × Perangkat)',
        '',
        '| Halaman | Peran | Path | Mobile P / A / BP / SEO | Mobile LCP / CLS / TBT / Transfer | Desktop P / A / BP / SEO | Desktop LCP / CLS / TBT / Transfer |',
        '| --- | --- | --- | --- | --- | --- | --- |',
    ];

    for (const r of results) {
        const m = r.devices.mobile?.metrics || {};
        const d = r.devices.desktop?.metrics || {};
        const mScores = `${m.performance ?? '-'} / ${m.accessibility ?? '-'} / ${m.bestPractices ?? '-'} / ${m.seo ?? '-'}`;
        const mVital = `${m.lcpDisplay ?? '-'} / ${m.clsDisplay ?? '-'} / ${m.tbtDisplay ?? '-'} / ${m.transferDisplay ?? '-'}`;
        const dScores = `${d.performance ?? '-'} / ${d.accessibility ?? '-'} / ${d.bestPractices ?? '-'} / ${d.seo ?? '-'}`;
        const dVital = `${d.lcpDisplay ?? '-'} / ${d.clsDisplay ?? '-'} / ${d.tbtDisplay ?? '-'} / ${d.transferDisplay ?? '-'}`;
        lines.push(`| ${r.slug} | ${r.role} | \`${r.path}\` | ${mScores} | ${mVital} | ${dScores} | ${dVital} |`);
    }

    lines.push('', '## Daftar Audit yang Gagal (< 100) beserta Nilainya', '');

    for (const r of results) {
        for (const device of ['mobile', 'desktop']) {
            const dev = r.devices[device];
            if (!dev) continue;
            const m = dev.metrics;
            if (!dev.failingAudits.length) continue;
            lines.push(`### ${r.slug} (${device}) — \`${r.path}\``);
            lines.push(`- LCP: ${m.lcpDisplay} | CLS: ${m.clsDisplay} | TBT: ${m.tbtDisplay} | Transfer: ${m.transferDisplay} | Final URL: \`${m.finalUrl}\``);
            for (const f of dev.failingAudits) {
                lines.push(`  - **[${f.category}] \`${f.id}\`** (${f.score}/100): ${f.title}${f.displayValue ? ` — *${f.displayValue}*` : ''}`);
            }
            lines.push('');
        }
    }

    fs.writeFileSync(path.join(reportDir, 'SUMMARY.md'), `${lines.join('\n')}\n`, 'utf8');
}
