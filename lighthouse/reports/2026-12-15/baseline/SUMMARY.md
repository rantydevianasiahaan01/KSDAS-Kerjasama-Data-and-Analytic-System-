# Ringkasan Audit Lighthouse — Remote baseline (2026-12-15)

- **Target URL:** `https://kerjasama.del.ac.id`
- **Jumlah pengulangan per halaman × perangkat:** 3x (diambil nilai median)
- **Waktu dibuat:** 2026-12-15T11:16:32.566Z

## Tabel Skor Median (Halaman × Kategori × Perangkat)

| Halaman | Peran | Path | Mobile P / A / BP / SEO | Mobile LCP / CLS / TBT / Transfer | Desktop P / A / BP / SEO | Desktop LCP / CLS / TBT / Transfer |
| --- | --- | --- | --- | --- | --- | --- |
| public-login | public | `/auth/login` | 79 / 95 / 100 / 92 | 3.7 s / 0 / 0 ms / 598.9 KiB | 100 / 95 / 100 / 92 | 0.6 s / 0 / 0 ms / 599.0 KiB |
| public-privacy | public | `/legal/privacy` | 94 / 90 / 100 / 92 | 2.7 s / 0 / 0 ms / 510.9 KiB | 99 / 90 / 100 / 92 | 0.8 s / 0.002 / 0 ms / 510.1 KiB |
| public-terms | public | `/legal/terms` | 86 / 90 / 100 / 92 | 3.3 s / 0.001 / 0 ms / 513.0 KiB | 99 / 90 / 100 / 92 | 0.8 s / 0.008 / 0 ms / 513.0 KiB |
| public-partnerships | public | `/national-partnerships` | 91 / 100 / 96 / 92 | 3.4 s / 0 / 0 ms / 252.6 KiB | 99 / 100 / 100 / 92 | 0.9 s / 0 / 20 ms / 298.9 KiB |
| public-tokens | public | `/dev/tokens` | 98 / 100 / 100 / 100 | 1.9 s / 0 / 20 ms / 270.2 KiB | 100 / 100 / 100 / 100 | 0.4 s / 0 / 0 ms / 270.2 KiB |
| admin-dashboard | admin | `/admin/dashboard` | 91 / 100 / 100 / 100 | 3.0 s / 0 / 100 ms / 409.9 KiB | 100 / 97 / 100 / 100 | 0.6 s / 0 / 0 ms / 421.3 KiB |
| admin-mou | admin | `/admin/mou` | 95 / 100 / 100 / 100 | 2.5 s / 0 / 70 ms / 352.8 KiB | 100 / 100 / 100 / 100 | 0.6 s / 0 / 0 ms / 352.8 KiB |
| admin-mou-catat | admin | `/admin/mou/catat` | 96 / 97 / 96 / 100 | 2.5 s / 0 / 40 ms / 349.1 KiB | 100 / 97 / 100 / 100 | 0.6 s / 0 / 0 ms / 349.0 KiB |
| admin-mou-impor | admin | `/admin/mou/impor` | 95 / 96 / 96 / 100 | 2.5 s / 0 / 50 ms / 340.2 KiB | 100 / 96 / 100 / 100 | 0.6 s / 0 / 0 ms / 340.2 KiB |
| admin-mou-detail | admin | `/admin/mou/1` | 95 / 100 / 100 / 100 | 2.5 s / 0 / 50 ms / 357.2 KiB | 100 / 100 / 100 / 100 | 0.6 s / 0 / 0 ms / 357.2 KiB |
| admin-mou-adendum | admin | `/admin/mou/1/adendum` | 96 / 100 / 100 / 100 | 2.5 s / 0 / 20 ms / 344.0 KiB | 100 / 100 / 100 / 100 | 0.5 s / 0 / 0 ms / 344.0 KiB |
| admin-mou-edit | admin | `/admin/mou/1/edit` | 96 / 100 / 100 / 100 | 2.5 s / 0 / 10 ms / 347.7 KiB | 100 / 100 / 100 / 100 | 0.5 s / 0 / 0 ms / 347.7 KiB |
| admin-mou-draf | admin | `/admin/mou/1/lanjutkan-draf` | 96 / 100 / 100 / 100 | 2.5 s / 0 / 0 ms / 349.3 KiB | 85 / 100 / 100 / 100 | 1.2 s / 0 / 0 ms / 349.3 KiB |
| admin-pks | admin | `/admin/pks` | 68 / 100 / 100 / 100 | 4.6 s / 0 / 20 ms / 354.8 KiB | 66 / 100 / 100 / 100 | 2.7 s / 0 / 0 ms / 354.0 KiB |
| admin-pks-catat | admin | `/admin/pks/catat` | 86 / 97 / 96 / 100 | 2.3 s / 0 / 50 ms / 350.2 KiB | 76 / 97 / 100 / 100 | 1.9 s / 0 / 0 ms / 351.1 KiB |
| admin-pks-impor | admin | `/admin/pks/impor` | 71 / 96 / 96 / 100 | 3.9 s / 0 / 10 ms / 342.6 KiB | 72 / 96 / 100 / 100 | 2.1 s / 0 / 0 ms / 341.7 KiB |
| admin-pks-detail | admin | `/admin/pks/1` | 69 / 100 / 100 / 100 | 5.2 s / 0 / 10 ms / 359.2 KiB | 71 / 100 / 100 / 100 | 2.3 s / 0 / 0 ms / 359.2 KiB |
| admin-ia | admin | `/admin/ia` | 67 / 100 / 100 / 100 | 4.5 s / 0 / 20 ms / 355.1 KiB | 68 / 100 / 100 / 100 | 2.5 s / 0 / 0 ms / 356.0 KiB |
| admin-ia-catat | admin | `/admin/ia/catat` | 70 / 97 / 96 / 100 | 4.1 s / 0 / 20 ms / 352.4 KiB | 86 / 97 / 100 / 100 | 1.2 s / 0 / 0 ms / 352.3 KiB |
| admin-ia-impor | admin | `/admin/ia/impor` | 82 / 96 / 96 / 100 | 2.9 s / 0 / 30 ms / 343.8 KiB | 77 / 96 / 100 / 100 | 1.8 s / 0 / 0 ms / 343.8 KiB |
| admin-ia-detail | admin | `/admin/ia/1` | 61 / 100 / 100 / 100 | 6.3 s / 0 / 70 ms / 360.4 KiB | 63 / 100 / 100 / 100 | 3.2 s / 0 / 0 ms / 360.4 KiB |
| admin-analisis | admin | `/admin/analisis` | 78 / 100 / 100 / 100 | 3.2 s / 0 / 60 ms / 353.6 KiB | 81 / 100 / 100 / 100 | 1.5 s / 0 / 0 ms / 354.4 KiB |
| admin-laporan-dikti | admin | `/admin/analisis/laporan-dikti` | 73 / 100 / 100 / 90 | 3.1 s / 0.136 / 110 ms / 336.7 KiB | 85 / 100 / 100 / 100 | 0.6 s / 0.127 / 10 ms / 335.9 KiB |
| admin-bukti-manfaat | admin | `/admin/bukti-manfaat` | 95 / 100 / 100 / 100 | 2.6 s / 0 / 40 ms / 296.7 KiB | 100 / 100 / 100 / 100 | 0.6 s / 0 / 0 ms / 296.7 KiB |
| admin-spmi-ami | admin | `/admin/spmi-ami` | 95 / 98 / 100 / 100 | 2.6 s / 0 / 80 ms / 354.2 KiB | 100 / 99 / 100 / 100 | 0.6 s / 0 / 0 ms / 354.1 KiB |
| admin-spmi-ami-impor | admin | `/admin/spmi-ami/impor` | 94 / 100 / 100 / 100 | 2.7 s / 0 / 100 ms / 340.4 KiB | 100 / 100 / 100 / 100 | 0.5 s / 0 / 0 ms / 340.4 KiB |
| admin-struktur | admin | `/admin/struktur-organisasi` | 94 / 94 / 96 / 100 | 2.6 s / 0 / 80 ms / 292.3 KiB | 100 / 95 / 100 / 100 | 0.6 s / 0 / 0 ms / 292.3 KiB |
| admin-panduan | admin | `/admin/panduan-sop` | 94 / 100 / 100 / 100 | 2.6 s / 0 / 110 ms / 287.2 KiB | 100 / 100 / 100 / 100 | 0.6 s / 0 / 0 ms / 287.1 KiB |
| admin-hak-akses | admin | `/admin/hak-akses` | 95 / 100 / 100 / 100 | 2.5 s / 0 / 60 ms / 291.3 KiB | 100 / 100 / 100 / 100 | 0.6 s / 0 / 0 ms / 291.3 KiB |
| admin-riwayat | admin | `/admin/riwayat` | 96 / 100 / 100 / 100 | 2.4 s / 0 / 70 ms / 330.0 KiB | 100 / 100 / 100 / 100 | 0.6 s / 0 / 0 ms / 330.0 KiB |
| user-dashboard | user | `/dashboard` | 74 / 100 / 96 / 100 | 3.9 s / 0 / 130 ms / 549.4 KiB | 99 / 100 / 100 / 100 | 1.0 s / 0 / 0 ms / 568.6 KiB |
| user-mou | user | `/mou` | 96 / 100 / 96 / 100 | 2.5 s / 0 / 20 ms / 366.2 KiB | 100 / 97 / 100 / 100 | 0.6 s / 0 / 0 ms / 366.2 KiB |
| user-pks | user | `/pks` | 96 / 100 / 96 / 100 | 2.5 s / 0 / 20 ms / 367.6 KiB | 100 / 97 / 100 / 100 | 0.6 s / 0 / 0 ms / 367.7 KiB |
| user-ia | user | `/ia` | 94 / 100 / 96 / 100 | 2.6 s / 0 / 80 ms / 368.6 KiB | 100 / 97 / 100 / 100 | 0.6 s / 0 / 0 ms / 368.5 KiB |
| user-analisis | user | `/analisis` | 96 / 100 / 100 / 100 | 2.5 s / 0 / 20 ms / 352.7 KiB | 100 / 100 / 100 / 100 | 0.6 s / 0 / 0 ms / 352.7 KiB |
| user-laporan-dikti | user | `/analisis/laporan-dikti` | 96 / 100 / 100 / 100 | 2.4 s / 0 / 30 ms / 335.3 KiB | 86 / 100 / 100 / 100 | 1.2 s / 0 / 0 ms / 336.2 KiB |
| user-bukti-manfaat | user | `/bukti-manfaat` | 64 / 100 / 100 / 100 | 5.2 s / 0 / 30 ms / 296.7 KiB | 76 / 100 / 100 / 100 | 1.9 s / 0 / 0 ms / 297.5 KiB |
| user-komentar-naskah | user | `/komentar-naskah` | 82 / 100 / 96 / 100 | 2.9 s / 0 / 10 ms / 330.8 KiB | 86 / 100 / 100 / 100 | 1.1 s / 0 / 0 ms / 330.7 KiB |
| user-spmi-ami | user | `/spmi-ami` | 71 / 100 / 100 / 100 | 4.0 s / 0 / 40 ms / 351.7 KiB | 65 / 100 / 100 / 100 | 2.8 s / 0 / 0 ms / 351.7 KiB |
| user-struktur | user | `/struktur-organisasi` | 65 / 94 / 96 / 100 | 4.6 s / 0 / 100 ms / 292.3 KiB | 85 / 95 / 100 / 100 | 1.3 s / 0 / 0 ms / 292.3 KiB |
| user-panduan | user | `/panduan-sop` | 77 / 100 / 100 / 100 | 3.3 s / 0 / 60 ms / 286.1 KiB | 70 / 100 / 100 / 100 | 2.3 s / 0 / 0 ms / 286.1 KiB |
| user-petunjuk | user | `/petunjuk` | 80 / 100 / 100 / 100 | 3.1 s / 0 / 20 ms / 271.4 KiB | 88 / 100 / 100 / 100 | 0.9 s / 0 / 0 ms / 270.5 KiB |

## Daftar Audit yang Gagal (< 100) beserta Nilainya

### public-login (mobile) — `/auth/login`
- LCP: 3.7 s | CLS: 0 | TBT: 0 ms | Transfer: 598.9 KiB | Final URL: `https://kerjasama.del.ac.id/auth/login`
  - **[performance] `largest-contentful-paint`** (58/100): Largest Contentful Paint — *3.7 s*
  - **[performance] `speed-index`** (19/100): Speed Index — *8.4 s*
  - **[performance] `first-contentful-paint`** (75/100): First Contentful Paint — *2.3 s*
  - **[accessibility] `target-size`** (0/100): Touch targets do not have sufficient size or spacing.
  - **[seo] `meta-description`** (0/100): Document does not have a meta description
  - **[performance] `image-delivery-insight`** (0/100): Improve image delivery — *Est savings of 81 KiB*
  - **[performance] `lcp-discovery-insight`** (0/100): LCP request discovery
  - **[performance] `network-dependency-tree-insight`** (0/100): Network dependency tree
  - **[performance] `unminified-javascript`** (0/100): Minify JavaScript — *Est savings of 24 KiB*
  - **[performance] `unused-javascript`** (0/100): Reduce unused JavaScript — *Est savings of 70 KiB*
  - **[performance] `modern-image-formats`** (0/100): Serve images in next-gen formats — *Est savings of 74 KiB*
  - **[performance] `largest-contentful-paint-element`** (0/100): Largest Contentful Paint element — *3,700 ms*
  - **[performance] `bf-cache`** (0/100): Page prevented back/forward cache restoration — *1 failure reason*
  - **[performance] `cache-insight`** (50/100): Use efficient cache lifetimes — *Est savings of 0 KiB*
  - **[performance] `uses-responsive-images`** (50/100): Properly size images — *Est savings of 29 KiB*
  - **[performance] `legacy-javascript`** (50/100): Avoid serving legacy JavaScript to modern browsers — *Est savings of 0 KiB*
  - **[performance] `uses-long-cache-ttl`** (50/100): Serve static assets with an efficient cache policy — *3 resources found*
  - **[performance] `interactive`** (90/100): Time to Interactive — *3.7 s*

### public-login (desktop) — `/auth/login`
- LCP: 0.6 s | CLS: 0 | TBT: 0 ms | Transfer: 599.0 KiB | Final URL: `https://kerjasama.del.ac.id/auth/login`
  - **[accessibility] `target-size`** (0/100): Touch targets do not have sufficient size or spacing.
  - **[seo] `meta-description`** (0/100): Document does not have a meta description
  - **[performance] `image-delivery-insight`** (0/100): Improve image delivery — *Est savings of 81 KiB*
  - **[performance] `lcp-discovery-insight`** (0/100): LCP request discovery
  - **[performance] `network-dependency-tree-insight`** (0/100): Network dependency tree
  - **[performance] `unused-javascript`** (0/100): Reduce unused JavaScript — *Est savings of 70 KiB*
  - **[performance] `modern-image-formats`** (0/100): Serve images in next-gen formats — *Est savings of 74 KiB*
  - **[performance] `bf-cache`** (0/100): Page prevented back/forward cache restoration — *1 failure reason*
  - **[performance] `cache-insight`** (50/100): Use efficient cache lifetimes — *Est savings of 0 KiB*
  - **[performance] `uses-responsive-images`** (50/100): Properly size images — *Est savings of 30 KiB*
  - **[performance] `unminified-javascript`** (50/100): Minify JavaScript — *Est savings of 24 KiB*
  - **[performance] `legacy-javascript`** (50/100): Avoid serving legacy JavaScript to modern browsers — *Est savings of 0 KiB*
  - **[performance] `uses-long-cache-ttl`** (50/100): Serve static assets with an efficient cache policy — *3 resources found*

### public-privacy (mobile) — `/legal/privacy`
- LCP: 2.7 s | CLS: 0 | TBT: 0 ms | Transfer: 510.9 KiB | Final URL: `https://kerjasama.del.ac.id/legal/privacy`
  - **[performance] `largest-contentful-paint`** (85/100): Largest Contentful Paint — *2.7 s*
  - **[performance] `first-contentful-paint`** (79/100): First Contentful Paint — *2.2 s*
  - **[performance] `speed-index`** (99/100): Speed Index — *2.2 s*
  - **[accessibility] `color-contrast`** (0/100): Background and foreground colors do not have a sufficient contrast ratio.
  - **[accessibility] `heading-order`** (0/100): Heading elements are not in a sequentially-descending order
  - **[seo] `meta-description`** (0/100): Document does not have a meta description
  - **[performance] `cache-insight`** (0/100): Use efficient cache lifetimes — *Est savings of 103 KiB*
  - **[performance] `image-delivery-insight`** (0/100): Improve image delivery — *Est savings of 169 KiB*
  - **[performance] `network-dependency-tree-insight`** (0/100): Network dependency tree
  - **[performance] `render-blocking-insight`** (0/100): Render blocking requests — *Est savings of 1,350 ms*
  - **[performance] `render-blocking-resources`** (0/100): Eliminate render-blocking resources — *Est savings of 1,360 ms*
  - **[performance] `unminified-css`** (0/100): Minify CSS — *Est savings of 24 KiB*
  - **[performance] `unused-css-rules`** (0/100): Reduce unused CSS — *Est savings of 100 KiB*
  - **[performance] `modern-image-formats`** (0/100): Serve images in next-gen formats — *Est savings of 143 KiB*
  - **[performance] `uses-rel-preconnect`** (0/100): Preconnect to required origins — *Est savings of 240 ms*
  - **[performance] `largest-contentful-paint-element`** (0/100): Largest Contentful Paint element — *2,720 ms*
  - **[performance] `uses-long-cache-ttl`** (50/100): Serve static assets with an efficient cache policy — *4 resources found*
  - **[performance] `unsized-images`** (50/100): Image elements do not have explicit `width` and `height`
  - **[performance] `interactive`** (97/100): Time to Interactive — *2.7 s*

