/**
 * Registri halaman React. Kunci = nilai ReactPageLivewire::reactPage().
 * `mock` hanya untuk Fase 1; hapus setelah Livewire mengirim data asli.
 */
export const pages = {
    'dev/tokens': {
        page: () => import('../pages/dev/TokensPage.jsx'),
        mock: () => import('../config/design-tokens.js'),
    },
    'auth/login': {
        page: () => import('../pages/auth/LoginPage.jsx'),
    },
    'admin/dashboard': {
        page: () => import('../pages/admin/DashboardPage.jsx'),
        mock: () => import('../mocks/dashboard-admin.js'),
    },
    'admin/hak-akses': {
        page: () => import('../pages/admin/HakAksesPage.jsx'),
        mock: () => import('../mocks/users-access.js'),
    },
    'admin/riwayat': {
        page: () => import('../pages/admin/RiwayatPage.jsx'),
        mock: () => import('../mocks/audit-log.js'),
    },
    'struktur-organisasi': {
        page: () => import('../pages/StrukturOrganisasiPage.jsx'),
        mock: () => import('../mocks/org-structure.js'),
    },
    'user/dashboard': {
        page: () => import('../pages/user/DashboardPage.jsx'),
        mock: () => import('../mocks/dashboard-user.js'),
    },
    'modul-c/analysis': {
        page: () => import('../pages/modul-c/AnalysisPage.jsx'),
        mock: () => import('../mocks/modul-c/analysis.js'),
    },
    'modul-c/benefit-evidence': {
        page: () => import('../pages/modul-c/BenefitEvidencePage.jsx'),
        mock: () => import('../mocks/modul-c/benefit-evidence.js'),
    },
    'modul-c/naskah-comments': {
        page: () => import('../pages/modul-c/NaskahCommentsPage.jsx'),
        mock: () => import('../mocks/modul-c/naskah-comments.js'),
    },
    'modul-c/ami-import': {
        page: () => import('../pages/modul-c/AmiImportPage.jsx'),
        mock: () => import('../mocks/modul-c/ami-import.js'),
    },
    'modul-c/ami-analysis': {
        page: () => import('../pages/modul-c/AmiAnalysisPage.jsx'),
        mock: () => import('../mocks/modul-c/ami-analysis.js'),
    },
    'modul-c/dikti-report': {
        page: () => import('../pages/modul-c/DiktiReportPage.jsx'),
        mock: () => import('../mocks/modul-c/dikti-report.js'),
    },
    placeholder: {
        page: () => import('../pages/PlaceholderPage.jsx'),
        mock: () => import('../mocks/layout.js'),
    },
};
