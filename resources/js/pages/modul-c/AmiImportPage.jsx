import { useWire } from '../../bridge/wire';
import AppLayout from '../../components/layout/AppLayout';
import AmiImportExportPanel from '../../components/modul-c/AmiImportExportPanel';
import { buildAmiExportUrl } from '../../lib/modul-c/amiImport';
import { downloadExcel } from '../../lib/modul-c/exportExcel';

const offline = { ok: false, message: 'Koneksi ke server belum siap. Muat ulang halaman.' };

/** Unggah file ke properti Livewire `berkas` (WithFileUploads); isinya diperiksa saat `periksa`/`simpan`. */
function uploadFile(wire, file) {
    return new Promise((resolve, reject) => {
        wire.upload('berkas', file, () => resolve(), () => reject(new Error('Unggah file gagal. Pastikan file .xlsx maksimal 5 MB.')));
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
 * Halaman admin "SPMI & AMI" (/admin/spmi-ami): impor/ekspor data perhitungan AMI (S4-04, persiapan US-3.2).
 * BE: AmiImportLivewire (periksa/simpan/batal), GET /modul-c/ami/template, GET /modul-c/ekspor/ami.
 * `templateUrl`/`exportUrl` hanya dikirim bila tabel AMI ada; tanpa itu = data contoh, semua aksi mati.
 */
export default function AmiImportPage({ layout, layoutByRole, role, title, canImport = false, academicYears = [], templateUrl = null, exportUrl = null, maxFileKb }) {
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
            <div className="mt-[22px] flex max-w-[1100px] flex-col gap-6">
                <header>
                    <h1 className="text-[24px] leading-normal font-bold text-fg">{title}</h1>
                    <p className="mt-1 text-[14px] leading-normal text-fg-muted">Impor dan ekspor data perhitungan SPMI/AMI. Khusus admin.</p>
                </header>

                <AmiImportExportPanel
                    academicYears={academicYears}
                    canImport={live && canImport}
                    maxFileKb={maxFileKb}
                    unavailableReason={live ? '' : 'Data contoh: tabel AMI belum tersedia di database. Semua aksi dinonaktifkan.'}
                    onDownloadTemplate={() => download(templateUrl, 'template-impor-ami.xlsx')}
                    onExport={(academicYearId) => download(buildAmiExportUrl(exportUrl, academicYearId), 'data-ami.xlsx')}
                    onInspect={(file) => call('periksa', (wire) => uploadFile(wire, file))}
                    onSave={() => call('simpan')}
                    onCancel={() => call('batal')}
                />
            </div>
        </AppLayout>
    );
}