### public-privacy (desktop) — `/legal/privacy`
- LCP: 0.8 s | CLS: 0.002 | TBT: 0 ms | Transfer: 510.1 KiB | Final URL: `https://kerjasama.del.ac.id/legal/privacy`
  - **[performance] `largest-contentful-paint`** (98/100): Largest Contentful Paint — *0.8 s*
  - **[performance] `first-contentful-paint`** (94/100): First Contentful Paint — *0.8 s*
  - **[performance] `speed-index`** (99/100): Speed Index — *0.8 s*
  - **[accessibility] `color-contrast`** (0/100): Background and foreground colors do not have a sufficient contrast ratio.
  - **[accessibility] `heading-order`** (0/100): Heading elements are not in a sequentially-descending order
  - **[seo] `meta-description`** (0/100): Document does not have a meta description
  - **[performance] `cache-insight`** (0/100): Use efficient cache lifetimes — *Est savings of 103 KiB*
  - **[performance] `network-dependency-tree-insight`** (0/100): Network dependency tree
  - **[performance] `render-blocking-insight`** (0/100): Render blocking requests — *Est savings of 590 ms*
  - **[performance] `render-blocking-resources`** (0/100): Eliminate render-blocking resources — *Est savings of 590 ms*
  - **[performance] `unminified-css`** (0/100): Minify CSS — *Est savings of 24 KiB*
  - **[performance] `unused-css-rules`** (0/100): Reduce unused CSS — *Est savings of 100 KiB*
  - **[performance] `image-delivery-insight`** (50/100): Improve image delivery — *Est savings of 169 KiB*
  - **[performance] `modern-image-formats`** (50/100): Serve images in next-gen formats — *Est savings of 143 KiB*
  - **[performance] `uses-long-cache-ttl`** (50/100): Serve static assets with an efficient cache policy — *4 resources found*
  - **[performance] `unsized-images`** (50/100): Image elements do not have explicit `width` and `height`

### public-terms (mobile) — `/legal/terms`
- LCP: 3.3 s | CLS: 0.001 | TBT: 0 ms | Transfer: 513.0 KiB | Final URL: `https://kerjasama.del.ac.id/legal/terms`
  - **[performance] `largest-contentful-paint`** (69/100): Largest Contentful Paint — *3.3 s*
  - **[performance] `first-contentful-paint`** (48/100): First Contentful Paint — *3.1 s*
  - **[performance] `speed-index`** (93/100): Speed Index — *3.1 s*
  - **[accessibility] `color-contrast`** (0/100): Background and foreground colors do not have a sufficient contrast ratio.
  - **[accessibility] `heading-order`** (0/100): Heading elements are not in a sequentially-descending order
  - **[seo] `meta-description`** (0/100): Document does not have a meta description
  - **[performance] `cache-insight`** (0/100): Use efficient cache lifetimes — *Est savings of 103 KiB*
  - **[performance] `image-delivery-insight`** (0/100): Improve image delivery — *Est savings of 169 KiB*
  - **[performance] `network-dependency-tree-insight`** (0/100): Network dependency tree
  - **[performance] `render-blocking-insight`** (0/100): Render blocking requests — *Est savings of 2,280 ms*
  - **[performance] `render-blocking-resources`** (0/100): Eliminate render-blocking resources — *Est savings of 2,290 ms*
  - **[performance] `unminified-css`** (0/100): Minify CSS — *Est savings of 24 KiB*
  - **[performance] `unused-css-rules`** (0/100): Reduce unused CSS — *Est savings of 100 KiB*
  - **[performance] `modern-image-formats`** (0/100): Serve images in next-gen formats — *Est savings of 143 KiB*
  - **[performance] `largest-contentful-paint-element`** (0/100): Largest Contentful Paint element — *3,310 ms*
  - **[performance] `uses-long-cache-ttl`** (50/100): Serve static assets with an efficient cache policy — *4 resources found*
  - **[performance] `unsized-images`** (50/100): Image elements do not have explicit `width` and `height`
  - **[performance] `interactive`** (94/100): Time to Interactive — *3.3 s*

### public-terms (desktop) — `/legal/terms`
- LCP: 0.8 s | CLS: 0.008 | TBT: 0 ms | Transfer: 513.0 KiB | Final URL: `https://kerjasama.del.ac.id/legal/terms`
  - **[performance] `largest-contentful-paint`** (98/100): Largest Contentful Paint — *0.8 s*
  - **[performance] `first-contentful-paint`** (94/100): First Contentful Paint — *0.8 s*
  - **[performance] `speed-index`** (99/100): Speed Index — *0.8 s*
  - **[accessibility] `color-contrast`** (0/100): Background and foreground colors do not have a sufficient contrast ratio.
  - **[accessibility] `heading-order`** (0/100): Heading elements are not in a sequentially-descending order
  - **[seo] `meta-description`** (0/100): Document does not have a meta description
  - **[performance] `cache-insight`** (0/100): Use efficient cache lifetimes — *Est savings of 103 KiB*
  - **[performance] `network-dependency-tree-insight`** (0/100): Network dependency tree
  - **[performance] `render-blocking-insight`** (0/100): Render blocking requests — *Est savings of 580 ms*
  - **[performance] `render-blocking-resources`** (0/100): Eliminate render-blocking resources — *Est savings of 590 ms*
  - **[performance] `unminified-css`** (0/100): Minify CSS — *Est savings of 24 KiB*
  - **[performance] `unused-css-rules`** (0/100): Reduce unused CSS — *Est savings of 100 KiB*
  - **[performance] `image-delivery-insight`** (50/100): Improve image delivery — *Est savings of 169 KiB*
  - **[performance] `modern-image-formats`** (50/100): Serve images in next-gen formats — *Est savings of 143 KiB*
  - **[performance] `uses-long-cache-ttl`** (50/100): Serve static assets with an efficient cache policy — *4 resources found*
  - **[performance] `unsized-images`** (50/100): Image elements do not have explicit `width` and `height`

### public-partnerships (mobile) — `/national-partnerships`
- LCP: 3.4 s | CLS: 0 | TBT: 0 ms | Transfer: 252.6 KiB | Final URL: `https://kerjasama.del.ac.id/national-partnerships`
  - **[performance] `largest-contentful-paint`** (67/100): Largest Contentful Paint — *3.4 s*
  - **[performance] `first-contentful-paint`** (95/100): First Contentful Paint — *1.6 s*
  - **[best-practices] `image-size-responsive`** (0/100): Serves images with low resolution
  - **[seo] `meta-description`** (0/100): Document does not have a meta description
  - **[performance] `cache-insight`** (0/100): Use efficient cache lifetimes — *Est savings of 44 KiB*
  - **[performance] `image-delivery-insight`** (0/100): Improve image delivery — *Est savings of 30 KiB*
  - **[performance] `lcp-discovery-insight`** (0/100): LCP request discovery
  - **[performance] `network-dependency-tree-insight`** (0/100): Network dependency tree
  - **[performance] `render-blocking-insight`** (0/100): Render blocking requests — *Est savings of 790 ms*
  - **[performance] `render-blocking-resources`** (0/100): Eliminate render-blocking resources — *Est savings of 800 ms*
  - **[performance] `unminified-javascript`** (0/100): Minify JavaScript — *Est savings of 24 KiB*
  - **[performance] `unused-javascript`** (0/100): Reduce unused JavaScript — *Est savings of 104 KiB*
  - **[performance] `modern-image-formats`** (0/100): Serve images in next-gen formats — *Est savings of 30 KiB*
  - **[performance] `prioritize-lcp-image`** (0/100): Preload Largest Contentful Paint image — *Est savings of 780 ms*
  - **[performance] `largest-contentful-paint-element`** (0/100): Largest Contentful Paint element — *3,390 ms*
  - **[performance] `bf-cache`** (0/100): Page prevented back/forward cache restoration — *1 failure reason*
  - **[performance] `legacy-javascript`** (50/100): Avoid serving legacy JavaScript to modern browsers — *Est savings of 0 KiB*
  - **[performance] `interactive`** (93/100): Time to Interactive — *3.4 s*

### public-partnerships (desktop) — `/national-partnerships`
- LCP: 0.9 s | CLS: 0 | TBT: 20 ms | Transfer: 298.9 KiB | Final URL: `https://kerjasama.del.ac.id/national-partnerships`
  - **[performance] `largest-contentful-paint`** (96/100): Largest Contentful Paint — *0.9 s*
  - **[performance] `first-contentful-paint`** (99/100): First Contentful Paint — *0.5 s*
  - **[seo] `meta-description`** (0/100): Document does not have a meta description
  - **[performance] `cache-insight`** (0/100): Use efficient cache lifetimes — *Est savings of 63 KiB*
  - **[performance] `lcp-discovery-insight`** (0/100): LCP request discovery
  - **[performance] `network-dependency-tree-insight`** (0/100): Network dependency tree
  - **[performance] `render-blocking-insight`** (0/100): Render blocking requests — *Est savings of 320 ms*
  - **[performance] `render-blocking-resources`** (0/100): Eliminate render-blocking resources — *Est savings of 320 ms*
  - **[performance] `unused-javascript`** (0/100): Reduce unused JavaScript — *Est savings of 104 KiB*
  - **[performance] `modern-image-formats`** (0/100): Serve images in next-gen formats — *Est savings of 30 KiB*
  - **[performance] `prioritize-lcp-image`** (0/100): Preload Largest Contentful Paint image — *Est savings of 230 ms*
  - **[performance] `bf-cache`** (0/100): Page prevented back/forward cache restoration — *1 failure reason*
  - **[performance] `image-delivery-insight`** (50/100): Improve image delivery — *Est savings of 35 KiB*
  - **[performance] `unminified-javascript`** (50/100): Minify JavaScript — *Est savings of 24 KiB*
  - **[performance] `legacy-javascript`** (50/100): Avoid serving legacy JavaScript to modern browsers — *Est savings of 0 KiB*
  - **[performance] `max-potential-fid`** (99/100): Max Potential First Input Delay — *70 ms*

### public-tokens (mobile) — `/dev/tokens`
- LCP: 1.9 s | CLS: 0 | TBT: 20 ms | Transfer: 270.2 KiB | Final URL: `https://kerjasama.del.ac.id/dev/tokens`
  - **[performance] `largest-contentful-paint`** (98/100): Largest Contentful Paint — *1.9 s*
  - **[performance] `first-contentful-paint`** (88/100): First Contentful Paint — *1.8 s*
  - **[performance] `network-dependency-tree-insight`** (0/100): Network dependency tree
  - **[performance] `unminified-javascript`** (0/100): Minify JavaScript — *Est savings of 24 KiB*
  - **[performance] `unused-javascript`** (0/100): Reduce unused JavaScript — *Est savings of 120 KiB*
  - **[performance] `bf-cache`** (0/100): Page prevented back/forward cache restoration — *1 failure reason*
  - **[performance] `legacy-javascript`** (50/100): Avoid serving legacy JavaScript to modern browsers — *Est savings of 0 KiB*
  - **[performance] `dom-size`** (50/100): Avoid an excessive DOM size — *931 elements*
  - **[performance] `interactive`** (99/100): Time to Interactive — *2.1 s*
  - **[performance] `max-potential-fid`** (99/100): Max Potential First Input Delay — *80 ms*

### public-tokens (desktop) — `/dev/tokens`
- LCP: 0.4 s | CLS: 0 | TBT: 0 ms | Transfer: 270.2 KiB | Final URL: `https://kerjasama.del.ac.id/dev/tokens`
  - **[performance] `network-dependency-tree-insight`** (0/100): Network dependency tree
  - **[performance] `unused-javascript`** (0/100): Reduce unused JavaScript — *Est savings of 120 KiB*
  - **[performance] `bf-cache`** (0/100): Page prevented back/forward cache restoration — *1 failure reason*
  - **[performance] `unminified-javascript`** (50/100): Minify JavaScript — *Est savings of 24 KiB*
  - **[performance] `legacy-javascript`** (50/100): Avoid serving legacy JavaScript to modern browsers — *Est savings of 0 KiB*
  - **[performance] `dom-size`** (50/100): Avoid an excessive DOM size — *931 elements*

### admin-dashboard (mobile) — `/admin/dashboard`
- LCP: 3.0 s | CLS: 0 | TBT: 100 ms | Transfer: 409.9 KiB | Final URL: `https://kerjasama.del.ac.id/admin/dashboard`
  - **[performance] `total-blocking-time`** (98/100): Total Blocking Time — *100 ms*
  - **[performance] `largest-contentful-paint`** (78/100): Largest Contentful Paint — *3.0 s*
  - **[performance] `first-contentful-paint`** (68/100): First Contentful Paint — *2.5 s*
  - **[performance] `speed-index`** (98/100): Speed Index — *2.5 s*
  - **[performance] `network-dependency-tree-insight`** (0/100): Network dependency tree
  - **[performance] `unminified-javascript`** (0/100): Minify JavaScript — *Est savings of 24 KiB*
  - **[performance] `unused-javascript`** (0/100): Reduce unused JavaScript — *Est savings of 141 KiB*
  - **[performance] `largest-contentful-paint-element`** (0/100): Largest Contentful Paint element — *3,000 ms*
  - **[performance] `bf-cache`** (0/100): Page prevented back/forward cache restoration — *1 failure reason*
  - **[performance] `cache-insight`** (50/100): Use efficient cache lifetimes — *Est savings of 11 KiB*
  - **[performance] `offscreen-images`** (50/100): Defer offscreen images — *Est savings of 2 KiB*
  - **[performance] `legacy-javascript`** (50/100): Avoid serving legacy JavaScript to modern browsers — *Est savings of 0 KiB*
  - **[performance] `uses-long-cache-ttl`** (50/100): Serve static assets with an efficient cache policy — *1 resource found*
  - **[performance] `max-potential-fid`** (53/100): Max Potential First Input Delay — *240 ms*
  - **[performance] `interactive`** (94/100): Time to Interactive — *3.3 s*

### admin-dashboard (desktop) — `/admin/dashboard`
- LCP: 0.6 s | CLS: 0 | TBT: 0 ms | Transfer: 421.3 KiB | Final URL: `https://kerjasama.del.ac.id/admin/dashboard`
  - **[performance] `largest-contentful-paint`** (99/100): Largest Contentful Paint — *0.6 s*
  - **[accessibility] `color-contrast`** (0/100): Background and foreground colors do not have a sufficient contrast ratio.
  - **[performance] `forced-reflow-insight`** (0/100): Forced reflow
  - **[performance] `network-dependency-tree-insight`** (0/100): Network dependency tree
  - **[performance] `unminified-javascript`** (0/100): Minify JavaScript — *Est savings of 24 KiB*
  - **[performance] `unused-javascript`** (0/100): Reduce unused JavaScript — *Est savings of 140 KiB*
  - **[performance] `bf-cache`** (0/100): Page prevented back/forward cache restoration — *1 failure reason*
  - **[performance] `cache-insight`** (50/100): Use efficient cache lifetimes — *Est savings of 16 KiB*
  - **[performance] `legacy-javascript`** (50/100): Avoid serving legacy JavaScript to modern browsers — *Est savings of 0 KiB*
  - **[performance] `uses-long-cache-ttl`** (50/100): Serve static assets with an efficient cache policy — *1 resource found*

### admin-mou (mobile) — `/admin/mou`
- LCP: 2.5 s | CLS: 0 | TBT: 70 ms | Transfer: 352.8 KiB | Final URL: `https://kerjasama.del.ac.id/admin/mou`
  - **[performance] `total-blocking-time`** (99/100): Total Blocking Time — *70 ms*
  - **[performance] `largest-contentful-paint`** (89/100): Largest Contentful Paint — *2.5 s*
  - **[performance] `first-contentful-paint`** (80/100): First Contentful Paint — *2.1 s*
  - **[performance] `speed-index`** (99/100): Speed Index — *2.1 s*
  - **[performance] `network-dependency-tree-insight`** (0/100): Network dependency tree
  - **[performance] `unminified-javascript`** (0/100): Minify JavaScript — *Est savings of 24 KiB*
  - **[performance] `unused-javascript`** (0/100): Reduce unused JavaScript — *Est savings of 115 KiB*
  - **[performance] `largest-contentful-paint-element`** (0/100): Largest Contentful Paint element — *2,530 ms*
  - **[performance] `bf-cache`** (0/100): Page prevented back/forward cache restoration — *1 failure reason*
  - **[performance] `offscreen-images`** (50/100): Defer offscreen images — *Est savings of 2 KiB*
  - **[performance] `legacy-javascript`** (50/100): Avoid serving legacy JavaScript to modern browsers — *Est savings of 0 KiB*
  - **[performance] `uses-long-cache-ttl`** (50/100): Serve static assets with an efficient cache policy — *1 resource found*
  - **[performance] `max-potential-fid`** (85/100): Max Potential First Input Delay — *150 ms*
  - **[performance] `interactive`** (97/100): Time to Interactive — *2.7 s*

