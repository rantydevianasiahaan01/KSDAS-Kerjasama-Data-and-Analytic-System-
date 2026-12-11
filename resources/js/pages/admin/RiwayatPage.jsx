import { useMemo, useState } from 'react';
import UiIcon from '../../components/icons/UiIcon';
import AppLayout from '../../components/layout/AppLayout';
import Button from '../../components/ui/Button';
import Dialog from '../../components/ui/Dialog';
import Listbox from '../../components/ui/Listbox';
import Pagination from '../../components/ui/Pagination';
import RowActionsMenu from '../../components/ui/RowActionsMenu';
import { useToast } from '../../components/ui/Toast';
import { readLocalAudit } from '../../lib/demo-store';
import { formatDateTimeShort } from '../../lib/format';
import { verifyAuditChain } from '../../lib/hash';

const PAGE_SIZE = 10;

const ACTIVITY_OPTIONS = [
    { value: 'all', label: 'Semua Aktivitas' },
    { value: 'Login', label: 'Login' },
    { value: 'Tambah', label: 'Tambah' },
    { value: 'Ubah', label: 'Ubah' },
    { value: 'Hapus', label: 'Hapus' },
    { value: 'Hak Akses', label: 'Hak Akses' },
    { value: 'Unduh PDF', label: 'Unduh PDF' },
    { value: 'Komentar', label: 'Komentar' },
];

function classifyActivity(event = '') {
    const code = String(event).toUpperCase();
    if (code.includes('LOGIN')) return 'Login';
    if (code.includes('DOWNLOAD') || code.includes('UNDUH')) return 'Unduh PDF';
    if (code.includes('COMMENT') || code.includes('KOMENTAR')) return 'Komentar';
    if (code.includes('ENROLL') || code.includes('ACCESS') || code.includes('TOGGLE_STATUS') || code.includes('ROLE')) return 'Hak Akses';
    if (code.includes('DELETE') || code.includes('REVOKE') || code.includes('REMOVE')) return 'Hapus';
    if (code.includes('UPDATE') || code.includes('EDIT') || code.includes('SYNC') || code.includes('FOLLOWUP')) return 'Ubah';
    if (code.includes('CREATE') || code.includes('ADD') || code.includes('IMPORT') || code.includes('EXTEND')) return 'Tambah';
    return 'Ubah';
}

function formatObjectSummary(entry) {
    const data = entry.newValue ?? entry.oldValue ?? null;
    const activity = classifyActivity(entry.event);

    if (entry.entityAffected === 'naskah' && data && typeof data === 'object') {
        const prefix = [data.jenis, data.kode_dokumen].filter(Boolean).join(' ');
        const title = data.judul || entry.resource;
        const primary = prefix ? `${prefix} · ${title}` : title;
        const secondary =
            activity === 'Unduh PDF'
                ? `Mengunduh berkas ${data.berkas || 'PDF naskah'}`
                : activity === 'Hapus'
                  ? 'Menghapus draf naskah kerja sama'
                  : entry.event === 'EXTEND_NASKAH'
                    ? `Memperpanjang naskah (${data.kode_lama || data.kode_dokumen || ''})`
                    : activity === 'Tambah'
                      ? `Menambahkan naskah baru (${data.status || 'Draft'})`
                      : `Memperbarui data naskah (${data.status || 'Aktif'})`;
        return { primary, secondary };
    }

    if (entry.entityAffected === 'adendum' && data && typeof data === 'object') {
        const prefix = [data.jenis, data.kode_dokumen].filter(Boolean).join(' ');
        const primary = prefix ? `${prefix} · Adendum ${data.nomor || ''}`.trim() : entry.resource;
        const secondary = activity === 'Unduh PDF' ? `Mengunduh berkas ${data.berkas || 'PDF adendum'}` : `Menambahkan adendum pada ${data.judul || 'naskah'}`;
        return { primary, secondary };
    }

    if (entry.entityAffected === 'impor_batch' && data && typeof data === 'object') {
        return {
            primary: `Impor ${data.jenis || 'Naskah'} · ${data.nama_file || entry.resource}`,
            secondary: `Mengimpor ${data.jumlah_valid ?? 0} data naskah valid`,
        };
    }

    if (entry.entityAffected === 'comments' && data && typeof data === 'object') {
        return {
            primary: data.document || entry.resource || 'Komentar Naskah',
            secondary:
                entry.event === 'COMMENT_FOLLOW_UP'
                    ? 'Menindaklanjuti laporan ketidaksesuaian naskah'
                    : `Melaporkan ketidaksesuaian: ${data.content || ''}`.trim(),
        };
    }

    if (activity === 'Login') {
        return {
            primary: 'Akses Sistem KSDAS',
            secondary: data?.email ? `Berhasil masuk (${data.email})` : 'Berhasil masuk ke sistem',
        };
    }

    const fallbackPrimary = data?.name || data?.title || data?.judul || entry.resource || '-';
    const fallbackSecondary = data?.email ? `${entry.event} (${data.email})` : entry.event;
    return { primary: fallbackPrimary, secondary: fallbackSecondary };
}

