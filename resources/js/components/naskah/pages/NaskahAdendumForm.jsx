import { useMemo, useState } from 'react';
import { formatDate } from '../../../lib/format';
import { createAdendumToApi, updateNaskahToApi } from '../../../lib/modul-b-api';
import { useToast } from '../../ui/Toast';
import BackLink from '../shared/BackLink';
import NaskahIcon from '../shared/NaskahIcon';
import FakultasProdiPicker from '../form/FakultasProdiPicker';
import FileDropzone from '../form/FileDropzone';
import { CheckChip, DateInput, FormField, GroupField, inputBase, RadioChip, SelectInput, TextInput } from '../form/FormControls';
import WilayahCombobox, { isWilayahOf } from '../form/WilayahCombobox';
import { saveItem, setFlash } from '../lib/naskah-store';
import { addendumChanges, addendumFormOf, canAddendum, oldValueText, shortPartnerName, TRI_DHARMA_LABELS } from '../lib/naskah-adendum';
import { formatShortDate, STATUS_META, statusOf, TYPE_META } from '../lib/naskah-utils';

const TRI_DHARMA = Object.entries(TRI_DHARMA_LABELS).map(([id, label]) => ({
    id,
    label,
}));
const EMPTY_DETAIL = {
    triDharma: null,
    internship: null,
    signatoryItDel: null,
    signatoryPartner: null,
    pdf: null,
    completeness: null,
    history: [],
    children: [],
};

export function Card({ title, aside, className = '', children }) {
    return (
        <section className={`rounded-control border border-border bg-surface px-[18px] pt-4 pb-[19px] ${className}`}>
            <div className="mb-3 flex items-baseline justify-between gap-3">
                <h2 className="text-[14px] font-bold text-fg">{title}</h2>
                {aside ? <span className="text-[11px] text-fg-subtle">{aside}</span> : null}
            </div>
            {children}
        </section>
    );
}

export function StatusBadge({ status }) {
    return <span className={`inline-flex h-[19px] shrink-0 items-center rounded-full px-[9px] text-[10.5px] font-semibold whitespace-nowrap ${STATUS_META[status].tone}`}>{STATUS_META[status].label}</span>;
}

/** Kolom terkunci (Figma 594:44758): latar abu, garis putus-putus, ikon gembok + "terkunci". */
export function LockedValue({ id, describedBy, children }) {
    return (
        <div
            id={id}
            aria-describedby={describedBy}
            aria-readonly="true"
            className="flex h-9 items-center gap-2 rounded-[7px] border border-dashed border-(--modul-b-locked-border) bg-(--modul-b-locked-bg) px-3 text-[12.5px] text-(--modul-b-locked-fg)"
        >
            <span className="min-w-0 flex-1 truncate" title={typeof children === 'string' ? children : undefined}>
                {children}
            </span>
            <span className="flex shrink-0 items-center gap-1 text-[10.5px] text-fg-subtle">
                <NaskahIcon name="lock" size={11} /> terkunci
            </span>
        </div>
    );
}

/** "Data lama: <coret>…</coret>" di bawah kolom yang diubah (Figma 594:44815). */
export function OldValue({ show, children }) {
    if (!show) return null;
    return (
        <p className="mt-1 text-[10.5px] text-(--modul-b-changed-note)">
            Data lama: <s className="text-(--modul-b-old-value)">{children}</s>
        </p>
    );
}

/** Teks naskah induk di kolom terkunci: "MoU Doc-143 · Kerja sama kemaritiman". */
export function parentText(parent, type) {
    if (!parent) return null;
    return `${TYPE_META[type].code} ${parent.id}${parent.title ? ` · ${parent.title}` : ''}`;
}

/**
 * Form Adendum MoU / PKS / IA (Figma KSDAS 594:44554 kosong, 594:44734 terisi; PKS 594:45100/45287;
 * IA 594:46126/45698). Kolom terisi data naskah sekarang; kolom yang diubah ditandai kuning dengan
 * "Data lama". Simpan lalu kembali ke Detail dengan toast (Figma 594:44925 "Adendum ke-1 disimpan").
 * `useApi` (audit F11): data naskah yang diubah dikirim dulu lewat PUT /api/modul-b/naskah/{id} (tercatat di Riwayat),
 * lalu adendum lewat POST /api/modul-b/naskah/{id}/adendum. Urutan ini aman diulang: bila adendum gagal, Simpan lagi
 * tidak menggandakan data. Tanpa `useApi` = SIMULASI di sessionStorage (naskah-store).
 */
