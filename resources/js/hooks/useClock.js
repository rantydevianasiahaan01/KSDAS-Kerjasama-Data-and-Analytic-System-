import { useEffect, useState } from 'react';

/** Waktu sekarang yang diperbarui setiap `intervalMs` (default 1 detik). */
export function useClock(intervalMs = 1000) {
    const [now, setNow] = useState(() => new Date());

    useEffect(() => {
        const id = window.setInterval(() => setNow(new Date()), intervalMs);
        return () => window.clearInterval(id);
    }, [intervalMs]);

    return now;
}
