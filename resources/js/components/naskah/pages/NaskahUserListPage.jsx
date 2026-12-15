import { useMemo, useState } from 'react';
import Icon from '../../icons/Icon';
import { useToast } from '../../ui/Toast';
import ActiveFilterBar, { describeFilters } from '../list/ActiveFilterBar';
import FilterPanel from '../list/FilterPanel';
import NaskahActionsMenu from '../list/NaskahActionsMenu';
import NaskahViewDrawer from '../list/NaskahViewDrawer';
import NaskahRelationTreeDialog from '../shared/NaskahRelationTreeDialog';
import StatusChipTabs from '../list/StatusChipTabs';
import RenewalBadge from '../shared/RenewalBadge';
import { benefitEvidenceHref } from '../../../lib/modul-c/benefits';
import { buildListExportUrl, downloadExcel } from '../../../lib/modul-c/exportExcel';
import { countFilters, daysLeft, daysUntilDate, EMPTY_FILTERS, EXPIRING_DAYS, formatShortDate, matchesFilters, matchesQuery, STATUS_META, statusOf, TYPE_META, yearOf, endLabel, parentText, RELATION_TREE_HINT } from '../lib/naskah-utils';

const USER_STATUSES = ['aktif', 'akan-berakhir', 'nonaktif'];

const COLUMNS = [
    { key: 'id', label: 'ID', width: '7.7%' },
    { key: 'type', label: 'Jenis', width: '6.1%' },
    { key: 'title', label: 'Judul, mitra & nomor dokumen', width: '43%' },
    { key: 'validity', label: 'Berlaku', width: '13.8%' },
    { key: 'derivatives', label: 'Turunan', width: '10.5%' },
    { key: 'status', label: 'Status', width: '13%' },
    { key: 'actions', label: 'Aksi', width: '5.9%', align: 'right' },
];

/** Urutan kolom per jenis: MoU "Berlaku, Turunan" (2001:12615); PKS "Induk, Berlaku" (2001:15058). */
function columnsFor(type) {
    if (type === 'mou') return COLUMNS;
    const byKey = Object.fromEntries(COLUMNS.map((column) => [column.key, column]));
    return [byKey.id, byKey.type, byKey.title, { key: 'parent', label: 'Induk', width: '10.5%' }, byKey.validity, byKey.status, byKey.actions];
}

/** Cakupan peran: naskah institusi dihitung dalam cakupan semua fakultas. */
function inScope(item, role) {
    if (!role.fakultasIds) return true;
    return item.scope.institutionLevel || item.scope.fakultasIds.some((id) => role.fakultasIds.includes(id));
}

const longDate = (value) => new Intl.DateTimeFormat('id-ID', { day: 'numeric', month: 'long', year: 'numeric', timeZone: 'Asia/Jakarta' }).format(new Date(value));

/**
 * Daftar naskah User (Figma 2001:12615 Dekan; 2001:12838/13080 menu; 2001:13327/13641 drawer;
 * 2001:13947 filter; 2001:14244 Akreditator; 2001:14484 Rektor; 2001:14781 Dekan terkunci).
 * Draft tidak ditampilkan. Hak melihat & mengunduh PDF ditentukan server (`item.canDownload`); datanya terbuka untuk semua.
 */
/**
 * `parents`: naskah induk (MoU) untuk kolom/baris Induk PKS.
 * Panel Komentar Ketidaksesuaian dihapus: tidak ada lagi di Figma KSDAS (150:16110 dst.).
 */
