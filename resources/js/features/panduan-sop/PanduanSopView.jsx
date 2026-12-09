import { Fragment, useEffect, useMemo, useRef, useState } from 'react';
import UiIcon from '../../components/icons/UiIcon';
import Button from '../../components/ui/Button';
import Dialog from '../../components/ui/Dialog';
import { Field } from '../../components/ui/FormControls';
import { useToast } from '../../components/ui/Toast';
import { useLocalStorage } from '../../hooks/useLocalStorage';
import { buildCsv, buildPdf, downloadBlob } from '../../lib/download';

function csrfToken() {
    return document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') ?? '';
}

async function guideRequest(url, method, body = null) {
    const isForm = body instanceof FormData;
    const headers = {
        Accept: 'application/json',
        'X-CSRF-TOKEN': csrfToken(),
        'X-Requested-With': 'XMLHttpRequest',
    };
    if (!isForm && body !== null) headers['Content-Type'] = 'application/json';

    const res = await fetch(url, {
        method,
        credentials: 'same-origin',
        headers,
        body: body === null ? null : isForm ? body : JSON.stringify(body),
    });
    const json = await res.json().catch(() => ({}));
    if (!res.ok) throw new Error(json.message || 'Gagal memproses panduan.');
    return json;
}

/* ---------- Teks ---------- */

const INLINE = /(\*\*[^*]+\*\*|\*[^*]+\*|[\w.+-]+@[\w-]+\.[\w.]+)/g;

/** **tebal**, *miring*, dan alamat email → tautan mailto. */
function Rich({ text }) {
    return text.split(INLINE).map((part, index) => {
        if (part.startsWith('**')) return <strong key={index}>{part.slice(2, -2)}</strong>;
        if (part.startsWith('*') && part.endsWith('*') && part.length > 2) return <em key={index}>{part.slice(1, -1)}</em>;
        if (part.includes('@')) {
            return (
                <a key={index} href={`mailto:${part}`} className="underline decoration-dotted underline-offset-2 hover:decoration-solid">
                    {part}
                </a>
            );
        }
        return <Fragment key={index}>{part}</Fragment>;
    });
}

/** Teks polos sebuah baris isi (untuk pencarian & PDF). */
function plain(line) {
    if (typeof line === 'string') return line.replace(/\*/g, '');
    if (line.grid) return line.grid.map((cell) => `${cell.title} ${cell.caption}`).join('; ');
    if (line.formula) return [line.formula.expr, ...line.formula.notes].join(' — ').replace(/\*/g, '');
    return (line.bullet ?? line.success ?? line.danger ?? '').replace(/\*/g, '');
}

function BodyLine({ line }) {
    if (typeof line === 'string')
        return (
            <p>
                <Rich text={line} />
            </p>
        );
    if (line.bullet)
        return (
            <p className="pl-3 -indent-3">
                • <Rich text={line.bullet} />
            </p>
        );
    if (line.success)
        return (
            <p className="font-medium text-success">
                ✓ <Rich text={line.success} />
            </p>
        );
    if (line.danger)
        return (
            <p className="font-medium text-danger-text">
                • <Rich text={line.danger} />
            </p>
        );
    if (line.grid) {
        return (
            <div className="mt-1.5 grid gap-x-4 gap-y-2.5 rounded-control-sm border border-border-soft bg-bg/60 p-3 sm:grid-cols-3">
                {line.grid.map((cell) => (
                    <div key={cell.title}>
                        <p className="text-[11.5px] font-bold text-fg">{cell.title}</p>
                        <p className="text-[10.5px] text-fg-subtle">{cell.caption}</p>
                    </div>
                ))}
            </div>
        );
    }
    return (
        <div className="mt-1.5 rounded-control-sm border border-success/40 bg-badge-valid-bg px-4 py-3 text-badge-valid-fg">
            <p className="text-[12.5px] font-bold">{line.formula.expr}</p>
            <p className="mt-2 text-[11px]">
                {line.formula.notes.map((note, index) => (
                    <Fragment key={note}>
                        {index > 0 ? ' ' : '• '}
                        <Rich text={note} />
                    </Fragment>
                ))}
            </p>
        </div>
    );
}

