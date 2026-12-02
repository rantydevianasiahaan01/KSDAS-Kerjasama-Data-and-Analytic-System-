import Button from '../ui/Button';
import exportIcon from './icons/export.svg';

/**
 * UI-C05 ExportExcelButton (US-2.13). Tombol "Export Excel" pada Figma Analisis (1:1413 di salinan, 785:2032 di file asli).
 * Saat ini hanya tampilan + callback; unduh .xlsx dan log ekspor menyusul di S4-04.
 *
 * Props:
 * - onExport: () => void        dipanggil saat tombol diklik (halaman yang mengirim filter aktif ke backend)
 * - disabled: boolean = false   mis. saat ekspor sedang berjalan
 * - label: string = 'Export Excel'
 *
 * Contoh: <ExportExcelButton onExport={() => exportAnalysis(filter)} />
 */
export default function ExportExcelButton({ onExport = () => {}, disabled = false, label = 'Export Excel' }) {
    return (
        <Button size="lg" onClick={onExport} disabled={disabled}>
            <span aria-hidden="true" className="flex size-5 items-center justify-center">
                <img src={exportIcon} alt="" width={15} height={16.6667} />
            </span>
            {label}
        </Button>
    );
}
