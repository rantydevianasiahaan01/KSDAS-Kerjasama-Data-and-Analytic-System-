import { useState } from 'react';
import { FloatingFocusManager, FloatingOverlay, FloatingPortal, useDismiss, useFloating, useInteractions, useRole } from '@floating-ui/react';
import { createAdendumToApi, perpanjangNaskahToApi } from '../../../lib/modul-b-api';

/**
 * Modal untuk aksi Adendum (khusus naskah Aktif / Akan berakhir)
 * dan Perpanjang (khusus naskah Nonaktif / habis masa berlaku).
 */
export default function NaskahActionModal({ mode, item, code, onClose, onSuccess }) {
    const isAdendum = mode === 'adendum';
    const today = new Date().toISOString().slice(0, 10);

    const [nomor, setNomor] = useState('');
    const [tanggal, setTanggal] = useState(today);
    const [keterangan, setKeterangan] = useState('');
    const [judul, setJudul] = useState(item?.title ?? '');
    const [tglMulai, setTglMulai] = useState(today);
    const [tglBerakhir, setTglBerakhir] = useState('');
    const [pdfFile, setPdfFile] = useState(null);
    const [saving, setSaving] = useState(false);
    const [error, setError] = useState('');

    const { refs: { setFloating }, context } = useFloating({ open: true, onOpenChange: (open) => !open && !saving && onClose() });
    const { getFloatingProps } = useInteractions([useDismiss(context, { outsidePressEvent: 'mousedown' }), useRole(context, { role: 'dialog' })]);

    const handleSubmit = async (asDraft = false) => {
        if (saving) return;
        setError('');

        if (isAdendum) {
            if (!tanggal) return setError('Tanggal adendum wajib diisi.');
            if (!pdfFile) return setError('Berkas PDF adendum wajib diunggah.');
        } else {
            if (!asDraft && !nomor.trim()) return setError('Nomor dokumen baru wajib diisi untuk langsung mengaktifkan.');
            if (!asDraft && !judul.trim()) return setError('Judul naskah wajib diisi untuk langsung mengaktifkan.');
            if (!asDraft && !tglMulai) return setError('Tanggal mulai baru wajib diisi.');
            if (!asDraft && !tglBerakhir) return setError('Tanggal berakhir baru wajib diisi untuk langsung mengaktifkan.');
            if (!asDraft && !pdfFile) return setError('Berkas PDF perpanjangan wajib diunggah untuk langsung mengaktifkan.');
        }

        setSaving(true);
        try {
            if (isAdendum) {
                const data = await createAdendumToApi(item.dbId, { nomor, tanggal, keterangan, pdfFile });
                onSuccess({ mode, data });
            } else {
                const data = await perpanjangNaskahToApi(item.dbId, {
                    nomor_dokumen: nomor,
                    judul,
                    tgl_mulai: tglMulai,
                    tgl_berakhir: tglBerakhir,
                    pdfFile,
                    status: asDraft ? 'Draft' : 'Aktif',
                });
                onSuccess({ mode, data, asDraft });
            }
        } catch (err) {
            setError(err.message || 'Gagal menyimpan perubahan.');
            setSaving(false);
        }
    };

    const inputClass =
        'h-[34px] w-full rounded-[6px] border border-border bg-surface px-3 text-[12.5px] text-menu-fg focus:border-link focus:ring-2 focus:ring-link/25 focus:outline-none dark:placeholder:text-fg-subtle';

    return (
        <FloatingPortal>
            <FloatingOverlay lockScroll className="z-50 grid place-items-center bg-fg/40 p-4 dark:bg-(--modul-b-overlay-modal)">
                <FloatingFocusManager context={context}>
                    <div ref={setFloating} {...getFloatingProps()} className="w-full max-w-[520px] rounded-control border border-border bg-surface p-5 font-inter shadow-lg">
                        <h2 className="text-[16px] font-bold text-fg">
                            {isAdendum ? `Tambah Adendum ${code}` : `Perpanjang ${code}`}
                        </h2>
                        <p className="mt-1 text-[12px] text-fg-subtle">
                            <b className="text-menu-fg">{item.id}</b> · {item.title} ({item.partner?.name})
                        </p>

                        {error ? (
                            <div role="alert" className="mt-3 rounded-[6px] border border-danger bg-danger-soft px-3 py-2 text-[12px] font-semibold text-danger-text">
                                {error}
                            </div>
                        ) : null}

                        <div className="mt-4 space-y-3">
                            {isAdendum ? (
                                <>
                                    <div className="grid grid-cols-2 gap-3">
                                        <label className="block">
                                            <span className="mb-1 block text-[12px] font-bold text-menu-fg">Nomor Adendum</span>
                                            <input type="text" value={nomor} onChange={(e) => setNomor(e.target.value)} placeholder="Opsional, mis. ADD-01/ITDEL/2026" className={inputClass} />
                                        </label>
                                        <label className="block">
                                            <span className="mb-1 block text-[12px] font-bold text-menu-fg">
                                                Tanggal Adendum <span className="text-danger">*</span>
                                            </span>
                                            <input type="date" value={tanggal} onChange={(e) => setTanggal(e.target.value)} className={inputClass} />
                                        </label>
                                    </div>
                                    <label className="block">
                                        <span className="mb-1 block text-[12px] font-bold text-menu-fg">Keterangan Perubahan</span>
                                        <textarea
                                            rows={3}
                                            value={keterangan}
                                            onChange={(e) => setKeterangan(e.target.value)}
                                            placeholder="Ringkasan perubahan isi atau masa berlaku dokumen..."
                                            className="w-full rounded-[6px] border border-border bg-surface p-2.5 text-[12.5px] text-menu-fg focus:border-link focus:ring-2 focus:ring-link/25 focus:outline-none dark:placeholder:text-fg-subtle"
                                        />
                                    </label>
                                </>
                            ) : (
                                <>
                                    <label className="block">
                                        <span className="mb-1 block text-[12px] font-bold text-menu-fg">
                                            Nomor Dokumen Baru <span className="text-danger">*</span>
                                        </span>
                                        <input type="text" value={nomor} onChange={(e) => setNomor(e.target.value)} placeholder="Mis. 002/ITDEL/MOU/2026" className={inputClass} />
                                    </label>
                                    <label className="block">
                                        <span className="mb-1 block text-[12px] font-bold text-menu-fg">
                                            Judul Naskah <span className="text-danger">*</span>
                                        </span>
                                        <input type="text" value={judul} onChange={(e) => setJudul(e.target.value)} className={inputClass} />
                                    </label>
                                    <div className="grid grid-cols-2 gap-3">
                                        <label className="block">
                                            <span className="mb-1 block text-[12px] font-bold text-menu-fg">
                                                Tanggal Mulai Baru <span className="text-danger">*</span>
                                            </span>
                                            <input type="date" value={tglMulai} onChange={(e) => setTglMulai(e.target.value)} className={inputClass} />
                                        </label>
                                        <label className="block">
                                            <span className="mb-1 block text-[12px] font-bold text-menu-fg">
                                                Tanggal Berakhir Baru <span className="text-danger">*</span>
                                            </span>
                                            <input type="date" value={tglBerakhir} onChange={(e) => setTglBerakhir(e.target.value)} className={inputClass} />
                                        </label>
                                    </div>
                                </>
                            )}

                            <label className="block">
                                <span className="mb-1 block text-[12px] font-bold text-menu-fg">
                                    Unggah Dokumen PDF <span className="text-danger">*</span>
                                </span>
                                <input
                                    type="file"
                                    accept=".pdf,application/pdf"
                                    onChange={(e) => setPdfFile(e.target.files?.[0] ?? null)}
                                    className="block w-full rounded-[6px] border border-border bg-surface px-2.5 py-1.5 text-[12px] text-menu-fg file:mr-3 file:rounded-[5px] file:border-0 file:bg-surface-muted file:px-2.5 file:py-1 file:text-[11.5px] file:font-bold file:text-menu-fg"
                                />
                            </label>
                        </div>

                        {!isAdendum ? (
                            <p className="mt-3 text-[11px] text-fg-subtle">
                                <span className="text-danger">*</span> wajib diisi untuk langsung Aktif. Simpan sebagai Draft boleh belum lengkap.
                            </p>
                        ) : null}

                        <div className="mt-5 flex justify-end gap-2">
                            <button
                                type="button"
                                disabled={saving}
                                onClick={onClose}
                                className="h-[34px] rounded-[7px] border border-border bg-surface px-4 text-[12px] font-bold text-menu-fg hover:bg-surface-muted disabled:opacity-50"
                            >
                                Batal
                            </button>
                            {!isAdendum ? (
                                <button
                                    type="button"
                                    disabled={saving}
                                    onClick={() => handleSubmit(true)}
                                    className="h-[34px] rounded-[7px] border border-border bg-surface px-4 text-[12px] font-bold text-menu-fg hover:bg-surface-muted disabled:opacity-50"
                                >
                                    {saving ? 'Menyimpan…' : 'Simpan sebagai draf'}
                                </button>
                            ) : null}
                            <button
                                type="button"
                                disabled={saving}
                                onClick={() => handleSubmit(false)}
                                className="h-[34px] rounded-[7px] bg-primary px-4 text-[12px] font-bold text-on-primary hover:brightness-110 disabled:opacity-50"
                            >
                                {saving ? 'Menyimpan…' : isAdendum ? 'Simpan Adendum' : 'Simpan & Aktifkan'}
                            </button>
                        </div>
                    </div>
                </FloatingFocusManager>
            </FloatingOverlay>
        </FloatingPortal>
    );
}
