import { Fragment, useState } from 'react';
import UiIcon from '../../components/icons/UiIcon';
import Button from '../../components/ui/Button';
import Listbox from '../../components/ui/Listbox';
import Pagination from '../../components/ui/Pagination';
import RowActionsMenu from '../../components/ui/RowActionsMenu';
import { useToast } from '../../components/ui/Toast';
import { formatDateShort } from '../../lib/format';
import { AudienceBadge, GuideConfirmDialog, GuideDetailDialog, GuideFormDialog } from './GuideDialogs';
import { attachmentOf, audienceOptions, guideApi, statusLabels, summaryOf } from './guides';

const PAGE_SIZE = 6;
const ALL = 'all';

const flow = [
    { code: 'MoU', caption: 'Payung institut (5 tahun · hanya lihat)' },
    { code: 'PKS', caption: 'Tingkat fakultas/prodi (unduh PDF sesuai unit)' },
    { code: 'IA', caption: 'Bukti kegiatan nyata (magang, riset, kuliah)' },
];

const statusOptions = [{ value: ALL, label: 'Semua Status' }, ...Object.entries(statusLabels).map(([value, label]) => ({ value, label }))];

function FlowStrip() {
    return (
        <section aria-label="Alur singkat naskah kerja sama" className="mt-4 rounded-tile border border-border-soft bg-surface px-5 py-3.5">
            <h2 className="text-[10.5px] font-bold tracking-[0.3px] text-fg-subtle uppercase">Alur singkat naskah kerja sama</h2>
            <ol className="mt-2 flex flex-col gap-2 lg:flex-row lg:items-center lg:gap-6">
                {flow.map((step, index) => (
                    <Fragment key={step.code}>
                        {index > 0 ? (
                            <li aria-hidden="true" className="hidden text-fg-subtle lg:block">
                                <UiIcon name="arrowRight" size={18} strokeWidth={1.5} />
                            </li>
                        ) : null}
                        <li className="flex items-center gap-2.5 text-[12px]">
                            <span aria-hidden="true" className="flex size-5 shrink-0 items-center justify-center rounded-full bg-surface-selected/70 text-[11px] font-bold text-fg">
                                {index + 1}
                            </span>
                            <strong className="text-[12.5px] text-fg">{step.code}</strong>
                            <span className="text-fg-subtle">{step.caption}</span>
                        </li>
                    </Fragment>
                ))}
            </ol>
        </section>
    );
}

function StatusBadge({ status }) {
    const tone = status === 'Active' ? 'border-success/25 bg-badge-active-bg/60 text-badge-active-fg' : 'border-border-soft bg-bg text-fg-subtle';
    return (
        <span className={`inline-flex h-6 items-center gap-1.5 rounded-full border px-2.5 text-[11px] font-semibold ${tone}`}>
            <span aria-hidden="true" className="size-1.5 rounded-full bg-current" />
            {statusLabels[status]}
        </span>
    );
}

/**
 * Panduan & SOP (PanduanSOP_Admin&User.pdf). Admin mengelola semua panduan;
 * user membaca panduan aktif (server sudah menyaring arsip dan panduan Admin Biro).
 */
