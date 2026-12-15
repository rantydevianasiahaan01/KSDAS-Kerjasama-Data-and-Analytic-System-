import { useMemo, useState } from 'react';
import Icon from '../../icons/Icon';
import BackLink from '../shared/BackLink';
import CompletenessCard from '../form/CompletenessCard';
import FakultasProdiPicker from '../form/FakultasProdiPicker';
import FileDropzone from '../form/FileDropzone';
import { Checkbox, CheckChip, DateInput, FormField, GroupField, RadioChip, SelectInput, TextInput } from '../form/FormControls';
import WilayahCombobox, { isWilayahOf } from '../form/WilayahCombobox';
import NaskahIcon from '../shared/NaskahIcon';
import RelasiNaskahPicker from '../form/RelasiNaskahPicker';
import { deleteItem, nextId, saveItem, setFlash } from '../lib/naskah-store';
import NaskahDuplicateDialog from '../shared/NaskahDuplicateDialog';
import NaskahConfirmDialog from '../shared/NaskahConfirmDialog';
import DeleteDraftDialog from '../shared/DeleteDraftDialog';
import { deleteNaskahFromApi, isDuplicateError, isSessionExpired, KOLOM_KURANG_LABEL, saveNaskahToApi } from '../../../lib/modul-b-api';
import { formatShortDate, matchesPartner, STATUS_META, TYPE_META } from '../lib/naskah-utils';

const TRI_DHARMA = [
    { id: 'pendidikan', label: 'Pendidikan' },
    { id: 'penelitian', label: 'Penelitian' },
    { id: 'pengabdian', label: 'Pengabdian' },
];

/** Isian awal: kosong untuk Catat, atau dari naskah + detail untuk Lanjutkan Draf. */
function initialForm(item, detail) {
    const childIds = (type) => (detail?.children ?? []).filter((child) => child.type === type).map((child) => child.id);
    return {
        partnerName: item?.partner.name ?? '',
        origin: item?.partner.origin ?? '',
        field: item?.partner.field ?? '',
        partnerAddress: item?.partner.address ?? '',
        title: item?.title ?? '',
        documentNumber: item?.documentNumber ?? '',
        startDate: item?.startDate ?? '',
        endDate: item?.endDate ?? '',
        noEndDate: Boolean(item?.noEndDate),
        scope: item?.scope ?? { institutionLevel: false, fakultasIds: [], prodiIds: [] },
        triDharma: detail?.triDharma ?? [],
        internship: detail?.internship ?? null,
        signatoryItDel: detail?.signatoryItDel ?? '',
        signatoryPartner: detail?.signatoryPartner ?? '',
        hasParent: Boolean(item?.parentId),
        // IA: hanya PKS induk yang dipilih di form (MoU terisi otomatis dari PKS, Figma 2001:10264).
        parentIds: item?.parentId && (item.type !== 'ia' || item.parentType === 'pks') ? [item.parentId] : [],
        forwardPks: childIds('pks').length > 0,
        pksIds: childIds('pks'),
        forwardIa: childIds('ia').length > 0,
        iaIds: childIds('ia'),
        pdf: detail?.pdf ?? null,
        excel: null,
    };
}

/**
 * Relasi yang dipilih hanya berlaku selama mitranya sama (BUG-044): setelah Nama Mitra diganti, induk/turunan milik
 * mitra lain tidak ikut tampil maupun tersimpan. Tautan lama dari Draft dipertahankan selama nama mitranya tidak diubah.
 */
function withPartnerRelations(form, item, candidates) {
    if (item && form.partnerName === (item.partner.name ?? '')) return form;
    const keep = (ids) => ids.filter((id) => candidates.some((candidate) => candidate.id === id && matchesPartner(candidate, form.partnerName)));
    return { ...form, parentIds: keep(form.parentIds), pksIds: keep(form.pksIds), iaIds: keep(form.iaIds) };
}

/**
 * Kelengkapan SIMULASI: 12 kolom template impor + berkas PDF.
 * Rumus resmi belum diketahui (K-11: requirement menyebut "kolom inti terisi ÷ 10" dan ambang 40%).
 */
