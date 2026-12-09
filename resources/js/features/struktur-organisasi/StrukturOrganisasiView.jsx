import { useMemo, useState } from 'react';
import UiIcon from '../../components/icons/UiIcon';
import Button from '../../components/ui/Button';
import Dialog from '../../components/ui/Dialog';
import { Field } from '../../components/ui/FormControls';
import Listbox from '../../components/ui/Listbox';
import { useToast } from '../../components/ui/Toast';
import { levelMeta, LEVELS, matchNode, nodeLabel, periodLabel } from './levels';
import OrgChart, { OrgLegend } from './OrgChart';
import { BuatPeriodeDialog, EditNodeDialog, TambahNodeDialog } from './OrgDialogs';
import { useOrgStructure } from './useOrgStructure';

function csrfToken() {
    return document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') ?? '';
}

async function postOrgJson(url, method, body) {
    const res = await fetch(url, {
        method,
        credentials: 'same-origin',
        headers: {
            Accept: 'application/json',
            'Content-Type': 'application/json',
            'X-CSRF-TOKEN': csrfToken(),
            'X-Requested-With': 'XMLHttpRequest',
        },
        body: JSON.stringify(body),
    });
    const json = await res.json().catch(() => ({}));
    if (!res.ok) throw new Error(json.message || 'Gagal menyimpan perubahan struktur.');
    return json;
}

const toolbarButton =
    'flex h-10 w-full items-center gap-2 rounded-control-sm border border-border-input bg-surface px-3 text-left text-[12.5px] text-fg hover:bg-surface-muted focus-visible:outline-2 focus-visible:outline-offset-1 focus-visible:outline-link';

function StatusTag({ status }) {
    return status === 'aktif' ? (
        <span className="rounded-full bg-badge-active-bg px-2 py-0.5 text-[10px] font-bold text-badge-active-fg">Aktif</span>
    ) : (
        <span className="rounded-full bg-surface-muted px-2 py-0.5 text-[10px] font-semibold text-fg-subtle">Arsip</span>
    );
}

/**
 * Bagan Struktur Organisasi (admin.pdf hlm. 2–8).
 * `canManage` (admin): tombol Edit, "+ Tambah Unit / Jabatan", dan "+ Buat periode baru".
 * User melihat bagan yang sama tanpa fitur kelola.
 */
