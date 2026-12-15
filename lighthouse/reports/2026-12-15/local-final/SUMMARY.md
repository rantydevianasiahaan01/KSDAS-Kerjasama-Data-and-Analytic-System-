# Ringkasan Audit Lighthouse — Proyeksi Lokal local-final (2026-12-15)

- **Target URL:** `http://127.0.0.1:18080`
- **Jumlah pengulangan per halaman × perangkat:** 3x (diambil nilai median)
- **Waktu dibuat:** 2026-12-15T13:33:48.299Z

## Tabel Skor Median (Halaman × Kategori × Perangkat)

| Halaman | Peran | Path | Mobile P / A / BP / SEO | Mobile LCP / CLS / TBT / Transfer | Desktop P / A / BP / SEO | Desktop LCP / CLS / TBT / Transfer |
| --- | --- | --- | --- | --- | --- | --- |
| public-login | public | `/auth/login` | 100 / 100 / 100 / 100 | 1.9 s / 0 / 0 ms / 185.4 KiB | 100 / 100 / 100 / 100 | 0.5 s / 0 / 0 ms / 185.4 KiB |
| public-privacy | public | `/legal/privacy` | 100 / 100 / 100 / 100 | 1.7 s / 0 / 0 ms / 114.3 KiB | 100 / 100 / 100 / 100 | 0.4 s / 0 / 0 ms / 114.3 KiB |
| public-terms | public | `/legal/terms` | 100 / 100 / 100 / 100 | 1.7 s / 0 / 0 ms / 117.0 KiB | 100 / 100 / 100 / 100 | 0.4 s / 0 / 0 ms / 117.0 KiB |
| admin-dashboard | admin | `/admin/dashboard` | 89 / 100 / 100 / 100 | 3.2 s / 0 / 140 ms / 394.5 KiB | 99 / 100 / 100 / 100 | 0.8 s / 0 / 0 ms / 372.3 KiB |
| admin-mou-catat | admin | `/admin/mou/catat` | 91 / 100 / 100 / 100 | 3.1 s / 0 / 30 ms / 305.8 KiB | 99 / 100 / 100 / 100 | 0.8 s / 0 / 0 ms / 305.8 KiB |
| admin-laporan-dikti | admin | `/admin/analisis/laporan-dikti` | 91 / 100 / 100 / 100 | 3.0 s / 0 / 140 ms / 290.9 KiB | 99 / 100 / 100 / 100 | 0.7 s / 0 / 0 ms / 291.9 KiB |
| admin-spmi-ami | admin | `/admin/spmi-ami` | 87 / 100 / 100 / 100 | 3.1 s / 0 / 230 ms / 308.7 KiB | 99 / 100 / 100 / 100 | 0.8 s / 0 / 0 ms / 308.7 KiB |
| admin-struktur | admin | `/admin/struktur-organisasi` | 91 / 100 / 100 / 100 | 2.9 s / 0 / 130 ms / 294.8 KiB | 99 / 100 / 100 / 100 | 0.8 s / 0 / 10 ms / 294.8 KiB |
| user-dashboard | user | `/dashboard` | 88 / 100 / 100 / 100 | 3.5 s / 0 / 100 ms / 395.2 KiB | 92 / 100 / 100 / 100 | 1.8 s / 0 / 0 ms / 382.4 KiB |
| user-mou | user | `/mou` | 88 / 100 / 100 / 100 | 3.3 s / 0 / 160 ms / 321.6 KiB | 99 / 100 / 100 / 100 | 0.8 s / 0 / 0 ms / 321.6 KiB |

## Daftar Audit yang Gagal (< 100) beserta Nilainya

