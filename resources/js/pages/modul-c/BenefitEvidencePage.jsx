import { useEffect, useState } from 'react';
import { useWire } from '../../bridge/wire';
import AppLayout from '../../components/layout/AppLayout';
import RealBenefitEvidencePanel from '../../components/modul-c/RealBenefitEvidencePanel';
import { documentCode } from '../../lib/modul-c/benefits';

const offline = { ok: false, message: 'Koneksi ke server belum siap. Muat ulang halaman.' };

/** Isi satu parameter alamat halaman (?naskah=, ?buka=); '' bila tidak ada. Dipakai saat dibuka dari menu naskah. */
const queryValue = (name) => (typeof window === 'undefined' ? '' : (new URLSearchParams(window.location.search).get(name) ?? ''));

/**
 * Simpan naskah terpilih di alamat (?naskah=) tanpa memuat ulang, agar tetap terbuka saat halaman dimuat ulang.
 * ?buka= dilepas supaya form tidak terbuka lagi setelah dipakai sekali.
 */
function rememberDocument(id) {
    const params = new URLSearchParams(window.location.search);
    params.set('naskah', String(id));
    params.delete('buka');
    window.history.replaceState(null, '', `${window.location.pathname}?${params}`);
}

/** Tombol kembali: admin ke detail naskah Modul B, user ke daftar naskah (Modul B belum punya detail untuk user). */
const backHrefOf = (document, role) => (role === 'admin' ? `/admin/${document.type.toLowerCase()}/${documentCode(document)}` : `/${document.type.toLowerCase()}`);

/**
 * Bukti yang tampil saat `selected` dipilih: miliknya sendiri dan, untuk MoU/PKS, milik semua IA turunannya
 * (`evidenceDocumentIds` dari BE, temuan H8). Bukti turunan diberi `source` (naskah asal) supaya asalnya terlihat.
 */
function entriesOf(selected, entries, documents) {
    const ids = selected.evidenceDocumentIds ?? [selected.id];

    return entries
        .filter((entry) => ids.includes(entry.documentId))
        .map((entry) => {
            if (entry.documentId === selected.id) return entry;
            const origin = documents.find((document) => document.id === entry.documentId);

            return {
                ...entry,
                source: { id: entry.documentId, type: origin?.type ?? 'IA', title: origin?.title ?? '', href: `${window.location.pathname}?naskah=${entry.documentId}` },
            };
        });
}

/**
 * Unggah PDF ke properti Livewire `laporanPdf` (WithFileUploads); file lalu diproses saat simpan/ubah.
 * `onProgress(persen)` menerima progres unggah dari Livewire (event.detail.progress, 0–100).
 */
function uploadReport(wire, file, onProgress) {
    return new Promise((resolve, reject) => {
        wire.upload(
            'laporanPdf',
            file,
            () => resolve(),
            () => reject(new Error('Unggah PDF gagal. Pastikan file PDF maksimal 10 MB.')),
            (event) => onProgress?.(event.detail?.progress ?? 0),
        );
    });
}

/**
 * Panel bukti manfaat satu naskah (US-2.15), dibuka dari menu ⋮ daftar IA Modul B (audit N10):
 * ?naskah=<naskah.id> (mis. /admin/bukti-manfaat?naskah=12) memilih naskah, dan
 * ?buka=kegiatan|manfaat|bukti|telusur langsung membuka form/tab yang sesuai menu itu.
 * Tanpa ?naskah= halaman meminta pengguna membuka dari daftar IA. ID yang tidak ada di daftar tidak diganti diam-diam
 * ke naskah lain, supaya bukti tidak tercatat di naskah yang salah.
 * BE: BenefitEvidenceLivewire (simpan/ubah/hapus). `maxReportKb` hanya dikirim bila database siap,
 * jadi tanpa nilai itu halaman memakai data contoh dalam mode baca saja.
 * `downloadableDocumentIds` (BUG-C-004) = id naskah yang PDF laporannya boleh diunduh; null = semua.
 */
