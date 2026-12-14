import { Fragment, useMemo, useState } from 'react';
import UiIcon from '../../components/icons/UiIcon';
import Button from '../../components/ui/Button';
import Listbox from '../../components/ui/Listbox';
import Pagination from '../../components/ui/Pagination';
import RowActionsMenu from '../../components/ui/RowActionsMenu';
import { useToast } from '../../components/ui/Toast';
import { formatShortDate } from '../../lib/format';
import { GuideConfirmDialog, GuideFormDialog, GuideReadDialog } from './GuideDialogs';
import { audienceLabel, audiences, deleteGuide, saveGuide, setGuideStatus, statusLabel } from './guides';

const PAGE_SIZE = 6;

const flow = [
    { code: 'MoU', caption: 'Payung institut (5 tahun · hanya lihat)' },
    { code: 'PKS', caption: 'Tingkat fakultas/prodi (unduh PDF sesuai unit)' },
    { code: 'IA', caption: 'Bukti kegiatan nyata (magang, riset, kuliah)' },
];

const statusOptions = [
    { value: 'all', label: 'Semua Status' },
    { value: 'Active', label: 'Aktif' },
    { value: 'Archived', label: 'Arsip' },
];

function FlowStrip() {
    return (
        <section aria-label="Alur singkat naskah kerja sama" className="mt-4 rounded-tile border border-border-soft bg-surface px-5 py-3.5">
            <p className="text-[11px] font-bold tracking-[0.3px] text-fg-subtle uppercase">Alur singkat naskah kerja sama</p>
            <ol className="mt-2 flex flex-col gap-2 lg:flex-row lg:items-center lg:justify-between lg:gap-4">
                {flow.map((step, index) => (
                    <Fragment key={step.code}>
                        {index > 0 ? (
                            <li aria-hidden="true" className="hidden text-fg-subtle lg:block">
                                <UiIcon name="arrowRight" size={16} strokeWidth={1.6} />
                            </li>
                        ) : null}
                        <li className="flex items-center gap-2.5 text-[12.5px]">
                            <span aria-hidden="true" className="flex size-5 shrink-0 items-center justify-center rounded-full bg-surface-selected text-[11px] font-bold text-fg">
                                {index + 1}
                            </span>
                            <span className="text-fg-subtle">
                                <strong className="mr-1 text-fg">{step.code}</strong> {step.caption}
                            </span>
                        </li>
                    </Fragment>
                ))}
            </ol>
        </section>
    );
}

function AudienceBadge({ guide }) {
    const highlighted = guide.audience === 'admin_biro' && guide.status === 'Active';
    return (
        <span className={`inline-flex h-6 items-center rounded-[6px] px-2.5 text-[11px] font-bold whitespace-nowrap ${highlighted ? 'bg-surface-selected text-fg' : 'bg-bg text-fg-subtle'}`}>
            {audienceLabel(guide.audience)}
        </span>
    );
}

function StatusBadge({ status }) {
    const active = status === 'Active';
    return (
        <span
            className={`inline-flex h-6 items-center gap-1.5 rounded-full border px-2.5 text-[11px] font-bold ${active ? 'border-success/25 bg-badge-active-bg text-badge-active-fg' : 'border-border-soft bg-bg text-fg-subtle'}`}
        >
            <span aria-hidden="true" className="size-1.5 rounded-full bg-current" />
            {statusLabel(status)}
        </span>
    );
}

/**
 * Panduan & SOP (PanduanSOP_Admin&User.pdf): alur naskah, pencarian & filter, tabel 6 baris per halaman.
 * Admin: tambah, ubah, arsipkan/aktifkan, hapus. User: baca & unduh; server hanya mengirim panduan
 * aktif yang bukan untuk Admin Biro.
 */
