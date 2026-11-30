const tones = {
    active: 'bg-badge-active-bg text-badge-active-fg',
    inactive: 'bg-badge-inactive-bg text-badge-inactive-fg',
    valid: 'bg-badge-valid-bg text-badge-valid-fg',
    event: 'bg-badge-event-bg text-badge-event-fg',
    warning: 'bg-warning text-on-primary',
    danger: 'bg-danger-badge text-on-primary',
};

/** Badge. Ukuran & font bawaan = badge tabel Hak Akses (h26, 12 bold, pill). */
export default function Badge({ tone = 'active', shape = 'rounded-full', className = 'h-[26px] px-1.5 text-[12px]', children }) {
    return <span className={`inline-flex items-center justify-center font-bold whitespace-nowrap ${shape} ${tones[tone]} ${className}`}>{children}</span>;
}
