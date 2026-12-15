/**
 * Ikon gambar (SVG/PNG) satu warna yang dipasang sebagai mask, sehingga warnanya mengikuti warna teks (token `text-*`)
 * dan tetap terlihat di mode gelap.
 *
 * Salinan `MaskIcon` dari components/icons/Icon.jsx versi awal Modul A (commit 4988788). Versi Modul A di
 * hotfix/develop sudah menghapus export ini, jadi Modul C memakai salinannya sendiri agar build tidak gagal
 * setelah digabung. Isi dan tampilan sama persis dengan versi lama.
 *
 * Props:
 * - src: string            alamat gambar (hasil import file .svg/.png)
 * - width / height: number ukuran dalam px
 * - className: string = ''  kelas tambahan, mis. warna `text-fg`
 *
 * Contoh: <MaskIcon src={downloadIcon} width={15} height={15} className="block" />
 */
export default function MaskIcon({ src, width, height, className = '' }) {
    return (
        <span
            aria-hidden="true"
            className={`inline-block shrink-0 bg-current ${className}`}
            style={{
                width,
                height,
                // Diberi tanda kutip: SVG kecil disisipkan Vite sebagai data URL yang memuat spasi & kutip tunggal.
                maskImage: `url("${src}")`,
                WebkitMaskImage: `url("${src}")`,
                maskSize: 'contain',
                WebkitMaskSize: 'contain',
                maskRepeat: 'no-repeat',
                WebkitMaskRepeat: 'no-repeat',
                maskPosition: 'center',
                WebkitMaskPosition: 'center',
            }}
        />
    );
}
