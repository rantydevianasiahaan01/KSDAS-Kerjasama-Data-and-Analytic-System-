import { notifications } from '../notifications';
import iaDetail from './ia-detail';
import { roles } from './peran';

/**
 * Mock Daftar IA User (Figma 2001:18218 dan state-nya s.d. 2001:19827).
 * ⚠️ USULAN, belum sesuai PDM. Peran preview: `?peran=` (lihat ./peran.js).
 */
export default {
    ...iaDetail,
    roles,
    role: 'dekan',
    notifications,
    /** Figma: Doc-136 "1 / 3", Doc-58 "1 / 2". */
    pdfPages: { 'Doc-136': 3, 'Doc-58': 2 },
};
