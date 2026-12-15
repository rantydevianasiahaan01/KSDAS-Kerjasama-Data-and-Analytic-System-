import { Fragment, useId, useRef, useState } from 'react';
import { FloatingFocusManager, FloatingOverlay, FloatingPortal, useDismiss, useFloating, useInteractions, useRole } from '@floating-ui/react';
import BackLink from '../shared/BackLink';
import { useToast } from '../../ui/Toast';
import NaskahIcon from '../shared/NaskahIcon';
import { nextId, saveItem, setFlash } from '../lib/naskah-store';
import { batalImporToApi, eksekusiImporToApi, pratinjauImporToApi } from '../../../lib/modul-b-api';
import { formatShortDate, TYPE_META } from '../lib/naskah-utils';

const MB = 1048576;

/** Baris anomali = punya masalah selain `level: 'warning'` (Figma IA 2001:11847: "_" pada nomor opsional tetap Valid). */
const isAnomaly = (row) => row.issues.some((issue) => issue.level !== 'warning');
const STEPS = ['Unggah template', 'Preview & Validasi', 'Konfirmasi Impor'];

function Stepper({ current }) {
    return (
        <ol className="mt-3 flex items-center gap-5 text-[12px]">
            {STEPS.map((label, index) => {
                const step = index + 1;
                const done = step < current;
                const active = step === current;
                return (
                    <li key={label} aria-current={active ? 'step' : undefined} className={`flex items-center gap-2 ${active ? 'font-bold text-fg' : done ? 'font-bold text-success' : 'text-fg-subtle'}`}>
                        <span
                            className={`inline-flex size-[21px] items-center justify-center rounded-full text-[10.5px] font-bold ${
                                active ? 'bg-fg text-surface' : done ? 'bg-success text-surface' : 'bg-surface-muted text-fg-subtle'
                            }`}
                        >
                            {done ? <NaskahIcon name="check" size={11} strokeWidth={3} /> : step}
                        </span>
                        {label}
                    </li>
                );
            })}
        </ol>
    );
}

function Card({ title, aside, className = '', children }) {
    return (
        <section className={`rounded-control border border-border bg-surface px-[19px] pt-[17px] pb-[19px] ${className}`}>
            <div className="mb-3 flex items-center justify-between gap-3">
                <h2 className="text-[14px] font-bold text-fg">{title}</h2>
                {aside}
            </div>
            {children}
        </section>
    );
}

function TypeLockPill({ code }) {
    return (
        <span className="inline-flex h-[20px] items-center gap-1 rounded-full bg-flow-pill-bg px-2.5 text-[10.5px] text-flow-pill-fg">
            <NaskahIcon name="lock" size={9} strokeWidth={2.5} /> Jenis: {code}
        </span>
    );
}

const pill = (tone) =>
    ({
        required: 'bg-badge-inactive-bg text-danger',
        optional: 'bg-(--modul-b-nonaktif-bg) text-(--modul-b-nonaktif-fg)',
        kind: 'bg-flow-pill-bg text-flow-pill-fg',
    })[tone];

function TemplateCard({ code, template, onDownload }) {
    return (
        <Card title={`Template ${code}`} aside={<span className="text-[11px] text-fg-subtle">{template.columns.length} kolom</span>}>
            <div className="flex items-center gap-2.5 rounded-control-sm border border-badge-active-bg bg-(--modul-b-row-new-bg) px-2.5 py-2">
                <span className="inline-flex h-[24px] w-[32px] items-center justify-center rounded-[4px] bg-success text-[9px] font-bold text-surface">XLSX</span>
                <span className="min-w-0 flex-1">
                    <span className="block text-[12px] font-bold text-menu-fg">{template.fileName}</span>
                    <span className="block text-[10.5px] text-fg-subtle">{template.note}</span>
                </span>
                <button type="button" onClick={onDownload} className="inline-flex h-[30px] items-center gap-1.5 rounded-[7px] border border-border bg-surface px-3 text-[12px] font-bold text-menu-fg hover:bg-surface-muted focus-visible:outline-2 focus-visible:outline-link">
                    <NaskahIcon name="download" size={12} /> Unduh
                </button>
            </div>
            <ol className="mt-2">
                {template.columns.map((column, index) => (
                    <li key={column.label} className="flex items-center justify-between gap-2 border-b border-divider py-2 text-[12px] text-menu-fg last:border-b-0">
                        <span>
                            {index + 1}. {column.label}
                        </span>
                        <span className="flex gap-1">
                            {column.kind ? <span className={`rounded-full px-2 py-px text-[10px] font-bold ${pill('kind')}`}>{column.kind}</span> : null}
                            <span className={`rounded-full px-2 py-px text-[10px] font-bold ${pill(column.required ? 'required' : 'optional')}`}>{column.required ? 'Wajib' : 'Opsional'}</span>
                        </span>
                    </li>
                ))}
            </ol>
            {template.notes?.map((note) => (
                <p key={note} className="mt-2 text-[10.5px] leading-[14px] text-fg-subtle">
                    {note}
                </p>
            ))}
        </Card>
    );
}

