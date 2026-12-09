import { layoutByRole } from '../layout';

/**
 * Data contoh (fiktif) halaman SPMI & AMI, cadangan bila tabel AMI belum ada di database.
 * Bentuk sama dengan props AmiImportLivewire::reactProps(). Tanpa `templateUrl`/`exportUrl`,
 * halaman berjalan dalam mode baca saja (semua aksi mati).
 * @typedef {{ id: number, name: string }} AcademicYear  name = "2025/2026"
 */

/** @type {AcademicYear[]} */
const academicYears = [
    { id: 1, name: '2023/2024' },
    { id: 2, name: '2024/2025' },
    { id: 3, name: '2025/2026' },
];

export default { layoutByRole, academicYears };
