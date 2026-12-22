import { useRef, useState } from 'react';
import {
    DEFAULT_MAX_REPORT_KB,
    EVIDENCE_KINDS,
    benefitLabel,
    canDownloadReport,
    documentCode,
    evidenceCount,
    evidenceFiles,
    evidenceKindLabel,
    filterEvidence,
    formatFileSize,
    formatShortDate,
    sortByNewest,
    summarizeBenefits,
} from '../../lib/modul-c/benefits';
import Button from '../ui/Button';
import DropdownMenu from '../ui/DropdownMenu';
import Modal from '../ui/Modal';
import ProgressBar from '../ui/ProgressBar';
import RowActionsMenu from '../ui/RowActionsMenu';
import SearchInput from '../ui/SearchInput';
import { useToast } from '../ui/Toast';
import ActivityFormModal from './ActivityFormModal';
import ActivityTable from './ActivityTable';
import AssetIcon from './AssetIcon';
import BenefitFormModal from './BenefitFormModal';
import EvidenceSource from './EvidenceSource';
import EvidenceTraceCard from './EvidenceTraceCard';
import EvidenceTraceMatrix from './EvidenceTraceMatrix';
import EvidenceUploadModal from './EvidenceUploadModal';
import MaskIcon from './MaskIcon';
import actionDownloadIcon from './icons/action-download.svg';
import actionEyeIcon from './icons/action-eye.svg';
import alertIcon from './icons/alert.svg';
import backIaIcon from './icons/back-ia.svg';
import chevronSmallIcon from './icons/chevron-down-small.svg';
import chevronWhiteIcon from './icons/chevron-down-white.svg';
import eyeIcon from './icons/eye.svg';
import giftIcon from './icons/gift.svg';
import infoNavyIcon from './icons/info-navy.svg';
import calendarIcon from './icons/stat-calendar.svg';
import clipIcon from './icons/stat-clip.svg';
import shieldIcon from './icons/stat-shield.svg';
import usersIcon from './icons/stat-users.svg';

/** Ikon Figma KSDAS (frame 154:1718, 154:2016, 105:3734, 154:3468), dipakai apa adanya. */
const ICONS = {
    eye: { src: eyeIcon, box: 12, width: 12, height: 12 },
    info: { src: infoNavyIcon, box: 16, width: 16, height: 16 },
    chevron: { src: chevronWhiteIcon, box: 14, width: 14, height: 14 },
    chevronSmall: { src: chevronSmallIcon, box: 14, width: 14, height: 14 },
    alert: { src: alertIcon, box: 18, width: 18, height: 18 },
    gift: { src: giftIcon, box: 24, width: 24, height: 24 },
    calendar: { src: calendarIcon, box: 18, width: 18, height: 18 },
    users: { src: usersIcon, box: 18, width: 18, height: 18 },
    clip: { src: clipIcon, box: 18, width: 18, height: 18 },
    shield: { src: shieldIcon, box: 18, width: 18, height: 18 },
    view: { src: actionEyeIcon, box: 14, width: 14, height: 14 },
    download: { src: actionDownloadIcon, box: 14, width: 14, height: 14 },
};

const unavailable = async () => ({ ok: false, message: 'Aksi belum tersedia.' });
const WAITING_BE = 'Menunggu BE: data ini belum tersedia.';
const ALL_KINDS = 'ALL';
/** Tab pembuka untuk tiap `initialAction`. */
const INITIAL_TABS = { kegiatan: 'kegiatan', manfaat: 'manfaat', bukti: 'bukti', telusur: 'telusur' };

/** Isian entri yang tidak diubah saat hanya buktinya yang diganti (BE `ubah` meminta semua kolom). */
const entryFields = (entry) => ({ date: entry.date, type: entry.type, description: entry.description });

