<?php

use App\Services\ModulC\AcademicYearService;
use Illuminate\Database\Migrations\Migration;

/**
 * Temuan N16: server tidak punya cara mengisi tahun akademik, padahal AMI, laporan Dikti, dan ekspor
 * membutuhkannya. Tahun resmi diisi sampai tahun berjalan; tahun berikutnya dibuat otomatis oleh
 * ami:hitung atau tombol Hitung. Tahun yang sudah ada tidak diubah.
 */
return new class extends Migration
{
    public function up(): void
    {
        app(AcademicYearService::class)->ensureUntilCurrent();
    }

    /** Data tidak dihapus: bisa sudah dipakai hasil AMI, carry-over, atau laporan Dikti. */
    public function down(): void {}
};
