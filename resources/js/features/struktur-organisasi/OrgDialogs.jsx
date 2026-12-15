import { useState } from 'react';
import Button from '../../components/ui/Button';
import Dialog, { DialogBadge } from '../../components/ui/Dialog';
import { Checkbox, Field, TextArea, TextInput } from '../../components/ui/FormControls';
import Listbox from '../../components/ui/Listbox';
import { levelMeta, nodeLabel } from './levels';

/**
 * Modal kelola bagan (admin.pdf hlm. 5–7): Edit Pejabat, Edit Unit, Edit Fakultas,
 * Tambah Unit / Jabatan, dan Buat Periode Baru. Tiap modal di-mount saat dibuka,
 * sehingga isian awal selalu diambil dari node terbaru.
 */
const AUDIT_NOTE = 'Perubahan tercatat di Audit Log';

const required = (values, keys) => Object.fromEntries(keys.filter((key) => !String(values[key] ?? '').trim()).map((key) => [key, 'Wajib diisi.']));
const trimAll = (values) => Object.fromEntries(Object.entries(values).map(([key, value]) => [key, typeof value === 'string' ? value.trim() : value]));

function useForm(initial) {
    const [values, setValues] = useState(initial);
    const [errors, setErrors] = useState({});
    const set = (key) => (eventOrValue) => {
        const value = eventOrValue?.target ? eventOrValue.target.value : eventOrValue;
        setValues((current) => ({ ...current, [key]: value }));
        setErrors((current) => ({ ...current, [key]: undefined }));
    };
    return { values, errors, setErrors, set };
}

function Actions({ onClose, formId, onDelete, deleteLabel }) {
    return (
        <>
            {onDelete ? (
                <Button variant="ghostDanger" onClick={onDelete}>
                    {deleteLabel}
                </Button>
            ) : null}
            <Button variant="ghost" onClick={onClose}>
                Batal
            </Button>
            <Button type="submit" form={formId}>
                Simpan
            </Button>
        </>
    );
}

/* ---------- Bidang isian per jenis node ---------- */

function PejabatFields({ form, withTitle, allowPembina }) {
    const { values, errors, set } = form;
    return (
        <>
            {withTitle ? (
                <Field label="Jabatan" required error={errors.title} hint="Contoh: WAKIL REKTOR IV">
                    <TextInput value={values.title} onChange={set('title')} invalid={Boolean(errors.title)} />
                </Field>
            ) : null}
            <Field label="Nama & Gelar Lengkap" required error={errors.name}>
                <TextInput value={values.name} onChange={set('name')} invalid={Boolean(errors.name)} autoFocus={!withTitle} />
            </Field>
            <Field label="Bidang / Jabatan" required error={errors.field}>
                <TextInput value={values.field} onChange={set('field')} invalid={Boolean(errors.field)} />
            </Field>
            <Field label="Tugas & Wewenang">
                <TextArea value={values.duties} onChange={set('duties')} />
            </Field>
            {allowPembina ? (
                <Checkbox checked={Boolean(values.pembina)} onChange={set('pembina')}>
                    Tandai sebagai Pembina Biro Kerja Sama
                </Checkbox>
            ) : null}
        </>
    );
}

function UnitFields({ form }) {
    const { values, errors, set } = form;
    return (
        <>
            <Field label="Kategori Unit" required error={errors.title} hint="Contoh: UNIT PENJAMINAN MUTU">
                <TextInput value={values.title} onChange={set('title')} invalid={Boolean(errors.title)} />
            </Field>
            <Field label="Nama Unit" required error={errors.name}>
                <TextInput value={values.name} onChange={set('name')} invalid={Boolean(errors.name)} />
            </Field>
            <Field label="Fungsi / Keterangan">
                <TextInput value={values.subtitle} onChange={set('subtitle')} />
            </Field>
            <Field label="Tugas & Wewenang">
                <TextArea value={values.duties} onChange={set('duties')} />
            </Field>
        </>
    );
}

