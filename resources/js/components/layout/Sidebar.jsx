import Icon, { MaskIcon } from '../icons/Icon';

function isActive(href, currentPath) {
    return currentPath === href || currentPath.startsWith(`${href}/`);
}

function NavIcon({ icon }) {
    return (
        <span className="flex w-[27px] shrink-0 justify-center">
            {icon.vector ? <Icon name={icon.vector} size={icon.size} /> : <MaskIcon src={icon.mask} width={icon.width} height={icon.height} />}
        </span>
    );
}

export function SidebarItem({ item, active, collapsed }) {
    const size = item.compact ? 'min-h-[48px] py-1.5 text-[17px] leading-[0.96]' : 'min-h-[38px] text-[18px] leading-none';

    return (
        <li>
            <a
                href={item.href}
                aria-current={active ? 'page' : undefined}
                title={collapsed ? item.label : undefined}
                className={`flex items-center ${size} ${collapsed ? 'justify-center' : 'gap-6 pr-4 pl-[26px]'} transition-colors focus-visible:outline-2 focus-visible:-outline-offset-2 focus-visible:outline-highlight ${
                    active ? 'bg-bg font-bold text-fg' : 'text-on-primary hover:bg-on-primary/10'
                }`}
            >
                <NavIcon icon={item.icon} />
                <span className={collapsed ? 'sr-only' : `min-w-0 ${item.compact ? 'max-w-[166px]' : ''}`}>{item.label}</span>
            </a>
        </li>
    );
}

export function SidebarGroup({ group, currentPath, collapsed }) {
    return (
        <div className="mb-6 last:mb-0">
            <p className={collapsed ? 'sr-only' : 'mb-[9px] px-[26px] text-[14px] leading-[18px] font-bold'}>{group.title}</p>
            <ul className="flex flex-col gap-1.5">
                {group.items.map((item) => (
                    <SidebarItem key={item.href} item={item} active={isActive(item.href, currentPath)} collapsed={collapsed} />
                ))}
            </ul>
        </div>
    );
}

/** Sidebar sticky setinggi viewport; menu discroll sendiri, LOGOUT selalu terlihat. */
export default function Sidebar({ groups, currentPath, collapsed, logoutHref }) {
    return (
        <aside
            id="ksdas-sidebar"
            className={`sticky top-0 flex h-screen shrink-0 flex-col bg-sidebar text-on-primary transition-[width] duration-200 ${collapsed ? 'w-20' : 'w-[264px] desktop:w-[307px]'}`}
        >
            <div className={`flex items-start gap-[22px] pt-[26px] ${collapsed ? 'justify-center px-4' : 'px-[26px]'}`}>
                <img src="/images/ksdas/logo-del.jpg" alt="Logo Institut Teknologi Del" width={47} height={50} className="h-[50px] w-[47px] shrink-0 object-contain" />
                {collapsed ? null : <p className="pt-0.5 text-[18px] leading-[23px] font-bold">Kerja Sama Data &amp; Analytics System</p>}
            </div>

            <nav aria-label="Navigasi utama" className="mt-14 min-h-0 flex-1 overflow-y-auto pb-6">
                {groups.map((group) => (
                    <SidebarGroup key={group.title} group={group} currentPath={currentPath} collapsed={collapsed} />
                ))}
            </nav>

            <div className={`shrink-0 pt-4 pb-[22px] ${collapsed ? 'px-4' : 'px-[26px]'}`}>
                <a
                    href={logoutHref}
                    title={collapsed ? 'Logout' : undefined}
                    className="flex h-[39px] w-full max-w-[253px] items-center justify-center rounded-control bg-danger-strong text-[17px] font-bold text-on-primary hover:brightness-105 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-highlight"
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
