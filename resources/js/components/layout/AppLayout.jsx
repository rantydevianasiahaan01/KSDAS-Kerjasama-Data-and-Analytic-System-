import { LOGOUT_HREF, navigation } from '../../config/navigation';
import { navigationModulB } from '../../config/navigation-modul-b';
import { useLocalStorage } from '../../hooks/useLocalStorage';
import { ToastProvider } from '../ui/Toast';
import Header from './Header';
import Sidebar from './Sidebar';

/**
 * Kerangka halaman setelah login: Sidebar + Header + konten.
 * Lebar minimum 1280px (TASK § 6.4); konten maks. 1440px, rata kiri.
 * `sidebar="modul-b"` memakai sidebar baru Figma Modul B (hanya untuk halaman Modul B).
 */
export default function AppLayout({ role, user, notifications, mainRef, sidebar = 'default', children }) {
    const groups = sidebar === 'modul-b' ? navigationModulB[role] : navigation[role];
    const [collapsed, setCollapsed] = useLocalStorage('ksdas-sidebar-collapsed', false);
    const currentPath = window.location.pathname;

    return (
        <ToastProvider>
            <a href="#konten" className="sr-only focus:not-sr-only focus:fixed focus:top-2 focus:left-2 focus:z-[70] focus:rounded-control-sm focus:bg-surface focus:px-4 focus:py-2 focus:text-fg">
                Lewati ke konten
            </a>
            <div className="flex min-h-screen min-w-[1280px] bg-bg">
                <Sidebar groups={groups} variant={sidebar} currentPath={currentPath} collapsed={collapsed} logoutHref={LOGOUT_HREF} />
                <div className="min-w-0 flex-1 px-6 desktop:px-8 wide:px-10">
                    <div className="max-w-[1440px]">
                        <Header user={user} notifications={notifications} sidebarCollapsed={collapsed} onToggleSidebar={() => setCollapsed((value) => !value)} logoutHref={LOGOUT_HREF} />
                        <main id="konten" ref={mainRef} className="pb-10">
                            {children}
                        </main>
                    </div>
                </div>
            </div>
        </ToastProvider>
    );
}