let draftId = 0;
const newProgramId = () => `prodi-baru-${Date.now().toString(36)}-${++draftId}`;

/** Daftar prodi: "Ubah" per baris dan "+ Tambah Prodi" (admin.pdf hlm. 7). */
function ProgramEditor({ programs, onChange, error }) {
    const update = (id, patch) => onChange(programs.map((program) => (program.id === id ? { ...program, ...patch } : program)));

    return (
        <div className="flex flex-col gap-1.5">
            <div className="flex items-center justify-between">
                <p className="text-[12.5px] font-bold text-fg">Program Studi ({programs.length})</p>
                <button
                    type="button"
                    onClick={() => onChange([...programs, { id: newProgramId(), name: '', draft: '', editing: true }])}
                    className="text-[12px] font-semibold text-link hover:underline focus-visible:outline-2 focus-visible:outline-link"
                >
                    + Tambah Prodi
                </button>
            </div>
            <ul className="flex flex-col gap-1.5">
                {programs.map((program) => (
                    <li key={program.id} className="flex min-h-10 items-center gap-2 rounded-control-sm border border-border-soft bg-bg px-3 py-1.5">
                        {program.editing ? (
                            <>
                                <input
                                    value={program.draft}
                                    onChange={(event) => update(program.id, { draft: event.target.value })}
                                    onKeyDown={(event) => {
                                        if (event.key === 'Enter') {
                                            event.preventDefault();
                                            if (program.draft.trim()) update(program.id, { name: program.draft.trim(), editing: false });
                                        }
                                    }}
                                    placeholder="Nama prodi, mis. S1 Informatika"
                                    aria-label="Nama program studi"
                                    autoFocus
                                    className="h-7 min-w-0 flex-1 rounded-[6px] border border-border-input bg-surface px-2 text-[12.5px] text-fg-ink focus:border-primary focus:outline-none"
                                />
                                <button
                                    type="button"
                                    disabled={!program.draft.trim()}
                                    onClick={() => update(program.id, { name: program.draft.trim(), editing: false })}
                                    className="text-[12px] font-semibold text-link hover:underline disabled:opacity-40"
                                >
                                    Selesai
                                </button>
                                <button
                                    type="button"
                                    onClick={() => onChange(programs.filter((item) => item.id !== program.id))}
                                    className="text-[12px] font-semibold text-danger-text hover:underline"
                                >
                                    Hapus
                                </button>
                            </>
                        ) : (
                            <>
                                <span className="min-w-0 flex-1 truncate text-[12.5px] text-fg-ink">{program.name}</span>
                                <button
                                    type="button"
                                    onClick={() => update(program.id, { editing: true, draft: program.name })}
                                    className="text-[12px] font-semibold text-link hover:underline focus-visible:outline-2 focus-visible:outline-link"
                                >
                                    Ubah
                                </button>
                            </>
                        )}
                    </li>
                ))}
            </ul>
            {error ? (
                <p role="alert" className="text-[11.5px] text-danger-text">
                    {error}
                </p>
            ) : null}
        </div>
    );
}

function FakultasFields({ form, withCode }) {
    const { values, errors, set } = form;
    return (
        <>
            <Field label="Nama Fakultas" required error={errors.name}>
                <TextInput value={values.name} onChange={set('name')} invalid={Boolean(errors.name)} />
            </Field>
            {withCode ? (
                <Field label="Kode Fakultas" required error={errors.code} hint="Contoh: FITE">
                    <TextInput value={values.code} onChange={(event) => set('code')(event.target.value.toUpperCase())} invalid={Boolean(errors.code)} maxLength={8} />
                </Field>
            ) : null}
            <Field label="Nama Dekan" required error={errors.dean}>
                <TextInput value={values.dean} onChange={set('dean')} invalid={Boolean(errors.dean)} autoFocus={!withCode} />
            </Field>
            <ProgramEditor programs={values.programs} onChange={set('programs')} error={errors.programs} />
        </>
    );
}

