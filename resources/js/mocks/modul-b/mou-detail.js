import mou from './mou';

/**
 * Mock Detail MoU Admin (Figma 2001:1116, Doc-53).
 *
 * ⚠️ USULAN, belum sesuai PDM (TASK-MODUL-B_KSDAS.md § 6.2, K-8).
 * Rincian lengkap hanya ada untuk Doc-53 (isi frame Figma). MoU lain memakai data daftar;
 * kolom yang tidak diketahui bernilai null dan tampil "—" (tidak dikarang).
 *
 * @typedef {{
 *   triDharma: Array<'pendidikan'|'penelitian'|'pengabdian'>|null,
 *   internship: boolean|null,
 *   signatoryItDel: string|null,
 *   signatoryPartner: string|null,
 *   pdf: { name: string, sizeBytes: number, uploadedAt: string }|null,
 *   completeness: { percent: number, checks: Array<{ ok: boolean, text: string }> }|null,  // K-11: tidak dihitung di komponen
 *   history: Array<{ title: string, actor: string, at: string }>,
 *   children: Array<{ id: string, type: 'pks'|'ia', title: string, startDate?: string, endDate?: string, period?: string, isDraft: boolean }>,  // period dipakai bila tanggal lengkap tidak diketahui
 * }} NaskahDetail
 */

/** @type {Record<string, NaskahDetail>} */
const details = {
    'Doc-53': {
        triDharma: ['pendidikan', 'penelitian', 'pengabdian'],
        internship: false,
        signatoryItDel: null,
        signatoryPartner: null,
        pdf: { name: 'MoU_PT_Dan_Liris.pdf', sizeBytes: 2516582, uploadedAt: '2026-06-22T08:03:00+07:00' },
        completeness: {
            percent: 90,
            checks: [
                { ok: true, text: '5 kolom wajib terisi' },
                { ok: false, text: '10 dari 12 kolom terisi (penandatangan kosong)' },
                { ok: true, text: 'Berkas PDF diunggah' },
                { ok: true, text: 'Relasi naskah ditandai' },
            ],
        },
        history: [
            { title: 'PKS Doc-55 ditautkan', actor: 'Admin', at: '2026-06-24T10:20:00+07:00' },
            { title: 'PKS Doc-54 ditautkan', actor: 'Admin', at: '2026-06-24T10:12:00+07:00' },
            { title: 'Disimpan, status Aktif', actor: 'Admin', at: '2026-06-23T09:05:00+07:00' },
            { title: 'Diimpor dari Excel AMI TA 25/26 (baris 53)', actor: 'Admin', at: '2026-06-22T08:03:00+07:00' },
        ],
        children: [
            { id: 'Doc-54', type: 'pks', title: 'Program magang mahasiswa', startDate: '2026-06-22', endDate: '2027-06-22', isDraft: false },
            { id: 'Doc-55', type: 'pks', title: 'Pelaksanaan program rekrutmen dalam rangka pengembangan', startDate: '2026-06-22', endDate: '2027-06-22', isDraft: false },
        ],
    },
    /** Doc-47 (Figma drawer User 2001:13641): Tri Dharma kosong, magang Tidak, 1 IA turunan. */
    'Doc-47': {
        triDharma: null,
        internship: false,
        signatoryItDel: null,
        signatoryPartner: null,
        pdf: { name: 'MoU_Zhejiang_University_School_o.pdf', sizeBytes: 1887436, uploadedAt: '2026-09-15T09:00:00+07:00' },
        completeness: null,
        history: [],
        children: [{ id: 'Doc-136', type: 'ia', title: 'Joint Laboratory on Medical Plants', startDate: '2025-10-20', endDate: '2029-10-20', isDraft: false }],
    },
    /** Draf Doc-17 (Figma 2001:2229 / 2001:2419): PDF belum diunggah, PKS Doc-18 sudah ditandai. */
    'Doc-17': {
        triDharma: ['pendidikan', 'penelitian', 'pengabdian'],
        internship: false,
        signatoryItDel: null,
        signatoryPartner: null,
        pdf: null,
        completeness: null,
        history: [],
        children: [{ id: 'Doc-18', type: 'pks', title: 'Program magang mandiri', period: '2026–2027', isDraft: false }],
    },
};

export default {
    ...mou,
    details,
    /** ID bawaan bila Livewire tidak mengirim `id` (Fase 1). */
    id: 'Doc-53',
};