/** Judul halaman (Figma 154:1770 / 105:3735): kembali, jejak, judul, naskah; kanan = Mode lihat atau tombol admin. */
function PageTitle({ document, backHref, canEdit, canRecord, canRecordActivity, canUpload, onRecord }) {
    // ASUMSI: "Unggah bukti dukung" hanya muncul bila sudah ada manfaat yang bisa diberi bukti (bukti wajib tertaut ke manfaat).
    const recordOptions = [
        ...(canRecordActivity ? [{ value: 'kegiatan', label: 'Catat kegiatan' }] : []),
        { value: 'manfaat', label: 'Catat manfaat nyata' },
        ...(canUpload ? [{ value: 'bukti', label: 'Unggah bukti dukung' }] : []),
    ];

    return (
        <div className="flex items-start gap-2.5 max-sm:flex-wrap">
            <div className="flex min-w-0 items-start gap-3.5">
                {backHref ? (
                    <a href={backHref} aria-label="Kembali ke naskah" title="Kembali ke naskah" className="mt-0.5 shrink-0 rounded-control-sm hover:opacity-70 focus-visible:outline-2 focus-visible:outline-link">
                        <MaskIcon src={backIaIcon} width={22} height={22} className="block text-fg" />
                    </a>
                ) : null}
                <div className="flex min-w-0 flex-col gap-[3px]">
                    {document ? (
                        <p className="text-[12px] leading-normal font-medium whitespace-pre text-fg-subtle max-sm:whitespace-pre-wrap">{`${document.type}  ›  ${documentCode(document)}  ›  Manfaat Nyata & Bukti Asesor`}</p>
                    ) : null}
                    <h1 className="text-[26px] leading-normal font-bold text-fg">Manfaat Nyata &amp; Bukti Asesor</h1>
                    {document ? (
                        <p className="truncate text-[12.5px] leading-normal text-fg-subtle">
                            {document.title} · {document.partner}
                        </p>
                    ) : null}
                </div>
            </div>
            <div className="ml-auto flex shrink-0 items-center gap-2.5">
                {canEdit ? (
                    <>
                        {/* ASUMSI: "Ekspor paket bukti" nonaktif, BE belum punya ekspor paket bukti. */}
                        <Button variant="ghost" disabled title="Menunggu BE: ekspor paket bukti belum tersedia.">
                            Ekspor paket bukti
                        </Button>
                        {canRecord ? (
                            <DropdownMenu
                                label="Catat"
                                options={recordOptions}
                                value={null}
                                onChange={onRecord}
                                triggerClassName="inline-flex h-[41px] items-center gap-2 rounded-control-sm border border-primary-border bg-primary pr-3.5 pl-4 text-[12px] font-semibold text-on-primary transition hover:brightness-110 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-link"
                                renderTrigger={() => (
                                    <>
                                        + Catat
                                        <AssetIcon icon={ICONS.chevron} />
                                    </>
                                )}
                            />
                        ) : null}
                    </>
                ) : (
                    <span className="inline-flex items-center gap-[5px] rounded-[20px] bg-surface-selected px-2.5 py-1 text-[11.5px] leading-normal font-semibold text-fg">
                        <AssetIcon icon={ICONS.eye} />
                        Mode lihat
                    </span>
                )}
            </div>
        </div>
    );
}

/** Kartu info naskah (Figma 154:1783). */
function DocumentInfo({ document }) {
    const items = [
        ['ID', documentCode(document)],
        ['Jenis', document.type],
        // ASUMSI: Induk, Berlaku, Status, Penanggung jawab, dan Fakultas/Prodi disembunyikan; BE panel ini hanya mengirim
        // id, jenis, judul, dan mitra naskah.
    ];

    return (
        <dl className="flex flex-wrap gap-x-10 gap-y-3 rounded-dialog bg-surface px-6 py-4">
            {items.map(([label, value]) => (
                <div key={label} className="flex flex-col gap-[3px] leading-normal">
                    <dt className="text-[11.5px] text-fg-subtle">{label}</dt>
                    <dd className="text-[13px] font-semibold text-fg">{value}</dd>
                </div>
            ))}
        </dl>
    );
}

/** Banner info (Figma 154:1803). */
function Banner({ children }) {
    return (
        <p role="status" className="flex items-start gap-2.5 rounded-control bg-surface-selected px-4 py-3 text-[12.5px] leading-normal font-medium text-fg">
            <AssetIcon icon={ICONS.info} />
            <span className="min-w-0 flex-1">{children}</span>
        </p>
    );
}

/** Kartu ringkasan (Figma 105:3768). `disabled` = data belum ada di BE (ditampilkan nonaktif). */
function StatCard({ icon, label, value, note, disabled = false, children }) {
    return (
        <article title={disabled ? WAITING_BE : undefined} aria-disabled={disabled || undefined} className={`flex min-w-0 flex-1 items-start gap-3 rounded-dialog bg-surface p-4 ${disabled ? 'opacity-60' : ''}`}>
            <span aria-hidden="true" className="flex size-9 shrink-0 items-center justify-center rounded-control bg-surface-selected">
                <AssetIcon icon={ICONS[icon]} />
            </span>
            <div className="flex min-w-0 flex-1 flex-col gap-[3px] leading-normal">
                <h2 className="text-[11.5px] font-normal text-fg-subtle">{label}</h2>
                <p className="text-[22px] font-bold text-fg">{value}</p>
                {children}
                <p className="text-[11px] text-fg-subtle">{note}</p>
            </div>
        </article>
    );
}

/** `showActivities` = false: kartu "Kegiatan & kunjungan" disembunyikan (N9, tab Kegiatan ditunda PM 14/12). */
function StatCards({ stats, showActivities = false }) {
    return (
        // Layar < lg = 2 kolom; bila jumlah kartu ganjil (tanpa kartu kegiatan), kartu terakhir melebar penuh.
        <section aria-label="Ringkasan bukti" className="flex gap-4 max-lg:grid max-lg:grid-cols-2 max-lg:[&>*:last-child:nth-child(odd)]:col-span-2 max-sm:gap-2.5">
            {/* ASUMSI: kartu kegiatan & penerima manfaat nonaktif karena BE belum punya data kegiatan/kunjungan dan jumlah penerima manfaat. */}
            {showActivities ? <StatCard icon="calendar" label="Kegiatan & kunjungan" value="—" note="Menunggu BE" disabled /> : null}
            <StatCard icon="users" label="Penerima manfaat" value="—" note="Menunggu BE" disabled />
            {/* ASUMSI: keterangan "menunggu verifikasi" disembunyikan, BE belum punya status verifikasi berkas. */}
            <StatCard icon="clip" label="Bukti dukung" value={stats.files} note="berkas" />
            <StatCard icon="shield" label="Kelengkapan bukti" value={`${stats.percent}%`} note={`${stats.withEvidence} dari ${stats.total} manfaat berbukti`}>
                <ProgressBar value={stats.percent} label="Kelengkapan bukti" fillClass="bg-success" className="h-1.5" />
            </StatCard>
        </section>
    );
}

