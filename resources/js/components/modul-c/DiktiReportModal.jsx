import { MaskIcon } from '../icons/Icon';
import Button from '../ui/Button';
import Modal from '../ui/Modal';
import SelectField from '../ui/SelectField';
import { periodChoices, programChoices } from '../../lib/modul-c/dikti';
import AssetIcon from './AssetIcon';
import infoSmallIcon from './icons/info-small.svg';
import loaderIcon from './icons/loader.svg';
import reportWhiteIcon from './icons/report-white.svg';

const ICONS = {
    info: { src: infoSmallIcon, box: 14, width: 14, height: 14 },
    report: { src: reportWhiteIcon, box: 15, width: 15, height: 15 },
};

/** Tombol modal (Figma 126:2112 / 126:2114): Inter SemiBold 13, padding 10/18; ui/Button md bersama (41 px, sudut 8). */
const BUTTON_CLASS = 'px-[18px] font-inter text-[13px]';

/**
 * Kartu "Sedang memproses" (Figma KSDAS 126:2102): latar #e7ecf5 → surface-selected, sudut 10, padding 14/16, jarak 8.
 * Judul SemiBold 13 navy + ikon loader 16 (mask, warna token fg); bar 8 px putih → surface dengan isi navy → fg;
 * keterangan Regular 12 (#5f6672 → fg-subtle).
 * ASUMSI: BE menyusun laporan dalam satu panggilan tanpa progres, jadi persen ("65%") tidak ditampilkan dan bar
 * tak tentu (penuh + berdenyut, `role=progressbar` tanpa nilai). `report.progress` dari BE adalah kelengkapan isian
 * laporan (bukan progres penyusunan), jadi ditampilkan di banner halaman laporan, bukan di bar ini.
 */
function ProcessingCard({ programLabel, periodLabel }) {
    return (
        <div role="status" className="flex flex-col gap-2 rounded-control bg-surface-selected px-4 py-3.5 leading-[normal]">
            <p className="flex items-center gap-2 text-[13px] font-semibold text-fg">
                <MaskIcon src={loaderIcon} width={16} height={16} className="block text-fg motion-safe:animate-spin" />
                Menyusun laporan…
            </p>
            <div role="progressbar" aria-label="Menyusun laporan" className="h-2 overflow-hidden rounded-[4px] bg-surface">
                <div className="h-full w-full rounded-[4px] bg-fg motion-safe:animate-pulse" />
            </div>
            <p className="text-[12px] text-fg-subtle">
                Mengambil data naskah {programLabel} TA {periodLabel}. Jangan tutup jendela ini.
            </p>
        </div>
    );
}

/** Catatan berikon info (Figma 106:4802): ikon 14 + teks 12 abu; dipakai di keadaan isian. */
function Note({ children }) {
    return (
        <p className="flex items-start gap-1.5 text-[12px] leading-[normal] text-fg-subtle">
            <AssetIcon icon={ICONS.info} />
            <span>{children}</span>
        </p>
    );
}

/**
 * UI-C06 DiktiReportModal (US-2.14, S5-05): modal "Buat Laporan Akreditasi Dikti" (Figma KSDAS 106:6156 kosong,
 * 106:4429 terisi, 126:2068 proses). Murni tampilan; halaman yang memanggil BE (DiktiReportLivewire::pratinjau).
 * - Memakai ui/Modal + ui/SelectField bersama (keputusan Panji 07/12). Beda dengan desain (dicatat untuk Cahaya):
 *   kepala modal = bilah navy ui/Modal tanpa tombol × (tutup lewat Batal/Esc); dropdown SelectField 34 px tanpa ikon kiri.
 * - ASUMSI: isian "Tabel borang" (106:4793) disembunyikan karena BE selalu menyusun semua tabel kerja sama (1.a–1.c).
 * - Saat proses, Batal & tombol utama nonaktif (desain 126:2112/126:2114 opacity 45%) dan Esc diabaikan.
 *
 * Props:
 * - open: boolean = false
 * - programs: [{ id, kode?, name }] = []          prodi yang boleh dipilih (sudah dibatasi BE / ProdiScope)
 * - academicYears: [{ id, name, startDate? }] = [] pilihan periode (TS = TA terpilih, BE menghitung TS-2 s.d. TS)
 * - value: { prodiId: string, academicYearId: number|'' } = { prodiId: '', academicYearId: '' }
 * - onChange: (value) => void
 * - phase: 'form' | 'processing' = 'form'
 * - error: string = ''                              pesan BE/jaringan bila pratinjau gagal (tampil di keadaan isian)
 * - onSubmit: (value) => void                       tombol "Buat Laporan" (aktif setelah prodi & periode dipilih)
 * - onCancel: () => void                            tombol "Batal" / Esc
 * - boundsRef: ref area konten tempat modal dipusatkan (lihat ui/Modal)
 *
 * Contoh: <DiktiReportModal open programs={programs} academicYears={years} value={value} onChange={setValue}
 *           onSubmit={buildReport} onCancel={close} boundsRef={contentRef} />
 */
