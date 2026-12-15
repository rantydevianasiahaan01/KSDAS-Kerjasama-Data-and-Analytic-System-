import '../../../css/modul-b.css'; // Token tambahan Modul B dipakai halaman naskah.
import { useEffect, useState } from 'react';
import { HOME_HREF, LOGOUT_HREF, navigation } from '../../config/navigation';
import { useLocalStorage } from '../../hooks/useLocalStorage';
import { useMediaQuery } from '../../hooks/useMediaQuery';
import { setTheme } from '../../lib/theme';
import { ToastProvider } from '../ui/Toast';
import Header from './Header';
import Sidebar from './Sidebar';

/**
 * Kerangka halaman setelah login: Sidebar + Header + konten.
 * Kolom konten `flex-1` tanpa batas lebar, sehingga saat sidebar diciutkan (hamburger)
 * konten langsung melebar mengisi ruang — tidak ada area kosong di kiri/kanan.
 * `title` mengisi breadcrumb "Beranda / {title}".
 */
export default function AppLayout({ role, user, notifications, title, mainRef, children }) {
    const [collapsed, setCollapsed] = useLocalStorage('ksdas-sidebar-collapsed', false);
    const [drawerOpen, setDrawerOpen] = useState(false);
    const desktop = useMediaQuery('(min-width: 1024px)');
    // Laci hanya berlaku di layar < lg; saat jendela dilebarkan otomatis dianggap tertutup.
    const mobileOpen = drawerOpen && !desktop;
    const currentPath = window.location.pathname;

    useEffect(() => {
        if (user?.themePref === 'light' || user?.themePref === 'dark') {
            setTheme(user.themePref, { persist: false });
        }
    }, [user?.themePref]);

    useEffect(() => {
        if (!mobileOpen) return undefined;
        const prevOverflow = document.body.style.overflow;
        document.body.style.overflow = 'hidden';
        const onKey = (event) => event.key === 'Escape' && setDrawerOpen(false);
        window.addEventListener('keydown', onKey);
        return () => {
            document.body.style.overflow = prevOverflow;
            window.removeEventListener('keydown', onKey);
        };
    }, [mobileOpen]);

    useEffect(() => {
        if (!desktop) return undefined;
        const timer = window.setTimeout(() => window.dispatchEvent(new Event('resize')), 520);
        return () => window.clearTimeout(timer);
    }, [collapsed, desktop]);

    const toggleSidebar = () => (desktop ? setCollapsed((value) => !value) : setDrawerOpen(!mobileOpen));
    const groups = navigation[role] ?? navigation.user;

    return (
        <ToastProvider>
            <a href="#konten" className="sr-only focus:not-sr-only focus:fixed focus:top-2 focus:left-2 focus:z-[70] focus:rounded-control-sm focus:bg-surface focus:px-4 focus:py-2 focus:text-fg">
                Lewati ke konten
            </a>
            <div className="flex min-h-screen bg-bg">
                <Sidebar groups={groups} currentPath={currentPath} collapsed={collapsed} mobileOpen={mobileOpen} desktop={desktop} onCloseMobile={() => setDrawerOpen(false)} logoutHref={LOGOUT_HREF} />
                <div className="min-w-0 flex-1 px-4 sm:px-6 xl:px-8">
                    <Header
                        role={role}
                        user={user}
                        notifications={notifications}
                        homeHref={HOME_HREF[role] ?? HOME_HREF.user}
                        title={title}
                        sidebarOpen={desktop ? !collapsed : mobileOpen}
                        onToggleSidebar={toggleSidebar}
                        logoutHref={LOGOUT_HREF}
                    />
                    <main id="konten" ref={mainRef} className="pb-10">
                        {children}
                    </main>
                </div>
            </div>
        </ToastProvider>
    );
}