export default function NaskahUserListPage({ type, items, details, role, asOf, options, pdfPages, parents = [], relationNodes = null }) {
    const toast = useToast();
    const meta = TYPE_META[type];
    const [query, setQuery] = useState('');
    const [tab, setTab] = useState('semua');
    const [filters, setFilters] = useState(EMPTY_FILTERS);
    const [filterOpen, setFilterOpen] = useState(false);
    const [filterAnchor, setFilterAnchor] = useState(null);
    const [activeRow, setActiveRow] = useState(null);
    const [viewing, setViewing] = useState(null);
    const [treeOf, setTreeOf] = useState(null);
    const [exporting, setExporting] = useState(false);

    const roleCodes = role.fakultasIds ? options.fakultas.filter((fak) => role.fakultasIds.includes(fak.id)).map((fak) => fak.code) : [];
    const visible = useMemo(() => items.filter((item) => !item.isDraft && (!role.lockedScope || inScope(item, role))), [items, role]);
    const filterCount = countFilters(filters);
    const filterGroups = describeFilters(filters, options, type);
    const columns = columnsFor(type);

    const counts = useMemo(() => {
        const result = {};
        for (const item of visible) {
            const status = statusOf(item, asOf);
            result[status] = (result[status] ?? 0) + 1;
        }
        return result;
    }, [visible, asOf]);

    const years = useMemo(() => {
        const starts = visible.map((item) => yearOf(item.startDate)).filter(Boolean);
        const ends = visible.map((item) => yearOf(item.endDate) ?? yearOf(item.startDate)).filter(Boolean);
        if (!starts.length) return [];
        const min = Math.min(...starts);
        const max = Math.max(...ends);
        return Array.from({ length: max - min + 1 }, (_, index) => min + index);
    }, [visible]);

    const rows = useMemo(
        () =>
            visible.filter((item) => {
                if (!matchesQuery(item, query)) return false;
                if (filterCount) return matchesFilters(item, filters, asOf, { institutionChip: true });
                return tab === 'semua' || statusOf(item, asOf) === tab;
            }),
        [visible, query, tab, filters, filterCount, asOf],
    );

    /** Hak unduh dan teks penjelasnya (Figma 2001:13080 tooltip, 2001:13327/13641 footer drawer). */
    const downloadInfo = (item) => {
        const codes = options.fakultas.filter((fak) => item.scope.fakultasIds.includes(fak.id)).map((fak) => fak.code);
        const owner = codes.length ? `Fakultas ${codes.join(' dan ')}` : 'pemilik naskah';
        if (role.download === 'server') {
            if (!item.hasPdf) return { allowed: false, note: 'Berkas PDF belum diunggah.', hint: 'Berkas PDF belum diunggah.' };
            if (item.canDownload) return { allowed: true, note: 'Anda dapat mengunduh berkas naskah ini.' };
            const readers = [item.scope.prodiIds.length ? 'Kaprodi' : null, options.fakultas.some((fak) => item.scope.fakultasIds.includes(fak.id) && !fak.prodi.some((p) => item.scope.prodiIds.includes(p.id))) ? 'Dekan' : null].filter(Boolean);
            const reason = readers.length
                ? `Dokumen ${meta.code} ini hanya dapat dilihat oleh ${readers.join(', ')} dari unit di naskah dan Rektor.`
                : `Dokumen ${meta.code} tingkat institusi hanya dapat dilihat oleh Rektor.`;
            return { allowed: false, locked: true, note: `${reason} Datanya tetap terbuka.`, hint: reason };
        }
        if (role.download === 'none') return { allowed: false, note: 'Akses Akreditator: naskah dapat dilihat, tetapi tidak dapat diunduh.' };
        if (role.download === 'all') return { allowed: true, note: `Sebagai ${role.user.name}, Anda dapat mengunduh semua naskah.` };
        if (inScope(item, role)) return { allowed: true, note: `${meta.code} ini mencakup ${roleCodes.join(', ')}, jadi bisa Anda unduh.` };
        return { allowed: false, note: `Unduh hanya untuk ${owner} dan Rektor. Anda bisa melihat isi naskah di sini.`, hint: `Hanya bisa diunduh oleh ${owner}. Anda tetap bisa melihat naskah ini.` };
    };

    const downloadFile = (item) => {
        const url = details?.[item.id]?.pdf?.downloadUrl;
        if (url) window.open(url, '_blank');
        else toast.show(`Unduh ${item.id}: berkas belum tersedia.`);
    };

    /**
     * Ekspor Excel naskah yang sedang tampil (BE: GET /modul-c/ekspor/naskah?id=, audit N14). Mengikuti daftar:
     * terbuka untuk semua pengguna login, tidak dipersempit ke prodi (keputusan PM 14/12); Draft tidak ikut.
     */
    const exportList = async () => {
        setExporting(true);
        try {
            await downloadExcel(buildListExportUrl(rows, meta.code));
        } catch (error) {
            toast.show(error.message);
        } finally {
            setExporting(false);
        }
    };

    /** Halaman Bukti Manfaat Modul C untuk naskah ini (audit N10, US-2.15); `action`: 'manfaat' atau 'telusur'. */
    const openBenefit = (item, action) => {
        if (item.dbId) window.location.assign(benefitEvidenceHref('user', item.dbId, action));
        else toast.show(`Manfaat nyata ${item.id}: data naskah belum tersedia.`);
    };

    const actionsFor = (item) => {
        const info = downloadInfo(item);
        if (type === 'ia') return iaActionsFor(item, info);
        const actions = [
            // Ikon Figma KSDAS 594:38429 / 594:38706 (9 Des 2026): mata 17px, pohon relasi 16px, unduh 15px.
            { key: 'view', label: 'Lihat', description: info.locked ? 'Data naskah (dokumen terbatas)' : 'Detail dan pratinjau PDF', icon: '/images/ksdas/menu-eye.png', onSelect: () => setViewing(item) },
            { key: 'tree', label: 'Lihat pohon relasi', description: RELATION_TREE_HINT[type], icon: '/images/ksdas/menu-hierarchy.png', iconSize: 16, onSelect: () => setTreeOf(item) },
        ];
        if (role.download !== 'none') {
            actions.push({
                key: 'download',
                label: 'Unduh Berkas', // Figma KSDAS 150:13976 (dulu "Unduh PDF")
                icon: 'm:downloadBar',
                iconSize: 15,
                dividerBefore: true,
                disabled: !info.allowed,
                disabledHint: info.hint,
                onSelect: () => downloadFile(item),
            });
        }
        return actions;
    };

    /**
     * Menu User IA (Figma KSDAS 594:42603 dalam cakupan, 594:42795 luar cakupan; 9 Des 2026):
     * Lihat, Lihat pohon relasi, Unduh PDF (luar cakupan: abu-abu + gembok + "Hanya untuk Fakultas …"),
     * lalu bagian "Manfaat nyata & bukti asesor" (hanya lihat), yang membuka halaman Bukti Manfaat Modul C (audit N10).
     * Label "Lihat manfaat nyata": tab Kegiatan & Kunjungan ditunda PM (14/12, audit N9).
     */
    const iaActionsFor = (item, info) => {
        const codes = options.fakultas.filter((fak) => item.scope.fakultasIds.includes(fak.id)).map((fak) => fak.code);
        const actions = [
            { key: 'view', label: 'Lihat', description: info.locked ? 'Data naskah (dokumen terbatas)' : 'Detail dan pratinjau PDF', icon: '/images/ksdas/menu-eye.png', iconSize: 17, onSelect: () => setViewing(item) },
            { key: 'tree', label: 'Lihat pohon relasi', description: RELATION_TREE_HINT[type], icon: '/images/ksdas/menu-hierarchy.png', onSelect: () => setTreeOf(item) },
        ];
        if (role.download !== 'none') {
            actions.push({
                key: 'download',
                label: 'Unduh PDF',
                description: info.allowed ? null : info.locked ? 'Dokumen terbatas' : `Hanya untuk ${codes.length ? `Fakultas ${codes.join(' & ')}` : 'pemilik naskah'}`,
                icon: 'm:downloadLine',
                disabled: !info.allowed,
                disabledHint: info.hint,
                onSelect: () => downloadFile(item),
            });
        }
        actions.push(
            { key: 'benefit', label: 'Lihat manfaat nyata', description: 'Hanya lihat', icon: 'm:gift', dividerBefore: true, sectionBefore: 'Manfaat nyata & bukti asesor', onSelect: () => openBenefit(item, 'manfaat') },
            { key: 'trace', label: 'Telusur bukti asesor', description: 'Naskah → manfaat → bukti', icon: 'm:route', onSelect: () => openBenefit(item, 'telusur') },
        );
        return actions;
    };

    const accessDaysLeft = role.access ? daysUntilDate(role.access.to, asOf) : null;

    return (
        <div className="font-inter">
            <div className="flex items-start gap-2">
                <div className="min-w-0">
                    <h1 className="text-[25px] leading-[30px] font-bold text-fg">{meta.title}</h1>
                    <p className="mt-[3px] text-[12px] text-fg-subtle">Daftar naskah {meta.code} yang sudah disimpan (Draft tidak ditampilkan).</p>
                </div>
            </div>

            {role.access ? (
                <div role="note" className="mt-4 rounded-control-sm border border-(--modul-b-banner-border) bg-(--modul-b-banner-bg) px-4 py-3 text-[11.5px] text-(--modul-b-banner-fg)">
                    <p className="font-bold">
                        Akses Akreditator berlaku {longDate(role.access.from)} – {longDate(role.access.to)} (tersisa {accessDaysLeft} hari).
                    </p>
                    <p className="mt-0.5">Anda dapat mencari dan melihat semua naskah kerja sama. Naskah tidak dapat diunduh.</p>
                </div>
            ) : null}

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
                    {filterCount ? <span className="absolute -top-[7px] -right-[7px] inline-flex size-[17px] items-center justify-center rounded-full bg-notify text-[10px] font-bold text-surface">{filterCount}</span> : null}
                </button>
            </div>

            <div className="mt-3.5 flex justify-end">
                <button
                    type="button"
                    onClick={exportList}
                    disabled={exporting}
                    className="h-[34px] rounded-[7px] border border-primary bg-primary px-4 text-[12px] font-bold text-on-primary hover:brightness-110 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-link disabled:cursor-wait disabled:opacity-60"
                >
                    {exporting ? 'Mengekspor…' : 'Ekspor Excel'}
                </button>
            </div>

            {filterCount ? (
                <div className="mt-3.5">
                    <ActiveFilterBar groups={filterGroups} onRemove={(clear) => setFilters((current) => ({ ...current, ...clear }))} onClearAll={() => setFilters(EMPTY_FILTERS)} />
                </div>
            ) : null}

            <section aria-labelledby="judul-daftar-user" className="mt-4 rounded-control border border-border bg-surface px-[19px] pt-[17px] pb-[11px]">
                {!filterCount ? (
                    <div className="mb-[13px]">
                        <StatusChipTabs
                            statuses={USER_STATUSES}
                            counts={counts}
                            total={visible.length}
                            value={tab}
                            onChange={setTab}
                            labelFor={(key) => (key === 'akan-berakhir' ? `Akan berakhir (≤ ${EXPIRING_DAYS} hari)` : STATUS_META[key].label)}
                        />
                    </div>
                ) : null}
                <div className="flex items-baseline justify-between">
                    <h2 id="judul-daftar-user" className="text-[14px] font-bold text-fg">
                        Daftar {meta.code}
                    </h2>
                    <p className="text-[11px] text-fg-subtle" aria-live="polite">
                        Menampilkan {filterCount ? `${rows.length} dari ${visible.length}` : rows.length} {meta.code}
                        {role.lockedScope ? ` · Fakultas ${roleCodes.join(', ')}` : ''}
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
                            rows.map((item) => {
                                const status = statusOf(item, asOf);
                                const derivatives = [item.derivatives.pks ? `${item.derivatives.pks} PKS` : null, item.derivatives.ia ? `${item.derivatives.ia} IA` : null].filter(Boolean);
                                const cells = {
                                    id: (
                                        <td key="id" className="px-2 text-[12px] font-bold text-menu-fg">{item.id}</td>
                                    ),
                                    type: (
                                        <td key="type" className="px-2">
                                            <span className="inline-flex h-4 items-center rounded-full bg-flow-pill-bg px-2 text-[10px] font-bold text-flow-pill-fg">{meta.code}</span>
                                        </td>
                                    ),
                                    title: (
                                        <td key="title" className="px-2">
                                            <span className="block truncate text-[12.5px] font-bold text-fg" title={item.title}>
                                                {item.title}
                                            </span>
                                            <span className="mt-0.5 block truncate text-[11.5px] text-fg-subtle">{item.partner.name}</span>
                                            <span className="block truncate text-[10.5px] text-fg-subtle">{item.documentNumber ?? 'Nomor belum tercatat'}</span>
                                        </td>
                                    ),
                                    validity: (
                                        <td key="validity" className="px-2">
                                            <span className="block text-[12px] font-bold text-menu-fg">{endLabel(item)}</span>
                                            {status === 'akan-berakhir' ? (
                                                <span className="mt-0.5 block text-[11.5px] font-bold text-(--modul-b-warning-fg)">sisa {daysLeft(item, asOf)} hari</span>
                                            ) : (
                                                <span className="mt-0.5 block text-[11.5px] text-fg-subtle">mulai {formatShortDate(item.startDate)}</span>
                                            )}
                                        </td>
                                    ),
                                    derivatives: (
                                        <td key="derivatives" className="px-2">
                                            {derivatives.length ? (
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
                                    ),
                                    parent: (
                                        <td key="parent" className="px-2">
                                            <span className={`text-[11.5px] ${item.parentId ? 'font-bold text-menu-fg' : 'text-fg-subtle'}`}>{parentText(item)}</span>
                                        </td>
                                    ),
                                    status: (
                                        <td key="status" className="px-2">
                                            <span className="flex flex-col items-start gap-1">
                                                <span className={`inline-flex h-[17px] items-center rounded-full px-2 text-[10.5px] font-bold whitespace-nowrap ${STATUS_META[status].tone}`}>{STATUS_META[status].label}</span>
                                                <RenewalBadge item={item} adminView={false} />
                                            </span>
                                        </td>
                                    ),
                                    actions: (
                                        <td key="actions" className="px-2 text-right">
                                            <NaskahActionsMenu label={`Aksi untuk ${item.id}`} actions={actionsFor(item)} size={type === 'ia' ? 'user' : 'md'} onOpenChange={(open) => setActiveRow(open ? item.id : null)} />
                                        </td>
                                    ),
                                };
                                return (
                                    <tr key={item.id} className={`h-[66px] border-b border-divider last:border-b-0 ${activeRow === item.id ? 'bg-(--modul-b-row-active)' : ''}`}>
                                        {columns.map((column) => cells[column.key])}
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
            </section>

            {filterOpen ? (
                <FilterPanel
                    open
                    anchor={filterAnchor}
                    applied={filters}
                    onApply={(next) => {
                        setFilters(next);
                        setTab('semua');
                        setFilterOpen(false);
                    }}
                    onClose={() => setFilterOpen(false)}
                    typeCode={meta.code}
                    institutionNote="pilih satu atau lebih"
                    years={years}
                    options={options}
                    showDerivatives
                    type={type}
                    statuses={USER_STATUSES}
                    showProdi={false}
                    institutionChip
                    lockedFakultasIds={role.lockedScope ? role.fakultasIds : null}
                    lockedNote={role.lockedScope ? `Terkunci sesuai cakupan Anda (${role.user.name}).` : null}
                    yearIcon="calendar"
                    yearHint={false}
                />
            ) : null}

            {viewing ? (
                <NaskahViewDrawer
                    type={type}
                    item={viewing}
                    detail={details[viewing.id] ?? null}
                    parent={viewing.parentId ? (parents.find((row) => row.id === viewing.parentId) ?? { id: viewing.parentId, title: null }) : null}
                    asOf={asOf}
                    options={options}
                    pages={pdfPages[viewing.id] ?? 1}
                    download={downloadInfo(viewing)}
                    onClose={() => setViewing(null)}
                    onDownload={() => downloadFile(viewing)}
                    onRelationTree={() => setTreeOf(viewing)}
                />
            ) : null}

            <NaskahRelationTreeDialog
                open={Boolean(treeOf)}
                onClose={() => setTreeOf(null)}
                item={treeOf ? { ...treeOf, type } : null}
                childrenOf={treeOf ? (details[treeOf.id]?.children ?? []).filter((child) => !child.isDraft) : []}
                parents={parents}
                relationNodes={relationNodes}
                asOf={asOf}
            />
        </div>
    );
}