export default function BenefitEvidencePage({
    layout,
    layoutByRole,
    role,
    title,
    documents = [],
    entries: initialEntries = [],
    canEdit = false,
    maxReportKb,
    downloadableDocumentIds = null,
}) {
    const frame = layout ?? layoutByRole[role];
    const getWire = useWire();
    const live = maxReportKb !== undefined;
    const [entries, setEntries] = useState(initialEntries);
    const [requested] = useState(() => queryValue('naskah'));
    const [selected] = useState(() => (requested ? (documents.find((document) => String(document.id) === requested) ?? null) : null));

    const [action] = useState(() => queryValue('buka') || null);

    useEffect(() => {
        if (selected && queryValue('buka')) rememberDocument(selected.id);
    }, [selected]);

    /** Panggil method Livewire; error jaringan/unggah dikembalikan sebagai { ok: false, message }. */
    const call = async (method, args, file, onProgress) => {
        const wire = getWire();
        if (!wire) return offline;
        try {
            if (file !== undefined) {
                // Kosongkan PDF sementara dari percobaan gagal sebelumnya agar tidak ikut tersimpan.
                if (file) await uploadReport(wire, file, onProgress);
                else await wire.set('laporanPdf', null);
            }
            return await wire.call(method, ...args);
        } catch (error) {
            return { ok: false, message: error?.message || 'Gagal terhubung ke server.' };
        }
    };

    const add = async (data, file) => {
        const result = await call('simpan', [{ ...data, documentId: selected.id }], file);
        if (result.ok) setEntries((current) => [result.entry, ...current]);
        return result;
    };

    const update = async (id, data, file, removeReport, { onProgress } = {}) => {
        const result = await call('ubah', [id, { ...data, removeReport }], file, onProgress);
        if (result.ok) setEntries((current) => current.map((entry) => (entry.id === id ? result.entry : entry)));
        return result;
    };

    const remove = async (id) => {
        const result = await call('hapus', [id]);
        if (result.ok) setEntries((current) => current.filter((entry) => entry.id !== id));
        return result;
    };

    return (
        <AppLayout role={role} user={frame.user} notifications={frame.notifications} title={title}>
            {documents.length ? (
                <>
                    {/* Kontrol "pilih naskah" sementara sudah dihapus: naskah dipilih dari menu ⋮ daftar IA (audit N10, M3). */}
                    {!live ? <p className="mt-[22px] pl-1 text-[12px] text-fg-muted">Data contoh (database belum siap). Tambah, ubah, dan hapus dinonaktifkan.</p> : null}

                    {selected ? (
                        <div className="mt-5">
                            <RealBenefitEvidencePanel
                                key={selected.id}
                                document={selected}
                                entries={entriesOf(selected, entries, documents)}
                                canEdit={live && canEdit}
                                canAddEvidence={selected.canAddEvidence !== false}
                                canUploadReport={Boolean(selected.canUploadReport)}
                                maxReportKb={maxReportKb}
                                // BUG-C-004: tombol Unduh hanya untuk naskah yang boleh diunduh (BE, ProdiScope N22).
                                downloadableDocumentIds={downloadableDocumentIds}
                                backHref={backHrefOf(selected, role)}
                                // N9: tab Kegiatan & Kunjungan ditunda PM (14/12), jadi `sampleActivities` tidak dikirim:
                                // tab, menu "Catat kegiatan", dan kartunya tidak tampil; ?buka=kegiatan membuka Manfaat Nyata.
                                // Menghidupkan lagi (sprint berikutnya): kirim data kegiatan (contoh: mocks/modul-c/benefit-activities.js)
                                // hanya untuk admin di naskah IA, seperti di commit 270cec5.
                                initialAction={action}
                                onAdd={add}
                                onUpdate={update}
                                onDelete={remove}
                            />
                        </div>
                    ) : (
                        // ASUMSI (teks): belum ada desain untuk halaman tanpa naskah atau naskah yang tidak ditemukan.
                        <p role="status" className="mt-6 text-[14px] text-fg-muted">
                            {requested ? 'Naskah yang dibuka tidak ditemukan. ' : ''}
                            Buka manfaat nyata dari menu ⋮ di{' '}
                            <a href={role === 'admin' ? '/admin/ia' : '/ia'} className="font-bold text-link hover:underline">
                                daftar IA
                            </a>
                            .
                        </p>
                    )}
                </>
            ) : (
                <p className="mt-6 text-[14px] text-fg-muted">Belum ada naskah.</p>
            )}
        </AppLayout>
    );
}