export default function PanduanSopView({ guides: initialGuides = [], role }) {
    const toast = useToast();
    const isAdmin = role === 'admin';
    const [guides, setGuides] = useState(initialGuides);
    const [query, setQuery] = useState('');
    const [audience, setAudience] = useState('all');
    const [status, setStatus] = useState('all');
    const [page, setPage] = useState(1);
    const [dialog, setDialog] = useState(null); // { kind: 'read'|'form'|'archive'|'activate'|'delete', guide? }

    const audienceOptions = useMemo(() => [{ value: 'all', label: 'Semua Sasaran' }, ...audiences.filter((item) => isAdmin || item.value !== 'admin_biro')], [isAdmin]);

    const rows = useMemo(() => {
        const q = query.trim().toLowerCase();
        return guides.filter(
            (guide) =>
                (audience === 'all' || guide.audience === audience) &&
                (status === 'all' || guide.status === status) &&
                (!q || [guide.title, guide.summary, guide.content].some((text) => (text ?? '').toLowerCase().includes(q))),
        );
    }, [guides, query, audience, status]);

    const pageCount = Math.max(1, Math.ceil(rows.length / PAGE_SIZE));
    const currentPage = Math.min(page, pageCount);
    const pageRows = rows.slice((currentPage - 1) * PAGE_SIZE, currentPage * PAGE_SIZE);
    const activeCount = rows.filter((guide) => guide.status === 'Active').length;
    const noun = isAdmin ? `panduan (${activeCount} aktif · ${rows.length - activeCount} arsip)` : 'panduan aktif';
    const columnCount = isAdmin ? 5 : 3;

    const resetPage = (setter) => (value) => {
        setter(value);
        setPage(1);
    };

    /** Terapkan daftar terbaru dari server lalu tutup dialog. Galat dibiarkan naik ke dialog. */
    const apply = async (promise, message) => {
        setGuides(await promise);
        setDialog(null);
        toast.show(message);
    };

    const save = async (data) => {
        const guide = dialog.guide;
        await apply(saveGuide(guide?.id, data), guide ? 'Panduan diperbarui.' : 'Panduan ditambahkan.');
        if (!guide) setPage(1);
    };

    const confirm = () => {
        const { kind, guide } = dialog;
        if (kind === 'delete') return apply(deleteGuide(guide.id), 'Panduan dihapus.');
        return kind === 'archive' ? apply(setGuideStatus(guide.id, 'Archived'), 'Panduan diarsipkan.') : apply(setGuideStatus(guide.id, 'Active'), 'Panduan diaktifkan kembali.');
    };

    const rowActions = (guide) => [
        { key: 'edit', label: 'Ubah Panduan', uiIcon: 'pencil', onSelect: () => setDialog({ kind: 'form', guide }) },
        guide.status === 'Active'
            ? { key: 'archive', label: 'Arsipkan', uiIcon: 'archive', onSelect: () => setDialog({ kind: 'archive', guide }) }
            : { key: 'activate', label: 'Aktifkan Kembali', uiIcon: 'rotateCcw', onSelect: () => setDialog({ kind: 'activate', guide }) },
        { key: 'delete', label: 'Hapus Panduan', uiIcon: 'trash', tone: 'danger', separated: true, onSelect: () => setDialog({ kind: 'delete', guide }) },
    ];

    const th = 'px-4 py-3.5 font-bold';
    const closeDialog = () => setDialog(null);

    return (
        <>
            <div className="mt-2 flex flex-wrap items-center justify-between gap-3">
                <div className="min-w-0">
                    <h1 className="text-[24px] leading-8 font-extrabold text-fg">Panduan &amp; SOP</h1>
                    <p className="mt-0.5 text-[12.5px] text-fg-subtle">
                        {isAdmin ? 'Kelola panduan kerja sama dan SOP resmi agar mudah dipahami oleh seluruh pengguna.' : 'Panduan ringkas penggunaan sistem kerja sama IT Del sesuai peran Anda.'}
                    </p>
                </div>
                {isAdmin ? (
                    <Button size="sm" onClick={() => setDialog({ kind: 'form' })}>
                        <UiIcon name="plus" size={15} /> Tambah Panduan
                    </Button>
                ) : null}
            </div>

            <FlowStrip />

            <div className={`mt-4 grid gap-2.5 ${isAdmin ? 'sm:grid-cols-2 lg:grid-cols-[minmax(0,1fr)_200px_180px]' : 'sm:grid-cols-[minmax(0,1fr)_220px]'}`}>
                <label className={`relative block ${isAdmin ? 'sm:col-span-2 lg:col-span-1' : ''}`}>
                    <span className="sr-only">Cari panduan</span>
                    <UiIcon name="search" size={15} className="pointer-events-none absolute top-1/2 left-3 -translate-y-1/2 text-fg-subtle" />
                    <input
                        type="search"
                        value={query}
                        onChange={(event) => resetPage(setQuery)(event.target.value)}
                        placeholder="Cari judul panduan atau topik SOP..."
                        className="h-10 w-full rounded-control-sm border border-border-input bg-surface pr-3 pl-9 text-[12.5px] text-fg-ink placeholder:text-fg-subtle focus:border-primary focus:ring-2 focus:ring-link/25 focus:outline-none"
                    />
                </label>
                <Listbox ariaLabel="Filter sasaran" value={audience} onChange={resetPage(setAudience)} options={audienceOptions} />
                {isAdmin ? <Listbox ariaLabel="Filter status" value={status} onChange={resetPage(setStatus)} options={statusOptions} /> : null}
            </div>

            <section aria-label="Daftar panduan" className="mt-4 overflow-hidden rounded-tile border border-border-soft bg-surface">
                <div className="overflow-x-auto">
                    <table className={`w-full border-collapse text-left ${isAdmin ? 'min-w-[860px]' : 'min-w-[680px]'}`}>
                        <caption className="sr-only">Daftar panduan dan SOP beserta sasaran dan lampirannya</caption>
                        <thead>
                            <tr className="border-b border-divider bg-bg/40 text-[11.5px] text-fg-subtle">
                                <th scope="col" className="px-5 py-3.5 font-bold">
                                    Panduan &amp; SOP
                                </th>
                                <th scope="col" className={`w-[150px] ${th}`}>
                                    Sasaran
                                </th>
                                {isAdmin ? (
                                    <th scope="col" className={`w-[110px] ${th}`}>
                                        Status
                                    </th>
                                ) : null}
                                <th scope="col" className={`w-[220px] ${th}`}>
                                    Lampiran &amp; Aksi
                                </th>
                                {isAdmin ? (
                                    <th scope="col" className={`w-[80px] text-center ${th}`}>
                                        Kelola
                                    </th>
                                ) : null}
                            </tr>
                        </thead>
                        <tbody>
                            {pageRows.map((guide) => {
                                const file = guide.attachments[0];
                                return (
                                    <tr key={guide.id} className={`border-b border-divider last:border-b-0 hover:bg-bg/40 ${dialog?.guide?.id === guide.id ? 'bg-bg/40' : ''}`}>
                                        <td className="px-5 py-3.5">
                                            <span className={`block text-[13px] leading-[18px] font-bold ${guide.status === 'Active' ? 'text-fg' : 'text-fg-subtle'}`}>{guide.title}</span>
                                            <span className="mt-0.5 block text-[12px] leading-4 text-fg-subtle">{guide.summary}</span>
                                            <span className="mt-1 block text-[11px] text-fg-subtle/85">Diperbarui {formatShortDate(guide.updatedAt)}</span>
                                        </td>
                                        <td className="px-4 py-3.5">
                                            <AudienceBadge guide={guide} />
                                        </td>
                                        {isAdmin ? (
                                            <td className="px-4 py-3.5">
                                                <StatusBadge status={guide.status} />
                                            </td>
                                        ) : null}
                                        <td className="px-4 py-3.5">
                                            <div className="grid grid-cols-[116px_auto] items-center justify-start gap-3">
                                                {file ? (
                                                    <a
                                                        href={file.downloadUrl}
                                                        aria-label={`Unduh PDF ${guide.title}`}
                                                        className="inline-flex h-8 items-center justify-center gap-1.5 rounded-control-sm border border-border-soft bg-surface px-3 text-[12px] font-bold whitespace-nowrap text-fg hover:bg-surface-muted focus-visible:outline-2 focus-visible:outline-offset-1 focus-visible:outline-link"
                                                    >
                                                        <UiIcon name="download" size={14} /> Unduh PDF
                                                    </a>
                                                ) : (
                                                    <span />
                                                )}
                                                <button
                                                    type="button"
                                                    aria-label={`Baca ${guide.title}`}
                                                    onClick={() => setDialog({ kind: 'read', guide })}
                                                    className="rounded-[6px] px-2 py-1.5 text-[12px] font-bold text-fg hover:underline focus-visible:outline-2 focus-visible:outline-link"
                                                >
                                                    Baca
                                                </button>
                                            </div>
                                        </td>
                                        {isAdmin ? (
                                            <td className="px-4 py-3.5 text-center">
                                                <RowActionsMenu label={`Kelola ${guide.title}`} placement="bottom-end" actions={rowActions(guide)} />
                                            </td>
                                        ) : null}
                                    </tr>
                                );
                            })}
                            {pageRows.length === 0 ? (
                                <tr>
                                    <td colSpan={columnCount} className="px-5 py-12 text-center text-[12.5px] text-fg-subtle">
                                        {guides.length ? 'Tidak ada panduan yang cocok dengan pencarian atau filter.' : 'Belum ada panduan.'}
                                    </td>
                                </tr>
                            ) : null}
                        </tbody>
                    </table>
                </div>
                <div className="border-t border-divider">
                    <Pagination page={currentPage} pageSize={PAGE_SIZE} total={rows.length} onPageChange={setPage} noun={noun} />
                </div>
            </section>

            {dialog?.kind === 'read' ? <GuideReadDialog guide={dialog.guide} onClose={closeDialog} /> : null}
            {dialog?.kind === 'form' ? <GuideFormDialog guide={dialog.guide} onClose={closeDialog} onSave={save} /> : null}
            {['archive', 'activate', 'delete'].includes(dialog?.kind) ? <GuideConfirmDialog kind={dialog.kind} guide={dialog.guide} onClose={closeDialog} onConfirm={confirm} /> : null}
        </>
    );
}
