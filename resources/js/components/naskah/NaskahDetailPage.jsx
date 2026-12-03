import Icon from '../icons/Icon';
import { useToast } from '../ui/Toast';
import { formatDate } from '../../lib/format';
import NaskahIcon from './NaskahIcon';
import { formatShortDate, STATUS_META, statusOf, TYPE_META } from './naskah-utils';

const TRI_DHARMA = { pendidikan: 'Pendidikan', penelitian: 'Penelitian', pengabdian: 'Pengabdian' };
const DASH = '—';

/** "5 tahun" dari selisih tanggal mulai dan berakhir (turunan, tidak disimpan). */
function durationLabel(start, end) {
    const a = new Date(start);
    const b = new Date(end);
    let months = (b.getFullYear() - a.getFullYear()) * 12 + (b.getMonth() - a.getMonth());
    if (b.getDate() < a.getDate()) months -= 1; // bulan belum genap
    if (months <= 0) return null;
    const years = Math.floor(months / 12);
    const rest = months % 12;
    return [years ? `${years} tahun` : null, rest ? `${rest} bulan` : null].filter(Boolean).join(' ');
}

function formatSize(bytes) {
    return `${(bytes / 1048576).toFixed(1).replace('.', ',')} MB`;
}

/** "24 Jun 2026, 10.20" */
function formatStamp(value) {
    const time = new Intl.DateTimeFormat('id-ID', { hour: '2-digit', minute: '2-digit', hourCycle: 'h23', timeZone: 'Asia/Jakarta' }).format(new Date(value));
    return `${formatShortDate(value)}, ${time.replace(':', '.')}`;
}

function StatusBadge({ status }) {
    return <span className={`inline-flex h-[17px] items-center rounded-full px-2 text-[10.5px] font-bold whitespace-nowrap ${STATUS_META[status].tone}`}>{STATUS_META[status].label}</span>;
}

function TypePill({ code }) {
    return <span className="inline-flex h-[18px] items-center rounded-full bg-flow-pill-bg px-2.5 text-[10px] font-bold text-flow-pill-fg">{code}</span>;
}

function Card({ title, aside, className = '', children }) {
    return (
        <section className={`rounded-control border border-border bg-surface px-[19px] pt-[17px] pb-[19px] ${className}`}>
            <div className="flex items-baseline justify-between gap-3">
                <h2 className="text-[14px] font-bold text-fg">{title}</h2>
                {aside ? <span className="text-[11px] text-fg-subtle">{aside}</span> : null}
            </div>
            {children}
        </section>
    );
}

/** Subjudul seksi berhuruf kapital + garis (Figma: "NASKAH", "MITRA", ...). */
function SectionLabel({ children }) {
    return <h3 className="mt-[17px] border-b border-divider pb-[7px] text-[10.5px] font-bold tracking-[0.06em] text-fg-subtle uppercase">{children}</h3>;
}

function Field({ label, value, hint, children }) {
    return (
        <div className="min-w-0">
            <dt className="text-[11px] text-fg-subtle">{label}</dt>
            <dd className="mt-[3px] text-[12.5px] font-bold text-menu-fg">{children ?? value ?? DASH}</dd>
            {hint ? <dd className="mt-[3px] text-[10.5px] leading-[13px] text-fg-subtle">{hint}</dd> : null}
        </div>
    );
}

/**
 * Detail naskah Admin (Figma 2001:1116 MoU). Kotak "Berkas Excel: tidak ada · Usulan dihapus"
 * adalah anotasi perancang dan tidak dirender (I-9).
 */
/**
 * `parents`: naskah induk yang dikenal (MoU untuk PKS), dicari per ID untuk baris "induk" di Relasi naskah.
 * `parentHref`: alamat detail induk (mis. `/admin/mou`).
 */
