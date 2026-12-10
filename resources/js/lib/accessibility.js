export const A11Y_STORAGE_KEY = 'ksdas-a11y';

export const DEFAULT_A11Y_PREFS = {
    largeText: false,
    highContrast: false,
    reduceMotion: false,
};

function sanitizePrefs(raw) {
    return {
        largeText: Boolean(raw?.largeText),
        highContrast: Boolean(raw?.highContrast),
        reduceMotion: Boolean(raw?.reduceMotion),
    };
}

/** Baca preferensi aksesibilitas tersimpan dari localStorage. */
export function getA11yPrefs() {
    try {
        const stored = window.localStorage.getItem(A11Y_STORAGE_KEY);
        if (!stored) return { ...DEFAULT_A11Y_PREFS };
        return sanitizePrefs(JSON.parse(stored));
    } catch {
        return { ...DEFAULT_A11Y_PREFS };
    }
}

/** Terapkan kelas preferensi aksesibilitas ke elemen `<html>`. */
export function applyA11yPrefs(prefs) {
    if (typeof document === 'undefined') return;
    const next = sanitizePrefs(prefs);
    const root = document.documentElement;
    root.classList.toggle('a11y-large-text', next.largeText);
    root.classList.toggle('a11y-high-contrast', next.highContrast);
    root.classList.toggle('a11y-reduce-motion', next.reduceMotion);
}

function saveAndNotify(next) {
    applyA11yPrefs(next);
    try {
        window.localStorage.setItem(A11Y_STORAGE_KEY, JSON.stringify(next));
    } catch {
        // Penyimpanan diblokir: preferensi tetap aktif untuk sesi halaman ini.
    }
    if (typeof window !== 'undefined') {
        window.dispatchEvent(new CustomEvent('ksdas:a11y', { detail: next }));
    }
    return next;
}

export function setA11yPref(key, value) {
    const current = getA11yPrefs();
    if (!Object.prototype.hasOwnProperty.call(DEFAULT_A11Y_PREFS, key)) {
        return current;
    }
    return saveAndNotify({ ...current, [key]: Boolean(value) });
}

export function resetA11yPrefs() {
    return saveAndNotify({ ...DEFAULT_A11Y_PREFS });
}

if (typeof document !== 'undefined') {
    applyA11yPrefs(getA11yPrefs());
}