/** Tab (Figma 154:1808): aktif = garis navy 2,5 px + badge biru muda; nonaktif = abu. */
function Tabs({ tabs, active, onChange }) {
    return (
        <div role="tablist" aria-label="Bagian bukti asesor" className="flex items-end gap-1 border-b border-border max-sm:overflow-x-auto max-sm:overflow-y-hidden">
            {tabs.map((tab) => {
                const selected = tab.id === active;

                return (
                    <button
                        key={tab.id}
                        id={`tab-${tab.id}`}
                        type="button"
                        role="tab"
                        aria-selected={selected}
                        aria-controls={selected ? `panel-${tab.id}` : undefined}
                        disabled={tab.disabled}
                        title={tab.disabled ? tab.reason : undefined}
                        onClick={() => onChange(tab.id)}
                        className={`-mb-px flex items-center gap-[7px] border-b-[2.5px] px-4 py-[11px] max-sm:shrink-0 max-sm:whitespace-nowrap text-[13.5px] leading-normal focus-visible:outline-2 focus-visible:outline-link disabled:cursor-not-allowed disabled:opacity-60 ${
                            selected ? 'border-fg font-semibold text-fg' : 'border-transparent font-medium text-fg-subtle'
                        }`}
                    >
                        {tab.label}
                        {tab.count !== undefined ? (
                            <span className={`rounded-[20px] px-2.5 py-1 text-[11.5px] leading-none font-semibold ${selected ? 'bg-surface-selected text-fg' : 'bg-progress-track text-fg-subtle'}`}>{tab.count}</span>
                        ) : null}
                    </button>
                );
            })}
        </div>
    );
}

/** Peringatan kelengkapan (Figma 105:3826). `onComplete` = buka modal unggah untuk manfaat pertama yang belum berbukti. */
function EvidenceWarning({ missing, onComplete = null }) {
    return (
        <div role="status" className="mb-4 flex items-center gap-2.5 rounded-control border border-warning-icon-bg bg-warning-soft px-3.5 py-3 text-warning-icon">
            <AssetIcon icon={ICONS.alert} />
            <div className="flex min-w-0 flex-1 flex-col gap-0.5 leading-normal">
                <p className="text-[12px] font-bold">Bukti belum lengkap untuk penelusuran asesor</p>
                {/* ASUMSI: bagian "… dan n kegiatan" dihilangkan, BE belum punya data kegiatan. */}
                <p className="text-[11.5px]">{missing} manfaat nyata belum memiliki bukti dukung. Lengkapi sebelum paket bukti diekspor.</p>
            </div>
            {onComplete ? (
                <Button variant="ghost" onClick={onComplete} className="shrink-0">
                    Lengkapi sekarang
                </Button>
            ) : null}
        </div>
    );
}

/** Keadaan kosong (Figma 154:3468). */
function EmptyState({ canRecord }) {
    return (
        <div className="flex flex-col items-center gap-2 px-5 py-[50px] text-center leading-normal">
            <span aria-hidden="true" className="flex size-[52px] items-center justify-center rounded-[26px] bg-surface-selected">
                <AssetIcon icon={ICONS.gift} />
            </span>
            <p className="text-[16px] font-bold text-fg">Belum ada bukti kegiatan</p>
            <p className="text-[12.5px] text-fg-subtle">
                {canRecord
                    ? // ASUMSI: teks untuk admin tidak ada di desain (desain hanya mode lihat).
                      'Gunakan tombol + Catat untuk mencatat manfaat nyata pertama naskah ini.'
                    : 'Kegiatan, manfaat nyata, dan bukti akan tampil di sini setelah Admin Biro Kerja Sama mencatatnya.'}
            </p>
        </div>
    );
}

/**
 * Tabel Manfaat Nyata. ASUMSI: desain tab Manfaat Nyata belum ada; gaya tabel mengikuti tabel kegiatan (Figma 154:1824)
 * dengan kolom disesuaikan ke data BE: Tanggal, Kategori, Uraian manfaat, Bukti (+ Aksi untuk admin).
 */
