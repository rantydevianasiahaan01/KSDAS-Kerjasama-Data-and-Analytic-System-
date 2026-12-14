<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Audit B7 (sisa): teks tanggal asli dari Excel lama yang bukan tanggal ("TA 2526-1 & 2",
     * "Masa Jabatan ...", "Masih Berlaku") disimpan di naskah agar terlihat dan bisa diperiksa admin/asesor.
     *
     * - Kolom naskah.keterangan_tanggal_asli VARCHAR(255) NULL.
     * - v_naskah + kolom keterangan_tanggal_asli di akhir (CREATE OR REPLACE VIEW hanya boleh menambah kolom).
     */
    public function up(): void
    {
        if (! Schema::hasColumn('naskah', 'keterangan_tanggal_asli')) {
            Schema::table('naskah', function (Blueprint $table) {
                $table->string('keterangan_tanggal_asli', 255)->nullable();
            });
        }

        if (DB::getDriverName() !== 'pgsql') {
            return;
        }

        DB::unprepared("COMMENT ON COLUMN naskah.keterangan_tanggal_asli IS 'Teks tanggal asli dari impor Excel yang bukan format tanggal (audit B7).'");
        DB::unprepared($this->definisiVNaskah(true));
    }

    public function down(): void
    {
        if (DB::getDriverName() === 'pgsql') {
            $turunan = DB::selectOne("SELECT pg_get_viewdef('v_naskah_untuk_modul_c'::regclass, true) AS def");

            DB::unprepared('DROP VIEW IF EXISTS v_naskah_untuk_modul_c; DROP VIEW IF EXISTS v_naskah;');
            DB::unprepared($this->definisiVNaskah(false));

            if ($turunan?->def) {
                DB::unprepared('CREATE VIEW v_naskah_untuk_modul_c AS '.$turunan->def);
            }
        }

        if (Schema::hasColumn('naskah', 'keterangan_tanggal_asli')) {
            Schema::table('naskah', function (Blueprint $table) {
                $table->dropColumn('keterangan_tanggal_asli');
            });
        }
    }

    /** Definisi v_naskah versi 2026_12_14_000004 (+ kolom keterangan_tanggal_asli bila $denganKeterangan). */
    private function definisiVNaskah(bool $denganKeterangan): string
    {
        $kolomBaru = $denganKeterangan ? ',
                n.keterangan_tanggal_asli' : '';

        return <<<SQL
            CREATE OR REPLACE VIEW v_naskah AS
            SELECT
                n.id,
                n.kode_dokumen,
                n.jenis,
                n.induk_id,
                n.perpanjangan_dari_id,
                n.mitra_id,
                m.nama AS mitra_nama,
                m.asal_mitra,
                m.bidang_mitra,
                n.nomor_dokumen,
                n.judul,
                n.tgl_mulai,
                n.tgl_berakhir,
                n.tingkat,
                n.is_magang,
                n.penandatangan_itdel,
                n.penandatangan_mitra,
                n.berkas_pdf_path,
                n.berkas_lampiran_path,
                n.status,
                n.label_draf,
                n.alasan_tetap_simpan,
                n.dibuat_oleh,
                n.dibuat_pada,
                n.diubah_pada,
                CASE
                    WHEN n.status = 'Aktif' AND n.tgl_berakhir IS NOT NULL AND n.tgl_berakhir < CURRENT_DATE
                        THEN 'Nonaktif'
                    ELSE n.status
                END AS status_terkini,
                (
                    n.status = 'Aktif'
                    AND n.tgl_berakhir IS NOT NULL
                    AND n.tgl_berakhir >= CURRENT_DATE
                    AND n.tgl_berakhir <= (CURRENT_DATE + INTERVAL '30 days')::date
                ) AS akan_berakhir,
                CASE
                    WHEN n.jenis = 'MoU' THEN n.id
                    WHEN n.jenis = 'PKS' THEN n.induk_id
                    WHEN n.jenis = 'IA' THEN p.induk_id
                    ELSE NULL
                END AS mou_induk_id,
                n.is_tanpa_batas_waktu,
                (
                    n.status = 'Aktif'
                    AND n.tgl_berakhir IS NULL
                    AND NOT n.is_tanpa_batas_waktu
                ) AS perlu_tgl_berakhir,
                r.id AS perpanjangan_id,
                CASE
                    WHEN r.id IS NULL THEN NULL
                    WHEN r.status = 'Draft' THEN 'Proses perpanjangan'
                    ELSE 'Diperpanjang'
                END::varchar(30) AS status_perpanjangan,
                n.is_pembelajaran_luar_kampus{$kolomBaru}
            FROM naskah n
            LEFT JOIN mitra m ON m.id = n.mitra_id
            LEFT JOIN naskah p ON p.id = n.induk_id
            LEFT JOIN naskah r ON r.perpanjangan_dari_id = n.id;
            SQL;
    }
};