export default function PanduanSopView({ guides: initialGuides = [], maxUploadBytes = 10 * 1024 * 1024, role }) {
    const toast = useToast();
    const isAdmin = role === 'admin';
    const [guides, setGuides] = useState(initialGuides);
    const [query, setQuery] = useState('');
    const [audience, setAudience] = useState(ALL);
    const [status, setStatus] = useState(ALL);
    const [page, setPage] = useState(1);
    const [dialog, setDialog] = useState(null); // { kind: 'detail' | 'form' | 'archive' | 'activate' | 'delete', guide? }

    const q = query.trim().toLowerCase();
    const rows = guides.filter(
        (guide) =>
            (audience === ALL || guide.audience === audience) &&
            (status === ALL || guide.status === status) &&
            (!q || `${guide.title} ${summaryOf(guide)} ${guide.content}`.toLowerCase().includes(q)),
    );
    const currentPage = Math.min(page, Math.max(1, Math.ceil(rows.length / PAGE_SIZE)));
    const visible = rows.slice((currentPage - 1) * PAGE_SIZE, currentPage * PAGE_SIZE);
    const activeCount = rows.filter((guide) => guide.status === 'Active').length;

    const filterBy = (setter) => (value) => {
        setter(value);
        setPage(1);
    };
    const close = () => setDialog(null);
    const finish = (nextGuides, message) => {
        setGuides(nextGuides);
        close();
        toast.show(message);
    };

    const confirmActions = {
        archive: async () => finish(await guideApi.toggleStatus(dialog.guide.id), 'Panduan diarsipkan.'),
        activate: async () => finish(await guideApi.toggleStatus(dialog.guide.id), 'Panduan diaktifkan kembali.'),
        delete: async () => finish(await guideApi.remove(dialog.guide.id), 'Panduan dihapus.'),
    };

    const headCell = 'px-3 py-3.5 text-left text-[11.5px] font-bold text-fg-body first:pl-5 last:pr-5';
    const cell = 'px-3 py-3 align-middle first:pl-5 last:pr-5';

    return (
        <>
            <div className="mt-2 flex flex-wrap items-center justify-between gap-4">
                <div className="min-w-0">
                    <h1 className="text-[22px] leading-7 font-extrabold text-fg sm:text-[24px] sm:leading-8">Panduan &amp; SOP</h1>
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

            <div className="mt-4 flex flex-col gap-2.5 sm:flex-row">
                <label className="relative block min-w-0 flex-1">
                    <span className="sr-only">Cari judul panduan atau topik SOP</span>
                    <UiIcon name="search" size={15} className="pointer-events-none absolute top-1/2 left-3.5 -translate-y-1/2 text-fg-subtle" />
                    <input
                        type="search"
                        value={query}
                        onChange={(event) => filterBy(setQuery)(event.target.value)}
                        placeholder="Cari judul panduan atau topik SOP..."
                        className="h-10 w-full rounded-control-sm border border-border-soft bg-surface pr-3 pl-10 text-[12.5px] text-fg-ink placeholder:text-fg-subtle focus:border-primary focus:ring-2 focus:ring-link/25 focus:outline-none"
                    />
                </label>
                <div className="sm:w-[190px]">
                    <Listbox
                        ariaLabel="Filter sasaran"
                        value={audience}
                        onChange={filterBy(setAudience)}
                        options={[{ value: ALL, label: 'Semua Sasaran' }, ...audienceOptions.filter((option) => isAdmin || option.value !== 'admin_biro')]}
                        placement="bottom-end"
                    />
                </div>
                {isAdmin ? (
                    <div className="sm:w-[160px]">
                        <Listbox ariaLabel="Filter status" value={status} onChange={filterBy(setStatus)} options={statusOptions} placement="bottom-end" />
                    </div>
                ) : null}
            </div>

            <section aria-label="Daftar panduan" className="mt-4 overflow-hidden rounded-tile border border-border-soft bg-surface">
                <div className="overflow-x-auto">
                    <table className={`w-full table-fixed border-collapse ${isAdmin ? 'min-w-[860px]' : 'min-w-[720px]'}`}>
                        <caption className="sr-only">Daftar panduan dan SOP</caption>
                        <colgroup>
                            <col />
                            <col className="w-[150px]" />
                            {isAdmin ? <col className="w-[110px]" /> : null}
                            <col className="w-[124px]" />
                            <col className="w-[76px]" />
                            {isAdmin ? <col className="w-[84px]" /> : null}
                        </colgroup>
                        <thead>
                            <tr className="border-b border-border-soft bg-bg/40">
                                <th scope="col" className={headCell}>
                                    Panduan &amp; SOP
                                </th>
                                <th scope="col" className={headCell}>
                                    Sasaran
                                </th>
                                {isAdmin ? (
                                    <th scope="col" className={headCell}>
                                        Status
                                    </th>
                                ) : null}
                                <th scope="col" colSpan={2} className={headCell}>
                                    Lampiran &amp; Aksi
                                </th>
                                {isAdmin ? (
                                    <th scope="col" className={`${headCell} text-center`}>
                                        Kelola
                                    </th>
                                ) : null}
                            </tr>
                        </thead>
                        <tbody>
                            {visible.map((guide) => {
                                const attachment = attachmentOf(guide);
                                const archived = guide.status !== 'Active';
                                return (
                                    <tr
                                        key={guide.id}
                                        className={`border-b border-border-soft last:border-b-0 has-[[aria-expanded=true]]:bg-bg/40 ${dialog?.guide?.id === guide.id ? 'bg-bg/40' : ''}`}
                                    >
                                        <td className={cell}>
                                            <p className={`text-[13px] leading-[18px] font-bold ${archived ? 'text-fg-subtle' : 'text-fg'}`}>{guide.title}</p>
                                            <p className="mt-0.5 text-[12px] leading-4 text-fg-subtle">{summaryOf(guide)}</p>
                                            <p className="mt-1 text-[11px] leading-4 text-fg-subtle">Diperbarui {formatDateShort(guide.updatedAt)}</p>
                                        </td>
                                        <td className={cell}>
                                            <AudienceBadge audience={guide.audience} highlighted={guide.audience === 'admin_biro'} muted={archived} />
                                        </td>
                                        {isAdmin ? (
                                            <td className={cell}>
                                                <StatusBadge status={guide.status} />
                                            </td>
                                        ) : null}
                                        <td className={cell}>
                                            {attachment ? (
                                                <a
                                                    href={attachment.downloadUrl}
                                                    aria-label={`Unduh PDF ${guide.title}`}
                                                    className="inline-flex h-8 items-center gap-1.5 rounded-control-sm border border-border-soft bg-surface px-2.5 text-[11.5px] font-semibold whitespace-nowrap text-fg hover:bg-surface-muted focus-visible:outline-2 focus-visible:outline-link"
                                                >
                                                    <UiIcon name="download" size={13} /> Unduh PDF
                                                </a>
                                            ) : null}
                                        </td>
                                        <td className={cell}>
                                            <button
                                                type="button"
                                                aria-label={`Baca ${guide.title}`}
                                                onClick={() => setDialog({ kind: 'detail', guide })}
                                                className="-mx-1.5 rounded-[6px] px-1.5 py-1 text-[12px] font-bold text-fg hover:underline focus-visible:outline-2 focus-visible:outline-link"
                                            >
                                                Baca
                                            </button>
                                        </td>
                                        {isAdmin ? (
                                            <td className={`${cell} text-center`}>
                                                <RowActionsMenu
                                                    label={`Kelola ${guide.title}`}
                                                    placement="bottom-end"
                                                    triggerClassName="border border-transparent aria-expanded:border-primary aria-expanded:bg-bg"
                                                    actions={[
                                                        { key: 'edit', label: 'Ubah Panduan', uiIcon: 'pencil', onSelect: () => setDialog({ kind: 'form', guide }) },
                                                        archived
                                                            ? { key: 'activate', label: 'Aktifkan Kembali', uiIcon: 'rotateCcw', onSelect: () => setDialog({ kind: 'activate', guide }) }
                                                            : { key: 'archive', label: 'Arsipkan', uiIcon: 'archive', onSelect: () => setDialog({ kind: 'archive', guide }) },
                                                        { key: 'delete', label: 'Hapus Panduan', uiIcon: 'trash', tone: 'danger', separated: true, onSelect: () => setDialog({ kind: 'delete', guide }) },
                                                    ]}
                                                />
                                            </td>
                                        ) : null}
                                    </tr>
                                );
                            })}
                            {visible.length ? null : (
                                <tr>
                                    <td colSpan={isAdmin ? 6 : 4} className="px-5 py-12 text-center text-[13px] text-fg-subtle">
                                        {guides.length ? 'Tidak ada panduan yang cocok dengan pencarian atau filter.' : 'Belum ada panduan.'}
                                    </td>
                                </tr>
                            )}
                        </tbody>
                    </table>
                </div>
                <div className="border-t border-border-soft">
                    <Pagination
                        page={currentPage}
                        pageSize={PAGE_SIZE}
                        total={rows.length}
                        onPageChange={setPage}
                        noun={isAdmin ? `panduan (${activeCount} aktif · ${rows.length - activeCount} arsip)` : 'panduan aktif'}
                    />
                </div>
            </section>

            {dialog?.kind === 'detail' ? <GuideDetailDialog guide={dialog.guide} onClose={close} /> : null}
            {dialog?.kind === 'form' ? (
                <GuideFormDialog
                    guide={dialog.guide}
                    maxUploadBytes={maxUploadBytes}
                    onClose={close}
                    onSave={async (data) => finish(await guideApi.save(dialog.guide?.id, data), dialog.guide ? 'Perubahan panduan disimpan.' : 'Panduan ditambahkan.')}
                />
            ) : null}
            {confirmActions[dialog?.kind] ? <GuideConfirmDialog kind={dialog.kind} guide={dialog.guide} onClose={close} onConfirm={confirmActions[dialog.kind]} /> : null}
        </>
    );
}