import { useEffect, useMemo, useState } from 'react';
import Icon from '../../icons/Icon';
import { useToast } from '../../ui/Toast';
import Pagination from '../../ui/Pagination';
import ActiveFilterBar, { describeFilters } from '../list/ActiveFilterBar';
import FilterPanel from '../list/FilterPanel';
import NaskahActionsMenu from '../list/NaskahActionsMenu';
import SaveToast from '../shared/SaveToast';
import NaskahActionModal from '../shared/NaskahActionModal';
import DeleteDraftDialog from '../shared/DeleteDraftDialog';
import StatusChipTabs from '../list/StatusChipTabs';
import { clearFlash, deleteItem, loadItems, loadListState, peekFlash, saveListState } from '../lib/naskah-store';
import { deleteNaskahFromApi } from '../../../lib/modul-b-api';
import { benefitEvidenceHref } from '../../../lib/modul-c/benefits';
import { buildListExportUrl, downloadExcel } from '../../../lib/modul-c/exportExcel';
import RenewalBadge, { renewalId, visibleRenewal } from '../shared/RenewalBadge';
import { countFilters, daysLeft, EMPTY_FILTERS, endLabel, formatShortDate, matchesFilters, matchesQuery, parentText, STATUS_META, STATUS_ORDER, statusOf, TYPE_META, yearOf } from '../lib/naskah-utils';

/**
 * Menu ⋮ daftar Admin, sama untuk MoU, PKS, dan IA (Figma KSDAS terbaru, 9 Des 2026):
 * MoU 594:24927 Draf, 594:25511 Aktif, 594:25227 Akan berakhir, 594:25773 Nonaktif;
 * PKS 594:29828, 594:30107, 594:30382, 594:30635; IA 594:34232, 594:34413, 594:34585, 594:34797.
 * - Draft: Lanjutkan Draft, Hapus.
 * - Aktif / Akan berakhir: Adendum (dokumen masih berlaku, diubah dengan unggah dokumen baru), Edit, Lihat Detail.
 * - Nonaktif: Lihat Detail, Perpanjang (masa berlaku habis, diperpanjang lagi). Naskah yang sudah diperpanjang
 *   (audit #8, satu naskah hanya sekali) tidak lagi punya Perpanjang: diganti "Lanjutkan perpanjangan" (perpanjangan
 *   masih Draft) atau "Lihat perpanjangan".
 * IA menambah bagian "Manfaat nyata & bukti asesor" di semua status.
 * Adendum membuka form adendum (Figma 594:44554). Perpanjang membuka modal API bila `useApi` aktif; di data mock memberi toast.
 * Edit membuka form Edit (koreksi data, Figma 594:46324).
 * Bagian Manfaat nyata membuka halaman Bukti Manfaat Modul C untuk naskah itu (benefitEvidenceHref, audit N10, US-2.15).
 * "Catat kegiatan / kunjungan" tidak ditampilkan: tab Kegiatan ditunda PM (14/12, audit N9).
 */
function actionsFor(status, handlers, type) {
    if (type !== 'ia') return adminActionsFor(status, handlers);
    const open = (action) => () => handlers.onBenefit(action);
    return [
        ...adminActionsFor(status, handlers),
        { key: 'benefit', label: 'Catat manfaat nyata', icon: 'm:graduationCap', feature: true, dividerBefore: true, sectionBefore: 'Manfaat nyata & bukti asesor', onSelect: open('manfaat') },
        { key: 'evidence', label: 'Unggah bukti dukung', icon: 'm:upload', feature: true, onSelect: open('bukti') },
        { key: 'trace', label: 'Telusur bukti asesor', icon: 'm:route', feature: true, onSelect: open('telusur') },
    ];
}