/** Langkah 1 (Figma 2001:3438 kosong, 2001:3593 file terpilih). */
function UploadCard({ code, file, rowsCount, columnsCount, useApi, rejected, onFile, onClear }) {
    const inputId = useId();
    const inputRef = useRef(null);
    const [dragging, setDragging] = useState(false);
    const [error, setError] = useState('');

    const take = (picked) => {
        if (!picked) return;
        const ext = picked.name.split('.').pop()?.toLowerCase();
        if (!['xlsx', 'xls', 'csv'].includes(ext)) return setError('Jenis berkas harus .xlsx, .xls, atau .csv.');
        if (picked.size > 10 * MB) return setError('Ukuran berkas maks. 10 MB.');
        setError('');
        onFile({ name: picked.name, sizeBytes: picked.size, rawFile: picked });
    };

    return (
        <Card title="Unggah file Excel" aside={<TypeLockPill code={code} />}>
            {file ? (
                <>
                    <div className="flex items-center gap-2.5 rounded-control-sm border border-badge-active-bg bg-(--modul-b-row-new-bg) px-3 py-2.5">
                        <span className="inline-flex h-[24px] w-[32px] items-center justify-center rounded-[4px] bg-success text-[9px] font-bold text-surface">XLSX</span>
                        <span className="min-w-0 flex-1">
                            <span className="block truncate text-[12px] font-bold text-menu-fg">{file.name}</span>
                            <span className="block text-[10.5px] text-fg-subtle">
                                {Math.max(1, Math.round(file.sizeBytes / 1024))} KB{useApi ? ` · akan diimpor sebagai ${code}` : ` · ${rowsCount} baris terbaca · jenis ${code} · kolom cocok dengan template`}
                            </span>
                        </span>
                        <NaskahIcon name="check" size={13} strokeWidth={2.5} className="text-success" />
                        <button type="button" aria-label="Hapus file" onClick={onClear} className="inline-flex size-6 items-center justify-center rounded-[6px] text-fg-subtle hover:bg-surface-muted focus-visible:outline-2 focus-visible:outline-link">
                            <NaskahIcon name="x" size={12} />
                        </button>
                    </div>
                    {rejected ? (
                        <p role="alert" className="mt-2.5 rounded-[6px] border border-danger bg-danger-soft px-3 py-2 text-[12px] font-semibold text-danger-text">
                            {rejected}
                        </p>
                    ) : null}
                    <p className="mt-2.5 text-[10.5px] text-fg-subtle">
                        {useApi ? 'File siap diperiksa.' : 'File berhasil dibaca.'} Klik <b>Lanjut ke Preview</b> untuk memeriksa tiap baris.
                    </p>
                    {useApi ? null : <p className="mt-1 text-[10.5px] text-(--modul-b-warning-fg)">Simulasi Fase 1: isi file belum dibaca; preview memakai {rowsCount} baris contoh dari desain.</p>}
                </>
            ) : (
                <>
                    <div
                        onDragOver={(event) => {
                            event.preventDefault();
                            setDragging(true);
                        }}
                        onDragLeave={() => setDragging(false)}
                        onDrop={(event) => {
                            event.preventDefault();
                            setDragging(false);
                            take(event.dataTransfer.files?.[0]);
                        }}
                        className={`flex flex-col items-center rounded-control-sm border border-dashed px-4 py-9 text-center ${dragging ? 'border-link bg-surface-muted' : 'border-border bg-surface-muted/40'}`}
                    >
                        <NaskahIcon name="upload" size={20} className="text-menu-fg" />
                        <p className="mt-2 text-[12.5px] font-bold text-menu-fg">Tarik file Excel ke sini</p>
                        <p className="mt-0.5 text-[10.5px] text-fg-subtle">Format .xlsx / .csv · maks. 10 MB · hanya data {code} · pakai template {columnsCount} kolom</p>
                        <input id={inputId} ref={inputRef} type="file" accept=".xlsx,.xls,.csv" className="sr-only" onChange={(event) => take(event.target.files?.[0])} />
                        <button type="button" onClick={() => inputRef.current?.click()} className="mt-3 h-[30px] rounded-[7px] bg-primary px-4 text-[12px] font-bold text-on-primary hover:brightness-110 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-link">
                            Pilih file
                        </button>
                    </div>
                    {error ? (
                        <p role="alert" className="mt-2 text-[10.5px] text-danger">
                            {error}
                        </p>
                    ) : null}
                    <p className="mt-2.5 text-[10.5px] text-fg-subtle">
                        Semua baris di file ini akan dicatat sebagai <b>{code}</b>. Untuk jenis lain, gunakan tombol Impor Excel di menu jenis tersebut.
                    </p>
                </>
            )}
        </Card>
    );
}