### admin-mou (desktop) — `/admin/mou`
- LCP: 0.6 s | CLS: 0 | TBT: 0 ms | Transfer: 352.8 KiB | Final URL: `https://kerjasama.del.ac.id/admin/mou`
  - **[performance] `largest-contentful-paint`** (99/100): Largest Contentful Paint — *0.6 s*
  - **[performance] `network-dependency-tree-insight`** (0/100): Network dependency tree
  - **[performance] `unused-javascript`** (0/100): Reduce unused JavaScript — *Est savings of 115 KiB*
  - **[performance] `bf-cache`** (0/100): Page prevented back/forward cache restoration — *1 failure reason*
  - **[performance] `unminified-javascript`** (50/100): Minify JavaScript — *Est savings of 24 KiB*
  - **[performance] `legacy-javascript`** (50/100): Avoid serving legacy JavaScript to modern browsers — *Est savings of 0 KiB*
  - **[performance] `uses-long-cache-ttl`** (50/100): Serve static assets with an efficient cache policy — *1 resource found*

### admin-mou-catat (mobile) — `/admin/mou/catat`
- LCP: 2.5 s | CLS: 0 | TBT: 40 ms | Transfer: 349.1 KiB | Final URL: `https://kerjasama.del.ac.id/admin/mou/catat`
  - **[performance] `largest-contentful-paint`** (90/100): Largest Contentful Paint — *2.5 s*
  - **[performance] `first-contentful-paint`** (81/100): First Contentful Paint — *2.1 s*
  - **[performance] `speed-index`** (99/100): Speed Index — *2.1 s*
  - **[accessibility] `label`** (0/100): Form elements do not have associated labels
  - **[best-practices] `font-size`** (0/100): Document doesn't use legible font sizes — *25.51% legible text*
  - **[performance] `network-dependency-tree-insight`** (0/100): Network dependency tree
  - **[performance] `unminified-javascript`** (0/100): Minify JavaScript — *Est savings of 24 KiB*
  - **[performance] `unused-javascript`** (0/100): Reduce unused JavaScript — *Est savings of 116 KiB*
  - **[performance] `bf-cache`** (0/100): Page prevented back/forward cache restoration — *1 failure reason*
  - **[performance] `offscreen-images`** (50/100): Defer offscreen images — *Est savings of 2 KiB*
  - **[performance] `legacy-javascript`** (50/100): Avoid serving legacy JavaScript to modern browsers — *Est savings of 0 KiB*
  - **[performance] `uses-long-cache-ttl`** (50/100): Serve static assets with an efficient cache policy — *2 resources found*
  - **[performance] `max-potential-fid`** (88/100): Max Potential First Input Delay — *140 ms*
  - **[performance] `interactive`** (97/100): Time to Interactive — *2.8 s*

### admin-mou-catat (desktop) — `/admin/mou/catat`
- LCP: 0.6 s | CLS: 0 | TBT: 0 ms | Transfer: 349.0 KiB | Final URL: `https://kerjasama.del.ac.id/admin/mou/catat`
  - **[accessibility] `label`** (0/100): Form elements do not have associated labels
  - **[performance] `network-dependency-tree-insight`** (0/100): Network dependency tree
  - **[performance] `unminified-javascript`** (0/100): Minify JavaScript — *Est savings of 24 KiB*
  - **[performance] `unused-javascript`** (0/100): Reduce unused JavaScript — *Est savings of 116 KiB*
  - **[performance] `bf-cache`** (0/100): Page prevented back/forward cache restoration — *1 failure reason*
  - **[performance] `legacy-javascript`** (50/100): Avoid serving legacy JavaScript to modern browsers — *Est savings of 0 KiB*
  - **[performance] `uses-long-cache-ttl`** (50/100): Serve static assets with an efficient cache policy — *2 resources found*

### admin-mou-impor (mobile) — `/admin/mou/impor`
- LCP: 2.5 s | CLS: 0 | TBT: 50 ms | Transfer: 340.2 KiB | Final URL: `https://kerjasama.del.ac.id/admin/mou/impor`
  - **[performance] `largest-contentful-paint`** (89/100): Largest Contentful Paint — *2.5 s*
  - **[performance] `first-contentful-paint`** (80/100): First Contentful Paint — *2.1 s*
  - **[performance] `speed-index`** (99/100): Speed Index — *2.1 s*
  - **[accessibility] `label`** (0/100): Form elements do not have associated labels
  - **[best-practices] `font-size`** (0/100): Document doesn't use legible font sizes — *47.24% legible text*
  - **[performance] `network-dependency-tree-insight`** (0/100): Network dependency tree
  - **[performance] `unminified-javascript`** (0/100): Minify JavaScript — *Est savings of 24 KiB*
  - **[performance] `unused-javascript`** (0/100): Reduce unused JavaScript — *Est savings of 115 KiB*
  - **[performance] `largest-contentful-paint-element`** (0/100): Largest Contentful Paint element — *2,540 ms*
  - **[performance] `bf-cache`** (0/100): Page prevented back/forward cache restoration — *1 failure reason*
  - **[performance] `legacy-javascript`** (50/100): Avoid serving legacy JavaScript to modern browsers — *Est savings of 0 KiB*
  - **[performance] `uses-long-cache-ttl`** (50/100): Serve static assets with an efficient cache policy — *2 resources found*
  - **[performance] `max-potential-fid`** (86/100): Max Potential First Input Delay — *140 ms*
  - **[performance] `interactive`** (97/100): Time to Interactive — *2.7 s*

### admin-mou-impor (desktop) — `/admin/mou/impor`
- LCP: 0.6 s | CLS: 0 | TBT: 0 ms | Transfer: 340.2 KiB | Final URL: `https://kerjasama.del.ac.id/admin/mou/impor`
  - **[performance] `largest-contentful-paint`** (99/100): Largest Contentful Paint — *0.6 s*
  - **[accessibility] `label`** (0/100): Form elements do not have associated labels
  - **[performance] `network-dependency-tree-insight`** (0/100): Network dependency tree
  - **[performance] `unminified-javascript`** (0/100): Minify JavaScript — *Est savings of 24 KiB*
  - **[performance] `unused-javascript`** (0/100): Reduce unused JavaScript — *Est savings of 115 KiB*
  - **[performance] `bf-cache`** (0/100): Page prevented back/forward cache restoration — *1 failure reason*
  - **[performance] `legacy-javascript`** (50/100): Avoid serving legacy JavaScript to modern browsers — *Est savings of 0 KiB*
  - **[performance] `uses-long-cache-ttl`** (50/100): Serve static assets with an efficient cache policy — *2 resources found*

### admin-mou-detail (mobile) — `/admin/mou/1`
- LCP: 2.5 s | CLS: 0 | TBT: 50 ms | Transfer: 357.2 KiB | Final URL: `https://kerjasama.del.ac.id/admin/mou/1`
  - **[performance] `largest-contentful-paint`** (89/100): Largest Contentful Paint — *2.5 s*
  - **[performance] `first-contentful-paint`** (80/100): First Contentful Paint — *2.1 s*
  - **[performance] `speed-index`** (99/100): Speed Index — *2.1 s*
  - **[performance] `network-dependency-tree-insight`** (0/100): Network dependency tree
  - **[performance] `unminified-javascript`** (0/100): Minify JavaScript — *Est savings of 24 KiB*
  - **[performance] `unused-javascript`** (0/100): Reduce unused JavaScript — *Est savings of 117 KiB*
  - **[performance] `largest-contentful-paint-element`** (0/100): Largest Contentful Paint element — *2,540 ms*
  - **[performance] `bf-cache`** (0/100): Page prevented back/forward cache restoration — *1 failure reason*
  - **[performance] `offscreen-images`** (50/100): Defer offscreen images — *Est savings of 2 KiB*
  - **[performance] `legacy-javascript`** (50/100): Avoid serving legacy JavaScript to modern browsers — *Est savings of 0 KiB*
  - **[performance] `uses-long-cache-ttl`** (50/100): Serve static assets with an efficient cache policy — *1 resource found*
  - **[performance] `max-potential-fid`** (94/100): Max Potential First Input Delay — *110 ms*
  - **[performance] `interactive`** (97/100): Time to Interactive — *2.8 s*

### admin-mou-detail (desktop) — `/admin/mou/1`
- LCP: 0.6 s | CLS: 0 | TBT: 0 ms | Transfer: 357.2 KiB | Final URL: `https://kerjasama.del.ac.id/admin/mou/1`
  - **[performance] `network-dependency-tree-insight`** (0/100): Network dependency tree
  - **[performance] `unminified-javascript`** (0/100): Minify JavaScript — *Est savings of 24 KiB*
  - **[performance] `unused-javascript`** (0/100): Reduce unused JavaScript — *Est savings of 116 KiB*
  - **[performance] `bf-cache`** (0/100): Page prevented back/forward cache restoration — *1 failure reason*
  - **[performance] `legacy-javascript`** (50/100): Avoid serving legacy JavaScript to modern browsers — *Est savings of 0 KiB*
  - **[performance] `uses-long-cache-ttl`** (50/100): Serve static assets with an efficient cache policy — *1 resource found*

### admin-mou-adendum (mobile) — `/admin/mou/1/adendum`
- LCP: 2.5 s | CLS: 0 | TBT: 20 ms | Transfer: 344.0 KiB | Final URL: `https://kerjasama.del.ac.id/admin/mou/1/adendum`
  - **[performance] `largest-contentful-paint`** (90/100): Largest Contentful Paint — *2.5 s*
  - **[performance] `first-contentful-paint`** (81/100): First Contentful Paint — *2.1 s*
  - **[performance] `speed-index`** (99/100): Speed Index — *2.1 s*
  - **[performance] `network-dependency-tree-insight`** (0/100): Network dependency tree
  - **[performance] `unminified-javascript`** (0/100): Minify JavaScript — *Est savings of 24 KiB*
  - **[performance] `unused-javascript`** (0/100): Reduce unused JavaScript — *Est savings of 117 KiB*
  - **[performance] `bf-cache`** (0/100): Page prevented back/forward cache restoration — *1 failure reason*
  - **[performance] `offscreen-images`** (50/100): Defer offscreen images — *Est savings of 2 KiB*
  - **[performance] `legacy-javascript`** (50/100): Avoid serving legacy JavaScript to modern browsers — *Est savings of 0 KiB*
  - **[performance] `uses-long-cache-ttl`** (50/100): Serve static assets with an efficient cache policy — *1 resource found*
  - **[performance] `interactive`** (98/100): Time to Interactive — *2.6 s*
  - **[performance] `max-potential-fid`** (98/100): Max Potential First Input Delay — *80 ms*

### admin-mou-adendum (desktop) — `/admin/mou/1/adendum`
- LCP: 0.5 s | CLS: 0 | TBT: 0 ms | Transfer: 344.0 KiB | Final URL: `https://kerjasama.del.ac.id/admin/mou/1/adendum`
  - **[performance] `network-dependency-tree-insight`** (0/100): Network dependency tree
  - **[performance] `unused-javascript`** (0/100): Reduce unused JavaScript — *Est savings of 117 KiB*
  - **[performance] `bf-cache`** (0/100): Page prevented back/forward cache restoration — *1 failure reason*
  - **[performance] `unminified-javascript`** (50/100): Minify JavaScript — *Est savings of 24 KiB*
  - **[performance] `legacy-javascript`** (50/100): Avoid serving legacy JavaScript to modern browsers — *Est savings of 0 KiB*
  - **[performance] `uses-long-cache-ttl`** (50/100): Serve static assets with an efficient cache policy — *1 resource found*

### admin-mou-edit (mobile) — `/admin/mou/1/edit`
- LCP: 2.5 s | CLS: 0 | TBT: 10 ms | Transfer: 347.7 KiB | Final URL: `https://kerjasama.del.ac.id/admin/mou/1/edit`
  - **[performance] `largest-contentful-paint`** (90/100): Largest Contentful Paint — *2.5 s*
  - **[performance] `first-contentful-paint`** (81/100): First Contentful Paint — *2.1 s*
  - **[performance] `speed-index`** (99/100): Speed Index — *2.1 s*
  - **[performance] `network-dependency-tree-insight`** (0/100): Network dependency tree
  - **[performance] `unminified-javascript`** (0/100): Minify JavaScript — *Est savings of 24 KiB*
  - **[performance] `unused-javascript`** (0/100): Reduce unused JavaScript — *Est savings of 117 KiB*
  - **[performance] `bf-cache`** (0/100): Page prevented back/forward cache restoration — *1 failure reason*
  - **[performance] `offscreen-images`** (50/100): Defer offscreen images — *Est savings of 2 KiB*
  - **[performance] `legacy-javascript`** (50/100): Avoid serving legacy JavaScript to modern browsers — *Est savings of 0 KiB*
  - **[performance] `uses-long-cache-ttl`** (50/100): Serve static assets with an efficient cache policy — *1 resource found*
  - **[performance] `interactive`** (98/100): Time to Interactive — *2.6 s*
  - **[performance] `max-potential-fid`** (99/100): Max Potential First Input Delay — *70 ms*

### admin-mou-edit (desktop) — `/admin/mou/1/edit`
- LCP: 0.5 s | CLS: 0 | TBT: 0 ms | Transfer: 347.7 KiB | Final URL: `https://kerjasama.del.ac.id/admin/mou/1/edit`
  - **[performance] `network-dependency-tree-insight`** (0/100): Network dependency tree
  - **[performance] `unminified-javascript`** (0/100): Minify JavaScript — *Est savings of 24 KiB*
  - **[performance] `unused-javascript`** (0/100): Reduce unused JavaScript — *Est savings of 117 KiB*
  - **[performance] `bf-cache`** (0/100): Page prevented back/forward cache restoration — *1 failure reason*
  - **[performance] `legacy-javascript`** (50/100): Avoid serving legacy JavaScript to modern browsers — *Est savings of 0 KiB*
  - **[performance] `uses-long-cache-ttl`** (50/100): Serve static assets with an efficient cache policy — *1 resource found*

### admin-mou-draf (mobile) — `/admin/mou/1/lanjutkan-draf`
- LCP: 2.5 s | CLS: 0 | TBT: 0 ms | Transfer: 349.3 KiB | Final URL: `https://kerjasama.del.ac.id/admin/mou/1/lanjutkan-draf`
  - **[performance] `largest-contentful-paint`** (90/100): Largest Contentful Paint — *2.5 s*
  - **[performance] `first-contentful-paint`** (81/100): First Contentful Paint — *2.1 s*
  - **[performance] `speed-index`** (99/100): Speed Index — *2.1 s*
  - **[performance] `network-dependency-tree-insight`** (0/100): Network dependency tree
  - **[performance] `unminified-javascript`** (0/100): Minify JavaScript — *Est savings of 24 KiB*
  - **[performance] `unused-javascript`** (0/100): Reduce unused JavaScript — *Est savings of 117 KiB*
  - **[performance] `bf-cache`** (0/100): Page prevented back/forward cache restoration — *1 failure reason*
  - **[performance] `offscreen-images`** (50/100): Defer offscreen images — *Est savings of 2 KiB*
  - **[performance] `legacy-javascript`** (50/100): Avoid serving legacy JavaScript to modern browsers — *Est savings of 0 KiB*
  - **[performance] `uses-long-cache-ttl`** (50/100): Serve static assets with an efficient cache policy — *1 resource found*
  - **[performance] `interactive`** (98/100): Time to Interactive — *2.5 s*

### admin-mou-draf (desktop) — `/admin/mou/1/lanjutkan-draf`
- LCP: 1.2 s | CLS: 0 | TBT: 0 ms | Transfer: 349.3 KiB | Final URL: `https://kerjasama.del.ac.id/admin/mou/1/lanjutkan-draf`
  - **[performance] `largest-contentful-paint`** (89/100): Largest Contentful Paint — *1.2 s*
  - **[performance] `speed-index`** (7/100): Speed Index — *4.4 s*
  - **[performance] `first-contentful-paint`** (74/100): First Contentful Paint — *1.2 s*
  - **[performance] `network-dependency-tree-insight`** (0/100): Network dependency tree
  - **[performance] `unminified-javascript`** (0/100): Minify JavaScript — *Est savings of 24 KiB*
  - **[performance] `unused-javascript`** (0/100): Reduce unused JavaScript — *Est savings of 117 KiB*
  - **[performance] `largest-contentful-paint-element`** (0/100): Largest Contentful Paint element — *1,230 ms*
  - **[performance] `bf-cache`** (0/100): Page prevented back/forward cache restoration — *1 failure reason*
  - **[performance] `legacy-javascript`** (50/100): Avoid serving legacy JavaScript to modern browsers — *Est savings of 0 KiB*
  - **[performance] `uses-long-cache-ttl`** (50/100): Serve static assets with an efficient cache policy — *1 resource found*

