import { notifications } from '../notifications';
import mouDetail from './mou-detail';
import { roles } from './peran';

/**
 * Mock Daftar MoU User (Figma 2001:12615 dan state-nya s.d. 2001:14781).
 * ⚠️ USULAN, belum sesuai PDM (TASK-MODUL-B_KSDAS.md § 6.2, K-5, K-8).
 *
 * Peran preview dipilih lewat `?peran=` (Fase 1, tanpa login): dekan (bawaan), dekan-terkunci
 * (varian "alternatif" 2001:14781), rektor (2001:14484), akreditator (2001:14244).
 * Aturan unduh/cakupan di bawah = perilaku UI dari Figma; aturan bisnisnya belum diketahui (TASK § 4).
 *
 * Bentuk peran: lihat PreviewRole di ./peran.js.
 */

export default {
    ...mouDetail,
    roles,
    /** Dikirim Livewire dari `?peran=`; bawaan Dekan FITE (frame 2001:12615). */
    role: 'dekan',
    notifications,
    /** Jumlah halaman PDF di pratinjau (Figma: Doc-53 "1 / 5", Doc-47 "1 / 6"); lainnya 1. */
    pdfPages: { 'Doc-53': 5, 'Doc-47': 6 },
};
