import { useId, useState } from 'react';
import { autoUpdate, flip, FloatingFocusManager, offset, size, useClick, useDismiss, useFloating, useInteractions, useRole } from '@floating-ui/react';
import NaskahIcon from './NaskahIcon';

/** Dropdown satu pilihan dengan centang (Figma 2001:15534 jenis, 2001:15804 naskah). */
function PickOne({ id, value, onChange, placeholder, options, renderOption, summary }) {
    const [open, setOpen] = useState(false);
    const {
        refs: { setReference, setFloating },
        floatingStyles,
        context,
    } = useFloating({
        open,
        onOpenChange: setOpen,
        placement: 'bottom-start',
        strategy: 'fixed',
        middleware: [
            offset(4),
            flip({ padding: 12 }),
            size({
                padding: 12,
                apply({ rects, availableHeight, elements }) {
                    Object.assign(elements.floating.style, { width: `${rects.reference.width}px`, maxHeight: `${Math.max(200, Math.min(320, availableHeight))}px` });
                },
            }),
        ],
        whileElementsMounted: autoUpdate,
    });
    const { getReferenceProps, getFloatingProps } = useInteractions([useClick(context), useDismiss(context), useRole(context, { role: 'listbox' })]);
    const selected = options.find((option) => option.id === value);

    return (
        <>
            <button
                id={id}
                ref={setReference}
                type="button"
                aria-haspopup="listbox"
                aria-expanded={open}
                className={`flex h-9 w-full items-center justify-between gap-2 rounded-[7px] border bg-surface px-3 text-left text-[12.5px] focus-visible:outline-2 focus-visible:outline-link ${open ? 'border-link ring-2 ring-link/30' : 'border-(--modul-b-panel-input-border)'}`}
                {...getReferenceProps()}
            >
                <span className={`truncate ${selected ? 'text-menu-fg' : 'text-fg-subtle'}`}>{selected ? summary(selected) : placeholder}</span>
                <NaskahIcon name="chevronDown" size={13} className={`shrink-0 text-fg-subtle transition ${open ? 'rotate-180' : ''}`} />
            </button>
            {open ? (
                <FloatingFocusManager context={context} modal={false}>
                    <div ref={setFloating} style={floatingStyles} {...getFloatingProps()} className="z-50 overflow-y-auto rounded-control-sm border border-border-soft bg-surface p-1.5 font-sans shadow-(--modul-b-shadow-panel-komentar)">
                        {options.map((option) => {
                            const isSelected = option.id === value;
                            return (
                                <button
                                    key={option.id}
                                    type="button"
                                    role="option"
                                    aria-selected={isSelected}
                                    onClick={() => {
                                        onChange(option.id);
                                        setOpen(false);
                                    }}
                                    className={`flex w-full items-center gap-2 rounded-[6px] px-2.5 py-2 text-left text-[12.5px] text-menu-fg hover:bg-(--modul-b-row-active) focus-visible:bg-(--modul-b-row-active) focus-visible:outline-none ${isSelected ? 'bg-(--modul-b-row-active) font-semibold' : ''}`}
                                >
                                    <span className="min-w-0 flex-1">{renderOption(option)}</span>
                                    {isSelected ? <NaskahIcon name="check" size={13} strokeWidth={2.5} className="text-fg" /> : null}
                                </button>
                            );
                        })}
                    </div>
                </FloatingFocusManager>
            ) : null}
        </>
    );
}

/**
 * Panel "Komentar Ketidaksesuaian" di bawah tabel Daftar PKS (Figma 2001:15273, dropdown 2001:15534 & 2001:15804).
 * Tidak ada di hasil requirement (K-13): Kirim = SIMULASI (toast), tidak dikirim ke mana pun.
 * `documents`: [{ id, title, partnerName }] — diambil dari daftar PKS yang sama (I-20).
 */
