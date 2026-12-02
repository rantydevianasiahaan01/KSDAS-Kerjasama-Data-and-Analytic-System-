import { useCallback, useState } from 'react';

function read(key, fallback) {
    try {
        const raw = window.localStorage.getItem(key);
        return raw === null ? fallback : JSON.parse(raw);
    } catch {
        return fallback;
    }
}

/** State yang disimpan di localStorage; tetap berfungsi bila storage diblokir. */
export function useLocalStorage(key, fallback) {
    const [value, setValue] = useState(() => read(key, fallback));

    const update = useCallback(
        (next) => {
            setValue((current) => {
                const resolved = typeof next === 'function' ? next(current) : next;
                try {
                    window.localStorage.setItem(key, JSON.stringify(resolved));
                } catch {
                    // Storage diblokir: nilai hanya bertahan selama halaman terbuka.
                }
                return resolved;
            });
        },
        [key],
    );

    return [value, update];
}
