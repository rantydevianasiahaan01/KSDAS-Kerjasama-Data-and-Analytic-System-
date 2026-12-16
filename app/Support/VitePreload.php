<?php

namespace App\Support;

/**
 * Resolusi preload font & chunk Vite dari manifest produksi agar FCP/LCP
 * tidak tertunda waterfall dan web font tidak memicu pergeseran tata letak (CLS).
 */
class VitePreload
{
    private const FONT_KEYS = [
        'node_modules/@fontsource-variable/inter/files/inter-latin-wght-normal.woff2',
        'node_modules/@fontsource-variable/plus-jakarta-sans/files/plus-jakarta-sans-latin-wght-normal.woff2',
    ];

    private const LIVEWIRE_TO_PAGE = [
        'ksdas.admin.dashboard-livewire' => 'resources/js/pages/admin/DashboardPage.jsx',
        'ksdas.admin.hak-akses-livewire' => 'resources/js/pages/admin/HakAksesPage.jsx',
        'ksdas.admin.riwayat-livewire' => 'resources/js/pages/admin/RiwayatPage.jsx',
        'ksdas.user.dashboard-livewire' => 'resources/js/pages/user/DashboardPage.jsx',
        'ksdas.struktur-organisasi-livewire' => 'resources/js/pages/admin/StrukturOrganisasiPage.jsx',
        'ksdas.panduan-sop-livewire' => 'resources/js/pages/admin/PanduanSopPage.jsx',
        'ksdas.documents-livewire' => 'resources/js/pages/shared/DocumentsPage.jsx',
        'ksdas.placeholder-livewire' => 'resources/js/pages/shared/PlaceholderPage.jsx',
        'ksdas.modul-c.analysis-livewire' => 'resources/js/pages/modul-c/AnalysisPage.jsx',
        'ksdas.modul-c.benefit-evidence-livewire' => 'resources/js/pages/modul-c/BenefitEvidencePage.jsx',
        'ksdas.modul-c.naskah-comment-livewire' => 'resources/js/pages/modul-c/NaskahCommentsPage.jsx',
        'ksdas.modul-c.ami-import-livewire' => 'resources/js/pages/modul-c/AmiImportPage.jsx',
        'ksdas.modul-c.ami-analysis-livewire' => 'resources/js/pages/modul-c/AmiAnalysisPage.jsx',
        'ksdas.modul-c.dikti-report-livewire' => 'resources/js/pages/modul-c/DiktiReportPage.jsx',
        'modul-b.admin.naskah-list-livewire' => 'resources/js/pages/modul-b/admin/AdminListPage.jsx',
        'modul-b.admin.naskah-detail-livewire' => 'resources/js/pages/modul-b/admin/AdminDetailPage.jsx',
        'modul-b.admin.naskah-form-livewire' => 'resources/js/pages/modul-b/admin/AdminFormPage.jsx',
        'modul-b.admin.naskah-import-livewire' => 'resources/js/pages/modul-b/admin/AdminImportPage.jsx',
        'modul-b.admin.naskah-adendum-livewire' => 'resources/js/pages/modul-b/admin/AdminAdendumPage.jsx',
        'modul-b.admin.naskah-edit-livewire' => 'resources/js/pages/modul-b/admin/AdminEditPage.jsx',
        'modul-b.user.naskah-user-livewire' => 'resources/js/pages/modul-b/user/UserListPage.jsx',
        'dev.tokens-livewire' => 'resources/js/pages/dev/TokensPage.jsx',
    ];

    /** @var array<string, array<string, mixed>>|null */
    private static ?array $manifest = null;

    public static function fontPreloads(): string
    {
        $manifest = self::manifest();
        if ($manifest === []) {
            return '';
        }

        $tags = [];
        foreach (self::FONT_KEYS as $key) {
            $file = $manifest[$key]['file'] ?? null;
            if (is_string($file) && $file !== '') {
                $href = htmlspecialchars('/build/' . ltrim($file, '/'), ENT_QUOTES, 'UTF-8');
                $tags[] = "<link rel=\"preload\" as=\"font\" type=\"font/woff2\" href=\"{$href}\" crossorigin />";
            }
        }

        return implode("\n    ", $tags);
    }

    public static function pagePreloads(?string $livewireName): string
    {
        if (! $livewireName) {
            return '';
        }

        $tags = [];
        if (in_array($livewireName, ['ksdas.admin.dashboard-livewire', 'ksdas.user.dashboard-livewire'], true)) {
            $tags[] = '<link rel="preconnect" href="https://tile.openstreetmap.org" crossorigin />';
        }
        if ($livewireName === 'ksdas.user.dashboard-livewire') {
            $tags[] = '<link rel="preload" as="image" type="image/avif" imagesrcset="/images/ksdas/hero-3d-250.avif 250w, /images/ksdas/hero-3d.avif 500w" imagesizes="(max-width: 639px) 112px, (max-width: 1279px) 200px, 249px" fetchpriority="high" />';
        }

        $manifest = self::manifest();
        $entryKey = self::LIVEWIRE_TO_PAGE[$livewireName] ?? null;
        if (! $entryKey || ! isset($manifest[$entryKey])) {
            return implode("\n    ", $tags);
        }

        $seen = [];
        $collect = function (string $key) use (&$collect, &$manifest, &$seen, &$tags): void {
            if (isset($seen[$key]) || ! isset($manifest[$key])) {
                return;
            }
            $seen[$key] = true;
            $item = $manifest[$key];
            if (! empty($item['file']) && str_ends_with((string) $item['file'], '.js')) {
                $href = htmlspecialchars('/build/' . ltrim((string) $item['file'], '/'), ENT_QUOTES, 'UTF-8');
                $tags[] = "<link rel=\"modulepreload\" href=\"{$href}\" />";
            }
            foreach ($item['css'] ?? [] as $css) {
                $href = htmlspecialchars('/build/' . ltrim((string) $css, '/'), ENT_QUOTES, 'UTF-8');
                $tags[] = "<link rel=\"stylesheet\" href=\"{$href}\" />";
            }
            foreach ($item['imports'] ?? [] as $imp) {
                $collect((string) $imp);
            }
        };

        $collect($entryKey);

        return implode("\n    ", array_unique($tags));
    }

    /** @return array<string, array<string, mixed>> */
    private static function manifest(): array
    {
        if (self::$manifest !== null) {
            return self::$manifest;
        }

        if (file_exists(public_path('hot'))) {
            return self::$manifest = [];
        }

        $path = public_path('build/manifest.json');
        if (! is_file($path)) {
            return self::$manifest = [];
        }

        $decoded = json_decode((string) file_get_contents($path), true);

        return self::$manifest = is_array($decoded) ? $decoded : [];
    }
}
