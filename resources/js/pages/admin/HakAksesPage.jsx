import { useMemo, useState } from 'react';
import UiIcon from '../../components/icons/UiIcon';
import AppLayout from '../../components/layout/AppLayout';
import Button from '../../components/ui/Button';
import DropdownMenu from '../../components/ui/DropdownMenu';
import Pagination from '../../components/ui/Pagination';
import RowActionsMenu from '../../components/ui/RowActionsMenu';
import { useToast } from '../../components/ui/Toast';
import { matchesRole } from '../../features/hak-akses/access-rules';
import AksesDialog from '../../features/hak-akses/AksesDialog';
import { appendAudit } from '../../lib/demo-store';

const PAGE_SIZE = 7;

function csrfToken() {
    return document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') ?? '';
}

async function requestJson(url, method, body = null) {
    const res = await fetch(url, {
        method,
        headers: {
            Accept: 'application/json',
            'Content-Type': 'application/json',
            'X-CSRF-TOKEN': csrfToken(),
        },
        body: body ? JSON.stringify(body) : null,
    });
    const json = await res.json().catch(() => ({}));
    if (!res.ok) {
        throw new Error(json.message || 'Gagal memproses perubahan hak akses.');
    }
    return json;
}

const filterTrigger =
    'flex h-10 w-full items-center gap-2 rounded-control-sm border border-border-input bg-surface px-3 text-left text-[12.5px] text-fg hover:bg-surface-muted focus-visible:outline-2 focus-visible:outline-offset-1 focus-visible:outline-link';

function FilterLabel({ label, active }) {
    return (
        <>
            <span className={`min-w-0 flex-1 truncate ${active ? 'font-bold' : ''}`}>{label}</span>
            <UiIcon name="chevronDown" size={15} className="text-fg-subtle" />
        </>
    );
}

function AccessBadge({ akses }) {
    return akses === 'admin' ? (
        <span className="mt-1 inline-flex rounded-[5px] bg-surface-selected px-2 py-0.5 text-[10px] font-bold text-fg">Admin</span>
    ) : (
        <span className="mt-1 inline-flex rounded-[5px] bg-surface-muted px-2 py-0.5 text-[10px] font-semibold text-fg-subtle">User</span>
    );
}

function StatusBadge({ status }) {
    return status === 'active' ? (
        <span className="inline-flex h-6 items-center rounded-full bg-badge-active-bg px-3 text-[11px] font-bold text-badge-active-fg">Aktif</span>
    ) : (
        <span className="inline-flex h-6 items-center rounded-full border border-border-input bg-surface-muted px-3 text-[11px] font-bold text-fg-subtle">Tidak Aktif</span>
    );
}

