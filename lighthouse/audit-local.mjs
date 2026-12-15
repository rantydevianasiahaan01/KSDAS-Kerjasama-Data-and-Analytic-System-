import { spawn, spawnSync } from 'node:child_process';
import fs from 'node:fs';
import http from 'node:http';
import path from 'node:path';
import zlib from 'node:zlib';
import { PAGE_INVENTORY } from './lib/pages-inventory.mjs';
import { LIGHTHOUSE_DIR, REPO_ROOT, runAuditSuite } from './lib/runner.mjs';

const MIME_TYPES = {
    '.avif': 'image/avif',
    '.css': 'text/css; charset=utf-8',
    '.gif': 'image/gif',
    '.ico': 'image/x-icon',
    '.jpeg': 'image/jpeg',
    '.jpg': 'image/jpeg',
    '.js': 'application/javascript; charset=utf-8',
    '.json': 'application/json; charset=utf-8',
    '.mjs': 'application/javascript; charset=utf-8',
    '.png': 'image/png',
    '.svg': 'image/svg+xml',
    '.txt': 'text/plain; charset=utf-8',
    '.webp': 'image/webp',
    '.woff2': 'font/woff2',
};

function parseArgs(argv) {
    const opts = {
        port: 18080,
        tag: 'local-projection',
        runs: 3,
        skipBuild: false,
        filter: null,
        role: null,
        group: null,
        resume: false,
    };

    for (const arg of argv) {
        if (arg.startsWith('--port=')) opts.port = Number.parseInt(arg.slice(7), 10) || 18080;
        else if (arg.startsWith('--tag=')) opts.tag = arg.slice(6);
        else if (arg.startsWith('--runs=')) opts.runs = Math.max(1, Number.parseInt(arg.slice(7), 10) || 3);
        else if (arg === '--skip-build') opts.skipBuild = true;
        else if (arg.startsWith('--filter=')) opts.filter = new Set(arg.slice(9).split(',').map((s) => s.trim()).filter(Boolean));
        else if (arg.startsWith('--role=')) opts.role = arg.slice(7);
        else if (arg.startsWith('--group=')) opts.group = arg.slice(8);
        else if (arg === '--resume') opts.resume = true;
    }
    return opts;
}

async function waitForServer(url, timeoutMs = 30000) {
    const deadline = Date.now() + timeoutMs;
    while (Date.now() < deadline) {
        try {
            const res = await fetch(url, { redirect: 'manual' });
            if (res.status > 0) return;
        } catch {
            // belum siap
        }
        await new Promise((r) => setTimeout(r, 350));
    }
    throw new Error(`Server lokal ${url} tidak siap dalam ${timeoutMs}ms.`);
}

function isCompressible(contentType = '') {
    return /^(text\/|application\/javascript|application\/json|image\/svg\+xml)/i.test(contentType);
}

function cacheControlFor(pathname, searchParams) {
    if (pathname.startsWith('/build/assets/')) return 'public, max-age=31536000, immutable';
    if (pathname.startsWith('/livewire/') && searchParams.has('id')) return 'public, max-age=31536000, immutable';
    if (/^\/(images|img|scripts|styles|assets)\/|^\/favicon\.ico$/.test(pathname)) return 'public, max-age=31536000';
    if (pathname === '/robots.txt') return 'public, max-age=86400';
    return null;
}

function sendWithCompression(req, res, statusCode, headers, body) {
    const ae = String(req.headers['accept-encoding'] || '');
    const ct = String(headers['content-type'] || '');

    if (body.length > 256 && isCompressible(ct)) {
        headers.vary = headers.vary ? `${headers.vary}, Accept-Encoding` : 'Accept-Encoding';
        if (ae.includes('br')) {
            const compressed = zlib.brotliCompressSync(body, {
                params: { [zlib.constants.BROTLI_PARAM_QUALITY]: 5 },
            });
            headers['content-encoding'] = 'br';
            headers['content-length'] = String(compressed.length);
            res.writeHead(statusCode, headers);
            res.end(compressed);
            return;
        }
        if (ae.includes('gzip')) {
            const compressed = zlib.gzipSync(body);
            headers['content-encoding'] = 'gzip';
            headers['content-length'] = String(compressed.length);
            res.writeHead(statusCode, headers);
            res.end(compressed);
            return;
        }
    }

    headers['content-length'] = String(body.length);
    res.writeHead(statusCode, headers);
    res.end(body);
}

/**
 * Proxy HTTP Caddy-ekuivalen: menyajikan berkas statis di `public/` langsung + kompresi br/gzip
 * + Cache-Control agar server lokal setara dengan docker/Caddyfile tanpa memblokir php artisan serve.
 */
