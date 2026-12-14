<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Audit siklus hidup #7: naskah tanpa tgl_berakhir tidak lagi dianggap Aktif selamanya.
     *
     * v_naskah ditambah dua kolom di akhir (CREATE OR REPLACE VIEW boleh menambah kolom di akhir,
     * sehingga v_naskah_untuk_modul_c yang bergantung padanya tidak perlu dibuat ulang):
     * - is_tanpa_batas_waktu : naskah memang berlaku tanpa batas waktu (kolom dari skema Modul C v2).
     * - perlu_tgl_berakhir   : naskah Aktif lama yang tgl_berakhir-nya kosong dan tidak ditandai
     *                          tanpa batas waktu; perlu dilengkapi admin lewat Edit.
     */
    public function up(): void
    {
        if (DB::getDriverName() !== 'pgsql' || ! Schema::hasColumn('naskah', 'is_tanpa_batas_waktu')) {
            return;
        }

        DB::unprepared($this->definisiVNaskah(true));
    }

    public function down(): void
    {
        if (DB::getDriverName() !== 'pgsql') {
            return;
        }

        // Kolom view tidak bisa dibuang lewat CREATE OR REPLACE: simpan definisi view turunan,
        // buat ulang v_naskah tanpa dua kolom baru, lalu pulihkan view turunan.
        $turunan = DB::selectOne("SELECT pg_get_viewdef('v_naskah_untuk_modul_c'::regclass, true) AS def");

        DB::unprepared('DROP VIEW IF EXISTS v_naskah_untuk_modul_c; DROP VIEW IF EXISTS v_naskah;');
        DB::unprepared($this->definisiVNaskah(false));

        if ($turunan?->def) {
            DB::unprepared('CREATE VIEW v_naskah_untuk_modul_c AS '.$turunan->def);
        }
    }

    private function definisiVNaskah(bool $denganTanpaBatas): string
    {
        $kolomBaru = $denganTanpaBatas ? <<<'SQL'
            ,
                n.is_tanpa_batas_waktu,
                (
                    n.status = 'Aktif'
                    AND n.tgl_berakhir IS NULL
                    AND NOT n.is_tanpa_batas_waktu
                ) AS perlu_tgl_berakhir
            SQL : '';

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
                END AS mou_induk_id{$kolomBaru}
            FROM naskah n
            LEFT JOIN mitra m ON m.id = n.mitra_id
            LEFT JOIN naskah p ON p.id = n.induk_id;
            SQL;
    }
};
