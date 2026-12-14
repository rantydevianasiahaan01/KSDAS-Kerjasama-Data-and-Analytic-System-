<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Audit integrasi Modul C #11: kolom AMI is_pembelajaran_luar_kampus (IND-4, mitra MBKM) diisi Modul B.
     *
     * - Trigger: naskah magang selalu dihitung MBKM (is_magang = true => is_pembelajaran_luar_kampus = true),
     *   berlaku dari form, impor, maupun perpanjang.
     * - Data lama: naskah magang diisi MBKM = true.
     * - v_naskah + kolom is_pembelajaran_luar_kampus di akhir (CREATE OR REPLACE VIEW).
     */
    public function up(): void
    {
        if (DB::getDriverName() !== 'pgsql') {
            return;
        }

        DB::unprepared(<<<'SQL'
            CREATE OR REPLACE FUNCTION fn_naskah_magang_termasuk_mbkm()
            RETURNS TRIGGER AS $$
            BEGIN
                IF NEW.is_magang THEN
                    NEW.is_pembelajaran_luar_kampus := TRUE;
                END IF;
                RETURN NEW;
            END;
            $$ LANGUAGE plpgsql;

            DROP TRIGGER IF EXISTS trg_naskah_magang_termasuk_mbkm ON naskah;
            CREATE TRIGGER trg_naskah_magang_termasuk_mbkm
            BEFORE INSERT OR UPDATE OF is_magang, is_pembelajaran_luar_kampus ON naskah
            FOR EACH ROW
            EXECUTE FUNCTION fn_naskah_magang_termasuk_mbkm();

            UPDATE naskah SET is_pembelajaran_luar_kampus = TRUE
            WHERE is_magang AND NOT is_pembelajaran_luar_kampus;
        SQL);

        DB::unprepared($this->definisiVNaskah(true));
    }

    public function down(): void
    {
        if (DB::getDriverName() !== 'pgsql') {
            return;
        }

        // Nilai MBKM yang sudah terisi dibiarkan; hanya trigger dan kolom view yang dicabut.
        DB::unprepared(<<<'SQL'
            DROP TRIGGER IF EXISTS trg_naskah_magang_termasuk_mbkm ON naskah;
            DROP FUNCTION IF EXISTS fn_naskah_magang_termasuk_mbkm();
        SQL);

        $turunan = DB::selectOne("SELECT pg_get_viewdef('v_naskah_untuk_modul_c'::regclass, true) AS def");

        DB::unprepared('DROP VIEW IF EXISTS v_naskah_untuk_modul_c; DROP VIEW IF EXISTS v_naskah;');
        DB::unprepared($this->definisiVNaskah(false));

        if ($turunan?->def) {
            DB::unprepared('CREATE VIEW v_naskah_untuk_modul_c AS '.$turunan->def);
        }
    }

    /** Definisi v_naskah versi 2026_12_14_000002 (+ kolom MBKM bila $denganMbkm). */
    private function definisiVNaskah(bool $denganMbkm): string
    {
        $kolomBaru = $denganMbkm ? ',
                n.is_pembelajaran_luar_kampus' : '';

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
                END::varchar(30) AS status_perpanjangan{$kolomBaru}
            FROM naskah n
            LEFT JOIN mitra m ON m.id = n.mitra_id
            LEFT JOIN naskah p ON p.id = n.induk_id
            LEFT JOIN naskah r ON r.perpanjangan_dari_id = n.id;
            SQL;
    }
};