### public-login (mobile) — `/auth/login`
- LCP: 1.9 s | CLS: 0 | TBT: 0 ms | Transfer: 185.4 KiB | Final URL: `http://127.0.0.1:18080/auth/login`
  - **[performance] `largest-contentful-paint`** (98/100): Largest Contentful Paint — *1.9 s*
  - **[performance] `network-dependency-tree-insight`** (0/100): Network dependency tree
  - **[performance] `unused-javascript`** (0/100): Reduce unused JavaScript — *Est savings of 40 KiB*
  - **[performance] `bf-cache`** (0/100): Page prevented back/forward cache restoration — *1 failure reason*
  - **[performance] `image-delivery-insight`** (50/100): Improve image delivery — *Est savings of 15 KiB*
  - **[performance] `legacy-javascript`** (50/100): Avoid serving legacy JavaScript to modern browsers — *Est savings of 0 KiB*

### public-login (desktop) — `/auth/login`
- LCP: 0.5 s | CLS: 0 | TBT: 0 ms | Transfer: 185.4 KiB | Final URL: `http://127.0.0.1:18080/auth/login`
  - **[performance] `network-dependency-tree-insight`** (0/100): Network dependency tree
  - **[performance] `bf-cache`** (0/100): Page prevented back/forward cache restoration — *1 failure reason*
  - **[performance] `unused-javascript`** (50/100): Reduce unused JavaScript — *Est savings of 40 KiB*
  - **[performance] `legacy-javascript`** (50/100): Avoid serving legacy JavaScript to modern browsers — *Est savings of 0 KiB*

### public-privacy (mobile) — `/legal/privacy`
- LCP: 1.7 s | CLS: 0 | TBT: 0 ms | Transfer: 114.3 KiB | Final URL: `http://127.0.0.1:18080/legal/privacy`
  - **[performance] `largest-contentful-paint`** (99/100): Largest Contentful Paint — *1.7 s*

### public-terms (mobile) — `/legal/terms`
- LCP: 1.7 s | CLS: 0 | TBT: 0 ms | Transfer: 117.0 KiB | Final URL: `http://127.0.0.1:18080/legal/terms`
  - **[performance] `largest-contentful-paint`** (99/100): Largest Contentful Paint — *1.7 s*

### admin-dashboard (mobile) — `/admin/dashboard`
- LCP: 3.2 s | CLS: 0 | TBT: 140 ms | Transfer: 394.5 KiB | Final URL: `http://127.0.0.1:18080/admin/dashboard`
  - **[performance] `total-blocking-time`** (96/100): Total Blocking Time — *140 ms*
  - **[performance] `largest-contentful-paint`** (71/100): Largest Contentful Paint — *3.2 s*
  - **[performance] `first-contentful-paint`** (75/100): First Contentful Paint — *2.3 s*
  - **[performance] `speed-index`** (99/100): Speed Index — *2.3 s*
  - **[performance] `unused-javascript`** (0/100): Reduce unused JavaScript — *Est savings of 95 KiB*
  - **[performance] `largest-contentful-paint-element`** (0/100): Largest Contentful Paint element — *3,250 ms*
  - **[performance] `bf-cache`** (0/100): Page prevented back/forward cache restoration — *1 failure reason*
  - **[performance] `cache-insight`** (50/100): Use efficient cache lifetimes — *Est savings of 25 KiB*
  - **[performance] `image-delivery-insight`** (50/100): Improve image delivery — *Est savings of 25 KiB*
  - **[performance] `legacy-javascript`** (50/100): Avoid serving legacy JavaScript to modern browsers — *Est savings of 0 KiB*
  - **[performance] `max-potential-fid`** (86/100): Max Potential First Input Delay — *140 ms*
  - **[performance] `interactive`** (94/100): Time to Interactive — *3.2 s*