function completenessOf(form, code, type, item) {
    const filled = (value) => (Array.isArray(value) ? value.length > 0 : value !== null && value !== '');
    const scopeFilled = form.scope.institutionLevel || form.scope.prodiIds.length > 0;
    const columns = [form.partnerName, form.documentNumber, form.title, form.startDate, form.noEndDate || form.endDate, form.triDharma, form.origin, form.field, form.internship, form.signatoryItDel, form.signatoryPartner];
    const count = columns.filter(filled).length + (scopeFilled ? 1 : 0) + (form.pdf ? 1 : 0);
    // Semua isian bertanda * wajib untuk Simpan (penandatangan, relasi, dan Berkas Excel tidak wajib). Draf boleh belum lengkap.
    const requiredFields = [
        ['Nama mitra', form.partnerName],
        ['Asal mitra', form.origin],
        ['Bidang mitra', form.field],
        ['Alamat mitra', form.partnerAddress],
        ['Judul dokumen', form.title],
        ['Nomor dokumen', form.documentNumber],
        ['Tanggal mulai', form.startDate],
        ['Berlaku s.d.', form.noEndDate || form.endDate],
        ['Fakultas / Prodi', scopeFilled || ''],
        ['Tri Dharma', form.triDharma],
        ['Kerjasama magang', form.internship],
    ];
    const missingFields = requiredFields.filter(([, value]) => !filled(value)).map(([label]) => label);
    const requiredOk = missingFields.length === 0;
    const signatoriesOk = filled(form.signatoryItDel) && filled(form.signatoryPartner);
    const relationMarked = (form.forwardPks && form.pksIds.length > 0) || (form.forwardIa && form.iaIds.length > 0);
    const parentMarked = form.hasParent && form.parentIds.length > 0;
    // IA wajib punya induk (BE: induk_id kosong = belum lengkap). IA lama yang langsung tertaut ke MoU tetap sah.
    const iaParentOk = type !== 'ia' || form.parentIds.length > 0 || (item?.parentType === 'mou' && Boolean(item?.parentId));
    const checks = [
        { ok: requiredOk, text: requiredOk ? 'Data wajib terisi' : `Belum diisi: ${missingFields.join(', ')}` },
        { ok: signatoriesOk, text: signatoriesOk ? 'Penandatangan terisi' : 'Penandatangan belum diisi (opsional)' },
        // Figma PKS 2001:6753: "✓ MoU induk dipilih"; MoU 2001:2229: "✓ Relasi naskah ditandai".
        ...(type === 'pks' && parentMarked ? [{ ok: true, text: 'MoU induk dipilih' }] : []),
        // Figma IA 2001:10639: "• PKS induk belum ada".
        ...(type === 'ia' ? [{ ok: iaParentOk, text: form.parentIds.length ? 'PKS induk dipilih' : iaParentOk ? 'MoU induk sudah tertaut' : 'PKS induk belum dipilih (wajib)' }] : []),
        ...(relationMarked ? [{ ok: true, text: 'Relasi naskah ditandai' }] : []),
        { ok: Boolean(form.pdf), text: form.pdf ? 'Berkas PDF diunggah' : 'Berkas PDF belum diunggah' },
    ];
    const canSave = requiredOk && Boolean(form.pdf) && iaParentOk;
    const missing = !requiredOk || !form.pdf ? `Lengkapi kolom wajib dan unggah PDF agar ${code} bisa disimpan.` : `Pilih PKS induk agar ${code} bisa disimpan. IA wajib punya naskah induk.`;
    return {
        percent: Math.round((count / 13) * 100),
        checks,
        canSave,
        note: canSave ? `Simpan untuk mencatat ${code}, atau simpan sebagai draf jika belum selesai.` : missing,
    };
}

function Card({ title, className = '', children }) {
    return (
        <section className={`rounded-control border border-border bg-surface px-[19px] pt-[17px] pb-[19px] ${className}`}>
            <h2 className="mb-3 text-[14px] font-bold text-fg">{title}</h2>
            {children}
        </section>
    );
}

/** "28 Nov 2026, 15.40" */
function formatStamp(value) {
    const time = new Intl.DateTimeFormat('id-ID', { hour: '2-digit', minute: '2-digit', hourCycle: 'h23', timeZone: 'Asia/Jakarta' }).format(new Date(value));
    return `${formatShortDate(value)}, ${time.replace(':', '.')}`;
}

