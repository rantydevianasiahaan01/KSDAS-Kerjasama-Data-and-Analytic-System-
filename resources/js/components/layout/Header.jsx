import Icon from '../icons/Icon';
import AccessibilityMenu from './AccessibilityMenu';
import Breadcrumb from './Breadcrumb';
import NotificationBell from './NotificationBell';
import ThemeToggle from './ThemeToggle';
import UserMenu from './UserMenu';

/** Header sticky: hamburger, breadcrumb, saklar tema, lonceng notifikasi, profil. */
export default function Header({ user, notifications, homeHref, title, sidebarOpen, onToggleSidebar, logoutHref }) {
    return (
        <header className="sticky top-0 z-30 -mx-4 flex h-[64px] items-center justify-between gap-3 bg-bg/95 px-4 backdrop-blur sm:-mx-6 sm:px-6 xl:-mx-8 xl:px-8">
            <div className="flex min-w-0 items-center gap-3">
                <button
                    type="button"
                    onClick={onToggleSidebar}
                    aria-controls="ksdas-sidebar"
                    aria-expanded={sidebarOpen}
                    aria-label={sidebarOpen ? 'Ciutkan sidebar' : 'Buka sidebar'}
                    title={sidebarOpen ? 'Ciutkan sidebar' : 'Buka sidebar'}
                    className="inline-flex size-9 shrink-0 items-center justify-center rounded-control-sm text-icon hover:bg-surface-muted focus-visible:outline-2 focus-visible:outline-link"
                >
                    <Icon name="menu" size={18} />
                </button>
                <Breadcrumb homeHref={homeHref} title={title} />
            </div>
            <div className="flex shrink-0 items-center gap-2.5 sm:gap-4">
                <AccessibilityMenu />
                <ThemeToggle />
                <NotificationBell notifications={notifications} />
                <UserMenu user={user} logoutHref={logoutHref} />
            </div>
        </header>
    );
}
