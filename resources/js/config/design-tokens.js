/**
 * Daftar token untuk halaman uji /dev/tokens. Hanya nama; nilainya dibaca dari
 * CSS variables di resources/css/app.css agar tidak ada hex ganda di JS.
 */
const tokenGroups = [
    { title: 'Permukaan', tokens: ['bg', 'surface', 'surface-muted', 'surface-selected'] },
    { title: 'Merek', tokens: ['sidebar', 'hero', 'primary', 'primary-border', 'on-primary', 'on-primary-muted', 'on-primary-subtle', 'highlight'] },
    { title: 'Teks', tokens: ['fg', 'fg-ink', 'fg-muted', 'fg-subtle', 'fg-label', 'fg-body', 'link', 'icon', 'menu-fg', 'menu-icon'] },
    { title: 'Garis', tokens: ['border', 'border-strong', 'border-input', 'border-soft', 'border-menu', 'divider'] },
    { title: 'Status', tokens: ['success', 'success-strong', 'danger', 'danger-strong', 'danger-text', 'danger-soft', 'danger-icon-bg', 'danger-badge', 'info', 'info-track', 'warning', 'warning-icon', 'warning-soft', 'warning-icon-bg', 'attention', 'notify'] },
    { title: 'Badge', tokens: ['badge-active-bg', 'badge-active-fg', 'badge-inactive-bg', 'badge-inactive-fg', 'badge-valid-bg', 'badge-valid-fg', 'badge-event-bg', 'badge-event-fg'] },
    { title: 'Data viz', tokens: ['track', 'progress-track', 'bar', 'map-surface', 'map-border', 'avatar', 'qa-primary', 'qa-tile'] },
    { title: 'Diagram alur', tokens: ['flow-node', 'flow-node-fg', 'flow-pill-bg', 'flow-pill-fg', 'flow-soft', 'flow-soft-fg', 'flow-card', 'flow-ia-pill-bg', 'flow-ia-pill-fg', 'connector'] },
    { title: 'Struktur organisasi', tokens: ['org-1', 'org-2', 'org-3', 'org-4', 'org-on', 'org-eyebrow', 'org-4-fg', 'org-chip', 'org-line'] },
];

const typeScale = [
    { label: 'Hero / angka stat', className: 'text-[36px] font-bold leading-none' },
    { label: 'Judul halaman', className: 'text-[32px] font-bold leading-none' },
    { label: 'Judul login', className: 'text-[28px] font-bold leading-none' },
    { label: 'Menu sidebar', className: 'text-[18px] leading-none' },
    { label: 'Judul panel', className: 'text-[17px] font-bold leading-none' },
    { label: 'Header tabel', className: 'text-[15px] font-bold leading-none' },
    { label: 'Teks isi / label', className: 'text-[14px] leading-none' },
    { label: 'Sel tabel', className: 'text-[13px] leading-none' },
    { label: 'Badge / caption', className: 'text-[12px] font-bold leading-none' },
    { label: 'Keterangan kecil', className: 'text-[11px] leading-none' },
    { label: 'Inter — form login', className: 'font-inter text-[14px] leading-none' },
    { label: 'Inter — metrik', className: 'font-inter text-[18px] font-bold leading-none' },
];

const radii = ['map', 'control-sm', 'control', 'tile', 'item', 'dialog', 'table', 'card', 'hero'];

export default { tokenGroups, typeScale, radii };