const matches = (query, ...parts) => !query || parts.flat().some((part) => (typeof part === 'string' ? part : plain(part)).toLowerCase().includes(query));

/* ---------- Kerangka panel ---------- */

const iconTones = { info: 'bg-link text-on-primary', success: 'bg-success text-on-primary', warning: 'bg-warning-icon-bg text-warning-icon' };

function PanelHeader({ icon, tone = 'info', title, subtitle, outline = false }) {
    return (
        <div className="flex items-start gap-3 border-b border-divider pb-3.5">
            <span aria-hidden="true" className={`flex size-9 shrink-0 items-center justify-center rounded-[8px] ${outline ? 'text-link' : iconTones[tone]}`}>
                <UiIcon name={icon} size={outline ? 24 : 20} strokeWidth={2.2} />
            </span>
            <div className="min-w-0">
                <h2 className="text-[15px] leading-5 font-bold text-fg">{title}</h2>
                <p className="text-[11.5px] text-fg-subtle">{subtitle}</p>
            </div>
        </div>
    );
}

const panel = 'rounded-tile border border-border-soft bg-surface p-5';
const templateTones = { navy: 'bg-org-1', blue: 'bg-org-2', sky: 'bg-org-3', green: 'bg-success' };

function SidePanel({ section, query, onDownloadTemplate }) {
    const items = section.items.filter((item) => matches(query, item.title ?? '', item.caption ?? '', item.body ?? []));
    if (!items.length && query) return null;

    return (
        <section className={panel} aria-label={section.title}>
            <PanelHeader icon={section.icon} tone={section.kind === 'tips' ? 'warning' : section.iconTone} title={section.title} subtitle={section.subtitle} outline={section.kind !== 'tips'} />

            {section.kind === 'templates' ? (
                <ul className="mt-4 flex flex-col gap-2.5">
                    {items.map((item) => (
                        <li key={item.code} className={`flex items-center gap-3 rounded-control-sm border px-3 py-2.5 ${item.tone === 'green' ? 'border-success/40' : 'border-border-soft'}`}>
                            <span aria-hidden="true" className={`flex size-10 shrink-0 items-center justify-center rounded-[7px] text-[11px] font-bold text-on-primary ${templateTones[item.tone]}`}>
                                {item.code}
                            </span>
                            <span className="min-w-0 flex-1">
                                <span className="block text-[12.5px] font-bold text-fg">{item.title}</span>
                                <span className="block text-[11px] text-fg-subtle">{item.caption}</span>
                            </span>
                            <Button variant="accent" size="xs" onClick={() => onDownloadTemplate(item)} className="shrink-0" aria-label={`Unduh ${item.title}`}>
                                Unduh <UiIcon name="download" size={13} />
                            </Button>
                        </li>
                    ))}
                </ul>
            ) : (
                <dl className="mt-4 flex flex-col gap-3">
                    {items.map((item) => (
                        <div key={item.title} className={section.kind === 'faq' ? 'rounded-control-sm border border-border-soft bg-bg/50 px-3.5 py-3' : ''}>
                            <dt className="text-[12.5px] font-bold text-fg">{item.title}</dt>
                            <dd className="mt-1 flex flex-col gap-0.5 text-[11.5px] leading-[17px] text-fg-body">
                                {item.body.map((line, index) => (
                                    <BodyLine key={index} line={line} />
                                ))}
                            </dd>
                        </div>
                    ))}
                </dl>
            )}

            {section.footnote ? <p className="mt-3 text-[10.5px] text-fg-subtle italic">{section.footnote}</p> : null}
            {section.contact && !query ? (
                <div className="mt-4 rounded-control-sm bg-surface-selected/60 px-4 py-3 text-[11.5px] leading-[18px] text-fg-body">
                    {section.contact.title ? <p className="mb-1 text-[12.5px] font-bold text-link">{section.contact.title}</p> : null}
                    {section.contact.lines.map((line) => (
                        <p key={line} className="text-link">
                            <Rich text={line} />
                        </p>
                    ))}
                </div>
            ) : null}
        </section>
    );
}