export default function DiscrepancyReportPanel({ documents, kinds, onSubmit }) {
    const titleId = useId();
    const docId = useId();
    const kindId = useId();
    const commentId = useId();
    const empty = { documentId: '', kind: '', comment: '' };
    const [form, setForm] = useState(empty);
    const ready = form.documentId && form.kind && form.comment.trim();

    return (
        <section aria-labelledby={titleId} className="mt-4 rounded-control border border-(--modul-b-panel-border) bg-(--modul-b-panel-bg) px-[19px] pt-4 pb-[19px] font-sans">
            <div className="flex items-start justify-between gap-4 border-b border-(--modul-b-panel-border) pb-3">
                <div className="flex gap-2.5">
                    <span aria-hidden="true" className="inline-flex size-7 items-center justify-center rounded-[6px] bg-flow-pill-bg text-(--modul-b-panel-fg)">
                        <NaskahIcon name="message" size={14} />
                    </span>
                    <div>
                        <h2 id={titleId} className="text-[15px] font-bold text-(--modul-b-panel-fg)">
                            Komentar Ketidaksesuaian
                        </h2>
                        <p className="text-[11px] text-fg-subtle">Laporkan bagian naskah PKS yang tidak sesuai. Laporan diteruskan ke Admin untuk ditanggapi.</p>
                    </div>
                </div>
                <p className="flex shrink-0 items-center gap-1 text-[11px] text-fg-subtle">ⓘ Admin akan menerima notifikasi laporan ini</p>
            </div>

            <form
                className="mt-3"
                onSubmit={(event) => {
                    event.preventDefault();
                    if (!ready) return;
                    onSubmit(form);
                    setForm(empty);
                }}
            >
                <div className="grid grid-cols-2 gap-4">
                    <div>
                        <label htmlFor={docId} className="mb-1.5 block text-[12px] font-semibold text-(--modul-b-panel-fg)">
                            Naskah PKS
                        </label>
                        <PickOne
                            id={docId}
                            value={form.documentId}
                            onChange={(documentId) => setForm((current) => ({ ...current, documentId }))}
                            placeholder="Pilih naskah PKS"
                            options={documents}
                            summary={(option) => `${option.id} · ${option.title}`}
                            renderOption={(option) => (
                                <span className="flex items-center gap-3">
                                    <b className="w-[52px] shrink-0 text-[12px]">{option.id}</b>
                                    <span className="min-w-0">
                                        <span className="block truncate font-semibold">{option.title}</span>
                                        <span className="block truncate text-[11px] font-normal text-fg-subtle">{option.partnerName}</span>
                                    </span>
                                </span>
                            )}
                        />
                    </div>
                    <div>
                        <label htmlFor={kindId} className="mb-1.5 block text-[12px] font-semibold text-(--modul-b-panel-fg)">
                            Jenis ketidaksesuaian
                        </label>
                        <PickOne
                            id={kindId}
                            value={form.kind}
                            onChange={(kind) => setForm((current) => ({ ...current, kind }))}
                            placeholder="Pilih jenis ketidaksesuaian"
                            options={kinds}
                            summary={(option) => option.label}
                            renderOption={(option) => option.label}
                        />
                    </div>
                </div>
                <label htmlFor={commentId} className="mt-3 mb-1.5 block text-[12px] font-semibold text-(--modul-b-panel-fg)">
                    Komentar
                </label>
                <div className="flex items-end gap-2">
                    <textarea
                        id={commentId}
                        rows={2}
                        value={form.comment}
                        onChange={(event) => setForm((current) => ({ ...current, comment: event.target.value }))}
                        placeholder="Jelaskan ketidaksesuaian yang Anda temukan..."
                        className="min-h-[60px] flex-1 resize-y rounded-[7px] border border-(--modul-b-panel-input-border) bg-surface px-3 py-2 text-[12.5px] text-menu-fg placeholder:text-fg-subtle focus:border-link focus:ring-2 focus:ring-link/30 focus:outline-none"
                    />
                    <button type="button" onClick={() => setForm(empty)} className="h-[35px] rounded-[6px] border border-(--modul-b-panel-button-border) bg-surface px-4 text-[12px] font-semibold text-(--modul-b-panel-fg) hover:bg-surface-muted focus-visible:outline-2 focus-visible:outline-link">
                        Batal
                    </button>
                    <button
                        type="submit"
                        disabled={!ready}
                        className="h-[35px] rounded-[6px] bg-(--modul-b-panel-fg) px-4 text-[12px] font-semibold text-on-primary hover:brightness-110 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-link disabled:cursor-not-allowed disabled:opacity-50"
                    >
                        Kirim komentar
                    </button>
                </div>
            </form>
        </section>
    );
}
