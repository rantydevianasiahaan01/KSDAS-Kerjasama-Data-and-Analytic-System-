import { useEffect, useState } from 'react';
import Icon from '../../icons/Icon';
import NaskahActionsMenu from '../list/NaskahActionsMenu';
import { adminActionsFor } from '../list/admin-actions';
import { benefitActions } from '../list/benefit-actions';
import BackLink from '../shared/BackLink';
import { useToast } from '../../ui/Toast';
import { formatDate } from '../../../lib/format';
import { deleteNaskahFromApi } from '../../../lib/modul-b-api';
import { benefitEvidenceHref } from '../../../lib/modul-c/benefits';
import NaskahIcon from '../shared/NaskahIcon';
import NaskahRelationTree, { RelationLegend } from '../shared/NaskahRelationTree';
import { buildRelationTree, collectRelationNodes } from '../lib/naskah-relation';
import SaveToast from '../shared/SaveToast';
import DeleteDraftDialog from '../shared/DeleteDraftDialog';
import NaskahActionModal from '../shared/NaskahActionModal';
import NaskahRelationTreeDialog from '../shared/NaskahRelationTreeDialog';
import PdfPreviewDialog from '../shared/PdfPreviewDialog';
import RenewalBadge, { renewalId, visibleRenewal } from '../shared/RenewalBadge';
import { canAddendum } from '../lib/naskah-adendum';
import { clearFlash, deleteItem, peekFlash, setFlash as saveFlash } from '../lib/naskah-store';
import { formatShortDate, STATUS_META, statusOf, TYPE_META } from '../lib/naskah-utils';

const TRI_DHARMA = { pendidikan: 'Pendidikan', penelitian: 'Penelitian', pengabdian: 'Pengabdian' };
const DASH = '—';
/** Tombol ⋮ "Aksi lain" 36px berbingkai, setinggi tombol Edit dan Adendum. */
const MORE_BUTTON = 'inline-flex size-9 items-center justify-center rounded-[7px] border border-border bg-surface text-menu-fg hover:bg-surface-muted focus-visible:outline-2 focus-visible:outline-link';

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
            <dd className="mt-[3px] text-[12.5px] font-bold break-words text-menu-fg">{children ?? value ?? DASH}</dd>
            {hint ? <dd className="mt-[3px] text-[10.5px] leading-[13px] text-fg-subtle">{hint}</dd> : null}
        </div>
    );
}

/** Baris berkas PDF di kartu Berkas (Figma 594:44925: "Naskah asli · 8 Des 2021", "Adendum ke-1 · 8 Des 2026"). */
function PdfRow({ pdf, caption, onPreview, onNotYet }) {
    return (
        <div className="flex items-center gap-2.5 rounded-control-sm border border-border px-2.5 py-2">
            <span className="inline-flex h-[25px] w-[28px] shrink-0 items-center justify-center rounded-[4px] bg-(--modul-b-menu-sm-danger) text-[9px] font-extrabold text-surface">PDF</span>
            <span className="min-w-0 flex-1">
                <span className="block truncate text-[12px] font-bold text-menu-fg" title={pdf.name}>
                    {pdf.name}
                </span>
                <span className="block text-[10.5px] text-fg-subtle">{caption}</span>
            </span>
            <button type="button" aria-label={`Pratinjau ${pdf.name}`} title="Pratinjau PDF" onClick={() => (pdf.downloadUrl ? onPreview(pdf) : onNotYet('Pratinjau PDF'))} className="inline-flex size-[26px] items-center justify-center rounded-[6px] border border-border text-menu-fg hover:bg-surface-muted">
                <Icon name="eye" size={11} />
            </button>
            <button type="button" aria-label={`Unduh ${pdf.name}`} title="Unduh PDF" onClick={() => (pdf.downloadUrl ? window.open(pdf.downloadUrl, '_blank') : onNotYet('Unduh PDF'))} className="inline-flex size-[26px] items-center justify-center rounded-[6px] border border-border text-menu-fg hover:bg-surface-muted">
                <NaskahIcon name="download" size={12} />
            </button>
        </div>
    );
}

/**
 * Kartu "Riwayat adendum" (Figma MoU 594:44925, PKS 594:45485, IA 594:45907).
 * `addenda` terbaru di atas; tiap entri: alasan, tabel Data / Lama / Baru, dan PDF adendum.
 */