export default function NaskahDetailPage({ type, item, detail, asOf, options, listHref, parents = [], parentHref = null }) {
    const toast = useToast();
    const meta = TYPE_META[type];

    if (!item) {
        return (
            <div className="py-16 text-center font-inter">
                <p className="text-[14px] font-bold text-fg">Naskah tidak ditemukan.</p>
                <a href={listHref} className="mt-2 inline-block text-[12.5px] font-bold text-link hover:underline">
                    Kembali ke Daftar {meta.code}
                </a>
            </div>
        );
    }

    const status = statusOf(item, asOf);
    const notYet = (what) => toast.show(`${what}: halaman ini dikerjakan pada langkah berikutnya.`);
    const selectedFakultas = options.fakultas.filter((fak) => item.scope.fakultasIds.includes(fak.id));
    const prodiText = selectedFakultas
        .map((fak) => fak.prodi.filter((prodi) => item.scope.prodiIds.includes(prodi.id)).map((prodi) => prodi.label).join(', '))
        .filter(Boolean)
        .join('; ');
    const children = detail?.children ?? [];
    const derivativeCount = [item.derivatives.pks ? `${item.derivatives.pks} PKS` : null, item.derivatives.ia ? `${item.derivatives.ia} IA` : null].filter(Boolean).join(' · ');
    const parentType = item.parentType ?? 'mou';
    const parent = item.parentId ? (parents.find((row) => row.id === item.parentId) ?? { id: item.parentId, title: null }) : null;
    const parentLink = parent ? `${parentHref ?? `/admin/${parentType}`}/${encodeURIComponent(parent.id)}` : null;
    // Figma 2001:5681: "Induk MoU · belum ada IA".
    const relationAside =
        type === 'mou'
            ? derivativeCount || 'Belum ada turunan'
            : type === 'ia'
              ? parent
                  ? `Induk ${TYPE_META[parentType].code}${parentType === 'mou' ? ' · tanpa PKS' : ''}` // Figma 2001:9647
                  : 'Belum ditautkan'
              : `${parent ? 'Induk MoU' : 'Tanpa MoU'} · ${item.derivatives.ia ? `${item.derivatives.ia} IA` : 'belum ada IA'}`;
    // Callout relasi (PKS 2001:5681 biru "Lihat MoU"; IA 2001:9647 kuning "Tautkan PKS").
    const note = detail?.relationNote;
    const noteTone = note?.tone === 'warning' ? 'border-(--modul-b-callout-border) bg-(--modul-b-callout-bg) text-(--modul-b-callout-fg)' : 'border-(--modul-b-banner-border) bg-(--modul-b-banner-bg) text-(--modul-b-banner-fg)';

    return (
        <div className="font-inter">
            <nav aria-label="Breadcrumb" className="text-[11.5px] text-fg-subtle">
                <a href={listHref} className="font-bold text-menu-fg hover:underline">
                    {meta.code}
                </a>{' '}
                / {item.id}
            </nav>

            <div className="mt-1 flex items-start justify-between gap-6">
                <div className="min-w-0">
                    <div className="flex items-center gap-2">
                        <a href={listHref} aria-label={`Kembali ke Daftar ${meta.code}`} className="inline-flex size-7 items-center justify-center rounded-control-sm text-fg hover:bg-surface-muted focus-visible:outline-2 focus-visible:outline-link">
                            <Icon name="chevronBack" size={14} />
                        </a>
                        <h1 className="truncate text-[25px] leading-[30px] font-bold text-fg">{item.title || '(Judul belum diisi)'}</h1>
                    </div>
                    <p className="mt-1.5 flex flex-wrap items-center gap-x-2 gap-y-1 text-[11.5px] text-fg-subtle">
                        <TypePill code={meta.code} />
                        <span className="font-bold text-menu-fg">{item.id}</span>
                        <span>
                            · {item.documentNumber ?? 'Nomor belum tercatat'} · {item.partner.name}
                        </span>
                        <StatusBadge status={status} />
                    </p>
                </div>
                <div className="flex shrink-0 gap-2">
                    {status !== 'draft' && status !== 'nonaktif' ? (
                        <>
                            <button type="button" onClick={() => notYet('Edit (koreksi)')} className="inline-flex h-9 items-center gap-2 rounded-[7px] border border-border bg-surface px-4 text-[12px] font-bold text-menu-fg hover:bg-surface-muted focus-visible:outline-2 focus-visible:outline-link">
                                <Icon name="edit" size={12} /> Edit (koreksi)
                            </button>
                            <button type="button" onClick={() => notYet('Adendum')} className="inline-flex h-9 items-center gap-2 rounded-[7px] border border-border bg-surface px-4 text-[12px] font-bold text-menu-fg hover:bg-surface-muted focus-visible:outline-2 focus-visible:outline-link">
                                <NaskahIcon name="filePlus" size={13} /> Adendum
                            </button>
                        </>
                    ) : null}
                    <button type="button" aria-label="Aksi lain" title="Aksi lain" onClick={() => notYet('Aksi lain')} className="inline-flex size-9 items-center justify-center rounded-[7px] border border-border bg-surface text-menu-fg hover:bg-surface-muted focus-visible:outline-2 focus-visible:outline-link">
                        <Icon name="kebab" size={14} />
                    </button>
                </div>
            </div>

            {note ? (
                <div role="note" className={`mt-5 flex items-center justify-between gap-4 rounded-control-sm border px-4 py-3 text-[11.5px] ${noteTone}`}>
                    <p>
                        <b>{note.title}</b> {note.text}
                    </p>
                    {note.action === 'notYet' ? (
                        <button type="button" onClick={() => notYet(note.actionLabel)} className="shrink-0 rounded-[7px] border border-current/30 bg-surface px-3 py-1.5 text-[12px] font-bold text-menu-fg hover:bg-surface-muted">
                            {note.actionLabel}
                        </button>
                    ) : parentLink ? (
                        <a href={parentLink} className="shrink-0 rounded-[7px] border border-current/30 bg-surface px-3 py-1.5 text-[12px] font-bold text-menu-fg hover:bg-surface-muted">
                            {note.actionLabel ?? 'Lihat MoU'}
                        </a>
                    ) : null}
                </div>
            ) : null}

            <div className="mt-6 grid grid-cols-[minmax(0,1fr)_330px] items-start gap-4">
                <div className="flex min-w-0 flex-col gap-4">
                    <Card title={`Informasi ${meta.code}`} aside="12 kolom, sama dengan template impor">
                        <SectionLabel>Naskah</SectionLabel>
                        <dl className="mt-3 grid grid-cols-3 gap-x-4 gap-y-4">
                            <Field label="Nomor dokumen" value={item.documentNumber} hint="Dari kolom No.Kerjasama" />
                            <Field label="Tanggal mulai" value={item.startDate ? formatDate(item.startDate) : null} />
                            <Field label="Berlaku s.d." value={item.endDate ? formatDate(item.endDate) : (item.endDateText ?? null)} hint={item.startDate && item.endDate ? durationLabel(item.startDate, item.endDate) : null} />
                            <div className="col-span-3">
                                <Field label="Judul dokumen" value={item.title} />
                            </div>
                        </dl>

                        <SectionLabel>Mitra</SectionLabel>
                        <dl className="mt-3 grid grid-cols-3 gap-x-4">
                            <Field label="Nama mitra" value={item.partner.name} />
                            <Field label="Asal mitra" value={options.asalMitra.find((o) => o.id === item.partner.origin)?.label} hint={options.asalMitra.map((o) => o.label).join(' · ')} />
                            <Field label="Bidang mitra" value={options.bidangMitra.find((o) => o.id === item.partner.field)?.label} hint={options.bidangMitra.map((o) => o.label).join(' · ')} />
                        </dl>

                        <SectionLabel>Cakupan</SectionLabel>
                        <dl className="mt-3 grid grid-cols-3 gap-x-4">
                            <Field label="Fakultas / Prodi" value={item.scope.institutionLevel ? 'Tingkat institusi' : selectedFakultas.map((fak) => fak.code).join(', ') || null} hint={item.scope.institutionLevel ? 'Semua fakultas' : prodiText || null} />
                            <Field label="Tri Dharma" hint="Boleh lebih dari satu">
                                {detail?.triDharma?.length ? (
                                    <span className="flex flex-wrap gap-1">
                                        {detail.triDharma.map((key) => (
                                            <span key={key} className="inline-flex h-[19px] items-center rounded-full bg-flow-pill-bg px-2 text-[11px] font-bold text-flow-pill-fg">
                                                {TRI_DHARMA[key]}
                                            </span>
                                        ))}
                                    </span>
                                ) : (
                                    DASH
                                )}
                            </Field>
                            <Field label="Kerjasama magang" value={detail?.internship == null ? null : detail.internship ? 'Ya' : 'Tidak'} hint="Ya / Tidak · dipakai untuk AMI" />
                        </dl>

                        <SectionLabel>Penandatangan</SectionLabel>
                        <dl className="mt-3 grid grid-cols-2 gap-x-4">
                            <Field label="Penandatangan IT Del" value={detail?.signatoryItDel} hint={detail?.signatoryItDel ? null : 'Belum ada di Excel AMI'} />
                            <Field label="Penandatangan mitra" value={detail?.signatoryPartner} hint={detail?.signatoryPartner ? null : 'Belum ada di Excel AMI'} />
                        </dl>
                    </Card>

                    <Card title="Relasi naskah" aside={relationAside}>
                        <ul className="mt-3">
                            {parent ? (
                                <li className="flex items-center gap-4 border-b border-divider px-3 py-2.5">
                                    <TypePill code={TYPE_META[parentType].code} />
                                    <span className="w-[64px] text-[12px] font-bold text-menu-fg">{parent.id}</span>
                                    <span className="min-w-0 flex-1">
                                        <span className="block truncate text-[12px] text-menu-fg">
                                            {parent.title ?? `${TYPE_META[parentType].code} induk`} <span className="text-fg-subtle">· induk</span>
                                        </span>
                                        {parent.startDate ? (
                                            <span className="block text-[10.5px] text-fg-subtle">
                                                {formatShortDate(parent.startDate)} – {formatShortDate(parent.endDate)}
                                            </span>
                                        ) : null}
                                    </span>
                                    {parent.title ? (
                                        <a href={parentLink} className="text-[12px] font-bold text-link hover:underline">
                                            Lihat
                                        </a>
                                    ) : (
                                        <span className="text-[11px] text-fg-subtle">Belum ada di data contoh</span>
                                    )}
                                </li>
                            ) : null}
                            <li className={`flex items-center gap-4 rounded-[6px] bg-surface-muted px-3 py-2.5 ${parent ? 'ml-[30px]' : ''}`}>
                                <TypePill code={meta.code} />
                                <span className="w-[64px] text-[12px] font-bold text-menu-fg">{item.id}</span>
                                <span className="min-w-0 flex-1">
                                    <span className="block truncate text-[12px] text-menu-fg">
                                        {item.title} <span className="text-fg-subtle">· halaman ini</span>
                                    </span>
                                    <span className="block text-[10.5px] text-fg-subtle">
                                        {formatShortDate(item.startDate)} – {formatShortDate(item.endDate)}
                                    </span>
                                </span>
                                <StatusBadge status={status} />
                            </li>
                            {children.map((child) => (
                                <li key={child.id} className="flex items-center gap-4 border-b border-divider py-2.5 pr-3 pl-[42px] last:border-b-0">
                                    <TypePill code={TYPE_META[child.type].code} />
                                    <span className="w-[64px] text-[12px] font-bold text-menu-fg">{child.id}</span>
                                    <span className="min-w-0 flex-1">
                                        <span className="block truncate text-[12px] text-menu-fg" title={child.title}>
                                            {child.title}
                                        </span>
                                        <span className="block text-[10.5px] text-fg-subtle">{child.startDate ? `${formatShortDate(child.startDate)} – ${formatShortDate(child.endDate)}` : child.period}</span>
                                    </span>
                                    {child.endDate || child.isDraft ? <StatusBadge status={statusOf(child, asOf)} /> : null}
                                    <button type="button" onClick={() => notYet(`Detail ${child.id}`)} className="text-[12px] font-bold text-link hover:underline focus-visible:outline-2 focus-visible:outline-link">
                                        Lihat
                                    </button>
                                </li>
                            ))}
                            {!children.length && derivativeCount ? <li className="py-3 pl-[42px] text-[11.5px] text-fg-subtle">Rincian turunan belum tersedia di data contoh.</li> : null}
                        </ul>
                    </Card>
                </div>

                <aside className="flex flex-col gap-4">
                    <Card title="Berkas">
                        {detail?.pdf ? (
                            <div className="mt-3 flex items-center gap-2.5 rounded-control-sm border border-border px-2.5 py-2">
                                <span className="inline-flex h-[22px] w-[28px] items-center justify-center rounded-[4px] bg-danger text-[9px] font-bold text-on-primary">PDF</span>
                                <span className="min-w-0 flex-1">
                                    <span className="block truncate text-[12px] font-bold text-menu-fg">{detail.pdf.name}</span>
                                    <span className="block text-[10.5px] text-fg-subtle">
                                        {formatSize(detail.pdf.sizeBytes)} · diunggah {formatShortDate(detail.pdf.uploadedAt)}
                                    </span>
                                </span>
                                <button type="button" aria-label="Pratinjau PDF" title="Pratinjau PDF" onClick={() => notYet('Pratinjau PDF')} className="inline-flex size-[26px] items-center justify-center rounded-[6px] border border-border text-menu-fg hover:bg-surface-muted">
                                    <Icon name="eye" size={11} />
                                </button>
                                <button type="button" aria-label="Unduh PDF" title="Unduh PDF" onClick={() => (detail.pdf.downloadUrl ? window.open(detail.pdf.downloadUrl, '_blank') : notYet('Unduh PDF'))} className="inline-flex size-[26px] items-center justify-center rounded-[6px] border border-border text-menu-fg hover:bg-surface-muted">
                                    <NaskahIcon name="download" size={12} />
                                </button>
                            </div>
                        ) : (
                            <p className="mt-3 text-[11.5px] text-fg-subtle">Berkas PDF belum diunggah.</p>
                        )}
                    </Card>

                    <Card title="Kelengkapan" aside={detail?.completeness ? `${detail.completeness.percent}%` : DASH}>
                        {detail?.completeness ? (
                            <>
                                <div className="mt-3 h-[7px] overflow-hidden rounded-full bg-progress-track" role="progressbar" aria-valuenow={detail.completeness.percent} aria-valuemin={0} aria-valuemax={100} aria-label="Kelengkapan">
                                    <div className="h-full rounded-full bg-success" style={{ width: `${detail.completeness.percent}%` }} />
                                </div>
                                <ul className="mt-3.5 space-y-[7px] text-[11.5px]">
                                    {detail.completeness.checks.map((check) => (
                                        <li key={check.text} className={`flex gap-1.5 ${check.ok ? 'text-success' : 'text-warning'}`}>
                                            <span aria-hidden="true">{check.ok ? '✓' : '•'}</span>
                                            {check.text}
                                        </li>
                                    ))}
                                </ul>
                            </>
                        ) : (
                            <p className="mt-3 text-[11.5px] text-fg-subtle">Belum ada data kelengkapan.</p>
                        )}
                    </Card>

                    <Card title="Riwayat">
                        {detail?.history?.length ? (
                            <ol className="mt-3 border-l border-divider pl-[18px]">
                                {detail.history.map((entry) => (
                                    <li key={`${entry.at}-${entry.title}`} className="relative pb-3.5 last:pb-0">
                                        <span aria-hidden="true" className="absolute top-[3px] -left-[23px] size-[9px] rounded-full bg-fg" />
                                        <p className="text-[12px] font-bold text-menu-fg">{entry.title}</p>
                                        <p className="mt-0.5 text-[10.5px] text-fg-subtle">
                                            {entry.actor} · <time dateTime={entry.at}>{formatStamp(entry.at)}</time>
                                        </p>
                                    </li>
                                ))}
                            </ol>
                        ) : (
                            <p className="mt-3 text-[11.5px] text-fg-subtle">Belum ada riwayat di data contoh.</p>
                        )}
                    </Card>
                </aside>
            </div>
        </div>
    );
}
