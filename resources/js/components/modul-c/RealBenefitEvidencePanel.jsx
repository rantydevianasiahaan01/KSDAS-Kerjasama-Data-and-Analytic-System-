import { useId, useState } from 'react';
import { formatDate } from '../../lib/format';
import { BENEFIT_TYPES, benefitLabel, isHttpLink, sortByNewest, validateBenefit } from '../../lib/modul-c/benefits';
import Panel from '../dashboard/Panel';
import Icon from '../icons/Icon';
import Badge from '../ui/Badge';
import Button from '../ui/Button';
import SelectField from '../ui/SelectField';
import { useToast } from '../ui/Toast';

const EMPTY_FORM = { date: '', type: '', description: '', link: '' };
const TYPE_LABELS = BENEFIT_TYPES.map((type) => type.label);
const inputClass = 'w-full rounded-control-sm border border-border-input bg-surface px-3 text-[13px] text-fg-ink focus:border-link focus:outline-none focus:ring-2 focus:ring-link/30';

function FieldError({ id, message }) {
    return message ? (
        <p id={id} role="alert" className="mt-1 pl-1 text-[12px] leading-4 text-danger-text">
            {message}
        </p>
    ) : null;
}

/** Field teks bergaya sama dengan SelectField. `as`: 'input' | 'textarea'. */
function Field({ as: Tag = 'input', label, error, className = 'h-[34px]', ...props }) {
    const id = useId();

    return (
        <div className="flex flex-col">
            <label htmlFor={id} className="pl-1 text-[12px] leading-[23px] font-bold text-fg-ink">
                {label}
            </label>
            <Tag id={id} aria-invalid={error ? true : undefined} aria-describedby={error ? `${id}-error` : undefined} className={`${inputClass} ${className}`} {...props} />
            <FieldError id={`${id}-error`} message={error} />
        </div>
    );
}

function BenefitForm({ onSubmit, onCancel }) {
    const [form, setForm] = useState(EMPTY_FORM);
    const [errors, setErrors] = useState({});
    const setField = (name) => (value) => setForm((current) => ({ ...current, [name]: value }));
    const setInput = (name) => (event) => setField(name)(event.target.value);

    const submit = (event) => {
        event.preventDefault();
        const found = validateBenefit(form);
        setErrors(found);
        if (Object.keys(found).length > 0) return;
        onSubmit({
            date: form.date,
            type: BENEFIT_TYPES.find((type) => type.label === form.type).id,
            description: form.description.trim(),
            link: form.link.trim() || null,
        });
    };

    return (
        <form onSubmit={submit} noValidate aria-label="Tambah bukti manfaat" className="mt-5 rounded-item border border-border-soft bg-surface-muted p-4">
            <div className="grid grid-cols-2 gap-4">
                <Field type="date" label="Tanggal kegiatan *" value={form.date} onChange={setInput('date')} error={errors.date} />
                <div>
                    <SelectField label="Jenis manfaat *" value={form.type} onChange={setField('type')} options={TYPE_LABELS} placeholder="Pilih jenis manfaat" />
                    <FieldError message={errors.type} />
                </div>
                <div className="col-span-2">
                    <Field as="textarea" rows={3} label="Deskripsi *" value={form.description} onChange={setInput('description')} error={errors.description} className="py-2" />
                </div>
                <div className="col-span-2">
                    <Field type="url" label="Link bukti pendukung" placeholder="https://" value={form.link} onChange={setInput('link')} error={errors.link} />
                </div>
            </div>
            <div className="mt-4 flex justify-end gap-3">
                <Button variant="ghost" onClick={onCancel}>
                    Batal
                </Button>
                <Button type="submit">Simpan</Button>
            </div>
        </form>
    );
}

function DetailRow({ label, children }) {
    return (
        <div>
            <dt className="text-[12px] leading-4 text-fg-subtle">{label}</dt>
            <dd className="mt-0.5 text-[13px] leading-5 text-fg">{children}</dd>
        </div>
    );
}

