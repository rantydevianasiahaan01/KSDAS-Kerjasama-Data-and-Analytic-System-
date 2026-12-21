/**
 * Server Multi-Worker PHP lokal untuk Performance Testing KSDAS di Windows.
 *
 * Mengapa perlu ini?
 * `php artisan serve` di Windows hanya berjalan 1 thread (single-worker) dan memuat Xdebug,
 * padahal produksi KSDAS berjalan di FrankenPHP (multi-worker + OPcache tanpa Xdebug).
 *
 * Skrip ini menjalankan N worker PHP paralel dengan OPcache aktif (tanpa Xdebug)
 * di belakang load balancer HTTP (least-connections), 100% memukul Laravel & PostgreSQL asli.
 *
 * Cara pakai:
 *   node .docs/pengujian/serve-multiworker.cjs                  (default: port 8000, 16 worker)
 *   node .docs/pengujian/serve-multiworker.cjs --port=8080 --workers=16
 */

const http = require('http');
const path = require('path');
const fs = require('fs');
const os = require('os');
const { spawn, execSync } = require('child_process');

const args = Object.fromEntries(
  process.argv.slice(2)
    .filter(a => a.startsWith('--'))
    .map(a => {
      const [k, v] = a.slice(2).split('=');
      return [k, v ?? 'true'];
    })
);

const PORT = Number(args.port || 8000);
const WORKERS = Math.max(2, Number(args.workers || Math.min(12, Math.max(4, os.cpus().length - 4))));
const BASE_WORKER_PORT = Number(args['base-port'] || (PORT === 8000 ? 18001 : 18101));
const ROOT = path.resolve(__dirname, '..', '..');
const PUBLIC_DIR = path.join(ROOT, 'public');
const ROUTER = path.join(__dirname, 'router-perf.php');

// Hapus config cache lama agar override env performa (DB_PERSISTENT, CACHE_STORE=file, APP_DEBUG=false) berlaku
const cachedConfig = path.join(ROOT, 'bootstrap', 'cache', 'config.php');
if (fs.existsSync(cachedConfig)) {
  try { fs.unlinkSync(cachedConfig); } catch (_) {}
}

// Bersihkan file cache lama (termasuk counter rate-limit dari uji sebelumnya) saat server dinyalakan
const fileCacheDir = path.join(ROOT, 'storage', 'framework', 'cache', 'data');
if (fs.existsSync(fileCacheDir)) {
  try { fs.rmSync(fileCacheDir, { recursive: true, force: true }); } catch (_) {}
}
fs.mkdirSync(fileCacheDir, { recursive: true });

// Deteksi path php.exe & folder ext/ otomatis
let phpBin = 'php';
let extDir = '';
try {
  const whereOut = execSync('where php', { encoding: 'utf8' }).trim().split(/\r?\n/)[0].trim();
  if (whereOut && fs.existsSync(whereOut)) {
    phpBin = whereOut;
    const candidateExt = path.join(path.dirname(whereOut), 'ext');
    if (fs.existsSync(candidateExt)) extDir = candidateExt;
  }
} catch (_) {}

const requiredExtensions = [
  'curl', 'fileinfo', 'gd', 'intl', 'mbstring',
  'openssl', 'pdo_pgsql', 'pgsql', 'sodium', 'zip',
];

function buildPhpArgs(workerPort) {
  const list = [];
  if (extDir && fs.existsSync(path.join(extDir, 'php_opcache.dll'))) {
    // Gunakan -n agar Xdebug dari php.ini tidak dimuat sama sekali, lalu muat ekstensi wajib + OPcache
    list.push('-n');
    list.push('-d', `extension_dir=${extDir}`);
    list.push('-d', 'zend_extension=php_opcache.dll');
    list.push('-d', 'opcache.enable=1');
    list.push('-d', 'opcache.enable_cli=1');
    list.push('-d', 'opcache.memory_consumption=128');
    list.push('-d', 'opcache.max_accelerated_files=10000');
    list.push('-d', 'opcache.validate_timestamps=0');
    list.push('-d', 'memory_limit=256M');
    list.push('-d', 'max_execution_time=60');
    for (const ext of requiredExtensions) {
      const dll = path.join(extDir, `php_${ext}.dll`);
      if (fs.existsSync(dll)) {
        list.push('-d', `extension=php_${ext}.dll`);
      }
    }
  } else {
    list.push('-d', 'xdebug.mode=off');
  }
  list.push('-S', `127.0.0.1:${workerPort}`, '-t', PUBLIC_DIR, ROUTER);
  return list;
}

const workers = [];
const queue = [];