/** Validasi + rapikan isian fakultas; prodi yang masih diedit ikut disimpan bila terisi. */
function validateFakultas(values, withCode) {
    const errors = required(values, withCode ? ['name', 'code', 'dean'] : ['name', 'dean']);
    const programs = values.programs.map((program) => ({ id: program.id, name: (program.editing ? program.draft : program.name).trim() }));
    if (programs.some((program) => !program.name)) errors.programs = 'Nama program studi tidak boleh kosong.';
    return { errors, data: { ...trimAll({ name: values.name, dean: values.dean, ...(withCode ? { code: values.code } : {}) }), programs } };
}

/* ---------- Modal edit ---------- */

export function EditNodeDialog({ level, node, period, onClose, onSave, onDelete }) {
    const kind = level === 'fakultas' ? 'fakultas' : level === 'unit' ? 'unit' : 'pejabat';
    const form = useForm(kind === 'fakultas' ? { ...node, programs: node.programs.map((program) => ({ ...program })) } : { ...node });
    const formId = `form-edit-${node.id}`;
    const titles = { pejabat: 'Edit Pejabat', unit: 'Edit Unit', fakultas: 'Edit Fakultas' };
    const deleteLabels = { pejabat: 'Hapus Jabatan', unit: 'Hapus Unit', fakultas: 'Hapus Fakultas' };

    const submit = (event) => {
        event.preventDefault();
        if (kind === 'fakultas') {
            const { errors, data } = validateFakultas(form.values, false);
            if (Object.keys(errors).length) return form.setErrors(errors);
            return onSave(data);
        }
        const errors = required(form.values, kind === 'unit' ? ['title', 'name'] : ['name', 'field']);
        if (Object.keys(errors).length) return form.setErrors(errors);
        const { title, name, field, subtitle, duties, pembina } = trimAll(form.values);
        return onSave(kind === 'unit' ? { title, name, subtitle, duties } : { name, field, duties, ...(node.allowPembina ? { pembina: Boolean(pembina) } : {}) });
    };

    const confirmDelete = () => {
        if (window.confirm(`Hapus ${nodeLabel(level, node)} dari bagan periode ${period}?`)) onDelete();
    };

    return (
        <Dialog
            open
            onClose={onClose}
            title={titles[kind]}
            badge={<DialogBadge tone={node.pembina || node.allowPembina ? 'warning' : 'info'}>{`${nodeLabel(level, node)} · ${period}`}</DialogBadge>}
            note={AUDIT_NOTE}
            actions={<Actions onClose={onClose} formId={formId} onDelete={level === 'rektor' ? null : confirmDelete} deleteLabel={deleteLabels[kind]} />}
        >
            <form id={formId} onSubmit={submit} noValidate className="flex flex-col gap-4">
                {kind === 'pejabat' ? <PejabatFields form={form} allowPembina={node.allowPembina} /> : null}
                {kind === 'unit' ? <UnitFields form={form} /> : null}
                {kind === 'fakultas' ? <FakultasFields form={form} /> : null}
                {kind === 'pejabat' ? <p className="text-[11.5px] text-fg-subtle">Periode aktif {period} otomatis ditampilkan pada kartu bagan.</p> : null}
            </form>
        </Dialog>
    );
}

/* ---------- Modal tambah ---------- */

const addableLevels = ['wakil', 'unit', 'fakultas'];
const emptyValues = {
    wakil: { title: '', name: '', field: '', duties: '' },
    unit: { title: '', name: '', subtitle: '', duties: '' },
    fakultas: { name: '', code: '', dean: '', programs: [] },
};

