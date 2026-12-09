<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * BUG-017: Perbaiki definisi kolom generated `naskah.kode_dokumen` pada database
     * yang sudah terlanjur migrasi agar ID >= 100 tidak terpotong oleh lpad(..., 2, '0').
     */
    public function up(): void
    {
        if (DB::getDriverName() !== 'pgsql') {
            return;
        }

        $col = DB::selectOne(<<<'SQL'
            SELECT generation_expression
            FROM information_schema.columns
            WHERE table_schema = current_schema()
              AND table_name = 'naskah'
              AND column_name = 'kode_dokumen'
        SQL);

        if ($col && str_contains(strtolower((string) $col->generation_expression), 'greatest')) {
            return;
        }

        $prodiTable = Schema::hasTable('modul_b_prodi') ? 'modul_b_prodi' : 'prodi';

        DB::unprepared(<<<SQL
            DROP VIEW IF EXISTS v_naskah_untuk_modul_c;
            DROP VIEW IF EXISTS v_naskah;

            ALTER TABLE naskah DROP COLUMN kode_dokumen;
            ALTER TABLE naskah
                ADD COLUMN kode_dokumen VARCHAR(16)
                GENERATED ALWAYS AS ('DOC-' || lpad(id::text, GREATEST(2, length(id::text)), '0')) STORED NOT NULL UNIQUE;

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
                END AS mou_induk_id
            FROM naskah n
            LEFT JOIN mitra m ON m.id = n.mitra_id
            LEFT JOIN naskah p ON p.id = n.induk_id;

            CREATE OR REPLACE VIEW v_naskah_untuk_modul_c AS
            SELECT
                vn.id,
                vn.kode_dokumen,
                vn.jenis,
                vn.induk_id,
                vn.mou_induk_id,
                vn.perpanjangan_dari_id,
                vn.mitra_id,
                vn.mitra_nama,
                vn.asal_mitra,
                vn.bidang_mitra,
                vn.nomor_dokumen,
                vn.judul,
                vn.tgl_mulai,
                vn.tgl_berakhir,
                vn.tingkat,
                vn.is_magang,
                vn.penandatangan_itdel,
                vn.penandatangan_mitra,
                vn.berkas_pdf_path,
                vn.berkas_lampiran_path,
                vn.status,
                vn.status_terkini,
                vn.akan_berakhir,
                vn.dibuat_oleh,
                vn.dibuat_pada,
                vn.diubah_pada,
                COALESCE(
                    (
                        SELECT jsonb_agg(
                            jsonb_build_object(
                                'fakultas_id', f.id,
                                'fakultas_kode', f.kode,
                                'fakultas_nama', f.nama,
                                'prodi_id', pr.id,
                                'prodi_kode', pr.kode,
                                'prodi_nama', pr.nama
                            )
                            ORDER BY f.id, pr.id NULLS FIRST
                        )
                        FROM naskah_unit nu
                        INNER JOIN fakultas f ON f.id = nu.fakultas_id
                        LEFT JOIN {$prodiTable} pr ON pr.id = nu.prodi_id
                        WHERE nu.naskah_id = vn.id
                    ),
                    '[]'::jsonb
                ) AS units,
                COALESCE(
                    (
                        SELECT jsonb_agg(nt.tridharma ORDER BY nt.tridharma)
                        FROM naskah_tridharma nt
                        WHERE nt.naskah_id = vn.id
                    ),
                    '[]'::jsonb
                ) AS tridharma
            FROM v_naskah vn
            WHERE vn.status IN ('Aktif', 'Nonaktif');
        SQL);
    }

    public function down(): void
    {
        // Tidak perlu mengembalikan bug pemotongan ID >= 100
    }
};
