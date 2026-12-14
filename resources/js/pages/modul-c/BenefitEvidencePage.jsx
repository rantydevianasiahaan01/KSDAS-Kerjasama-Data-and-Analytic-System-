import { useEffect, useState } from 'react';
import { useWire } from '../../bridge/wire';
import AppLayout from '../../components/layout/AppLayout';
import RealBenefitEvidencePanel from '../../components/modul-c/RealBenefitEvidencePanel';
import SelectField from '../../components/ui/SelectField';
import { documentCode } from '../../lib/modul-c/benefits';

const documentLabel = (document) => `${document.type} · ${document.title} · ${document.partner}`;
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
 * Pratinjau sementara panel bukti manfaat (US-2.15); nanti panel dipasang di Detail Naskah (Modul B).
 * Naskah tertentu dibuka lewat ?naskah=<naskah.id> (mis. /admin/bukti-manfaat?naskah=12); tanpa itu naskah pertama.
 * ?buka=kegiatan|manfaat|bukti|telusur langsung membuka form/tab yang sesuai menu ⋮ di daftar naskah.
 * ID yang tidak ada di daftar tidak diganti diam-diam ke naskah lain, supaya bukti tidak tercatat di naskah yang salah.
 * BE: BenefitEvidenceLivewire (simpan/ubah/hapus). `maxReportKb` hanya dikirim bila database siap,
 * jadi tanpa nilai itu halaman memakai data contoh dalam mode baca saja.
 */
export default function BenefitEvidencePage({ layout, layoutByRole, role, title, documents = [], entries: initialEntries = [], canEdit = false, maxReportKb }) {
    const frame = layout ?? layoutByRole[role];
    const getWire = useWire();
    const live = maxReportKb !== undefined;
    const [entries, setEntries] = useState(initialEntries);
    const [selected, setSelected] = useState(() => {
        const requested = queryValue('naskah');
        return (requested ? documents.find((document) => String(document.id) === requested) : documents[0]) ?? null;
    });

    const [action, setAction] = useState(() => queryValue('buka') || null);

    useEffect(() => {
        if (selected && queryValue('buka')) rememberDocument(selected.id);
    }, [selected]);

    const selectDocument = (label) => {
        const next = documents.find((document) => documentLabel(document) === label);
        setSelected(next);
        setAction(null);
        rememberDocument(next.id);
    };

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
                    {/* ASUMSI: kontrol pilih naskah (tidak ada di desain). Untuk sementara ini satu-satunya cara memilih naskah.
                        Dihapus setelah menu ⋮ IA Modul B (?naskah=&buka=, audit N10) masuk ke branch ini (audit M3). */}
                    <div className="mt-[22px] flex max-w-[640px] flex-col gap-1">
                        <SelectField
                            label={`${title} · pratinjau: pilih naskah`}
                            value={selected ? documentLabel(selected) : ''}
                            onChange={selectDocument}
                            options={documents.map(documentLabel)}
                        />
                        {!live ? <p className="pl-1 text-[12px] text-fg-muted">Data contoh (database belum siap). Tambah, ubah, dan hapus dinonaktifkan.</p> : null}
                    </div>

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
                        // ASUMSI (teks): belum ada desain untuk naskah yang tidak ditemukan.
                        <p role="status" className="mt-6 text-[14px] text-fg-muted">
                            Naskah yang dibuka tidak ditemukan. Pilih naskah lain dari daftar di atas.
                        </p>
                    )}
                </>
            ) : (
                <p className="mt-6 text-[14px] text-fg-muted">Belum ada naskah.</p>
            )}
        </AppLayout>
    );
}