export default function DiktiReportModal({
    open = false,
    programs = [],
    academicYears = [],
    value = { prodiId: '', academicYearId: '' },
    onChange = () => {},
    phase = 'form',
    error = '',
    onSubmit = () => {},
    onCancel = () => {},
    boundsRef,
}) {
    const processing = phase === 'processing';
    const programOptions = programChoices(programs);
    const periodOptions = periodChoices(academicYears);
    const program = programOptions.find((option) => option.id === value.prodiId) ?? null;
    const period = periodOptions.find((option) => String(option.id) === String(value.academicYearId)) ?? null;
    const ready = program !== null && period !== null;
    const periodName = academicYears.find((year) => String(year.id) === String(value.academicYearId))?.name ?? '';

    const submit = () => {
        if (ready && !processing) onSubmit({ prodiId: program.id, academicYearId: period.id });
    };

    return (
        <Modal
            open={open}
            onClose={() => {
                if (!processing) onCancel();
            }}
            title="Buat Laporan Akreditasi Dikti"
            boundsRef={boundsRef}
            width={560}
            footer={
                <>
                    <Button variant="ghost" className={BUTTON_CLASS} onClick={onCancel} disabled={processing}>
                        Batal
                    </Button>
                    <Button className={BUTTON_CLASS} onClick={submit} disabled={!ready || processing} aria-busy={processing || undefined}>
                        <AssetIcon icon={ICONS.report} />
                        {processing ? 'Memproses…' : 'Buat Laporan'}
                    </Button>
                </>
            }
        >
            <div className="flex flex-col gap-4 font-inter">
                <p className="text-[12.5px] leading-[normal] text-fg-subtle">Laporan mengikuti struktur tabel borang akreditasi Dikti untuk satu program studi.</p>
                <fieldset disabled={processing} className="flex flex-col gap-4">
                    <SelectField
                        label="Program studi *"
                        required
                        placeholder="Pilih program studi"
                        value={program?.label ?? ''}
                        options={programOptions.map((option) => option.label)}
                        onChange={(label) => onChange({ ...value, prodiId: programOptions.find((option) => option.label === label)?.id ?? '' })}
                    />
                    <SelectField
                        label="Periode laporan *"
                        required
                        placeholder="Pilih periode laporan"
                        value={period?.label ?? ''}
                        options={periodOptions.map((option) => option.label)}
                        onChange={(label) => onChange({ ...value, academicYearId: periodOptions.find((option) => option.label === label)?.id ?? '' })}
                    />
                </fieldset>

                {processing ? (
                    <ProcessingCard programLabel={program?.label ?? ''} periodLabel={periodName ? `${periodName} (TS, TS-1, TS-2)` : ''} />
                ) : (
                    <>
                        {error ? (
                            <p role="alert" className="rounded-control bg-danger-soft px-3 py-2.5 text-[12px] leading-[normal] font-medium text-danger-text">
                                {error}
                            </p>
                        ) : null}
                        <Note>{ready ? 'Sel data lama yang kosong akan diberi label “Data belum lengkap”.' : 'Tombol Buat Laporan aktif setelah prodi dan periode dipilih.'}</Note>
                    </>
                )}
            </div>
        </Modal>
    );
}