function BenefitTable({ entries, canEdit, canUpload, onEdit, onDelete, onShowEvidence, onUpload }) {
    const headClass = 'px-3 py-2.5 text-left text-[12px] leading-normal font-normal text-fg-subtle';

    return (
        <div className="relative overflow-x-auto">
            <table className="w-full min-w-[560px] table-fixed border-collapse leading-normal">
                <caption className="sr-only">Daftar manfaat nyata</caption>
                <colgroup>
                    <col className="w-[122px]" />
                    <col className="w-[200px]" />
                    <col />
                    <col className="w-[110px]" />
                    {canEdit ? <col className="w-[56px]" /> : null}
                </colgroup>
                <thead>
                    <tr className="border-b border-border-soft">
                        <th scope="col" className={headClass}>
                            Tanggal
                        </th>
                        <th scope="col" className={headClass}>
                            Kategori
                        </th>
                        <th scope="col" className={headClass}>
                            Uraian manfaat
                        </th>
                        <th scope="col" className={headClass}>
                            Bukti
                        </th>
                        {canEdit ? (
                            <th scope="col" className={headClass}>
                                <span className="sr-only">Aksi</span>
                            </th>
                        ) : null}
                    </tr>
                </thead>
                <tbody>
                    {entries.map((entry) => {
                        const files = evidenceCount(entry);
                        const locked = entry.editable === false;

                        return (
                            <tr key={entry.id} className="border-b border-border-soft align-middle">
                                <td className="px-3 py-3.5 text-[12.5px] font-semibold text-fg">{entry.date ? formatShortDate(entry.date) : '-'}</td>
                                <td className="px-3 py-3.5">
                                    <span className="inline-block max-w-full truncate rounded-[20px] bg-surface-selected px-2.5 py-1 align-middle text-[11.5px] font-semibold text-fg">{benefitLabel(entry.type)}</span>
                                </td>
                                <td className="px-3 py-3.5">
                                    <p className="line-clamp-2 text-[12.5px] font-semibold break-words text-fg">{entry.description}</p>
                                    <EvidenceSource source={entry.source} />
                                    {/* S5-04: entri lama di naskah non-IA terkunci (keterangan hanya relevan untuk admin). */}
                                    {canEdit && locked ? <p className="text-[11.5px] text-fg-subtle">Terkunci: naskah bukan IA, hanya dapat dihapus</p> : null}
                                </td>
                                <td className="px-3 py-3.5 text-[12.5px]">
                                    {/* ASUMSI (drill-down asesor, AC US-2.15): "n berkas" membuka tab Bukti Dukung tersaring ke manfaat ini;
                                        "Perlu bukti" (admin) langsung membuka modal unggah. Desain hanya menampilkan teks. */}
                                    {files > 0 ? (
                                        <button type="button" onClick={() => onShowEvidence(entry)} className="text-fg-label underline-offset-2 hover:text-link hover:underline focus-visible:outline-2 focus-visible:outline-link">
                                            {files} berkas
                                        </button>
                                    ) : canUpload && !locked ? (
                                        <button type="button" onClick={() => onUpload(entry)} className="font-medium text-danger underline-offset-2 hover:underline focus-visible:outline-2 focus-visible:outline-link">
                                            Perlu bukti
                                        </button>
                                    ) : (
                                        <span className="font-medium text-danger">Perlu bukti</span>
                                    )}
                                </td>
                                {canEdit ? (
                                    <td className="px-3 py-3.5 text-center">
                                        {/* ASUMSI: bukti IA turunan hanya dibaca di halaman MoU/PKS; diubah di halaman IA asalnya. */}
                                        {entry.source ? null : (
                                            <RowActionsMenu
                                                label={`Aksi untuk manfaat ${entry.description}`}
                                                actions={[
                                                    ...(locked ? [] : [{ key: 'edit', label: 'Ubah', icon: 'edit', onSelect: () => onEdit(entry) }]),
                                                    { key: 'delete', label: 'Hapus', icon: 'trash', tone: 'danger', onSelect: () => onDelete(entry) },
                                                ]}
                                            />
                                        )}
                                    </td>
                                ) : null}
                            </tr>
                        );
                    })}
                </tbody>
            </table>
        </div>
    );
}

/**
 * Tabel "Bukti Dukung" (Figma 154:2017, mode lihat; kolom admin dari 105:3848): Berkas, Jenis bukti, Ditautkan ke, Tanggal,
 * Aksi. ASUMSI: kolom Verifikasi disembunyikan (BE belum punya status verifikasi); "Tanggal" = tanggal manfaat
 * (BE belum menyimpan tanggal dokumen); PDF hanya "Unduh" karena BE selalu mengirim PDF sebagai unduhan, tautan "Lihat".
 */
