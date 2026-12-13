import lockIcon from './icons/lock.svg';

/**
 * Teks banner gembok SPMI & AMI untuk peran di luar ModulCAccess::CAPAIAN_ROLES (Figma KSDAS 125:1529).
 * Daftar peran disesuaikan keputusan PM 14/12 (capaian AMI terbuka untuk Admin, Pejabat, Dekan, Kaprodi).
 */
export const AMI_LOCKED_MESSAGE =
    'Tab “Capaian Indikator” dan “Tren Antar Tahun” hanya tersedia untuk Admin, Pejabat (Rektor, WR1, WR2), Dekan, dan Kaprodi. Hubungi Biro Kerja Sama jika memerlukan rekap capaian.';

/**
 * Banner gembok (Figma KSDAS 125:1529): ikon gembok 17 px, padding 12/16, jarak 10, sudut 10, Inter Medium 12,5.
 * Warna memakai token terdekat (latar #ecebe8 → progress-track, teks #5f6672 → fg-subtle) agar mode gelap ikut.
 * Dipakai juga oleh halaman Analisis untuk pesan akses dari BE.
 *
 * Props: message: string (wajib)
 */
export function AccessNotice({ message }) {
    return (
        <p role="status" className="flex items-start gap-2.5 rounded-control bg-progress-track px-4 py-3 font-inter text-[12.5px] leading-normal font-medium text-fg-subtle">
            <img src={lockIcon} alt="" width={17} height={17} className="shrink-0" />
            <span className="min-w-0 flex-1">{message}</span>
        </p>
    );
}

/**
 * UI-C07 AmiRoleGuard (US-3.5, US-3.6): penjaga tampilan capaian AMI.
 * - `allowed` true  → isi (`children`) tampil apa adanya.
 * - `allowed` false → banner gembok + `fallback` (mis. tab Naskah Carry-over), sesuai desain 125:1485.
 * Komponen ini hanya menyembunyikan tampilan; keputusan izin dari BE (lihat canViewAchievement di lib/modul-c/ami.js).
 * Kunci yang sebenarnya WAJIB juga di BE (403 / data tidak dikirim), karena data yang terkirim ke browser tetap bisa dibaca.
 *
 * Props:
 * - allowed: boolean = false       boleh melihat capaian (admin, wr, dekan, kaprodi)
 * - message: string = AMI_LOCKED_MESSAGE   teks banner saat terkunci
 * - fallback: ReactNode = null     isi yang tetap boleh dilihat saat terkunci
 * - children: ReactNode            isi capaian AMI
 *
 * Contoh:
 *   <AmiRoleGuard allowed={canViewAchievement({ canViewCapaian, entities })} fallback={<CarryOverPanel compact />}>
 *       <SixIndicatorsScorecard indicators={detail.indicators} />
 *   </AmiRoleGuard>
 */
export default function AmiRoleGuard({ allowed = false, message = AMI_LOCKED_MESSAGE, fallback = null, children = null }) {
    if (allowed) return children;

    return (
        <>
            <AccessNotice message={message} />
            {fallback}
        </>
    );
}