const range = (row) => `${row.startDate ? formatShortDate(row.startDate) : '—'} – ${row.endDate ? formatShortDate(row.endDate) : (row.endDateText ?? '—')}`;

function scopeText(row, fakultas) {
    if (row.scope.institutionLevel) return { main: 'Institusi', sub: 'semua prodi' };
    const codes = fakultas.filter((fak) => row.scope.fakultasIds.includes(fak.id)).map((fak) => fak.code);
    const prodi = row.scope.prodiIds.map((id) => id.toUpperCase()); // Figma: "S1-TB, S1-MR"
    return { main: codes.join(', ') || '—', sub: prodi.join(', ') };
}

/** Sel bermasalah diberi latar merah muda (Figma 2001:3709). */
function Flagged({ bad, children }) {
    return bad ? <span className="rounded-[4px] bg-badge-inactive-bg px-1 font-bold text-danger">{children}</span> : children;
}

/** Langkah 2 (Figma 2001:3709). */
function Preview({ type, code, file, rows, options, expanded, onToggle }) {
    const [tab, setTab] = useState('semua');
    const valid = rows.filter((row) => !isAnomaly(row));
    const anomalies = rows.filter(isAnomaly);
    const shown = tab === 'valid' ? valid : tab === 'anomali' ? anomalies : rows;
    const label = (key) => options[key];
    const tiles = [
        { label: 'File', value: file.name, className: 'bg-surface', valueClass: 'text-[12.5px] font-bold text-menu-fg truncate' },
        { label: 'Jumlah baris', value: rows.length, className: 'bg-surface', valueClass: 'text-[17px] font-bold text-menu-fg' },
        { label: 'Valid', value: valid.length, className: 'bg-(--modul-b-row-new-bg) border-badge-active-bg', valueClass: 'text-[17px] font-bold text-success' },
        { label: 'Anomali', value: anomalies.length, className: 'bg-(--modul-b-anomaly-bg) border-badge-inactive-bg', valueClass: 'text-[17px] font-bold text-danger' },
    ];
    const tabs = [
        { key: 'semua', label: `Semua ${rows.length}`, tone: 'bg-(--modul-b-chip-bg) text-(--modul-b-chip-fg)' },
        { key: 'valid', label: `Valid ${valid.length}`, tone: 'bg-badge-active-bg text-badge-active-fg' },
        { key: 'anomali', label: `Anomali ${anomalies.length}`, tone: 'bg-badge-inactive-bg text-danger' },
    ];

    return (
        <section className="rounded-control border border-border bg-surface px-[19px] pt-[17px] pb-[11px]">
            <dl className="grid grid-cols-[1.6fr_1fr_1fr_1fr_0.8fr] gap-2.5 max-sm:grid-cols-2">
                {tiles.map((tile) => (
                    <div key={tile.label} className={`min-w-0 rounded-control-sm border border-border px-3 py-2.5 ${tile.className}`}>
                        <dt className="text-[10.5px] text-fg-subtle">{tile.label}</dt>
                        <dd className={`mt-1 ${tile.valueClass}`}>{tile.value}</dd>
                    </div>
                ))}
                <div className="rounded-control-sm border border-border px-3 py-2.5">
                    <dt className="text-[10.5px] text-fg-subtle">Jenis</dt>
                    <dd className="mt-1.5">
                        <span className="rounded-full bg-flow-pill-bg px-2 py-0.5 text-[10px] font-bold text-flow-pill-fg">{code}</span>
                    </dd>
                </div>
            </dl>

            <div role="tablist" aria-label="Saring baris" className="mt-4 flex gap-1.5">
                {tabs.map((item) => (
                    <button
                        key={item.key}
                        type="button"
                        role="tab"
                        aria-selected={tab === item.key}
                        onClick={() => setTab(item.key)}
                        className={`inline-flex h-[23px] items-center rounded-full border px-[11px] text-[11px] focus-visible:outline-2 focus-visible:outline-link ${item.tone} ${tab === item.key ? 'border-(--modul-b-chip-fg)' : 'border-transparent'}`}
                    >
                        {item.label}
                    </button>
                ))}
            </div>
            <div className="mt-3 flex items-baseline justify-between">
                <h2 className="text-[14px] font-bold text-fg">Preview baris</h2>
                <p className="text-[11px] text-fg-subtle">Nomor baris = kolom No. di Excel AMI · status awal setelah impor: Draft</p>
            </div>

            <div className="mt-2 overflow-x-auto">
                <table className="w-full min-w-[720px] table-fixed border-collapse text-[12px]">
                    <caption className="sr-only">Preview baris impor</caption>
                    <colgroup>
                        <col style={{ width: '5%' }} />
                        <col style={{ width: '25%' }} />
                        <col style={{ width: '14%' }} />
                        <col style={{ width: '16%' }} />
                        <col style={{ width: '14%' }} />
                        <col style={{ width: '13%' }} />
                        <col style={{ width: '8%' }} />
                        <col style={{ width: '5%' }} />
                    </colgroup>
                    <thead>
                        <tr className="h-[30px] border-b border-divider text-left text-[11px] text-fg-subtle">
                            {['Baris', 'Judul & mitra', 'Nomor dokumen', 'Berlaku', 'Fakultas / Prodi', type !== 'mou' ? 'Induk' : 'Bidang · Asal', 'Cek', ''].map((header, index) => (
                                <th key={header || index} scope="col" className="px-2 font-normal">
                                    {header || <span className="sr-only">Detail</span>}
                                </th>
                            ))}
                        </tr>
                    </thead>
                    <tbody>
                        {shown.map((row) => {
                            const bad = (field) => row.issues.some((issue) => issue.field === field && issue.level !== 'warning');
                            const isOpen = expanded === row.row;
                            const scope = scopeText(row, options.fakultas);
                            const detailId = `impor-detail-${row.row}`;
                            return (
                                <Fragment key={row.row}>
                                    <tr className={`border-b border-divider align-top ${isAnomaly(row) ? 'bg-(--modul-b-anomaly-bg)' : ''}`}>
                                        <td className="px-2 py-3 text-menu-fg">{row.row}</td>
                                        <td className="px-2 py-3">
                                            <span className="block font-bold text-fg">
                                                <Flagged bad={bad('title')}>{row.title ?? '(kosong)'}</Flagged>
                                            </span>
                                            <span className="mt-0.5 block text-[11px] text-fg-subtle">{row.partner.name}</span>
                                            {row.issues.map((issue) => (
                                                <span key={issue.message} className={`mt-1 block text-[11px] ${issue.level === 'warning' ? 'text-(--modul-b-warning-fg)' : 'text-danger'}`}>
                                                    ⚠ {issue.message}
                                                </span>
                                            ))}
                                        </td>
                                        <td className="px-2 py-3 text-menu-fg">
                                            <Flagged bad={bad('documentNumber')}>{row.documentNumber ?? '(kosong)'}</Flagged>
                                        </td>
                                        <td className="px-2 py-3 text-menu-fg">
                                            {bad('validity') ? (
                                                <>
                                                    {row.startDate ? `${formatShortDate(row.startDate)} – ` : null}
                                                    <Flagged bad>{row.endDateText ? <>&ldquo;{row.endDateText}&rdquo;</> : '(kosong)'}</Flagged>
                                                    {!row.startDate && !row.endDateText ? ' – —' : null}
                                                </>
                                            ) : (
                                                range(row)
                                            )}
                                        </td>
                                        <td className="px-2 py-3">
                                            <span className="block font-bold text-menu-fg">{scope.main}</span>
                                            <span className="block text-[11px] text-fg-subtle">{scope.sub}</span>
                                        </td>
                                        <td className="px-2 py-3 text-menu-fg">
                                            {type !== 'mou' ? (
                                                <Flagged bad={bad('parent')}>{row.parentId ?? '—'}</Flagged>
                                            ) : (
                                                `${label('bidangMitra').find((o) => o.id === row.partner.field)?.label ?? '—'} · ${label('asalMitra').find((o) => o.id === row.partner.origin)?.label ?? '—'}`
                                            )}
                                        </td>
                                        <td className="px-2 py-3 font-bold">{isAnomaly(row) ? <span className="text-danger">⚠ Anomali</span> : <span className="text-success">✓ Valid</span>}</td>
                                        <td className="px-2 py-3 text-right">
                                            <button type="button" aria-expanded={isOpen} aria-controls={detailId} onClick={() => onToggle(isOpen ? null : row.row)} className="text-[11.5px] font-bold whitespace-nowrap text-link hover:underline focus-visible:outline-2 focus-visible:outline-link">
                                                {isOpen ? 'Tutup ▴' : 'Detail ▾'}
                                            </button>
                                        </td>
                                    </tr>
                                    {isOpen ? (
                                        <tr id={detailId} className={`border-b border-divider ${isAnomaly(row) ? 'bg-(--modul-b-anomaly-bg)' : ''}`}>
                                            <td />
                                            <td colSpan={7} className="px-2 pb-3">
                                                <dl className="grid grid-cols-4 gap-x-4 gap-y-2 max-sm:grid-cols-2 rounded-control-sm border border-border bg-surface px-3.5 py-3 text-[11.5px]">
                                                    {[
                                                        ['Nama mitra', row.partner.name],
                                                        ['Nomor dokumen', row.documentNumber ?? '(kosong)', bad('documentNumber')],
                                                        ['Judul dokumen', row.title ?? '(kosong)', bad('title')],
                                                        ['Tanggal mulai', row.startDate ? formatShortDate(row.startDate) : row.startDateText ? `"${row.startDateText}"` : '(kosong)', bad('validity') && !row.startDate],
                                                        ['Berlaku s.d.', row.endDate ? formatShortDate(row.endDate) : row.endDateText ? `"${row.endDateText}"` : '—', bad('validity')],
                                                        ['Tri Dharma', row.triDharma.length ? row.triDharma.map((key) => key[0].toUpperCase() + key.slice(1)).join(', ') : '—'],
                                                        ['Fakultas / Prodi', row.scope.institutionLevel ? 'Tingkat institusi' : `${scope.main} · ${scope.sub}`],
                                                        ['Asal mitra', label('asalMitra').find((o) => o.id === row.partner.origin)?.label ?? '—'],
                                                        ['Bidang mitra', label('bidangMitra').find((o) => o.id === row.partner.field)?.label ?? '—'],
                                                        ['Kerjasama magang', row.internship == null ? '—' : row.internship ? 'Ya' : 'Tidak'],
                                                        ['Penandatangan IT Del', '—'],
                                                        ['Penandatangan mitra', '—'],
                                                        ...(type !== 'mou' ? [['ID naskah induk', row.parentId ?? '—', bad('parent')]] : []),
                                                    ].map(([name, value, isBad]) => (
                                                        <div key={name}>
                                                            <dt className="text-[10.5px] text-fg-subtle">{name}</dt>
                                                            <dd className="text-menu-fg">
                                                                <Flagged bad={isBad}>{value}</Flagged>
                                                            </dd>
                                                        </div>
                                                    ))}
                                                </dl>
                                                {isAnomaly(row) ? (
                                                    <p className="mt-2 text-[10.5px] text-fg-subtle">
                                                        Perbaiki di Excel lalu <b>Ganti file</b>, atau impor sebagai Draft &ldquo;Belum lengkap&rdquo; dan lengkapi lewat Lanjutkan Draf.
                                                    </p>
                                                ) : null}
                                            </td>
                                        </tr>
                                    ) : null}
                                </Fragment>
                            );
                        })}
                    </tbody>
                </table>
            </div>
        </section>
    );
}