function EvidenceTable({ files, canEdit, downloadableDocumentIds = null, onRemove }) {
    const headClass = 'px-3 py-2.5 text-left text-[12px] leading-normal font-normal text-fg-subtle';
    const actionClass = 'inline-flex items-center gap-[5px] text-[12.5px] font-semibold text-link hover:underline focus-visible:outline-2 focus-visible:outline-link';

    return (
        <div className="relative overflow-x-auto">
            <table className="w-full min-w-[640px] table-fixed border-collapse leading-normal">
                <caption className="sr-only">Daftar bukti dukung</caption>
                <colgroup>
                    <col />
                    <col className="w-[170px]" />
                    <col className="w-[230px]" />
                    <col className="w-[110px]" />
                    <col className="w-[110px]" />
                    {canEdit ? <col className="w-[56px]" /> : null}
                </colgroup>
                <thead>
                    <tr className="border-b border-border-soft">
                        {['Berkas', 'Jenis bukti', 'Ditautkan ke', 'Tanggal', 'Aksi'].map((header) => (
                            <th key={header} scope="col" className={headClass}>
                                {header}
                            </th>
                        ))}
                        {canEdit ? (
                            <th scope="col" className={headClass}>
                                <span className="sr-only">Menu</span>
                            </th>
                        ) : null}
                    </tr>
                </thead>
                <tbody>
                    {files.map((file) => (
                        <tr key={file.key} className="border-b border-border-soft align-middle">
                            <td className="px-3 py-3.5">
                                <p className="truncate text-[12.5px] font-semibold text-fg" title={file.name}>
                                    {file.name}
                                </p>
                                <p className="text-[11.5px] text-fg-subtle">{file.kind === 'LAPORAN' ? formatFileSize(file.size) || 'PDF' : 'tautan eksternal'}</p>
                            </td>
                            <td className="px-3 py-3.5 text-[12.5px] text-fg-label">{evidenceKindLabel(file.kind)}</td>
                            <td className="px-3 py-3.5">
                                <p className="truncate text-[12.5px] text-fg-label" title={file.entry.description}>
                                    Manfaat · {file.entry.description}
                                </p>
                                <EvidenceSource source={file.entry.source} />
                            </td>
                            <td className="px-3 py-3.5 text-[12.5px] text-fg-label">{file.entry.date ? formatShortDate(file.entry.date) : '-'}</td>
                            <td className="px-3 py-3.5">
                                {file.kind === 'TAUTAN' ? (
                                    <a href={file.url} target="_blank" rel="noopener noreferrer" className={actionClass}>
                                        <AssetIcon icon={ICONS.view} />
                                        Lihat
                                    </a>
                                ) : canDownloadReport(file.entry, downloadableDocumentIds) ? (
                                    <a href={file.url} download={file.name} className={actionClass}>
                                        <AssetIcon icon={ICONS.download} />
                                        Unduh
                                    </a>
                                ) : (
                                    // BUG-C-004 (ASUMSI tampilan): tanpa izin unduh (mis. akun tanpa jabatan), tombol diganti "-"
                                    // karena unduhannya pasti ditolak 403 oleh route unduhan.
                                    <span className="text-[12.5px] text-fg-subtle">
                                        -<span className="sr-only">Anda tidak memiliki akses mengunduh {file.name}</span>
                                    </span>
                                )}
                            </td>
                            {canEdit ? (
                                <td className="px-3 py-3.5 text-center">
                                    {/* Entri lama di naskah non-IA tidak bisa diubah BE (S5-04), jadi buktinya juga tidak bisa dilepas satu per satu.
                                        Bukti IA turunan dilepas di halaman IA asalnya. */}
                                    {file.entry.editable === false || file.entry.source ? null : (
                                        <RowActionsMenu label={`Aksi untuk berkas ${file.name}`} actions={[{ key: 'delete', label: 'Hapus', icon: 'trash', tone: 'danger', onSelect: () => onRemove(file) }]} />
                                    )}
                                </td>
                            ) : null}
                        </tr>
                    ))}
                </tbody>
            </table>
        </div>
    );
}

/** Baris cari & saring tab Bukti Dukung (Figma 105:3834). */
function EvidenceToolbar({ search, onSearch, kind, onKind, canEdit }) {
    const selectClass = 'flex h-9 w-[170px] shrink-0 items-center gap-2 rounded-control-sm border border-border bg-surface px-3 text-left text-[12px] text-fg-subtle';
    const kindOptions = [{ value: ALL_KINDS, label: 'Semua jenis bukti' }, ...EVIDENCE_KINDS.map((item) => ({ value: item.id, label: item.label }))];

    return (
        <div className="mb-4 flex items-center gap-2.5">
            {/* ASUMSI: teks cari tanpa "nomor dokumen" (belum ada di BE); ui/SearchInput lebarnya tetap 259 px. */}
            <SearchInput value={search} onChange={onSearch} placeholder="Cari nama berkas atau manfaat" label="Cari bukti dukung" />
            <DropdownMenu
                label="Jenis bukti"
                options={kindOptions}
                value={kind}
                onChange={onKind}
                triggerClassName={`${selectClass} hover:border-border-input focus-visible:outline-2 focus-visible:outline-link`}
                renderTrigger={(selected) => (
                    <>
                        <span className="min-w-0 flex-1 truncate">{selected?.option.label ?? 'Semua jenis bukti'}</span>
                        <AssetIcon icon={ICONS.chevronSmall} />
                    </>
                )}
            />
            {canEdit ? (
                // ASUMSI: saringan verifikasi nonaktif, BE belum punya status verifikasi berkas.
                <span title="Menunggu BE: status verifikasi belum tersedia." className="inline-flex">
                    <button type="button" disabled aria-label="Verifikasi: Semua verifikasi" className={`${selectClass} cursor-not-allowed opacity-60`}>
                        <span className="min-w-0 flex-1 truncate">Semua verifikasi</span>
                        <AssetIcon icon={ICONS.chevronSmall} />
                    </button>
                </span>
            ) : null}
        </div>
    );
}

/** Konfirmasi hapus (ui/Modal), untuk manfaat maupun satu berkas bukti. */
function DeleteDialog({ title, message, onConfirm, onClose, boundsRef }) {
    const [deleting, setDeleting] = useState(false);
    const confirm = async () => {
        setDeleting(true);
        const ok = await onConfirm();
        if (!ok) setDeleting(false);
    };

    return (
        <Modal
            open
            onClose={onClose}
            boundsRef={boundsRef}
            width={480}
            title={title}
            footer={
                <>
                    <Button variant="ghost" onClick={onClose} disabled={deleting}>
                        Batal
                    </Button>
                    <Button variant="danger" onClick={confirm} disabled={deleting} aria-busy={deleting || undefined}>
                        {deleting ? 'Menghapus…' : 'Ya, hapus'}
                    </Button>
                </>
            }
        >
            <p className="font-inter text-[13px] leading-5 text-fg">{message}</p>
        </Modal>
    );
}


