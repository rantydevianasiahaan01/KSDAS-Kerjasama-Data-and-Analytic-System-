<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Audit siklus hidup #8: penanda "Diperpanjang" dan satu naskah hanya bisa diperpanjang sekali.
     *
     * - Index unik pada naskah.perpanjangan_dari_id (menggantikan index biasa). Bila data lama sudah
     *   punya sumber yang diperpanjang lebih dari sekali, migrasi berhenti dan menyebut id-nya;
     *   tidak ada data yang dihapus.
     * - v_naskah + dua kolom di akhir (CREATE OR REPLACE VIEW, view turunan tidak perlu dibuat ulang):
     *   perpanjangan_id     : id naskah perpanjangan dari naskah ini (null bila belum diperpanjang).
     *   status_perpanjangan : null | 'Proses perpanjangan' (perpanjangan masih Draft) | 'Diperpanjang'.
     *   Dihitung langsung (tidak disimpan), jadi hilang sendiri bila Draft perpanjangan dihapus.
     */
    public function up(): void
    {
        if (DB::getDriverName() !== 'pgsql') {
            return;
        }

        $duplikat = DB::select(<<<'SQL'
            SELECT perpanjangan_dari_id, string_agg(id::text, ', ' ORDER BY id) AS ids
            FROM naskah
            WHERE perpanjangan_dari_id IS NOT NULL
            GROUP BY perpanjangan_dari_id
            HAVING count(*) > 1
        SQL);

        if ($duplikat !== []) {
            $rincian = collect($duplikat)
                ->map(fn ($d) => "naskah #{$d->perpanjangan_dari_id} diperpanjang oleh naskah #{$d->ids}")
                ->implode('; ');

            throw new RuntimeException(
                'Migrasi dihentikan: ada naskah yang diperpanjang lebih dari sekali ('.$rincian.'). '
                .'Rapikan datanya dulu (sisakan satu perpanjangan per naskah), lalu jalankan migrate lagi.'
            );
        }

        DB::unprepared(<<<'SQL'
            DROP INDEX IF EXISTS idx_naskah_perpanjangan_dari_id;
            CREATE UNIQUE INDEX IF NOT EXISTS uq_naskah_perpanjangan_dari_id
                ON naskah (perpanjangan_dari_id)
                WHERE perpanjangan_dari_id IS NOT NULL;
        SQL);

        DB::unprepared($this->definisiVNaskah(true));
    }

    public function down(): void
    {
        if (DB::getDriverName() !== 'pgsql') {
            return;
        }

        $turunan = DB::selectOne("SELECT pg_get_viewdef('v_naskah_untuk_modul_c'::regclass, true) AS def");

        DB::unprepared('DROP VIEW IF EXISTS v_naskah_untuk_modul_c; DROP VIEW IF EXISTS v_naskah;');
        DB::unprepared($this->definisiVNaskah(false));

        if ($turunan?->def) {
            DB::unprepared('CREATE VIEW v_naskah_untuk_modul_c AS '.$turunan->def);
        }

        DB::unprepared(<<<'SQL'
            DROP INDEX IF EXISTS uq_naskah_perpanjangan_dari_id;
            CREATE INDEX IF NOT EXISTS idx_naskah_perpanjangan_dari_id ON naskah (perpanjangan_dari_id);
        SQL);
    }

    /** Definisi v_naskah versi 2026_12_14_000001 (+ kolom perpanjangan bila $denganPerpanjangan). */
    private function definisiVNaskah(bool $denganPerpanjangan): string
    {
        $kolomBaru = $denganPerpanjangan ? <<<'SQL'
            ,
                r.id AS perpanjangan_id,
                CASE
                    WHEN r.id IS NULL THEN NULL
                    WHEN r.status = 'Draft' THEN 'Proses perpanjangan'
                    ELSE 'Diperpanjang'
                END::varchar(30) AS status_perpanjangan
            SQL : '';

        $joinBaru = $denganPerpanjangan
            ? 'LEFT JOIN naskah r ON r.perpanjangan_dari_id = n.id'
            : '';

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
                ) AS perlu_tgl_berakhir{$kolomBaru}
            FROM naskah n
            LEFT JOIN mitra m ON m.id = n.mitra_id
            LEFT JOIN naskah p ON p.id = n.induk_id
            {$joinBaru};
            SQL;
    }
};