### admin-dashboard (desktop) — `/admin/dashboard`
- LCP: 0.8 s | CLS: 0 | TBT: 0 ms | Transfer: 372.3 KiB | Final URL: `http://127.0.0.1:18080/admin/dashboard`
  - **[performance] `largest-contentful-paint`** (98/100): Largest Contentful Paint — *0.8 s*
  - **[performance] `first-contentful-paint`** (99/100): First Contentful Paint — *0.6 s*
  - **[performance] `unused-javascript`** (0/100): Reduce unused JavaScript — *Est savings of 95 KiB*
  - **[performance] `bf-cache`** (0/100): Page prevented back/forward cache restoration — *1 failure reason*
  - **[performance] `cache-insight`** (50/100): Use efficient cache lifetimes — *Est savings of 16 KiB*
  - **[performance] `legacy-javascript`** (50/100): Avoid serving legacy JavaScript to modern browsers — *Est savings of 0 KiB*

### admin-mou-catat (mobile) — `/admin/mou/catat`
- LCP: 3.1 s | CLS: 0 | TBT: 30 ms | Transfer: 305.8 KiB | Final URL: `http://127.0.0.1:18080/admin/mou/catat`
  - **[performance] `largest-contentful-paint`** (75/100): Largest Contentful Paint — *3.1 s*
  - **[performance] `first-contentful-paint`** (76/100): First Contentful Paint — *2.2 s*
  - **[performance] `speed-index`** (99/100): Speed Index — *2.2 s*
  - **[performance] `network-dependency-tree-insight`** (0/100): Network dependency tree
  - **[performance] `render-blocking-insight`** (0/100): Render blocking requests — *Est savings of 110 ms*
  - **[performance] `render-blocking-resources`** (0/100): Eliminate render-blocking resources — *Est savings of 110 ms*
  - **[performance] `unused-javascript`** (0/100): Reduce unused JavaScript — *Est savings of 75 KiB*
  - **[performance] `largest-contentful-paint-element`** (0/100): Largest Contentful Paint element — *3,090 ms*
  - **[performance] `bf-cache`** (0/100): Page prevented back/forward cache restoration — *1 failure reason*
  - **[performance] `legacy-javascript`** (50/100): Avoid serving legacy JavaScript to modern browsers — *Est savings of 0 KiB*
  - **[performance] `interactive`** (94/100): Time to Interactive — *3.2 s*
  - **[performance] `max-potential-fid`** (96/100): Max Potential First Input Delay — *100 ms*

### admin-mou-catat (desktop) — `/admin/mou/catat`
- LCP: 0.8 s | CLS: 0 | TBT: 0 ms | Transfer: 305.8 KiB | Final URL: `http://127.0.0.1:18080/admin/mou/catat`
  - **[performance] `largest-contentful-paint`** (98/100): Largest Contentful Paint — *0.8 s*
  - **[performance] `first-contentful-paint`** (99/100): First Contentful Paint — *0.6 s*
  - **[performance] `network-dependency-tree-insight`** (0/100): Network dependency tree
  - **[performance] `unused-javascript`** (0/100): Reduce unused JavaScript — *Est savings of 75 KiB*
  - **[performance] `bf-cache`** (0/100): Page prevented back/forward cache restoration — *1 failure reason*
  - **[performance] `render-blocking-insight`** (50/100): Render blocking requests — *Est savings of 0 ms*
  - **[performance] `render-blocking-resources`** (50/100): Eliminate render-blocking resources — *Est savings of 0 ms*
  - **[performance] `legacy-javascript`** (50/100): Avoid serving legacy JavaScript to modern browsers — *Est savings of 0 KiB*

