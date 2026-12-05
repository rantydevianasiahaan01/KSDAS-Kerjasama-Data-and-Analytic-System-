import { auditEntries } from './audit-log-entries';
import { notifications } from './notifications';
import { adminUser } from './session';

/**
 * Props halaman Riwayat (/admin/riwayat). `source: 'mock'` = log lokal dari aksi demo
 * (lib/demo-store.js) ikut digabung; data server menimpa `entries` dan `source`.
 */
export default {
    layout: { user: adminUser, notifications },
    entries: auditEntries,
    source: 'mock',
};