### admin-pks (mobile) — `/admin/pks`
- LCP: 4.6 s | CLS: 0 | TBT: 20 ms | Transfer: 354.8 KiB | Final URL: `https://kerjasama.del.ac.id/admin/pks`
  - **[performance] `largest-contentful-paint`** (35/100): Largest Contentful Paint — *4.6 s*
  - **[performance] `first-contentful-paint`** (16/100): First Contentful Paint — *4.4 s*
  - **[performance] `speed-index`** (22/100): Speed Index — *8.0 s*
  - **[performance] `network-dependency-tree-insight`** (0/100): Network dependency tree
  - **[performance] `unminified-javascript`** (0/100): Minify JavaScript — *Est savings of 24 KiB*
  - **[performance] `unused-javascript`** (0/100): Reduce unused JavaScript — *Est savings of 115 KiB*
  - **[performance] `largest-contentful-paint-element`** (0/100): Largest Contentful Paint element — *4,590 ms*
  - **[performance] `bf-cache`** (0/100): Page prevented back/forward cache restoration — *1 failure reason*
  - **[performance] `legacy-javascript`** (50/100): Avoid serving legacy JavaScript to modern browsers — *Est savings of 0 KiB*
  - **[performance] `uses-long-cache-ttl`** (50/100): Serve static assets with an efficient cache policy — *1 resource found*
  - **[performance] `interactive`** (81/100): Time to Interactive — *4.6 s*

### admin-pks (desktop) — `/admin/pks`
- LCP: 2.7 s | CLS: 0 | TBT: 0 ms | Transfer: 354.0 KiB | Final URL: `https://kerjasama.del.ac.id/admin/pks`
  - **[performance] `largest-contentful-paint`** (40/100): Largest Contentful Paint — *2.7 s*
  - **[performance] `speed-index`** (0/100): Speed Index — *7.6 s*
  - **[performance] `first-contentful-paint`** (11/100): First Contentful Paint — *2.6 s*
  - **[performance] `network-dependency-tree-insight`** (0/100): Network dependency tree
  - **[performance] `unminified-javascript`** (0/100): Minify JavaScript — *Est savings of 24 KiB*
  - **[performance] `unused-javascript`** (0/100): Reduce unused JavaScript — *Est savings of 115 KiB*
  - **[performance] `largest-contentful-paint-element`** (0/100): Largest Contentful Paint element — *2,750 ms*
  - **[performance] `bf-cache`** (0/100): Page prevented back/forward cache restoration — *1 failure reason*
  - **[performance] `legacy-javascript`** (50/100): Avoid serving legacy JavaScript to modern browsers — *Est savings of 0 KiB*
  - **[performance] `uses-long-cache-ttl`** (50/100): Serve static assets with an efficient cache policy — *1 resource found*
  - **[performance] `interactive`** (85/100): Time to Interactive — *2.7 s*

### admin-pks-catat (mobile) — `/admin/pks/catat`
- LCP: 2.3 s | CLS: 0 | TBT: 50 ms | Transfer: 350.2 KiB | Final URL: `https://kerjasama.del.ac.id/admin/pks/catat`
  - **[performance] `largest-contentful-paint`** (93/100): Largest Contentful Paint — *2.3 s*
  - **[performance] `speed-index`** (1/100): Speed Index — *14.7 s*
  - **[performance] `first-contentful-paint`** (80/100): First Contentful Paint — *2.1 s*
  - **[accessibility] `label`** (0/100): Form elements do not have associated labels
  - **[best-practices] `font-size`** (0/100): Document doesn't use legible font sizes — *24.88% legible text*
  - **[performance] `network-dependency-tree-insight`** (0/100): Network dependency tree
  - **[performance] `unminified-javascript`** (0/100): Minify JavaScript — *Est savings of 24 KiB*
  - **[performance] `unused-javascript`** (0/100): Reduce unused JavaScript — *Est savings of 116 KiB*
  - **[performance] `bf-cache`** (0/100): Page prevented back/forward cache restoration — *1 failure reason*
  - **[performance] `legacy-javascript`** (50/100): Avoid serving legacy JavaScript to modern browsers — *Est savings of 0 KiB*
  - **[performance] `uses-long-cache-ttl`** (50/100): Serve static assets with an efficient cache policy — *2 resources found*
  - **[performance] `max-potential-fid`** (86/100): Max Potential First Input Delay — *140 ms*
  - **[performance] `interactive`** (97/100): Time to Interactive — *2.7 s*

### admin-pks-catat (desktop) — `/admin/pks/catat`
- LCP: 1.9 s | CLS: 0 | TBT: 0 ms | Transfer: 351.1 KiB | Final URL: `https://kerjasama.del.ac.id/admin/pks/catat`
  - **[performance] `largest-contentful-paint`** (67/100): Largest Contentful Paint — *1.9 s*
  - **[performance] `speed-index`** (0/100): Speed Index — *7.8 s*
  - **[performance] `first-contentful-paint`** (40/100): First Contentful Paint — *1.8 s*
  - **[accessibility] `label`** (0/100): Form elements do not have associated labels
  - **[performance] `network-dependency-tree-insight`** (0/100): Network dependency tree
  - **[performance] `unminified-javascript`** (0/100): Minify JavaScript — *Est savings of 24 KiB*
  - **[performance] `unused-javascript`** (0/100): Reduce unused JavaScript — *Est savings of 116 KiB*
  - **[performance] `largest-contentful-paint-element`** (0/100): Largest Contentful Paint element — *1,870 ms*
  - **[performance] `bf-cache`** (0/100): Page prevented back/forward cache restoration — *1 failure reason*
  - **[performance] `legacy-javascript`** (50/100): Avoid serving legacy JavaScript to modern browsers — *Est savings of 0 KiB*
  - **[performance] `uses-long-cache-ttl`** (50/100): Serve static assets with an efficient cache policy — *2 resources found*
  - **[performance] `interactive`** (97/100): Time to Interactive — *1.9 s*

### admin-pks-impor (mobile) — `/admin/pks/impor`
- LCP: 3.9 s | CLS: 0 | TBT: 10 ms | Transfer: 342.6 KiB | Final URL: `https://kerjasama.del.ac.id/admin/pks/impor`
  - **[performance] `largest-contentful-paint`** (51/100): Largest Contentful Paint — *3.9 s*
  - **[performance] `speed-index`** (0/100): Speed Index — *17.1 s*
  - **[performance] `first-contentful-paint`** (29/100): First Contentful Paint — *3.7 s*
  - **[accessibility] `label`** (0/100): Form elements do not have associated labels
  - **[best-practices] `font-size`** (0/100): Document doesn't use legible font sizes — *23.29% legible text*
  - **[performance] `network-dependency-tree-insight`** (0/100): Network dependency tree
  - **[performance] `unminified-javascript`** (0/100): Minify JavaScript — *Est savings of 24 KiB*
  - **[performance] `unused-javascript`** (0/100): Reduce unused JavaScript — *Est savings of 115 KiB*
  - **[performance] `largest-contentful-paint-element`** (0/100): Largest Contentful Paint element — *3,930 ms*
  - **[performance] `bf-cache`** (0/100): Page prevented back/forward cache restoration — *1 failure reason*
  - **[performance] `legacy-javascript`** (50/100): Avoid serving legacy JavaScript to modern browsers — *Est savings of 0 KiB*
  - **[performance] `uses-long-cache-ttl`** (50/100): Serve static assets with an efficient cache policy — *2 resources found*
  - **[performance] `interactive`** (88/100): Time to Interactive — *3.9 s*

### admin-pks-impor (desktop) — `/admin/pks/impor`
- LCP: 2.1 s | CLS: 0 | TBT: 0 ms | Transfer: 341.7 KiB | Final URL: `https://kerjasama.del.ac.id/admin/pks/impor`
  - **[performance] `largest-contentful-paint`** (58/100): Largest Contentful Paint — *2.1 s*
  - **[performance] `speed-index`** (1/100): Speed Index — *6.1 s*
  - **[performance] `first-contentful-paint`** (25/100): First Contentful Paint — *2.1 s*
  - **[accessibility] `label`** (0/100): Form elements do not have associated labels
  - **[performance] `network-dependency-tree-insight`** (0/100): Network dependency tree
  - **[performance] `unminified-javascript`** (0/100): Minify JavaScript — *Est savings of 24 KiB*
  - **[performance] `unused-javascript`** (0/100): Reduce unused JavaScript — *Est savings of 115 KiB*
  - **[performance] `largest-contentful-paint-element`** (0/100): Largest Contentful Paint element — *2,130 ms*
  - **[performance] `bf-cache`** (0/100): Page prevented back/forward cache restoration — *1 failure reason*
  - **[performance] `legacy-javascript`** (50/100): Avoid serving legacy JavaScript to modern browsers — *Est savings of 0 KiB*
  - **[performance] `uses-long-cache-ttl`** (50/100): Serve static assets with an efficient cache policy — *2 resources found*
  - **[performance] `interactive`** (94/100): Time to Interactive — *2.1 s*

### admin-pks-detail (mobile) — `/admin/pks/1`
- LCP: 5.2 s | CLS: 0 | TBT: 10 ms | Transfer: 359.2 KiB | Final URL: `https://kerjasama.del.ac.id/admin/pks/1`
  - **[performance] `largest-contentful-paint`** (24/100): Largest Contentful Paint — *5.2 s*
  - **[performance] `first-contentful-paint`** (11/100): First Contentful Paint — *4.8 s*
  - **[performance] `speed-index`** (64/100): Speed Index — *4.9 s*
  - **[performance] `network-dependency-tree-insight`** (0/100): Network dependency tree
  - **[performance] `unminified-javascript`** (0/100): Minify JavaScript — *Est savings of 24 KiB*
  - **[performance] `unused-javascript`** (0/100): Reduce unused JavaScript — *Est savings of 117 KiB*
  - **[performance] `largest-contentful-paint-element`** (0/100): Largest Contentful Paint element — *5,180 ms*
  - **[performance] `bf-cache`** (0/100): Page prevented back/forward cache restoration — *1 failure reason*
  - **[performance] `offscreen-images`** (50/100): Defer offscreen images — *Est savings of 2 KiB*
  - **[performance] `legacy-javascript`** (50/100): Avoid serving legacy JavaScript to modern browsers — *Est savings of 0 KiB*
  - **[performance] `uses-long-cache-ttl`** (50/100): Serve static assets with an efficient cache policy — *1 resource found*
  - **[performance] `interactive`** (74/100): Time to Interactive — *5.2 s*
  - **[performance] `max-potential-fid`** (99/100): Max Potential First Input Delay — *70 ms*

### admin-pks-detail (desktop) — `/admin/pks/1`
- LCP: 2.3 s | CLS: 0 | TBT: 0 ms | Transfer: 359.2 KiB | Final URL: `https://kerjasama.del.ac.id/admin/pks/1`
  - **[performance] `largest-contentful-paint`** (53/100): Largest Contentful Paint — *2.3 s*
  - **[performance] `speed-index`** (9/100): Speed Index — *4.1 s*
  - **[performance] `first-contentful-paint`** (20/100): First Contentful Paint — *2.2 s*
  - **[performance] `network-dependency-tree-insight`** (0/100): Network dependency tree
  - **[performance] `unminified-javascript`** (0/100): Minify JavaScript — *Est savings of 24 KiB*
  - **[performance] `unused-javascript`** (0/100): Reduce unused JavaScript — *Est savings of 117 KiB*
  - **[performance] `largest-contentful-paint-element`** (0/100): Largest Contentful Paint element — *2,290 ms*
  - **[performance] `bf-cache`** (0/100): Page prevented back/forward cache restoration — *1 failure reason*
  - **[performance] `legacy-javascript`** (50/100): Avoid serving legacy JavaScript to modern browsers — *Est savings of 0 KiB*
  - **[performance] `uses-long-cache-ttl`** (50/100): Serve static assets with an efficient cache policy — *1 resource found*
  - **[performance] `interactive`** (92/100): Time to Interactive — *2.3 s*

### admin-ia (mobile) — `/admin/ia`
- LCP: 4.5 s | CLS: 0 | TBT: 20 ms | Transfer: 355.1 KiB | Final URL: `https://kerjasama.del.ac.id/admin/ia`
  - **[performance] `largest-contentful-paint`** (38/100): Largest Contentful Paint — *4.5 s*
  - **[performance] `speed-index`** (1/100): Speed Index — *13.9 s*
  - **[performance] `first-contentful-paint`** (19/100): First Contentful Paint — *4.2 s*
  - **[performance] `network-dependency-tree-insight`** (0/100): Network dependency tree
  - **[performance] `unminified-javascript`** (0/100): Minify JavaScript — *Est savings of 24 KiB*
  - **[performance] `unused-javascript`** (0/100): Reduce unused JavaScript — *Est savings of 115 KiB*
  - **[performance] `largest-contentful-paint-element`** (0/100): Largest Contentful Paint element — *4,470 ms*
  - **[performance] `bf-cache`** (0/100): Page prevented back/forward cache restoration — *1 failure reason*
  - **[performance] `legacy-javascript`** (50/100): Avoid serving legacy JavaScript to modern browsers — *Est savings of 0 KiB*
  - **[performance] `uses-long-cache-ttl`** (50/100): Serve static assets with an efficient cache policy — *1 resource found*
  - **[performance] `interactive`** (82/100): Time to Interactive — *4.5 s*

### admin-ia (desktop) — `/admin/ia`
- LCP: 2.5 s | CLS: 0 | TBT: 0 ms | Transfer: 356.0 KiB | Final URL: `https://kerjasama.del.ac.id/admin/ia`
  - **[performance] `largest-contentful-paint`** (47/100): Largest Contentful Paint — *2.5 s*
  - **[performance] `speed-index`** (1/100): Speed Index — *5.9 s*
  - **[performance] `first-contentful-paint`** (15/100): First Contentful Paint — *2.5 s*
  - **[performance] `network-dependency-tree-insight`** (0/100): Network dependency tree
  - **[performance] `unminified-javascript`** (0/100): Minify JavaScript — *Est savings of 24 KiB*
  - **[performance] `unused-javascript`** (0/100): Reduce unused JavaScript — *Est savings of 115 KiB*
  - **[performance] `largest-contentful-paint-element`** (0/100): Largest Contentful Paint element — *2,490 ms*
  - **[performance] `bf-cache`** (0/100): Page prevented back/forward cache restoration — *1 failure reason*
  - **[performance] `legacy-javascript`** (50/100): Avoid serving legacy JavaScript to modern browsers — *Est savings of 0 KiB*
  - **[performance] `uses-long-cache-ttl`** (50/100): Serve static assets with an efficient cache policy — *1 resource found*
  - **[performance] `interactive`** (89/100): Time to Interactive — *2.5 s*

### admin-ia-catat (mobile) — `/admin/ia/catat`
- LCP: 4.1 s | CLS: 0 | TBT: 20 ms | Transfer: 352.4 KiB | Final URL: `https://kerjasama.del.ac.id/admin/ia/catat`
  - **[performance] `largest-contentful-paint`** (48/100): Largest Contentful Paint — *4.1 s*
  - **[performance] `speed-index`** (0/100): Speed Index — *23.5 s*
  - **[performance] `first-contentful-paint`** (30/100): First Contentful Paint — *3.7 s*
  - **[accessibility] `label`** (0/100): Form elements do not have associated labels
  - **[best-practices] `font-size`** (0/100): Document doesn't use legible font sizes — *24.84% legible text*
  - **[performance] `network-dependency-tree-insight`** (0/100): Network dependency tree
  - **[performance] `unminified-javascript`** (0/100): Minify JavaScript — *Est savings of 24 KiB*
  - **[performance] `unused-javascript`** (0/100): Reduce unused JavaScript — *Est savings of 116 KiB*
  - **[performance] `largest-contentful-paint-element`** (0/100): Largest Contentful Paint element — *4,060 ms*
  - **[performance] `bf-cache`** (0/100): Page prevented back/forward cache restoration — *1 failure reason*
  - **[performance] `offscreen-images`** (50/100): Defer offscreen images — *Est savings of 2 KiB*
  - **[performance] `legacy-javascript`** (50/100): Avoid serving legacy JavaScript to modern browsers — *Est savings of 0 KiB*
  - **[performance] `uses-long-cache-ttl`** (50/100): Serve static assets with an efficient cache policy — *2 resources found*
  - **[performance] `interactive`** (87/100): Time to Interactive — *4.1 s*
  - **[performance] `max-potential-fid`** (97/100): Max Potential First Input Delay — *100 ms*

### admin-ia-catat (desktop) — `/admin/ia/catat`
- LCP: 1.2 s | CLS: 0 | TBT: 0 ms | Transfer: 352.3 KiB | Final URL: `https://kerjasama.del.ac.id/admin/ia/catat`
  - **[performance] `largest-contentful-paint`** (90/100): Largest Contentful Paint — *1.2 s*
  - **[performance] `speed-index`** (0/100): Speed Index — *7.6 s*
  - **[performance] `first-contentful-paint`** (82/100): First Contentful Paint — *1.1 s*
  - **[accessibility] `label`** (0/100): Form elements do not have associated labels
  - **[performance] `network-dependency-tree-insight`** (0/100): Network dependency tree
  - **[performance] `unminified-javascript`** (0/100): Minify JavaScript — *Est savings of 24 KiB*
  - **[performance] `unused-javascript`** (0/100): Reduce unused JavaScript — *Est savings of 116 KiB*
  - **[performance] `bf-cache`** (0/100): Page prevented back/forward cache restoration — *1 failure reason*
  - **[performance] `legacy-javascript`** (50/100): Avoid serving legacy JavaScript to modern browsers — *Est savings of 0 KiB*
  - **[performance] `uses-long-cache-ttl`** (50/100): Serve static assets with an efficient cache policy — *2 resources found*