function spawnWorker(index) {
  const port = BASE_WORKER_PORT + index;
  const child = spawn(phpBin, buildPhpArgs(port), {
    cwd: PUBLIC_DIR,
    env: {
      ...process.env,
      DB_PERSISTENT: 'true',
      CACHE_STORE: 'file',
      APP_DEBUG: 'false',
      LOG_LEVEL: 'warning',
    },
    stdio: ['ignore', 'ignore', 'pipe'],
    windowsHide: true,
  });

  const worker = { id: index + 1, port, child, busy: false, ready: false };
  child.stderr.on('data', (chunk) => {
    const s = chunk.toString();
    if (s.includes('Fatal error') || s.includes('Parse error')) {
      process.stderr.write(`[worker-${worker.id}] ${s}`);
    }
  });
  child.on('exit', (code) => {
    if (!shuttingDown) {
      process.stderr.write(`[worker-${worker.id}] exited with code ${code}\n`);
    }
  });
  workers.push(worker);
  return worker;
}

let shuttingDown = false;
function cleanup() {
  if (shuttingDown) return;
  shuttingDown = true;
  for (const w of workers) {
    try { w.child.kill(); } catch (_) {}
  }
  process.exit(0);
}
process.on('SIGINT', cleanup);
process.on('SIGTERM', cleanup);
process.on('exit', () => {
  for (const w of workers) {
    try { w.child.kill(); } catch (_) {}
  }
});

function waitWorkerReady(worker, retries = 40) {
  return new Promise((resolve) => {
    const attempt = (left) => {
      const req = http.get({ host: '127.0.0.1', port: worker.port, path: '/up', agent: false }, (res) => {
        res.resume();
        worker.ready = true;
        resolve(true);
      });
      req.on('error', () => {
        if (left <= 0) return resolve(false);
        setTimeout(() => attempt(left - 1), 150);
      });
      req.setTimeout(3000, () => {
        req.destroy();
        if (left <= 0) return resolve(false);
        setTimeout(() => attempt(left - 1), 150);
      });
    };
    attempt(retries);
  });
}

let rrCursor = 0;
function pickFreeWorker() {
  for (let i = 0; i < workers.length; i++) {
    const idx = (rrCursor + i) % workers.length;
    const w = workers[idx];
    if (w.ready && !w.busy) {
      rrCursor = (idx + 1) % workers.length;
      return w;
    }
  }
  return null;
}

function dispatchNext() {
  while (queue.length > 0) {
    const w = pickFreeWorker();
    if (!w) return;
    const job = queue.shift();
    if (job.aborted) continue;
    forwardToWorker(w, job);
  }
}

function forwardToWorker(worker, job) {
  worker.busy = true;
  let released = false;
  let proxyReq = null;

  const release = () => {
    if (released) return;
    released = true;
    clearTimeout(timer);
    worker.busy = false;
    dispatchNext();
  };

  const timer = setTimeout(() => {
    if (proxyReq) {
      try { proxyReq.destroy(); } catch (_) {}
    }
    release();
  }, 30000);

  const { clientReq, clientRes, bodyBuffer } = job;
  const headers = { ...clientReq.headers, connection: 'close' };
  headers.host = `127.0.0.1:${PORT}`;

  // Lindungi uji performa Postman Desktop dari Cookie Jar lama yang menimpa kerjasama_session / XSRF-TOKEN
  const perfSession = headers['x-ksdas-perf-session'];
  if (typeof perfSession === 'string' && perfSession.trim() !== '' && !perfSession.includes('{{')) {
    const raw = perfSession.trim();
    const safeSession = /[+/=]/.test(raw) ? encodeURIComponent(raw) : raw;
    headers.cookie = `kerjasama_session=${safeSession}`;
    delete headers['x-ksdas-perf-session'];
  }

  // Bersihkan header CSRF/XSRF yang belum ter-resolve (masih berisi "{{...}}" atau kosong)
  const csrfHdr = headers['x-csrf-token'];
  if (typeof csrfHdr === 'string' && (csrfHdr.trim() === '' || csrfHdr.includes('{{'))) {
    delete headers['x-csrf-token'];
  } else if (typeof csrfHdr === 'string' && csrfHdr.trim() !== '') {
    // Jika X-CSRF-TOKEN valid dari CSV/env tersedia, hapus X-XSRF-TOKEN agar tidak konflik
    delete headers['x-xsrf-token'];
  }
  const xsrfHdr = headers['x-xsrf-token'];
  if (typeof xsrfHdr === 'string' && (xsrfHdr.trim() === '' || xsrfHdr.includes('{{'))) {
    delete headers['x-xsrf-token'];
  }

  clientRes.once('close', () => {
    if (!clientRes.writableEnded && proxyReq) {
      try { proxyReq.destroy(); } catch (_) {}
    }
    release();
  });

  proxyReq = http.request(
    {
      host: '127.0.0.1',
      port: worker.port,
      method: clientReq.method,
      path: clientReq.url,
      headers,
      agent: false,
    },
    (proxyRes) => {
      if (clientRes.destroyed || clientRes.writableEnded) {
        proxyRes.resume();
        release();
        return;
      }
      const respChunks = [];
      proxyRes.on('data', (chunk) => respChunks.push(chunk));
      proxyRes.once('end', () => {
        if (!clientRes.destroyed && !clientRes.writableEnded) {
          const buf = Buffer.concat(respChunks);
          const outHeaders = { ...proxyRes.headers };
          delete outHeaders['transfer-encoding'];
          outHeaders['content-length'] = String(buf.length);
          if (proxyRes.statusCode === 419) {
            console.warn(`[419 CSRF] ${clientReq.method} ${clientReq.url} | X-CSRF-TOKEN=${headers['x-csrf-token'] ? 'ADA' : 'KOSONG'} | X-XSRF-TOKEN=${headers['x-xsrf-token'] ? 'ADA' : 'KOSONG'} (Pastikan data file storage/framework/sesi-120-user.csv dilampirkan di Postman Runner!)`);
          }
          clientRes.writeHead(proxyRes.statusCode || 502, outHeaders);
          clientRes.end(buf);
        }
        release();
      });
      proxyRes.once('close', release);
      proxyRes.once('error', release);
    }
  );

  proxyReq.on('error', (err) => {
    if (!clientRes.headersSent && !clientRes.destroyed) {
      clientRes.writeHead(502, { 'Content-Type': 'application/json' });
      clientRes.end(JSON.stringify({ status: 'error', message: 'Worker error: ' + err.message }));
    }
    release();
  });

  if (bodyBuffer && bodyBuffer.length > 0) {
    proxyReq.write(bodyBuffer);
  }
  proxyReq.end();
}

