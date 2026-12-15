export const THEME_STORAGE_KEY = 'ksdas-theme';

/** Tema tersimpan ('light' | 'dark') atau null bila mengikuti preferensi sistem. */
export function getStoredTheme() {
    try {
        const value = window.localStorage.getItem(THEME_STORAGE_KEY);
        return value === 'light' || value === 'dark' ? value : null;
    } catch {
        return null;
    }
}

export function getActiveTheme() {
    return document.documentElement.classList.contains('dark') ? 'dark' : 'light';
}

export function setTheme(theme, { persist = true } = {}) {
    document.documentElement.classList.toggle('dark', theme === 'dark');
    try {
        window.localStorage.setItem(THEME_STORAGE_KEY, theme);
    } catch {
        // Penyimpanan diblokir: tema tetap berlaku untuk halaman ini saja.
    }
    window.dispatchEvent(new CustomEvent('ksdas:theme', { detail: theme }));

    if (persist) {
        const csrfToken = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') ?? '';
        fetch('/module-a/theme', {
            method: 'PATCH',
            credentials: 'same-origin',
            headers: {
                Accept: 'application/json',
                'Content-Type': 'application/json',
                'X-CSRF-TOKEN': csrfToken,
                'X-Requested-With': 'XMLHttpRequest',
            },
            body: JSON.stringify({ theme }),
        }).catch(() => {});
    }
}
