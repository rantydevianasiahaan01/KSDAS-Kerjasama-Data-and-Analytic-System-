import { useMemo, useRef, useState } from 'react';
import AppLayout from '../../components/layout/AppLayout';
import Badge from '../../components/ui/Badge';
import Button from '../../components/ui/Button';
import DataTable from '../../components/ui/DataTable';
import DropdownMenu from '../../components/ui/DropdownMenu';
import Modal from '../../components/ui/Modal';
import RowActionsMenu from '../../components/ui/RowActionsMenu';
import SearchInput from '../../components/ui/SearchInput';
import SelectField from '../../components/ui/SelectField';
import { useToast } from '../../components/ui/Toast';

const roleLabels = { admin: 'Admin', pejabat: 'Pejabat', dekan: 'Dekan', kaprodi: 'Kaprodi' };
const emptyForm = { name: '', position: '', unit: '', access: '' };
const filterTrigger =
    'flex h-[44px] w-[165px] items-center rounded-control border-[1.5px] border-border-input bg-surface px-3 text-left font-inter text-[14px] leading-none text-fg-muted hover:bg-surface-muted focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-link';

function matchesRole(account, role) {
    if (role === 'all') return true;
    return role.includes(':') ? `${account.role}:${account.scope}` === role : account.role === role;
}

