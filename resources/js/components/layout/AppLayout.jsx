import '../../../css/modul-b.css'; // Header & sidebar Modul B dipakai semua halaman.
import { LOGOUT_HREF } from '../../config/navigation';
import { navigationModulB } from '../../config/navigation-modul-b';
import { useLocalStorage } from '../../hooks/useLocalStorage';
import { ToastProvider } from '../ui/Toast';
import Header from './Header';
import Sidebar from './Sidebar';

/**
 * Kerangka halaman setelah login: Sidebar + Header + konten.
 * Lebar minimum 1280px termasuk scrollbar (TASK § 6.4); konten maks. 1440px, rata kiri.
 * Semua halaman memakai sidebar dan header Modul B (Figma KSDAS halaman MODUL B) agar ukurannya
 * seragam; hanya menu MoU, PKS, IA yang bisa diklik.
 */
const DEFAULT_SUBTITLE = { admin: 'Admin Kerja Sama', user: 'Pengguna' };

/** Inisial avatar: huruf awal dua kata pertama, atau dua huruf awal bila hanya satu kata. */
function initialsOf(name = '') {
    const words = name.trim().split(/\s+/).filter(Boolean);
    const letters = words.length > 1 ? words[0][0] + words[1][0] : (words[0] ?? '').slice(0, 2);
    return letters.toUpperCase();
}

export default function AppLayout({ role, user, notifications, mainRef, children }) {
    const groups = navigationModulB[role] ?? navigationModulB.user;
    const profile = { ...user, initials: user.initials ?? initialsOf(user.name), subtitle: user.subtitle ?? DEFAULT_SUBTITLE[role] };
    const [collapsed, setCollapsed] = useLocalStorage('ksdas-sidebar-collapsed', false);
    const currentPath = window.location.pathname;

    return (
        <ToastProvider>
            <a href="#konten" className="sr-only focus:not-sr-only focus:fixed focus:top-2 focus:left-2 focus:z-[70] focus:rounded-control-sm focus:bg-surface focus:px-4 focus:py-2 focus:text-fg">
                Lewati ke konten
            </a>
            {/* 1280px dikurangi lebar scrollbar vertikal (100vw − 100%), agar layar 1280px tidak scroll horizontal (BUG-019). */}
            <div className="flex min-h-screen min-w-[calc(1280px-(100vw-100%))] bg-bg">
                <Sidebar groups={groups} variant="modul-b" currentPath={currentPath} collapsed={collapsed} logoutHref={LOGOUT_HREF} />
                <div className="min-w-0 flex-1 px-6 desktop:px-8 wide:px-10">
                    <div className="max-w-[1440px]">
                        <Header user={profile} notifications={notifications} sidebarCollapsed={collapsed} onToggleSidebar={() => setCollapsed((value) => !value)} logoutHref={LOGOUT_HREF} />
                        <main id="konten" ref={mainRef} className="pt-1.5 pb-10">
                            {children}
                        </main>
                    </div>
                </div>
            </div>
        </ToastProvider>
    );
}