function adminActionsFor(status, { onDetail, onDelete, onContinueDraft, onAddendum, onEdit, onRenew, renewal, onOpenRenewal }) {
    if (status === 'draft') {
        return [
            { key: 'draft', label: 'Lanjutkan Draft', icon: 'm:pencilLine', onSelect: onContinueDraft },
            { key: 'delete', label: 'Hapus', icon: 'm:trashLine', tone: 'danger', dividerBefore: true, onSelect: onDelete },
        ];
    }
    const detail = { key: 'detail', label: 'Lihat Detail', icon: '/images/ksdas/menu-eye.png', iconSize: 17, minor: true, onSelect: onDetail };
    if (status === 'nonaktif') {
        if (renewal) {
            const label = renewal === 'Proses perpanjangan' ? 'Lanjutkan perpanjangan' : 'Lihat perpanjangan';
            return [detail, { key: 'renewal', label, icon: '/images/ksdas/menu-perpanjang.png', dividerBefore: true, onSelect: onOpenRenewal }];
        }
        return [detail, { key: 'renew', label: 'Perpanjang', icon: '/images/ksdas/menu-perpanjang.png', dividerBefore: true, onSelect: onRenew }];
    }
    return [
        { key: 'addendum', label: 'Adendum', icon: '/images/ksdas/menu-adendum.png', onSelect: onAddendum },
        { key: 'edit', label: 'Edit', icon: '/images/ksdas/menu-edit.png', iconSize: 20, minor: true, dividerBefore: true, onSelect: onEdit },
        { ...detail, dividerBefore: true },
    ];
}

function derivativeLabel(item) {
    const parts = [];
    if (item.derivatives.pks) parts.push(`${item.derivatives.pks} PKS`);
    if (item.derivatives.ia) parts.push(`${item.derivatives.ia} IA`);
    return parts;
}

/** Label tambahan hasil impor (Figma 2001:4244). */
const FLAG_META = {
    'perlu-pdf': { label: 'Perlu PDF', tone: 'bg-warning-soft text-(--modul-b-warning-fg)' },
    'belum-lengkap': { label: 'Belum lengkap', tone: 'bg-badge-inactive-bg text-danger' },
};

const COLUMNS = [
    { key: 'id', label: 'ID', width: '7.7%' },
    { key: 'type', label: 'Jenis', width: '6.1%' },
    { key: 'title', label: 'Judul & mitra', width: '45.9%' },
    { key: 'derivatives', label: 'Turunan', width: '10.1%' }, // PKS/IA: "Induk" (lihat columnsFor)
    { key: 'validity', label: 'Berlaku', width: '13.8%' },
    { key: 'status', label: 'Status', width: '11.9%' },
    { key: 'actions', label: 'Aksi', width: '4.5%', align: 'right' },
];

/** Kolom per jenis: MoU menampilkan Turunan, PKS/IA menampilkan Induk (Figma 2001:4576). */
const columnsFor = (type) => COLUMNS.map((column) => (column.key === 'derivatives' && type !== 'mou' ? { ...column, label: 'Induk' } : column));

/** Tombol sekunder/utama toolbar (Figma: tinggi 34, radius 7, Inter Bold 12). */
function ToolbarButton({ primary, children, onClick, disabled = false }) {
    return (
        <button
            type="button"
            onClick={onClick}
            disabled={disabled}
            className={`h-[34px] rounded-[7px] border px-4 text-[12px] font-bold whitespace-nowrap focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-link disabled:cursor-wait disabled:opacity-60 ${
                primary ? 'border-primary bg-primary text-on-primary hover:brightness-110' : 'border-border bg-surface text-menu-fg hover:bg-surface-muted'
            }`}
        >
            {children}
        </button>
    );
}

/** Jumlah baris per halaman (sama dengan Riwayat admin). */
const PAGE_SIZE = 10;

/**
 * Daftar naskah Admin (Figma 2001:6/2001:44 dan state-nya). Saat ini dipakai untuk MoU;
 * dirancang agar PKS/IA cukup memakai `type` lain (TASK § 7 Langkah 3.6–3.7).
 */