### admin-laporan-dikti (mobile) — `/admin/analisis/laporan-dikti`
- LCP: 3.0 s | CLS: 0 | TBT: 140 ms | Transfer: 290.9 KiB | Final URL: `http://127.0.0.1:18080/admin/analisis/laporan-dikti`
  - **[performance] `total-blocking-time`** (96/100): Total Blocking Time — *140 ms*
  - **[performance] `largest-contentful-paint`** (77/100): Largest Contentful Paint — *3.0 s*
  - **[performance] `first-contentful-paint`** (76/100): First Contentful Paint — *2.3 s*
  - **[performance] `speed-index`** (99/100): Speed Index — *2.3 s*
  - **[performance] `forced-reflow-insight`** (0/100): Forced reflow
  - **[performance] `unused-javascript`** (0/100): Reduce unused JavaScript — *Est savings of 76 KiB*
  - **[performance] `largest-contentful-paint-element`** (0/100): Largest Contentful Paint element — *3,030 ms*
  - **[performance] `bf-cache`** (0/100): Page prevented back/forward cache restoration — *1 failure reason*
  - **[performance] `legacy-javascript`** (50/100): Avoid serving legacy JavaScript to modern browsers — *Est savings of 0 KiB*
  - **[performance] `max-potential-fid`** (77/100): Max Potential First Input Delay — *170 ms*
  - **[performance] `interactive`** (95/100): Time to Interactive — *3.1 s*

### admin-laporan-dikti (desktop) — `/admin/analisis/laporan-dikti`
- LCP: 0.7 s | CLS: 0 | TBT: 0 ms | Transfer: 291.9 KiB | Final URL: `http://127.0.0.1:18080/admin/analisis/laporan-dikti`
  - **[performance] `largest-contentful-paint`** (98/100): Largest Contentful Paint — *0.7 s*
  - **[performance] `first-contentful-paint`** (99/100): First Contentful Paint — *0.6 s*
  - **[performance] `forced-reflow-insight`** (0/100): Forced reflow
  - **[performance] `unused-javascript`** (0/100): Reduce unused JavaScript — *Est savings of 75 KiB*
  - **[performance] `bf-cache`** (0/100): Page prevented back/forward cache restoration — *1 failure reason*
  - **[performance] `legacy-javascript`** (50/100): Avoid serving legacy JavaScript to modern browsers — *Est savings of 0 KiB*

### admin-spmi-ami (mobile) — `/admin/spmi-ami`
- LCP: 3.1 s | CLS: 0 | TBT: 230 ms | Transfer: 308.7 KiB | Final URL: `http://127.0.0.1:18080/admin/spmi-ami`
  - **[performance] `total-blocking-time`** (87/100): Total Blocking Time — *230 ms*
  - **[performance] `largest-contentful-paint`** (76/100): Largest Contentful Paint — *3.1 s*
  - **[performance] `first-contentful-paint`** (71/100): First Contentful Paint — *2.4 s*
  - **[performance] `speed-index`** (98/100): Speed Index — *2.4 s*
  - **[performance] `unused-javascript`** (0/100): Reduce unused JavaScript — *Est savings of 76 KiB*
  - **[performance] `largest-contentful-paint-element`** (0/100): Largest Contentful Paint element — *3,060 ms*
  - **[performance] `bf-cache`** (0/100): Page prevented back/forward cache restoration — *1 failure reason*
  - **[performance] `legacy-javascript`** (50/100): Avoid serving legacy JavaScript to modern browsers — *Est savings of 0 KiB*
  - **[performance] `max-potential-fid`** (72/100): Max Potential First Input Delay — *180 ms*
  - **[performance] `interactive`** (92/100): Time to Interactive — *3.5 s*

### admin-spmi-ami (desktop) — `/admin/spmi-ami`
- LCP: 0.8 s | CLS: 0 | TBT: 0 ms | Transfer: 308.7 KiB | Final URL: `http://127.0.0.1:18080/admin/spmi-ami`
  - **[performance] `largest-contentful-paint`** (97/100): Largest Contentful Paint — *0.8 s*
  - **[performance] `first-contentful-paint`** (99/100): First Contentful Paint — *0.6 s*
  - **[performance] `unused-javascript`** (0/100): Reduce unused JavaScript — *Est savings of 76 KiB*
  - **[performance] `bf-cache`** (0/100): Page prevented back/forward cache restoration — *1 failure reason*
  - **[performance] `legacy-javascript`** (50/100): Avoid serving legacy JavaScript to modern browsers — *Est savings of 0 KiB*

