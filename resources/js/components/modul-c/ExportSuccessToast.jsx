import { useEffect, useRef } from 'react';
import AssetIcon from './AssetIcon';
import checkIcon from './icons/toast-check.svg';
import closeIcon from './icons/toast-close.svg';

/**
 * Notifikasi "Berkas berhasil diunduh" setelah Ekspor Excel, bagian dari UI-C05 (US-2.13).
 * Desain: Figma KSDAS 106:6940 (Toast – ekspor berhasil), kanan atas halaman Analisis 106:6577.
 * Hanya tampilan: halaman yang menyimpan hasil ekspor, lalu menutupnya lewat `onClose`.
 *
 * Props:
 * - result: { fileName: string, rowCount?: number, description?: string } | null = null
 *     nama file yang terunduh (dari server) dan jumlah baris data di file; null = tidak tampil.
 *     `description` (opsional) mengganti keterangan "n baris · …", mis. untuk template atau ekspor AMI
 *     yang jumlah barisnya tidak dikirim BE.
 * - onClose: () => void            dipanggil saat × diklik atau waktu tampil habis
 * - autoHideMs: number = 6000      lama tampil; 0 = tampil sampai × diklik
 *
 * Wadah `aria-live` selalu ada (walau kosong) agar pembaca layar membacakan notifikasi saat muncul.
 *
 * Contoh: <ExportSuccessToast result={exported} onClose={() => setExported(null)} />
 */
export default function ExportSuccessToast({ result = null, onClose = () => {}, autoHideMs = 6000 }) {
    // Simpan onClose terbaru tanpa memulai ulang hitungan waktu setiap halaman dirender ulang.
    const closeRef = useRef(onClose);
    useEffect(() => {
        closeRef.current = onClose;
    }, [onClose]);

    // ASUMSI: desain tidak mengatur kapan notifikasi hilang; keputusan Panji 07/12 = 6 detik atau saat × diklik.
    // Hitungan dimulai ulang untuk setiap hasil ekspor baru (objek `result` baru).
    useEffect(() => {
        if (!result || !autoHideMs) return undefined;
        const timer = window.setTimeout(() => closeRef.current(), autoHideMs);
        return () => window.clearTimeout(timer);
    }, [result, autoHideMs]);

    return (
        <div aria-live="polite" className="pointer-events-none fixed top-[55px] right-[75px] z-[60] max-sm:right-3 max-sm:left-3">
            {result ? (
                <div
                    role="status"
                    className="pointer-events-auto flex w-[396px] max-w-full items-start gap-3 overflow-hidden rounded-tile border border-border-soft bg-surface px-4 py-3.5 font-inter shadow-popover"
                >
                    <AssetIcon icon={{ src: checkIcon, box: 22, width: 22, height: 22 }} />
                    {/* Tinggi baris "normal" (bawaan font), sama dengan Figma; bukan leading-normal Tailwind (1,5). */}
                    <div className="flex w-[300px] min-w-0 flex-col gap-1 leading-[normal] max-sm:w-auto max-sm:flex-1">
                        <p className="text-[14px] font-bold text-fg">Berkas berhasil diunduh</p>
                        {/* Nama file dari server (BE); hanya teks, tidak bisa diklik karena file sudah terunduh. */}
                        <p className="text-[12.5px] font-semibold break-all text-link">{result.fileName}</p>
                        {/* ASUMSI: desain menulis "kolom sama persis dengan tampilan layar" (AC US-2.13). Layar Analisis berisi
                            kartu & grafik, sedangkan file berisi tabel naskah, jadi bagian kolom belum bisa dipastikan.
                            Keputusan Panji 07/12: "sesuai filter aktif"; arti "kolom sama" ditanyakan ke SA/UI. */}
                        <p className="text-[12px] text-fg-muted">
                            {result.description ?? `${result.rowCount.toLocaleString('id-ID')} baris · sesuai filter aktif. Jejak ekspor tercatat di log sistem.`}
                        </p>
                    </div>
                    <button
                        type="button"
                        onClick={() => closeRef.current()}
                        aria-label="Tutup notifikasi"
                        className="shrink-0 cursor-pointer rounded-[4px] focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-link"
                    >
                        <AssetIcon icon={{ src: closeIcon, box: 16, width: 16, height: 16 }} />
                    </button>
                </div>
            ) : null}
        </div>
    );
}