/** Langkah 3: modal konfirmasi (Figma 2001:3950). */
function ConfirmModal({ code, file, total, validCount, choice, onChoice, onCancel, onConfirm }) {
    const titleId = useId();
    const {
        refs: { setFloating },
        context,
    } = useFloating({ open: true, onOpenChange: (open) => !open && onCancel() });
    const { getFloatingProps } = useInteractions([useDismiss(context, { outsidePress: false }), useRole(context, { role: 'dialog' })]);
    const anomalyCount = total - validCount;
    const options = [
        { key: 'all', title: `Impor semua (${total} baris)`, text: `${validCount} baris valid masuk sebagai Draft. ${anomalyCount} baris anomali masuk sebagai Draft dengan label Belum lengkap.` },
        { key: 'valid', title: `Impor yang valid saja (${validCount} baris)`, text: `${anomalyCount} baris anomali dilewati. Perbaiki di Excel dan impor lagi nanti.` },
    ];
    const count = choice === 'all' ? total : validCount;

    return (
        <FloatingPortal>
            <FloatingOverlay lockScroll className="z-50 grid place-items-center bg-(--modul-b-overlay-modal) p-6">
                <FloatingFocusManager context={context}>
                    <div ref={setFloating} aria-labelledby={titleId} {...getFloatingProps()} className="w-[400px] max-w-full rounded-[9px] bg-surface px-5 py-[18px] font-inter shadow-(--modul-b-shadow-modal)">
                        <h2 id={titleId} className="text-[16px] font-bold text-fg">
                            Impor {code} dari {file.name}?
                        </h2>
                        <p className="mt-1 text-[11.5px] text-fg-subtle">Pilih baris mana yang masuk ke Daftar {code}.</p>
                        <div role="radiogroup" aria-label="Pilihan impor" className="mt-3 flex flex-col gap-2">
                            {options.map((option) => (
                                <label key={option.key} className={`flex cursor-pointer gap-2.5 rounded-control-sm border px-3 py-2.5 has-[:focus-visible]:outline-2 has-[:focus-visible]:outline-link ${choice === option.key ? 'border-fg' : 'border-border'}`}>
                                    <input type="radio" name="pilihan-impor" checked={choice === option.key} onChange={() => onChoice(option.key)} className="sr-only" />
                                    <span aria-hidden="true" className={`mt-0.5 inline-flex size-[14px] shrink-0 items-center justify-center rounded-full border ${choice === option.key ? 'border-fg' : 'border-fg-subtle'}`}>
                                        {choice === option.key ? <span className="size-[6px] rounded-full bg-fg" /> : null}
                                    </span>
                                    <span>
                                        <span className="block text-[12px] font-bold text-menu-fg">{option.title}</span>
                                        <span className="block text-[11px] text-fg-subtle">{option.text}</span>
                                    </span>
                                </label>
                            ))}
                        </div>
                        <dl className="mt-3 divide-y divide-divider rounded-control-sm border border-border text-[11.5px]">
                            {[
                                ['File', <b key="f">{file.name}</b>],
                                ['Jenis', <b key="j">{code}</b>],
                                ['Status awal', <span key="s" className="rounded-full bg-(--modul-b-draft-bg) px-2 py-px text-[10.5px] font-bold text-(--modul-b-draft-fg)">Draft</span>],
                                ['Berkas PDF', <b key="p">Belum ada, diunggah per naskah</b>],
                            ].map(([name, value]) => (
                                <div key={name} className="flex items-center justify-between px-3 py-2">
                                    <dt className="text-fg-subtle">{name}</dt>
                                    <dd className="text-menu-fg">{value}</dd>
                                </div>
                            ))}
                        </dl>
                        <div className="mt-4 flex justify-end gap-2">
                            <button type="button" onClick={onCancel} className="h-[34px] rounded-[7px] border border-border bg-surface px-4 text-[12px] font-bold text-menu-fg hover:bg-surface-muted focus-visible:outline-2 focus-visible:outline-link">
                                Batal
                            </button>
                            <button type="button" onClick={onConfirm} className="h-[34px] rounded-[7px] bg-primary px-4 text-[12px] font-bold text-on-primary hover:brightness-110 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-link">
                                Ya, impor {count} baris
                            </button>
                        </div>
                    </div>
                </FloatingFocusManager>
            </FloatingOverlay>
        </FloatingPortal>
    );
}