### admin-struktur (mobile) — `/admin/struktur-organisasi`
- LCP: 2.9 s | CLS: 0 | TBT: 130 ms | Transfer: 294.8 KiB | Final URL: `http://127.0.0.1:18080/admin/struktur-organisasi`
  - **[performance] `total-blocking-time`** (96/100): Total Blocking Time — *130 ms*
  - **[performance] `largest-contentful-paint`** (80/100): Largest Contentful Paint — *2.9 s*
  - **[performance] `first-contentful-paint`** (77/100): First Contentful Paint — *2.2 s*
  - **[performance] `speed-index`** (99/100): Speed Index — *2.2 s*
  - **[performance] `unused-javascript`** (0/100): Reduce unused JavaScript — *Est savings of 75 KiB*
  - **[performance] `largest-contentful-paint-element`** (0/100): Largest Contentful Paint element — *2,930 ms*
  - **[performance] `bf-cache`** (0/100): Page prevented back/forward cache restoration — *1 failure reason*
  - **[performance] `legacy-javascript`** (50/100): Avoid serving legacy JavaScript to modern browsers — *Est savings of 0 KiB*
  - **[performance] `max-potential-fid`** (92/100): Max Potential First Input Delay — *120 ms*
  - **[performance] `interactive`** (94/100): Time to Interactive — *3.2 s*

### admin-struktur (desktop) — `/admin/struktur-organisasi`
- LCP: 0.8 s | CLS: 0 | TBT: 10 ms | Transfer: 294.8 KiB | Final URL: `http://127.0.0.1:18080/admin/struktur-organisasi`
  - **[performance] `largest-contentful-paint`** (98/100): Largest Contentful Paint — *0.8 s*
  - **[performance] `first-contentful-paint`** (99/100): First Contentful Paint — *0.6 s*
  - **[performance] `speed-index`** (99/100): Speed Index — *0.8 s*
  - **[performance] `unused-javascript`** (0/100): Reduce unused JavaScript — *Est savings of 75 KiB*
  - **[performance] `bf-cache`** (0/100): Page prevented back/forward cache restoration — *1 failure reason*
  - **[performance] `legacy-javascript`** (50/100): Avoid serving legacy JavaScript to modern browsers — *Est savings of 0 KiB*

### user-dashboard (mobile) — `/dashboard`
- LCP: 3.5 s | CLS: 0 | TBT: 100 ms | Transfer: 395.2 KiB | Final URL: `http://127.0.0.1:18080/dashboard`
  - **[performance] `total-blocking-time`** (98/100): Total Blocking Time — *100 ms*
  - **[performance] `largest-contentful-paint`** (65/100): Largest Contentful Paint — *3.5 s*
  - **[performance] `first-contentful-paint`** (78/100): First Contentful Paint — *2.2 s*
  - **[performance] `speed-index`** (99/100): Speed Index — *2.2 s*
  - **[performance] `unused-javascript`** (0/100): Reduce unused JavaScript — *Est savings of 95 KiB*
  - **[performance] `largest-contentful-paint-element`** (0/100): Largest Contentful Paint element — *3,450 ms*
  - **[performance] `bf-cache`** (0/100): Page prevented back/forward cache restoration — *1 failure reason*
  - **[performance] `cache-insight`** (50/100): Use efficient cache lifetimes — *Est savings of 25 KiB*
  - **[performance] `image-delivery-insight`** (50/100): Improve image delivery — *Est savings of 25 KiB*
  - **[performance] `legacy-javascript`** (50/100): Avoid serving legacy JavaScript to modern browsers — *Est savings of 0 KiB*
  - **[performance] `max-potential-fid`** (90/100): Max Potential First Input Delay — *130 ms*
  - **[performance] `interactive`** (92/100): Time to Interactive — *3.5 s*