export default function NaskahListPage({ type, items: initialItems, asOf, options, detailBase, useApi = false }) {
    const toast = useToast();
    const meta = TYPE_META[type];
    const [filterAnchor, setFilterAnchor] = useState(null);
    // Ketika useApi = true, data diambil langsung dari PostgreSQL (via Livewire).
    const [items, setItems] = useState(() => (useApi ? initialItems : loadItems(type, initialItems)));
    // Toast hasil simpan: dibaca saat render, dihapus dari sessionStorage di effect (aman untuk StrictMode).
    const [flash, setFlash] = useState(() => peekFlash());
    useEffect(() => clearFlash(), []);
    const highlightIds = flash ? (flash.ids ?? (flash.kind !== 'deleted' ? [flash.id] : [])) : [];
    const highlightDraft = flash?.kind === 'draft' || flash?.kind === 'downgraded';
    // Filter dipulihkan saat kembali dari Detail (BUG-039), kecuali ada naskah yang baru disimpan: naskah itu harus terlihat.
    const [restored] = useState(() => (highlightIds.length ? null : loadListState(type, detailBase)));
    const [query, setQuery] = useState(restored?.query ?? '');
    const [tab, setTab] = useState(restored?.tab ?? 'semua');
    const [filters, setFilters] = useState({ ...EMPTY_FILTERS, ...restored?.filters });
    const [filterOpen, setFilterOpen] = useState(false);
    const [activeRow, setActiveRow] = useState(null);
    const [actionModal, setActionModal] = useState(null);
    // Konfirmasi Hapus Draft (BUG-026): { item, busy, error }.
    const [pendingDelete, setPendingDelete] = useState(null);
    const [exporting, setExporting] = useState(false);

    const filterCount = countFilters(filters);
    const filterGroups = describeFilters(filters, options, type);
    const columns = columnsFor(type);

    const counts = useMemo(() => {
        const result = {};
        for (const item of items) {
            const status = statusOf(item, asOf);
            result[status] = (result[status] ?? 0) + 1;
        }
        return result;
    }, [items, asOf]);

    const years = useMemo(() => {
        if (!items.length) return [];
        const starts = items.map((item) => yearOf(item.startDate)).filter(Boolean);
        const ends = items.map((item) => yearOf(item.endDate) ?? yearOf(item.startDate)).filter(Boolean);
        if (!starts.length || !ends.length) return [];
        const min = Math.min(...starts);
        const max = Math.max(...ends);
        return Array.from({ length: max - min + 1 }, (_, index) => min + index);
    }, [items]);

    const rows = useMemo(
        () =>
            items.filter((item) => {
                if (!matchesQuery(item, query)) return false;
                if (filterCount) return matchesFilters(item, filters, asOf);
                return tab === 'semua' || statusOf(item, asOf) === tab;
            }),
        [items, query, tab, filters, filterCount, asOf],
    );

    // Paginasi (BUG-018). `pageState.key` berubah saat pencarian/tab/filter berubah, jadi daftar kembali ke halaman 1.
    // Saat baru kembali dari form, buka halaman yang memuat naskah yang baru disimpan.
    const listKey = JSON.stringify([query, tab, filters]);
    const [pageState, setPageState] = useState(() => {
        const index = rows.findIndex((item) => highlightIds.includes(item.id));
        return { key: listKey, page: index < 0 ? (restored?.page ?? 1) : Math.floor(index / PAGE_SIZE) + 1 };
    });
    const pageCount = Math.max(1, Math.ceil(rows.length / PAGE_SIZE));
    const page = pageState.key === listKey ? Math.min(pageState.page, pageCount) : 1;
    useEffect(() => saveListState(type, { query, tab, filters, page }), [type, query, tab, filters, page]);
    const pageRows = rows.slice((page - 1) * PAGE_SIZE, page * PAGE_SIZE);

    const notYet = (what) => toast.show(`${what}: halaman ini dikerjakan pada langkah berikutnya.`);

    const confirmDelete = async () => {
        const item = pendingDelete?.item;
        if (!item || pendingDelete.busy) return;
        if (useApi && item.dbId) {
            setPendingDelete((current) => ({ ...current, busy: true, error: '' }));
            try {
                await deleteNaskahFromApi(item.dbId);
                setItems((list) => list.filter((row) => row.id !== item.id));
                setPendingDelete(null);
                toast.show(`${item.id} berhasil dihapus.`);
            } catch (err) {
                setPendingDelete((current) => ({ ...current, busy: false, error: err.message || `Gagal menghapus ${item.id}.` }));
            }
            return;
        }
        deleteItem(type, item.id);
        setItems((list) => list.filter((row) => row.id !== item.id));
        setPendingDelete(null);
        toast.show(`${item.id} dihapus (simulasi, data mock).`);
    };

    const handlers = (item) => ({
        onDetail: () => window.location.assign(`${detailBase}/${encodeURIComponent(item.id)}`),
        onNotYet: (what) => notYet(`${what} ${item.id}`),
        // Halaman Bukti Manfaat memakai id database naskah; data contoh (tanpa dbId) belum bisa dibuka.
        onBenefit: (action) => (item.dbId ? window.location.assign(benefitEvidenceHref('admin', item.dbId, action)) : notYet(`Manfaat nyata ${item.id}`)),
        onRenew: () => (useApi && item.dbId ? setActionModal({ mode: 'perpanjang', item }) : notYet(`Perpanjang ${item.id}`)),
        renewal: visibleRenewal(item),
        onOpenRenewal: () => {
            const target = encodeURIComponent(renewalId(item, items));
            window.location.assign(item.renewalStatus === 'Proses perpanjangan' ? `${detailBase}/${target}/lanjutkan-draf` : `${detailBase}/${target}`);
        },
        onContinueDraft: () => window.location.assign(`${detailBase}/${encodeURIComponent(item.id)}/lanjutkan-draf`),
        onAddendum: () => window.location.assign(`${detailBase}/${encodeURIComponent(item.id)}/adendum`),
        onEdit: () => window.location.assign(`${detailBase}/${encodeURIComponent(item.id)}/edit`),
        onDelete: () => setPendingDelete({ item, busy: false, error: '' }),
    });

    const applyFilters = (next) => {
        setFilters(next);
        setTab('semua');
        setFilterOpen(false);
    };

    /** Ekspor Excel naskah yang sedang tampil (BE: GET /modul-c/ekspor/naskah?id=, audit N14). Draft tidak ikut. */
    const exportList = async () => {
        // Data contoh di sessionStorage tidak punya id database, jadi tidak bisa diekspor.
        if (!useApi) {
            notYet('Ekspor Excel');
            return;
        }
        setExporting(true);
        try {
            await downloadExcel(buildListExportUrl(rows, meta.code));
        } catch (error) {
            toast.show(error.message);
        } finally {
            setExporting(false);
        }
    };

    return (
        <div className="font-inter">
            <div className="flex items-start gap-2">
                <div className="min-w-0">
                    <h1 className="text-[25px] leading-[30px] font-bold text-fg">{meta.title}</h1>
                    <p className="mt-[3px] text-[12px] text-fg-subtle">Daftar semua naskah {meta.code}. Data contoh dari Data Kerja Sama AMI TA 25/26 (rev IV).</p>
                </div>
            </div>

            <div className="mt-[19px] flex gap-2.5">
                <label className="relative block h-[38px] flex-1">
                    <span className="sr-only">Cari {meta.code}</span>
                    <Icon name="search" size={13} className="pointer-events-none absolute top-1/2 left-[13px] -translate-y-1/2 text-fg-subtle" />
                    <input
                        type="search"
                        value={query}
                        onChange={(event) => setQuery(event.target.value)}
                        placeholder={`Cari nomor, judul, atau mitra ${meta.code}`}
                        className="h-full w-full rounded-[7px] border border-border bg-surface pr-3 pl-[35px] text-[12.5px] text-menu-fg placeholder:text-fg-subtle focus:border-link focus:ring-2 focus:ring-link/30 focus:outline-none"
                    />
                </label>
                <button
                    ref={setFilterAnchor}
                    type="button"
                    aria-label={`Filter ${meta.code}${filterCount ? ` (${filterCount} aktif)` : ''}`}
                    aria-haspopup="dialog"
                    aria-expanded={filterOpen}
                    onClick={() => setFilterOpen(true)}
                    className={`relative inline-flex size-[38px] items-center justify-center rounded-[7px] border focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-link ${
                        filterCount || filterOpen ? 'border-primary bg-primary text-on-primary' : 'border-border bg-surface text-fg hover:bg-surface-muted'
                    }`}
                >
                    <Icon name="filter" size={14} />
                    {filterCount ? (
                        <span className="absolute -top-[7px] -right-[7px] inline-flex size-[17px] items-center justify-center rounded-full bg-notify text-[10px] leading-none font-bold text-surface">{filterCount}</span>
                    ) : null}
                </button>
            </div>

            <div className="mt-3.5 flex justify-end gap-2.5">
                <ToolbarButton onClick={exportList} disabled={exporting}>
                    {exporting ? 'Mengekspor…' : 'Ekspor Excel'}
                </ToolbarButton>
                <ToolbarButton onClick={() => window.location.assign(`${detailBase}/impor`)}>Impor Excel</ToolbarButton>
                <ToolbarButton primary onClick={() => window.location.assign(`${detailBase}/catat`)}>
                    + Catat {meta.code}
                </ToolbarButton>
            </div>

            {filterCount ? (
                <div className="mt-3.5">
                    <ActiveFilterBar groups={filterGroups} onRemove={(clear) => setFilters((current) => ({ ...current, ...clear }))} onClearAll={() => setFilters(EMPTY_FILTERS)} />
                </div>
            ) : null}

            <section aria-labelledby="judul-daftar" className="mt-4 rounded-control border border-border bg-surface px-[19px] pt-[17px] pb-[11px]">
                {!filterCount ? (
                    <div className="mb-[13px]">
                        <StatusChipTabs statuses={STATUS_ORDER} counts={counts} total={items.length} value={tab} onChange={setTab} />
                    </div>
                ) : null}
                <div className="flex items-baseline justify-between">
                    <h2 id="judul-daftar" className="text-[14px] font-bold text-fg">
                        Daftar {meta.code}
                    </h2>
                    <p className="text-[11px] text-fg-subtle" aria-live="polite">
                        Total {filterCount ? `${rows.length} dari ${items.length}` : rows.length} {meta.code}
                    </p>
                </div>

                <table className="mt-2 w-full table-fixed border-collapse">
                    <caption className="sr-only">Daftar {meta.code}</caption>
                    <colgroup>
                        {columns.map((column) => (
                            <col key={column.key} style={{ width: column.width }} />
                        ))}
                    </colgroup>
                    <thead>
                        <tr className="h-[30px] border-b border-divider">
                            {columns.map((column) => (
                                <th key={column.key} scope="col" className={`px-2 text-[11px] font-normal text-fg-subtle ${column.align === 'right' ? 'text-right' : 'text-left'}`}>
                                    {column.label}
                                </th>
                            ))}
                        </tr>
                    </thead>
                    <tbody>
                        {rows.length ? (
                            pageRows.map((item) => {
                                const status = statusOf(item, asOf);
                                const derivatives = derivativeLabel(item);
                                const left = daysLeft(item, asOf);
                                return (
                                    <tr
                                        key={item.id}
                                        className={`h-[52px] border-b border-divider last:border-b-0 ${
                                            activeRow === item.id
                                                ? 'bg-(--modul-b-row-active)'
                                                : highlightIds.includes(item.id)
                                                  ? highlightDraft
                                                      ? 'bg-(--modul-b-row-draft-bg) shadow-[inset_3px_0_0_var(--modul-b-row-draft-bar)]'
                                                      : 'bg-(--modul-b-row-new-bg) shadow-[inset_3px_0_0_var(--modul-b-row-new-bar)]'
                                                  : ''
                                        }`}
                                    >
                                        <td className="px-2 text-[12px] font-bold text-menu-fg">{item.id}</td>
                                        <td className="px-2">
                                            <span className="inline-flex h-4 items-center rounded-full bg-flow-pill-bg px-2 text-[10px] font-bold text-flow-pill-fg">{meta.code}</span>
                                        </td>
                                        <td className="px-2">
                                            <span className="flex items-center gap-1.5">
                                                <span className="truncate text-[12.5px] font-bold text-fg" title={item.title}>
                                                    {item.title || '(Judul belum diisi)'}
                                                </span>
                                                {highlightIds.includes(item.id) ? <span className="shrink-0 rounded-full bg-badge-active-bg px-1.5 text-[10px] font-bold text-fg-subtle">Baru</span> : null}
                                                {(item.flags ?? []).map((flag) => (
                                                    <span key={flag} className={`shrink-0 rounded-full px-1.5 text-[10px] font-bold ${FLAG_META[flag]?.tone ?? ''}`}>
                                                        {FLAG_META[flag]?.label ?? flag}
                                                    </span>
                                                ))}
                                            </span>
                                            <span className="mt-0.5 block truncate text-[11.5px] text-fg-subtle" title={item.partner.name}>
                                                {item.partner.name}
                                            </span>
                                        </td>
                                        <td className="px-2">
                                            {type !== 'mou' ? (
                                                <span className={`text-[11.5px] ${item.parentId ? 'font-bold text-menu-fg' : 'text-fg-subtle'}`}>{parentText(item)}</span>
                                            ) : derivatives.length ? (
                                                <span className="flex flex-wrap gap-1">
                                                    {derivatives.map((text) => (
                                                        <span key={text} className="inline-flex h-[19px] items-center rounded-full border border-(--modul-b-chip-border) bg-(--modul-b-chip-bg) px-2 text-[11.5px] font-bold text-(--modul-b-chip-fg)">
                                                            {text}
                                                        </span>
                                                    ))}
                                                </span>
                                            ) : (
                                                <span className="text-[11.5px] text-fg-subtle">Belum ada</span>
                                            )}
                                        </td>
                                        <td className="px-2">
                                            <span className="block text-[12px] font-bold text-menu-fg">{endLabel(item)}</span>
                                            {!item.startDate ? (
                                                <span className="mt-0.5 block text-[11.5px] text-danger">Tanggal belum diisi</span>
                                            ) : status === 'akan-berakhir' ? (
                                                <span className="mt-0.5 block text-[11.5px] font-bold text-(--modul-b-warning-fg)">sisa {left} hari</span>
                                            ) : (
                                                <span className="mt-0.5 block text-[11.5px] text-fg-subtle">mulai {formatShortDate(item.startDate)}</span>
                                            )}
                                        </td>
                                        <td className="px-2">
                                            <span className="flex flex-col items-start gap-1">
                                                <span className={`inline-flex h-[17px] items-center rounded-full px-2 text-[10.5px] font-bold whitespace-nowrap ${STATUS_META[status].tone}`}>{STATUS_META[status].label}</span>
                                                <RenewalBadge item={item} />
                                            </span>
                                        </td>
                                        <td className="px-2 text-right">
                                            <NaskahActionsMenu
                                                label={`Aksi untuk ${item.id}`}
                                                actions={actionsFor(status, handlers(item), type)}
                                                size="sm"
                                                onOpenChange={(open) => setActiveRow(open ? item.id : null)} />
                                        </td>
                                    </tr>
                                );
                            })
                        ) : (
                            <tr>
                                <td colSpan={columns.length} className="px-4 py-10 text-center text-[12.5px] text-fg-subtle">
                                    Tidak ada {meta.code} yang cocok dengan pencarian atau filter.
                                </td>
                            </tr>
                        )}
                    </tbody>
                </table>
                {rows.length > PAGE_SIZE ? (
                    <div className="-mx-5 border-t border-divider">
                        <Pagination page={page} pageSize={PAGE_SIZE} total={rows.length} onPageChange={(next) => setPageState({ key: listKey, page: next })} noun={meta.code} />
                    </div>
                ) : null}
            </section>

            <SaveToast
                flash={flash}
                code={meta.code}
                detailHref={flash ? `${detailBase}/${encodeURIComponent(flash.id)}` : '#'}
                draftHref={flash ? `${detailBase}/${encodeURIComponent(flash.id)}/lanjutkan-draf` : '#'}
                onClose={() => setFlash(null)}
                onAction={(action) => notYet(action)}
            />

            {pendingDelete ? (
                <DeleteDraftDialog
                    item={pendingDelete.item}
                    code={meta.code}
                    busy={pendingDelete.busy}
                    error={pendingDelete.error}
                    onCancel={() => setPendingDelete(null)}
                    onConfirm={confirmDelete}
                />
            ) : null}

            {actionModal ? (
                <NaskahActionModal
                    mode={actionModal.mode}
                    item={actionModal.item}
                    code={meta.code}
                    onClose={() => setActionModal(null)}
                    onSuccess={({ mode, data }) => {
                        setActionModal(null);
                        if (mode === 'adendum') {
                            toast.show(`Adendum untuk ${actionModal.item.id} berhasil disimpan.`);
                        } else {
                            toast.show(`Perpanjangan ${data.kode_dokumen} berhasil dibuat.`);
                            window.location.reload();
                        }
                    }}
                />
            ) : null}

            {filterOpen ? (
                <FilterPanel
                    open
                    anchor={filterAnchor}
                    applied={filters}
                    onApply={applyFilters}
                    onClose={() => setFilterOpen(false)}
                    typeCode={meta.code}
                    institutionNote={`${meta.code} tingkat institusi ikut tampil`}
                    years={years}
                    options={options}
                    showDerivatives
                    type={type}
                />
            ) : null}
        </div>
    );
}
