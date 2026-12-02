import { useId } from 'react';
import Button from '../ui/Button';
import exportIcon from './icons/export.svg';

/**
 * UI-C05 ExportExcelButton (US-2.13). Tombol "Export Excel" pada Figma Analisis (1:1413 di salinan, 785:2032 di file asli).
 * Komponen hanya tampilan; halaman yang mengunduh file sesuai filter aktif (lib/modul-c/exportExcel.js).
 *
 * Props:
 * - onExport: () => void          dipanggil saat tombol diklik
 * - disabled: boolean = false     tombol mati (mis. tidak ada data)
 * - loading: boolean = false      file sedang disiapkan: label "Menyiapkan…", tombol mati
 * - disabledReason: string = ''   alasan tombol mati; tampil sebagai tooltip & dibacakan pembaca layar
 * - label: string = 'Export Excel'
 *
 * Contoh: <ExportExcelButton onExport={exportExcel} loading={exporting} disabled={total === 0} disabledReason="Tidak ada data." />
 */
export default function ExportExcelButton({ onExport = () => {}, disabled = false, loading = false, disabledReason = '', label = 'Export Excel' }) {
    const reasonId = useId();
    const reason = disabled && !loading ? disabledReason : '';

    return (
        <>
            <Button
                size="lg"
                onClick={onExport}
                disabled={disabled || loading}
                aria-busy={loading || undefined}
                aria-describedby={reason ? reasonId : undefined}
                title={reason || undefined}
            >
                <span aria-hidden="true" className="flex size-5 items-center justify-center">
                    <img src={exportIcon} alt="" width={15} height={16.6667} />
                </span>
                {loading ? 'Menyiapkan…' : label}
            </Button>
            {reason ? (
                <span id={reasonId} className="sr-only">
                    {reason}
                </span>
            ) : null}
        </>
    );
}
