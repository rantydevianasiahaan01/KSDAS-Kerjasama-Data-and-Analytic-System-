import { useId, useState } from 'react';
import { BENEFIT_TYPES, benefitLabel, categoryOptions, documentCode, evidenceCount, validateBenefit } from '../../lib/modul-c/benefits';
import Button from '../ui/Button';
import Modal from '../ui/Modal';
import SelectField from '../ui/SelectField';
import AssetIcon from './AssetIcon';
import alertSmallIcon from './icons/alert-small.svg';
import infoSmallIcon from './icons/info-small.svg';

const ALERT_ICON = { src: alertSmallIcon, box: 16, width: 16, height: 16 };
const INFO_ICON = { src: infoSmallIcon, box: 14, width: 14, height: 14 };

/** Kotak isian bergaya sama dengan ui/SelectField (34 px, radius 8) agar seragam di dalam modal. Juga dipakai ActivityFormModal. */
export const inputClass =
    'h-[34px] w-full rounded-control-sm border border-border-input bg-surface px-3 text-[13px] text-fg-ink placeholder:text-fg-subtle focus:border-link focus:outline-none focus:ring-2 focus:ring-link/30';

function FieldError({ id, message }) {
    return message ? (
        <p id={id} role="alert" className="mt-1 pl-1 text-[12px] leading-4 text-danger-text">
            {message}
        </p>
    ) : null;
}

/** Isian berlabel di dalam modal; juga dipakai ActivityFormModal. */
export function Field({ label, error, ...props }) {
    const id = useId();

    return (
        <div className="flex flex-col">
            <label htmlFor={id} className="pl-1 text-[12px] leading-[23px] font-bold text-fg-ink">
                {label}
            </label>
            <input id={id} aria-invalid={error ? true : undefined} aria-describedby={error ? `${id}-error` : undefined} className={inputClass} {...props} />
            <FieldError id={`${id}-error`} message={error} />
        </div>
    );
}

/** Kotak "Bukti dukung (opsional)" (Figma 105:1917): kuning bila belum ada bukti. */
function EvidenceNote({ count }) {
    return (
        <div className="flex flex-col gap-1.5">
            <p className="pl-1 text-[12px] leading-normal font-bold text-fg-ink">
                Bukti dukung <span className="font-normal text-fg-subtle">(opsional)</span>
            </p>
            {count === 0 ? (
                <p className="flex items-center gap-2 rounded-control border border-warning-icon-bg bg-warning-soft px-3 py-2.5 text-[11.5px] leading-normal text-warning-icon">
                    <AssetIcon icon={ALERT_ICON} />
                    Belum ada bukti. Setelah disimpan, unggah bukti dukung agar manfaat ini dapat diverifikasi.
                </p>
            ) : (
                // ASUMSI: desain hanya menampilkan keadaan "belum ada bukti"; untuk entri yang sudah berbukti dipakai info ini.
                <p className="rounded-control bg-surface-selected px-3 py-2.5 text-[11.5px] leading-normal text-fg">{count} berkas bukti tersimpan. Kelola di tab Bukti Dukung.</p>
            )}
        </div>
    );
}

/**
 * Modal "Catat Manfaat Nyata" (Figma KSDAS 105:1822), bagian UI-C04 (US-2.15). Dipakai untuk tambah & ubah.
 * Memakai ui/Modal (kepala navy berjudul di tengah; desain: kepala putih + ikon + subjudul + tombol ×, dicatat untuk UI/UX).
 * Kolom yang tidak ada di BE disembunyikan (lihat komentar ASUMSI). Bukti (tautan/PDF) diunggah lewat modal Unggah Bukti Dukung.
 *
 * Props:
 * - entry: entri yang diubah, atau null untuk catatan baru
 * - document: { id, type, title, partner } naskah tempat manfaat dicatat
 * - onSubmit({ type, description, date }) → Promise<{ ok, message?, errors?: { field: pesan } }>
 * - onClose: () => void
 * - boundsRef: ref area konten (posisi modal, lihat ui/Modal)
 */
