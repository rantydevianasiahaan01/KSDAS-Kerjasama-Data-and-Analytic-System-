import { useId } from 'react';
import { MaskIcon } from '../icons/Icon';
import Button from '../ui/Button';
import downloadIcon from './icons/download.svg';
import exportIcon from './icons/export.svg';

/**
 * Dua tampilan tombol:
 * - primary: navy 46 px + ikon export putih (desain lama, dipakai panel impor/ekspor AMI). Latar primary tetap gelap
 *   di mode gelap (#315d96), jadi ikon putih tetap terlihat.
 * - outline: putih bergaris + ikon download (Figma KSDAS 106:6692, bar hasil Analisis). Memakai ui/Button varian
 *   ghost ukuran md (41 px, radius 8, teks 12); desain 38 px, radius 9, teks 13 → beda dicatat untuk UI/UX.
 *   Ikon dipasang sebagai mask (MaskIcon) sehingga warnanya ikut warna teks tombol (token fg): sama dengan desain
 *   #122b54 di mode terang dan ikut terang di mode gelap (sebelumnya <img> navy tetap → tidak terlihat di mode gelap).
 */
const APPEARANCES = {
    primary: {
        variant: 'primary',
        size: 'lg',
        className: '',
        icon: (
            <span aria-hidden="true" className="flex size-5 items-center justify-center">
                <img src={exportIcon} alt="" width={15} height={16.6667} />
            </span>
        ),
    },
    outline: {
        variant: 'ghost',
        size: 'md',
        className: 'pr-[18px] pl-[18px] font-inter',
        icon: <MaskIcon src={downloadIcon} width={15} height={15} className="block" />,
    },
};

/**
 * UI-C05 ExportExcelButton (US-2.13). Komponen hanya tampilan; halaman yang mengunduh file sesuai filter aktif
 * (lib/modul-c/exportExcel.js).
 *
 * Props:
 * - onExport: () => void          dipanggil saat tombol diklik
 * - disabled: boolean = false     tombol mati (mis. tidak ada data)
 * - loading: boolean = false      file sedang disiapkan: label "Menyiapkan…", tombol mati
 * - disabledReason: string = ''   alasan tombol mati; tampil sebagai tooltip & dibacakan pembaca layar
 * - label: string = 'Export Excel'
 * - appearance: 'primary' | 'outline' = 'primary'   lihat APPEARANCES di atas
 *
 * Contoh: <ExportExcelButton appearance="outline" label="Ekspor Excel" onExport={exportExcel} loading={exporting} disabled={total === 0} disabledReason="Tidak ada data." />
 */
export default function ExportExcelButton({ onExport = () => {}, disabled = false, loading = false, disabledReason = '', label = 'Export Excel', appearance = 'primary' }) {
    const reasonId = useId();
    const reason = disabled && !loading ? disabledReason : '';
    const look = APPEARANCES[appearance] ?? APPEARANCES.primary;

    return (
        <>
            <Button
                variant={look.variant}
                size={look.size}
                className={look.className}
                onClick={onExport}
                disabled={disabled || loading}
                aria-busy={loading || undefined}
                aria-describedby={reason ? reasonId : undefined}
                title={reason || undefined}
            >
                {look.icon}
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