export default function NaskahAdendumForm({ type, item, detail, asOf, options, parents = [], listHref, useApi = false }) {
    const toast = useToast();
    const [busy, setBusy] = useState(false);
    const meta = TYPE_META[type];
    const status = statusOf(item, asOf);
    const detailHref = `${listHref}/${encodeURIComponent(item.id)}`;
    const before = useMemo(() => addendumFormOf(item, detail), [item, detail]);
    const [form, setForm] = useState(before);
    const [addendum, setAddendum] = useState({
        date: '',
        reason: '',
        pdf: null,
    });
    const set = (patch) => setForm((current) => ({ ...current, ...patch }));
    const changes = useMemo(() => addendumChanges(before, form, options), [before, form, options]);
    const changed = new Set(changes.map((change) => change.key));
    const previous = detail?.addenda ?? [];
    const number = previous.length + 1;

    // Semua isian bertanda * wajib (penandatangan tidak wajib).
    const required =
        [form.title, form.documentNumber, form.partnerName, form.origin, form.field, form.partnerAddress].every((value) => (value ?? '').trim()) &&
        form.triDharma.length > 0 &&
        form.internship !== null;
    const scopeFilled = form.scope.institutionLevel || form.scope.prodiIds.length > 0;
    const canSave = canAddendum(status) && required && scopeFilled && Boolean(addendum.date) && Boolean(addendum.reason.trim()) && Boolean(addendum.pdf);
    const missing = !required || !scopeFilled ? 'Lengkapi kolom wajib di Data naskah.' : 'Isi tanggal, alasan, dan PDF adendum agar bisa disimpan.';

    // Naskah induk (terkunci): PKS → MoU; IA → PKS induk + MoU dari PKS tersebut.
    const findParent = (id) => (id ? (parents.find((row) => row.id === id) ?? { id, title: null }) : null);
    const pksParent = type === 'ia' && item.parentType === 'pks' ? findParent(item.parentId) : null;
    const mouParent = type === 'pks' ? findParent(item.parentId) : type === 'ia' ? (pksParent ? findParent(pksParent.parentId) : item.parentType === 'mou' ? findParent(item.parentId) : null) : null;

    const save = async (event) => {
        event.preventDefault();
        if (!canSave || busy) return;

        if (useApi) {
            if (!item.dbId) {
                toast.show(`${item.id} belum punya ID database, jadi adendum tidak bisa disimpan.`);
                return;
            }
            setBusy(true);
            try {
                if (changes.length) {
                    await updateNaskahToApi(item.dbId, { form, options });
                }
                await createAdendumToApi(item.dbId, {
                    tanggal: addendum.date,
                    keterangan: addendum.reason,
                    pdfFile: addendum.pdf.file,
                });
            } catch (err) {
                toast.show(err.message || `Gagal menyimpan adendum ${item.id}.`);
                setBusy(false);
                return;
            }
            setFlash({ kind: 'addendum', id: item.id, number });
            window.location.assign(detailHref);
            return;
        }

        const now = new Date().toISOString();
        const pdf = { name: addendum.pdf.name, sizeBytes: addendum.pdf.sizeBytes, uploadedAt: addendum.pdf.uploadedAt }; // tanpa objek File
        const base = detail ?? EMPTY_DETAIL;
        saveItem(
            type,
            {
                ...item,
                title: form.title.trim(),
                documentNumber: form.documentNumber.trim() || null,
                partner: {
                    ...item.partner,
                    name: form.partnerName.trim(),
                    origin: form.origin || null,
                    field: form.field || null,
                    address: form.partnerAddress.trim() || null,
                },
                scope: form.scope,
            },
            {
                ...base,
                triDharma: form.triDharma,
                internship: form.internship,
                signatoryItDel: form.signatoryItDel.trim() || null,
                signatoryPartner: form.signatoryPartner.trim() || null,
                history: [
                    {
                        title: `Adendum ke-${number} disimpan`,
                        actor: 'Admin',
                        at: now,
                    },
                    ...(base.history ?? []),
                ],
                addenda: [
                    {
                        number,
                        date: addendum.date,
                        reason: addendum.reason.trim(),
                        changes,
                        pdf,
                        by: 'Admin',
                        at: now,
                    },
                    ...previous,
                ],
            },
        );
        setFlash({ kind: 'addendum', id: item.id, number });
        window.location.assign(detailHref);
    };

    return (
        <div className="font-inter">
            <nav aria-label="Breadcrumb" className="text-[11.5px] text-fg-subtle">
                <a href={listHref} className="font-bold text-menu-fg hover:underline">
                    {meta.code}
                </a>{' '}
                /{' '}
                <a href={detailHref} className="hover:underline">
                    {item.id}
                </a>{' '}
                / Adendum
            </nav>
            <div className="mt-1 flex items-center gap-1.5">
                <BackLink href={detailHref} label={`Kembali ke Detail ${item.id}`} />
                <h1 className="text-[25px] leading-[30px] font-bold text-fg">Adendum {meta.code}</h1>
            </div>

            <div className="mt-3 flex min-h-[54px] items-center gap-2.5 rounded-[9px] border border-(--modul-b-addendum-banner-border) bg-(--modul-b-addendum-banner-bg) px-3.5 py-2 text-[12px] leading-[15px]">
                <StatusBadge status={status} />
                <div className="min-w-0">
                    <p className="text-fg-ink">
                        <b>
                            {item.id} · {item.title}
                        </b>{' '}
                        · {shortPartnerName(item.partner.name)} · berlaku {formatShortDate(item.startDate)} s.d. {item.endDate ? formatShortDate(item.endDate) : (item.endDateText ?? '—')}
                    </p>
                    <p className="text-fg-subtle">
                        {canAddendum(status) ? 'Data di bawah terisi dari naskah sekarang. Ubah yang perlu saja. Status naskah tidak berubah setelah disimpan.' : 'Naskah ini tidak lagi berlaku, jadi tidak bisa diadendum. Gunakan Perpanjang.'}
                    </p>
                </div>
            </div>

            <form className="mt-[30px]" onSubmit={save} noValidate>
                <div className="grid grid-cols-[minmax(0,1fr)_330px] items-start gap-4 max-md:grid-cols-1">
                    <Card title={`Data ${meta.code}`} aside="terisi data lama">
                        <div className="grid grid-cols-2 gap-x-3.5 gap-y-[13px]">
                            <FormField label="Jenis Dokumen">{(props) => <LockedValue {...props}>{meta.code}</LockedValue>}</FormField>
                            <FormField label="Status">{(props) => <LockedValue {...props}>{STATUS_META[status].label}</LockedValue>}</FormField>

                            {type === 'pks' ? (
                                <FormField label="Naskah induk (MoU)" hint="Boleh kosong untuk PKS tanpa MoU." className="col-span-2">
                                    {(props) => <LockedValue {...props}>{parentText(mouParent, 'mou') ?? 'Tanpa MoU'}</LockedValue>}
                                </FormField>
                            ) : null}
                            {type === 'ia' ? (
                                <>
                                    <FormField label="Naskah induk (PKS)" hint="Wajib. Tidak bisa diubah lewat adendum.">
                                        {(props) => <LockedValue {...props}>{parentText(pksParent, 'pks') ?? '—'}</LockedValue>}
                                    </FormField>
                                    <FormField label="MoU" hint={pksParent ? 'Terisi otomatis dari PKS induk.' : 'Langsung di bawah MoU (tanpa PKS).'}>
                                        {(props) => <LockedValue {...props}>{parentText(mouParent, 'mou') ?? '—'}</LockedValue>}
                                    </FormField>
                                </>
                            ) : null}

                            <FormField label="Judul Dokumen" required error={form.title.trim() ? null : 'Kolom wajib.'} note={<OldValue show={changed.has('title')}>{oldValueText('title', before, options)}</OldValue>} className="col-span-2">
                                {(props) => <TextInput {...props} changed={changed.has('title')} value={form.title} onChange={(title) => set({ title })} placeholder="Judul sesuai naskah" />}
                            </FormField>
                            <FormField
                                label="Nomor Dokumen"
                                required
                                error={form.documentNumber.trim() ? null : 'Kolom wajib.'}
                                hint="Nomor asli di naskah."
                                note={<OldValue show={changed.has('documentNumber')}>{oldValueText('documentNumber', before, options)}</OldValue>}
                                className="col-span-2"
                            >
                                {(props) => <TextInput {...props} changed={changed.has('documentNumber')} value={form.documentNumber} onChange={(documentNumber) => set({ documentNumber })} placeholder="mis. 090/ITDel/MoU/IX/2026" />}
                            </FormField>
                            <FormField
                                label="Nama Mitra"
                                required
                                error={form.partnerName.trim() ? null : 'Kolom wajib.'}
                                note={<OldValue show={changed.has('partnerName')}>{oldValueText('partnerName', before, options)}</OldValue>}
                                className="col-span-2"
                            >
                                {(props) => <TextInput {...props} changed={changed.has('partnerName')} value={form.partnerName} onChange={(partnerName) => set({ partnerName })} placeholder="Nama instansi mitra" />}
                            </FormField>

                            <FormField label="Asal mitra" required error={form.origin ? null : 'Kolom wajib.'} note={<OldValue show={changed.has('origin')}>{oldValueText('origin', before, options)}</OldValue>}>
                                {(props) => <SelectInput {...props} changed={changed.has('origin')} value={form.origin} onChange={(origin) => set({ origin, partnerAddress: isWilayahOf(form.partnerAddress, origin, options.wilayah) ? form.partnerAddress : '' })} options={options.asalMitra} placeholder="Pilih asal mitra" />}
                            </FormField>
                            <FormField label="Bidang mitra" required error={form.field ? null : 'Kolom wajib.'} note={<OldValue show={changed.has('field')}>{oldValueText('field', before, options)}</OldValue>}>
                                {(props) => <SelectInput {...props} changed={changed.has('field')} value={form.field} onChange={(field) => set({ field })} options={options.bidangMitra} placeholder="Pilih bidang mitra" />}
                            </FormField>
                            <FormField label="Alamat mitra" required error={(form.partnerAddress ?? '').trim() ? null : 'Kolom wajib.'} className="col-span-2" note={<OldValue show={changed.has('partnerAddress')}>{oldValueText('partnerAddress', before, options)}</OldValue>}>
                                {(props) => <WilayahCombobox {...props} changed={changed.has('partnerAddress')} value={form.partnerAddress} onChange={(partnerAddress) => set({ partnerAddress })} origin={form.origin} wilayah={options.wilayah} />}
                            </FormField>

                            <FormField label="Tanggal mulai">{(props) => <LockedValue {...props}>{item.startDate ? formatDate(item.startDate) : '—'}</LockedValue>}</FormField>
                            <FormField label="Berlaku s.d." hint="Masa berlaku hanya bisa diubah lewat Perpanjang.">
                                {(props) => <LockedValue {...props}>{item.endDate ? formatDate(item.endDate) : (item.endDateText ?? '—')}</LockedValue>}
                            </FormField>

                            <FormField
                                label="Fakultas / Prodi"
                                required
                                error={scopeFilled ? null : 'Pilih minimal satu prodi, atau tingkat institusi.'}
                                hint="FV · FITE · FTI · FB, atau Institusi."
                                note={<OldValue show={changed.has('scope')}>{oldValueText('scope', before, options)}</OldValue>}
                                className="col-span-2"
                            >
                                {(props) => <FakultasProdiPicker {...props} changed={changed.has('scope')} value={form.scope} onChange={(scope) => set({ scope })} fakultas={options.fakultas} />}
                            </FormField>

                            <GroupField label="Tri Dharma" required error={form.triDharma.length ? null : 'Kolom wajib.'} note={<OldValue show={changed.has('triDharma')}>{oldValueText('triDharma', before, options)}</OldValue>}>
                                <div className="flex flex-wrap gap-2">
                                    {TRI_DHARMA.map((option) => {
                                        const checked = form.triDharma.includes(option.id);
                                        return (
                                            <CheckChip
                                                key={option.id}
                                                checked={checked}
                                                changed={checked !== before.triDharma.includes(option.id)}
                                                onChange={(value) =>
                                                    set({
                                                        triDharma: value ? [...form.triDharma, option.id] : form.triDharma.filter((key) => key !== option.id),
                                                    })
                                                }
                                            >
                                                {option.label}
                                            </CheckChip>
                                        );
                                    })}
                                </div>
                            </GroupField>
                            <GroupField label="Kerjasama magang" required error={form.internship === null ? 'Kolom wajib.' : null} note={<OldValue show={changed.has('internship')}>{oldValueText('internship', before, options)}</OldValue>}>
                                <div className="flex gap-2">
                                    <RadioChip name="magang-adendum" checked={form.internship === true} changed={changed.has('internship')} onChange={() => set({ internship: true })}>
                                        Ya
                                    </RadioChip>
                                    <RadioChip name="magang-adendum" checked={form.internship === false} changed={changed.has('internship')} onChange={() => set({ internship: false })}>
                                        Tidak
                                    </RadioChip>
                                </div>
                            </GroupField>

                            <FormField label="Penandatangan IT Del" note={<OldValue show={changed.has('signatoryItDel')}>{oldValueText('signatoryItDel', before, options)}</OldValue>}>
                                {(props) => <TextInput {...props} changed={changed.has('signatoryItDel')} value={form.signatoryItDel} onChange={(signatoryItDel) => set({ signatoryItDel })} placeholder="Isi nama / jabatan" />}
                            </FormField>
                            <FormField label="Penandatangan Mitra" note={<OldValue show={changed.has('signatoryPartner')}>{oldValueText('signatoryPartner', before, options)}</OldValue>}>
                                {(props) => <TextInput {...props} changed={changed.has('signatoryPartner')} value={form.signatoryPartner} onChange={(signatoryPartner) => set({ signatoryPartner })} placeholder="Isi nama / jabatan" />}
                            </FormField>
                        </div>
                    </Card>

                    <aside className="flex flex-col gap-4">
                        <Card title="Data adendum">
                            <div className="flex flex-col gap-[13px]">
                                <GroupField label="Nomor adendum" hint={previous.length ? `Otomatis. Adendum terakhir: Adendum ke-${previous.length}.` : 'Otomatis. Belum pernah ada adendum.'}>
                                    <span className="inline-flex h-[29px] items-center gap-1.5 rounded-[6px] bg-(--modul-b-avatar) px-3 text-[12.5px] font-bold text-surface">
                                        <NaskahIcon name="lock" size={11} /> Adendum ke-{number}
                                    </span>
                                </GroupField>
                                <FormField label="Tanggal adendum" required>
                                    {(props) => (
                                        <DateInput
                                            {...props}
                                            value={addendum.date}
                                            onChange={(date) =>
                                                setAddendum((current) => ({
                                                    ...current,
                                                    date,
                                                }))
                                            }
                                        />
                                    )}
                                </FormField>
                                <FormField label="Alasan / ringkasan perubahan" required>
                                    {({ id, describedBy }) => (
                                        <textarea
                                            id={id}
                                            aria-describedby={describedBy}
                                            rows={3}
                                            value={addendum.reason}
                                            onChange={(event) =>
                                                setAddendum((current) => ({
                                                    ...current,
                                                    reason: event.target.value,
                                                }))
                                            }
                                            placeholder="Tulis apa yang berubah dan alasannya"
                                            className={`${inputBase} h-[74px] resize-none border-border bg-surface py-2.5 leading-[18px]`}
                                        />
                                    )}
                                </FormField>
                                <FileDropzone
                                    label="PDF adendum"
                                    required
                                    accept="application/pdf,.pdf"
                                    extensions={['pdf']}
                                    maxMb={20}
                                    badge="PDF"
                                    emptyTitle="Tarik PDF ke sini"
                                    emptyHint="atau klik untuk pilih berkas"
                                    hint="Naskah adendum yang sudah ditandatangani · format PDF · maks. 25 MB"
                                    clickToPick
                                    value={addendum.pdf}
                                    onChange={(pdf) =>
                                        setAddendum((current) => ({
                                            ...current,
                                            pdf,
                                        }))
                                    }
                                />
                            </div>
                        </Card>

                        <Card title="Perubahan" aside={`${changes.length} data`}>
                            {changes.length ? (
                                <ul>
                                    {changes.map((change) => (
                                        <li key={change.key} className="border-t border-divider py-2 text-[11.5px] leading-[14px] first:border-t-0 first:pt-0 last:pb-0">
                                            <p className="font-bold text-fg-ink">{change.label}</p>
                                            <p className="mt-px">
                                                {change.delta ? null : (
                                                    <>
                                                        <s className="text-(--modul-b-old-value)">{change.old}</s> →{' '}
                                                    </>
                                                )}
                                                <span className="font-semibold text-(--modul-b-new-value)">{change.new}</span>
                                            </p>
                                        </li>
                                    ))}
                                </ul>
                            ) : (
                                <p className="text-[10.5px] leading-[13px] text-fg-subtle">Belum ada data yang diubah. Field yang diubah akan muncul di sini (lama → baru).</p>
                            )}
                        </Card>
                    </aside>
                </div>

                <div className="mt-4 flex justify-end gap-2">
                    <a href={detailHref} className="inline-flex h-[34px] items-center rounded-[7px] border border-border bg-surface px-4 text-[12px] font-bold text-menu-fg hover:bg-surface-muted focus-visible:outline-2 focus-visible:outline-link">
                        Batal
                    </a>
                    <button
                        type="submit"
                        disabled={!canSave || busy}
                        title={canSave ? undefined : missing}
                        className="h-[34px] rounded-[7px] border border-primary bg-primary px-4 text-[12px] font-bold text-on-primary hover:brightness-110 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-link disabled:cursor-not-allowed disabled:border-border disabled:bg-surface-muted disabled:text-(--modul-b-disabled-fg) disabled:hover:brightness-100"
                    >
                        {busy ? 'Menyimpan…' : 'Simpan adendum'}
                    </button>
                </div>
            </form>
        </div>
    );
}