function HakAksesContent({ accounts: initialAccounts, canManageRoles = true, roleOptions, statusOptions, directory, directorySearchUrl, actor }) {
    const toast = useToast();
    const [accounts, setAccounts] = useState(() => initialAccounts ?? []);
    const [role, setRole] = useState('all');
    const [status, setStatus] = useState('all');
    const [query, setQuery] = useState('');
    const [page, setPage] = useState(1);
    const [dialog, setDialog] = useState(null); // { account?: AccessAccount }

    const audit = (event, resource) => appendAudit({ actor, event, resource });

    const rows = useMemo(() => {
        const q = query.trim().toLowerCase();
        return accounts.filter(
            (account) =>
                matchesRole(account, role) &&
                (status === 'all' || account.status === status) &&
                (!q || [account.name, account.email, account.jabatan, account.cakupan].some((value) => (value ?? '').toLowerCase().includes(q))),
        );
    }, [accounts, role, status, query]);

    const pageCount = Math.max(1, Math.ceil(rows.length / PAGE_SIZE));
    const currentPage = Math.min(page, pageCount);
    const pageRows = rows.slice((currentPage - 1) * PAGE_SIZE, currentPage * PAGE_SIZE);
    const resetPage = (setter) => (value) => {
        setter(value);
        setPage(1);
    };

    const save = async (data) => {
        try {
            if (dialog.account) {
                const res = await requestJson(`/admin/hak-akses/accounts/${dialog.account.id}`, 'PUT', data);
                setAccounts((list) => list.map((item) => (item.id === dialog.account.id ? res.account : item)));
                audit('UPDATE_ACCESS', `Ubah akses ${data.name} → ${data.jabatan} (${data.akses === 'admin' ? 'Admin' : 'User'})`);
                toast.show(`Hak akses ${data.name} diperbarui.`);
            } else {
                const res = await requestJson('/admin/hak-akses/accounts', 'POST', data);
                setAccounts((list) => [res.account, ...list]);
                audit('GRANT_ACCESS', `Beri akses ${data.akses === 'admin' ? 'Admin' : 'User'} ke ${data.name} (${data.cakupan})`);
                toast.show(`Akses untuk ${data.name} ditambahkan.`);
                setPage(1);
            }
            setDialog(null);
        } catch (err) {
            toast.show(err.message || 'Gagal menyimpan hak akses.');
            throw err;
        }
    };

    const toggleStatus = async (account) => {
        try {
            const res = await requestJson(`/admin/hak-akses/accounts/${account.id}/status`, 'PATCH');
            const next = res.account.status;
            setAccounts((list) => list.map((item) => (item.id === account.id ? res.account : item)));
            audit(next === 'active' ? 'ACTIVATE_ACCESS' : 'DEACTIVATE_ACCESS', `${next === 'active' ? 'Aktifkan' : 'Nonaktifkan'} akses ${account.name}`);
            toast.show(`Akses ${account.name} ${next === 'active' ? 'diaktifkan' : 'dinonaktifkan'}.`);
        } catch (err) {
            toast.show(err.message || 'Gagal mengubah status akses.');
        }
    };

    const remove = async (account) => {
        if (!window.confirm(`Hapus hak akses ${account.name}?`)) return;
        try {
            await requestJson(`/admin/hak-akses/accounts/${account.id}`, 'DELETE');
            setAccounts((list) => list.filter((item) => item.id !== account.id));
            audit('REVOKE_ACCESS', `Cabut akses ${account.name} (${account.jabatan})`);
            toast.show(`Hak akses ${account.name} dihapus.`);
        } catch (err) {
            toast.show(err.message || 'Gagal menghapus hak akses.');
        }
    };

    return (
        <>
            <div className="mt-2">
                <h1 className="text-[24px] leading-8 font-extrabold text-fg">Hak Akses</h1>
                <p className="mt-0.5 text-[12.5px] text-fg-subtle">Kelola pemberian akses pengguna SDI, peran, dan cakupan data.</p>
            </div>

            <div className="mt-4 grid grid-cols-1 gap-2.5 sm:grid-cols-2 lg:grid-cols-[minmax(0,1fr)_190px_170px_auto]">
                <label className="relative block sm:col-span-2 lg:col-span-1">
                    <span className="sr-only">Cari pengguna</span>
                    <UiIcon name="search" size={15} className="pointer-events-none absolute top-1/2 left-3 -translate-y-1/2 text-fg-subtle" />
                    <input
                        type="search"
                        value={query}
                        onChange={(event) => resetPage(setQuery)(event.target.value)}
                        placeholder="Cari nama, email SDI, atau jabatan..."
                        className="h-10 w-full rounded-control-sm border border-border-input bg-surface pr-3 pl-9 text-[12.5px] text-fg-ink placeholder:text-fg-subtle focus:border-primary focus:ring-2 focus:ring-link/25 focus:outline-none"
                    />
                </label>
                <DropdownMenu
                    label="Filter peran"
                    options={roleOptions}
                    value={role}
                    onChange={resetPage(setRole)}
                    triggerClassName={filterTrigger}
                    renderTrigger={(selected) => <FilterLabel label={selected?.option.label ?? 'Semua Peran'} active={role !== 'all'} />}
                />
                <DropdownMenu
                    label="Filter status"
                    options={statusOptions}
                    value={status}
                    onChange={resetPage(setStatus)}
                    triggerClassName={filterTrigger}
                    renderTrigger={(selected) => <FilterLabel label={selected?.option.label ?? 'Semua Status'} active={status !== 'all'} />}
                />
                <Button size="sm" onClick={() => setDialog({})}>
                    <UiIcon name="plus" size={15} /> Tambah Akses
                </Button>
            </div>

            <section aria-label="Daftar hak akses" className="mt-4 overflow-hidden rounded-card border border-border-soft bg-surface">
                <div className="overflow-x-auto">
                    <table className="w-full min-w-[760px] border-collapse text-left">
                        <caption className="sr-only">Daftar pengguna beserta peran, cakupan data, dan status akses</caption>
                        <thead>
                            <tr className="border-b border-divider text-[11.5px] font-bold text-fg-subtle">
                                <th scope="col" className="w-[32%] px-5 py-3.5">
                                    Pengguna (SDI)
                                </th>
                                <th scope="col" className="w-[22%] px-4 py-3.5">
                                    Peran &amp; Akses
                                </th>
                                <th scope="col" className="w-[22%] px-4 py-3.5 text-center">
                                    Cakupan Data
                                </th>
                                <th scope="col" className="w-[14%] px-4 py-3.5 text-center">
                                    Status
                                </th>
                                <th scope="col" className="w-[10%] px-4 py-3.5 text-center">
                                    Aksi
                                </th>
                            </tr>
                        </thead>
                        <tbody>
                            {pageRows.map((account) => (
                                <tr key={account.id} className="border-b border-divider last:border-b-0 hover:bg-bg/50">
                                    <td className="px-5 py-3.5">
                                        <span className="flex items-center gap-2 text-[13px] font-bold text-fg">
                                            {account.name}
                                            {account.is_master_admin ? (
                                                <span className="inline-flex rounded-[5px] bg-primary/15 px-1.5 py-0.5 text-[10px] font-bold text-primary">
                                                    Master
                                                </span>
                                            ) : null}
                                        </span>
                                        <span className="block text-[11px] text-fg-subtle">{account.email}</span>
                                    </td>
                                    <td className="px-4 py-3.5">
                                        <span className="block text-[12.5px] text-fg-body">{account.jabatan}</span>
                                        <AccessBadge akses={account.akses} />
                                    </td>
                                    <td className="px-4 py-3.5 text-center text-[12.5px] text-fg-body">{account.cakupan}</td>
                                    <td className="px-4 py-3.5 text-center">
                                        <StatusBadge status={account.status} />
                                    </td>
                                    <td className="px-4 py-3.5 text-center">
                                        <RowActionsMenu
                                            label={`Aksi untuk ${account.name}`}
                                            actions={
                                                canManageRoles && !account.is_master_admin
                                                    ? [
                                                          { key: 'edit', label: 'Ubah', icon: 'edit', onSelect: () => setDialog({ account }) },
                                                          account.status === 'active'
                                                              ? { key: 'status', label: 'Nonaktifkan', icon: 'close', onSelect: () => toggleStatus(account) }
                                                              : { key: 'status', label: 'Aktifkan', icon: 'checkCircle', onSelect: () => toggleStatus(account) },
                                                          { key: 'delete', label: 'Hapus', icon: 'trash', tone: 'danger', onSelect: () => remove(account) },
                                                      ]
                                                    : [
                                                          {
                                                              key: 'locked',
                                                              label: account.is_master_admin ? 'Master Admin (Terkunci)' : 'Hanya Master Admin',
                                                              icon: 'shield',
                                                              disabled: true,
                                                          },
                                                      ]
                                            }
                                        />
                                    </td>
                                </tr>
                            ))}
                            {pageRows.length === 0 ? (
                                <tr>
                                    <td colSpan={5} className="px-5 py-12 text-center text-[12.5px] text-fg-subtle">
                                        Tidak ada pengguna yang cocok dengan filter.
                                    </td>
                                </tr>
                            ) : null}
                        </tbody>
                    </table>
                </div>
                <div className="border-t border-divider">
                    <Pagination page={currentPage} pageSize={PAGE_SIZE} total={rows.length} onPageChange={setPage} noun="pengguna" />
                </div>
            </section>

            {dialog ? <AksesDialog account={dialog.account} directory={directory} directorySearchUrl={directorySearchUrl} accounts={accounts} onClose={() => setDialog(null)} onSave={save} /> : null}
        </>
    );
}

/** Hak Akses — khusus admin (/admin/hak-akses). */
export default function HakAksesPage({ layout, ...props }) {
    return (
        <AppLayout role="admin" user={layout.user} notifications={layout.notifications} title="Hak Akses">
            <HakAksesContent {...props} actor={layout.user} />
        </AppLayout>
    );
}
