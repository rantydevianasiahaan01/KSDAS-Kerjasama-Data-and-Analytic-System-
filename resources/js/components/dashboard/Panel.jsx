/** Kartu panel Beranda: radius 22, border tipis, latar surface. */
export default function Panel({ as: Tag = 'section', className = '', children, ...props }) {
    return (
        <Tag className={`rounded-card border border-border bg-surface ${className}`} {...props}>
            {children}
        </Tag>
    );
}

/** Judul panel 17 bold + tautan opsional di kanan ("Lihat semua →"). */
export function PanelHeader({ id, title, subtitle, action }) {
    return (
        <div className="flex items-start justify-between gap-4">
            <div>
                <h2 id={id} className="text-[17px] leading-[21px] font-bold text-fg">
                    {title}
                </h2>
                {subtitle ? <p className="mt-[5px] text-[12.5px] leading-none text-fg-muted">{subtitle}</p> : null}
            </div>
            {action ? (
                <a href={action.href} className="shrink-0 pt-1 text-[13px] leading-none font-bold text-link hover:underline">
                    {action.label}
                </a>
            ) : null}
        </div>
    );
}