function warmupWorker(worker, sessionCookie) {
  if (!sessionCookie) return Promise.resolve();
  const paths = ['/modul-c/ekspor/naskah', '/admin/spmi-ami'];
  return paths.reduce((chain, reqPath) => chain.then(() => new Promise((resolve) => {
    const req = http.request(
      {
        host: '127.0.0.1',
        port: worker.port,
        method: 'GET',
        path: reqPath,
        headers: {
          host: `127.0.0.1:${PORT}`,
          cookie: `kerjasama_session=${sessionCookie}`,
          'x-forwarded-for': `10.254.0.${worker.id}`,
          connection: 'close',
        },
        agent: false,
      },
      (res) => {
        res.resume();
        res.once('end', resolve);
        res.once('error', resolve);
      }
    );
    req.on('error', resolve);
    req.setTimeout(10000, () => { req.destroy(); resolve(); });
    req.end();
  })), Promise.resolve());
}

function readFirstPerfSession() {
  const csvPath = path.join(ROOT, 'storage', 'framework', 'sesi-120-user.csv');
  if (!fs.existsSync(csvPath)) return '';
  try {
    const lines = fs.readFileSync(csvPath, 'utf8').split(/\r?\n/).filter(Boolean);
    if (lines.length >= 2) {
      const firstVal = lines[1].split(',')[0].replace(/^"|"$/g, '').trim();
      if (firstVal) return firstVal;
    }
  } catch (_) {}
  return '';
}

async function main() {
  console.log(`Menjalankan ${WORKERS} PHP worker (OPcache ON, Xdebug OFF) untuk KSDAS...`);
  for (let i = 0; i < WORKERS; i++) {
    spawnWorker(i);
  }

  const results = await Promise.all(workers.map(w => waitWorkerReady(w)));
  const readyCount = results.filter(Boolean).length;
  if (readyCount === 0) {
    console.error('Gagal menyalakan PHP worker.');
    cleanup();
    return;
  }

  const warmupCookie = readFirstPerfSession();
  if (warmupCookie) {
    console.log('Memanaskan OPcache & koneksi PostgreSQL pada seluruh worker...');
    await Promise.all(workers.filter(w => w.ready).map(w => warmupWorker(w, warmupCookie)));
  }

  const server = http.createServer((clientReq, clientRes) => {
    const chunks = [];
    const job = { clientReq, clientRes, bodyBuffer: null, aborted: false };
    clientReq.on('aborted', () => { job.aborted = true; });
    clientReq.on('data', (c) => chunks.push(c));
    clientReq.on('end', () => {
      if (job.aborted) return;
      job.bodyBuffer = chunks.length ? Buffer.concat(chunks) : null;
      const w = pickFreeWorker();
      if (w) {
        forwardToWorker(w, job);
      } else {
        queue.push(job);
      }
    });
  });

  server.maxConnections = 2000;
  server.keepAliveTimeout = 60000;
  server.headersTimeout = 65000;

  server.listen(PORT, '127.0.0.1', () => {
    console.log(`SIAP! Server multi-worker KSDAS aktif di http://127.0.0.1:${PORT} (${readyCount}/${WORKERS} worker + OPcache)`);
    console.log('Tekan Ctrl+C untuk menghentikan seluruh worker.');
  });
}

main();