/** Kolom tabel pratinjau yang dimaksud sebuah alasan dari server, untuk menandai selnya. */
function issueField(message) {
    const text = message.toLowerCase();
    if (text.includes('duplikat')) return 'duplicate';
    if (text.includes('induk')) return 'parent';
    if (text.includes('nomor dokumen')) return 'documentNumber';
    if (text.includes('judul')) return 'title';
    if (/tgl_|tanggal/.test(text)) return 'validity';
    return 'other';
}

/** Tanggal dari sel Excel: nomor seri Excel dan dd/mm/yyyy diubah ke yyyy-mm-dd; teks lain dibiarkan apa adanya. */
function cellDate(value) {
    if (value === null || value === undefined || value === '') return null;
    const text = String(value).trim();
    if (/^\d+(\.\d+)?$/.test(text) && Number(text) > 20000) return new Date(Math.floor(Number(text) - 25569) * 86400000).toISOString().slice(0, 10);
    const local = /^(\d{2})[/-](\d{2})[/-](\d{4})$/.exec(text);
    return local ? `${local[3]}-${local[2]}-${local[1]}` : text;
}

const isIsoDate = (value) => /^\d{4}-\d{2}-\d{2}$/.test(value ?? '');

function mapBarisFromApi(baris) {
    const raw = baris.data_asli ?? {};
    const listed = Array.isArray(baris.alasan) ? baris.alasan : [];
    // Hitungan Valid/Anomali mengikuti `hasil` dari API, walau `alasan` kosong.
    const reasons = baris.hasil === 'Anomali' && !listed.length ? ['Ditandai anomali oleh sistem impor.'] : listed;
    const originRaw = (raw.asal_mitra ?? raw.asal ?? '').toString().toLowerCase();
    const origin = originRaw.includes('inter') ? 'internasional' : originRaw.includes('lokal') ? 'lokal' : originRaw.includes('nasional') ? 'nasional' : null;
    const start = cellDate(raw.tgl_mulai ?? raw.tanggal_mulai);
    const end = cellDate(raw.tgl_berakhir ?? raw.tanggal_berakhir);
    const fieldRaw = (raw.bidang_mitra ?? raw.bidang ?? '').toString().toLowerCase();

    return {
        row: baris.nomor_baris_excel,
        documentNumber: raw.nomor_dokumen ?? raw.nomor ?? raw.no_dokumen ?? null,
        title: raw.judul ?? raw.judul_kerjasama ?? raw.judul_naskah ?? null,
        partner: {
            name: raw.mitra ?? raw.nama_mitra ?? raw.mitra_nama ?? '',
            origin,
            field: fieldRaw || null,
        },
        // Hanya tanggal sungguhan yang diformat; teks seperti "TA 2526" ditampilkan apa adanya.
        startDate: isIsoDate(start) ? start : null,
        startDateText: isIsoDate(start) ? null : start,
        endDate: isIsoDate(end) ? end : null,
        endDateText: isIsoDate(end) ? formatShortDate(end) : end,
        scope: {
            institutionLevel: (raw.tingkat ?? '').toString().toLowerCase() === 'institusi',
            fakultasIds: [],
            prodiIds: [],
        },
        parentId: raw.induk_nomor ?? raw.nomor_induk ?? raw.induk_id ?? null,
        triDharma: [],
        internship: ['1', 'true', 'ya', 'yes'].includes((raw.is_magang ?? raw.magang ?? '').toString().toLowerCase()),
        // `message` yang ditampilkan di tabel; sebelumnya tidak diisi sehingga hanya ⚠ yang tampil (BUG-045).
        issues: [...new Set(reasons.map(String))].map((message) => ({
            field: issueField(message),
            message,
            level: baris.hasil === 'Anomali' ? 'error' : 'warning',
        })),
    };
}