/**
 * Form Catat MoU (Figma 2001:1829, dropdown 2001:2002) dan Lanjutkan Draf MoU (2001:2229, dropdown PKS 2001:2419).
 * Simpan/Simpan sebagai draf/Hapus draf = SIMULASI di sessionStorage (naskah-store), lalu kembali ke Daftar
 * dengan toast (Figma 2001:2630, 2001:2892, 2001:3155).
 */
export default function NaskahForm({ type, item, detail, draftInfo, allItems, options, relationCandidates, listHref, useApi = false }) {
    const meta = TYPE_META[type];
    const isDraft = Boolean(item);
    const [rawForm, setForm] = useState(() => initialForm(item, detail));
    const form = useMemo(() => withPartnerRelations(rawForm, item, relationCandidates), [rawForm, item, relationCandidates]);
    const [submitting, setSubmitting] = useState(false);
    const [submitError, setSubmitError] = useState('');
    // `dirty`: form sudah diubah sejak dibuka, jadi keluar lewat Batal/Kembali perlu konfirmasi (BUG-040).
    const [dirty, setDirty] = useState(false);
    const set = (patch) => {
        setForm((current) => ({ ...current, ...patch }));
        setDirty(true);
    };
    const [leaveOpen, setLeaveOpen] = useState(false);
    const guardLeave = (event) => {
        // Ctrl/Cmd/Shift/klik tengah membuka tab baru: isian tetap ada, tidak perlu konfirmasi.
        if (!dirty || submitting || event.metaKey || event.ctrlKey || event.shiftKey || event.button !== 0) return;
        event.preventDefault();
        setLeaveOpen(true);
    };
    // Konfirmasi Hapus draf (BUG-026): { busy, error }.
    const [deleteState, setDeleteState] = useState(null);
    const status = useMemo(() => completenessOf(form, meta.code, type, item), [form, meta.code, type, item]);

    // Pesan "Kolom wajib." tampil di Lanjutkan Draf; di Catat baru, isian yang kurang disebut di kartu Kelengkapan.
    const requiredError = (value) => (isDraft && (Array.isArray(value) ? value.length === 0 : value === null || value === '' || value === false) ? 'Kolom wajib.' : null);
    const scopeFilled = form.scope.institutionLevel || form.scope.prodiIds.length > 0;

    // Dialog calon duplikat (409): { asDraft, duplicates, saving, error }.
    const [duplicate, setDuplicate] = useState(null);
    // 401: tawarkan masuk kembali di tab baru agar isian form tidak hilang.
    const [sessionExpired, setSessionExpired] = useState(false);

    /**
     * Simpan lewat API. `alasan` terisi saat "Tetap Simpan" dari dialog duplikat.
     * Toast mengikuti status FINAL dari server, bukan tombol yang diklik (audit #5).
     */
    const submitToApi = async (asDraft, alasan) => {
        setSubmitting(true);
        if (alasan) setDuplicate((current) => (current ? { ...current, saving: true, error: '' } : current));
        try {
            const { data, message, meta: resMeta } = await saveNaskahToApi({ type, item, form, options, relationCandidates, asDraft, alasanTetapSimpan: alasan });
            const savedAsDraft = data.status === 'Draft';
            const downgraded = !asDraft && savedAsDraft;
            setFlash({
                kind: downgraded ? 'downgraded' : savedAsDraft ? 'draft' : isDraft && item.isDraft ? 'fromDraft' : 'saved',
                id: data.kode_dokumen,
                title: data.judul ?? form.title.trim(),
                partner: data.mitra_nama ?? form.partnerName.trim(),
                ...(downgraded
                    ? {
                          missing: (resMeta?.kolom_kurang ?? []).map((key) => KOLOM_KURANG_LABEL[key] ?? key),
                          message,
                      }
                    : {}),
            });
            window.location.assign(listHref);
        } catch (err) {
            if (!alasan && isDuplicateError(err)) {
                setDuplicate({ asDraft, duplicates: err.data.daftar_duplikat ?? [], saving: false, error: '' });
            } else if (alasan) {
                setDuplicate((current) => (current ? { ...current, saving: false, error: err.message || 'Gagal menyimpan naskah.' } : current));
            } else {
                setSubmitError(err.message || 'Gagal menyimpan naskah.');
                setSessionExpired(isSessionExpired(err));
            }
            setSubmitting(false);
        }
    };

    const submit = async (asDraft) => {
        if (submitting) return;
        setSubmitError('');
        setSessionExpired(false);

        if (useApi) {
            await submitToApi(asDraft, null);
            return;
        }

        const id = item?.id ?? nextId(allItems);
        const children = [...(form.forwardPks ? form.pksIds : []), ...(form.forwardIa ? form.iaIds : [])]
            .map((childId) => relationCandidates.find((candidate) => candidate.id === childId))
            .filter(Boolean)
            .map((candidate) => ({ id: candidate.id, type: candidate.type, title: candidate.title, period: candidate.period, isDraft: candidate.isDraft }));
        const saved = {
            id,
            type,
            documentNumber: form.documentNumber.trim() || null,
            title: form.title.trim(),
            partner: { name: form.partnerName.trim(), origin: form.origin || null, field: form.field || null, address: form.partnerAddress.trim() || null },
            startDate: form.startDate || null,
            endDate: form.noEndDate ? null : form.endDate || null,
            noEndDate: form.noEndDate,
            endDateText: form.noEndDate ? 'Tanpa batas waktu' : null,
            scope: form.scope,
            derivatives: { pks: children.filter((child) => child.type === 'pks').length, ia: children.filter((child) => child.type === 'ia').length },
            ...(type === 'pks' ? { parentId: form.hasParent ? (form.parentIds[0] ?? null) : null, parentType: 'mou' } : {}),
            ...(type === 'ia' ? (form.parentIds[0] ? { parentId: form.parentIds[0], parentType: 'pks' } : { parentId: item?.parentType === 'mou' ? item.parentId : null, parentType: item?.parentType === 'mou' ? 'mou' : null }) : {}),
            isDraft: asDraft,
            validationStatus: null,
        };
        const now = new Date().toISOString();
        const historyTitle = asDraft ? 'Disimpan sebagai draf' : isDraft && item.isDraft ? 'Disimpan dari draf, status Aktif' : 'Dicatat, status Aktif';
        saveItem(
            type,
            saved,
            {
                triDharma: form.triDharma,
                internship: form.internship,
                signatoryItDel: form.signatoryItDel.trim() || null,
                signatoryPartner: form.signatoryPartner.trim() || null,
                pdf: form.pdf,
                completeness: { percent: status.percent, checks: status.checks },
                history: [{ title: historyTitle, actor: 'Admin', at: now }, ...(detail?.history ?? [])],
                children,
            },
        );
        setFlash({ kind: asDraft ? 'draft' : isDraft && item.isDraft ? 'fromDraft' : 'saved', id, title: saved.title, partner: saved.partner.name });
        window.location.assign(listHref);
    };

    const removeDraft = async () => {
        if (submitting || deleteState?.busy) return;

        if (useApi && item?.dbId) {
            setSubmitting(true);
            setDeleteState({ busy: true, error: '' });
            try {
                await deleteNaskahFromApi(item.dbId);
                setFlash({ kind: 'deleted', id: item.id, title: item.title, partner: item.partner.name });
                window.location.assign(listHref);
            } catch (err) {
                setDeleteState({ busy: false, error: err.message || 'Gagal menghapus draf.' });
                setSubmitting(false);
            }
            return;
        }

        deleteItem(type, item.id);
        setFlash({ kind: 'deleted', id: item.id, title: item.title, partner: item.partner.name });
        window.location.assign(listHref);
    };

    return (
        <div className="font-inter">
            <nav aria-label="Breadcrumb" className="text-[11.5px] text-fg-subtle">
                <a href={listHref} onClick={guardLeave} className="font-bold text-menu-fg hover:underline">
                    {meta.code}
                </a>{' '}
                / {isDraft ? `${item.id} / Lanjutkan draf` : `Catat ${meta.code}`}
            </nav>
            <div className="mt-1 flex items-center gap-1.5">
                <BackLink href={listHref} onClick={guardLeave} label={`Kembali ke Daftar ${meta.code}`} />
                <h1 className="text-[25px] leading-[30px] font-bold text-fg">{isDraft ? `Lanjutkan Draf ${meta.code}` : `Catat ${meta.code}`}</h1>
            </div>

            {isDraft ? (
                <p className="mt-3 flex items-center gap-2 rounded-control-sm border border-border bg-surface px-3 py-2 text-[11.5px] text-fg-subtle">
                    <span className={`inline-flex h-[17px] items-center rounded-full px-2 text-[10.5px] font-bold ${STATUS_META.draft.tone}`}>Draft</span>
                    <span>
                        <b className="text-menu-fg">
                            {item.id} · {item.title || '(Judul belum diisi)'}
                        </b>{' '}
                        belum disimpan.{draftInfo ? ` Terakhir disimpan sebagai draf oleh ${draftInfo.by} ${formatStamp(draftInfo.at)}.` : ''}
                    </span>
                </p>
            ) : null}

            {submitError ? (
                <div role="alert" className="mt-3 rounded-control-sm border border-danger bg-danger-soft px-3 py-2 text-[12px] font-semibold text-danger-text">
                    {submitError}
                    {sessionExpired ? (
                        <>
                            {' '}
                            <a href="/login" target="_blank" rel="noopener noreferrer" className="font-bold text-link underline">
                                Masuk kembali (tab baru)
                            </a>
                        </>
                    ) : null}
                </div>
            ) : null}

            <form
                className="mt-5"
                onSubmit={(event) => {
                    event.preventDefault();
                    if (status.canSave) submit(false);
                }}
                noValidate
            >
                <div className="grid grid-cols-[minmax(0,1fr)_330px] items-start gap-4 max-md:grid-cols-1">
                    <Card title={`Data ${meta.code}`}>
                        <div className="grid grid-cols-2 gap-x-3.5 gap-y-[18px]">
                            <GroupField label="Jenis Dokumen" hint={`Otomatis ${meta.code} karena dicatat dari menu ${meta.code}.`} className="col-span-2">
                                <span className="inline-flex h-[18px] items-center gap-1 rounded-full bg-flow-pill-bg px-2 text-[10px] font-bold text-flow-pill-fg">
                                    <NaskahIcon name="lock" size={9} strokeWidth={2.5} /> {meta.code}
                                </span>
                            </GroupField>

                            <FormField label="Nama Mitra" required error={requiredError(form.partnerName)} className="col-span-2">
                                {(props) => <TextInput {...props} value={form.partnerName} onChange={(partnerName) => set({ partnerName })} placeholder="Nama instansi mitra" />}
                            </FormField>

                            <FormField label="Asal mitra" required error={requiredError(form.origin)} hint={options.asalMitra.map((o) => o.label).join(' · ')}>
                                {(props) => <SelectInput {...props} value={form.origin} onChange={(origin) => set({ origin, partnerAddress: isWilayahOf(form.partnerAddress, origin, options.wilayah) ? form.partnerAddress : '' })} options={options.asalMitra} placeholder="Pilih asal mitra" />}
                            </FormField>
                            <FormField label="Bidang mitra" required error={requiredError(form.field)} hint={options.bidangMitra.map((o) => o.label).join(' · ')}>
                                {(props) => <SelectInput {...props} value={form.field} onChange={(field) => set({ field })} options={options.bidangMitra} placeholder="Pilih bidang mitra" />}
                            </FormField>
                            <FormField label="Alamat mitra" required error={requiredError(form.partnerAddress)} className="col-span-2" hint="Lokal: Sumatera Utara. Nasional: provinsi. Internasional: negara.">
                                {(props) => <WilayahCombobox {...props} value={form.partnerAddress} onChange={(partnerAddress) => set({ partnerAddress })} origin={form.origin} wilayah={options.wilayah} />}
                            </FormField>

                            <FormField label="Judul Dokumen" required error={requiredError(form.title)} className="col-span-2">
                                {(props) => <TextInput {...props} value={form.title} onChange={(title) => set({ title })} placeholder="Judul sesuai naskah" />}
                            </FormField>

                            <FormField label="Nomor Dokumen" required error={requiredError(form.documentNumber)} hint="Nomor asli di naskah. Berbeda dengan ID sistem (dibuat otomatis saat disimpan)." className="col-span-2">
                                {(props) => <TextInput {...props} value={form.documentNumber} onChange={(documentNumber) => set({ documentNumber })} placeholder="mis. 090/ITDel/MoU/IX/2026" />}
                            </FormField>

                            <FormField label="Tanggal mulai" required error={requiredError(form.startDate)}>
                                {(props) => <DateInput {...props} value={form.startDate} onChange={(startDate) => set({ startDate })} />}
                            </FormField>
                            <FormField
                                label="Berlaku s.d."
                                required
                                error={!form.noEndDate && form.endDate && form.startDate && form.endDate < form.startDate ? 'Tanggal berakhir sebelum tanggal mulai.' : requiredError(form.noEndDate || form.endDate)}
                            >
                                {(props) => (
                                    <>
                                        <DateInput {...props} value={form.endDate} disabled={form.noEndDate} onChange={(endDate) => set({ endDate })} />
                                        <div className="mt-2">
                                            {/* Audit #7: tanggal berakhir kosong yang disengaja (is_tanpa_batas_waktu). */}
                                            <Checkbox checked={form.noEndDate} onChange={(noEndDate) => set({ noEndDate, endDate: noEndDate ? '' : form.endDate })}>
                                                Tanpa batas waktu
                                            </Checkbox>
                                        </div>
                                    </>
                                )}
                            </FormField>

                            <FormField label="Fakultas / Prodi" required error={requiredError(scopeFilled)} className="col-span-2">
                                {(props) => <FakultasProdiPicker {...props} value={form.scope} onChange={(scope) => set({ scope })} fakultas={options.fakultas} />}
                            </FormField>

                            <GroupField label="Tri Dharma" required error={requiredError(form.triDharma)} hint="Boleh lebih dari satu.">
                                <div className="flex flex-wrap gap-2">
                                    {TRI_DHARMA.map((option) => (
                                        <CheckChip
                                            key={option.id}
                                            checked={form.triDharma.includes(option.id)}
                                            onChange={(checked) => set({ triDharma: checked ? [...form.triDharma, option.id] : form.triDharma.filter((value) => value !== option.id) })}
                                        >
                                            {option.label}
                                        </CheckChip>
                                    ))}
                                </div>
                            </GroupField>
                            <GroupField label="Kerjasama magang" required error={isDraft && form.internship === null ? 'Kolom wajib.' : null} hint="Dipakai untuk indikator AMI.">
                                <div className="flex gap-2">
                                    <RadioChip name="magang" checked={form.internship === true} onChange={() => set({ internship: true })}>
                                        Ya
                                    </RadioChip>
                                    <RadioChip name="magang" checked={form.internship === false} onChange={() => set({ internship: false })}>
                                        Tidak
                                    </RadioChip>
                                </div>
                            </GroupField>

                            <FormField label="Penandatangan IT Del" hint="Tidak ada di Excel AMI. Isi dari naskah PDF.">
                                {(props) => <TextInput {...props} value={form.signatoryItDel} onChange={(signatoryItDel) => set({ signatoryItDel })} placeholder="Isi nama / jabatan" />}
                            </FormField>
                            <FormField label="Penandatangan Mitra" hint="Tidak ada di Excel AMI. Isi dari naskah PDF.">
                                {(props) => <TextInput {...props} value={form.signatoryPartner} onChange={(signatoryPartner) => set({ signatoryPartner })} placeholder="Isi nama / jabatan" />}
                            </FormField>

                            <GroupField label="Relasi Naskah" className="col-span-2">
                                <div className="rounded-control-sm border border-(--modul-b-chip-border) bg-(--modul-b-chip-bg) px-3 py-3">
                                    <p className="text-[10.5px] text-fg-subtle">
                                        {type === 'pks'
                                            ? 'PKS bisa berada di bawah MoU, atau berdiri sendiri (Tanpa MoU). Tandai IA yang menjadi pelaksanaannya.'
                                            : type === 'ia'
                                              ? 'IA adalah pelaksanaan dari PKS. Pilih PKS induknya; MoU terisi otomatis dari PKS tersebut.'
                                              : `${meta.code} adalah naskah payung. Tandai jika ${meta.code} ini sudah ditindaklanjuti dengan PKS atau IA.`}
                                    </p>
                                    <div className="mt-2.5 flex flex-col gap-2">
                                        {type === 'pks' ? (
                                            <div>
                                                <Checkbox checked={form.hasParent} onChange={(hasParent) => set({ hasParent, parentIds: hasParent ? form.parentIds : [] })}>
                                                    Memiliki MoU
                                                </Checkbox>
                                                {form.hasParent ? (
                                                    <RelasiNaskahPicker
                                                        type="mou"
                                                        single
                                                        partnerName={form.partnerName}
                                                        candidates={relationCandidates}
                                                        value={form.parentIds}
                                                        onChange={(parentIds) => set({ parentIds })}
                                                        hint="Hanya MoU yang sudah disimpan (bukan Draft). Kosongkan jika PKS tanpa MoU."
                                                        footer="Pilih satu MoU induk. MoU yang masih Draft belum bisa dipilih."
                                                    />
                                                ) : null}
                                            </div>
                                        ) : null}
                                        {type === 'ia' ? (
                                            <div className="grid grid-cols-2 gap-3.5">
                                                <div>
                                                    <p className="mb-1.5 text-[12px] font-bold text-menu-fg">
                                                        PKS induk
                                                        <span className="ml-1 text-danger" aria-hidden="true">
                                                            *
                                                        </span>
                                                        <span className="sr-only"> (wajib)</span>
                                                    </p>
                                                    <RelasiNaskahPicker
                                                        type="pks"
                                                        single
                                                        compact
                                                        placeholder="Pilih PKS induk"
                                                        partnerName={form.partnerName}
                                                        candidates={relationCandidates}
                                                        value={form.parentIds}
                                                        onChange={(parentIds) => set({ parentIds })}
                                                        hint={relationCandidates.some((c) => c.type === 'pks' && matchesPartner(c, form.partnerName)) ? 'Pilih satu PKS induk.' : 'Belum ada PKS dengan mitra ini.'}
                                                        emptyText="Tidak ada PKS dengan mitra ini"
                                                        footer="Catat PKS dulu. IA wajib punya PKS induk agar bisa disimpan."
                                                    />
                                                </div>
                                                <div>
                                                    <p className="mb-1.5 text-[12px] font-bold text-menu-fg">MoU (otomatis dari PKS)</p>
                                                    <p className="flex h-9 items-center rounded-[7px] border border-border bg-surface-muted px-3 text-[12.5px] text-fg-subtle">
                                                        {relationCandidates.find((c) => c.id === form.parentIds[0])?.parentId ?? (item?.parentType === 'mou' ? `${item.parentId} (langsung)` : '–')}
                                                    </p>
                                                </div>
                                            </div>
                                        ) : null}
                                        <div className={type !== 'mou' ? 'hidden' : ''}>
                                            <Checkbox checked={form.forwardPks} onChange={(forwardPks) => set({ forwardPks, pksIds: forwardPks ? form.pksIds : [] })}>
                                                Diteruskan dengan PKS
                                            </Checkbox>
                                            {form.forwardPks ? <RelasiNaskahPicker type="pks" partnerName={form.partnerName} candidates={relationCandidates} value={form.pksIds} onChange={(pksIds) => set({ pksIds })} /> : null}
                                        </div>
                                        <div className={type === 'ia' ? 'hidden' : ''}>
                                            <Checkbox checked={form.forwardIa} onChange={(forwardIa) => set({ forwardIa, iaIds: forwardIa ? form.iaIds : [] })}>
                                                Diteruskan dengan IA
                                            </Checkbox>
                                            {form.forwardIa ? <RelasiNaskahPicker type="ia" partnerName={form.partnerName} candidates={relationCandidates} value={form.iaIds} onChange={(iaIds) => set({ iaIds })} /> : null}
                                        </div>
                                    </div>
                                </div>
                            </GroupField>
                        </div>
                    </Card>

                    <aside className="flex flex-col gap-4">
                        <Card title={`Berkas ${meta.code}`}>
                            <div className="flex flex-col gap-4">
                                <FileDropzone
                                    label="Berkas PDF"
                                    required
                                    accept="application/pdf,.pdf"
                                    extensions={['pdf']}
                                    maxMb={25}
                                    badge="PDF"
                                    emptyTitle="Tarik PDF ke sini"
                                    tone={isDraft ? 'warning' : 'muted'}
                                    value={form.pdf}
                                    onChange={(pdf) => set({ pdf })}
                                />
                                <FileDropzone
                                    label="Berkas Excel (opsional)"
                                    accept=".xlsx,application/vnd.openxmlformats-officedocument.spreadsheetml.sheet"
                                    extensions={['xlsx']}
                                    maxMb={10}
                                    badge="XLSX"
                                    emptyTitle="Tarik Excel ke sini"
                                    value={form.excel}
                                    onChange={(excel) => set({ excel })}
                                />
                            </div>
                        </Card>
                        <CompletenessCard percent={status.percent} checks={status.checks} note={status.note} />
                    </aside>
                </div>

                <div className="mt-5 flex items-center justify-between gap-3">
                    <div>
                        {isDraft ? (
                            <button type="button" onClick={() => setDeleteState({ busy: false, error: '' })} className="inline-flex h-[34px] items-center gap-2 rounded-[7px] border border-border bg-surface px-3.5 text-[12px] font-bold text-danger-text hover:bg-danger-soft focus-visible:outline-2 focus-visible:outline-link">
                                <Icon name="trash" size={12} /> Hapus draf
                            </button>
                        ) : null}
                    </div>
                    <div className="flex gap-2">
                        <a href={listHref} onClick={guardLeave} className="inline-flex h-[34px] items-center rounded-[7px] border border-border bg-surface px-4 text-[12px] font-bold text-menu-fg hover:bg-surface-muted focus-visible:outline-2 focus-visible:outline-link">
                            Batal
                        </a>
                        <button type="button" disabled={submitting} onClick={() => submit(true)} className="h-[34px] rounded-[7px] border border-border bg-surface px-4 text-[12px] font-bold text-menu-fg hover:bg-surface-muted focus-visible:outline-2 focus-visible:outline-link disabled:opacity-60">
                            {submitting ? 'Menyimpan…' : 'Simpan sebagai draf'}
                        </button>
                        <button
                            type="submit"
                            disabled={!status.canSave || submitting}
                            title={status.canSave ? undefined : status.note}
                            className="h-[34px] rounded-[7px] border border-primary bg-primary px-5 text-[12px] font-bold text-on-primary hover:brightness-110 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-link disabled:cursor-not-allowed disabled:border-border disabled:bg-surface-muted disabled:text-(--modul-b-disabled-fg) disabled:hover:brightness-100"
                        >
                            {submitting ? 'Menyimpan…' : 'Simpan'}
                        </button>
                    </div>
                </div>
            </form>

            {duplicate ? (
                <NaskahDuplicateDialog
                    code={meta.code}
                    duplicates={duplicate.duplicates}
                    detailBase={listHref}
                    saving={duplicate.saving}
                    error={duplicate.error}
                    onCancel={() => setDuplicate(null)}
                    onConfirm={(alasan) => submitToApi(duplicate.asDraft, alasan)}
                />
            ) : null}

            {leaveOpen ? (
                <NaskahConfirmDialog
                    title="Buang isian?"
                    confirmLabel="Buang dan keluar"
                    cancelLabel="Lanjut mengisi"
                    danger
                    onCancel={() => setLeaveOpen(false)}
                    onConfirm={() => window.location.assign(listHref)}
                >
                    <p>Isian yang belum disimpan akan hilang. Pilih “Simpan sebagai draf” bila ingin melanjutkannya nanti.</p>
                </NaskahConfirmDialog>
            ) : null}

            {deleteState && item ? (
                <DeleteDraftDialog
                    item={item}
                    code={meta.code}
                    busy={deleteState.busy}
                    error={deleteState.error}
                    onCancel={() => setDeleteState(null)}
                    onConfirm={removeDraft}
                />
            ) : null}
        </div>
    );
}
