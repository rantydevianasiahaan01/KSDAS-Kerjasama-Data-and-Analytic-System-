import { useEffect, useRef } from 'react';
import Icon from '../icons/Icon';
import UiIcon from '../icons/UiIcon';

function matchesPath(href, currentPath) {
    return currentPath === href || currentPath.startsWith(`${href}/`);
}

/** Menu aktif bila alamat = `href` (atau halaman di bawahnya), atau salah satu `activePaths` opsional (BUG-C-011). */
function isActive(item, currentPath) {
    return [item.href, ...(item.activePaths ?? [])].some((href) => matchesPath(href, currentPath));
}

function NavIcon({ icon }) {
    const glyph = icon.ui ? <UiIcon name={icon.ui} size={icon.size} strokeWidth={2.2} /> : <Icon name={icon.vector} size={icon.size} />;

    return <span className="flex w-[26px] shrink-0 justify-center transition-transform duration-200 ease-out group-hover:scale-110">{glyph}</span>;
}

export function SidebarItem({ item, active, collapsed }) {
    return (
        <li>
            <a
                href={item.href}
                aria-current={active ? 'page' : undefined}
                title={collapsed ? item.label : undefined}
                className={`group flex min-h-[40px] items-center text-[16px] leading-tight transition-all duration-200 ease-out focus-visible:outline-2 focus-visible:-outline-offset-2 focus-visible:outline-highlight ${
                    collapsed ? 'justify-center px-0' : 'gap-4 pr-4 pl-[22px]'
                } ${active ? 'bg-bg font-bold text-fg' : 'text-on-primary hover:bg-on-primary/12'}`}
            >
                <NavIcon icon={item.icon} />
                <span className={collapsed ? 'sr-only' : 'min-w-0 truncate transition-transform duration-200 ease-out group-hover:translate-x-1'}>{item.label}</span>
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
                    <SidebarItem key={item.href ?? item.label} item={item} active={Boolean(item.href) && isActive(item, currentPath)} collapsed={collapsed} />
                ))}
            </ul>
        </div>
    );
}

/**
 * Sidebar navy (admin.pdf hlm. 1).
 * - Desktop (≥ lg): sticky setinggi layar; `collapsed` meringkas jadi rail ikon (76px) dengan animasi fluid.
 * - Mobile (< lg): laci (drawer) di atas konten, dibuka lewat hamburger.
 */
export default function Sidebar({ groups, currentPath, collapsed, mobileOpen, desktop = true, onCloseMobile, logoutHref }) {
    const rail = collapsed && desktop;
    const isHiddenMobile = !desktop && !mobileOpen;
    const asideRef = useRef(null);

    useEffect(() => {
        if (asideRef.current) {
            asideRef.current.inert = isHiddenMobile;
        }
    }, [isHiddenMobile]);

    return (
        <>
            <div
                aria-hidden="true"
                onClick={onCloseMobile}
                className={`fixed inset-0 z-40 bg-black/45 backdrop-blur-[1px] transition-opacity duration-300 ease-out lg:hidden ${
                    mobileOpen ? 'pointer-events-auto opacity-100' : 'pointer-events-none opacity-0'
                }`}
            />
            <aside
                ref={asideRef}
                id="ksdas-sidebar"
                aria-hidden={isHiddenMobile ? true : undefined}
                className={`flex h-dvh shrink-0 flex-col overflow-x-hidden bg-sidebar text-on-primary transition-[width,transform] duration-300 ease-[cubic-bezier(0.22,1,0.36,1)] will-change-[width,transform] max-lg:fixed max-lg:inset-y-0 max-lg:left-0 max-lg:z-50 max-lg:w-[min(264px,85vw)] lg:sticky lg:top-0 ${
                    mobileOpen ? 'max-lg:visible max-lg:translate-x-0 max-lg:shadow-popover' : 'max-lg:invisible max-lg:pointer-events-none max-lg:-translate-x-full'
                } ${rail ? 'lg:w-[76px]' : 'lg:w-[264px]'}`}
            >
                <div className={`flex items-center justify-between gap-3 pt-6 [@media(max-height:500px)]:pt-4 ${rail ? 'justify-center px-3' : 'px-[22px]'}`}>
                    <div className="flex min-w-0 items-center gap-3.5">
                        <picture className="h-[38px] w-[35px] shrink-0">
                            <source type="image/avif" srcSet="/images/ksdas/logo-del-sm.avif" />
                            <source type="image/webp" srcSet="/images/ksdas/logo-del-sm.webp" />
                            <img src="/images/ksdas/logo-del-sm.webp" alt="Logo Institut Teknologi Del" width={35} height={38} loading={isHiddenMobile ? 'lazy' : 'eager'} decoding="async" className="h-[38px] w-[35px] rounded-[3px] object-contain" />
                        </picture>
                        {rail ? null : <p className="text-[16.5px] leading-[21px] font-bold">Kerja Sama Data &amp; Analytics System</p>}
                    </div>
                    {rail ? null : (
                        <button
                            type="button"
                            onClick={onCloseMobile}
                            aria-label="Tutup sidebar"
                            className="inline-flex size-8 shrink-0 items-center justify-center rounded-control-sm text-on-primary/80 transition hover:bg-on-primary/15 hover:text-on-primary focus-visible:outline-2 focus-visible:outline-highlight lg:hidden"
                        >
                            <UiIcon name="x" size={18} strokeWidth={2} />
                        </button>
                    )}
                </div>

                <nav aria-label="Navigasi utama" className="mt-10 min-h-0 flex-1 overflow-y-auto pb-6 [@media(max-height:500px)]:mt-4">
                    {groups.map((group) => (
                        <SidebarGroup key={group.title ?? 'utama'} group={group} currentPath={currentPath} collapsed={rail} />
                    ))}
                </nav>

                <div className={`shrink-0 pt-4 pb-5 [@media(max-height:500px)]:py-3 ${rail ? 'px-3' : 'px-[22px]'}`}>
                    <a
                        href={logoutHref}
                        title={rail ? 'Logout' : undefined}
                        className="flex h-[38px] w-full items-center justify-center rounded-control bg-danger-strong text-[15px] font-bold tracking-[0.4px] text-on-primary transition-all duration-200 ease-out hover:scale-[1.01] hover:brightness-105 active:scale-[0.99] focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-highlight"
                    >
                        {rail ? (
                            <>
                                <UiIcon name="power" size={18} strokeWidth={2.3} />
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