function createProductionProxy(backendPort, publicPort) {
    const publicRoot = path.join(REPO_ROOT, 'public');
    const noKeepAliveAgent = new http.Agent({ keepAlive: false });

    const server = http.createServer((req, res) => {
        const reqUrl = new URL(req.url || '/', `http://127.0.0.1:${publicPort}`);
        const decodedPath = decodeURIComponent(reqUrl.pathname);

        if ((req.method === 'GET' || req.method === 'HEAD') && decodedPath !== '/' && !decodedPath.endsWith('.php')) {
            const candidate = path.resolve(publicRoot, `.${decodedPath}`);
            if (candidate.startsWith(publicRoot) && fs.existsSync(candidate) && fs.statSync(candidate).isFile()) {
                const ext = path.extname(candidate).toLowerCase();
                const headers = {
                    'content-type': MIME_TYPES[ext] || 'application/octet-stream',
                    'x-content-type-options': 'nosniff',
                };
                const cc = cacheControlFor(reqUrl.pathname, reqUrl.searchParams);
                if (cc) headers['cache-control'] = cc;
                const body = req.method === 'HEAD' ? Buffer.alloc(0) : fs.readFileSync(candidate);
                sendWithCompression(req, res, 200, headers, body);
                return;
            }
        }

        const proxyHeaders = {
            ...req.headers,
            host: `127.0.0.1:${publicPort}`,
            'accept-encoding': 'identity',
            connection: 'close',
        };

        const upstream = http.request(
            {
                hostname: '127.0.0.1',
                port: backendPort,
                path: req.url,
                method: req.method,
                headers: proxyHeaders,
                agent: noKeepAliveAgent,
                timeout: 30000,
            },
            (upRes) => {
                const headers = { ...upRes.headers };
                delete headers['content-length'];
                delete headers['transfer-encoding'];
                delete headers.connection;

                const cc = cacheControlFor(reqUrl.pathname, reqUrl.searchParams);
                if (cc) headers['cache-control'] = cc;

                const chunks = [];
                upRes.on('data', (c) => chunks.push(c));
                upRes.on('end', () => sendWithCompression(req, res, upRes.statusCode || 200, headers, Buffer.concat(chunks)));
            },
        );

        upstream.on('timeout', () => upstream.destroy(new Error('Upstream timeout')));
        upstream.on('error', (err) => {
            if (!res.headersSent) {
                res.writeHead(502, { 'content-type': 'text/plain' });
                res.end(String(err));
            }
        });

        req.pipe(upstream);
    });

    return new Promise((resolve) => server.listen(publicPort, '127.0.0.1', () => resolve(server)));
}

const opts = parseArgs(process.argv.slice(2));
const today = new Date().toISOString().slice(0, 10);
const reportDir = path.join(LIGHTHOUSE_DIR, 'reports', today, opts.tag);
const baseUrl = `http://127.0.0.1:${opts.port}`;
const backendPort = opts.port + 1;

if (!opts.skipBuild) {
    console.log('[local] Membangun bundle produksi (npm run build)...');
    const build = spawnSync('npm', ['run', 'build'], {
        cwd: REPO_ROOT,
        stdio: 'inherit',
        shell: process.platform === 'win32',
    });
    if (build.status !== 0) {
        process.exit(build.status ?? 1);
    }
}

let pages = PAGE_INVENTORY;
if (opts.role) pages = pages.filter((p) => p.role === opts.role);
if (opts.group) pages = pages.filter((p) => p.group === opts.group);
if (opts.filter) pages = pages.filter((p) => opts.filter.has(p.slug));

if (!pages.length) {
    console.error('Tidak ada halaman yang cocok dengan filter.');
    process.exit(1);
}

console.log(`[local] Menjalankan server Laravel produksi lokal di ${baseUrl} (backend :${backendPort})...`);
const serverEnv = {
    ...process.env,
    APP_ENV: 'production',
    APP_DEBUG: 'false',
    APP_URL: baseUrl,
    ASSET_URL: baseUrl,
    SESSION_SECURE_COOKIE: 'false',
    KSDAS_DEMO_LOGIN: 'true',
};

const serverProc = spawn('php', ['artisan', 'serve', '--no-reload', '--host=127.0.0.1', `--port=${backendPort}`], {
    cwd: REPO_ROOT,
    env: serverEnv,
    stdio: ['ignore', 'pipe', 'pipe'],
});

serverProc.stdout.on('data', () => {});
serverProc.stderr.on('data', (chunk) => {
    const msg = chunk.toString().trim();
    if (msg && !msg.includes('Accepted') && !msg.includes('Closing')) {
        console.error('[artisan serve]', msg);
    }
});

let proxyServer = null;
try {
    await waitForServer(`http://127.0.0.1:${backendPort}/robots.txt`);
    proxyServer = await createProductionProxy(backendPort, opts.port);
    console.log(`[local] Server + proxy Caddy-ekuivalen siap. Mengaudit ${pages.length} halaman (${opts.runs}x per perangkat) dengan throttling bawaan Lighthouse...`);
    await runAuditSuite({
        baseUrl,
        pages,
        reportDir,
        runs: opts.runs,
        label: `Proyeksi Lokal ${opts.tag} (${today})`,
        resume: opts.resume,
    });
    console.log('Selesai. Ringkasan:', path.join(reportDir, 'SUMMARY.md'));
} finally {
    proxyServer?.close();
    serverProc.kill();
}