export default function BenefitFormModal({ entry = null, document, onSubmit, onClose, boundsRef }) {
    const formId = useId();
    const [form, setForm] = useState({ type: entry?.type ?? '', description: entry?.description ?? '', date: entry?.date ?? '' });
    const [errors, setErrors] = useState({});
    const [saving, setSaving] = useState(false);
    const setField = (name, value) => setForm((current) => ({ ...current, [name]: value }));

    const submit = async (event) => {
        event.preventDefault();
        const found = validateBenefit(form);
        setErrors(found);
        if (Object.keys(found).length > 0) return;

        setSaving(true);
        const result = await onSubmit({ type: form.type, description: form.description.trim(), date: form.date });
        setSaving(false);
        if (result && !result.ok) setErrors(result.errors ?? {});
    };

    return (
        <Modal
            open
            onClose={onClose}
            boundsRef={boundsRef}
            width={780}
            // ASUMSI: judul ubah tidak ada di desain; memakai pola yang sama dengan judul catat.
            title={entry ? 'Ubah Manfaat Nyata' : 'Catat Manfaat Nyata'}
            footer={
                <>
                    <p className="mr-auto flex items-center gap-1.5 self-center font-inter text-[11.5px] leading-normal text-fg-subtle">
                        <AssetIcon icon={INFO_ICON} />
                        Manfaat tanpa bukti ditandai “Perlu bukti”
                    </p>
                    <Button variant="ghost" onClick={onClose} disabled={saving}>
                        Batal
                    </Button>
                    {/* ASUMSI: tombol "Simpan draft" disembunyikan, BE belum punya status draf untuk manfaat. */}
                    <Button type="submit" form={formId} disabled={saving} aria-busy={saving || undefined}>
                        {saving ? 'Menyimpan…' : 'Simpan manfaat'}
                    </Button>
                </>
            }
        >
            <form id={formId} onSubmit={submit} noValidate aria-label={entry ? 'Ubah manfaat nyata' : 'Catat manfaat nyata'} className="flex flex-col gap-4 font-inter">
                {document ? (
                    <p className="text-[11.5px] leading-normal text-fg-subtle">
                        {document.type} {documentCode(document)} · {document.title} · {document.partner}
                    </p>
                ) : null}
                <div className="grid grid-cols-2 gap-x-4 gap-y-4 max-sm:grid-cols-1">
                    <div>
                        <SelectField
                            label="Kategori manfaat *"
                            value={form.type ? benefitLabel(form.type) : ''}
                            onChange={(label) => setField('type', BENEFIT_TYPES.find((type) => type.label === label).id)}
                            options={categoryOptions(entry?.type).map((type) => type.label)}
                            placeholder="Pilih kategori manfaat"
                        />
                        <FieldError message={errors.type} />
                    </div>
                    {/* ASUMSI: "Kegiatan terkait" disembunyikan, BE belum punya data kegiatan (KGT). */}
                    <div className="col-span-2 max-sm:col-span-1">
                        <Field
                            label="Uraian manfaat *"
                            value={form.description}
                            onChange={(event) => setField('description', event.target.value)}
                            maxLength={5000}
                            placeholder="Contoh: Dosen tamu mitra mengajar workshop 2 minggu"
                            error={errors.description}
                        />
                    </div>
                    {/* ASUMSI: "Jumlah penerima", "Satuan", dan "Nilai manfaat (Rp)" disembunyikan, belum ada kolomnya di BE. */}
                    <Field type="date" label="Periode mulai *" value={form.date} onChange={(event) => setField('date', event.target.value)} error={errors.date} />
                    {/* ASUMSI: "Periode selesai" disembunyikan, BE hanya menyimpan satu tanggal (tanggal_manfaat = Periode mulai). */}
                    {/* ASUMSI: "Deskripsi & dampak" tidak dipakai (keputusan Panji 06/12): BE hanya punya satu kolom teks, dipakai Uraian. */}
                    {/* ASUMSI: "Indikator mutu terkait (AMI / SPMI)" disembunyikan, belum ada relasinya di BE. */}
                </div>
                <EvidenceNote count={entry ? evidenceCount(entry) : 0} />
            </form>
        </Modal>
    );
}