function AddendumHistory({ addenda, onNotYet }) {
    return (
        <Card title="Riwayat adendum" aside={`${addenda.length} adendum · terbaru di atas`}>
            <ol className="mt-3 flex flex-col gap-2.5">
                {addenda.map((entry, index) => (
                    <li key={entry.number} className="rounded-[9px] border border-(--modul-b-history-border) bg-(--modul-b-history-bg) px-[13px] pt-[11px] pb-[13px]">
                        <div className="flex items-center gap-2">
                            <span className="inline-flex h-[18px] items-center rounded-[10px] bg-(--modul-b-addendum-pill-bg) px-[9px] text-[10px] font-semibold text-(--modul-b-addendum-pill-fg)">Adendum ke-{entry.number}</span>
                            {index === 0 ? <span className="inline-flex h-[14px] items-center rounded-[8px] bg-(--modul-b-latest-bg) px-[7px] text-[9.5px] font-bold text-(--modul-b-latest-fg)">TERBARU</span> : null}
                            <span className="ml-auto text-[10.5px] text-fg-subtle">
                                {formatShortDate(entry.date)} · {entry.by ?? 'Admin'}
                            </span>
                        </div>
                        {entry.reason ? <p className="mt-[7px] text-[11.5px] leading-[15px] text-fg-muted">{entry.reason}</p> : null}
                        {entry.changes?.length ? (
                            <table className="mt-1.5 w-full table-fixed text-left text-[11px]">
                                <colgroup>
                                    <col className="w-[26%]" />
                                    <col className="w-[27%]" />
                                    <col />
                                </colgroup>
                                <thead>
                                    <tr className="border-b border-border">
                                        <th scope="col" className="px-1.5 py-[5px] font-medium text-fg-subtle">Data</th>
                                        <th scope="col" className="px-1.5 py-[5px] font-medium text-fg-subtle">Lama</th>
                                        <th scope="col" className="px-1.5 py-[5px] font-medium text-fg-subtle">Baru</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    {entry.changes.map((change) => (
                                        <tr key={change.key} className="border-b border-divider last:border-b-0">
                                            <td className="px-1.5 py-[5px] align-top text-menu-fg">{change.label}</td>
                                            <td className="px-1.5 py-[5px] align-top text-(--modul-b-old-value) line-through">{change.old}</td>
                                            <td className="px-1.5 py-[5px] align-top font-semibold text-(--modul-b-latest-fg)">{change.new}</td>
                                        </tr>
                                    ))}
                                </tbody>
                            </table>
                        ) : null}
                        {entry.pdf ? (
                            <div className="mt-1.5 flex h-[37px] items-center gap-2.5 rounded-[6px] bg-(--modul-b-chip-bg) pr-3 pl-2.5">
                                <span className="inline-flex h-5 w-[22px] shrink-0 items-center justify-center rounded-[4px] bg-(--modul-b-menu-sm-danger) text-[7.2px] font-extrabold text-surface">PDF</span>
                                <span className="min-w-0 flex-1 truncate text-[11px] font-bold text-menu-fg" title={entry.pdf.name}>
                                    {entry.pdf.name}
                                </span>
                                <button type="button" onClick={() => (entry.pdf.downloadUrl ? window.open(entry.pdf.downloadUrl, '_blank') : onNotYet('Unduh PDF adendum'))} className="text-[11px] font-semibold text-(--modul-b-avatar) hover:underline focus-visible:outline-2 focus-visible:outline-link">
                                    Unduh
                                </button>
                            </div>
                        ) : null}
                    </li>
                ))}
            </ol>
            <p className="mt-2.5 text-[10.5px] text-fg-subtle">Adendum berikutnya akan tampil di atas sebagai Adendum ke-{addenda.length + 1}, ke-{addenda.length + 2}, dan seterusnya.</p>
        </Card>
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
export default function NaskahDetailPage({ type, item, detail, items = [], asOf, options, listHref, parents = [], parentHref = null, relationNodes = null }) {
    const toast = useToast();
    const meta = TYPE_META[type];
    const [previewPdf, setPreviewPdf] = useState(null);
    const [treeOpen, setTreeOpen] = useState(false);
    const [renewing, setRenewing] = useState(false);
    // Konfirmasi Hapus Draft dari menu ⋮: { busy, error }.
    const [pendingDelete, setPendingDelete] = useState(null);
    // Toast "Adendum ke-N disimpan" / "Perubahan disimpan" setelah kembali dari form adendum atau edit (Figma 594:44925, 594:46734).
    const [flash, setFlash] = useState(() => {
        const value = peekFlash();
        return (value?.kind === 'addendum' || value?.kind === 'edited') && value.id === item?.id ? value : null;
    });
    useEffect(() => {
        if (!flash) return undefined;
        clearFlash();
        const timer = window.setTimeout(() => setFlash(null), 8000);
        return () => window.clearTimeout(timer);
    }, [flash]);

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
    const addenda = detail?.addenda ?? [];
    const latestAddendum = addenda[0] ?? null;
    const addendumHref = `${listHref}/${encodeURIComponent(item.id)}/adendum`;
    const editHref = `${listHref}/${encodeURIComponent(item.id)}/edit`;
    const notYet = (what) => toast.show(`${what}: halaman ini dikerjakan pada langkah berikutnya.`);
    // Halaman Bukti Manfaat memakai id database naskah; data contoh (tanpa dbId) belum bisa dibuka.
    const openBenefit = (action) => (item.dbId ? window.location.assign(benefitEvidenceHref('admin', item.dbId, action)) : notYet(`Manfaat nyata ${item.id}`));
    const selectedFakultas = options.fakultas.filter((fak) => item.scope.fakultasIds.includes(fak.id));
    const prodiText = selectedFakultas
        .map((fak) => fak.prodi.filter((prodi) => item.scope.prodiIds.includes(prodi.id)).map((prodi) => prodi.label).join(', '))
        .filter(Boolean)
        .join('; ');
    const children = detail?.children ?? [];
    // Pohon relasi MoU → PKS → IA (gaya bagan Struktur Organisasi, versi ringkas).
    const relationTree = buildRelationTree(collectRelationNodes({ relationNodes, item: { ...item, type }, children, parents }), item.id);
    const relationHref = (node) => (node.title != null && TYPE_META[node.type] ? `${listHref.replace(/\/[^/]+$/, '')}/${node.type}/${encodeURIComponent(node.id)}` : null);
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
    const confirmDelete = async () => {
        if (pendingDelete?.busy) return;
        if (item.dbId) {
            setPendingDelete({ busy: true, error: '' });
            try {
                await deleteNaskahFromApi(item.dbId);
            } catch (err) {
                setPendingDelete({ busy: false, error: err.message || `Gagal menghapus ${item.id}.` });
                return;
            }
        } else {
            deleteItem(type, item.id);
        }
        saveFlash({ kind: 'deleted', id: item.id, title: item.title, partner: item.partner.name });
        window.location.assign(listHref);
    };

    /**
     * Menu ⋮ Detail MoU/PKS: aksi per status sama dengan daftar, tanpa Lihat Detail (halaman ini) serta Edit dan
     * Adendum (sudah ada tombolnya), ditambah pohon relasi dan unduh PDF.
     */
    const pdf = detail?.pdf ?? null;
    const moreActions = () => {
        const renewal = visibleRenewal(item);
        const byStatus = adminActionsFor(status, {
            onContinueDraft: () => window.location.assign(`${listHref}/${encodeURIComponent(item.id)}/lanjutkan-draf`),
            onDelete: () => setPendingDelete({ busy: false, error: '' }),
            onRenew: () => (item.dbId ? setRenewing(true) : notYet(`Perpanjang ${item.id}`)),
            renewal,
            onOpenRenewal: () => window.location.assign(`${listHref}/${encodeURIComponent(renewalId(item, items))}${renewal === 'Proses perpanjangan' ? '/lanjutkan-draf' : ''}`),
        }).filter((action) => !['detail', 'addendum', 'edit'].includes(action.key));
        return [
            { key: 'tree', label: 'Lihat pohon relasi', icon: '/images/ksdas/menu-hierarchy.png', onSelect: () => setTreeOpen(true) },
            {
                key: 'download',
                label: 'Unduh PDF',
                icon: 'm:downloadBar',
                disabled: !pdf,
                description: pdf ? null : 'Berkas belum diunggah',
                onSelect: () => (pdf.downloadUrl ? window.open(pdf.downloadUrl, '_blank') : notYet('Unduh PDF')),
            },
            ...byStatus,
        ].map((action, index) => ({ ...action, dividerBefore: index > 0 }));
    };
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

            <div className="mt-1 flex items-start justify-between gap-6 max-md:flex-col max-md:gap-3">
                <div className="min-w-0 max-md:w-full">
                    <div className="flex items-center gap-1.5">
                        <BackLink href={listHref} label={`Kembali ke Daftar ${meta.code}`} />
                        <h1 className="truncate text-[25px] leading-[30px] font-bold text-fg">{item.title || '(Judul belum diisi)'}</h1>
                    </div>
                    <p className="mt-1.5 flex flex-wrap items-center gap-x-2 gap-y-1 text-[11.5px] text-fg-subtle">
                        <TypePill code={meta.code} />
                        <span className="font-bold text-menu-fg">{item.id}</span>
                        <span>
                            · {item.documentNumber ?? 'Nomor belum tercatat'} · {item.partner.name}
                        </span>
                        <StatusBadge status={status} />
                        <RenewalBadge item={item} />
                        {visibleRenewal(item) ? (
                            <a
                                href={`${listHref}/${encodeURIComponent(renewalId(item, items))}${item.renewalStatus === 'Proses perpanjangan' ? '/lanjutkan-draf' : ''}`}
                                className="text-[11.5px] font-bold text-link hover:underline focus-visible:outline-2 focus-visible:outline-link"
                            >
                                {item.renewalStatus === 'Proses perpanjangan' ? 'Lanjutkan perpanjangan' : 'Lihat perpanjangan'} {renewalId(item, items)}
                            </a>
                        ) : null}
                        {addenda.length ? <span className="inline-flex h-[18px] items-center rounded-[10px] bg-(--modul-b-addendum-banner-bg) px-[9px] text-[10px] font-semibold text-(--modul-b-addendum-pill-fg)">{addenda.length} adendum</span> : null}
                    </p>
                </div>
                <div className="flex shrink-0 gap-2">
                    {canAddendum(status) ? (
                        <>
                            <a href={editHref} title="Koreksi data (salah ketik mitra, penandatangan, Fakultas/Prodi)" className="inline-flex h-9 items-center gap-2 rounded-[7px] border border-border bg-surface px-4 text-[12px] font-bold text-menu-fg hover:bg-surface-muted focus-visible:outline-2 focus-visible:outline-link">
                                <Icon name="edit" size={12} /> Edit
                            </a>
                            <a href={addendumHref} className="inline-flex h-9 items-center gap-2 rounded-[7px] border border-border bg-surface px-4 text-[12px] font-bold text-menu-fg hover:bg-surface-muted focus-visible:outline-2 focus-visible:outline-link">
                                <NaskahIcon name="filePlus" size={13} /> Adendum
                            </a>
                        </>
                    ) : null}
                    <NaskahActionsMenu label="Aksi lain" actions={type === 'ia' ? benefitActions(openBenefit, { dividerBefore: false }) : moreActions()} size="sm" triggerClassName={MORE_BUTTON} />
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

            <div className="mt-6 grid grid-cols-[minmax(0,1fr)_330px] items-start gap-4 max-md:grid-cols-1">
                <div className="flex min-w-0 flex-col gap-4">
                    <Card title={`Informasi ${meta.code}`} aside={latestAddendum ? `data terbaru (setelah Adendum ke-${latestAddendum.number})` : '12 kolom, sama dengan template impor'}>
                        <SectionLabel>Naskah</SectionLabel>
                        <dl className="mt-3 grid grid-cols-3 gap-x-4 gap-y-4 max-sm:grid-cols-2">
                            <Field label="Nomor dokumen" value={item.documentNumber} hint="Dari kolom No.Kerjasama" />
                            <Field label="Tanggal mulai" value={item.startDate ? formatDate(item.startDate) : null} />
                            <Field label="Berlaku s.d." value={item.endDate ? formatDate(item.endDate) : (item.endDateText ?? null)} hint={addenda.length ? 'Tidak berubah oleh adendum' : item.startDate && item.endDate ? durationLabel(item.startDate, item.endDate) : null} />
                            <div className="col-span-3 max-sm:col-span-2">
                                <Field label="Judul dokumen" value={item.title} />
                            </div>
                        </dl>

                        <SectionLabel>Mitra</SectionLabel>
                        <dl className="mt-3 grid grid-cols-3 gap-x-4 max-sm:grid-cols-2 max-sm:gap-y-4">
                            <Field label="Nama mitra" value={item.partner.name} />
                            <Field label="Asal mitra" value={options.asalMitra.find((o) => o.id === item.partner.origin)?.label} hint={options.asalMitra.map((o) => o.label).join(' · ')} />
                            <Field label="Bidang mitra" value={options.bidangMitra.find((o) => o.id === item.partner.field)?.label} hint={options.bidangMitra.map((o) => o.label).join(' · ')} />
                        </dl>
                        <dl className="mt-4">
                            <Field label="Alamat mitra" value={item.partner.address || null} />
                        </dl>

                        <SectionLabel>Cakupan</SectionLabel>
                        <dl className="mt-3 grid grid-cols-3 gap-x-4 max-sm:grid-cols-2 max-sm:gap-y-4">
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
                        <div className="mt-3">
                            <NaskahRelationTree tree={relationTree} currentId={item.id} hrefFor={relationHref} asOf={asOf} />
                            {relationTree?.children.length === 0 ? (
                                <p className="mt-1 text-center text-[11.5px] text-fg-subtle">{derivativeCount ? 'Rincian turunan belum tersedia di data contoh.' : 'Belum ada naskah turunan maupun induk.'}</p>
                            ) : null}
                            <div className="mt-3 border-t border-divider pt-2.5">
                                <RelationLegend />
                            </div>
                        </div>
                    </Card>

                    {addenda.length ? <AddendumHistory addenda={addenda} onNotYet={notYet} /> : null}
                </div>

                <aside className="flex flex-col gap-4">
                    <Card title="Berkas">
                        {detail?.pdf || addenda.length ? (
                            <div className="mt-3 flex flex-col gap-3">
                                {detail?.pdf ? <PdfRow pdf={detail.pdf} caption={addenda.length ? `Naskah asli · ${formatShortDate(detail.pdf.uploadedAt ?? item.startDate)}` : `${formatSize(detail.pdf.sizeBytes)} · diunggah ${formatShortDate(detail.pdf.uploadedAt)}`} onPreview={setPreviewPdf} onNotYet={notYet} /> : null}
                                {[...addenda]
                                    .reverse()
                                    .filter((entry) => entry.pdf)
                                    .map((entry) => (
                                        <PdfRow key={entry.number} pdf={entry.pdf} caption={`Adendum ke-${entry.number} · ${formatShortDate(entry.date)}`} onPreview={setPreviewPdf} onNotYet={notYet} />
                                    ))}
                            </div>
                        ) : (
                            <p className="mt-3 text-[11.5px] text-fg-subtle">Berkas PDF belum diunggah.</p>
                        )}
                    </Card>

                    {addenda.length && !detail?.completeness ? null : (
                    <Card title="Kelengkapan" aside={detail?.completeness ? `${detail.completeness.percent}%` : DASH}>
                        {detail?.completeness ? (
                            <>
                                <div className="mt-3 h-[7px] overflow-hidden rounded-full bg-progress-track" role="progressbar" aria-valuenow={detail.completeness.percent} aria-valuemin={0} aria-valuemax={100} aria-label="Kelengkapan">
                                    <div className="h-full rounded-full bg-success" style={{ width: `${detail.completeness.percent}%` }} />
                                </div>
                                <ul className="mt-3.5 space-y-[7px] text-[11.5px]">
                                    {detail.completeness.checks.map((check) => (
                                        <li key={check.text} className={`flex gap-1.5 ${check.ok ? 'text-success' : 'text-(--modul-b-warning-fg)'}`}>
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
                    )}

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

            {previewPdf ? <PdfPreviewDialog pdf={previewPdf} title={`${item.id} · ${item.title || meta.code}`} onClose={() => setPreviewPdf(null)} /> : null}

            <NaskahRelationTreeDialog open={treeOpen} onClose={() => setTreeOpen(false)} item={{ ...item, type }} childrenOf={children} parents={parents} relationNodes={relationNodes} asOf={asOf} />

            {pendingDelete ? <DeleteDraftDialog item={item} code={meta.code} busy={pendingDelete.busy} error={pendingDelete.error} onCancel={() => setPendingDelete(null)} onConfirm={confirmDelete} /> : null}

            {renewing ? (
                <NaskahActionModal
                    mode="perpanjang"
                    item={item}
                    code={meta.code}
                    onClose={() => setRenewing(false)}
                    onSuccess={({ data }) => window.location.assign(`${listHref}/${encodeURIComponent(data.kode_dokumen)}`)}
                />
            ) : null}

            <SaveToast flash={flash} code={meta.code} placement="bottom" />
        </div>
    );
}