export default function StrukturOrganisasiView({
    periods: initialPeriods,
    signatories: initialSignatories = [],
    positions = [],
    faculties = [],
    canManage,
    actor,
}) {
    const toast = useToast();
    const { periods, period, setPeriodId, updateNode, addNode, removeNode, createPeriod } = useOrgStructure(initialPeriods, canManage ? actor : null);
    const [signatories, setSignatories] = useState(initialSignatories);
    const [sigDialog, setSigDialog] = useState(null); // { mode: 'create'|'edit', item?: any }
    const [prodiDialog, setProdiDialog] = useState(false);
    const [sigForm, setSigForm] = useState({ position_id: positions[0]?.id ?? '', officer_name: '', start_date: new Date().toISOString().slice(0, 10), end_date: '' });
    const [prodiForm, setProdiForm] = useState({ faculty_id: faculties[0]?.id ?? '', name: '', abbreviation: '' });
    const [query, setQuery] = useState('');
    const [levelFilter, setLevelFilter] = useState('all');
    const [compact, setCompact] = useState(false);
    const [toggledFaculties, setToggledFaculties] = useState(() => new Set());
    const [dialog, setDialog] = useState(null); // { type: 'edit', level, node } | { type: 'tambah' } | { type: 'periode' }

    const editable = canManage && period.status === 'aktif';
    const periodText = periodLabel(period);
    const q = query.trim().toLowerCase();

    const searchResults = useMemo(() => {
        const results = new Map();
        if (!q) return results;
        for (const level of LEVELS) for (const node of period.levels[level]) results.set(node.id, matchNode(node, q));
        return results;
    }, [period, q]);
    const matchCount = [...searchResults.values()].filter((result) => result.match).length;

    const searchState = (level, node) => {
        const result = searchResults.get(node.id);
        return { active: Boolean(q), match: Boolean(result?.match), programIds: result?.programIds };
    };

    // Mode penuh: prodi terbuka kecuali ditutup; mode ringkas: tertutup kecuali dibuka. Prodi yang cocok dengan pencarian selalu terbuka.
    const isProgramsOpen = (node, search) => (search.programIds?.size ? true : compact ? toggledFaculties.has(node.id) : !toggledFaculties.has(node.id));
    const toggleFaculty = (id) =>
        setToggledFaculties((current) => {
            const next = new Set(current);
            if (!next.delete(id)) next.add(id);
            return next;
        });

    const setMode = (nextCompact) => {
        setCompact(nextCompact);
        setToggledFaculties(new Set());
    };

    const closeDialog = () => setDialog(null);
    const activeLevel = levelFilter === 'all' ? null : levelFilter;

    const periodOptions = periods.map((item) => ({ value: item.id, label: periodLabel(item), status: item.status }));
    const levelOptions = [{ value: 'all', label: 'Semua Tingkat' }, ...LEVELS.map((level) => ({ value: level, label: levelMeta[level].label, count: period.levels[level].length }))];

    return (
        <>
            <div className="mt-2 flex flex-wrap items-start justify-between gap-4">
                <div className="min-w-0">
                    <h1 className="text-[24px] leading-8 font-extrabold text-fg">Bagan Struktur Organisasi</h1>
                    <p className="mt-0.5 text-[12.5px] text-fg-subtle">Susunan pimpinan, unit terkait kerja sama, fakultas, dan program studi Institut Teknologi Del.</p>
                </div>
                <div className="flex flex-wrap items-center gap-2.5">
                    <span className="inline-flex h-10 items-center gap-2 rounded-full border border-border bg-surface px-3.5 text-[11.5px] font-semibold text-fg">
                        <span aria-hidden="true" className="size-2 rounded-full bg-primary" />
                        {canManage ? 'Mode Admin · Kelola' : 'Mode Lihat'}
                    </span>
                    {canManage ? (
                        <Button onClick={() => setDialog({ type: 'tambah' })} disabled={!editable} title={editable ? undefined : 'Periode arsip hanya bisa dilihat'} size="sm">
                            + Tambah Unit / Jabatan
                        </Button>
                    ) : null}
                </div>
            </div>

            <div className="mt-4 grid grid-cols-1 gap-2.5 md:grid-cols-2 xl:grid-cols-[minmax(0,1fr)_220px_210px_auto]">
                <label className="relative block md:col-span-2 xl:col-span-1">
                    <span className="sr-only">Cari pejabat, jabatan, atau unit</span>
                    <UiIcon name="search" size={15} className="pointer-events-none absolute top-1/2 left-3 -translate-y-1/2 text-fg-subtle" />
                    <input
                        type="search"
                        value={query}
                        onChange={(event) => setQuery(event.target.value)}
                        placeholder="Cari nama pejabat, jabatan, atau unit..."
                        className="h-10 w-full rounded-control-sm border border-border-input bg-surface pr-24 pl-9 text-[12.5px] text-fg-ink placeholder:text-fg-subtle focus:border-primary focus:ring-2 focus:ring-link/25 focus:outline-none"
                    />
                    {q ? <span className="absolute top-1/2 right-3 -translate-y-1/2 rounded-full bg-surface-selected px-2 py-0.5 text-[10.5px] font-semibold text-fg">{matchCount} hasil</span> : null}
                </label>

                <Listbox
                    ariaLabel="Pilih periode"
                    value={period.id}
                    onChange={setPeriodId}
                    options={periodOptions}
                    triggerClassName={toolbarButton}
                    renderValue={() => (
                        <span className="font-bold">
                            Periode: {periodText} ({period.status === 'aktif' ? 'Aktif' : 'Arsip'})
                        </span>
                    )}
                    renderOption={(option, { selected }) => (
                        <>
                            <span className="flex w-4 shrink-0 justify-center">{selected ? <UiIcon name="check" size={14} /> : null}</span>
                            <span className="flex-1">{option.label}</span>
                            <StatusTag status={option.status} />
                        </>
                    )}
                    footer={
                        canManage
                            ? (close) => (
                                  <button
                                      type="button"
                                      onClick={() => {
                                          close();
                                          setDialog({ type: 'periode' });
                                      }}
                                      className="flex h-9 w-full items-center rounded-[6px] bg-surface-selected px-3 text-[12.5px] font-bold text-link hover:brightness-95 focus-visible:outline-2 focus-visible:outline-link"
                                  >
                                      + Buat periode baru
                                  </button>
                              )
                            : null
                    }
                />

                <Listbox
                    ariaLabel="Pilih tingkat struktur"
                    value={levelFilter}
                    onChange={setLevelFilter}
                    options={levelOptions}
                    triggerClassName={`${toolbarButton} ${activeLevel ? 'border-primary font-bold' : ''}`}
                    renderValue={(selected) => `Tingkat: ${selected.label}`}
                    renderOption={(option, { selected }) => (
                        <>
                            {option.value === 'all' ? (
                                <UiIcon name="grid" size={13} className="text-fg-subtle" />
                            ) : (
                                <span aria-hidden="true" className={`size-3.5 shrink-0 rounded-[3px] ${levelMeta[option.value].swatch}`} />
                            )}
                            <span className="flex-1">{option.label}</span>
                            {selected ? <UiIcon name="check" size={14} /> : <span className="text-[11px] text-fg-subtle">{option.count ?? ''}</span>}
                        </>
                    )}
                />

                <button
                    type="button"
                    onClick={() => setMode(!compact)}
                    aria-pressed={compact}
                    className={`flex h-10 items-center justify-center gap-2 rounded-control-sm border px-4 text-[12.5px] font-bold whitespace-nowrap focus-visible:outline-2 focus-visible:outline-offset-1 focus-visible:outline-link ${
                        compact ? 'border-link bg-surface-selected text-fg' : 'border-border-input bg-surface text-fg hover:bg-surface-muted'
                    }`}
                >
                    {compact ? (
                        <>
                            <UiIcon name="chevronsDownUp" size={15} /> Mode Ringkas
                        </>
                    ) : (
                        <>
                            Ciutkan Semua <UiIcon name="chevronUp" size={15} />
                        </>
                    )}
                </button>
            </div>

            <section aria-label={`Bagan periode ${periodText}`} className="mt-4 rounded-card border border-border-soft bg-surface p-4 sm:p-6">
                {activeLevel ? (
                    <div className="mb-5 flex flex-wrap items-center justify-between gap-3 rounded-tile border border-border-soft bg-bg/60 px-4 py-2.5">
                        <p className="flex items-center gap-2.5 text-[12.5px] text-fg-body">
                            <span aria-hidden="true" className={`size-3.5 rounded-[3px] ${levelMeta[activeLevel].swatch}`} />
                            <span>
                                Menampilkan tingkat <strong className="text-fg">{levelMeta[activeLevel].label}</strong> ({period.levels[activeLevel].length} {levelMeta[activeLevel].noun} · Periode{' '}
                                {periodText})
                            </span>
                        </p>
                        <button
                            type="button"
                            onClick={() => setLevelFilter('all')}
                            className="rounded-control-sm border border-border-input bg-surface px-3 py-1.5 text-[11.5px] font-bold text-fg hover:bg-surface-muted focus-visible:outline-2 focus-visible:outline-link"
                        >
                            Tampilkan semua
                        </button>
                    </div>
                ) : (
                    <p className="mx-auto mb-5 w-fit rounded-full border border-border-soft bg-bg px-4 py-1 text-[11.5px] font-bold text-fg">
                        Periode {period.status === 'aktif' ? 'Aktif' : 'Arsip'}: {periodText}
                        {compact ? ' · Mode Ringkas' : ''}
                    </p>
                )}

                {period.status === 'arsip' ? (
                    <p className="mb-4 flex items-center gap-2 rounded-control-sm bg-warning-soft px-3 py-2 text-[11.5px] text-fg-body">
                        <UiIcon name="info" size={14} className="text-warning-icon" />
                        Anda melihat arsip periode {periodText}. Data arsip hanya bisa dilihat.
                    </p>
                ) : null}
                {q && matchCount === 0 ? (
                    <p role="status" className="mb-4 rounded-control-sm bg-surface-muted px-3 py-2 text-[11.5px] text-fg-body">
                        Tidak ada pejabat, jabatan, atau unit yang cocok dengan &ldquo;{query.trim()}&rdquo;.
                    </p>
                ) : null}

                {/* Padding dalam agar cincin sorotan kartu tepi tidak terpotong oleh area gulir. */}
                <div className="-m-1 overflow-x-auto p-1">
                    <div className="min-w-[820px]">
                        <OrgChart
                            levels={period.levels}
                            periodText={periodText}
                            levelFilter={activeLevel}
                            compact={compact}
                            searchState={searchState}
                            isProgramsOpen={isProgramsOpen}
                            onTogglePrograms={toggleFaculty}
                            onEdit={editable ? (level, node) => setDialog({ type: 'edit', level, node }) : null}
                        />
                    </div>
                </div>

                <div className="mt-6">
                    <OrgLegend compact={compact} onExpand={() => setMode(false)} />
                </div>
            </section>

            {dialog?.type === 'edit' ? (
                <EditNodeDialog
                    level={dialog.level}
                    node={dialog.node}
                    period={periodText}
                    onClose={closeDialog}
                    onSave={async (patch) => {
                        updateNode(dialog.level, dialog.node.id, patch);
                        if (dialog.node.dbId) {
                            try {
                                const res = await postOrgJson(`/admin/struktur-organisasi/units/${dialog.node.dbId}`, 'PUT', {
                                    officer_name: patch.name ?? patch.dean ?? null,
                                    subtitle: patch.subtitle ?? patch.field ?? null,
                                    description: patch.duties ?? null,
                                });
                                if (res.data?.signatories) setSignatories(res.data.signatories);
                            } catch (err) {
                                toast.show(err.message);
                            }
                        }
                        toast.show(`${nodeLabel(dialog.level, { ...dialog.node, ...patch })} diperbarui.`);
                        closeDialog();
                    }}
                    onDelete={() => {
                        removeNode(dialog.level, dialog.node.id);
                        toast.show(`${nodeLabel(dialog.level, dialog.node)} dihapus dari bagan.`);
                        closeDialog();
                    }}
                />
            ) : null}
            {dialog?.type === 'tambah' ? (
                <TambahNodeDialog
                    period={periodText}
                    onClose={closeDialog}
                    onAdd={(level, node) => {
                        addNode(level, node);
                        toast.show(`${nodeLabel(level, node)} ditambahkan ke tingkat ${levelMeta[level].label}.`);
                        closeDialog();
                    }}
                />
            ) : null}
            {dialog?.type === 'periode' ? (
                <BuatPeriodeDialog
                    periods={periods}
                    onClose={closeDialog}
                    onCreate={(input) => {
                        createPeriod(input);
                        toast.show(`Periode ${input.start}–${input.end} dibuat${input.makeActive ? ' dan diaktifkan' : ''}.`);
                        closeDialog();
                    }}
                />
            ) : null}

            <section className="mt-6 rounded-card border border-border-soft bg-surface p-5">
                <div className="flex flex-wrap items-center justify-between gap-3 border-b border-divider pb-3">
                    <div>
                        <h2 className="text-[16px] font-bold text-fg">Riwayat Pejabat Penandatangan</h2>
                        <p className="text-[12px] text-fg-subtle">Catatan pejabat penandatangan dokumen kerja sama per jabatan dan periode masa tugas.</p>
                    </div>
                    {canManage ? (
                        <div className="flex flex-wrap gap-2">
                            {faculties.length > 0 ? (
                                <Button size="sm" variant="outline" onClick={() => setProdiDialog(true)}>
                                    + Tambah Prodi Manual
                                </Button>
                            ) : null}
                            {positions.length > 0 ? (
                                <Button
                                    size="sm"
                                    onClick={() => {
                                        setSigForm({ position_id: positions[0]?.id ?? '', officer_name: '', start_date: new Date().toISOString().slice(0, 10), end_date: '' });
                                        setSigDialog({ mode: 'create' });
                                    }}
                                >
                                    + Tambah Riwayat Pejabat
                                </Button>
                            ) : null}
                        </div>
                    ) : null}
                </div>

                <div className="mt-3 overflow-x-auto">
                    <table className="w-full min-w-[640px] border-collapse text-left text-[12.5px]">
                        <thead>
                            <tr className="border-b border-divider text-[11.5px] font-bold text-fg-subtle">
                                <th className="py-2.5 pr-4">Jabatan</th>
                                <th className="py-2.5 pr-4">Unit Organisasi</th>
                                <th className="py-2.5 pr-4">Nama Pejabat</th>
                                <th className="py-2.5 pr-4">Periode</th>
                                <th className="py-2.5 pr-4">Status</th>
                                {canManage ? <th className="py-2.5 text-right">Aksi</th> : null}
                            </tr>
                        </thead>
                        <tbody>
                            {signatories.map((item) => (
                                <tr key={item.id} className="border-b border-divider/70 last:border-b-0">
                                    <td className="py-2.5 pr-4 font-semibold text-fg">{item.positionName}</td>
                                    <td className="py-2.5 pr-4 text-fg-muted">{item.unitName}</td>
                                    <td className="py-2.5 pr-4 text-fg">{item.officerName}</td>
                                    <td className="py-2.5 pr-4 tabular-nums text-fg-subtle">
                                        {item.startDate} — {item.endDate ?? 'Sekarang'}
                                    </td>
                                    <td className="py-2.5 pr-4">
                                        <span className={`inline-flex rounded-full px-2.5 py-0.5 text-[10.5px] font-bold ${item.isActive ? 'bg-badge-active-bg text-badge-active-fg' : 'bg-surface-muted text-fg-subtle'}`}>
                                            {item.isActive ? 'Menjabat' : 'Selesai'}
                                        </span>
                                    </td>
                                    {canManage ? (
                                        <td className="py-2.5 text-right">
                                            <Button
                                                size="sm"
                                                variant="ghost"
                                                onClick={() => {
                                                    setSigForm({
                                                        position_id: item.positionId,
                                                        officer_name: item.officerName,
                                                        start_date: item.startDate,
                                                        end_date: item.endDate ?? '',
                                                    });
                                                    setSigDialog({ mode: 'edit', item });
                                                }}
                                            >
                                                Edit
                                            </Button>
                                        </td>
                                    ) : null}
                                </tr>
                            ))}
                            {signatories.length === 0 ? (
                                <tr>
                                    <td colSpan={canManage ? 6 : 5} className="py-6 text-center text-fg-subtle">
                                        Belum ada riwayat pejabat penandatangan.
                                    </td>
                                </tr>
                            ) : null}
                        </tbody>
                    </table>
                </div>
            </section>

            {sigDialog ? (
                <Dialog
                    open
                    onClose={() => setSigDialog(null)}
                    title={sigDialog.mode === 'create' ? 'Tambah Riwayat Pejabat' : 'Edit Riwayat Pejabat'}
                    width={480}
                    actions={
                        <>
                            <Button variant="ghost" size="sm" onClick={() => setSigDialog(null)}>
                                Batal
                            </Button>
                            <Button
                                size="sm"
                                onClick={async () => {
                                    try {
                                        const payload = {
                                            ...sigForm,
                                            end_date: sigForm.end_date || null,
                                        };
                                        const res = sigDialog.mode === 'create'
                                            ? await postOrgJson('/admin/struktur-organisasi/signatories', 'POST', payload)
                                            : await postOrgJson(`/admin/struktur-organisasi/signatories/${sigDialog.item.id}`, 'PUT', payload);
                                        if (res.data?.signatories) setSignatories(res.data.signatories);
                                        toast.show('Riwayat pejabat penandatangan disimpan.');
                                        setSigDialog(null);
                                    } catch (err) {
                                        toast.show(err.message);
                                    }
                                }}
                            >
                                Simpan
                            </Button>
                        </>
                    }
                >
                    <div className="flex flex-col gap-3">
                        {sigDialog.mode === 'create' ? (
                            <Field label="Jabatan" required>
                                <select
                                    value={sigForm.position_id}
                                    onChange={(e) => setSigForm((f) => ({ ...f, position_id: Number(e.target.value) }))}
                                    className="h-10 w-full rounded-control-sm border border-border-input bg-surface px-3 text-[13px] text-fg"
                                >
                                    {positions.map((p) => (
                                        <option key={p.id} value={p.id}>
                                            {p.name} ({p.unitName})
                                        </option>
                                    ))}
                                </select>
                            </Field>
                        ) : null}
                        <Field label="Nama Pejabat" required>
                            <input
                                type="text"
                                value={sigForm.officer_name}
                                onChange={(e) => setSigForm((f) => ({ ...f, officer_name: e.target.value }))}
                                className="h-10 w-full rounded-control-sm border border-border-input bg-surface px-3 text-[13px] text-fg"
                            />
                        </Field>
                        <div className="grid gap-3 sm:grid-cols-2">
                            <Field label="Tanggal Mulai" required>
                                <input
                                    type="date"
                                    value={sigForm.start_date}
                                    onChange={(e) => setSigForm((f) => ({ ...f, start_date: e.target.value }))}
                                    className="h-10 w-full rounded-control-sm border border-border-input bg-surface px-3 text-[13px] text-fg"
                                />
                            </Field>
                            <Field label="Tanggal Selesai (opsional)">
                                <input
                                    type="date"
                                    value={sigForm.end_date}
                                    onChange={(e) => setSigForm((f) => ({ ...f, end_date: e.target.value }))}
                                    className="h-10 w-full rounded-control-sm border border-border-input bg-surface px-3 text-[13px] text-fg"
                                />
                            </Field>
                        </div>
                    </div>
                </Dialog>
            ) : null}

            {prodiDialog ? (
                <Dialog
                    open
                    onClose={() => setProdiDialog(false)}
                    title="Tambah Program Studi Manual"
                    width={460}
                    actions={
                        <>
                            <Button variant="ghost" size="sm" onClick={() => setProdiDialog(false)}>
                                Batal
                            </Button>
                            <Button
                                size="sm"
                                onClick={async () => {
                                    try {
                                        await postOrgJson('/admin/study-programs', 'POST', prodiForm);
                                        toast.show(`Program studi ${prodiForm.name} ditambahkan.`);
                                        setProdiDialog(false);
                                        window.location.reload();
                                    } catch (err) {
                                        toast.show(err.message);
                                    }
                                }}
                            >
                                Simpan Prodi
                            </Button>
                        </>
                    }
                >
                    <div className="flex flex-col gap-3">
                        <Field label="Fakultas" required>
                            <select
                                value={prodiForm.faculty_id}
                                onChange={(e) => setProdiForm((f) => ({ ...f, faculty_id: Number(e.target.value) }))}
                                className="h-10 w-full rounded-control-sm border border-border-input bg-surface px-3 text-[13px] text-fg"
                            >
                                {faculties.map((fac) => (
                                    <option key={fac.id} value={fac.id}>
                                        {fac.name} ({fac.abbreviation || '-'})
                                    </option>
                                ))}
                            </select>
                        </Field>
                        <Field label="Nama Program Studi" required>
                            <input
                                type="text"
                                value={prodiForm.name}
                                onChange={(e) => setProdiForm((f) => ({ ...f, name: e.target.value }))}
                                placeholder="Contoh: S1 Informatika"
                                className="h-10 w-full rounded-control-sm border border-border-input bg-surface px-3 text-[13px] text-fg"
                            />
                        </Field>
                        <Field label="Singkatan Prodi" required>
                            <input
                                type="text"
                                value={prodiForm.abbreviation}
                                onChange={(e) => setProdiForm((f) => ({ ...f, abbreviation: e.target.value }))}
                                placeholder="Contoh: IF"
                                className="h-10 w-full rounded-control-sm border border-border-input bg-surface px-3 text-[13px] text-fg"
                            />
                        </Field>
                    </div>
                </Dialog>
            ) : null}
        </>
    );
}
