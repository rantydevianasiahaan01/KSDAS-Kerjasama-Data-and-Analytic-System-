import Icon from '../../icons/Icon';
import NaskahIcon from './NaskahIcon';

/**
 * Toast hasil simpan di kanan atas Daftar (Figma 2001:2630 berhasil disimpan, 2001:2892 draf,
 * 2001:3155 disimpan dari draf). `flash`: { kind: 'saved'|'draft'|'fromDraft'|'deleted', id, title, partner }.
 */
export default function SaveToast({ flash, code, detailHref, draftHref, onClose, onAction }) {
    if (!flash) return null;
    const label = `${flash.id ?? ''} · ${flash.title || '(Judul belum diisi)'}${flash.partner ? ` – ${flash.partner}` : ''}`;
    const variants = {
        saved: { title: `${code} berhasil disimpan`, text: `${label} sudah masuk ke Daftar ${code}.`, link: { href: detailHref, text: 'Lihat detail' }, tone: 'success' },
        fromDraft: { title: `${code} berhasil disimpan`, text: `${label} tidak lagi Draft dan sekarang berstatus Aktif.`, link: { href: detailHref, text: 'Lihat detail' }, tone: 'success' },
        draft: { title: 'Disimpan sebagai draf', text: `${label} belum diajukan. Draf hanya terlihat oleh Admin sampai disimpan.`, link: { href: draftHref, text: 'Lanjutkan mengisi' }, tone: 'draft' },
        deleted: { title: 'Draf dihapus', text: `${label} dihapus dari Daftar ${code} (simulasi).`, link: null, tone: 'neutral' },
        // Figma 2001:4244: "7 MoU berhasil diimpor"
        imported: {
            title: `${flash.ids?.length ?? 0} ${code} berhasil diimpor`,
            text: `Dari ${flash.file}: ${flash.valid} valid, ${flash.anomaly} Belum lengkap. Semua masuk sebagai Draft sampai PDF diunggah.`,
            actions: ['Lihat riwayat impor', 'Rollback'],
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
        <div role="status" className="fixed top-[84px] right-6 z-50 flex w-[400px] overflow-hidden rounded-[9px] border border-border-soft bg-surface font-inter shadow-(--modul-b-shadow-panel)">
            <span aria-hidden="true" className={`w-[3px] shrink-0 ${bar}`} />
            <div className="flex flex-1 gap-2.5 py-3 pr-2 pl-3">
                {icon}
                <div className="min-w-0 flex-1">
                    <p className="text-[12.5px] font-bold text-fg">{variant.title}</p>
                    <p className="mt-0.5 text-[11.5px] leading-[15px] text-fg-subtle">{variant.text}</p>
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
