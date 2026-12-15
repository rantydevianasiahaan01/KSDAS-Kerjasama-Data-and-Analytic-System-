import { useEffect, useState } from 'react';
import { getA11yPrefs, resetA11yPrefs, setA11yPref } from '../lib/accessibility';

/** Preferensi aksesibilitas aktif beserta fungsi pembaruannya. */
export function useAccessibility() {
    const [prefs, setPrefs] = useState(getA11yPrefs);

    useEffect(() => {
        const onChange = (event) => setPrefs(event.detail);
        window.addEventListener('ksdas:a11y', onChange);
        return () => window.removeEventListener('ksdas:a11y', onChange);
    }, []);

    return [prefs, setA11yPref, resetA11yPrefs];
}
