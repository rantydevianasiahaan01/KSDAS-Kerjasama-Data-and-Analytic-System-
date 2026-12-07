import Icon, { MaskIcon } from '../icons/Icon';

function isActive(href, currentPath) {
    return Boolean(href) && (currentPath === href || currentPath.startsWith(`${href}/`));
}

/**
 * Ukuran per varian. `default` = sidebar lama (semua modul);
 * `modul-b` = sidebar baru Figma KSDAS halaman MODUL B (150:1143 admin, 150:13753 user).
 */
const VARIANTS = {
    default: {
        width: 'w-[264px] desktop:w-[307px]',
        header: 'gap-[22px] pt-[26px] px-[26px]',
        logo: 'h-[50px] w-[47px]',
        title: 'pt-0.5 text-[18px] leading-[23px] font-bold',
        nav: 'mt-14',
        group: 'mb-6 last:mb-0',
        groupTitle: 'mb-[9px] px-[26px] text-[14px] leading-[18px] font-bold',
        item: 'gap-6 pr-4 pl-[26px]',
        logoutWrap: 'pt-4 pb-[22px] px-[26px]',
        logout: 'max-w-[253px]',
    },
    'modul-b': {
        width: 'w-[260px]',
        header: 'gap-[27px] pt-[25px] pl-[18px]',
        logo: 'h-[53px] w-[50px]',
        title: 'w-[165px] pt-0.5 text-[18px] leading-[23px] font-bold',
        nav: 'mt-[58px]',
        group: 'mb-4 last:mb-0',
        groupTitle: 'mb-1 px-[15px] text-[14px] leading-[18px] font-bold',
        item: 'gap-6 pr-4 pl-[15px]',
        logoutWrap: 'pt-4 pb-[25px] px-[21px]',
        logout: 'max-w-[210px]',
    },
};

function NavIcon({ icon }) {
    return (
        <span className="flex w-[27px] shrink-0 justify-center">
            {icon.vector ? <Icon name={icon.vector} size={icon.size} /> : <MaskIcon src={icon.mask} width={icon.width} height={icon.height} />}
        </span>
    );
}

export function SidebarItem({ item, active, collapsed, styles }) {
    const size = item.compact
        ? 'min-h-[48px] py-1.5 text-[17px] leading-[0.96]'
        : `min-h-[38px] ${item.small ? 'text-[17px]' : 'text-[18px]'} leading-none`;
    const layout = `flex items-center ${size} ${collapsed ? 'justify-center' : styles.item}`;
    const label = <span className={collapsed ? 'sr-only' : `min-w-0 ${item.compact ? 'max-w-[166px]' : ''}`}>{item.label}</span>;

    // Menu tanpa href: hanya nama (bukan bagian modul ini), tidak bisa diklik.
    if (!item.href) {
        return (
            <li>
                <span aria-disabled="true" title={collapsed ? item.label : 'Belum tersedia'} className={`${layout} cursor-default text-on-primary`}>
                    <NavIcon icon={item.icon} />
                    {label}
                </span>
            </li>
        );
    }

    return (
        <li>
            <a
                href={item.href}
                aria-current={active ? 'page' : undefined}
                title={collapsed ? item.label : undefined}
                className={`${layout} transition-colors focus-visible:outline-2 focus-visible:-outline-offset-2 focus-visible:outline-highlight ${
                    active ? 'bg-bg font-bold text-fg' : 'text-on-primary hover:bg-on-primary/10'
                }`}
            >
                <NavIcon icon={item.icon} />
                {label}
            </a>
        </li>
    );
}

export function SidebarGroup({ group, currentPath, collapsed, styles }) {
    return (
        <div className={styles.group}>
            {group.title ? <p className={collapsed ? 'sr-only' : styles.groupTitle}>{group.title}</p> : null}
            <ul className="flex flex-col gap-1.5">
                {group.items.map((item) => (
                    <SidebarItem key={item.label} item={item} active={isActive(item.href, currentPath)} collapsed={collapsed} styles={styles} />
                ))}
            </ul>
        </div>
    );
}

/** Sidebar sticky setinggi viewport; menu discroll sendiri, LOGOUT selalu terlihat. */
export default function Sidebar({ groups, currentPath, collapsed, logoutHref, variant = 'default' }) {
    const styles = VARIANTS[variant] ?? VARIANTS.default;

    return (
        <aside
            id="ksdas-sidebar"
            className={`sticky top-0 flex h-screen shrink-0 flex-col bg-sidebar text-on-primary transition-[width] duration-200 ${collapsed ? 'w-20' : styles.width}`}
        >
            <div className={`flex items-start ${collapsed ? 'justify-center px-4 pt-[26px]' : styles.header}`}>
                <img src="/images/ksdas/logo-del.jpg" alt="Logo Institut Teknologi Del" width={50} height={53} className={`${styles.logo} shrink-0 object-contain`} />
                {collapsed ? null : <p className={styles.title}>Kerja Sama Data &amp; Analytics System</p>}
            </div>

            <nav aria-label="Navigasi utama" className={`${styles.nav} min-h-0 flex-1 overflow-y-auto pb-6`}>
                {groups.map((group, index) => (
                    <SidebarGroup key={group.title ?? index} group={group} currentPath={currentPath} collapsed={collapsed} styles={styles} />
                ))}
            </nav>

            <div className={`shrink-0 ${collapsed ? 'px-4 pt-4 pb-[22px]' : styles.logoutWrap}`}>
                <a
                    href={logoutHref}
                    title={collapsed ? 'Logout' : undefined}
                    className={`flex h-[39px] w-full ${styles.logout} items-center justify-center rounded-control bg-danger-strong text-[17px] font-bold text-on-primary hover:brightness-105 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-highlight`}
                >
                    {collapsed ? (
                        <>
                            <span aria-hidden="true">⏻</span>
                            <span className="sr-only">Logout</span>
                        </>
                    ) : (
                        'LOGOUT'
                    )}
                </a>
            </div>
        </aside>
    );
}