function FlowStepper({ tab }) {
    const tones = { info: 'border-link bg-surface-selected/40', success: 'border-success bg-badge-valid-bg/60' };
    const markerTones = { info: 'bg-link', success: 'bg-success' };

    return (
        <section aria-label="Alur siklus naskah" className="rounded-tile border border-border-soft bg-surface px-4 py-3.5">
            <p className="text-[10.5px] font-bold tracking-[0.3px] text-fg uppercase">{tab.flowLabel}</p>
            <ol className="mt-2.5 grid gap-2 md:grid-cols-[1fr_auto_1fr_auto_1fr_auto_1fr] md:items-center">
                {tab.flow.map((step, index) => {
                    const tone = tab.flowHighlight[index + 1];
                    return (
                        <Fragment key={step.title}>
                            {index > 0 ? <li aria-hidden="true" className="hidden w-6 border-t-2 border-dashed border-border-input md:block" /> : null}
                            <li className={`flex items-center gap-2.5 rounded-control-sm border px-3 py-2 ${tone ? tones[tone] : 'border-border-soft'}`} aria-current={tone ? 'step' : undefined}>
                                <span
                                    aria-hidden="true"
                                    className={`flex size-6 shrink-0 items-center justify-center rounded-full text-[11px] font-bold text-on-primary ${tone ? markerTones[tone] : 'bg-fg-subtle'}`}
                                >
                                    {index + 1}
                                </span>
                                <span className="min-w-0">
                                    <span className="block text-[11.5px] leading-4 font-bold text-fg">{step.title}</span>
                                    <span className={`block text-[10px] leading-[13px] ${tone === 'success' ? 'font-semibold text-success' : 'text-fg-subtle'}`}>{step.caption}</span>
                                </span>
                            </li>
                        </Fragment>
                    );
                })}
            </ol>
        </section>
    );
}

/* ---------- Unduhan dummy ---------- */

function tabToPdfBlocks(tab) {
    const blocks = [tab.subtitle, { heading: tab.main.title }, tab.main.subtitle];
    tab.main.steps.forEach((step, index) => {
        blocks.push({ heading: `${tab.main.markers === 'letters' ? String.fromCharCode(65 + index) : index + 1}. ${step.title}` });
        step.body.forEach((line) => blocks.push(plain(line)));
    });
    for (const section of tab.side) {
        blocks.push({ heading: section.title });
        section.items.forEach((item) => blocks.push(`${item.title} ${item.caption ?? ''} ${(item.body ?? []).map(plain).join(' ')}`.trim()));
        section.contact?.lines.forEach((line) => blocks.push(plain(line)));
    }
    blocks.push('Dokumen ini dihasilkan otomatis dari Pusat Panduan & SOP KSDAS (data dummy).');
    return blocks;
}