/** Unduh template .xlsx dengan nama yang sama seperti di kartu Template (BUG-032). Berkasnya di public/templates. */
function downloadTemplate(fileName) {
    const a = document.createElement('a');
    a.href = `/templates/${fileName}`;
    a.download = fileName;
    a.click();
}

/**
 * Impor Excel/CSV naskah (terhubung ke POST /api/modul-b/impor/pratinjau & /eksekusi bila useApi = true).
 */
export default function NaskahImportPage({ type, template, sampleRows, allItems, options, listHref, useApi = false }) {
    const toast = useToast();
    const meta = TYPE_META[type];
    const [step, setStep] = useState(1);
    const [file, setFile] = useState(null);
    const [batchId, setBatchId] = useState(null);
    const [apiRows, setApiRows] = useState([]);
    const [busy, setBusy] = useState(false);
    // Alasan file ditolak server di langkah 1, mis. template jenis lain (BUG-034).
    const [rejected, setRejected] = useState('');
    const pickFile = (next) => {
        setRejected('');
        setFile(next);
    };
    const [expanded, setExpanded] = useState(null);
    const [confirm, setConfirm] = useState(null);

    const activeRows = useApi ? apiRows : sampleRows;
    const validRows = activeRows.filter((row) => !isAnomaly(row));

    const proceedToPreview = async () => {
        if (!file || busy) return;
        if (!useApi || !file.rawFile) {
            setStep(2);
            return;
        }
        setRejected('');
        setBusy(true);
        try {
            const batch = await pratinjauImporToApi(type, file.rawFile);
            const mapped = (batch.baris ?? []).map(mapBarisFromApi);
            setBatchId(batch.id);
            setApiRows(mapped);
            const firstAnomaly = mapped.find(isAnomaly);
            setExpanded(firstAnomaly?.row ?? null);
            setStep(2);
        } catch (err) {
            setRejected(err.message || 'Gagal memproses pratinjau file.');
        } finally {
            setBusy(false);
        }
    };

    const runImport = async () => {
        if (busy) return;
        if (useApi && batchId) {
            setBusy(true);
            try {
                const mode = confirm === 'all' ? 'Semua' : 'Valid saja';
                const executed = await eksekusiImporToApi(batchId, mode);
                const importedIds = (executed.baris ?? []).filter((b) => b.naskah_id).map((b) => `DOC-${String(b.naskah_id).padStart(2, '0')}`);
                setFlash({
                    kind: 'imported',
                    ids: importedIds,
                    file: file.name,
                    valid: executed.jumlah_valid ?? validRows.length,
                    anomaly: confirm === 'all' ? (executed.jumlah_anomali ?? 0) : 0,
                });
                window.location.assign(listHref);
            } catch (err) {
                toast.show(err.message || 'Gagal mengeksekusi impor.');
                setBusy(false);
                setConfirm(null);
            }
            return;
        }

        // Data mock: impor selalu memakai baris contoh yang sama. Baris yang sudah ada di daftar
        // (nomor, judul, dan nama mitra sama) dilewati agar impor ulang tidak menggandakan naskah.
        const picked = confirm === 'all' ? sampleRows : validRows;
        const alreadyIn = (row) => allItems.some((item) => (item.documentNumber ?? '') === (row.documentNumber ?? '') && (item.title ?? '') === (row.title ?? '') && item.partner?.name === row.partner?.name);
        const rows = picked.filter((row) => !alreadyIn(row));
        const skipped = picked.length - rows.length;
        if (!rows.length) {
            toast.show(`Semua ${picked.length} baris di ${file.name} sudah ada di Daftar ${meta.code}. Tidak ada data baru yang diimpor.`);
            setConfirm(null);
            return;
        }
        const taken = [...allItems];
        const ids = rows.map((row) => {
            const preferred = `Doc-${row.row}`;
            const id = taken.some((item) => item.id === preferred) ? nextId(taken) : preferred;
            const item = {
                id,
                type,
                documentNumber: row.documentNumber,
                title: row.title ?? '',
                partner: row.partner,
                startDate: row.startDate,
                endDate: row.endDate,
                scope: row.scope,
                derivatives: { pks: 0, ia: 0 },
                ...(type !== 'mou' ? { parentId: row.parentId ?? null, parentType: row.parentId ? (row.parentType ?? 'mou') : null } : {}),
                isDraft: true,
                validationStatus: null,
                flags: isAnomaly(row) ? ['belum-lengkap'] : ['perlu-pdf'],
            };
            taken.push(item);
            saveItem(type, item, {
                triDharma: row.triDharma,
                internship: row.internship,
                signatoryItDel: null,
                signatoryPartner: null,
                pdf: null,
                completeness: null,
                history: [{ title: `Diimpor dari ${file.name} (baris ${row.row})`, actor: 'Admin', at: new Date().toISOString() }],
                children: [],
            });
            return id;
        });
        setFlash({ kind: 'imported', ids, file: file.name, valid: rows.filter((row) => !isAnomaly(row)).length, anomaly: rows.filter(isAnomaly).length, skipped });
        window.location.assign(listHref);
    };

    return (
        <div className="font-inter">
            <nav aria-label="Breadcrumb" className="text-[11.5px] text-fg-subtle">
                <a href={listHref} className="font-bold text-menu-fg hover:underline">
                    {meta.code}
                </a>{' '}
                / Impor Excel
            </nav>
            <div className="mt-1 flex items-center gap-1.5">
                <BackLink href={listHref} label={`Kembali ke Daftar ${meta.code}`} />
                <h1 className="text-[25px] leading-[30px] font-bold text-fg">Impor Excel {meta.code}</h1>
            </div>
            <Stepper current={confirm ? 3 : step} />

            {step === 1 ? (
                <>
                    <div className="mt-5 grid grid-cols-[minmax(0,1fr)_400px] items-start gap-4 max-lg:grid-cols-1">
                        <UploadCard code={meta.code} file={file} rowsCount={activeRows.length || sampleRows.length} columnsCount={template.columns.length} useApi={useApi} rejected={rejected} onFile={pickFile} onClear={() => pickFile(null)} />
                        <TemplateCard code={meta.code} template={template} onDownload={() => downloadTemplate(template.fileName)} />
                    </div>
                    <div className="mt-5 flex justify-end gap-2">
                        <a href={listHref} className="inline-flex h-[34px] items-center rounded-[7px] border border-border bg-surface px-4 text-[12px] font-bold text-menu-fg hover:bg-surface-muted focus-visible:outline-2 focus-visible:outline-link">
                            Batal
                        </a>
                        <button
                            type="button"
                            disabled={!file || busy}
                            onClick={proceedToPreview}
                            className="h-[34px] rounded-[7px] border border-primary bg-primary px-4 text-[12px] font-bold text-on-primary hover:brightness-110 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-link disabled:cursor-not-allowed disabled:border-border disabled:bg-surface-muted disabled:text-(--modul-b-disabled-fg)"
                        >
                            {busy ? 'Membaca file…' : 'Lanjut ke Preview'}
                        </button>
                    </div>
                </>
            ) : (
                <>
                    <div className="mt-5">
                        <Preview type={type} code={meta.code} file={file} rows={activeRows} options={options} expanded={expanded} onToggle={setExpanded} />
                    </div>
                    <div className="mt-5 flex items-center justify-between gap-2">
                        <button
                            type="button"
                            onClick={() => {
                                if (useApi && batchId) {
                                    batalImporToApi(batchId).catch(() => {});
                                    setBatchId(null);
                                    setApiRows([]);
                                }
                                pickFile(null);
                                setStep(1);
                            }}
                            className="h-[34px] rounded-[7px] border border-border bg-surface px-4 text-[12px] font-bold text-menu-fg hover:bg-surface-muted focus-visible:outline-2 focus-visible:outline-link"
                        >
                            Ganti file
                        </button>
                        <div className="flex gap-2">
                            <a href={listHref} className="inline-flex h-[34px] items-center rounded-[7px] border border-border bg-surface px-4 text-[12px] font-bold text-menu-fg hover:bg-surface-muted focus-visible:outline-2 focus-visible:outline-link">
                                Batal
                            </a>
                            <button type="button" disabled={validRows.length === 0 || busy} onClick={() => setConfirm('valid')} className="h-[34px] rounded-[7px] border border-border bg-surface px-4 text-[12px] font-bold text-menu-fg hover:bg-surface-muted focus-visible:outline-2 focus-visible:outline-link disabled:opacity-50">
                                Impor yang valid saja ({validRows.length})
                            </button>
                            <button type="button" disabled={activeRows.length === 0 || busy} onClick={() => setConfirm('all')} className="h-[34px] rounded-[7px] bg-primary px-4 text-[12px] font-bold text-on-primary hover:brightness-110 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-link disabled:opacity-50">
                                Impor semua ({activeRows.length})
                            </button>
                        </div>
                    </div>
                </>
            )}

            {confirm ? (
                <ConfirmModal code={meta.code} file={file} total={activeRows.length} validCount={validRows.length} choice={confirm} onChoice={setConfirm} onCancel={() => setConfirm(null)} onConfirm={runImport} />
            ) : null}
        </div>
    );
}
