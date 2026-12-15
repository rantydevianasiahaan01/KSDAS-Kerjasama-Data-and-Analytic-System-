import { useClock } from '../../hooks/useClock';
import { daysUntil, formatDate, formatTimeWib } from '../../lib/format';
import Icon from '../icons/Icon';
import Badge from '../ui/Badge';
import Panel, { PanelHeader } from './Panel';

/** Satu item pengingat. Status & teks badge dihitung dari `endDate`. */
export function ReminderItem({ item, now }) {
    const days = daysUntil(item.endDate, now);
    const expired = days < 0;
    const badge = expired ? 'Kedaluwarsa' : days === 0 ? 'Hari ini' : `${days} hari lagi`;
    const detail = `Berakhir ${formatDate(item.endDate)}${item.picName ? ` · PIC ${item.picName}` : ''}`;

    return (
        <li className={`flex h-[72px] items-center gap-[13px] rounded-item pr-[14px] pl-4 ${expired ? 'bg-danger-soft' : 'bg-warning-soft'}`}>
            <span aria-hidden="true" className={`flex size-10 shrink-0 items-center justify-center rounded-full ${expired ? 'bg-danger-icon-bg text-danger' : 'bg-warning-icon-bg text-warning-icon'}`}>
                <Icon name={expired ? 'close' : 'clock'} size={expired ? 14 : 18} />
            </span>
            <div className="min-w-0 flex-1">
                <p className="truncate text-[14.5px] leading-[18px] font-bold text-fg">{item.title}</p>
                <p className="mt-[5px] truncate text-[12.5px] leading-4 text-fg-muted" title={detail}>
                    {detail}
                </p>
            </div>
            <Badge tone={expired ? 'danger' : 'warning'} className="h-[26px] min-w-[88px] px-3 text-[12px]">
                {badge}
            </Badge>
        </li>
    );
}

/** Panel daftar pengingat masa berlaku ("Informasi Pengingat" / "Perlu Perhatian"). */
export default function ReminderList({ title, items, updatedAt, action, className = '' }) {
    const now = useClock(60_000);
    const titleId = `reminder-${title.replace(/\s+/g, '-').toLowerCase()}`;

    return (
        <Panel aria-labelledby={titleId} className={`flex flex-col px-5 pt-5 pb-4 ${className}`}>
            <div className="px-1">
                <PanelHeader id={titleId} title={title} action={action} />
            </div>
            {items.length === 0 ? (
                <div className="mt-[18px] flex flex-1 flex-col items-center justify-center gap-2 rounded-item border border-dashed border-border bg-surface-muted/40 px-4 py-10 text-center">
                    <span aria-hidden="true" className="flex size-10 items-center justify-center rounded-full bg-surface-muted text-fg-muted">
                        <Icon name="clock" size={18} />
                    </span>
                    <p className="text-[13.5px] font-semibold text-fg">Belum ada pengingat aktif</p>
                    <p className="text-[12px] text-fg-muted">Belum ada naskah yang mendekati masa berakhir.</p>
                </div>
            ) : (
                <ul className="mt-[18px] flex flex-col gap-2.5">
                    {items.map((item) => (
                        <ReminderItem key={item.id} item={item} now={now} />
                    ))}
                </ul>
            )}
            <p className="mt-auto pt-[14px] text-[12px] leading-none text-fg-muted">
                Diperbarui otomatis · terakhir {updatedAt ? formatTimeWib(updatedAt) : '-'}
            </p>
        </Panel>
    );
}
