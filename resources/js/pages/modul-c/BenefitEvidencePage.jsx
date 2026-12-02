import { useState } from 'react';
import AppLayout from '../../components/layout/AppLayout';
import RealBenefitEvidencePanel from '../../components/modul-c/RealBenefitEvidencePanel';
import SelectField from '../../components/ui/SelectField';

const documentLabel = (document) => `${document.type} · ${document.title} · ${document.partner}`;

/** Pratinjau sementara panel bukti manfaat; hapus setelah panel dipasang di Detail Naskah. */
export default function BenefitEvidencePage({ layout, layoutByRole, role, title, documents, entries: initialEntries }) {
    const frame = layout ?? layoutByRole[role];
    const [entries, setEntries] = useState(initialEntries);
    const [selected, setSelected] = useState(documents[0]);

    // Fase 1 hanya menambah di layar; Fase 2 simpan lewat Livewire.
    const add = (entry) => setEntries((current) => [...current, { ...entry, documentId: selected.id, id: Math.max(0, ...current.map((item) => item.id)) + 1 }]);

    return (
        <AppLayout role={role} user={frame.user} notifications={frame.notifications}>
            <h1 className="mt-[22px] text-[32px] leading-[40px] font-bold text-fg">{title}</h1>
            <p className="mt-1 text-[15px] leading-5 text-fg-muted">Pratinjau sementara dengan data contoh. Entri baru hilang saat halaman dimuat ulang.</p>

            <div className="mt-6 max-w-[520px]">
                <SelectField label="Naskah contoh" value={documentLabel(selected)} onChange={(label) => setSelected(documents.find((document) => documentLabel(document) === label))} options={documents.map(documentLabel)} />
            </div>

            <div className="mt-5 max-w-[900px]">
                <RealBenefitEvidencePanel key={selected.id} entries={entries.filter((entry) => entry.documentId === selected.id)} canEdit={role === 'admin'} onAdd={add} />
            </div>
        </AppLayout>
    );
}
