import { useMemo, useState } from 'react';
import Icon from '../../components/icons/Icon';
import AppLayout from '../../components/layout/AppLayout';
import Badge from '../../components/ui/Badge';
import { IconButton } from '../../components/ui/Button';
import DataTable from '../../components/ui/DataTable';
import RowActionsMenu from '../../components/ui/RowActionsMenu';
import SearchInput from '../../components/ui/SearchInput';
import { useToast } from '../../components/ui/Toast';
import { formatDateTimeShort } from '../../lib/format';

function RiwayatContent({ entries }) {
    const toast = useToast();
    const [query, setQuery] = useState('');

    const rows = useMemo(() => {
        const q = query.trim().toLowerCase();
        if (!q) return entries;
        return entries.filter((entry) => [entry.resource, entry.event, entry.actor.name, entry.actor.role, entry.ipAddress].some((value) => value.toLowerCase().includes(q)));
    }, [entries, query]);

    const columns = [
        {
            key: 'time',
            header: 'Waktu & IP',
            width: '15.7%',
            render: (row) => (
                <>
                    <time dateTime={row.occurredAt} className="block font-bold text-fg">
                        {formatDateTimeShort(row.occurredAt)}
                    </time>
                    <span className="mt-[3px] block text-[10px] text-fg-subtle">{row.ipAddress}</span>
                </>
            ),
        },
        {
            key: 'actor',
            header: 'User & Peran',
            width: '19%',
            render: (row) => (
                <>
                    <span className="block truncate font-bold text-fg">{row.actor.name}</span>
                    <span className="mt-[3px] block truncate text-[10px] text-fg-subtle">{row.actor.role}</span>
                </>
            ),
        },
        {
            key: 'event',
            header: 'Aksi (Event)',
            width: '14.9%',
            align: 'center',
            render: (row) => (
                <Badge tone="event" shape="rounded-[4px]" className="h-[23px] px-3 text-[10px]">
                    {row.event}
                </Badge>
            ),
        },
        { key: 'resource', header: 'Resource / Detail', width: '25%', truncate: true, render: (row) => <span className="text-fg-body">{row.resource}</span>, title: (row) => row.resource },
        {
            key: 'integrity',
            header: 'Integritas',
            width: '13%',
            align: 'center',
            render: (row) =>
                row.integrity === 'valid' ? (
                    <Badge tone="valid" className="h-[23px] px-3 text-[11px]">
                        Valid
                    </Badge>
                ) : (
                    <Badge tone="inactive" className="h-[23px] px-3 text-[11px]">
                        Tidak valid
                    </Badge>
                ),
        },
        {
            key: 'actions',
            header: 'Aksi',
            align: 'center',
            // I-16: kolom Aksi kosong di Figma; TASK meminta ⋮. Menu hanya berisi "Lihat detail".
            render: (row) => <RowActionsMenu label={`Aksi untuk log ${row.id}`} actions={[{ key: 'detail', label: 'Lihat detail', onSelect: () => toast.show(`Detail log #${row.id} belum didesain.`) }]} />,
        },
    ];

    return (
        <>
            <div className="mt-[21px] flex items-center justify-between gap-6">
                <h1 className="text-[32px] leading-[41px] font-bold text-fg">Riwayat</h1>
                <div className="flex items-center gap-3.5">
                    <SearchInput value={query} onChange={setQuery} placeholder="Cari dokumen" label="Cari riwayat" />
                    <IconButton label="Filter riwayat" variant="primary" className="h-[41px] w-[46px]" onClick={() => toast.show('Panel filter belum didesain.')}>
                        <Icon name="filter" size={18} />
                    </IconButton>
                </div>
            </div>

            <DataTable
                className="mt-[28px] border border-border-input"
                caption="Log audit"
                columns={columns}
                rows={rows}
                headerClassName="h-[46px] px-[19px] font-inter text-[14px] leading-none font-bold text-fg"
                cellClassName="px-[19px] font-inter text-[11px] leading-none text-fg"
                rowClassName="h-[53px]"
                emptyMessage="Tidak ada riwayat yang cocok."
            />
        </>
    );
}

/** Riwayat / log audit (frame #12). */
export default function RiwayatPage({ layout, entries }) {
    return (
        <AppLayout role="admin" user={layout.user} notifications={layout.notifications}>
            <RiwayatContent entries={entries} />
        </AppLayout>
    );
}
