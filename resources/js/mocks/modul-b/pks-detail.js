import pks from './pks';

/**
 * Mock Detail PKS (Figma 2001:5681, Doc-16) + rincian untuk drawer User (2001:16560 Doc-16, 2001:16858 Doc-119).
 * ⚠️ USULAN, belum sesuai PDM. Kolom yang tidak terlihat di Figma bernilai null (tampil "—").
 * Bentuk sama dengan NaskahDetail di mou-detail.js, ditambah `relationNote` (callout di Detail).
 */
const details = {
    'Doc-16': {
        triDharma: ['pendidikan'],
        internship: true,
        signatoryItDel: null,
        signatoryPartner: null,
        pdf: { name: 'PKS_Envolution_B_V.pdf', sizeBytes: 2516582, uploadedAt: '2026-02-11T10:05:00+07:00' },
        completeness: {
            percent: 90,
            checks: [
                { ok: true, text: '5 kolom wajib terisi' },
                { ok: false, text: '10 dari 12 kolom terisi (penandatangan kosong)' },
                { ok: true, text: 'Berkas PDF diunggah' },
                { ok: true, text: 'MoU induk ditandai' },
            ],
        },
        history: [
            { title: 'Disimpan, status Aktif', actor: 'Admin', at: '2026-02-12T09:40:00+07:00' },
            { title: 'MoU induk Doc-15 ditautkan', actor: 'Admin', at: '2026-02-11T10:20:00+07:00' },
            { title: 'Diimpor dari Excel AMI TA 25/26 (baris 16)', actor: 'Admin', at: '2026-02-11T10:05:00+07:00' },
        ],
        children: [],
        relationNote: {
            title: 'Relasi ditautkan dari nama mitra yang sama',
            text: '(Excel AMI tidak punya kolom induk). Admin sudah memastikan MoU Doc-15 adalah payung PKS ini.',
        },
    },
    'Doc-119': {
        triDharma: ['pendidikan', 'penelitian'],
        internship: null,
        signatoryItDel: null,
        signatoryPartner: null,
        pdf: { name: 'PKS_PT_Home_Credit_Indonesia.pdf', sizeBytes: 1887436, uploadedAt: '2025-11-12T09:00:00+07:00' },
        completeness: null,
        history: [],
        children: [],
    },
    /** Draf Doc-73 (Figma 2001:6753): PDF belum diunggah, MoU induk Doc-40 sudah dipilih. */
    'Doc-73': {
        triDharma: [],
        internship: null,
        signatoryItDel: null,
        signatoryPartner: null,
        pdf: null,
        completeness: null,
        history: [],
        children: [],
    },
};

export default {
    ...pks,
    details,
    id: 'Doc-16',
};
