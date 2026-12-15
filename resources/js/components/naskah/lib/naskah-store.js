/**
 * Penyimpanan SIMULASI Fase 1 (tanpa backend): perubahan dari form Catat/Lanjutkan Draf/Hapus
 * disimpan di sessionStorage per jenis naskah, lalu digabung dengan data mock saat halaman dibuka.
 * Hilang saat tab ditutup. Fase 2: ganti dengan request ke Laravel; komponen tidak perlu berubah.
 */
const KEY = (type) => `ksdas:modul-b:${type}`;
const FLASH_KEY = 'ksdas:modul-b:flash';

function read(type) {
    try {
        return JSON.parse(window.sessionStorage.getItem(KEY(type))) ?? { upserts: {}, details: {}, deleted: [] };
    } catch {
        return { upserts: {}, details: {}, deleted: [] };
    }
}

function write(type, state) {
    window.sessionStorage.setItem(KEY(type), JSON.stringify(state));
}

/** Data mock + perubahan sesi. Naskah baru ditaruh paling atas (Figma 2001:2630). */
export function loadItems(type, baseItems) {
    const state = read(type);
    const known = new Set(baseItems.map((item) => item.id));
    const updated = baseItems.map((item) => state.upserts[item.id] ?? item);
    const created = Object.values(state.upserts).filter((item) => !known.has(item.id));
    return [...created, ...updated].filter((item) => !state.deleted.includes(item.id));
}

/** Naskah induk (MoU dan/atau PKS) dari mock + perubahan sesi masing-masing jenis. */
export function loadParents(parents) {
    return ['mou', 'pks'].flatMap((type) => loadItems(type, parents.filter((item) => (item.type ?? 'mou') === type)));
}

export function loadDetails(type, baseDetails) {
    return { ...baseDetails, ...read(type).details };
}

export function saveItem(type, item, detail) {
    const state = read(type);
    state.upserts[item.id] = item;
    if (detail) state.details[item.id] = detail;
    state.deleted = state.deleted.filter((id) => id !== item.id);
    write(type, state);
}

export function deleteItem(type, id) {
    const state = read(type);
    delete state.upserts[id];
    delete state.details[id];
    if (!state.deleted.includes(id)) state.deleted.push(id);
    write(type, state);
}

/** ID sistem berikutnya: "Doc-<angka terbesar + 1>". Fase 2: dibuat server. */
export function nextId(items) {
    const max = Math.max(0, ...items.map((item) => Number(String(item.id).replace(/\D/g, '')) || 0));
    return `Doc-${max + 1}`;
}

/**
 * Keadaan Daftar admin (pencarian, tab, filter, halaman) selama tab browser terbuka (BUG-039).
 * Hanya dipulihkan bila pengguna kembali dari halaman di bawah Daftar (Detail, Edit, ...), lewat tombol Back, atau
 * memuat ulang; membuka Daftar dari menu tetap mulai tanpa filter.
 */
const LIST_KEY = (type) => `ksdas:modul-b:daftar:${type}`;

export function saveListState(type, state) {
    try {
        window.sessionStorage.setItem(LIST_KEY(type), JSON.stringify(state));
    } catch {
        // Penyimpanan penuh/diblokir: daftar tetap jalan, hanya filternya tidak diingat.
    }
}

export function loadListState(type, listHref) {
    try {
        const navigation = window.performance?.getEntriesByType?.('navigation')?.[0]?.type;
        const from = document.referrer ? new URL(document.referrer) : null;
        const fromChild = from?.origin === window.location.origin && from.pathname.startsWith(`${listHref}/`);
        if (!fromChild && navigation !== 'back_forward' && navigation !== 'reload') return null;
        return JSON.parse(window.sessionStorage.getItem(LIST_KEY(type)));
    } catch {
        return null;
    }
}

/** Pesan sekali tampil setelah pindah halaman (toast simpan di Daftar). */
export function setFlash(flash) {
    window.sessionStorage.setItem(FLASH_KEY, JSON.stringify(flash));
}

/** Baca pesan tanpa menghapus (aman dipanggil dua kali oleh StrictMode). Hapus dengan clearFlash() di useEffect. */
export function peekFlash() {
    try {
        return JSON.parse(window.sessionStorage.getItem(FLASH_KEY));
    } catch {
        return null;
    }
}

export function clearFlash() {
    window.sessionStorage.removeItem(FLASH_KEY);
}