### user-dashboard (desktop) — `/dashboard`
- LCP: 1.8 s | CLS: 0 | TBT: 0 ms | Transfer: 382.4 KiB | Final URL: `http://127.0.0.1:18080/dashboard`
  - **[performance] `largest-contentful-paint`** (68/100): Largest Contentful Paint — *1.8 s*
  - **[performance] `first-contentful-paint`** (99/100): First Contentful Paint — *0.5 s*
  - **[performance] `speed-index`** (99/100): Speed Index — *0.8 s*
  - **[performance] `lcp-discovery-insight`** (0/100): LCP request discovery
  - **[performance] `unused-javascript`** (0/100): Reduce unused JavaScript — *Est savings of 95 KiB*
  - **[performance] `prioritize-lcp-image`** (0/100): Preload Largest Contentful Paint image — *Est savings of 550 ms*
  - **[performance] `largest-contentful-paint-element`** (0/100): Largest Contentful Paint element — *1,840 ms*
  - **[performance] `bf-cache`** (0/100): Page prevented back/forward cache restoration — *1 failure reason*
  - **[performance] `cache-insight`** (50/100): Use efficient cache lifetimes — *Est savings of 20 KiB*
  - **[performance] `legacy-javascript`** (50/100): Avoid serving legacy JavaScript to modern browsers — *Est savings of 0 KiB*
  - **[performance] `interactive`** (97/100): Time to Interactive — *1.8 s*

### user-mou (mobile) — `/mou`
- LCP: 3.3 s | CLS: 0 | TBT: 160 ms | Transfer: 321.6 KiB | Final URL: `http://127.0.0.1:18080/mou`
  - **[performance] `total-blocking-time`** (94/100): Total Blocking Time — *160 ms*
  - **[performance] `largest-contentful-paint`** (69/100): Largest Contentful Paint — *3.3 s*
  - **[performance] `first-contentful-paint`** (73/100): First Contentful Paint — *2.3 s*
  - **[performance] `speed-index`** (98/100): Speed Index — *2.3 s*
  - **[performance] `network-dependency-tree-insight`** (0/100): Network dependency tree
  - **[performance] `unused-javascript`** (0/100): Reduce unused JavaScript — *Est savings of 75 KiB*
  - **[performance] `largest-contentful-paint-element`** (0/100): Largest Contentful Paint element — *3,320 ms*
  - **[performance] `bf-cache`** (0/100): Page prevented back/forward cache restoration — *1 failure reason*
  - **[performance] `render-blocking-insight`** (50/100): Render blocking requests
  - **[performance] `render-blocking-resources`** (50/100): Eliminate render-blocking resources — *Est savings of 0 ms*
  - **[performance] `legacy-javascript`** (50/100): Avoid serving legacy JavaScript to modern browsers — *Est savings of 0 KiB*
  - **[performance] `max-potential-fid`** (89/100): Max Potential First Input Delay — *130 ms*
  - **[performance] `interactive`** (92/100): Time to Interactive — *3.5 s*

### user-mou (desktop) — `/mou`
- LCP: 0.8 s | CLS: 0 | TBT: 0 ms | Transfer: 321.6 KiB | Final URL: `http://127.0.0.1:18080/mou`
  - **[performance] `largest-contentful-paint`** (97/100): Largest Contentful Paint — *0.8 s*
  - **[performance] `first-contentful-paint`** (99/100): First Contentful Paint — *0.6 s*
  - **[performance] `network-dependency-tree-insight`** (0/100): Network dependency tree
  - **[performance] `unused-javascript`** (0/100): Reduce unused JavaScript — *Est savings of 75 KiB*
  - **[performance] `bf-cache`** (0/100): Page prevented back/forward cache restoration — *1 failure reason*
  - **[performance] `render-blocking-insight`** (50/100): Render blocking requests
  - **[performance] `render-blocking-resources`** (50/100): Eliminate render-blocking resources — *Est savings of 0 ms*
  - **[performance] `legacy-javascript`** (50/100): Avoid serving legacy JavaScript to modern browsers — *Est savings of 0 KiB*