/** Satu entri; dibuka untuk melihat rincian dan bukti (drill-down). */
function BenefitItem({ entry }) {
    const hasLink = isHttpLink(entry.link);

    return (
        <li className="border-t border-divider first:border-t-0">
            <details className="group">
                <summary className="flex cursor-pointer list-none items-center gap-3 rounded-control-sm py-3 focus-visible:outline-2 focus-visible:outline-link [&::-webkit-details-marker]:hidden">
                    <Badge tone="event" className="h-[26px] w-[96px] shrink-0 px-2 text-[12px]">
                        {benefitLabel(entry.type)}
                    </Badge>
                    <span className="w-[130px] shrink-0 text-[13px] leading-5 text-fg-muted">{formatDate(entry.date)}</span>
                    <span className="min-w-0 flex-1 truncate text-[13px] leading-5 text-fg">{entry.description}</span>
                    <Badge tone={hasLink ? 'valid' : 'inactive'} className="h-[26px] shrink-0 px-2.5 text-[12px]">
                        {hasLink ? 'Ada bukti' : 'Belum ada bukti'}
                    </Badge>
                    <Icon name="dropArrow" size={22} className="shrink-0 text-icon transition group-open:rotate-180" />
                </summary>
                <dl className="mb-3 grid grid-cols-2 gap-x-6 gap-y-3 rounded-item bg-surface-muted p-4">
                    <DetailRow label="Tanggal kegiatan">{formatDate(entry.date)}</DetailRow>
                    <DetailRow label="Jenis manfaat">{benefitLabel(entry.type)}</DetailRow>
                    <div className="col-span-2">
                        <DetailRow label="Deskripsi">
                            <span className="break-words whitespace-pre-line">{entry.description}</span>
                        </DetailRow>
                    </div>
                    <div className="col-span-2">
                        <DetailRow label="Bukti pendukung">
                            {hasLink ? (
                                <a href={entry.link} target="_blank" rel="noopener noreferrer" className="font-bold break-all text-link hover:underline">
                                    Buka bukti ({entry.link})
                                </a>
                            ) : (
                                'Belum ada bukti yang ditautkan.'
                            )}
                        </DetailRow>
                    </div>
                </dl>
            </details>
        </li>
    );
}

/**
 * UI-C04 (US-2.15): daftar kegiatan, manfaat nyata, dan bukti pendukung satu naskah.
 * `canEdit`: hanya Admin yang dapat menambah; asesor/auditor hanya membaca.
 */
export default function RealBenefitEvidencePanel({ entries, canEdit, onAdd }) {
    const [formOpen, setFormOpen] = useState(false);
    const toast = useToast();

    const add = (entry) => {
        onAdd(entry);
        setFormOpen(false);
        toast.show('Entri bukti manfaat ditambahkan.');
    };

    return (
        <Panel aria-labelledby="bukti-manfaat" className="px-[23px] py-5">
            <div className="flex items-center justify-between gap-4">
                <div>
                    <h2 id="bukti-manfaat" className="text-[17px] leading-[21px] font-bold text-fg">
                        Manfaat &amp; bukti pendukung
                    </h2>
                    <p className="mt-[5px] text-[12.5px] leading-none text-fg-muted">{entries.length} entri kegiatan</p>
                </div>
                {canEdit && !formOpen ? <Button onClick={() => setFormOpen(true)}>+ Tambah bukti</Button> : null}
            </div>

            {canEdit && formOpen ? <BenefitForm onSubmit={add} onCancel={() => setFormOpen(false)} /> : null}

            {entries.length === 0 ? (
                <div className="mt-5 flex min-h-[160px] flex-col items-center justify-center rounded-item border-[1.5px] border-dashed border-border-input px-6 text-center">
                    <p className="text-[15px] font-bold text-fg">Belum ada bukti</p>
                    <p className="mt-1.5 text-[13px] leading-5 text-fg-muted">Naskah ini belum memiliki catatan kegiatan, manfaat, atau bukti pendukung.</p>
                </div>
            ) : (
                <ul aria-label="Daftar bukti pendukung" className="mt-4">
                    {sortByNewest(entries).map((entry) => (
                        <BenefitItem key={entry.id} entry={entry} />
                    ))}
                </ul>
            )}
        </Panel>
    );
}
