import { notifications } from './notifications';
import { adminUser } from './session';

/**
 * Log audit (frame #12). Baris pertama persis mengikuti Figma; sisanya variasi agar pencarian bisa diuji.
 * @typedef {{ id: number, occurredAt: string, ipAddress: string, actor: { name: string, role: string }, event: string, resource: string, integrity: 'valid'|'invalid' }} AuditEntry
 */
const gideon = { name: 'Dr Gideon', role: 'Admin Kerjasama (WR3)' };

/** @type {AuditEntry[]} */
const entries = [
    { id: 1, occurredAt: '2026-11-17T03:45:00Z', ipAddress: '192.168.10.24', actor: gideon, event: 'FOLLOW_UP_NOTIF', resource: 'Tindak lanjut reminder H-30 MoU', integrity: 'valid' },
    { id: 2, occurredAt: '2026-11-17T03:41:00Z', ipAddress: '192.168.10.24', actor: gideon, event: 'FOLLOW_UP_NOTIF', resource: 'Tindak lanjut reminder H-30 PKS', integrity: 'valid' },
    { id: 3, occurredAt: '2026-11-17T03:30:00Z', ipAddress: '192.168.10.24', actor: gideon, event: 'FOLLOW_UP_NOTIF', resource: 'Tindak lanjut reminder H-30 IA', integrity: 'valid' },
    { id: 4, occurredAt: '2026-11-16T08:12:00Z', ipAddress: '192.168.10.31', actor: gideon, event: 'FOLLOW_UP_NOTIF', resource: 'Tindak lanjut reminder H-30 MoU', integrity: 'valid' },
    { id: 5, occurredAt: '2026-11-16T07:55:00Z', ipAddress: '192.168.10.31', actor: gideon, event: 'FOLLOW_UP_NOTIF', resource: 'Tindak lanjut reminder H-30 MoU', integrity: 'valid' },
    { id: 6, occurredAt: '2026-11-15T02:20:00Z', ipAddress: '192.168.10.24', actor: gideon, event: 'FOLLOW_UP_NOTIF', resource: 'Tindak lanjut reminder H-30 PKS', integrity: 'valid' },
    { id: 7, occurredAt: '2026-11-14T09:05:00Z', ipAddress: '192.168.10.24', actor: gideon, event: 'FOLLOW_UP_NOTIF', resource: 'Tindak lanjut reminder H-30 MoU', integrity: 'valid' },
];

export default {
    layout: { user: adminUser, notifications },
    entries,
};
