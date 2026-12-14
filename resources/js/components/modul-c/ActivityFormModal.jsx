import { useEffect, useId, useRef, useState } from 'react';
import { ACTIVITY_MODES, ACTIVITY_TYPES } from '../../lib/modul-c/activities';
import { documentCode } from '../../lib/modul-c/benefits';
import Button from '../ui/Button';
import Modal from '../ui/Modal';
import SelectField from '../ui/SelectField';
import AssetIcon from './AssetIcon';
import { Field, inputClass } from './BenefitFormModal';
import { SelectedFile, entryOptions } from './EvidenceUploadModal';
import FileDropzone from './FileDropzone';
import MaskIcon from './MaskIcon';
import closeSmallIcon from './icons/close-small.svg';
import infoSmallIcon from './icons/info-small.svg';
import pinIcon from './icons/pin.svg';

const INFO_ICON = { src: infoSmallIcon, box: 14, width: 14, height: 14 };
const NOT_LINKED = 'Tidak ditautkan';
const WAITING_BE = 'Menunggu BE: tabel kegiatan belum tersedia.';
const labelClass = 'pl-1 text-[12px] leading-[23px] font-bold text-fg-ink';
const hintClass = 'pl-1 text-[11px] leading-normal text-fg-subtle';

/** Isian pihak terlibat berbentuk chip (Figma 363:12352): ketik nama lalu Enter (atau pindah kolom) untuk menambah. */
function PartyField({ label, parties, onChange }) {
    const id = useId();
    const [draft, setDraft] = useState('');

    const add = () => {
        const name = draft.trim();
        if (name && !parties.includes(name)) onChange([...parties, name]);
        setDraft('');
    };

    return (
        <div className="flex min-w-0 flex-col">
            <label htmlFor={id} className={labelClass}>
                {label}
            </label>
            <div className="flex min-h-[34px] flex-wrap items-center gap-1.5 rounded-control-sm border border-border-input bg-surface px-2 py-1 focus-within:border-link focus-within:ring-2 focus-within:ring-link/30">
                {parties.map((party) => (
                    <span key={party} className="inline-flex max-w-full items-center gap-[5px] rounded-full bg-surface-selected py-[3px] pr-1.5 pl-2.5 text-[11.5px] leading-4 font-medium text-fg">
                        <span className="truncate">{party}</span>
                        <button
                            type="button"
                            onClick={() => onChange(parties.filter((item) => item !== party))}
                            aria-label={`Hapus ${party}`}
                            className="shrink-0 rounded-full p-0.5 hover:opacity-70 focus-visible:outline-2 focus-visible:outline-link"
                        >
                            <MaskIcon src={closeSmallIcon} width={10} height={10} className="block" />
                        </button>
                    </span>
                ))}
                <input
                    id={id}
                    value={draft}
                    onChange={(event) => setDraft(event.target.value)}
                    onKeyDown={(event) => {
                        if (event.key === 'Enter') {
                            event.preventDefault();
                            add();
                        }
                    }}
                    onBlur={add}
                    placeholder="+ Tambah"
                    maxLength={150}
                    className="h-6 min-w-[90px] flex-1 bg-transparent px-1 text-[12px] text-fg-ink placeholder:text-fg-subtle focus:outline-none"
                />
            </div>
        </div>
    );
}

/**
 * Modal "Catat Kegiatan / Kunjungan" (Figma KSDAS 747:2755), bagian UI-C04 (US-2.15).
 * BELUM BISA MENYIMPAN: BE belum punya tabel kegiatan, jadi "Simpan kegiatan" & "Simpan draft" nonaktif dan isian hilang
 * saat modal ditutup. Pemeriksaan isian wajib dibuat bersama aksi simpan setelah SA & BE menetapkan kolomnya.
 * Memakai ui/Modal (kepala navy) seperti form lain di panel ini; desain memakai kepala putih + ikon + tombol ×.
 *
 * Props:
 * - document: { id, type, title, partner } naskah tempat kegiatan dicatat
 * - entries: entri manfaat naskah ini = []   pilihan "Tautkan ke manfaat nyata"
 * - onClose: () => void
 * - boundsRef: ref area konten (posisi modal, lihat ui/Modal)
 *
 * Contoh: <ActivityFormModal document={document} entries={entries} onClose={close} boundsRef={boundsRef} />
 */
