import { useState } from 'react';
import { ACTIVITY_STATUSES, ACTIVITY_TYPES, activityParties, activityPlace, activityStatus, activityStatusLabel, activityTypeLabel, filterActivities } from '../../lib/modul-c/activities';
import { formatShortDate, sortByNewest } from '../../lib/modul-c/benefits';
import DropdownMenu from '../ui/DropdownMenu';
import RowActionsMenu from '../ui/RowActionsMenu';
import SearchInput from '../ui/SearchInput';
import AssetIcon from './AssetIcon';
import MaskIcon from './MaskIcon';
import chevronSmallIcon from './icons/chevron-down-small.svg';
import clipIcon from './icons/trace-clip.svg';

const ALL = 'ALL';
const CHEVRON_ICON = { src: chevronSmallIcon, box: 14, width: 14, height: 14 };
const STATUS_CLASS = {
    TERVERIFIKASI: 'bg-badge-active-bg text-badge-active-fg',
    MENUNGGU: 'bg-warning-soft text-warning-icon',
    PERLU_BUKTI: 'bg-danger-soft text-danger-text',
};

function FilterSelect({ label, allLabel, items, value, onChange }) {
    return (
        <DropdownMenu
            label={label}
            options={[{ value: ALL, label: allLabel }, ...items.map((item) => ({ value: item.id, label: item.label }))]}
            value={value}
            onChange={onChange}
            triggerClassName="flex h-9 w-[170px] shrink-0 items-center gap-2 rounded-control-sm border border-border bg-surface px-3 text-left text-[12px] text-fg-subtle hover:border-border-input focus-visible:outline-2 focus-visible:outline-link"
            renderTrigger={(selected) => (
                <>
                    <span className="min-w-0 flex-1 truncate">{selected?.option.label ?? allLabel}</span>
                    <AssetIcon icon={CHEVRON_ICON} />
                </>
            )}
        />
    );
}

/**
 * Isi tab "Kegiatan & Kunjungan" (Figma KSDAS 747:2754), bagian UI-C04 (US-2.15): cari, saring jenis & verifikasi, tabel.
 * Murni baca; kegiatan dicatat lewat ActivityFormModal. Ukuran teks mengikuti tabel lain di panel ini.
 *
 * Props:
 * - activities: Activity[] = []     lihat lib/modul-c/activities.js
 * - canEdit: boolean = false        menampilkan kolom Aksi (Ubah/Hapus masih nonaktif, menunggu BE)
 *
 * Contoh: <ActivityTable activities={activities} canEdit />
 */
export default function ActivityTable({ activities = [], canEdit = false }) {
    const [search, setSearch] = useState('');
    const [type, setType] = useState(ALL);
    const [status, setStatus] = useState(ALL);
    const shown = sortByNewest(filterActivities(activities, { search, type, status }));
    const headClass = 'px-3 py-2.5 text-left text-[12px] leading-normal font-normal text-fg-subtle';

    return (
        <>
            <div className="mb-4 flex flex-wrap items-center gap-2.5">
                <SearchInput value={search} onChange={setSearch} placeholder="Cari kegiatan, lokasi, atau pihak terlibat" label="Cari kegiatan" className="min-w-[200px] flex-1" />
                <FilterSelect label="Jenis kegiatan" allLabel="Semua jenis kegiatan" items={ACTIVITY_TYPES} value={type} onChange={setType} />
                <FilterSelect label="Verifikasi" allLabel="Semua verifikasi" items={ACTIVITY_STATUSES} value={status} onChange={setStatus} />
            </div>
            {shown.length > 0 ? (
                <div className="relative overflow-x-auto">
                    <table className="w-full min-w-[880px] table-fixed border-collapse leading-normal">
                        <caption className="sr-only">Daftar kegiatan dan kunjungan</caption>
                        <colgroup>
                            <col className="w-[106px]" />
                            <col className="w-[172px]" />
                            <col />
                            <col className="w-[144px]" />
                            <col className="w-[96px]" />
                            <col className="w-[116px]" />
                            {canEdit ? <col className="w-[56px]" /> : null}
                        </colgroup>
                        <thead>
                            <tr className="border-b border-border-soft">
                                {['Tanggal', 'Jenis', 'Kegiatan & lokasi', 'Pihak terlibat', 'Bukti', 'Verifikasi', ...(canEdit ? ['Aksi'] : [])].map((header) => (
                                    <th key={header} scope="col" className={headClass}>
                                        {header}
                                    </th>
                                ))}
                            </tr>
                        </thead>
                        <tbody>
                            {shown.map((activity) => {
                                const rowStatus = activityStatus(activity);

                                return (
                                    <tr key={activity.id} className="border-b border-border-soft align-middle last:border-b-0">
                                        <td className="px-3 py-2.5">
                                            <p className="text-[12.5px] font-semibold text-fg">{formatShortDate(activity.date)}</p>
                                            <p className="text-[11.5px] text-fg-subtle">{activity.code}</p>
                                        </td>
                                        <td className="px-3 py-2.5">
                                            <span className="inline-block max-w-full truncate rounded-[20px] bg-surface-selected px-2.5 py-1 align-middle text-[11.5px] font-semibold text-fg">{activityTypeLabel(activity.type)}</span>
                                        </td>
                                        <td className="px-3 py-2.5">
                                            <p className="line-clamp-2 text-[12.5px] font-semibold break-words text-fg">{activity.title}</p>
                                            <p className="text-[11.5px] break-words text-fg-subtle">{activityPlace(activity)}</p>
                                        </td>
                                        <td className="px-3 py-2.5 text-[12px] break-words text-fg">{activityParties(activity)}</td>
                                        <td className="px-3 py-2.5">
                                            <span className={`inline-flex items-center gap-[5px] text-[12px] whitespace-nowrap ${activity.files > 0 ? 'text-fg' : 'text-danger-text'}`}>
                                                <MaskIcon src={clipIcon} width={13} height={13} />
                                                {activity.files > 0 ? `${activity.files} berkas` : 'Belum ada'}
                                            </span>
                                        </td>
                                        <td className="px-3 py-2.5">
                                            <span className={`inline-block rounded-full px-2.5 py-[3px] text-[11.5px] leading-4 font-medium whitespace-nowrap ${STATUS_CLASS[rowStatus]}`}>{activityStatusLabel(rowStatus)}</span>
                                        </td>
                                        {canEdit ? (
                                            <td className="px-3 py-2.5 text-center">
                                                {/* ASUMSI: isi menu aksi tidak ada di desain; Ubah/Hapus nonaktif sampai BE punya datanya. */}
                                                <RowActionsMenu
                                                    label={`Aksi untuk kegiatan ${activity.code}`}
                                                    actions={[
                                                        { key: 'edit', label: 'Ubah', icon: 'edit', disabled: true },
                                                        { key: 'delete', label: 'Hapus', icon: 'trash', tone: 'danger', disabled: true },
                                                    ]}
                                                />
                                            </td>
                                        ) : null}
                                    </tr>
                                );
                            })}
                        </tbody>
                    </table>
                </div>
            ) : (
                // ASUMSI: teks keadaan kosong tab ini tidak ada di desain.
                <p className="py-10 text-center text-[12.5px] leading-normal text-fg-subtle">{activities.length === 0 ? 'Belum ada kegiatan yang dicatat.' : 'Tidak ada kegiatan yang cocok dengan pencarian.'}</p>
            )}
        </>
    );
}
