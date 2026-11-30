import Icon from '../icons/Icon';
import NotificationBell from './NotificationBell';
import UserMenu from './UserMenu';

/** Header sticky: hamburger (collapse sidebar), lonceng notifikasi, nama + avatar. */
export default function Header({ user, notifications, sidebarCollapsed, onToggleSidebar, logoutHref }) {
    return (
        <header className="sticky top-0 z-30 flex h-[76px] items-center justify-between bg-bg">
            <button
                type="button"
                onClick={onToggleSidebar}
                aria-controls="ksdas-sidebar"
                aria-expanded={!sidebarCollapsed}
                aria-label={sidebarCollapsed ? 'Lebarkan sidebar' : 'Ciutkan sidebar'}
                title={sidebarCollapsed ? 'Lebarkan sidebar' : 'Ciutkan sidebar'}
                className="inline-flex size-9 items-center justify-center rounded-control-sm text-icon hover:bg-surface-muted focus-visible:outline-2 focus-visible:outline-link"
            >
                <Icon name="menu" size={18} />
            </button>
            <div className="flex items-center gap-[18px]">
                <NotificationBell notifications={notifications} />
                <UserMenu user={user} logoutHref={logoutHref} />
            </div>
        </header>
    );
}