/**
 * UI-C04 RealBenefitEvidencePanel (US-2.15): halaman "Manfaat Nyata & Bukti Asesor" satu naskah (Figma KSDAS 105:3720,
 * 154:1718, 154:1911, 154:3362; modal 105:1822 & 105:5189). Data masuk lewat props; simpan/ubah/hapus/unggah lewat
 * callback (halaman yang memanggil BE). Tab Manfaat Nyata = daftar manfaat; tab Bukti Dukung = PDF laporan & tautan;
 * tab Telusur Asesor = matriks (admin, 747:2761) atau kartu jejak (mode lihat, 747:2766). Tab Kegiatan & Kunjungan
 * (747:2754) DITUNDA PM (14/12, audit N9): BE belum punya tabel kegiatan, jadi tab, menu "Catat kegiatan", dan kartu
 * ringkasannya hanya muncul bila `sampleActivities` diisi. Halaman Modul C saat ini tidak mengisinya. Sementara itu
 * kunjungan dicatat sebagai manfaat nyata berjenis KUNJUNGAN.
 *
 * Props:
 * - document: { id, type, title, partner, canAddEvidence?, canUploadReport? } | null
 * - entries: { id: string(uuid), documentId, date: 'YYYY-MM-DD'|null, type, description, link: string|null,
 *     editable?: boolean, report: { id, name, size, url }|null,
 *     source?: { id, type, title, href? } }[] = []   `source` = bukti milik IA turunan (H8): asalnya ditampilkan, baca saja
 * - canEdit: boolean = false            false = mode lihat (asesor/auditor/non-admin)
 * - canAddEvidence: boolean = true      S5-04: false untuk naskah non-IA (tidak bisa mencatat, entri lama hanya dihapus)
 * - canUploadReport: boolean = true     false = modal unggah hanya menerima tautan
 * - maxReportKb: number = 10240         batas ukuran PDF dari BE
 * - downloadableDocumentIds: number[]|null = null   id naskah yang PDF laporannya boleh diunduh (BE, ProdiScope N22);
 *     null = semua boleh; naskah lain → tombol "Unduh" diganti "-" (BUG-C-004). Tautan "Lihat" tetap tampil.
 * - backHref: string|null = null        tujuan tombol kembali (detail/daftar naskah); null = tombol tidak tampil
 * - sampleActivities: Activity[]|null = null   kegiatan CONTOH (lib/modul-c/activities.js), selalu diberi label
 *     "Data contoh" dan tidak ikut dihitung di kartu ringkasan; null = tab Kegiatan & Kunjungan, menu "Catat kegiatan",
 *     dan kartu "Kegiatan & kunjungan" tidak tampil (N9), dan initialAction 'kegiatan' membuka tab Manfaat Nyata
 * - initialAction: 'kegiatan'|'manfaat'|'bukti'|'telusur'|null = null   dibuka langsung dari menu naskah: form Catat
 *     kegiatan, form Catat manfaat, tab Bukti Dukung + form unggah, atau tab Telusur Asesor (form hanya untuk admin yang
 *     boleh mencatat)
 * - onAdd(data, file) / onUpdate(id, data, file, removeReport, { onProgress }) / onDelete(id)
 *     → Promise<{ ok: boolean, entry?, message?, errors?: { field: pesan } }>
 *     `file` = PDF laporan (null = tidak diganti), `removeReport` = hapus PDF lama, `onProgress(persen)` saat mengunggah.
 *
 * Contoh: <RealBenefitEvidencePanel document={doc} entries={entries} canEdit canAddEvidence onAdd={add} onUpdate={update} onDelete={remove} />
 */
