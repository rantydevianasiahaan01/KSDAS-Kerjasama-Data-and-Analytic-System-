/**
 * Registri halaman React Modul B (digabung ke `pages` di ./pages.js).
 * Dipisah agar tidak bentrok dengan registri kelompok lain. Halaman sama untuk semua jenis;
 * mock per jenis. `mock` hanya untuk Fase 1 — USULAN, belum sesuai PDM (TASK-MODUL-B_KSDAS.md § 6.2, K-8).
 */
const adminList = () => import('../pages/modul-b/admin/AdminListPage.jsx');
const adminDetail = () => import('../pages/modul-b/admin/AdminDetailPage.jsx');
const adminForm = () => import('../pages/modul-b/admin/AdminFormPage.jsx');
const adminImport = () => import('../pages/modul-b/admin/AdminImportPage.jsx');
const adminAddendum = () => import('../pages/modul-b/admin/AdminAdendumPage.jsx');
const adminEdit = () => import('../pages/modul-b/admin/AdminEditPage.jsx');
const userList = () => import('../pages/modul-b/user/UserListPage.jsx');

export const modulBPages = {
    'modul-b/admin/mou': { page: adminList, mock: () => import('../mocks/modul-b/mou.js') },
    'modul-b/admin/mou-detail': { page: adminDetail, mock: () => import('../mocks/modul-b/mou-detail.js') },
    'modul-b/admin/mou-form': { page: adminForm, mock: () => import('../mocks/modul-b/mou-form.js') },
    'modul-b/admin/mou-import': { page: adminImport, mock: () => import('../mocks/modul-b/mou-import.js') },
    'modul-b/admin/mou-adendum': { page: adminAddendum, mock: () => import('../mocks/modul-b/mou-detail.js') },
    'modul-b/admin/mou-edit': { page: adminEdit, mock: () => import('../mocks/modul-b/mou-detail.js') },
    'modul-b/user/mou': { page: userList, mock: () => import('../mocks/modul-b/mou-user.js') },

    'modul-b/admin/pks': { page: adminList, mock: () => import('../mocks/modul-b/pks.js') },
    'modul-b/admin/pks-detail': { page: adminDetail, mock: () => import('../mocks/modul-b/pks-detail.js') },
    'modul-b/admin/pks-form': { page: adminForm, mock: () => import('../mocks/modul-b/pks-form.js') },
    'modul-b/admin/pks-import': { page: adminImport, mock: () => import('../mocks/modul-b/pks-import.js') },
    'modul-b/admin/pks-adendum': { page: adminAddendum, mock: () => import('../mocks/modul-b/pks-detail.js') },
    'modul-b/admin/pks-edit': { page: adminEdit, mock: () => import('../mocks/modul-b/pks-detail.js') },
    'modul-b/user/pks': { page: userList, mock: () => import('../mocks/modul-b/pks-user.js') },

    'modul-b/admin/ia': { page: adminList, mock: () => import('../mocks/modul-b/ia.js') },
    'modul-b/admin/ia-detail': { page: adminDetail, mock: () => import('../mocks/modul-b/ia-detail.js') },
    'modul-b/admin/ia-form': { page: adminForm, mock: () => import('../mocks/modul-b/ia-form.js') },
    'modul-b/admin/ia-import': { page: adminImport, mock: () => import('../mocks/modul-b/ia-import.js') },
    'modul-b/admin/ia-adendum': { page: adminAddendum, mock: () => import('../mocks/modul-b/ia-detail.js') },
    'modul-b/admin/ia-edit': { page: adminEdit, mock: () => import('../mocks/modul-b/ia-detail.js') },
    'modul-b/user/ia': { page: userList, mock: () => import('../mocks/modul-b/ia-user.js') },
};
