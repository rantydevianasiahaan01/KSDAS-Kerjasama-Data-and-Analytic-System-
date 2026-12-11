import { useState } from 'react';
import { useWire } from '../../bridge/wire';
import AppLayout from '../../components/layout/AppLayout';
import RealBenefitEvidencePanel from '../../components/modul-c/RealBenefitEvidencePanel';
import SelectField from '../../components/ui/SelectField';

const documentLabel = (document) => `${document.type} · ${document.title} · ${document.partner}`;
const offline = { ok: false, message: 'Koneksi ke server belum siap. Muat ulang halaman.' };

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
 * BE: BenefitEvidenceLivewire (simpan/ubah/hapus). `maxReportKb` hanya dikirim bila database siap,
 * jadi tanpa nilai itu halaman memakai data contoh dalam mode baca saja.
 */
export default function BenefitEvidencePage({ layout, layoutByRole, role, title, documents = [], entries: initialEntries = [], canEdit = false, maxReportKb }) {
    const frame = layout ?? layoutByRole[role];
    const getWire = useWire();
    const live = maxReportKb !== undefined;
    const [entries, setEntries] = useState(initialEntries);
    const [selected, setSelected] = useState(documents[0] ?? null);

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
        <AppLayout role={role} user={frame.user} notifications={frame.notifications}>
            {selected ? (
                <>
                    {/* ASUMSI: kontrol pratinjau (pilih naskah) karena halaman per naskah belum punya alamat sendiri.
                        Dihapus sebelum PR ke main; nanti naskah dibuka dari Detail Naskah / daftar IA. */}
                    <div className="mt-[22px] flex max-w-[640px] flex-col gap-1">
                        <SelectField
                            label={`${title} · pratinjau: pilih naskah`}
                            value={documentLabel(selected)}
                            onChange={(label) => setSelected(documents.find((document) => documentLabel(document) === label))}
                            options={documents.map(documentLabel)}
                        />
                        {!live ? <p className="pl-1 text-[12px] text-fg-muted">Data contoh (database belum siap). Tambah, ubah, dan hapus dinonaktifkan.</p> : null}
                    </div>

                    <div className="mt-5">
                        <RealBenefitEvidencePanel
                            key={selected.id}
                            document={selected}
                            entries={entries.filter((entry) => entry.documentId === selected.id)}
                            canEdit={live && canEdit}
                            canAddEvidence={selected.canAddEvidence !== false}
                            canUploadReport={Boolean(selected.canUploadReport)}
                            maxReportKb={maxReportKb}
                            onAdd={add}
                            onUpdate={update}
                            onDelete={remove}
                        />
                    </div>
                </>
            ) : (
                <p className="mt-6 text-[14px] text-fg-muted">Belum ada naskah.</p>
            )}
        </AppLayout>
    );
}
