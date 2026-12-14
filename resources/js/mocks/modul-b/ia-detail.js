import ia from './ia';

/**
 * Mock Detail IA (Figma 2001:9647, Doc-136) + rincian drawer User (2001:18777 Doc-136, 2001:19030 Doc-58).
 * ⚠️ USULAN, belum sesuai PDM. Kolom yang tidak terlihat di Figma bernilai null (tampil "—").
 * `relationNote.tone: 'warning'` = callout kuning; `action: 'notYet'` = tombol belum punya frame tujuan (toast).
 */
const details = {
    'Doc-136': {
        triDharma: ['penelitian'],
        internship: false,
        signatoryItDel: null,
        signatoryPartner: null,
        pdf: { name: 'IA_Zhejiang_University.pdf', sizeBytes: 2516582, uploadedAt: '2025-10-20T13:45:00+07:00' },
        completeness: {
            percent: 90,
            checks: [
                { ok: true, text: '5 kolom wajib terisi' },
                { ok: false, text: '10 dari 12 kolom terisi (penandatangan kosong)' },
                { ok: true, text: 'Berkas PDF diunggah' },
                { ok: true, text: 'Induk ditandai' },
            ],
        },
        history: [
            { title: 'MoU induk Doc-47 ditautkan', actor: 'Admin', at: '2026-09-16T11:00:00+07:00' },
            { title: 'Disimpan, status Aktif', actor: 'Admin', at: '2025-10-21T09:10:00+07:00' },
            { title: 'Diimpor dari Excel AMI TA 25/26 (baris 136)', actor: 'Admin', at: '2025-10-20T13:45:00+07:00' },
        ],
        children: [],
        relationNote: {
            tone: 'warning',
            title: 'IA ini langsung di bawah MoU (tidak ada PKS).',
            text: 'Di Excel AMI, IA Zhejiang University tidak punya PKS. Perlu keputusan tim: boleh IA tanpa PKS, atau PKS dicatat dulu.',
            action: 'notYet',
            actionLabel: 'Tautkan PKS',
        },
    },
    'Doc-58': {
        triDharma: ['pengabdian'],
        internship: false,
        signatoryItDel: null,
        signatoryPartner: null,
        pdf: { name: 'IA_Dinas_Komunikasi_dan_Informa.pdf', sizeBytes: 1887436, uploadedAt: '2026-05-06T09:00:00+07:00' },
        completeness: null,
        history: [],
        children: [],
    },
    /** Draf Doc-132 (Figma 2001:10639): tanggal mulai kosong, PKS induk belum ada, PDF belum diunggah. */
    'Doc-132': { triDharma: [], internship: null, signatoryItDel: null, signatoryPartner: null, pdf: null, completeness: null, history: [], children: [] },
};

export default {
    ...ia,
    details,
    id: 'Doc-136',
};
