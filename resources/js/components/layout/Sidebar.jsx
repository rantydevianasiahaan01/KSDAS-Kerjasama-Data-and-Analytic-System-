import Icon, { MaskIcon } from '../icons/Icon';
import UiIcon from '../icons/UiIcon';

function isActive(href, currentPath) {
    return currentPath === href || currentPath.startsWith(`${href}/`);
}

function NavIcon({ icon }) {
    let glyph;
    if (icon.vector) glyph = <Icon name={icon.vector} size={icon.size} />;
    else if (icon.ui) glyph = <UiIcon name={icon.ui} size={icon.size} strokeWidth={2.2} />;
    else glyph = <MaskIcon src={icon.mask} width={icon.width} height={icon.height} />;

    return <span className="flex w-[26px] shrink-0 justify-center">{glyph}</span>;
}

export function SidebarItem({ item, active, collapsed }) {
    return (
        <li>
            <a
                href={item.href}
                aria-current={active ? 'page' : undefined}
                title={collapsed ? item.label : undefined}
                className={`flex min-h-[40px] items-center text-[16px] leading-tight transition-colors focus-visible:outline-2 focus-visible:-outline-offset-2 focus-visible:outline-highlight ${
                    collapsed ? 'justify-center' : 'gap-4 pr-4 pl-[22px]'
                } ${active ? 'bg-bg font-bold text-fg' : 'text-on-primary hover:bg-on-primary/10'}`}
            >
                <NavIcon icon={item.icon} />
                <span className={collapsed ? 'sr-only' : 'min-w-0 truncate'}>{item.label}</span>
            </a>
        </li>
    );
}

function GroupTitle({ title, collapsed }) {
    if (!title) return null;
    if (!collapsed) return <p className="mb-1.5 px-[22px] text-[12.5px] leading-[18px] font-bold tracking-[0.2px]">{title}</p>;

    return (
        <>
            <span className="sr-only">{title}</span>
            <hr aria-hidden="true" className="mx-5 mb-2 border-on-primary/20" />
        </>
    );
}

export function SidebarGroup({ group, currentPath, collapsed }) {
    return (
        <div className="mb-4 last:mb-0">
            <GroupTitle title={group.title} collapsed={collapsed} />
            <ul className="flex flex-col gap-1">
                {group.items.map((item) => (
                    <SidebarItem key={item.href} item={item} active={isActive(item.href, currentPath)} collapsed={collapsed} />
                ))}
            </ul>
        </div>
    );
}

/**
 * Sidebar navy (admin.pdf hlm. 1).
 * - Desktop (≥ lg): sticky setinggi layar; `collapsed` meringkas jadi rail ikon dan konten melebar mengisi sisa ruang.
 * - Mobile (< lg): laci (drawer) di atas konten, dibuka lewat hamburger.
 */
export default function Sidebar({ groups, currentPath, collapsed, mobileOpen, onCloseMobile, logoutHref }) {
    const rail = collapsed && !mobileOpen;

    return (
        <>
            {mobileOpen ? <div aria-hidden="true" onClick={onCloseMobile} className="fixed inset-0 z-40 bg-black/40 lg:hidden" /> : null}
            <aside
                id="ksdas-sidebar"
                className={`flex h-screen shrink-0 flex-col bg-sidebar text-on-primary transition-[width,transform] duration-200 max-lg:fixed max-lg:inset-y-0 max-lg:left-0 max-lg:z-50 max-lg:w-[264px] lg:sticky lg:top-0 ${
                    mobileOpen ? 'max-lg:translate-x-0 max-lg:shadow-popover' : 'max-lg:-translate-x-full'
                } ${rail ? 'lg:w-[76px]' : 'lg:w-[264px]'}`}
            >
                <div className={`flex items-center gap-3.5 pt-6 ${rail ? 'justify-center px-3' : 'px-[22px]'}`}>
                    <img src="/images/ksdas/logo-del.jpg" alt="Logo Institut Teknologi Del" width={44} height={47} className="h-[47px] w-[44px] shrink-0 rounded-[3px] object-contain" />
                    {rail ? null : <p className="text-[16.5px] leading-[21px] font-bold">Kerja Sama Data &amp; Analytics System</p>}
                </div>

                <nav aria-label="Navigasi utama" className="mt-10 min-h-0 flex-1 overflow-y-auto pb-6">
                    {groups.map((group) => (
                        <SidebarGroup key={group.title ?? 'utama'} group={group} currentPath={currentPath} collapsed={rail} />
                    ))}
                </nav>

                <div className={`shrink-0 pt-4 pb-5 ${rail ? 'px-3' : 'px-[22px]'}`}>
                    <a
                        href={logoutHref}
                        title={rail ? 'Logout' : undefined}
                        className="flex h-[38px] w-full items-center justify-center rounded-control bg-danger-strong text-[15px] font-bold tracking-[0.4px] text-on-primary hover:brightness-105 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-highlight"
                    >
                        {rail ? (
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
        </>
    );
}