### admin-ia-impor (mobile) — `/admin/ia/impor`
- LCP: 2.9 s | CLS: 0 | TBT: 30 ms | Transfer: 343.8 KiB | Final URL: `https://kerjasama.del.ac.id/admin/ia/impor`
  - **[performance] `largest-contentful-paint`** (80/100): Largest Contentful Paint — *2.9 s*
  - **[performance] `speed-index`** (0/100): Speed Index — *24.9 s*
  - **[performance] `first-contentful-paint`** (66/100): First Contentful Paint — *2.5 s*
  - **[accessibility] `label`** (0/100): Form elements do not have associated labels
  - **[best-practices] `font-size`** (0/100): Document doesn't use legible font sizes — *22.39% legible text*
  - **[performance] `network-dependency-tree-insight`** (0/100): Network dependency tree
  - **[performance] `unminified-javascript`** (0/100): Minify JavaScript — *Est savings of 24 KiB*
  - **[performance] `unused-javascript`** (0/100): Reduce unused JavaScript — *Est savings of 115 KiB*
  - **[performance] `largest-contentful-paint-element`** (0/100): Largest Contentful Paint element — *2,900 ms*
  - **[performance] `bf-cache`** (0/100): Page prevented back/forward cache restoration — *1 failure reason*
  - **[performance] `offscreen-images`** (50/100): Defer offscreen images — *Est savings of 2 KiB*
  - **[performance] `legacy-javascript`** (50/100): Avoid serving legacy JavaScript to modern browsers — *Est savings of 0 KiB*
  - **[performance] `uses-long-cache-ttl`** (50/100): Serve static assets with an efficient cache policy — *2 resources found*
  - **[performance] `max-potential-fid`** (95/100): Max Potential First Input Delay — *110 ms*
  - **[performance] `interactive`** (96/100): Time to Interactive — *2.9 s*

### admin-ia-impor (desktop) — `/admin/ia/impor`
- LCP: 1.8 s | CLS: 0 | TBT: 0 ms | Transfer: 343.8 KiB | Final URL: `https://kerjasama.del.ac.id/admin/ia/impor`
  - **[performance] `largest-contentful-paint`** (71/100): Largest Contentful Paint — *1.8 s*
  - **[performance] `speed-index`** (0/100): Speed Index — *7.0 s*
  - **[performance] `first-contentful-paint`** (41/100): First Contentful Paint — *1.8 s*
  - **[accessibility] `label`** (0/100): Form elements do not have associated labels
  - **[performance] `document-latency-insight`** (0/100): Document request latency — *Est savings of 710 ms*
  - **[performance] `network-dependency-tree-insight`** (0/100): Network dependency tree
  - **[performance] `unminified-javascript`** (0/100): Minify JavaScript — *Est savings of 24 KiB*
  - **[performance] `unused-javascript`** (0/100): Reduce unused JavaScript — *Est savings of 115 KiB*
  - **[performance] `server-response-time`** (0/100): Reduce initial server response time — *Root document took 810 ms*
  - **[performance] `largest-contentful-paint-element`** (0/100): Largest Contentful Paint element — *1,780 ms*
  - **[performance] `bf-cache`** (0/100): Page prevented back/forward cache restoration — *1 failure reason*
  - **[performance] `legacy-javascript`** (50/100): Avoid serving legacy JavaScript to modern browsers — *Est savings of 0 KiB*
  - **[performance] `uses-long-cache-ttl`** (50/100): Serve static assets with an efficient cache policy — *2 resources found*
  - **[performance] `interactive`** (98/100): Time to Interactive — *1.8 s*

### admin-ia-detail (mobile) — `/admin/ia/1`
- LCP: 6.3 s | CLS: 0 | TBT: 70 ms | Transfer: 360.4 KiB | Final URL: `https://kerjasama.del.ac.id/admin/ia/1`
  - **[performance] `total-blocking-time`** (99/100): Total Blocking Time — *70 ms*
  - **[performance] `largest-contentful-paint`** (10/100): Largest Contentful Paint — *6.3 s*
  - **[performance] `first-contentful-paint`** (4/100): First Contentful Paint — *5.9 s*
  - **[performance] `speed-index`** (36/100): Speed Index — *6.7 s*
  - **[performance] `network-dependency-tree-insight`** (0/100): Network dependency tree
  - **[performance] `unminified-javascript`** (0/100): Minify JavaScript — *Est savings of 24 KiB*
  - **[performance] `unused-javascript`** (0/100): Reduce unused JavaScript — *Est savings of 117 KiB*
  - **[performance] `largest-contentful-paint-element`** (0/100): Largest Contentful Paint element — *6,280 ms*
  - **[performance] `bf-cache`** (0/100): Page prevented back/forward cache restoration — *1 failure reason*
  - **[performance] `offscreen-images`** (50/100): Defer offscreen images — *Est savings of 2 KiB*
  - **[performance] `legacy-javascript`** (50/100): Avoid serving legacy JavaScript to modern browsers — *Est savings of 0 KiB*
  - **[performance] `uses-long-cache-ttl`** (50/100): Serve static assets with an efficient cache policy — *1 resource found*
  - **[performance] `interactive`** (60/100): Time to Interactive — *6.4 s*
  - **[performance] `max-potential-fid`** (78/100): Max Potential First Input Delay — *170 ms*

### admin-ia-detail (desktop) — `/admin/ia/1`
- LCP: 3.2 s | CLS: 0 | TBT: 0 ms | Transfer: 360.4 KiB | Final URL: `https://kerjasama.del.ac.id/admin/ia/1`
  - **[performance] `largest-contentful-paint`** (29/100): Largest Contentful Paint — *3.2 s*
  - **[performance] `speed-index`** (2/100): Speed Index — *5.3 s*
  - **[performance] `first-contentful-paint`** (5/100): First Contentful Paint — *3.1 s*
  - **[performance] `network-dependency-tree-insight`** (0/100): Network dependency tree
  - **[performance] `unminified-javascript`** (0/100): Minify JavaScript — *Est savings of 24 KiB*
  - **[performance] `unused-javascript`** (0/100): Reduce unused JavaScript — *Est savings of 117 KiB*
  - **[performance] `largest-contentful-paint-element`** (0/100): Largest Contentful Paint element — *3,240 ms*
  - **[performance] `bf-cache`** (0/100): Page prevented back/forward cache restoration — *1 failure reason*
  - **[performance] `legacy-javascript`** (50/100): Avoid serving legacy JavaScript to modern browsers — *Est savings of 0 KiB*
  - **[performance] `uses-long-cache-ttl`** (50/100): Serve static assets with an efficient cache policy — *1 resource found*
  - **[performance] `interactive`** (75/100): Time to Interactive — *3.2 s*

### admin-analisis (mobile) — `/admin/analisis`
- LCP: 3.2 s | CLS: 0 | TBT: 60 ms | Transfer: 353.6 KiB | Final URL: `https://kerjasama.del.ac.id/admin/analisis`
  - **[performance] `largest-contentful-paint`** (72/100): Largest Contentful Paint — *3.2 s*
  - **[performance] `speed-index`** (0/100): Speed Index — *17.0 s*
  - **[performance] `first-contentful-paint`** (47/100): First Contentful Paint — *3.1 s*
  - **[performance] `network-dependency-tree-insight`** (0/100): Network dependency tree
  - **[performance] `unused-javascript`** (0/100): Reduce unused JavaScript — *Est savings of 116 KiB*
  - **[performance] `largest-contentful-paint-element`** (0/100): Largest Contentful Paint element — *3,220 ms*
  - **[performance] `bf-cache`** (0/100): Page prevented back/forward cache restoration — *1 failure reason*
  - **[performance] `unminified-javascript`** (50/100): Minify JavaScript — *Est savings of 24 KiB*
  - **[performance] `legacy-javascript`** (50/100): Avoid serving legacy JavaScript to modern browsers — *Est savings of 0 KiB*
  - **[performance] `uses-long-cache-ttl`** (50/100): Serve static assets with an efficient cache policy — *1 resource found*
  - **[performance] `interactive`** (94/100): Time to Interactive — *3.3 s*
  - **[performance] `max-potential-fid`** (98/100): Max Potential First Input Delay — *80 ms*

### admin-analisis (desktop) — `/admin/analisis`
- LCP: 1.5 s | CLS: 0 | TBT: 0 ms | Transfer: 354.4 KiB | Final URL: `https://kerjasama.del.ac.id/admin/analisis`
  - **[performance] `largest-contentful-paint`** (80/100): Largest Contentful Paint — *1.5 s*
  - **[performance] `speed-index`** (0/100): Speed Index — *6.8 s*
  - **[performance] `first-contentful-paint`** (58/100): First Contentful Paint — *1.5 s*
  - **[performance] `network-dependency-tree-insight`** (0/100): Network dependency tree
  - **[performance] `unminified-javascript`** (0/100): Minify JavaScript — *Est savings of 24 KiB*
  - **[performance] `unused-javascript`** (0/100): Reduce unused JavaScript — *Est savings of 116 KiB*
  - **[performance] `largest-contentful-paint-element`** (0/100): Largest Contentful Paint element — *1,500 ms*
  - **[performance] `bf-cache`** (0/100): Page prevented back/forward cache restoration — *1 failure reason*
  - **[performance] `legacy-javascript`** (50/100): Avoid serving legacy JavaScript to modern browsers — *Est savings of 0 KiB*
  - **[performance] `uses-long-cache-ttl`** (50/100): Serve static assets with an efficient cache policy — *1 resource found*
  - **[performance] `interactive`** (99/100): Time to Interactive — *1.5 s*

### admin-laporan-dikti (mobile) — `/admin/analisis/laporan-dikti`
- LCP: 3.1 s | CLS: 0.136 | TBT: 110 ms | Transfer: 336.7 KiB | Final URL: `https://kerjasama.del.ac.id/admin/analisis/laporan-dikti`
  - **[performance] `total-blocking-time`** (98/100): Total Blocking Time — *110 ms*
  - **[performance] `largest-contentful-paint`** (74/100): Largest Contentful Paint — *3.1 s*
  - **[performance] `cumulative-layout-shift`** (80/100): Cumulative Layout Shift — *0.136*
  - **[performance] `speed-index`** (0/100): Speed Index — *16.7 s*
  - **[performance] `first-contentful-paint`** (55/100): First Contentful Paint — *2.9 s*
  - **[seo] `robots-txt`** (0/100): robots.txt is not valid
  - **[performance] `cls-culprits-insight`** (0/100): Layout shift culprits
  - **[performance] `document-latency-insight`** (0/100): Document request latency — *Est savings of 1,280 ms*
  - **[performance] `forced-reflow-insight`** (0/100): Forced reflow
  - **[performance] `network-dependency-tree-insight`** (0/100): Network dependency tree
  - **[performance] `unminified-javascript`** (0/100): Minify JavaScript — *Est savings of 24 KiB*
  - **[performance] `unused-javascript`** (0/100): Reduce unused JavaScript — *Est savings of 116 KiB*
  - **[performance] `server-response-time`** (0/100): Reduce initial server response time — *Root document took 1,380 ms*
  - **[performance] `largest-contentful-paint-element`** (0/100): Largest Contentful Paint element — *3,150 ms*
  - **[performance] `layout-shifts`** (0/100): Avoid large layout shifts — *1 layout shift found*
  - **[performance] `bf-cache`** (0/100): Page prevented back/forward cache restoration — *1 failure reason*
  - **[performance] `legacy-javascript`** (50/100): Avoid serving legacy JavaScript to modern browsers — *Est savings of 0 KiB*
  - **[performance] `uses-long-cache-ttl`** (50/100): Serve static assets with an efficient cache policy — *1 resource found*
  - **[performance] `max-potential-fid`** (61/100): Max Potential First Input Delay — *210 ms*
  - **[performance] `interactive`** (94/100): Time to Interactive — *3.3 s*

### admin-laporan-dikti (desktop) — `/admin/analisis/laporan-dikti`
- LCP: 0.6 s | CLS: 0.127 | TBT: 10 ms | Transfer: 335.9 KiB | Final URL: `https://kerjasama.del.ac.id/admin/analisis/laporan-dikti`
  - **[performance] `cumulative-layout-shift`** (82/100): Cumulative Layout Shift — *0.127*
  - **[performance] `largest-contentful-paint`** (99/100): Largest Contentful Paint — *0.6 s*
  - **[performance] `speed-index`** (2/100): Speed Index — *5.5 s*
  - **[performance] `cls-culprits-insight`** (0/100): Layout shift culprits
  - **[performance] `forced-reflow-insight`** (0/100): Forced reflow
  - **[performance] `network-dependency-tree-insight`** (0/100): Network dependency tree
  - **[performance] `unminified-javascript`** (0/100): Minify JavaScript — *Est savings of 24 KiB*
  - **[performance] `unused-javascript`** (0/100): Reduce unused JavaScript — *Est savings of 116 KiB*
  - **[performance] `layout-shifts`** (0/100): Avoid large layout shifts — *1 layout shift found*
  - **[performance] `bf-cache`** (0/100): Page prevented back/forward cache restoration — *1 failure reason*
  - **[performance] `legacy-javascript`** (50/100): Avoid serving legacy JavaScript to modern browsers — *Est savings of 0 KiB*
  - **[performance] `uses-long-cache-ttl`** (50/100): Serve static assets with an efficient cache policy — *1 resource found*

### admin-bukti-manfaat (mobile) — `/admin/bukti-manfaat`
- LCP: 2.6 s | CLS: 0 | TBT: 40 ms | Transfer: 296.7 KiB | Final URL: `https://kerjasama.del.ac.id/admin/bukti-manfaat`
  - **[performance] `largest-contentful-paint`** (89/100): Largest Contentful Paint — *2.6 s*
  - **[performance] `first-contentful-paint`** (80/100): First Contentful Paint — *2.1 s*
  - **[performance] `speed-index`** (99/100): Speed Index — *2.1 s*
  - **[performance] `network-dependency-tree-insight`** (0/100): Network dependency tree
  - **[performance] `unminified-javascript`** (0/100): Minify JavaScript — *Est savings of 24 KiB*
  - **[performance] `unused-javascript`** (0/100): Reduce unused JavaScript — *Est savings of 117 KiB*
  - **[performance] `largest-contentful-paint-element`** (0/100): Largest Contentful Paint element — *2,550 ms*
  - **[performance] `bf-cache`** (0/100): Page prevented back/forward cache restoration — *1 failure reason*
  - **[performance] `offscreen-images`** (50/100): Defer offscreen images — *Est savings of 2 KiB*
  - **[performance] `legacy-javascript`** (50/100): Avoid serving legacy JavaScript to modern browsers — *Est savings of 0 KiB*
  - **[performance] `uses-long-cache-ttl`** (50/100): Serve static assets with an efficient cache policy — *1 resource found*
  - **[performance] `max-potential-fid`** (93/100): Max Potential First Input Delay — *120 ms*
  - **[performance] `interactive`** (98/100): Time to Interactive — *2.6 s*

### admin-bukti-manfaat (desktop) — `/admin/bukti-manfaat`
- LCP: 0.6 s | CLS: 0 | TBT: 0 ms | Transfer: 296.7 KiB | Final URL: `https://kerjasama.del.ac.id/admin/bukti-manfaat`
  - **[performance] `network-dependency-tree-insight`** (0/100): Network dependency tree
  - **[performance] `unminified-javascript`** (0/100): Minify JavaScript — *Est savings of 24 KiB*
  - **[performance] `unused-javascript`** (0/100): Reduce unused JavaScript — *Est savings of 117 KiB*
  - **[performance] `bf-cache`** (0/100): Page prevented back/forward cache restoration — *1 failure reason*
  - **[performance] `legacy-javascript`** (50/100): Avoid serving legacy JavaScript to modern browsers — *Est savings of 0 KiB*
  - **[performance] `uses-long-cache-ttl`** (50/100): Serve static assets with an efficient cache policy — *1 resource found*

### admin-spmi-ami (mobile) — `/admin/spmi-ami`
- LCP: 2.6 s | CLS: 0 | TBT: 80 ms | Transfer: 354.2 KiB | Final URL: `https://kerjasama.del.ac.id/admin/spmi-ami`
  - **[performance] `total-blocking-time`** (99/100): Total Blocking Time — *80 ms*
  - **[performance] `largest-contentful-paint`** (88/100): Largest Contentful Paint — *2.6 s*
  - **[performance] `first-contentful-paint`** (80/100): First Contentful Paint — *2.1 s*
  - **[performance] `speed-index`** (99/100): Speed Index — *2.1 s*
  - **[accessibility] `heading-order`** (0/100): Heading elements are not in a sequentially-descending order
  - **[performance] `network-dependency-tree-insight`** (0/100): Network dependency tree
  - **[performance] `unminified-javascript`** (0/100): Minify JavaScript — *Est savings of 24 KiB*
  - **[performance] `unused-javascript`** (0/100): Reduce unused JavaScript — *Est savings of 116 KiB*
  - **[performance] `largest-contentful-paint-element`** (0/100): Largest Contentful Paint element — *2,580 ms*
  - **[performance] `bf-cache`** (0/100): Page prevented back/forward cache restoration — *1 failure reason*
  - **[performance] `legacy-javascript`** (50/100): Avoid serving legacy JavaScript to modern browsers — *Est savings of 0 KiB*
  - **[performance] `uses-long-cache-ttl`** (50/100): Serve static assets with an efficient cache policy — *1 resource found*
  - **[performance] `max-potential-fid`** (71/100): Max Potential First Input Delay — *190 ms*
  - **[performance] `interactive`** (97/100): Time to Interactive — *2.8 s*

