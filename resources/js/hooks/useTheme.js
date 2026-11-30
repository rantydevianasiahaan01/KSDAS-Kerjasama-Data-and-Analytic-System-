import { useEffect, useState } from 'react';
import { getActiveTheme, setTheme } from '../lib/theme';

/** Tema aktif ('light' | 'dark') beserta setter yang menyimpan pilihan pengguna (K-2). */
export function useTheme() {
    const [theme, setActive] = useState(getActiveTheme);

    useEffect(() => {
        const onChange = (event) => setActive(event.detail);
        window.addEventListener('ksdas:theme', onChange);
        return () => window.removeEventListener('ksdas:theme', onChange);
    }, []);

    return [theme, setTheme];
}