function HakAksesContent({ accounts: initialAccounts, roleOptions, statusOptions, formOptions, mainRef }) {
    const toast = useToast();
    const [accounts, setAccounts] = useState(initialAccounts);
    const [role, setRole] = useState('all');
    const [status, setStatus] = useState('all');
    const [query, setQuery] = useState('');
    const [modal, setModal] = useState(null); // { mode: 'create' | 'edit', id?, form }
    const backAnchorRef = useRef(null);

    const rows = useMemo(() => {
        const q = query.trim().toLowerCase();
        return accounts.filter(
            (account) =>
                matchesRole(account, role) &&
                (status === 'all' || account.status === status) &&
                (!q || account.name.toLowerCase().includes(q) || account.username.toLowerCase().includes(q)),
        );
    }, [accounts, role, status, query]);

    const openEdit = (account) =>
        // I-18: aksi "Ubah" belum didesain; memakai modal yang sama, terisi data baris.
        setModal({ mode: 'edit', id: account.id, form: { name: account.name, position: account.position, unit: account.unit, access: roleLabels[account.role] } });

    const remove = (account) => {
        setAccounts((list) => list.filter((item) => item.id !== account.id));
        toast.show(`Akun ${account.name} dihapus (simulasi).`);
    };

    const save = (event) => {
        event.preventDefault();
        const { form } = modal;
        const roleKey = Object.keys(roleLabels).find((key) => roleLabels[key] === form.access) ?? 'admin';
        if (modal.mode === 'edit') {
            setAccounts((list) => list.map((item) => (item.id === modal.id ? { ...item, name: form.name, position: form.position, unit: form.unit, role: roleKey } : item)));
            toast.show(`Hak akses ${form.name} diperbarui (simulasi).`);
        } else {
            const id = Math.max(0, ...accounts.map((item) => item.id)) + 1;
            const username = form.name.toLowerCase().replace(/[^a-z0-9]+/g, '.').replace(/(^\.|\.$)/g, '');
            setAccounts((list) => [...list, { id, name: form.name, username, position: form.position, unit: form.unit, role: roleKey, scope: null, status: 'active' }]);
            toast.show(`Hak akses untuk ${form.name} ditambahkan (simulasi).`);
        }
        console.info('[ksdas] simpan hak akses (mock)', modal.mode, form);
        setModal(null);
    };

    const setField = (key) => (value) => setModal((current) => ({ ...current, form: { ...current.form, [key]: value } }));

    const columns = [
        { key: 'name', header: 'Nama', width: '23.2%', truncate: true },
        { key: 'position', header: 'Jabatan', width: '18.3%', truncate: true },
        { key: 'unit', header: 'Fakultas/Prodi', width: '24%', truncate: true },
        { key: 'role', header: 'Akses', width: '12.5%', align: 'center', render: (row) => roleLabels[row.role] },
        {
            key: 'status',
            header: 'Status',
            width: '11%',
            align: 'center',
            render: (row) => (row.status === 'active' ? <Badge tone="active">Aktif</Badge> : <Badge tone="inactive">Tidak Aktif</Badge>),
        },
        {
            key: 'actions',
            header: 'Aksi',
            width: '11%',
            align: 'center',
            render: (row) => (
                <RowActionsMenu
                    label={`Aksi untuk ${row.name}`}
                    actions={[
                        { key: 'edit', label: 'Ubah', icon: 'edit', onSelect: () => openEdit(row) },
                        { key: 'delete', label: 'Hapus', icon: 'trash', tone: 'danger', onSelect: () => remove(row) },
                    ]}
                />
            ),
        },
    ];

    return (
        <>
            <div className="mt-[18px] flex h-9 items-center gap-[14px]">
                {modal ? <span ref={backAnchorRef} aria-hidden="true" className="size-9 shrink-0" /> : null}
                <h1 className="text-[32px] leading-[28px] font-bold text-fg">Hak Akses</h1>
            </div>

            <div className="mt-[33px] flex items-center justify-between gap-6">
                <div className="flex gap-2.5">
                    <DropdownMenu label="Filter peran" options={roleOptions} value={role} onChange={setRole} triggerClassName={filterTrigger} />
                    <DropdownMenu label="Filter status" options={statusOptions} value={status} onChange={setStatus} triggerClassName={filterTrigger} />
                </div>
                <div className="flex items-center gap-3.5">
                    <SearchInput value={query} onChange={setQuery} placeholder="Cari username atau nama" />
                    <Button onClick={() => setModal({ mode: 'create', form: emptyForm })}>+ Tambah akun</Button>
                </div>
            </div>

            <DataTable
                className="mt-[26px] border-[1.5px] border-border-input"
                caption="Daftar akun hak akses"
                columns={columns}
                rows={rows}
                headerClassName="h-[50px] px-4 text-[15px] leading-none font-bold text-fg-ink"
                cellClassName="px-4 text-[13px] leading-none text-fg-ink"
                emptyMessage="Tidak ada akun yang cocok dengan filter."
            />

            <Modal
                open={Boolean(modal)}
                onClose={() => setModal(null)}
                title={modal?.mode === 'edit' ? 'Ubah Hak Akses' : 'Tambahkan Hak Akses'}
                boundsRef={mainRef}
                backAnchorRef={backAnchorRef}
                footer={
                    // I-14: tombol Batal/Simpan tidak ada di Figma; ditambahkan agar form bisa dikirim.
                    <>
                        <Button variant="ghost" onClick={() => setModal(null)}>
                            Batal
                        </Button>
                        <Button type="submit" form="form-hak-akses">
                            Simpan
                        </Button>
                    </>
                }
            >
                {modal ? (
                    <form id="form-hak-akses" onSubmit={save} className="flex flex-col gap-[15px]">
                        <SelectField label="Nama" required value={modal.form.name} onChange={setField('name')} options={[...new Set([modal.form.name, ...formOptions.people].filter(Boolean))]} />
                        <SelectField label="Jabatan" required value={modal.form.position} onChange={setField('position')} options={[...new Set([modal.form.position, ...formOptions.positions].filter(Boolean))]} />
                        <SelectField label="Fakultas/Prodi" required value={modal.form.unit} onChange={setField('unit')} options={[...new Set([modal.form.unit, ...formOptions.units].filter(Boolean))]} />
                        <SelectField label="Akses" required value={modal.form.access} onChange={setField('access')} options={formOptions.accessLevels} />
                    </form>
                ) : null}
            </Modal>
        </>
    );
}

/** Hak Akses (frame #4–#11). */
export default function HakAksesPage({ layout, ...props }) {
    const mainRef = useRef(null);

    return (
        <AppLayout role="admin" user={layout.user} notifications={layout.notifications} mainRef={mainRef}>
            <HakAksesContent {...props} mainRef={mainRef} />
        </AppLayout>
    );
}