### admin-spmi-ami (desktop) — `/admin/spmi-ami`
- LCP: 0.6 s | CLS: 0 | TBT: 0 ms | Transfer: 354.1 KiB | Final URL: `https://kerjasama.del.ac.id/admin/spmi-ami`
  - **[performance] `largest-contentful-paint`** (99/100): Largest Contentful Paint — *0.6 s*
  - **[accessibility] `heading-order`** (0/100): Heading elements are not in a sequentially-descending order
  - **[performance] `network-dependency-tree-insight`** (0/100): Network dependency tree
  - **[performance] `unminified-javascript`** (0/100): Minify JavaScript — *Est savings of 24 KiB*
  - **[performance] `unused-javascript`** (0/100): Reduce unused JavaScript — *Est savings of 116 KiB*
  - **[performance] `bf-cache`** (0/100): Page prevented back/forward cache restoration — *1 failure reason*
  - **[performance] `legacy-javascript`** (50/100): Avoid serving legacy JavaScript to modern browsers — *Est savings of 0 KiB*
  - **[performance] `uses-long-cache-ttl`** (50/100): Serve static assets with an efficient cache policy — *1 resource found*

### admin-spmi-ami-impor (mobile) — `/admin/spmi-ami/impor`
- LCP: 2.7 s | CLS: 0 | TBT: 100 ms | Transfer: 340.4 KiB | Final URL: `https://kerjasama.del.ac.id/admin/spmi-ami/impor`
  - **[performance] `total-blocking-time`** (98/100): Total Blocking Time — *100 ms*
  - **[performance] `largest-contentful-paint`** (86/100): Largest Contentful Paint — *2.7 s*
  - **[performance] `first-contentful-paint`** (78/100): First Contentful Paint — *2.2 s*
  - **[performance] `speed-index`** (99/100): Speed Index — *2.2 s*
  - **[performance] `network-dependency-tree-insight`** (0/100): Network dependency tree
  - **[performance] `unminified-javascript`** (0/100): Minify JavaScript — *Est savings of 24 KiB*
  - **[performance] `unused-javascript`** (0/100): Reduce unused JavaScript — *Est savings of 116 KiB*
  - **[performance] `largest-contentful-paint-element`** (0/100): Largest Contentful Paint element — *2,680 ms*
  - **[performance] `bf-cache`** (0/100): Page prevented back/forward cache restoration — *1 failure reason*
  - **[performance] `legacy-javascript`** (50/100): Avoid serving legacy JavaScript to modern browsers — *Est savings of 0 KiB*
  - **[performance] `uses-long-cache-ttl`** (50/100): Serve static assets with an efficient cache policy — *1 resource found*
  - **[performance] `max-potential-fid`** (65/100): Max Potential First Input Delay — *210 ms*
  - **[performance] `interactive`** (96/100): Time to Interactive — *2.9 s*

### admin-spmi-ami-impor (desktop) — `/admin/spmi-ami/impor`
- LCP: 0.5 s | CLS: 0 | TBT: 0 ms | Transfer: 340.4 KiB | Final URL: `https://kerjasama.del.ac.id/admin/spmi-ami/impor`
  - **[performance] `network-dependency-tree-insight`** (0/100): Network dependency tree
  - **[performance] `unminified-javascript`** (0/100): Minify JavaScript — *Est savings of 24 KiB*
  - **[performance] `unused-javascript`** (0/100): Reduce unused JavaScript — *Est savings of 116 KiB*
  - **[performance] `bf-cache`** (0/100): Page prevented back/forward cache restoration — *1 failure reason*
  - **[performance] `legacy-javascript`** (50/100): Avoid serving legacy JavaScript to modern browsers — *Est savings of 0 KiB*
  - **[performance] `uses-long-cache-ttl`** (50/100): Serve static assets with an efficient cache policy — *1 resource found*

### admin-struktur (mobile) — `/admin/struktur-organisasi`
- LCP: 2.6 s | CLS: 0 | TBT: 80 ms | Transfer: 292.3 KiB | Final URL: `https://kerjasama.del.ac.id/admin/struktur-organisasi`
  - **[performance] `total-blocking-time`** (99/100): Total Blocking Time — *80 ms*
  - **[performance] `largest-contentful-paint`** (87/100): Largest Contentful Paint — *2.6 s*
  - **[performance] `first-contentful-paint`** (80/100): First Contentful Paint — *2.1 s*
  - **[performance] `speed-index`** (99/100): Speed Index — *2.1 s*
  - **[accessibility] `color-contrast`** (0/100): Background and foreground colors do not have a sufficient contrast ratio.
  - **[accessibility] `heading-order`** (0/100): Heading elements are not in a sequentially-descending order
  - **[best-practices] `font-size`** (0/100): Document doesn't use legible font sizes — *26.66% legible text*
  - **[performance] `network-dependency-tree-insight`** (0/100): Network dependency tree
  - **[performance] `unminified-javascript`** (0/100): Minify JavaScript — *Est savings of 24 KiB*
  - **[performance] `unused-javascript`** (0/100): Reduce unused JavaScript — *Est savings of 116 KiB*
  - **[performance] `largest-contentful-paint-element`** (0/100): Largest Contentful Paint element — *2,620 ms*
  - **[performance] `bf-cache`** (0/100): Page prevented back/forward cache restoration — *1 failure reason*
  - **[performance] `offscreen-images`** (50/100): Defer offscreen images — *Est savings of 2 KiB*
  - **[performance] `legacy-javascript`** (50/100): Avoid serving legacy JavaScript to modern browsers — *Est savings of 0 KiB*
  - **[performance] `uses-long-cache-ttl`** (50/100): Serve static assets with an efficient cache policy — *1 resource found*
  - **[performance] `max-potential-fid`** (76/100): Max Potential First Input Delay — *170 ms*
  - **[performance] `interactive`** (98/100): Time to Interactive — *2.6 s*

### admin-struktur (desktop) — `/admin/struktur-organisasi`
- LCP: 0.6 s | CLS: 0 | TBT: 0 ms | Transfer: 292.3 KiB | Final URL: `https://kerjasama.del.ac.id/admin/struktur-organisasi`
  - **[performance] `largest-contentful-paint`** (99/100): Largest Contentful Paint — *0.6 s*
  - **[accessibility] `color-contrast`** (0/100): Background and foreground colors do not have a sufficient contrast ratio.
  - **[accessibility] `heading-order`** (0/100): Heading elements are not in a sequentially-descending order
  - **[performance] `network-dependency-tree-insight`** (0/100): Network dependency tree
  - **[performance] `unminified-javascript`** (0/100): Minify JavaScript — *Est savings of 24 KiB*
  - **[performance] `unused-javascript`** (0/100): Reduce unused JavaScript — *Est savings of 116 KiB*
  - **[performance] `bf-cache`** (0/100): Page prevented back/forward cache restoration — *1 failure reason*
  - **[performance] `legacy-javascript`** (50/100): Avoid serving legacy JavaScript to modern browsers — *Est savings of 0 KiB*
  - **[performance] `uses-long-cache-ttl`** (50/100): Serve static assets with an efficient cache policy — *1 resource found*

### admin-panduan (mobile) — `/admin/panduan-sop`
- LCP: 2.6 s | CLS: 0 | TBT: 110 ms | Transfer: 287.2 KiB | Final URL: `https://kerjasama.del.ac.id/admin/panduan-sop`
  - **[performance] `total-blocking-time`** (98/100): Total Blocking Time — *110 ms*
  - **[performance] `largest-contentful-paint`** (87/100): Largest Contentful Paint — *2.6 s*
  - **[performance] `first-contentful-paint`** (77/100): First Contentful Paint — *2.2 s*
  - **[performance] `speed-index`** (99/100): Speed Index — *2.2 s*
  - **[performance] `network-dependency-tree-insight`** (0/100): Network dependency tree
  - **[performance] `unminified-javascript`** (0/100): Minify JavaScript — *Est savings of 24 KiB*
  - **[performance] `unused-javascript`** (0/100): Reduce unused JavaScript — *Est savings of 116 KiB*
  - **[performance] `largest-contentful-paint-element`** (0/100): Largest Contentful Paint element — *2,620 ms*
  - **[performance] `bf-cache`** (0/100): Page prevented back/forward cache restoration — *1 failure reason*
  - **[performance] `offscreen-images`** (50/100): Defer offscreen images — *Est savings of 2 KiB*
  - **[performance] `legacy-javascript`** (50/100): Avoid serving legacy JavaScript to modern browsers — *Est savings of 0 KiB*
  - **[performance] `uses-long-cache-ttl`** (50/100): Serve static assets with an efficient cache policy — *1 resource found*
  - **[performance] `max-potential-fid`** (59/100): Max Potential First Input Delay — *220 ms*
  - **[performance] `interactive`** (97/100): Time to Interactive — *2.7 s*

### admin-panduan (desktop) — `/admin/panduan-sop`
- LCP: 0.6 s | CLS: 0 | TBT: 0 ms | Transfer: 287.1 KiB | Final URL: `https://kerjasama.del.ac.id/admin/panduan-sop`
  - **[performance] `largest-contentful-paint`** (99/100): Largest Contentful Paint — *0.6 s*
  - **[performance] `network-dependency-tree-insight`** (0/100): Network dependency tree
  - **[performance] `unminified-javascript`** (0/100): Minify JavaScript — *Est savings of 24 KiB*
  - **[performance] `unused-javascript`** (0/100): Reduce unused JavaScript — *Est savings of 116 KiB*
  - **[performance] `bf-cache`** (0/100): Page prevented back/forward cache restoration — *1 failure reason*
  - **[performance] `legacy-javascript`** (50/100): Avoid serving legacy JavaScript to modern browsers — *Est savings of 0 KiB*
  - **[performance] `uses-long-cache-ttl`** (50/100): Serve static assets with an efficient cache policy — *1 resource found*

### admin-hak-akses (mobile) — `/admin/hak-akses`
- LCP: 2.5 s | CLS: 0 | TBT: 60 ms | Transfer: 291.3 KiB | Final URL: `https://kerjasama.del.ac.id/admin/hak-akses`
  - **[performance] `largest-contentful-paint`** (89/100): Largest Contentful Paint — *2.5 s*
  - **[performance] `first-contentful-paint`** (82/100): First Contentful Paint — *2.1 s*
  - **[performance] `speed-index`** (99/100): Speed Index — *2.1 s*
  - **[performance] `network-dependency-tree-insight`** (0/100): Network dependency tree
  - **[performance] `unminified-javascript`** (0/100): Minify JavaScript — *Est savings of 24 KiB*
  - **[performance] `unused-javascript`** (0/100): Reduce unused JavaScript — *Est savings of 116 KiB*
  - **[performance] `largest-contentful-paint-element`** (0/100): Largest Contentful Paint element — *2,540 ms*
  - **[performance] `bf-cache`** (0/100): Page prevented back/forward cache restoration — *1 failure reason*
  - **[performance] `offscreen-images`** (50/100): Defer offscreen images — *Est savings of 2 KiB*
  - **[performance] `legacy-javascript`** (50/100): Avoid serving legacy JavaScript to modern browsers — *Est savings of 0 KiB*
  - **[performance] `uses-long-cache-ttl`** (50/100): Serve static assets with an efficient cache policy — *1 resource found*
  - **[performance] `max-potential-fid`** (87/100): Max Potential First Input Delay — *140 ms*
  - **[performance] `interactive`** (98/100): Time to Interactive — *2.6 s*

### admin-hak-akses (desktop) — `/admin/hak-akses`
- LCP: 0.6 s | CLS: 0 | TBT: 0 ms | Transfer: 291.3 KiB | Final URL: `https://kerjasama.del.ac.id/admin/hak-akses`
  - **[performance] `network-dependency-tree-insight`** (0/100): Network dependency tree
  - **[performance] `unminified-javascript`** (0/100): Minify JavaScript — *Est savings of 24 KiB*
  - **[performance] `unused-javascript`** (0/100): Reduce unused JavaScript — *Est savings of 116 KiB*
  - **[performance] `bf-cache`** (0/100): Page prevented back/forward cache restoration — *1 failure reason*
  - **[performance] `legacy-javascript`** (50/100): Avoid serving legacy JavaScript to modern browsers — *Est savings of 0 KiB*
  - **[performance] `uses-long-cache-ttl`** (50/100): Serve static assets with an efficient cache policy — *1 resource found*

### admin-riwayat (mobile) — `/admin/riwayat`
- LCP: 2.4 s | CLS: 0 | TBT: 70 ms | Transfer: 330.0 KiB | Final URL: `https://kerjasama.del.ac.id/admin/riwayat`
  - **[performance] `total-blocking-time`** (99/100): Total Blocking Time — *70 ms*
  - **[performance] `largest-contentful-paint`** (91/100): Largest Contentful Paint — *2.4 s*
  - **[performance] `first-contentful-paint`** (83/100): First Contentful Paint — *2.0 s*
  - **[performance] `speed-index`** (99/100): Speed Index — *2.0 s*
  - **[performance] `network-dependency-tree-insight`** (0/100): Network dependency tree
  - **[performance] `unminified-javascript`** (0/100): Minify JavaScript — *Est savings of 24 KiB*
  - **[performance] `unused-javascript`** (0/100): Reduce unused JavaScript — *Est savings of 116 KiB*
  - **[performance] `bf-cache`** (0/100): Page prevented back/forward cache restoration — *1 failure reason*
  - **[performance] `offscreen-images`** (50/100): Defer offscreen images — *Est savings of 2 KiB*
  - **[performance] `legacy-javascript`** (50/100): Avoid serving legacy JavaScript to modern browsers — *Est savings of 0 KiB*
  - **[performance] `uses-long-cache-ttl`** (50/100): Serve static assets with an efficient cache policy — *1 resource found*
  - **[performance] `max-potential-fid`** (75/100): Max Potential First Input Delay — *180 ms*
  - **[performance] `interactive`** (97/100): Time to Interactive — *2.8 s*

### admin-riwayat (desktop) — `/admin/riwayat`
- LCP: 0.6 s | CLS: 0 | TBT: 0 ms | Transfer: 330.0 KiB | Final URL: `https://kerjasama.del.ac.id/admin/riwayat`
  - **[performance] `network-dependency-tree-insight`** (0/100): Network dependency tree
  - **[performance] `unminified-javascript`** (0/100): Minify JavaScript — *Est savings of 24 KiB*
  - **[performance] `unused-javascript`** (0/100): Reduce unused JavaScript — *Est savings of 116 KiB*
  - **[performance] `bf-cache`** (0/100): Page prevented back/forward cache restoration — *1 failure reason*
  - **[performance] `legacy-javascript`** (50/100): Avoid serving legacy JavaScript to modern browsers — *Est savings of 0 KiB*
  - **[performance] `uses-long-cache-ttl`** (50/100): Serve static assets with an efficient cache policy — *1 resource found*

### user-dashboard (mobile) — `/dashboard`
- LCP: 3.9 s | CLS: 0 | TBT: 130 ms | Transfer: 549.4 KiB | Final URL: `https://kerjasama.del.ac.id/dashboard`
  - **[performance] `total-blocking-time`** (96/100): Total Blocking Time — *130 ms*
  - **[performance] `largest-contentful-paint`** (52/100): Largest Contentful Paint — *3.9 s*
  - **[performance] `speed-index`** (0/100): Speed Index — *27.6 s*
  - **[performance] `first-contentful-paint`** (73/100): First Contentful Paint — *2.3 s*
  - **[best-practices] `image-size-responsive`** (0/100): Serves images with low resolution
  - **[performance] `document-latency-insight`** (0/100): Document request latency — *Est savings of 5,310 ms*
  - **[performance] `image-delivery-insight`** (0/100): Improve image delivery — *Est savings of 190 KiB*
  - **[performance] `lcp-discovery-insight`** (0/100): LCP request discovery
  - **[performance] `network-dependency-tree-insight`** (0/100): Network dependency tree
  - **[performance] `uses-responsive-images`** (0/100): Properly size images — *Est savings of 162 KiB*
  - **[performance] `unminified-javascript`** (0/100): Minify JavaScript — *Est savings of 24 KiB*
  - **[performance] `unused-javascript`** (0/100): Reduce unused JavaScript — *Est savings of 141 KiB*
  - **[performance] `modern-image-formats`** (0/100): Serve images in next-gen formats — *Est savings of 173 KiB*
  - **[performance] `server-response-time`** (0/100): Reduce initial server response time — *Root document took 5,410 ms*
  - **[performance] `largest-contentful-paint-element`** (0/100): Largest Contentful Paint element — *3,920 ms*
  - **[performance] `bf-cache`** (0/100): Page prevented back/forward cache restoration — *1 failure reason*
  - **[performance] `cache-insight`** (50/100): Use efficient cache lifetimes — *Est savings of 11 KiB*
  - **[performance] `offscreen-images`** (50/100): Defer offscreen images — *Est savings of 2 KiB*
  - **[performance] `legacy-javascript`** (50/100): Avoid serving legacy JavaScript to modern browsers — *Est savings of 0 KiB*
  - **[performance] `prioritize-lcp-image`** (50/100): Preload Largest Contentful Paint image
  - **[performance] `uses-long-cache-ttl`** (50/100): Serve static assets with an efficient cache policy — *2 resources found*
  - **[performance] `max-potential-fid`** (77/100): Max Potential First Input Delay — *170 ms*
  - **[performance] `interactive`** (87/100): Time to Interactive — *4.1 s*

