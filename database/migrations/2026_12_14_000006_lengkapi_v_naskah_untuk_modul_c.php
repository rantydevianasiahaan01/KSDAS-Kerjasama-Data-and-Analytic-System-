<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Audit B11 / K4: kontrak data Modul C (v_naskah_untuk_modul_c, KA-B05) dilengkapi kolom yang
     * diisi Modul B sejak perbaikan audit. Kolom baru ditambahkan di akhir (CREATE OR REPLACE VIEW):
     * - is_pembelajaran_luar_kampus (MBKM, #11), is_tanpa_batas_waktu (#7), keterangan_tanggal_asli (B7),
     *   status_perpanjangan (#8), dan prodi_uuid: UUID prodi Modul A dari naskah_prodi (#10).
     */
    public function up(): void
    {
        if (DB::getDriverName() !== 'pgsql') {
            return;
        }

        DB::unprepared('CREATE OR REPLACE VIEW v_naskah_untuk_modul_c AS '.$this->definisi(true));
    }

    public function down(): void
    {
        if (DB::getDriverName() !== 'pgsql') {
            return;
        }

        // Kolom view tidak bisa dihapus lewat CREATE OR REPLACE.
        DB::unprepared('DROP VIEW IF EXISTS v_naskah_untuk_modul_c; CREATE VIEW v_naskah_untuk_modul_c AS '.$this->definisi(false));
    }

    /** Definisi KA-B05 sebelum migrasi ini (+ kolom baru di akhir bila $lengkap). */
    private function definisi(bool $lengkap): string
    {
        $kolomBaru = $lengkap ? ",
                vn.is_pembelajaran_luar_kampus,
                vn.is_tanpa_batas_waktu,
                vn.keterangan_tanggal_asli,
                vn.status_perpanjangan,
                COALESCE((
                    SELECT jsonb_agg(np.prodi_id ORDER BY np.prodi_id)
                    FROM naskah_prodi np
                    WHERE np.naskah_id = vn.id
                ), '[]'::jsonb) AS prodi_uuid" : '';

        return <<<SQL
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
                COALESCE((
                    SELECT jsonb_agg(jsonb_build_object(
                        'fakultas_id', f.id, 'fakultas_kode', f.kode, 'fakultas_nama', f.nama,
                        'prodi_id', pr.id, 'prodi_kode', pr.kode, 'prodi_nama', pr.nama
                    ) ORDER BY f.id, pr.id NULLS FIRST)
                    FROM naskah_unit nu
                    JOIN fakultas f ON f.id = nu.fakultas_id
                    LEFT JOIN modul_b_prodi pr ON pr.id = nu.prodi_id
                    WHERE nu.naskah_id = vn.id
                ), '[]'::jsonb) AS units,
                COALESCE((
                    SELECT jsonb_agg(nt.tridharma ORDER BY nt.tridharma)
                    FROM naskah_tridharma nt
                    WHERE nt.naskah_id = vn.id
                ), '[]'::jsonb) AS tridharma{$kolomBaru}
            FROM v_naskah vn
            WHERE vn.status IN ('Aktif', 'Nonaktif')
            SQL;
    }
};