export default function RealBenefitEvidencePanel({
    document = null,
    entries = [],
    canEdit = false,
    canAddEvidence = true,
    canUploadReport = true,
    maxReportKb = DEFAULT_MAX_REPORT_KB,
    downloadableDocumentIds = null,
    backHref = null,
    sampleActivities = null,
    initialAction = null,
    onAdd = unavailable,
    onUpdate = unavailable,
    onDelete = unavailable,
}) {
    const boundsRef = useRef(null);
    const toast = useToast();
    const canRecord = canEdit && canAddEvidence;
    const canRecordActivity = canRecord && sampleActivities !== null;
    const hasDerived = entries.some((entry) => entry.source);
    // Bukti wajib tertaut ke manfaat yang masih bisa diubah (entri lama di naskah non-IA terkunci, S5-04).
    const uploadTargets = canRecord ? sortByNewest(entries).filter((entry) => entry.editable !== false && !entry.source) : [];
    const firstMissing = uploadTargets.find((entry) => evidenceCount(entry) === 0) ?? null;
    const [activeTab, setActiveTab] = useState(initialAction === 'kegiatan' && !sampleActivities ? 'manfaat' : (INITIAL_TABS[initialAction] ?? 'manfaat'));
    const [recordingActivity, setRecordingActivity] = useState(initialAction === 'kegiatan' && canRecordActivity);
    // null = modal tertutup; { entry: null } = catat baru; { entry } = ubah.
    const [editing, setEditing] = useState(initialAction === 'manfaat' && canRecord ? { entry: null } : null);
    // null = modal unggah tertutup; { entryId } = manfaat yang langsung terpilih (boleh null).
    const [uploading, setUploading] = useState(initialAction === 'bukti' && uploadTargets.length > 0 ? { entryId: firstMissing?.id ?? null } : null);
    // null = tidak ada konfirmasi; { kind: 'entry', entry } atau { kind: 'file', file }.
    const [deleting, setDeleting] = useState(null);
    const [search, setSearch] = useState('');
    const [kind, setKind] = useState(ALL_KINDS);
    const firstWithEvidence = sortByNewest(entries).find((entry) => evidenceCount(entry) > 0) ?? null;
    const stats = summarizeBenefits(entries);
    const missing = stats.total - stats.withEvidence;
    const allFiles = evidenceFiles(entries);
    const shownFiles = filterEvidence(allFiles, { search, kind });

    const notify = (result, success) => {
        toast.show(result?.ok ? success : (result?.message ?? 'Gagal menyimpan. Coba lagi.'));
        return Boolean(result?.ok);
    };

    // Tautan & PDF tidak diubah lewat modal Catat: tautan lama dikirim ulang (BE menghapus tautan bila dikirim kosong),
    // file = null & removeReport = false agar PDF tetap.
    const save = async (data) => {
        const entry = editing?.entry;
        const result = entry ? await onUpdate(entry.id, { ...data, link: entry.link ?? null }, null, false) : await onAdd({ ...data, link: null }, null);
        if (notify(result, entry ? 'Manfaat nyata diperbarui.' : 'Manfaat nyata dicatat.')) setEditing(null);
        return result;
    };

    // Unggah bukti = ubah entri dengan isian lama + PDF baru (menggantikan PDF lama) dan/atau tautan baru.
    const upload = async ({ entry, file, link }, onProgress) => {
        const result = await onUpdate(entry.id, { ...entryFields(entry), link: link || null }, file ?? null, false, { onProgress });
        if (notify(result, 'Bukti dukung disimpan.')) setUploading(null);
        return result;
    };

    const confirmDelete = async () => {
        let result;
        if (deleting.kind === 'entry') {
            result = await onDelete(deleting.entry.id);
        } else {
            const { entry, kind: fileKind } = deleting.file;
            result =
                fileKind === 'LAPORAN'
                    ? await onUpdate(entry.id, { ...entryFields(entry), link: entry.link ?? null }, null, true)
                    : await onUpdate(entry.id, { ...entryFields(entry), link: null }, null, false);
        }
        const ok = notify(result, deleting.kind === 'entry' ? 'Manfaat nyata dihapus.' : 'Bukti dukung dihapus.');
        if (ok) setDeleting(null);
        return ok;
    };

    const openUpload = (entryId = null) => setUploading({ entryId });
    /** Pilihan tombol "+ Catat". */
    const record = (value) => {
        if (value === 'kegiatan') {
            setActiveTab('kegiatan');
            setRecordingActivity(true);
        } else if (value === 'bukti') openUpload(firstMissing?.id ?? null);
        else setEditing({ entry: null });
    };
    const showEvidenceOf = (entry) => {
        setSearch(entry.description);
        setKind(ALL_KINDS);
        setActiveTab('bukti');
    };

    const tabs = [
        // N9: tab Kegiatan ditunda PM (14/12); hanya tampil bila ada data contoh. Jumlahnya tidak ditampilkan agar tidak dikira asli.
        ...(sampleActivities ? [{ id: 'kegiatan', label: 'Kegiatan & Kunjungan' }] : []),
        { id: 'manfaat', label: 'Manfaat Nyata', count: entries.length },
        { id: 'bukti', label: 'Bukti Dukung', count: stats.files },
        { id: 'telusur', label: 'Telusur Asesor' },
    ];
    const deleteMessage =
        deleting?.kind === 'entry'
            ? `Hapus manfaat “${deleting.entry.description}”?${evidenceCount(deleting.entry) > 0 ? ' Bukti dukungnya (tautan dan PDF laporan) ikut terhapus.' : ''}`
            : deleting
              ? `Hapus ${evidenceKindLabel(deleting.file.kind).toLowerCase()} “${deleting.file.name}” dari manfaat “${deleting.file.entry.description}”?`
              : '';

    return (
        <div ref={boundsRef} className="flex flex-col gap-[18px] font-inter">
            <PageTitle
                document={document}
                backHref={backHref}
                canEdit={canEdit}
                canRecord={canRecord}
                canRecordActivity={canRecordActivity}
                canUpload={uploadTargets.length > 0}
                onRecord={record}
            />
            {document ? <DocumentInfo document={document} /> : null}
            {!canEdit ? <Banner>Anda melihat dalam mode baca. Penambahan dan perubahan kegiatan, manfaat, atau bukti dilakukan oleh Admin Biro Kerja Sama.</Banner> : null}
            {canEdit && !canAddEvidence ? (
                <Banner>
                    Bukti kegiatan hanya dapat ditempatkan pada naskah IA. Entri lama di naskah ini hanya dapat dihapus.
                    {hasDerived ? ' Bukti dari IA turunan ikut ditampilkan dan diubah di halaman IA asalnya.' : ''}
                </Banner>
            ) : null}
            {/* ASUMSI: kartu ringkasan hanya untuk admin, mengikuti desain (frame mode lihat 154:1718 tanpa ringkasan). */}
            {canEdit ? <StatCards stats={stats} showActivities={sampleActivities !== null} /> : null}
            <Tabs tabs={tabs} active={activeTab} onChange={setActiveTab} />
            <section id={`panel-${activeTab}`} role="tabpanel" aria-labelledby={`tab-${activeTab}`} className="rounded-dialog bg-surface px-6 py-5">
                {activeTab === 'kegiatan' ? (
                    <>
                        <div className="mb-4">
                            <Banner>Data contoh: daftar ini bukan kegiatan naskah yang sebenarnya. Kegiatan belum bisa dicatat karena tabelnya belum ada di database.</Banner>
                        </div>
                        <ActivityTable activities={sampleActivities} canEdit={canRecord} />
                    </>
                ) : entries.length === 0 ? (
                    <EmptyState canRecord={canRecord} />
                ) : (
                    <>
                        {canEdit && missing > 0 && activeTab !== 'telusur' ? <EvidenceWarning missing={missing} onComplete={firstMissing ? () => openUpload(firstMissing.id) : null} /> : null}
                        {activeTab === 'manfaat' ? (
                            <BenefitTable
                                entries={sortByNewest(entries)}
                                canEdit={canEdit}
                                canUpload={canRecord}
                                onEdit={(entry) => setEditing({ entry })}
                                onDelete={(entry) => setDeleting({ kind: 'entry', entry })}
                                onShowEvidence={showEvidenceOf}
                                onUpload={(entry) => openUpload(entry.id)}
                            />
                        ) : activeTab === 'telusur' && document ? (
                            canEdit ? (
                                <EvidenceTraceMatrix document={document} entries={entries} onShowEvidence={showEvidenceOf} />
                            ) : (
                                <ul aria-label="Jejak bukti" className="flex flex-col gap-3">
                                    {/* Desain: kartu pertama terbuka; di sini manfaat terbaru yang sudah berbukti agar berkasnya langsung terlihat. */}
                                    {sortByNewest(entries).map((entry) => (
                                        <EvidenceTraceCard
                                            key={entry.id}
                                            // Bukti IA turunan: kotak NASKAH menampilkan kode dan judul IA asalnya.
                                            entry={entry.source ? { ...entry, naskahTitle: entry.source.title } : entry}
                                            documentType={entry.source?.type ?? document.type}
                                            partner={entry.source ? null : document.partner}
                                            defaultOpen={entry.id === firstWithEvidence?.id}
                                            canDownload={canDownloadReport(entry, downloadableDocumentIds)}
                                        />
                                    ))}
                                </ul>
                            )
                        ) : (
                            <>
                                {/* ASUMSI: desain mode lihat (154:2016) tanpa baris cari; tetap ditampilkan agar saringan dari
                                    "n berkas" (drill-down asesor) terlihat dan bisa dihapus. Saringan verifikasi hanya untuk admin. */}
                                <EvidenceToolbar search={search} onSearch={setSearch} kind={kind} onKind={setKind} canEdit={canEdit} />
                                {shownFiles.length > 0 ? (
                                    <EvidenceTable
                                        files={shownFiles}
                                        canEdit={canEdit}
                                        downloadableDocumentIds={downloadableDocumentIds}
                                        onRemove={(file) => setDeleting({ kind: 'file', file })}
                                    />
                                ) : (
                                    // ASUMSI: teks keadaan kosong tab Bukti Dukung tidak ada di desain.
                                    <p className="py-10 text-center text-[12.5px] leading-normal text-fg-subtle">
                                        {allFiles.length === 0 ? 'Belum ada bukti dukung yang diunggah.' : 'Tidak ada berkas yang cocok dengan pencarian.'}
                                    </p>
                                )}
                                <p className="mt-3 text-[11px] leading-normal text-fg-subtle">
                                    Menampilkan {shownFiles.length} dari {allFiles.length} berkas
                                </p>
                            </>
                        )}
                    </>
                )}
            </section>

            {recordingActivity ? <ActivityFormModal document={document} entries={entries} onClose={() => setRecordingActivity(false)} boundsRef={boundsRef} /> : null}
            {editing ? <BenefitFormModal key={editing.entry?.id ?? 'baru'} entry={editing.entry} document={document} onSubmit={save} onClose={() => setEditing(null)} boundsRef={boundsRef} /> : null}
            {uploading ? (
                <EvidenceUploadModal
                    key={uploading.entryId ?? 'pilih'}
                    entries={uploadTargets}
                    initialEntryId={uploading.entryId}
                    document={document}
                    canUploadReport={canUploadReport}
                    maxReportKb={maxReportKb}
                    onSubmit={upload}
                    onClose={() => setUploading(null)}
                    boundsRef={boundsRef}
                />
            ) : null}
            {deleting ? (
                <DeleteDialog
                    title={deleting.kind === 'entry' ? 'Hapus manfaat nyata' : 'Hapus bukti dukung'}
                    message={deleteMessage}
                    onConfirm={confirmDelete}
                    onClose={() => setDeleting(null)}
                    boundsRef={boundsRef}
                />
            ) : null}
        </div>
    );
}