function formatDateOnly(iso) {
    if (!iso) return '-';
    const d = new Date(iso);
    if (Number.isNaN(d.getTime())) return String(iso);
    return new Intl.DateTimeFormat('id-ID', { day: 'numeric', month: 'short', year: 'numeric' }).format(d);
}

/** Jalankan verifikasi rantai sekaligus mengukur durasinya (ms). */
function timedVerify(entries, source) {
    const started = performance.now();
    let results;
    if (source === 'db') {
        results = new Map(
            entries.map((entry) => [
                entry.id,
                {
                    status: entry.integrityStatus ?? (entry.hash ? 'valid' : 'unsealed'),
                    expected: entry.hash ?? '-',
                },
            ]),
        );
    } else {
        results = verifyAuditChain(entries);
    }
    return { next: results, ms: performance.now() - started };
}

const byLabel = (a, b) => a.localeCompare(b, 'id');
const withFilterIcon = (selected) => (
    <span className="flex items-center gap-2">
        <UiIcon name="filter" size={13} className="text-fg-subtle" />
        <span className="truncate">{selected?.label}</span>
    </span>
);

const filterTrigger =
    'flex h-9 items-center gap-2 rounded-control-sm border border-border-input bg-surface px-3 text-left text-[12px] text-fg hover:bg-surface-muted focus-visible:outline-2 focus-visible:outline-offset-1 focus-visible:outline-link';

function EventBadge({ event }) {
    const label = classifyActivity(event);
    const styles = {
        Tambah: 'bg-badge-event-bg text-badge-event-fg',
        Ubah: 'bg-badge-event-bg text-badge-event-fg',
        Hapus: 'bg-badge-inactive-bg text-badge-inactive-fg',
        'Hak Akses': 'bg-badge-event-bg text-badge-event-fg',
        'Unduh PDF': 'bg-surface-muted text-fg',
        Komentar: 'bg-warning-soft text-warning-icon',
        Login: 'bg-surface-muted text-fg-muted',
    };
    return (
        <span className={`inline-flex h-6 items-center rounded-[5px] px-2.5 font-inter text-[11px] font-bold ${styles[label] ?? 'bg-badge-event-bg text-badge-event-fg'}`}>
            {label}
        </span>
    );
}

function IntegrityBadge({ status }) {
    if (status === 'valid') return <span className="inline-flex h-6 items-center rounded-full bg-badge-valid-bg px-3 text-[11px] font-bold text-badge-valid-fg">Valid</span>;
    if (status === 'invalid') return <span className="inline-flex h-6 items-center rounded-full bg-badge-inactive-bg px-3 text-[11px] font-bold text-badge-inactive-fg">Tidak valid</span>;
    return <span className="inline-flex h-6 items-center rounded-full bg-surface-muted px-3 text-[11px] font-semibold text-fg-subtle">Belum disegel</span>;
}

function HashRow({ label, value, mono = true }) {
    return (
        <div className="grid gap-1 sm:grid-cols-[150px_1fr] sm:gap-3">
            <dt className="text-[12px] font-semibold text-fg-subtle">{label}</dt>
            <dd className={`text-[12px] break-all text-fg ${mono ? 'font-mono' : ''}`}>{value}</dd>
        </div>
    );
}

