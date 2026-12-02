import { useState } from 'react';
import { useWire } from '../../bridge/wire';
import AppLayout from '../../components/layout/AppLayout';
import RealBenefitEvidencePanel from '../../components/modul-c/RealBenefitEvidencePanel';
import SelectField from '../../components/ui/SelectField';

const documentLabel = (document) => `${document.type} · ${document.title} · ${document.partner}`;
const offline = { ok: false, message: 'Koneksi ke server belum siap. Muat ulang halaman.' };

/** Unggah PDF ke properti Livewire `laporanPdf` (WithFileUploads); file lalu diproses saat simpan/ubah. */
function uploadReport(wire, file) {
    return new Promise((resolve, reject) => {
        wire.upload('laporanPdf', file, () => resolve(), () => reject(new Error('Unggah PDF gagal. Pastikan file PDF maksimal 10 MB.')));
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
    const call = async (method, args, file) => {
        const wire = getWire();
        if (!wire) return offline;
        try {
            if (file !== undefined) {
                // Kosongkan PDF sementara dari percobaan gagal sebelumnya agar tidak ikut tersimpan.
                if (file) await uploadReport(wire, file);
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

    const update = async (id, data, file, removeReport) => {
        const result = await call('ubah', [id, { ...data, removeReport }], file);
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
            <h1 className="mt-[22px] text-[32px] leading-[40px] font-bold text-fg">{title}</h1>
            <p className="mt-1 text-[15px] leading-5 text-fg-muted">
                {live
                    ? 'Pratinjau sementara. Panel ini nanti dipasang di halaman Detail Naskah.'
                    : 'Data contoh (database belum siap). Tambah, ubah, dan hapus dinonaktifkan.'}
            </p>

            {selected ? (
                <>
                    <div className="mt-6 max-w-[520px]">
                        <SelectField
                            label="Naskah"
                            value={documentLabel(selected)}
                            onChange={(label) => setSelected(documents.find((document) => documentLabel(document) === label))}
                            options={documents.map(documentLabel)}
                        />
                    </div>

                    <div className="mt-5 max-w-[900px]">
                        <RealBenefitEvidencePanel
                            key={selected.id}
                            entries={entries.filter((entry) => entry.documentId === selected.id)}
                            canEdit={live && canEdit}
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