export function TambahNodeDialog({ period, onClose, onAdd }) {
    const [level, setLevel] = useState('unit');
    const forms = { wakil: useForm(emptyValues.wakil), unit: useForm(emptyValues.unit), fakultas: useForm(emptyValues.fakultas) };
    const form = forms[level];
    const formId = 'form-tambah-node';

    const submit = (event) => {
        event.preventDefault();
        if (level === 'fakultas') {
            const { errors, data } = validateFakultas(form.values, true);
            if (Object.keys(errors).length) return form.setErrors(errors);
            return onAdd(level, { ...data, name: data.name.includes(`(${data.code})`) ? data.name : `${data.name} (${data.code})` });
        }
        const errors = required(form.values, level === 'unit' ? ['title', 'name'] : ['title', 'name', 'field']);
        if (Object.keys(errors).length) return form.setErrors(errors);
        const values = trimAll(form.values);
        return onAdd(level, { ...values, title: values.title.toUpperCase() });
    };

    return (
        <Dialog open onClose={onClose} title="Tambah Unit / Jabatan" badge={<DialogBadge>{`Periode ${period}`}</DialogBadge>} note={AUDIT_NOTE} actions={<Actions onClose={onClose} formId={formId} />}>
            <form id={formId} onSubmit={submit} noValidate className="flex flex-col gap-4">
                <Field label="Tingkat" required>
                    <Listbox value={level} onChange={setLevel} options={addableLevels.map((value) => ({ value, label: levelMeta[value].label }))} />
                </Field>
                {level === 'wakil' ? <PejabatFields form={form} withTitle /> : null}
                {level === 'unit' ? <UnitFields form={form} /> : null}
                {level === 'fakultas' ? <FakultasFields form={form} withCode /> : null}
            </form>
        </Dialog>
    );
}

/* ---------- Modal buat periode ---------- */

export function BuatPeriodeDialog({ periods, onClose, onCreate }) {
    const latestEnd = Math.max(...periods.map((period) => period.end));
    const form = useForm({ start: String(latestEnd), end: String(latestEnd + 4), copyNames: true, makeActive: true });
    const { values, errors, set } = form;
    const formId = 'form-buat-periode';

    const submit = (event) => {
        event.preventDefault();
        const start = Number(values.start);
        const end = Number(values.end);
        const next = {};
        if (!Number.isInteger(start) || start < 2000 || start > 2100) next.start = 'Tahun mulai tidak valid.';
        if (!Number.isInteger(end) || end <= start) next.end = 'Tahun selesai harus setelah tahun mulai.';
        if (!next.start && periods.some((period) => period.id === `${start}-${end}`)) next.start = `Periode ${start}–${end} sudah ada.`;
        if (Object.keys(next).length) return form.setErrors(next);
        return onCreate({ start, end, copyNames: values.copyNames, makeActive: values.makeActive });
    };

    return (
        <Dialog
            open
            onClose={onClose}
            title="Buat Periode Baru"
            description="Struktur disalin dari periode aktif sebagai titik awal."
            note={AUDIT_NOTE}
            actions={<Actions onClose={onClose} formId={formId} />}
            width={460}
        >
            <form id={formId} onSubmit={submit} noValidate className="flex flex-col gap-4">
                <div className="grid grid-cols-2 gap-3">
                    <Field label="Tahun Mulai" required error={errors.start}>
                        <TextInput inputMode="numeric" value={values.start} onChange={set('start')} invalid={Boolean(errors.start)} />
                    </Field>
                    <Field label="Tahun Selesai" required error={errors.end}>
                        <TextInput inputMode="numeric" value={values.end} onChange={set('end')} invalid={Boolean(errors.end)} />
                    </Field>
                </div>
                <Checkbox checked={values.copyNames} onChange={set('copyNames')}>
                    Salin nama pejabat & dekan dari periode aktif
                </Checkbox>
                <Checkbox checked={values.makeActive} onChange={set('makeActive')}>
                    Jadikan periode aktif (periode lain menjadi arsip)
                </Checkbox>
            </form>
        </Dialog>
    );
}
