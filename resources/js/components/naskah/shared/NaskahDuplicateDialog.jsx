import { useId, useState } from 'react';
import { FloatingFocusManager, FloatingOverlay, FloatingPortal, useDismiss, useFloating, useInteractions, useRole } from '@floating-ui/react';
import { formatShortDate } from '../lib/naskah-utils';

const MIN_ALASAN = 5;
const MAX_ALASAN = 1000;

/**
 * Dialog calon duplikat saat Catat naskah (audit B5 / BUG-010).
 * Muncul bila POST /api/modul-b/naskah membalas 409 dengan `daftar_duplikat`.
 * Pilihan: Batal (kembali ke form), Lihat (buka naskah mirip di tab baru), Tetap Simpan (wajib alasan 5–1000 karakter).
 * Belum ada node Figma untuk dialog ini; gaya mengikuti modal konfirmasi impor (Figma 2001:3950).
 *
 * Props:
 * - `duplicates`: daftar_duplikat dari BE ({ id, kode_dokumen, mitra_nama, nomor_dokumen, judul, tgl_mulai, status, alasan_cocok[] }).
 * - `detailBase`: awalan URL Detail, mis. "/admin/mou".
 * - `saving`, `error`: status kirim ulang dari induk.
 * - `onCancel()`, `onConfirm(alasan)`.
 */
export default function NaskahDuplicateDialog({ code, duplicates, detailBase, saving = false, error = '', onCancel, onConfirm }) {
    const titleId = useId();
    const reasonId = useId();
    const hintId = useId();
    const [alasan, setAlasan] = useState('');
    const [touched, setTouched] = useState(false);

    const {
        refs: { setFloating },
        context,
    } = useFloating({ open: true, onOpenChange: (open) => !open && !saving && onCancel() });
    const { getFloatingProps } = useInteractions([useDismiss(context, { outsidePress: false }), useRole(context, { role: 'alertdialog' })]);

    const length = alasan.trim().length;
    const valid = length >= MIN_ALASAN && length <= MAX_ALASAN;
    const reasonError = touched && !valid ? (length < MIN_ALASAN ? `Alasan minimal ${MIN_ALASAN} karakter.` : `Alasan maksimal ${MAX_ALASAN} karakter.`) : '';

    const submit = (event) => {
        event.preventDefault();
        setTouched(true);
        if (!valid || saving) return;
        onConfirm(alasan.trim());
    };

    return (
        <FloatingPortal>
            <FloatingOverlay lockScroll className="z-50 grid place-items-center bg-(--modul-b-overlay-modal) p-6">
                <FloatingFocusManager context={context}>
                    <form
                        ref={setFloating}
                        aria-labelledby={titleId}
                        {...getFloatingProps()}
                        onSubmit={submit}
                        noValidate
                        className="flex max-h-[calc(100vh-48px)] w-[480px] max-w-full flex-col rounded-[9px] bg-surface px-5 py-[18px] font-inter shadow-(--modul-b-shadow-modal)"
                    >
                        <h2 id={titleId} className="text-[16px] font-bold text-fg">
                            Mungkin duplikat {code}
                        </h2>
                        <p className="mt-1 text-[11.5px] text-fg-subtle">
                            {duplicates.length === 1 ? 'Ada 1 naskah' : `Ada ${duplicates.length} naskah`} {code} yang mirip dengan isian Anda. Periksa dulu sebelum menyimpan.
                        </p>

                        <ul className="mt-3 flex min-h-0 flex-col gap-2 overflow-y-auto">
                            {duplicates.map((dup) => (
                                <li key={dup.id} className="rounded-control-sm border border-border px-3 py-2.5">
                                    <div className="flex items-start justify-between gap-3">
                                        <div className="min-w-0">
                                            <p className="text-[12px] font-bold text-menu-fg">
                                                {dup.kode_dokumen} · {dup.judul || '(Judul belum diisi)'}
                                            </p>
                                            <p className="mt-0.5 text-[11px] text-fg-subtle">
                                                {dup.mitra_nama || 'Mitra belum diisi'} · {dup.nomor_dokumen || 'Nomor belum tercatat'} · mulai {dup.tgl_mulai ? formatShortDate(dup.tgl_mulai) : '—'} · {dup.status}
                                            </p>
                                        </div>
                                        <a
                                            href={`${detailBase}/${encodeURIComponent(dup.kode_dokumen)}`}
                                            target="_blank"
                                            rel="noopener noreferrer"
                                            className="shrink-0 text-[11.5px] font-bold text-link hover:underline focus-visible:outline-2 focus-visible:outline-link"
                                        >
                                            Lihat<span className="sr-only"> {dup.kode_dokumen} (tab baru)</span>
                                        </a>
                                    </div>
                                    {dup.alasan_cocok?.length ? (
                                        <ul className="mt-1.5 flex flex-wrap gap-1">
                                            {dup.alasan_cocok.map((reason) => (
                                                <li key={reason} className="rounded-full bg-badge-inactive-bg px-2 py-px text-[10.5px] font-bold text-danger">
                                                    {reason}
                                                </li>
                                            ))}
                                        </ul>
                                    ) : null}
                                </li>
                            ))}
                        </ul>

                        <div className="mt-3">
                            <label htmlFor={reasonId} className="text-[12px] font-bold text-menu-fg">
                                Alasan tetap simpan <span className="text-danger">*</span>
                            </label>
                            <textarea
                                id={reasonId}
                                value={alasan}
                                onChange={(event) => setAlasan(event.target.value)}
                                onBlur={() => setTouched(true)}
                                rows={3}
                                maxLength={MAX_ALASAN}
                                aria-invalid={Boolean(reasonError)}
                                aria-describedby={hintId}
                                placeholder="Mis. naskah berbeda walau nomornya sama: ini perjanjian untuk prodi lain."
                                className={`mt-1.5 w-full resize-y rounded-[6px] border bg-surface px-3 py-2 text-[12.5px] text-menu-fg focus:ring-2 focus:ring-link/25 focus:outline-none dark:placeholder:text-fg-subtle ${reasonError ? 'border-danger' : 'border-border focus:border-link'}`}
                            />
                            <p id={hintId} className={`mt-1 flex justify-between text-[11px] ${reasonError ? 'text-danger' : 'text-fg-subtle'}`}>
                                <span>{reasonError || 'Wajib diisi untuk menyimpan naskah yang mirip. Alasan tercatat di Riwayat.'}</span>
                                <span aria-hidden="true">
                                    {length}/{MAX_ALASAN}
                                </span>
                            </p>
                        </div>

                        {error ? (
                            <div role="alert" className="mt-3 rounded-[6px] border border-danger bg-danger-soft px-3 py-2 text-[12px] font-semibold text-danger-text">
                                {error}
                            </div>
                        ) : null}

                        <div className="mt-4 flex justify-end gap-2">
                            <button
                                type="button"
                                onClick={onCancel}
                                disabled={saving}
                                className="h-[34px] rounded-[7px] border border-border bg-surface px-4 text-[12px] font-bold text-menu-fg hover:bg-surface-muted focus-visible:outline-2 focus-visible:outline-link disabled:opacity-50"
                            >
                                Batal
                            </button>
                            <button
                                type="submit"
                                disabled={saving}
                                className="h-[34px] rounded-[7px] bg-primary px-4 text-[12px] font-bold text-on-primary hover:brightness-110 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-link disabled:opacity-50"
                            >
                                {saving ? 'Menyimpan…' : 'Tetap Simpan'}
                            </button>
                        </div>
                    </form>
                </FloatingFocusManager>
            </FloatingOverlay>
        </FloatingPortal>
    );
}
