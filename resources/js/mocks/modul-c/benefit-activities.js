/**
 * Data contoh (fiktif) tab "Kegiatan & Kunjungan" selama BE belum punya tabel kegiatan (US-2.15).
 * Sengaja TIDAK dimasukkan ke mocks/modul-c/benefit-evidence.js: isi file itu digabung dengan props Livewire, sehingga
 * data contoh bisa ikut tampil seolah-olah data asli. Halaman mengimpor file ini langsung dan memberi label "Data contoh".
 * @type {import('../../lib/modul-c/activities').Activity[]}
 */
export default [
    { id: 'contoh-1', code: 'KGT-01', date: '2026-10-27', endDate: null, type: 'KUNJUNGAN_MITRA', title: 'Contoh: kunjungan balasan ke mitra', mode: 'LURING', location: 'Kampus Mitra Contoh', ownParties: ['Rektor'], partnerParties: ['Mitra Contoh'], files: 3, verified: true },
    { id: 'contoh-2', code: 'KGT-02', date: '2026-09-15', endDate: '2026-09-16', type: 'PELAKSANAAN_PROGRAM', title: 'Contoh: workshop bersama mitra', mode: 'LURING', location: 'Laboratorium IT Del', ownParties: ['Prodi Contoh'], partnerParties: ['Dosen tamu mitra'], files: 4, verified: true },
    { id: 'contoh-3', code: 'KGT-03', date: '2026-06-08', endDate: null, type: 'RAPAT_KOORDINASI', title: 'Contoh: penyusunan rencana penelitian bersama', mode: 'DARING', location: 'Zoom', ownParties: ['Dekan'], partnerParties: ['Koordinator mitra'], files: 2, verified: true },
    { id: 'contoh-4', code: 'KGT-04', date: '2026-03-17', endDate: null, type: 'MONITORING_EVALUASI', title: 'Contoh: evaluasi progres tahap 1', mode: 'DARING', location: 'Google Meet', ownParties: ['Tim IT Del'], partnerParties: ['Tim mitra'], files: 2, verified: false },
    { id: 'contoh-5', code: 'KGT-05', date: '2025-11-24', endDate: null, type: 'KUNJUNGAN_KAMPUS', title: 'Contoh: kunjungan delegasi mitra ke IT Del', mode: 'LURING', location: 'Kampus IT Del', ownParties: ['Wakil Rektor'], partnerParties: ['Delegasi mitra'], files: 3, verified: true },
    { id: 'contoh-6', code: 'KGT-06', date: '2025-10-20', endDate: null, type: 'RAPAT_KOORDINASI', title: 'Contoh: rapat pembuka pelaksanaan IA', mode: 'HYBRID', location: 'Zoom & IT Del', ownParties: ['Rektor'], partnerParties: ['Direktur mitra'], files: 0, verified: false },
];
