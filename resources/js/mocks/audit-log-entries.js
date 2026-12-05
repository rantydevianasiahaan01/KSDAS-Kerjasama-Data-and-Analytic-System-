/**
 * Log audit contoh (admin.pdf hlm. 17), terbaru lebih dulu.
 * `hash` = HMAC-SHA256(prevHash | payload) — disegel seolah oleh server (lib/hash.js),
 * sehingga tombol "Verifikasi" benar-benar menghitung ulang dan mencocokkan.
 * @typedef {{ id: number|string, occurredAt: string, ipAddress: string, actor: { name: string, role: string }, event: string, resource: string, prevHash?: string, hash?: string }} AuditEntry
 */

/** @type {AuditEntry[]} */
export const auditEntries = [
    {
        id: 105,
        occurredAt: '2026-11-17T03:45:00Z',
        ipAddress: '192.168.10.24',
        actor: { name: 'Dr Gideon', role: 'Admin Kerjasama (WR3)' },
        event: 'FOLLOW_UP_NOTIF',
        resource: 'Tindak lanjut reminder H-30 MoU',
        prevHash: 'f86e748d877352cc8bf95b8b3795fa0cdacd5ad2f0fdc0e4e0c262ba62e91034',
        hash: 'c51dc774193ae557908c6281c7983dbcd3303fed57e36294a324d553cb0f5bb2',
    },
    {
        id: 104,
        occurredAt: '2026-11-17T02:30:00Z',
        ipAddress: '10.0.5.112',
        actor: { name: 'Iswan Perangin-angin', role: 'Dosen (Kaprodi)' },
        event: 'DOWNLOAD_BLOCKED',
        resource: 'Blokir unduh PDF PKS (RBAC 403)',
        prevHash: 'fc3725b3e28f052ed9c4c60d03df3e491bce7a53c7055f1517605edfcf8b9a0d',
        hash: 'f86e748d877352cc8bf95b8b3795fa0cdacd5ad2f0fdc0e4e0c262ba62e91034',
    },
    {
        id: 103,
        occurredAt: '2026-11-17T01:15:00Z',
        ipAddress: '192.168.10.15',
        actor: { name: 'Lyson Paulus Manik', role: 'Admin Kerjasama' },
        event: 'CREATE_USER',
        resource: 'Tambah akun (NIDN AES-256-GCM)',
        prevHash: 'a5032f916b76382bddc107dc802cf13240efb5f078bb273ae76bd4f97d5404c6',
        hash: 'fc3725b3e28f052ed9c4c60d03df3e491bce7a53c7055f1517605edfcf8b9a0d',
    },
    {
        id: 102,
        occurredAt: '2026-11-16T09:50:00Z',
        ipAddress: '10.0.3.45',
        actor: { name: 'Pak sorman', role: 'Pimpinan (Rektor IT Del)' },
        event: 'DOWNLOAD_PDF',
        resource: 'Unduh berkas resmi MoU Telkom',
        prevHash: '961403b73fc0b7525531a27fd6a3bb7328f1f9f2f3d15b2f4671f085462b4a04',
        hash: 'a5032f916b76382bddc107dc802cf13240efb5f078bb273ae76bd4f97d5404c6',
    },
    {
        id: 101,
        occurredAt: '2026-11-16T07:12:00Z',
        ipAddress: '192.168.10.24',
        actor: { name: 'Dr karina', role: 'Admin Kerjasama (WR3)' },
        event: 'UPDATE_STRUCTURE',
        resource: 'Perbarui riwayat pejabat penandatangan',
        prevHash: '0000000000000000000000000000000000000000000000000000000000000000',
        hash: '961403b73fc0b7525531a27fd6a3bb7328f1f9f2f3d15b2f4671f085462b4a04',
    },
];