### user-dashboard (desktop) — `/dashboard`
- LCP: 1.0 s | CLS: 0 | TBT: 0 ms | Transfer: 568.6 KiB | Final URL: `https://kerjasama.del.ac.id/dashboard`
  - **[performance] `largest-contentful-paint`** (94/100): Largest Contentful Paint — *1.0 s*
  - **[performance] `image-delivery-insight`** (0/100): Improve image delivery — *Est savings of 185 KiB*
  - **[performance] `lcp-discovery-insight`** (0/100): LCP request discovery
  - **[performance] `network-dependency-tree-insight`** (0/100): Network dependency tree
  - **[performance] `uses-responsive-images`** (0/100): Properly size images — *Est savings of 161 KiB*
  - **[performance] `unminified-javascript`** (0/100): Minify JavaScript — *Est savings of 24 KiB*
  - **[performance] `unused-javascript`** (0/100): Reduce unused JavaScript — *Est savings of 140 KiB*
  - **[performance] `modern-image-formats`** (0/100): Serve images in next-gen formats — *Est savings of 173 KiB*
  - **[performance] `prioritize-lcp-image`** (0/100): Preload Largest Contentful Paint image — *Est savings of 100 ms*
  - **[performance] `bf-cache`** (0/100): Page prevented back/forward cache restoration — *1 failure reason*
  - **[performance] `cache-insight`** (50/100): Use efficient cache lifetimes — *Est savings of 20 KiB*
  - **[performance] `legacy-javascript`** (50/100): Avoid serving legacy JavaScript to modern browsers — *Est savings of 0 KiB*
  - **[performance] `uses-long-cache-ttl`** (50/100): Serve static assets with an efficient cache policy — *2 resources found*

### user-mou (mobile) — `/mou`
- LCP: 2.5 s | CLS: 0 | TBT: 20 ms | Transfer: 366.2 KiB | Final URL: `https://kerjasama.del.ac.id/mou`
  - **[performance] `largest-contentful-paint`** (90/100): Largest Contentful Paint — *2.5 s*
  - **[performance] `first-contentful-paint`** (81/100): First Contentful Paint — *2.1 s*
  - **[performance] `speed-index`** (99/100): Speed Index — *2.1 s*
  - **[best-practices] `font-size`** (0/100): Document doesn't use legible font sizes — *52.26% legible text*
  - **[performance] `network-dependency-tree-insight`** (0/100): Network dependency tree
  - **[performance] `unminified-javascript`** (0/100): Minify JavaScript — *Est savings of 24 KiB*
  - **[performance] `unused-javascript`** (0/100): Reduce unused JavaScript — *Est savings of 115 KiB*
  - **[performance] `bf-cache`** (0/100): Page prevented back/forward cache restoration — *1 failure reason*
  - **[performance] `offscreen-images`** (50/100): Defer offscreen images — *Est savings of 2 KiB*
  - **[performance] `legacy-javascript`** (50/100): Avoid serving legacy JavaScript to modern browsers — *Est savings of 0 KiB*
  - **[performance] `uses-long-cache-ttl`** (50/100): Serve static assets with an efficient cache policy — *1 resource found*
  - **[performance] `interactive`** (97/100): Time to Interactive — *2.7 s*
  - **[performance] `max-potential-fid`** (98/100): Max Potential First Input Delay — *90 ms*

### user-mou (desktop) — `/mou`
- LCP: 0.6 s | CLS: 0 | TBT: 0 ms | Transfer: 366.2 KiB | Final URL: `https://kerjasama.del.ac.id/mou`
  - **[performance] `largest-contentful-paint`** (99/100): Largest Contentful Paint — *0.6 s*
  - **[accessibility] `color-contrast`** (0/100): Background and foreground colors do not have a sufficient contrast ratio.
  - **[performance] `network-dependency-tree-insight`** (0/100): Network dependency tree
  - **[performance] `unminified-javascript`** (0/100): Minify JavaScript — *Est savings of 24 KiB*
  - **[performance] `unused-javascript`** (0/100): Reduce unused JavaScript — *Est savings of 115 KiB*
  - **[performance] `bf-cache`** (0/100): Page prevented back/forward cache restoration — *1 failure reason*
  - **[performance] `legacy-javascript`** (50/100): Avoid serving legacy JavaScript to modern browsers — *Est savings of 0 KiB*
  - **[performance] `uses-long-cache-ttl`** (50/100): Serve static assets with an efficient cache policy — *1 resource found*

### user-pks (mobile) — `/pks`
- LCP: 2.5 s | CLS: 0 | TBT: 20 ms | Transfer: 367.6 KiB | Final URL: `https://kerjasama.del.ac.id/pks`
  - **[performance] `largest-contentful-paint`** (90/100): Largest Contentful Paint — *2.5 s*
  - **[performance] `first-contentful-paint`** (81/100): First Contentful Paint — *2.1 s*
  - **[performance] `speed-index`** (99/100): Speed Index — *2.1 s*
  - **[best-practices] `font-size`** (0/100): Document doesn't use legible font sizes — *46.97% legible text*
  - **[performance] `network-dependency-tree-insight`** (0/100): Network dependency tree
  - **[performance] `unminified-javascript`** (0/100): Minify JavaScript — *Est savings of 24 KiB*
  - **[performance] `unused-javascript`** (0/100): Reduce unused JavaScript — *Est savings of 115 KiB*
  - **[performance] `bf-cache`** (0/100): Page prevented back/forward cache restoration — *1 failure reason*
  - **[performance] `offscreen-images`** (50/100): Defer offscreen images — *Est savings of 2 KiB*
  - **[performance] `legacy-javascript`** (50/100): Avoid serving legacy JavaScript to modern browsers — *Est savings of 0 KiB*
  - **[performance] `uses-long-cache-ttl`** (50/100): Serve static assets with an efficient cache policy — *1 resource found*
  - **[performance] `interactive`** (97/100): Time to Interactive — *2.7 s*
  - **[performance] `max-potential-fid`** (98/100): Max Potential First Input Delay — *90 ms*

### user-pks (desktop) — `/pks`
- LCP: 0.6 s | CLS: 0 | TBT: 0 ms | Transfer: 367.7 KiB | Final URL: `https://kerjasama.del.ac.id/pks`
  - **[performance] `largest-contentful-paint`** (99/100): Largest Contentful Paint — *0.6 s*
  - **[accessibility] `color-contrast`** (0/100): Background and foreground colors do not have a sufficient contrast ratio.
  - **[performance] `network-dependency-tree-insight`** (0/100): Network dependency tree
  - **[performance] `unminified-javascript`** (0/100): Minify JavaScript — *Est savings of 24 KiB*
  - **[performance] `unused-javascript`** (0/100): Reduce unused JavaScript — *Est savings of 115 KiB*
  - **[performance] `bf-cache`** (0/100): Page prevented back/forward cache restoration — *1 failure reason*
  - **[performance] `legacy-javascript`** (50/100): Avoid serving legacy JavaScript to modern browsers — *Est savings of 0 KiB*
  - **[performance] `uses-long-cache-ttl`** (50/100): Serve static assets with an efficient cache policy — *1 resource found*

### user-ia (mobile) — `/ia`
- LCP: 2.6 s | CLS: 0 | TBT: 80 ms | Transfer: 368.6 KiB | Final URL: `https://kerjasama.del.ac.id/ia`
  - **[performance] `total-blocking-time`** (99/100): Total Blocking Time — *80 ms*
  - **[performance] `largest-contentful-paint`** (88/100): Largest Contentful Paint — *2.6 s*
  - **[performance] `first-contentful-paint`** (77/100): First Contentful Paint — *2.2 s*
  - **[performance] `speed-index`** (99/100): Speed Index — *2.2 s*
  - **[best-practices] `font-size`** (0/100): Document doesn't use legible font sizes — *49.3% legible text*
  - **[performance] `network-dependency-tree-insight`** (0/100): Network dependency tree
  - **[performance] `unused-javascript`** (0/100): Reduce unused JavaScript — *Est savings of 115 KiB*
  - **[performance] `largest-contentful-paint-element`** (0/100): Largest Contentful Paint element — *2,580 ms*
  - **[performance] `bf-cache`** (0/100): Page prevented back/forward cache restoration — *1 failure reason*
  - **[performance] `offscreen-images`** (50/100): Defer offscreen images — *Est savings of 2 KiB*
  - **[performance] `unminified-javascript`** (50/100): Minify JavaScript — *Est savings of 24 KiB*
  - **[performance] `legacy-javascript`** (50/100): Avoid serving legacy JavaScript to modern browsers — *Est savings of 0 KiB*
  - **[performance] `uses-long-cache-ttl`** (50/100): Serve static assets with an efficient cache policy — *1 resource found*
  - **[performance] `max-potential-fid`** (80/100): Max Potential First Input Delay — *160 ms*
  - **[performance] `interactive`** (96/100): Time to Interactive — *2.9 s*

### user-ia (desktop) — `/ia`
- LCP: 0.6 s | CLS: 0 | TBT: 0 ms | Transfer: 368.5 KiB | Final URL: `https://kerjasama.del.ac.id/ia`
  - **[accessibility] `color-contrast`** (0/100): Background and foreground colors do not have a sufficient contrast ratio.
  - **[performance] `network-dependency-tree-insight`** (0/100): Network dependency tree
  - **[performance] `unminified-javascript`** (0/100): Minify JavaScript — *Est savings of 24 KiB*
  - **[performance] `unused-javascript`** (0/100): Reduce unused JavaScript — *Est savings of 115 KiB*
  - **[performance] `bf-cache`** (0/100): Page prevented back/forward cache restoration — *1 failure reason*
  - **[performance] `legacy-javascript`** (50/100): Avoid serving legacy JavaScript to modern browsers — *Est savings of 0 KiB*
  - **[performance] `uses-long-cache-ttl`** (50/100): Serve static assets with an efficient cache policy — *1 resource found*

### user-analisis (mobile) — `/analisis`
- LCP: 2.5 s | CLS: 0 | TBT: 20 ms | Transfer: 352.7 KiB | Final URL: `https://kerjasama.del.ac.id/analisis`
  - **[performance] `largest-contentful-paint`** (90/100): Largest Contentful Paint — *2.5 s*
  - **[performance] `first-contentful-paint`** (81/100): First Contentful Paint — *2.1 s*
  - **[performance] `speed-index`** (99/100): Speed Index — *2.1 s*
  - **[performance] `network-dependency-tree-insight`** (0/100): Network dependency tree
  - **[performance] `unminified-javascript`** (0/100): Minify JavaScript — *Est savings of 24 KiB*
  - **[performance] `unused-javascript`** (0/100): Reduce unused JavaScript — *Est savings of 116 KiB*
  - **[performance] `bf-cache`** (0/100): Page prevented back/forward cache restoration — *1 failure reason*
  - **[performance] `legacy-javascript`** (50/100): Avoid serving legacy JavaScript to modern browsers — *Est savings of 0 KiB*
  - **[performance] `uses-long-cache-ttl`** (50/100): Serve static assets with an efficient cache policy — *1 resource found*
  - **[performance] `max-potential-fid`** (97/100): Max Potential First Input Delay — *100 ms*
  - **[performance] `interactive`** (98/100): Time to Interactive — *2.6 s*

### user-analisis (desktop) — `/analisis`
- LCP: 0.6 s | CLS: 0 | TBT: 0 ms | Transfer: 352.7 KiB | Final URL: `https://kerjasama.del.ac.id/analisis`
  - **[performance] `network-dependency-tree-insight`** (0/100): Network dependency tree
  - **[performance] `unminified-javascript`** (0/100): Minify JavaScript — *Est savings of 24 KiB*
  - **[performance] `unused-javascript`** (0/100): Reduce unused JavaScript — *Est savings of 116 KiB*
  - **[performance] `bf-cache`** (0/100): Page prevented back/forward cache restoration — *1 failure reason*
  - **[performance] `legacy-javascript`** (50/100): Avoid serving legacy JavaScript to modern browsers — *Est savings of 0 KiB*
  - **[performance] `uses-long-cache-ttl`** (50/100): Serve static assets with an efficient cache policy — *1 resource found*

### user-laporan-dikti (mobile) — `/analisis/laporan-dikti`
- LCP: 2.4 s | CLS: 0 | TBT: 30 ms | Transfer: 335.3 KiB | Final URL: `https://kerjasama.del.ac.id/analisis/laporan-dikti`
  - **[performance] `largest-contentful-paint`** (91/100): Largest Contentful Paint — *2.4 s*
  - **[performance] `first-contentful-paint`** (82/100): First Contentful Paint — *2.1 s*
  - **[performance] `speed-index`** (99/100): Speed Index — *2.1 s*
  - **[performance] `network-dependency-tree-insight`** (0/100): Network dependency tree
  - **[performance] `unminified-javascript`** (0/100): Minify JavaScript — *Est savings of 24 KiB*
  - **[performance] `unused-javascript`** (0/100): Reduce unused JavaScript — *Est savings of 117 KiB*
  - **[performance] `bf-cache`** (0/100): Page prevented back/forward cache restoration — *1 failure reason*
  - **[performance] `offscreen-images`** (50/100): Defer offscreen images — *Est savings of 2 KiB*
  - **[performance] `legacy-javascript`** (50/100): Avoid serving legacy JavaScript to modern browsers — *Est savings of 0 KiB*
  - **[performance] `uses-long-cache-ttl`** (50/100): Serve static assets with an efficient cache policy — *1 resource found*
  - **[performance] `interactive`** (98/100): Time to Interactive — *2.5 s*
  - **[performance] `max-potential-fid`** (98/100): Max Potential First Input Delay — *80 ms*

### user-laporan-dikti (desktop) — `/analisis/laporan-dikti`
- LCP: 1.2 s | CLS: 0 | TBT: 0 ms | Transfer: 336.2 KiB | Final URL: `https://kerjasama.del.ac.id/analisis/laporan-dikti`
  - **[performance] `largest-contentful-paint`** (88/100): Largest Contentful Paint — *1.2 s*
  - **[performance] `speed-index`** (13/100): Speed Index — *3.8 s*
  - **[performance] `first-contentful-paint`** (76/100): First Contentful Paint — *1.2 s*
  - **[performance] `network-dependency-tree-insight`** (0/100): Network dependency tree
  - **[performance] `unminified-javascript`** (0/100): Minify JavaScript — *Est savings of 24 KiB*
  - **[performance] `unused-javascript`** (0/100): Reduce unused JavaScript — *Est savings of 117 KiB*
  - **[performance] `largest-contentful-paint-element`** (0/100): Largest Contentful Paint element — *1,250 ms*
  - **[performance] `bf-cache`** (0/100): Page prevented back/forward cache restoration — *1 failure reason*
  - **[performance] `legacy-javascript`** (50/100): Avoid serving legacy JavaScript to modern browsers — *Est savings of 0 KiB*
  - **[performance] `uses-long-cache-ttl`** (50/100): Serve static assets with an efficient cache policy — *1 resource found*

### user-bukti-manfaat (mobile) — `/bukti-manfaat`
- LCP: 5.2 s | CLS: 0 | TBT: 30 ms | Transfer: 296.7 KiB | Final URL: `https://kerjasama.del.ac.id/bukti-manfaat`
  - **[performance] `largest-contentful-paint`** (23/100): Largest Contentful Paint — *5.2 s*
  - **[performance] `first-contentful-paint`** (11/100): First Contentful Paint — *4.8 s*
  - **[performance] `speed-index`** (26/100): Speed Index — *7.6 s*
  - **[performance] `network-dependency-tree-insight`** (0/100): Network dependency tree
  - **[performance] `unminified-javascript`** (0/100): Minify JavaScript — *Est savings of 24 KiB*
  - **[performance] `unused-javascript`** (0/100): Reduce unused JavaScript — *Est savings of 117 KiB*
  - **[performance] `largest-contentful-paint-element`** (0/100): Largest Contentful Paint element — *5,210 ms*
  - **[performance] `bf-cache`** (0/100): Page prevented back/forward cache restoration — *1 failure reason*
  - **[performance] `offscreen-images`** (50/100): Defer offscreen images — *Est savings of 2 KiB*
  - **[performance] `legacy-javascript`** (50/100): Avoid serving legacy JavaScript to modern browsers — *Est savings of 0 KiB*
  - **[performance] `uses-long-cache-ttl`** (50/100): Serve static assets with an efficient cache policy — *1 resource found*
  - **[performance] `interactive`** (74/100): Time to Interactive — *5.2 s*
  - **[performance] `max-potential-fid`** (98/100): Max Potential First Input Delay — *80 ms*