function templateFile(item) {
    if (item.file.endsWith('.csv')) {
        return buildCsv([
            ['Nama Mitra Resmi', 'Jenis Dokumen (MoU/PKS/IA)', 'Judul Dokumen', 'Masa Berlaku (YYYY-MM-DD s.d. YYYY-MM-DD)', 'Lingkup Fakultas / Prodi'],
            ['PT Telkom Indonesia', 'MoU', 'Kerja Sama Pengembangan Talenta Digital', '2026-01-01 s.d. 2030-12-31', 'FITE · S1 Informatika'],
        ]);
    }
    return buildPdf(item.title, [
        'TEMPLATE RESMI INSTITUT TEKNOLOGI DEL (contoh dummy)',
        { heading: 'Pihak Pertama' },
        'Institut Teknologi Del, Jl. Sisingamangaraja, Sitoluama, Laguboti, Toba, Sumatera Utara.',
        { heading: 'Pihak Kedua' },
        '[Nama badan hukum resmi mitra]',
        { heading: 'Pasal 1 — Maksud dan Tujuan' },
        '[Uraikan maksud dan tujuan kerja sama.]',
        { heading: 'Pasal 2 — Ruang Lingkup' },
        '[Uraikan ruang lingkup kegiatan.]',
        { heading: 'Pasal 3 — Jangka Waktu' },
        '[Tanggal mulai] sampai dengan [tanggal berakhir].',
        { heading: 'Pengesahan' },
        item.caption,
    ]);
}

function auditReport() {
    return buildPdf('Laporan Kinerja Kemitraan IT Del — Audit SPMI/AMI', [
        'Kop: Institut Teknologi Del · Lembaga Penjaminan Mutu (LPM) · data dummy',
        { heading: 'Ringkasan Capaian IKU 6' },
        'Capaian SPMI (%) = (Jumlah MoU Unik Ditindaklanjuti PKS/IA / Total MoU Unik) x 100% = 64.3% (Memenuhi, target >= 45%).',
        { heading: 'Pembagian Dokumen' },
        'Total 72 naskah: 28 MoU (39%), 30 PKS (42%), 14 IA (19%).',
        { heading: 'Persebaran Wilayah' },
        'Nasional 42 dokumen · Lokal 20 dokumen · Internasional 10 dokumen.',
        { heading: 'Status Siklus' },
        'SIKLUS EVALUASI 2026/2027 DINYATAKAN LENGKAP & SAH.',
        { heading: 'Tanda Tangan Digital' },
        `Dicetak ${new Date().toLocaleString('id-ID')} · signature HMAC-SHA256 (simulasi).`,
    ]);
}

/* ---------- Halaman ---------- */

/**
 * Pusat Panduan & SOP (admin.pdf hlm. 14–16): 3 tab peran, stepper alur naskah,
 * konten 2 kolom, pencarian (Ctrl+K) lintas tab, dan unduhan PDF/CSV dummy.
 */
