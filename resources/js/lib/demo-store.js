import { auditEntries } from '../mocks/audit-log-entries';
import { GENESIS_HASH, sealAuditEntry } from './hash';

/**
 * Penyimpanan data dummy di localStorage (Fase 1, belum ada API).
 * Perubahan admin (struktur organisasi, hak akses) bertahan setelah muat ulang dan
 * langsung terlihat di tampilan user pada browser yang sama. Setiap perubahan dicatat
 * ke log audit lokal yang ditampilkan halaman Riwayat.
 */
const PREFIX = 'ksdas-demo:';
const AUDIT_KEY = `${PREFIX}audit-log`;

/** Baca state; `version` berbeda (mock diperbarui) = kembali ke data bawaan. */
export function loadState(key, version, fallback) {
    try {
        const raw = window.localStorage.getItem(PREFIX + key);
        const parsed = raw ? JSON.parse(raw) : null;
        return parsed?.version === version ? parsed.data : fallback;
    } catch {
        return fallback;
    }
}

export function saveState(key, version, data) {
    try {
        window.localStorage.setItem(PREFIX + key, JSON.stringify({ version, data }));
    } catch {
        // Storage diblokir: perubahan hanya bertahan selama halaman terbuka.
    }
}

/** Entri log audit yang dibuat dari aksi di browser ini (terbaru lebih dulu). */
export function readLocalAudit() {
    try {
        const list = JSON.parse(window.localStorage.getItem(AUDIT_KEY) ?? '[]');
        return Array.isArray(list) ? list : [];
    } catch {
        return [];
    }
}

/**
 * Catat aksi ke log audit lokal, disegel ke ujung rantai hash (append-only).
 * @param {{ actor: { name: string, role?: string, subtitle?: string }, event: string, resource: string }} input
 */
export function appendAudit({ actor, event, resource }) {
    const local = readLocalAudit();
    const tip = local[0] ?? auditEntries[0];
    const entry = {
        id: `local-${Date.now()}`,
        occurredAt: new Date().toISOString(),
        ipAddress: '127.0.0.1',
        actor: { name: actor.name, role: actor.subtitle ?? (actor.role === 'admin' ? 'Admin Kerja Sama' : 'Pengguna') },
        event,
        resource,
        prevHash: tip?.hash ?? GENESIS_HASH,
    };
    entry.hash = sealAuditEntry(entry, entry.prevHash);

    try {
        window.localStorage.setItem(AUDIT_KEY, JSON.stringify([entry, ...local].slice(0, 200)));
    } catch {
        // Storage diblokir: log lokal tidak tersimpan.
    }
    return entry;
}