### user-bukti-manfaat (desktop) — `/bukti-manfaat`
- LCP: 1.9 s | CLS: 0 | TBT: 0 ms | Transfer: 297.5 KiB | Final URL: `https://kerjasama.del.ac.id/bukti-manfaat`
  - **[performance] `largest-contentful-paint`** (66/100): Largest Contentful Paint — *1.9 s*
  - **[performance] `speed-index`** (10/100): Speed Index — *4.0 s*
  - **[performance] `first-contentful-paint`** (36/100): First Contentful Paint — *1.9 s*
  - **[performance] `network-dependency-tree-insight`** (0/100): Network dependency tree
  - **[performance] `unminified-javascript`** (0/100): Minify JavaScript — *Est savings of 24 KiB*
  - **[performance] `unused-javascript`** (0/100): Reduce unused JavaScript — *Est savings of 117 KiB*
  - **[performance] `largest-contentful-paint-element`** (0/100): Largest Contentful Paint element — *1,920 ms*
  - **[performance] `bf-cache`** (0/100): Page prevented back/forward cache restoration — *1 failure reason*
  - **[performance] `legacy-javascript`** (50/100): Avoid serving legacy JavaScript to modern browsers — *Est savings of 0 KiB*
  - **[performance] `uses-long-cache-ttl`** (50/100): Serve static assets with an efficient cache policy — *1 resource found*
  - **[performance] `interactive`** (96/100): Time to Interactive — *1.9 s*

### user-komentar-naskah (mobile) — `/komentar-naskah`
- LCP: 2.9 s | CLS: 0 | TBT: 10 ms | Transfer: 330.8 KiB | Final URL: `https://kerjasama.del.ac.id/komentar-naskah`
  - **[performance] `largest-contentful-paint`** (80/100): Largest Contentful Paint — *2.9 s*
  - **[performance] `speed-index`** (6/100): Speed Index — *11.0 s*
  - **[performance] `first-contentful-paint`** (63/100): First Contentful Paint — *2.6 s*
  - **[best-practices] `font-size`** (0/100): Document doesn't use legible font sizes — *43.97% legible text*
  - **[performance] `network-dependency-tree-insight`** (0/100): Network dependency tree
  - **[performance] `unminified-javascript`** (0/100): Minify JavaScript — *Est savings of 24 KiB*
  - **[performance] `unused-javascript`** (0/100): Reduce unused JavaScript — *Est savings of 116 KiB*
  - **[performance] `largest-contentful-paint-element`** (0/100): Largest Contentful Paint element — *2,900 ms*
  - **[performance] `bf-cache`** (0/100): Page prevented back/forward cache restoration — *1 failure reason*
  - **[performance] `offscreen-images`** (50/100): Defer offscreen images — *Est savings of 2 KiB*
  - **[performance] `legacy-javascript`** (50/100): Avoid serving legacy JavaScript to modern browsers — *Est savings of 0 KiB*
  - **[performance] `uses-long-cache-ttl`** (50/100): Serve static assets with an efficient cache policy — *1 resource found*
  - **[performance] `interactive`** (96/100): Time to Interactive — *2.9 s*
  - **[performance] `max-potential-fid`** (99/100): Max Potential First Input Delay — *80 ms*

### user-komentar-naskah (desktop) — `/komentar-naskah`
- LCP: 1.1 s | CLS: 0 | TBT: 0 ms | Transfer: 330.7 KiB | Final URL: `https://kerjasama.del.ac.id/komentar-naskah`
  - **[performance] `largest-contentful-paint`** (92/100): Largest Contentful Paint — *1.1 s*
  - **[performance] `speed-index`** (1/100): Speed Index — *5.8 s*
  - **[performance] `first-contentful-paint`** (83/100): First Contentful Paint — *1.1 s*
  - **[performance] `document-latency-insight`** (0/100): Document request latency — *Est savings of 530 ms*
  - **[performance] `network-dependency-tree-insight`** (0/100): Network dependency tree
  - **[performance] `unminified-javascript`** (0/100): Minify JavaScript — *Est savings of 24 KiB*
  - **[performance] `unused-javascript`** (0/100): Reduce unused JavaScript — *Est savings of 116 KiB*
  - **[performance] `server-response-time`** (0/100): Reduce initial server response time — *Root document took 630 ms*
  - **[performance] `bf-cache`** (0/100): Page prevented back/forward cache restoration — *1 failure reason*
  - **[performance] `legacy-javascript`** (50/100): Avoid serving legacy JavaScript to modern browsers — *Est savings of 0 KiB*
  - **[performance] `uses-long-cache-ttl`** (50/100): Serve static assets with an efficient cache policy — *1 resource found*

### user-spmi-ami (mobile) — `/spmi-ami`
- LCP: 4.0 s | CLS: 0 | TBT: 40 ms | Transfer: 351.7 KiB | Final URL: `https://kerjasama.del.ac.id/spmi-ami`
  - **[performance] `largest-contentful-paint`** (50/100): Largest Contentful Paint — *4.0 s*
  - **[performance] `speed-index`** (12/100): Speed Index — *9.4 s*
  - **[performance] `first-contentful-paint`** (27/100): First Contentful Paint — *3.8 s*
  - **[performance] `network-dependency-tree-insight`** (0/100): Network dependency tree
  - **[performance] `unminified-javascript`** (0/100): Minify JavaScript — *Est savings of 24 KiB*
  - **[performance] `unused-javascript`** (0/100): Reduce unused JavaScript — *Est savings of 117 KiB*
  - **[performance] `largest-contentful-paint-element`** (0/100): Largest Contentful Paint element — *3,990 ms*
  - **[performance] `bf-cache`** (0/100): Page prevented back/forward cache restoration — *1 failure reason*
  - **[performance] `legacy-javascript`** (50/100): Avoid serving legacy JavaScript to modern browsers — *Est savings of 0 KiB*
  - **[performance] `uses-long-cache-ttl`** (50/100): Serve static assets with an efficient cache policy — *1 resource found*
  - **[performance] `interactive`** (85/100): Time to Interactive — *4.2 s*
  - **[performance] `max-potential-fid`** (93/100): Max Potential First Input Delay — *120 ms*

### user-spmi-ami (desktop) — `/spmi-ami`
- LCP: 2.8 s | CLS: 0 | TBT: 0 ms | Transfer: 351.7 KiB | Final URL: `https://kerjasama.del.ac.id/spmi-ami`
  - **[performance] `largest-contentful-paint`** (37/100): Largest Contentful Paint — *2.8 s*
  - **[performance] `speed-index`** (0/100): Speed Index — *6.6 s*
  - **[performance] `first-contentful-paint`** (9/100): First Contentful Paint — *2.8 s*
  - **[performance] `network-dependency-tree-insight`** (0/100): Network dependency tree
  - **[performance] `unminified-javascript`** (0/100): Minify JavaScript — *Est savings of 24 KiB*
  - **[performance] `unused-javascript`** (0/100): Reduce unused JavaScript — *Est savings of 117 KiB*
  - **[performance] `largest-contentful-paint-element`** (0/100): Largest Contentful Paint element — *2,840 ms*
  - **[performance] `bf-cache`** (0/100): Page prevented back/forward cache restoration — *1 failure reason*
  - **[performance] `legacy-javascript`** (50/100): Avoid serving legacy JavaScript to modern browsers — *Est savings of 0 KiB*
  - **[performance] `uses-long-cache-ttl`** (50/100): Serve static assets with an efficient cache policy — *1 resource found*
  - **[performance] `interactive`** (83/100): Time to Interactive — *2.8 s*

### user-struktur (mobile) — `/struktur-organisasi`
- LCP: 4.6 s | CLS: 0 | TBT: 100 ms | Transfer: 292.3 KiB | Final URL: `https://kerjasama.del.ac.id/struktur-organisasi`
  - **[performance] `total-blocking-time`** (98/100): Total Blocking Time — *100 ms*
  - **[performance] `largest-contentful-paint`** (34/100): Largest Contentful Paint — *4.6 s*
  - **[performance] `speed-index`** (0/100): Speed Index — *19.7 s*
  - **[performance] `first-contentful-paint`** (19/100): First Contentful Paint — *4.2 s*
  - **[accessibility] `color-contrast`** (0/100): Background and foreground colors do not have a sufficient contrast ratio.
  - **[accessibility] `heading-order`** (0/100): Heading elements are not in a sequentially-descending order
  - **[best-practices] `font-size`** (0/100): Document doesn't use legible font sizes — *26.62% legible text*
  - **[performance] `network-dependency-tree-insight`** (0/100): Network dependency tree
  - **[performance] `unminified-javascript`** (0/100): Minify JavaScript — *Est savings of 24 KiB*
  - **[performance] `unused-javascript`** (0/100): Reduce unused JavaScript — *Est savings of 116 KiB*
  - **[performance] `largest-contentful-paint-element`** (0/100): Largest Contentful Paint element — *4,640 ms*
  - **[performance] `bf-cache`** (0/100): Page prevented back/forward cache restoration — *1 failure reason*
  - **[performance] `offscreen-images`** (50/100): Defer offscreen images — *Est savings of 2 KiB*
  - **[performance] `legacy-javascript`** (50/100): Avoid serving legacy JavaScript to modern browsers — *Est savings of 0 KiB*
  - **[performance] `uses-long-cache-ttl`** (50/100): Serve static assets with an efficient cache policy — *1 resource found*
  - **[performance] `interactive`** (81/100): Time to Interactive — *4.6 s*
  - **[performance] `max-potential-fid`** (89/100): Max Potential First Input Delay — *130 ms*

### user-struktur (desktop) — `/struktur-organisasi`
- LCP: 1.3 s | CLS: 0 | TBT: 0 ms | Transfer: 292.3 KiB | Final URL: `https://kerjasama.del.ac.id/struktur-organisasi`
  - **[performance] `largest-contentful-paint`** (88/100): Largest Contentful Paint — *1.3 s*
  - **[performance] `speed-index`** (0/100): Speed Index — *7.3 s*
  - **[performance] `first-contentful-paint`** (75/100): First Contentful Paint — *1.2 s*
  - **[accessibility] `color-contrast`** (0/100): Background and foreground colors do not have a sufficient contrast ratio.
  - **[accessibility] `heading-order`** (0/100): Heading elements are not in a sequentially-descending order
  - **[performance] `network-dependency-tree-insight`** (0/100): Network dependency tree
  - **[performance] `unminified-javascript`** (0/100): Minify JavaScript — *Est savings of 24 KiB*
  - **[performance] `unused-javascript`** (0/100): Reduce unused JavaScript — *Est savings of 116 KiB*
  - **[performance] `largest-contentful-paint-element`** (0/100): Largest Contentful Paint element — *1,270 ms*
  - **[performance] `bf-cache`** (0/100): Page prevented back/forward cache restoration — *1 failure reason*
  - **[performance] `legacy-javascript`** (50/100): Avoid serving legacy JavaScript to modern browsers — *Est savings of 0 KiB*
  - **[performance] `uses-long-cache-ttl`** (50/100): Serve static assets with an efficient cache policy — *1 resource found*

### user-panduan (mobile) — `/panduan-sop`
- LCP: 3.3 s | CLS: 0 | TBT: 60 ms | Transfer: 286.1 KiB | Final URL: `https://kerjasama.del.ac.id/panduan-sop`
  - **[performance] `largest-contentful-paint`** (70/100): Largest Contentful Paint — *3.3 s*
  - **[performance] `speed-index`** (0/100): Speed Index — *29.1 s*
  - **[performance] `first-contentful-paint`** (48/100): First Contentful Paint — *3.0 s*
  - **[performance] `document-latency-insight`** (0/100): Document request latency — *Est savings of 9,390 ms*
  - **[performance] `network-dependency-tree-insight`** (0/100): Network dependency tree
  - **[performance] `unused-javascript`** (0/100): Reduce unused JavaScript — *Est savings of 116 KiB*
  - **[performance] `server-response-time`** (0/100): Reduce initial server response time — *Root document took 9,490 ms*
  - **[performance] `largest-contentful-paint-element`** (0/100): Largest Contentful Paint element — *3,290 ms*
  - **[performance] `bf-cache`** (0/100): Page prevented back/forward cache restoration — *1 failure reason*
  - **[performance] `offscreen-images`** (50/100): Defer offscreen images — *Est savings of 2 KiB*
  - **[performance] `unminified-javascript`** (50/100): Minify JavaScript — *Est savings of 24 KiB*
  - **[performance] `legacy-javascript`** (50/100): Avoid serving legacy JavaScript to modern browsers — *Est savings of 0 KiB*
  - **[performance] `uses-long-cache-ttl`** (50/100): Serve static assets with an efficient cache policy — *1 resource found*
  - **[performance] `max-potential-fid`** (85/100): Max Potential First Input Delay — *150 ms*
  - **[performance] `interactive`** (92/100): Time to Interactive — *3.5 s*

### user-panduan (desktop) — `/panduan-sop`
- LCP: 2.3 s | CLS: 0 | TBT: 0 ms | Transfer: 286.1 KiB | Final URL: `https://kerjasama.del.ac.id/panduan-sop`
  - **[performance] `largest-contentful-paint`** (52/100): Largest Contentful Paint — *2.3 s*
  - **[performance] `speed-index`** (0/100): Speed Index — *6.7 s*
  - **[performance] `first-contentful-paint`** (19/100): First Contentful Paint — *2.3 s*
  - **[performance] `network-dependency-tree-insight`** (0/100): Network dependency tree
  - **[performance] `unminified-javascript`** (0/100): Minify JavaScript — *Est savings of 24 KiB*
  - **[performance] `unused-javascript`** (0/100): Reduce unused JavaScript — *Est savings of 116 KiB*
  - **[performance] `largest-contentful-paint-element`** (0/100): Largest Contentful Paint element — *2,320 ms*
  - **[performance] `bf-cache`** (0/100): Page prevented back/forward cache restoration — *1 failure reason*
  - **[performance] `legacy-javascript`** (50/100): Avoid serving legacy JavaScript to modern browsers — *Est savings of 0 KiB*
  - **[performance] `uses-long-cache-ttl`** (50/100): Serve static assets with an efficient cache policy — *1 resource found*
  - **[performance] `interactive`** (92/100): Time to Interactive — *2.3 s*

### user-petunjuk (mobile) — `/petunjuk`
- LCP: 3.1 s | CLS: 0 | TBT: 20 ms | Transfer: 271.4 KiB | Final URL: `https://kerjasama.del.ac.id/petunjuk`
  - **[performance] `largest-contentful-paint`** (74/100): Largest Contentful Paint — *3.1 s*
  - **[performance] `speed-index`** (8/100): Speed Index — *10.4 s*
  - **[performance] `first-contentful-paint`** (56/100): First Contentful Paint — *2.8 s*
  - **[performance] `network-dependency-tree-insight`** (0/100): Network dependency tree
  - **[performance] `unminified-javascript`** (0/100): Minify JavaScript — *Est savings of 24 KiB*
  - **[performance] `unused-javascript`** (0/100): Reduce unused JavaScript — *Est savings of 117 KiB*
  - **[performance] `largest-contentful-paint-element`** (0/100): Largest Contentful Paint element — *3,130 ms*
  - **[performance] `bf-cache`** (0/100): Page prevented back/forward cache restoration — *1 failure reason*
  - **[performance] `offscreen-images`** (50/100): Defer offscreen images — *Est savings of 2 KiB*
  - **[performance] `legacy-javascript`** (50/100): Avoid serving legacy JavaScript to modern browsers — *Est savings of 0 KiB*
  - **[performance] `uses-long-cache-ttl`** (50/100): Serve static assets with an efficient cache policy — *1 resource found*
  - **[performance] `interactive`** (94/100): Time to Interactive — *3.2 s*
  - **[performance] `max-potential-fid`** (96/100): Max Potential First Input Delay — *100 ms*

### user-petunjuk (desktop) — `/petunjuk`
- LCP: 0.9 s | CLS: 0 | TBT: 0 ms | Transfer: 270.5 KiB | Final URL: `https://kerjasama.del.ac.id/petunjuk`
  - **[performance] `largest-contentful-paint`** (96/100): Largest Contentful Paint — *0.9 s*
  - **[performance] `speed-index`** (3/100): Speed Index — *5.0 s*
  - **[performance] `first-contentful-paint`** (91/100): First Contentful Paint — *0.9 s*
  - **[performance] `document-latency-insight`** (0/100): Document request latency — *Est savings of 720 ms*
  - **[performance] `network-dependency-tree-insight`** (0/100): Network dependency tree
  - **[performance] `unminified-javascript`** (0/100): Minify JavaScript — *Est savings of 24 KiB*
  - **[performance] `unused-javascript`** (0/100): Reduce unused JavaScript — *Est savings of 117 KiB*
  - **[performance] `server-response-time`** (0/100): Reduce initial server response time — *Root document took 820 ms*
  - **[performance] `bf-cache`** (0/100): Page prevented back/forward cache restoration — *1 failure reason*
  - **[performance] `legacy-javascript`** (50/100): Avoid serving legacy JavaScript to modern browsers — *Est savings of 0 KiB*
  - **[performance] `uses-long-cache-ttl`** (50/100): Serve static assets with an efficient cache policy — *1 resource found*

