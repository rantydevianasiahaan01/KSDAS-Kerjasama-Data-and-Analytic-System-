import { useWire } from '../../bridge/wire';
import AppLayout from '../../components/layout/AppLayout';
import AmiImportExportPanel from '../../components/modul-c/AmiImportExportPanel';
import backIcon from '../../components/modul-c/icons/back-ia.svg';
import MaskIcon from '../../components/modul-c/MaskIcon';
import { AMI_ADMIN_PAGE_URL } from '../../lib/modul-c/ami';
import { buildAmiExportUrl } from '../../lib/modul-c/amiImport';
import { downloadExcel } from '../../lib/modul-c/exportExcel';

const offline = { ok: false, message: 'Koneksi ke server belum siap. Muat ulang halaman.' };

/**
 * Unggah file ke properti Livewire `berkas` (WithFileUploads); isinya diperiksa saat `periksa`/`simpan`.
 * Argumen ke-5 wire.upload = progres unggah (event.detail.progress, 0–100), sama seperti unggah PDF di S4-02.
 */
function uploadFile(wire, file, onProgress) {
    return new Promise((resolve, reject) => {
        wire.upload(
            'berkas',
            file,
            () => resolve(),
            () => reject(new Error('Unggah file gagal. Pastikan file .xlsx maksimal 5 MB.')),
            (event) => onProgress?.(event.detail.progress),
        );
    });
}

/** Unduh file Excel dari BE; hasil dalam bentuk { ok, name } / { ok: false, message } untuk panel. */
async function download(url, fallbackName) {
    try {
        return { ok: true, name: await downloadExcel(url, fallbackName) };
    } catch (error) {
        return { ok: false, message: error.message };
    }
}

/**
 * Halaman admin impor/ekspor data perhitungan AMI (S4-04, persiapan US-3.2) di /admin/spmi-ami/impor
 * (sebelum S5-03 di /admin/spmi-ami, yang sekarang menjadi halaman SPMI & AMI).
 * Dibuka dari tautan "Impor & Ekspor Data" di kanan judul halaman SPMI & AMI admin (audit N20, keputusan PM 14/12).
 * BE: AmiImportLivewire (periksa/simpan/batal), GET /modul-c/ami/template, GET /modul-c/ekspor/ami.
 * `templateUrl`/`exportUrl` hanya dikirim bila tabel AMI ada; tanpa itu = data contoh, semua aksi mati.
 */
export default function AmiImportPage({ layout, layoutByRole, role, canImport = false, academicYears = [], templateUrl = null, exportUrl = null, maxFileKb }) {
    const frame = layout ?? layoutByRole[role];
    const getWire = useWire();
    const live = Boolean(templateUrl && exportUrl);

    /** Panggil method Livewire; `before` (mis. unggah file) dijalankan lebih dulu. Error jadi { ok: false, message }. */
    const call = async (method, before) => {
        const wire = getWire();
        if (!wire) return offline;
        try {
            if (before) await before(wire);
            return await wire.call(method);
        } catch (error) {
            return { ok: false, message: error?.message || 'Gagal terhubung ke server.' };
        }
    };

    return (
        <AppLayout role={role} user={frame.user} notifications={frame.notifications}>
            <div className="mt-[22px] flex max-w-[1100px] flex-col gap-5 font-inter">
                {/* ASUMSI: tidak ada di desain Figma (frame menyusul, audit N20); header bergaya Analisis. Heading memakai nama
                    fitur, bukan prop `title` dari server ("SPMI & AMI"). Panah kembali ke SPMI & AMI memakai pola panel Bukti
                    Manfaat, karena di halaman ini tidak ada menu sidebar admin yang menyala. */}
                <header className="flex items-start gap-3.5">
                    <a
                        href={AMI_ADMIN_PAGE_URL}
                        aria-label="Kembali ke SPMI & AMI"
                        title="Kembali ke SPMI & AMI"
                        className="mt-[5px] shrink-0 rounded-control-sm hover:opacity-70 focus-visible:outline-2 focus-visible:outline-link"
                    >
                        <MaskIcon src={backIcon} width={22} height={22} className="block text-fg" />
                    </a>
                    <div className="min-w-0">
                        <h1 className="text-[24px] leading-normal font-bold text-fg">Impor &amp; Ekspor Data AMI</h1>
                        <p className="mt-1 text-[14px] leading-normal text-fg-muted">
                            Unduh template, impor data perhitungan SPMI/AMI dari Excel, dan ekspor data yang tersimpan. Khusus admin.
                        </p>
                    </div>
                </header>

                <AmiImportExportPanel
                    academicYears={academicYears}
                    canImport={live && canImport}
                    maxFileKb={maxFileKb}
                    unavailableReason={live ? '' : 'Data contoh: tabel AMI belum tersedia di database. Semua aksi dinonaktifkan.'}
                    onDownloadTemplate={() => download(templateUrl, 'template-impor-ami.xlsx')}
                    onExport={(academicYearId) => download(buildAmiExportUrl(exportUrl, academicYearId), 'data-ami.xlsx')}
                    onInspect={(file, { onProgress } = {}) => call('periksa', (wire) => uploadFile(wire, file, onProgress))}
                    onSave={() => call('simpan')}
                    onCancel={() => call('batal')}
                />
            </div>
        </AppLayout>
    );
}