export default function PanduanSopView({ tabs, guides: initialGuides = [], role }) {
    const toast = useToast();
    const isAdmin = role === 'admin';
    const [guides, setGuides] = useState(initialGuides);
    const [guideDialog, setGuideDialog] = useState(null); // { mode: 'create'|'edit', item?: any }
    const [guideForm, setGuideForm] = useState({ title: '', content: '' });
    const [tabId, setTabId] = useLocalStorage('ksdas-panduan-tab', tabs[0].id);
    const [query, setQuery] = useState('');
    const searchRef = useRef(null);
    const tab = tabs.find((item) => item.id === tabId) ?? tabs[0];
    const q = query.trim().toLowerCase();
    const base = role === 'admin' ? '/admin' : '';

    useEffect(() => {
        const onKey = (event) => {
            if ((event.ctrlKey || event.metaKey) && event.key.toLowerCase() === 'k') {
                event.preventDefault();
                searchRef.current?.focus();
                searchRef.current?.select();
            }
        };
        window.addEventListener('keydown', onKey);
        return () => window.removeEventListener('keydown', onKey);
    }, []);

    const hitsPerTab = useMemo(() => {
        if (!q) return {};
        return Object.fromEntries(
            tabs.map((item) => [
                item.id,
                item.main.steps.filter((step) => matches(q, step.title, step.body)).length +
                    item.side.reduce((sum, section) => sum + section.items.filter((entry) => matches(q, entry.title ?? '', entry.caption ?? '', entry.body ?? [])).length, 0),
            ]),
        );
    }, [tabs, q]);

    const steps = tab.main.steps.map((step, index) => ({ ...step, index })).filter((step) => matches(q, step.title, step.body));
    const marker = (index) => (tab.main.markers === 'letters' ? String.fromCharCode(65 + index) : index + 1);

    const download = (blob, filename) => {
        downloadBlob(blob, filename);
        toast.show(`${filename} diunduh (dokumen contoh).`);
    };

    return (
        <>
            <div className="mt-2 flex flex-wrap items-start justify-between gap-4">
                <div className="min-w-0 max-w-[720px]">
                    <h1 className="text-[22px] leading-7 font-extrabold text-fg sm:text-[24px] sm:leading-8">{tab.title}</h1>
                    <p className="mt-0.5 text-[12.5px] text-fg-subtle">{tab.subtitle}</p>
                </div>
                <div className="flex w-full flex-col items-stretch gap-2 sm:w-auto sm:items-end">
                    {tab.roleChip ? (
                        <span
                            className={`inline-flex items-center gap-2 self-start rounded-full border px-3 py-1 text-[11px] font-semibold sm:self-end ${tab.roleChip.tone === 'success' ? 'border-success/40 bg-badge-valid-bg text-badge-valid-fg' : 'border-link/30 bg-surface-selected text-link'}`}
                        >
                            <span aria-hidden="true" className={`size-2 rounded-full ${tab.roleChip.tone === 'success' ? 'bg-success' : 'bg-link'}`} />
                            {tab.roleChip.label}
                        </span>
                    ) : null}
                    <div className="flex flex-wrap items-center gap-2.5">
                        <label className="relative block min-w-0 flex-1 sm:w-[270px] sm:flex-none">
                            <span className="sr-only">Cari topik atau kata kunci</span>
                            <UiIcon name="search" size={15} className="pointer-events-none absolute top-1/2 left-3 -translate-y-1/2 text-fg-subtle" />
                            <input
                                ref={searchRef}
                                type="search"
                                value={query}
                                onChange={(event) => setQuery(event.target.value)}
                                placeholder="Cari topik atau kata kunci..."
                                className="h-10 w-full rounded-control-sm border border-border-input bg-surface pr-16 pl-9 text-[12.5px] text-fg-ink placeholder:text-fg-subtle focus:border-primary focus:ring-2 focus:ring-link/25 focus:outline-none"
                            />
                            <kbd className="pointer-events-none absolute top-1/2 right-2.5 -translate-y-1/2 rounded-[5px] border border-border-input bg-bg px-1.5 py-0.5 font-inter text-[10px] font-semibold text-fg-subtle">
                                Ctrl+K
                            </kbd>
                        </label>
                        <Button variant="accent" size="sm" onClick={() => download(buildPdf(tab.title, tabToPdfBlocks(tab)), tab.download.filename)}>
                            <UiIcon name="download" size={15} /> {tab.download.label}
                        </Button>
                    </div>
                </div>
            </div>

            <div role="tablist" aria-label="Panduan per peran" className="mt-4 grid gap-2 md:grid-cols-3">
                {tabs.map((item, index) => {
                    const active = item.id === tab.id;
                    return (
                        <button
                            key={item.id}
                            type="button"
                            role="tab"
                            aria-selected={active}
                            onClick={() => setTabId(item.id)}
                            className={`flex h-11 items-center gap-2.5 rounded-tile border px-4 text-left text-[12.5px] font-semibold transition-colors focus-visible:outline-2 focus-visible:outline-offset-1 focus-visible:outline-link ${
                                active ? 'border-primary bg-primary text-on-primary' : 'border-border-soft bg-surface text-fg hover:bg-surface-muted'
                            }`}
                        >
                            <span
                                aria-hidden="true"
                                className={`flex size-5 shrink-0 items-center justify-center rounded-full text-[10.5px] font-bold ${active ? 'bg-on-primary text-primary' : 'bg-surface-muted text-fg'}`}
                            >
                                {index + 1}
                            </span>
                            <span className="min-w-0 flex-1 truncate">
                                {item.label}
                                {active ? ' (Aktif)' : ''}
                            </span>
                            {q ? <span className={`rounded-full px-2 py-0.5 text-[10px] font-bold ${active ? 'bg-on-primary/20' : 'bg-surface-selected'}`}>{hitsPerTab[item.id]} hasil</span> : null}
                        </button>
                    );
                })}
            </div>

            <div className="mt-3">
                <FlowStepper tab={tab} />
            </div>

            {q && hitsPerTab[tab.id] === 0 ? (
                <p role="status" className="mt-3 rounded-control-sm bg-surface-muted px-4 py-2.5 text-[12px] text-fg-body">
                    Tidak ada topik yang cocok dengan &ldquo;{query.trim()}&rdquo; di tab ini.
                    {tabs.some((item) => hitsPerTab[item.id] > 0) ? ' Coba tab lain yang ditandai jumlah hasilnya.' : ''}
                </p>
            ) : null}

            <div role="tabpanel" aria-label={tab.label} className="mt-3 grid items-start gap-4 lg:grid-cols-[minmax(0,1.35fr)_minmax(0,1fr)]">
                <section className={panel} aria-label={tab.main.title}>
                    <PanelHeader icon={tab.main.icon} tone={tab.main.iconTone} title={tab.main.title} subtitle={tab.main.subtitle} />
                    <ol className="mt-4 flex flex-col gap-4">
                        {steps.map((step) => (
                            <li key={step.title} className="flex gap-3">
                                <span aria-hidden="true" className="flex size-7 shrink-0 items-center justify-center rounded-full bg-surface-selected text-[11.5px] font-bold text-link">
                                    {marker(step.index)}
                                </span>
                                <div className="min-w-0 flex-1">
                                    <h3 className="text-[13px] leading-[18px] font-bold text-fg">{step.title}</h3>
                                    <div className="mt-1 flex flex-col gap-0.5 text-[11.5px] leading-[17px] text-fg-body">
                                        {step.body.map((line, index) => (
                                            <BodyLine key={index} line={line} />
                                        ))}
                                    </div>
                                </div>
                            </li>
                        ))}
                    </ol>

                    {q ? null : (
                        <div className="mt-5 rounded-tile border border-border-soft bg-bg/60 p-4">
                            <p className="text-[11px] font-bold tracking-[0.3px] text-fg uppercase">{tab.main.shortcuts.title}</p>
                            <div className="mt-3 grid gap-2.5 sm:grid-cols-2">
                                {tab.main.shortcuts.actions.map((action) =>
                                    action.report ? (
                                        <Button key={action.label} size="sm" onClick={() => download(auditReport(), 'Laporan-Audit-Kemitraan-A4.pdf')}>
                                            {action.label}
                                        </Button>
                                    ) : (
                                        <a
                                            key={action.label}
                                            href={`${base}${role === 'user' && action.userHref ? action.userHref : action.href}`}
                                            className="inline-flex h-10 items-center justify-center rounded-control-sm bg-primary px-4 text-[12.5px] font-semibold text-on-primary hover:brightness-110 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-link"
                                        >
                                            {action.label}
                                        </a>
                                    ),
                                )}
                            </div>
                            {tab.main.shortcuts.note ? <p className="mt-2.5 text-[11px] text-fg-subtle">{tab.main.shortcuts.note}</p> : null}
                            {tab.main.shortcuts.extra ? (
                                <div className="mt-3 rounded-control-sm border border-border-soft bg-surface px-4 py-3 text-[11.5px] leading-[18px] text-fg-body">
                                    <p className="mb-1 text-[12.5px] font-bold text-fg">{tab.main.shortcuts.extra.title}</p>
                                    {tab.main.shortcuts.extra.lines.map((line) => (
                                        <p key={line} className={line.startsWith('**') ? 'mt-1 text-link' : ''}>
                                            <Rich text={line} />
                                        </p>
                                    ))}
                                </div>
                            ) : null}
                            {tab.main.shortcuts.result ? (
                                <p className="mt-3 rounded-control-sm border border-success/40 bg-badge-valid-bg px-4 py-2.5 text-[11.5px] font-bold text-badge-valid-fg">
                                    {tab.main.shortcuts.result}
                                </p>
                            ) : null}
                        </div>
                    )}
                </section>

                <div className="flex flex-col gap-4">
                    {tab.side.map((section) => (
                        <SidePanel key={section.title} section={section} query={q} onDownloadTemplate={(item) => download(templateFile(item), item.file)} />
                    ))}
                </div>
            </div>

            <section className="mt-6 rounded-tile border border-border-soft bg-surface p-5">
                <div className="flex flex-wrap items-center justify-between gap-3 border-b border-divider pb-3">
                    <div>
                        <h2 className="text-[16px] font-bold text-fg">Panduan Kerja Sama &amp; Lampiran</h2>
                        <p className="text-[12px] text-fg-subtle">Dokumen panduan resmi yang dikelola oleh Biro Kerja Sama.</p>
                    </div>
                    {isAdmin ? (
                        <Button
                            size="sm"
                            onClick={() => {
                                setGuideForm({ title: '', content: '' });
                                setGuideDialog({ mode: 'create' });
                            }}
                        >
                            + Tambah Panduan
                        </Button>
                    ) : null}
                </div>

                <div className="mt-4 grid gap-4 md:grid-cols-2">
                    {guides
                        .filter((g) => !q || g.title.toLowerCase().includes(q) || g.content.toLowerCase().includes(q))
                        .map((guide) => (
                            <article key={guide.id} className="flex flex-col justify-between rounded-control-sm border border-border-soft bg-bg/50 p-4">
                                <div>
                                    <div className="flex items-start justify-between gap-2">
                                        <h3 className="text-[14px] font-bold text-fg">{guide.title}</h3>
                                        <span className={`shrink-0 rounded-full px-2.5 py-0.5 text-[10px] font-bold ${guide.status === 'Active' ? 'bg-badge-active-bg text-badge-active-fg' : 'bg-surface-muted text-fg-subtle'}`}>
                                            {guide.status === 'Active' ? 'Aktif' : 'Arsip'}
                                        </span>
                                    </div>
                                    <p className="mt-2 whitespace-pre-line text-[12px] leading-relaxed text-fg-body">{guide.content}</p>

                                    {guide.attachments?.length > 0 ? (
                                        <ul className="mt-3 flex flex-col gap-1.5 border-t border-divider pt-2.5">
                                            {guide.attachments.map((att) => (
                                                <li key={att.id} className="flex items-center justify-between gap-2 text-[11.5px]">
                                                    <a href={att.downloadUrl} className="truncate font-semibold text-link hover:underline">
                                                        📎 {att.fileName}
                                                    </a>
                                                    {isAdmin ? (
                                                        <button
                                                            type="button"
                                                            onClick={async () => {
                                                                try {
                                                                    const res = await guideRequest(`/admin/panduan-sop/attachments/${att.id}`, 'DELETE');
                                                                    setGuides(res.guides);
                                                                    toast.show('Lampiran dihapus.');
                                                                } catch (err) {
                                                                    toast.show(err.message);
                                                                }
                                                            }}
                                                            className="text-[11px] font-semibold text-danger-text hover:underline"
                                                        >
                                                            Hapus
                                                        </button>
                                                    ) : null}
                                                </li>
                                            ))}
                                        </ul>
                                    ) : null}
                                </div>

                                {isAdmin ? (
                                    <div className="mt-4 flex flex-wrap items-center gap-2 border-t border-divider pt-3">
                                        <Button
                                            size="sm"
                                            variant="ghost"
                                            onClick={() => {
                                                setGuideForm({ title: guide.title, content: guide.content });
                                                setGuideDialog({ mode: 'edit', item: guide });
                                            }}
                                        >
                                            Edit
                                        </Button>
                                        <Button
                                            size="sm"
                                            variant="ghost"
                                            onClick={async () => {
                                                try {
                                                    const res = await guideRequest(`/admin/panduan-sop/guides/${guide.id}/status`, 'PATCH');
                                                    setGuides(res.guides);
                                                    toast.show('Status panduan diperbarui.');
                                                } catch (err) {
                                                    toast.show(err.message);
                                                }
                                            }}
                                        >
                                            {guide.status === 'Active' ? 'Arsipkan' : 'Aktifkan'}
                                        </Button>
                                        <label className="cursor-pointer rounded-control-sm border border-border-input bg-surface px-2.5 py-1 text-[11.5px] font-semibold text-fg hover:bg-surface-muted">
                                            + Lampiran
                                            <input
                                                type="file"
                                                className="sr-only"
                                                onChange={async (e) => {
                                                    const file = e.target.files?.[0];
                                                    if (!file) return;
                                                    const fd = new FormData();
                                                    fd.append('file', file);
                                                    try {
                                                        const res = await guideRequest(`/admin/panduan-sop/guides/${guide.id}/attachments`, 'POST', fd);
                                                        setGuides(res.guides);
                                                        toast.show(`Lampiran ${file.name} diunggah.`);
                                                    } catch (err) {
                                                        toast.show(err.message);
                                                    } finally {
                                                        e.target.value = '';
                                                    }
                                                }}
                                            />
                                        </label>
                                        <Button
                                            size="sm"
                                            variant="ghost"
                                            onClick={async () => {
                                                if (!window.confirm(`Hapus panduan "${guide.title}"?`)) return;
                                                try {
                                                    const res = await guideRequest(`/admin/panduan-sop/guides/${guide.id}`, 'DELETE');
                                                    setGuides(res.guides);
                                                    toast.show('Panduan dihapus.');
                                                } catch (err) {
                                                    toast.show(err.message);
                                                }
                                            }}
                                        >
                                            Hapus
                                        </Button>
                                    </div>
                                ) : null}
                            </article>
                        ))}
                    {guides.length === 0 ? (
                        <p className="col-span-full py-6 text-center text-[12.5px] text-fg-subtle">Belum ada panduan kerja sama.</p>
                    ) : null}
                </div>
            </section>

            {guideDialog ? (
                <Dialog
                    open
                    onClose={() => setGuideDialog(null)}
                    title={guideDialog.mode === 'create' ? 'Tambah Panduan Kerja Sama' : 'Edit Panduan Kerja Sama'}
                    width={560}
                    actions={
                        <>
                            <Button variant="ghost" size="sm" onClick={() => setGuideDialog(null)}>
                                Batal
                            </Button>
                            <Button
                                size="sm"
                                onClick={async () => {
                                    try {
                                        const res = guideDialog.mode === 'create'
                                            ? await guideRequest('/admin/panduan-sop/guides', 'POST', guideForm)
                                            : await guideRequest(`/admin/panduan-sop/guides/${guideDialog.item.id}`, 'PUT', guideForm);
                                        setGuides(res.guides);
                                        toast.show('Panduan disimpan.');
                                        setGuideDialog(null);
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
                        <Field label="Judul Panduan" required>
                            <input
                                type="text"
                                value={guideForm.title}
                                onChange={(e) => setGuideForm((f) => ({ ...f, title: e.target.value }))}
                                className="h-10 w-full rounded-control-sm border border-border-input bg-surface px-3 text-[13px] text-fg"
                            />
                        </Field>
                        <Field label="Isi Panduan" required>
                            <textarea
                                rows={6}
                                value={guideForm.content}
                                onChange={(e) => setGuideForm((f) => ({ ...f, content: e.target.value }))}
                                className="w-full rounded-control-sm border border-border-input bg-surface p-3 text-[13px] text-fg"
                            />
                        </Field>
                    </div>
                </Dialog>
            ) : null}
        </>
    );
}
