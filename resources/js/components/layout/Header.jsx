import NotificationBell from './NotificationBell';
import UserMenu from './UserMenu';

/**
 * Header sticky: hamburger (collapse sidebar), lonceng notifikasi, nama + avatar.
 * Ukuran mengikuti Figma KSDAS halaman MODUL B (mis. 552:35461): tinggi 60px dengan pusat
 * di y 30; hamburger 18px tiga garis tipis (stroke 1,65px) rata kiri dengan konten.
 */
function MenuLines() {
    return (
        <svg viewBox="0 0 18 18" width={18} height={18} aria-hidden="true" fill="none" stroke="currentColor" strokeWidth="1.65">
            <path d="M3 5.33H15M3 9.83H15M3 14.33H15" />
        </svg>
    );
}

export default function Header({ user, notifications, sidebarCollapsed, onToggleSidebar, logoutHref }) {
    return (
        <header className="sticky top-0 z-30 flex h-[60px] items-center justify-between bg-bg">
            <button
                type="button"
                onClick={onToggleSidebar}
                aria-controls="ksdas-sidebar"
                aria-expanded={!sidebarCollapsed}
                aria-label={sidebarCollapsed ? 'Lebarkan sidebar' : 'Ciutkan sidebar'}
                title={sidebarCollapsed ? 'Lebarkan sidebar' : 'Ciutkan sidebar'}
                className="-ml-1.5 inline-flex size-[30px] items-center justify-center rounded-control-sm text-(--modul-b-avatar) hover:bg-surface-muted focus-visible:outline-2 focus-visible:outline-link"
            >
                <MenuLines />
            </button>
            <div className="flex items-center gap-[18px]">
                <NotificationBell notifications={notifications} />
                <UserMenu user={user} logoutHref={logoutHref} />
            </div>
        </header>
    );
}
