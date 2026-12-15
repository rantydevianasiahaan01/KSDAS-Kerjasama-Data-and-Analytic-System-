/** Format tanggal/waktu untuk UI. Semua tampilan memakai zona Asia/Jakarta (WIB). */
const TIME_ZONE = 'Asia/Jakarta';
const LOCALE = 'id-ID';
const DAY_MS = 24 * 60 * 60 * 1000;

const toDate = (value) => (value instanceof Date ? value : new Date(value));

/** "Rabu, 11 November 2026" */
export function formatLongDate(value) {
    return new Intl.DateTimeFormat(LOCALE, { timeZone: TIME_ZONE, weekday: 'long', day: 'numeric', month: 'long', year: 'numeric' }).format(toDate(value));
}

/** "11 Desember 2026" */
export function formatDate(value) {
    return new Intl.DateTimeFormat(LOCALE, { timeZone: TIME_ZONE, day: 'numeric', month: 'long', year: 'numeric' }).format(toDate(value));
}

/** "11 Des 2026" */
export function formatShortDate(value) {
    return new Intl.DateTimeFormat(LOCALE, { timeZone: TIME_ZONE, day: 'numeric', month: 'short', year: 'numeric' }).format(toDate(value));
}

/** "11.21.52" */
export function formatClock(value) {
    return new Intl.DateTimeFormat(LOCALE, { timeZone: TIME_ZONE, hour: '2-digit', minute: '2-digit', second: '2-digit', hourCycle: 'h23' }).format(toDate(value));
}

/** "11.21 WIB" */
export function formatTimeWib(value) {
    const time = new Intl.DateTimeFormat(LOCALE, { timeZone: TIME_ZONE, hour: '2-digit', minute: '2-digit', hourCycle: 'h23' }).format(toDate(value));
    return `${time} WIB`;
}

/** "17/11/2026 10:45" */
export function formatDateTimeShort(value) {
    const parts = Object.fromEntries(
        new Intl.DateTimeFormat(LOCALE, { timeZone: TIME_ZONE, day: '2-digit', month: '2-digit', year: 'numeric', hour: '2-digit', minute: '2-digit', hourCycle: 'h23' })
            .formatToParts(toDate(value))
            .map((part) => [part.type, part.value]),
    );
    return `${parts.day}/${parts.month}/${parts.year} ${parts.hour}:${parts.minute}`;
}

/** Tanggal kalender (WIB) sebagai hitungan hari, untuk selisih yang tidak terpengaruh jam. */
function calendarDay(value) {
    const [year, month, day] = new Intl.DateTimeFormat('en-CA', { timeZone: TIME_ZONE }).format(toDate(value)).split('-').map(Number);
    return Date.UTC(year, month - 1, day) / DAY_MS;
}

/** Sisa hari dari `now` sampai `endDate`; negatif bila sudah lewat. */
export function daysUntil(endDate, now = new Date()) {
    return calendarDay(endDate) - calendarDay(now);
}

/** "5 menit yang lalu", "5 hari yang lalu" */
export function formatRelative(value, now = new Date()) {
    const seconds = Math.round((toDate(value).getTime() - toDate(now).getTime()) / 1000);
    const rtf = new Intl.RelativeTimeFormat('id', { numeric: 'always' });
    const units = [
        ['year', 365 * 24 * 3600],
        ['month', 30 * 24 * 3600],
        ['day', 24 * 3600],
        ['hour', 3600],
        ['minute', 60],
    ];
    for (const [unit, size] of units) {
        if (Math.abs(seconds) >= size) return rtf.format(Math.round(seconds / size), unit);
    }
    return rtf.format(seconds, 'second');
}

/** Ambil inisial pertama dari nama, mis. "Ranty Deviana" → "R". */
export function initialOf(name) {
    return (name || '?').trim().charAt(0).toUpperCase();
}

/**
 * Dua huruf avatar dari nama depan & belakang: "Ranty Deviana Siahaan, S.Kom." → "RS", "Admin" → "AD".
 * Gelar depan (Dr., Prof.), singkatan bertitik ("E."), dan gelar setelah koma diabaikan.
 */
export function initialsOf(name) {
    const words = (name || '?')
        .split(',')[0]
        .split(/\s+/)
        .filter((word) => /^[a-z]{2,}$/i.test(word) && !/^(dr|prof|ir|drs)$/i.test(word));
    if (words.length >= 2) return `${words[0][0]}${words.at(-1)[0]}`.toUpperCase();
    return (words[0] ?? '?').slice(0, 2).toUpperCase();
}
