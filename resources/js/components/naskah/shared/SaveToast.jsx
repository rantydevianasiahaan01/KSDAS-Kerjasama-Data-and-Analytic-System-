import Icon from '../../icons/Icon';
import NaskahIcon from './NaskahIcon';

/**
 * Toast hasil simpan di kanan atas Daftar (Figma 2001:2630 berhasil disimpan, 2001:2892 draf,
 * 2001:3155 disimpan dari draf). `flash`: { kind: 'saved'|'draft'|'fromDraft'|'deleted'|'addendum'|'edited', id, title, partner, number }.
 * 'edited': "Perubahan disimpan" setelah Edit (koreksi), Figma 594:46734.
 * `placement="bottom"`: kanan bawah dengan garis hijau tebal, dipakai di Detail setelah adendum (Figma 594:44925).
 * Varian adendum tanpa tombol tutup (sesuai Figma); Detail menutupnya otomatis setelah 8 detik.
 */
export default function SaveToast({ flash, code, detailHref, draftHref, onClose, onAction, placement = 'top' }) {
    if (!flash) return null;
    if (flash.kind === 'addendum' || flash.kind === 'edited') {
        const edited = flash.kind === 'edited';
        return (
            <div role="status" className={`fixed right-9 z-50 flex w-[400px] max-w-[calc(100vw-24px)] items-start max-sm:right-3 gap-3 rounded-[9px] border border-l-4 border-(--modul-b-row-new-bar) bg-surface py-3 pr-3 pl-3.5 font-inter shadow-(--modul-b-shadow-panel) ${placement === 'bottom' ? 'bottom-7' : 'top-[84px]'}`}>
                <NaskahIcon name="check" size={15} strokeWidth={3} className="mt-px shrink-0 text-(--modul-b-row-new-bar)" />
                <div className="min-w-0 flex-1">
                    <p className="text-[12.5px] font-bold text-fg">{edited ? 'Perubahan disimpan' : `Adendum ke-${flash.number} disimpan`}</p>
                    <p className="mt-0.5 text-[11.5px] leading-[15px] text-fg-subtle">{flash.id} diperbarui. {edited ? 'Perubahan tercatat di Riwayat.' : 'Data lama tersimpan di Riwayat adendum.'}</p>
                </div>
            </div>
        );
    }
    const label = `${flash.id ?? ''} · ${flash.title || '(Judul belum diisi)'}${flash.partner ? ` – ${flash.partner}` : ''}`;
    const variants = {
        saved: { title: `${code} berhasil disimpan`, text: `${label} sudah masuk ke Daftar ${code}.`, link: { href: detailHref, text: 'Lihat detail' }, tone: 'success' },
        fromDraft: { title: `${code} berhasil disimpan`, text: `${label} tidak lagi Draft dan sekarang berstatus Aktif.`, link: { href: detailHref, text: 'Lihat detail' }, tone: 'success' },
        draft: { title: 'Disimpan sebagai draf', text: `${label} belum diajukan. Draf hanya terlihat oleh Admin sampai disimpan.`, link: { href: draftHref, text: 'Lanjutkan mengisi' }, tone: 'draft' },
        // Audit #5: diminta Aktif, tetapi server menyimpan sebagai Draft karena data belum lengkap (meta.kolom_kurang).
        downgraded: {
            title: 'Data belum lengkap, disimpan sebagai Draft',
            text: `${label} belum Aktif.${flash.missing?.length ? '' : ` ${flash.message ?? ''}`}`,
            missing: flash.missing ?? [],
            link: { href: draftHref, text: 'Lengkapi sekarang' },
            tone: 'draft',
        },
        deleted: { title: 'Draf dihapus', text: `${label} dihapus dari Daftar ${code} (simulasi).`, link: null, tone: 'neutral' },
        // Figma 2001:4244: "7 MoU berhasil diimpor"
        imported: {
            title: `${flash.ids?.length ?? 0} ${code} berhasil diimpor`,
            text: `Dari ${flash.file}: ${flash.valid} valid, ${flash.anomaly} Belum lengkap. Semua masuk sebagai Draft sampai PDF diunggah.${flash.skipped ? ` ${flash.skipped} baris dilewati karena sudah ada.` : ''}`,
            actions: ['Lihat riwayat impor'], // Rollback dihapus atas permintaan tim (9 Des 2026)
            tone: 'success',
        },
    };
    const variant = variants[flash.kind] ?? variants.saved;
    const bar = { success: 'bg-(--modul-b-row-new-bar)', draft: 'bg-(--modul-b-row-draft-bar)', neutral: 'bg-fg-subtle' }[variant.tone];
    const icon = {
        success: (
            <span className="inline-flex size-[22px] items-center justify-center rounded-full bg-badge-active-bg text-(--modul-b-row-new-bar)">
                <NaskahIcon name="check" size={12} strokeWidth={3} />
            </span>
        ),
        draft: (
            <span className="inline-flex size-[22px] items-center justify-center rounded-full bg-(--modul-b-draft-bg) text-(--modul-b-draft-fg)">
                <Icon name="edit" size={10} />
            </span>
        ),
        neutral: (
            <span className="inline-flex size-[22px] items-center justify-center rounded-full bg-surface-muted text-fg-subtle">
                <Icon name="trash" size={10} />
            </span>
        ),
    }[variant.tone];

    return (
        <div role="status" className="fixed top-[84px] right-6 z-50 flex w-[400px] max-w-[calc(100vw-24px)] overflow-hidden max-sm:right-3 rounded-[9px] border border-border-soft bg-surface font-inter shadow-(--modul-b-shadow-panel)">
            <span aria-hidden="true" className={`w-[3px] shrink-0 ${bar}`} />
            <div className="flex flex-1 gap-2.5 py-3 pr-2 pl-3">
                {icon}
                <div className="min-w-0 flex-1">
                    <p className="text-[12.5px] font-bold text-fg">{variant.title}</p>
                    <p className="mt-0.5 text-[11.5px] leading-[15px] text-fg-subtle">{variant.text}</p>
                    {variant.missing?.length ? (
                        <div className="mt-1.5">
                            <p className="text-[11px] font-bold text-menu-fg">Lengkapi:</p>
                            <ul className="mt-1 flex flex-wrap gap-1">
                                {variant.missing.map((name) => (
                                    <li key={name} className="rounded-full bg-(--modul-b-draft-bg) px-2 py-px text-[10.5px] font-bold text-(--modul-b-draft-fg)">
                                        {name}
                                    </li>
                                ))}
                            </ul>
                        </div>
                    ) : null}
                    {variant.link ? (
                        <a href={variant.link.href} className="mt-1.5 inline-block text-[11.5px] font-bold text-link hover:underline">
                            {variant.link.text}
                        </a>
                    ) : null}
                    {variant.actions ? (
                        <p className="mt-1.5 text-[11.5px] text-fg-subtle">
                            {variant.actions.map((action, index) => (
                                <span key={action}>
                                    {index ? '  ·  ' : null}
                                    <button type="button" onClick={() => onAction?.(action)} className="font-bold text-link hover:underline focus-visible:outline-2 focus-visible:outline-link">
                                        {action}
                                    </button>
                                </span>
                            ))}
                        </p>
                    ) : null}
                </div>
                <button type="button" aria-label="Tutup pemberitahuan" onClick={onClose} className="inline-flex size-6 shrink-0 items-center justify-center rounded-[6px] text-fg-subtle hover:bg-surface-muted focus-visible:outline-2 focus-visible:outline-link">
                    <NaskahIcon name="x" size={12} />
                </button>
            </div>
        </div>
    );
}