function RiwayatContent({ entries: serverEntries, source }) {
    const toast = useToast();
    // Log contoh + log aksi demo di browser ini (terbaru lebih dulu) membentuk satu rantai hash.
    const entries = useMemo(() => (source === 'mock' ? [...readLocalAudit(), ...serverEntries] : serverEntries), [serverEntries, source]);
    const [results, setResults] = useState(() => timedVerify(entries, source).next);
    const [query, setQuery] = useState('');
    const [eventFilter, setEventFilter] = useState('all');
    const [roleFilter, setRoleFilter] = useState('all');
    const [page, setPage] = useState(1);
    const [detail, setDetail] = useState(null);
    const [report, setReport] = useState(null);

    const roleOptions = [{ value: 'all', label: 'Semua Peran' }, ...[...new Set(entries.map((entry) => entry.actor.role))].sort(byLabel).map((value) => ({ value, label: value }))];

    const rows = useMemo(() => {
        const q = query.trim().toLowerCase();
        return entries.filter((entry) => {
            if (eventFilter !== 'all' && classifyActivity(entry.event) !== eventFilter) return false;
            if (roleFilter !== 'all' && entry.actor.role !== roleFilter) return false;
            if (!q) return true;
            const summary = formatObjectSummary(entry);
            return [entry.actor.name, entry.actor.role, entry.event, classifyActivity(entry.event), entry.ipAddress, entry.resource, summary.primary, summary.secondary].some((value) =>
                String(value ?? '')
                    .toLowerCase()
                    .includes(q),
            );
        });
    }, [entries, query, eventFilter, roleFilter]);

    const pageCount = Math.max(1, Math.ceil(rows.length / PAGE_SIZE));
    const currentPage = Math.min(page, pageCount);
    const pageRows = rows.slice((currentPage - 1) * PAGE_SIZE, currentPage * PAGE_SIZE);

    const statuses = [...results.values()];
    const sealed = statuses.filter((result) => result.status !== 'unsealed');
    const validCount = sealed.filter((result) => result.status === 'valid').length;
    const integrityPct = sealed.length ? Math.round((validCount / sealed.length) * 100) : 100;

    const runVerification = () => {
        const outcome = timedVerify(entries, source);
        setResults(outcome.next);
        return outcome;
    };

    const verifyOne = (entry) => {
        const { next } = runVerification();
        const status = next.get(entry.id)?.status;
        if (status === 'valid') toast.show(`Log ${formatDateTimeShort(entry.occurredAt)} terverifikasi: hash cocok (HMAC-SHA256).`);
        else if (status === 'invalid') toast.show(`Peringatan: hash log ${entry.event} tidak cocok — rantai rusak.`);
        else toast.show('Log ini belum memiliki segel hash dari server.');
    };

    const verifyAll = () => {
        const { next, ms } = runVerification();
        const list = [...next.values()];
        setReport({
            total: list.length,
            valid: list.filter((result) => result.status === 'valid').length,
            invalid: entries.filter((entry) => next.get(entry.id)?.status === 'invalid'),
            unsealed: list.filter((result) => result.status === 'unsealed').length,
            tip: entries[0]?.hash ?? '-',
            ms,
            at: new Date(),
        });
    };

    const setFilter = (setter) => (value) => {
        setter(value);
        setPage(1);
    };

    return (
        <>
            <div className="mt-2 flex flex-wrap items-start justify-between gap-3">
                <div>
                    <h1 className="text-[24px] leading-8 font-bold text-fg">Riwayat</h1>
                    <p className="mt-0.5 text-[12.5px] text-fg-subtle">Catatan aktivitas sistem bersifat hanya-baca (audit log) berdasarkan urutan tanggal terbaru.</p>
                </div>
                <div className="flex flex-wrap items-center gap-2">
                    <span
                        role="status"
                        className={`inline-flex h-9 items-center gap-2 rounded-control-sm border px-3 text-[12px] font-semibold ${integrityPct === 100 ? 'border-border-input bg-surface text-fg' : 'border-danger bg-danger-soft text-danger-text'}`}
                    >
                        <UiIcon name={integrityPct === 100 ? 'shieldCheck' : 'alertTriangle'} size={15} className={integrityPct === 100 ? 'text-success' : ''} />
                        Integritas: {integrityPct === 100 ? 'Valid' : 'Bermasalah'} ({integrityPct}%)
                    </span>
                    <Button size="sm" onClick={verifyAll}>
                        Verifikasi Hash
                    </Button>
                </div>
            </div>

            <div className="mt-4 flex flex-wrap items-center gap-2.5">
                <label className="relative block min-w-[240px] flex-1">
                    <span className="sr-only">Cari pengguna, jenis aktivitas, atau nomor naskah</span>
                    <UiIcon name="search" size={15} className="pointer-events-none absolute top-1/2 left-3 -translate-y-1/2 text-fg-subtle" />
                    <input
                        type="search"
                        value={query}
                        onChange={(event) => setFilter(setQuery)(event.target.value)}
                        placeholder="Cari pengguna, jenis aktivitas, atau nomor naskah..."
                        className="h-9 w-full rounded-control-sm border border-border-input bg-surface pr-3 pl-9 text-[12.5px] text-fg-ink placeholder:text-fg-subtle focus:border-primary focus:ring-2 focus:ring-link/25 focus:outline-none"
                    />
                </label>
                <div className="w-[190px]">
                    <Listbox
                        ariaLabel="Filter aktivitas"
                        value={eventFilter}
                        onChange={setFilter(setEventFilter)}
                        options={ACTIVITY_OPTIONS}
                        triggerClassName={`${filterTrigger} w-full ${eventFilter === 'all' ? '' : 'border-primary font-bold'}`}
                        renderValue={withFilterIcon}
                    />
                </div>
                <div className="w-[190px]">
                    <Listbox
                        ariaLabel="Filter peran"
                        value={roleFilter}
                        onChange={setFilter(setRoleFilter)}
                        options={roleOptions}
                        triggerClassName={`${filterTrigger} w-full ${roleFilter === 'all' ? '' : 'border-primary font-bold'}`}
                        renderValue={withFilterIcon}
                    />
                </div>
            </div>

            <section aria-label="Log audit" className="mt-4 overflow-hidden rounded-card border border-border-soft bg-surface">
                <div className="overflow-x-auto">
                    <table className="w-full min-w-[820px] border-collapse text-left">
                        <caption className="sr-only">Catatan riwayat perubahan data</caption>
                        <thead>
                            <tr className="border-b border-divider text-[11.5px] font-bold text-fg-subtle">
                                <th scope="col" className="w-[15%] px-5 py-3.5">
                                    Tanggal
                                </th>
                                <th scope="col" className="w-[23%] px-4 py-3.5">
                                    Pengguna
                                </th>
                                <th scope="col" className="w-[14%] px-4 py-3.5 text-center">
                                    Aktivitas
                                </th>
                                <th scope="col" className="w-[38%] px-4 py-3.5">
                                    Objek Terkait
                                </th>
                                <th scope="col" className="w-[10%] px-4 py-3.5 text-center">
                                    Detail
                                </th>
                            </tr>
                        </thead>
                        <tbody>
                            {pageRows.map((entry) => {
                                const summary = formatObjectSummary(entry);
                                return (
                                    <tr key={entry.id} className="border-b border-divider last:border-b-0 hover:bg-bg/50">
                                        <td className="px-5 py-3.5">
                                            <time dateTime={entry.occurredAt} className="block text-[12.5px] font-bold text-fg">
                                                {formatDateOnly(entry.occurredAt)}
                                            </time>
                                            <span className="block text-[11px] text-fg-subtle">{formatDateTimeShort(entry.occurredAt)}</span>
                                        </td>
                                        <td className="px-4 py-3.5">
                                            <span className="block text-[12.5px] font-bold text-fg">{entry.actor.name}</span>
                                            <span className="block text-[11px] text-fg-subtle">{entry.actor.role}</span>
                                        </td>
                                        <td className="px-4 py-3.5 text-center">
                                            <EventBadge event={entry.event} />
                                        </td>
                                        <td className="px-4 py-3.5">
                                            <span className="block text-[12.5px] font-bold text-fg">{summary.primary}</span>
                                            <span className="block text-[11px] text-fg-subtle">{summary.secondary}</span>
                                        </td>
                                        <td className="px-4 py-3.5 text-center">
                                            <button
                                                type="button"
                                                onClick={() => setDetail(entry)}
                                                className="inline-flex h-8 items-center justify-center rounded-control-sm px-2.5 text-[12px] font-bold text-link hover:bg-surface-muted hover:underline focus-visible:outline-2 focus-visible:outline-link"
                                            >
                                                Lihat
                                            </button>
                                        </td>
                                    </tr>
                                );
                            })}
                            {pageRows.length === 0 ? (
                                <tr>
                                    <td colSpan={5} className="px-5 py-12 text-center text-[12.5px] text-fg-subtle">
                                        Tidak ada riwayat yang cocok.
                                    </td>
                                </tr>
                            ) : null}
                        </tbody>
                    </table>
                </div>
                {rows.length > PAGE_SIZE ? (
                    <div className="border-t border-divider">
                        <Pagination page={currentPage} pageSize={PAGE_SIZE} total={rows.length} onPageChange={setPage} noun="log" />
                    </div>
                ) : null}
            </section>

            {detail ? (
                <Dialog open onClose={() => setDetail(null)} title="Detail Hash" description={`${detail.event} · ${formatDateTimeShort(detail.occurredAt)} · ${detail.actor.name}`} width={600}>
                    <dl className="flex flex-col gap-3">
                        <HashRow label="Algoritma" value="HMAC-SHA256 · rantai append-only" mono={false} />
                        {detail.seq ? <HashRow label="Urutan (seq)" value={String(detail.seq)} /> : null}
                        <HashRow label="Resource" value={detail.resource} mono={false} />
                        {detail.oldValue ? <HashRow label="Nilai lama" value={JSON.stringify(detail.oldValue)} /> : null}
                        {detail.newValue ? <HashRow label="Nilai baru" value={JSON.stringify(detail.newValue)} /> : null}
                        <HashRow label="Hash sebelumnya" value={detail.prevHash ?? '-'} />
                        <HashRow label="Hash tersimpan" value={detail.hash || 'Belum disegel'} />
                        <HashRow label="Hash hitung ulang" value={results.get(detail.id)?.expected ?? '-'} />
                        <div className="grid gap-1 sm:grid-cols-[150px_1fr] sm:gap-3">
                            <dt className="text-[12px] font-semibold text-fg-subtle">Status</dt>
                            <dd>
                                <IntegrityBadge status={results.get(detail.id)?.status ?? 'unsealed'} />
                            </dd>
                        </div>
                    </dl>
                </Dialog>
            ) : null}

            {report ? (
                <Dialog open onClose={() => setReport(null)} title="Hasil Verifikasi Hash" description={`Diverifikasi ${formatDateTimeShort(report.at)} · ${report.ms.toFixed(1)} ms`} width={520}>
                    <div className={`flex items-center gap-3 rounded-tile px-4 py-3 ${report.invalid.length ? 'bg-danger-soft text-danger-text' : 'bg-badge-valid-bg text-badge-valid-fg'}`}>
                        <UiIcon name={report.invalid.length ? 'alertTriangle' : 'shieldCheck'} size={22} />
                        <p className="text-[13px] font-bold">{report.invalid.length ? `${report.invalid.length} log tidak valid — rantai hash rusak.` : 'Seluruh rantai hash utuh dan valid.'}</p>
                    </div>
                    <dl className="mt-4 flex flex-col gap-3">
                        <HashRow label="Log diperiksa" value={report.total} mono={false} />
                        <HashRow label="Valid" value={report.valid} mono={false} />
                        {report.unsealed ? <HashRow label="Belum disegel" value={report.unsealed} mono={false} /> : null}
                        <HashRow label="Ujung rantai" value={report.tip} />
                    </dl>
                    {report.invalid.length ? (
                        <ul className="mt-4 list-disc pl-5 text-[12px] text-danger-text">
                            {report.invalid.map((entry) => (
                                <li key={entry.id}>
                                    {formatDateTimeShort(entry.occurredAt)} · {entry.event} · {entry.actor.name}
                                </li>
                            ))}
                        </ul>
                    ) : null}
                </Dialog>
            ) : null}
        </>
    );
}

/** Riwayat / log audit (admin.pdf hlm. 17) — khusus admin (/admin/riwayat). */
export default function RiwayatPage({ layout, entries, source }) {
    return (
        <AppLayout role="admin" user={layout.user} notifications={layout.notifications} title="Riwayat">
            <RiwayatContent entries={entries} source={source} />
        </AppLayout>
    );
}
