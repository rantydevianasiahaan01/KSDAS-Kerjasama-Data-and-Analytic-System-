/**
 * Notifikasi header (frame #3). `createdAt` dibuat relatif terhadap waktu muat
 * agar teks "5 menit yang lalu" pada mock tetap masuk akal.
 * @typedef {{ id: number, actor: { id: number, name: string }, action: string, target: string, excerpt: string, createdAt: string, read: boolean }} Notification
 */
const minutesAgo = (minutes) => new Date(Date.now() - minutes * 60_000).toISOString();

const actor = { id: 11, name: 'Ranty Deviana Siahaan' };
const comment = {
    actor,
    action: 'mengomentari',
    target: 'PKS PT. Telkom Indonesia',
    excerpt: 'Mohon revisi pasal 4 terkait kuota magang mahasiswa',
};

/** @type {Notification[]} */
export const notifications = [
    { id: 1, ...comment, createdAt: minutesAgo(5), read: false },
    { id: 2, ...comment, createdAt: minutesAgo(7), read: false },
    { id: 3, ...comment, createdAt: minutesAgo(10), read: true },
    { id: 4, ...comment, createdAt: minutesAgo(15), read: true },
    { id: 5, ...comment, createdAt: minutesAgo(45), read: true },
    { id: 6, ...comment, createdAt: minutesAgo(5 * 24 * 60), read: true },
    { id: 7, ...comment, createdAt: minutesAgo(5 * 24 * 60 + 30), read: true },
];