export default function ActivityFormModal({ document, entries = [], onClose, boundsRef }) {
    const formId = useId();
    const formRef = useRef(null);
    const [form, setForm] = useState({
        type: '',
        mode: '',
        date: '',
        endDate: '',
        title: '',
        location: '',
        ownParties: [],
        // ASUMSI: mitra naskah langsung terisi sebagai pihak mitra (bisa dihapus), mengikuti contoh isian di desain.
        partnerParties: document.partner && document.partner !== '-' ? [document.partner] : [],
        summary: '',
        benefit: '',
        files: [],
    });
    // Isi form lebih tinggi dari modal, sehingga peramban memfokuskan area gulirnya (bergaris tepi), bukan isian pertama.
    useEffect(() => formRef.current?.querySelector('select')?.focus(), []);

    const setField = (name, value) => setForm((current) => ({ ...current, [name]: value }));
    const input = (name) => ({ value: form[name], onChange: (event) => setField(name, event.target.value) });

    return (
        <Modal
            open
            onClose={onClose}
            boundsRef={boundsRef}
            width={780}
            title="Catat Kegiatan / Kunjungan"
            footer={
                <div className="flex w-full flex-wrap items-center justify-end gap-3 font-inter">
                    <p className="mr-auto flex items-center gap-1.5 text-[11.5px] leading-normal text-fg-subtle">
                        <AssetIcon icon={INFO_ICON} />
                        Catatan dapat ditelusuri asesor setelah diverifikasi
                    </p>
                    <Button variant="ghost" onClick={onClose}>
                        Batal
                    </Button>
                    <Button variant="ghost" disabled title={WAITING_BE}>
                        Simpan draft
                    </Button>
                    <Button disabled title={WAITING_BE}>
                        Simpan kegiatan
                    </Button>
                </div>
            }
        >
            <form ref={formRef} onSubmit={(event) => event.preventDefault()} noValidate aria-label="Catat kegiatan atau kunjungan" className="flex flex-col gap-4 font-inter">
                <p className="text-[11.5px] leading-normal text-fg-subtle">
                    {document.type} {documentCode(document)} · {document.title} · {document.partner}
                </p>
                <p role="status" className="rounded-control border border-warning-icon-bg bg-warning-soft px-3 py-2.5 text-[11.5px] leading-normal text-warning-icon">
                    Tampilan contoh: kegiatan belum bisa disimpan karena tabelnya belum ada di database.
                </p>
                <div className="grid grid-cols-2 gap-x-4 gap-y-4 max-sm:grid-cols-1">
                    <SelectField
                        label="Jenis kegiatan *"
                        value={form.type}
                        onChange={(label) => setField('type', label)}
                        options={ACTIVITY_TYPES.map((type) => type.label)}
                        placeholder="Pilih jenis kegiatan"
                    />
                    <SelectField
                        label="Mode pelaksanaan *"
                        value={form.mode}
                        onChange={(label) => setField('mode', label)}
                        options={ACTIVITY_MODES.map((mode) => mode.label)}
                        placeholder="Pilih mode pelaksanaan"
                    />
                    <Field type="date" label="Tanggal mulai *" {...input('date')} />
                    <Field type="date" label="Tanggal selesai (opsional)" min={form.date || undefined} {...input('endDate')} />
                    <div className="col-span-2 max-sm:col-span-1">
                        <Field label="Judul kegiatan *" maxLength={200} placeholder="Contoh: Kunjungan balasan ke kampus mitra" {...input('title')} />
                    </div>
                    <div className="col-span-2 flex flex-col max-sm:col-span-1">
                        <label htmlFor={`${formId}-lokasi`} className={labelClass}>
                            Lokasi / tautan pertemuan *
                        </label>
                        <div className="relative">
                            <MaskIcon src={pinIcon} width={15} height={15} className="pointer-events-none absolute top-1/2 left-3 -translate-y-1/2 text-fg" />
                            <input id={`${formId}-lokasi`} maxLength={255} placeholder="Contoh: Kampus IT Del, atau https://" className={`${inputClass} pl-9`} {...input('location')} />
                        </div>
                    </div>
                    <PartyField label="Pihak IT Del *" parties={form.ownParties} onChange={(parties) => setField('ownParties', parties)} />
                    <PartyField label="Pihak mitra *" parties={form.partnerParties} onChange={(parties) => setField('partnerParties', parties)} />
                    <div className="col-span-2 flex flex-col max-sm:col-span-1">
                        <label htmlFor={`${formId}-ringkasan`} className={labelClass}>
                            Ringkasan hasil &amp; tindak lanjut
                        </label>
                        <textarea
                            id={`${formId}-ringkasan`}
                            maxLength={5000}
                            className="h-[76px] w-full resize-y rounded-control-sm border border-border-input bg-surface px-3 py-2 text-[13px] text-fg-ink focus:border-link focus:ring-2 focus:ring-link/30 focus:outline-none"
                            {...input('summary')}
                        />
                    </div>
                    <div className="col-span-2 max-sm:col-span-1">
                        <SelectField
                            label="Tautkan ke manfaat nyata (opsional)"
                            value={form.benefit}
                            onChange={(label) => setField('benefit', label === NOT_LINKED ? '' : label)}
                            options={[NOT_LINKED, ...entryOptions(entries).map((option) => option.label)]}
                            placeholder="Pilih manfaat nyata"
                        />
                        <p className={`mt-1 ${hintClass}`}>Hubungkan kegiatan ini dengan manfaat yang dihasilkan agar bisa ditelusuri asesor.</p>
                    </div>
                </div>
                <div className="flex flex-col gap-2">
                    <div>
                        <p className={labelClass}>Bukti pendukung</p>
                        <p className={hintClass}>Kegiatan tanpa bukti ditandai “Perlu bukti” dan belum dapat diverifikasi.</p>
                    </div>
                    <FileDropzone
                        label="Pilih berkas bukti kegiatan"
                        hint="PDF, JPG, PNG, DOCX, XLSX · maks. 10 MB per berkas"
                        accept=".pdf,.jpg,.jpeg,.png,.docx,.xlsx"
                        multiple
                        onSelect={(files) => setField('files', [...form.files, ...files])}
                    />
                    {form.files.map((file, index) => (
                        <SelectedFile key={`${file.name}-${index}`} file={file} progress={null} onRemove={() => setField('files', form.files.filter((item) => item !== file))} />
                    ))}
                </div>
            </form>
        </Modal>
    );
}
