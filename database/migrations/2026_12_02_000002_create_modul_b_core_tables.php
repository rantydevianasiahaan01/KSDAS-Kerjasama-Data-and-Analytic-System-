<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * 7 Tabel Inti Modul B (PDM Modul B KSDAS - PostgreSQL v1.0, 2 Des 2026)
     * beserta CHECK constraints dan indeks B-Tree, Parsial, Unik, & GIN Trigram.
     */
    public function up(): void
    {
        DB::unprepared(<<<'SQL'
            -- 1. mitra
            CREATE TABLE mitra (
                id BIGSERIAL PRIMARY KEY,
                nama VARCHAR(255) NOT NULL,
                asal_mitra VARCHAR(20) NULL,
                bidang_mitra VARCHAR(20) NULL,
                dibuat_pada TIMESTAMP(0) NOT NULL DEFAULT CURRENT_TIMESTAMP,
                diubah_pada TIMESTAMP(0) NOT NULL DEFAULT CURRENT_TIMESTAMP,
                CONSTRAINT chk_mitra_asal CHECK (
                    asal_mitra IS NULL OR asal_mitra IN ('Internasional', 'Nasional', 'Lokal/Wilayah')
                ),
                CONSTRAINT chk_mitra_bidang CHECK (
                    bidang_mitra IS NULL OR bidang_mitra IN (
                        'Pendidikan', 'Industri', 'Pemerintah', 'Lembaga',
                        'Organisasi', 'Yayasan', 'UMKM', 'Lainnya'
                    )
                )
            );

            CREATE UNIQUE INDEX uq_mitra_nama_norm ON mitra (lower(btrim(nama)));
            CREATE INDEX idx_mitra_nama_trgm ON mitra USING GIN (nama gin_trgm_ops);

            -- 2. naskah
            CREATE TABLE naskah (
                id BIGSERIAL PRIMARY KEY,
                kode_dokumen VARCHAR(16) GENERATED ALWAYS AS ('DOC-' || lpad(id::text, GREATEST(2, length(id::text)), '0')) STORED NOT NULL UNIQUE,
                jenis VARCHAR(3) NOT NULL,
                induk_id BIGINT NULL REFERENCES naskah(id) ON DELETE RESTRICT,
                perpanjangan_dari_id BIGINT NULL REFERENCES naskah(id) ON DELETE RESTRICT,
                mitra_id BIGINT NULL REFERENCES mitra(id) ON DELETE RESTRICT,
                nomor_dokumen VARCHAR(150) NULL,
                judul TEXT NULL,
                tgl_mulai DATE NULL,
                tgl_berakhir DATE NULL,
                tingkat VARCHAR(10) NULL,
                is_magang BOOLEAN NOT NULL DEFAULT FALSE,
                penandatangan_itdel VARCHAR(150) NULL,
                penandatangan_mitra VARCHAR(150) NULL,
                berkas_pdf_path VARCHAR(255) NULL,
                berkas_lampiran_path VARCHAR(500) NULL,
                status VARCHAR(10) NOT NULL DEFAULT 'Draft',
                label_draf VARCHAR(15) NULL,
                alasan_tetap_simpan TEXT NULL,
                dibuat_oleh BIGINT NOT NULL REFERENCES pengguna(id) ON DELETE RESTRICT,
                dibuat_pada TIMESTAMP(0) NOT NULL DEFAULT CURRENT_TIMESTAMP,
                diubah_pada TIMESTAMP(0) NOT NULL DEFAULT CURRENT_TIMESTAMP,

                CONSTRAINT chk_naskah_jenis CHECK (jenis IN ('MoU', 'PKS', 'IA')),
                CONSTRAINT chk_naskah_tingkat CHECK (tingkat IS NULL OR tingkat IN ('Institusi', 'Unit')),
                CONSTRAINT chk_naskah_status CHECK (status IN ('Draft', 'Aktif', 'Nonaktif')),
                CONSTRAINT chk_naskah_label_draf CHECK (label_draf IS NULL OR label_draf IN ('Perlu PDF', 'Belum lengkap')),
                CONSTRAINT chk_naskah_tanggal CHECK (
                    tgl_berakhir IS NULL OR tgl_mulai IS NULL OR tgl_berakhir >= tgl_mulai
                ),
                CONSTRAINT chk_naskah_terbit_wajib CHECK (
                    status = 'Draft' OR (
                        mitra_id IS NOT NULL
                        AND nomor_dokumen IS NOT NULL
                        AND judul IS NOT NULL
                        AND tgl_mulai IS NOT NULL
                        AND tingkat IS NOT NULL
                        AND berkas_pdf_path IS NOT NULL
                    )
                ),
                CONSTRAINT chk_naskah_label_hanya_draft CHECK (
                    status = 'Draft' OR label_draf IS NULL
                ),
                CONSTRAINT chk_naskah_mou_tanpa_induk CHECK (
                    jenis <> 'MoU' OR induk_id IS NULL
                ),
                CONSTRAINT chk_naskah_ia_terbit_wajib_induk CHECK (
                    jenis <> 'IA' OR status = 'Draft' OR induk_id IS NOT NULL
                )
            );

            CREATE INDEX idx_naskah_jenis_status ON naskah (jenis, status);
            CREATE INDEX idx_naskah_induk_id ON naskah (induk_id);
            CREATE INDEX idx_naskah_perpanjangan_dari_id ON naskah (perpanjangan_dari_id);
            CREATE INDEX idx_naskah_mitra_id ON naskah (mitra_id);
            CREATE INDEX idx_naskah_tgl_berakhir_aktif ON naskah (tgl_berakhir) WHERE status = 'Aktif';
            CREATE INDEX idx_naskah_duplikat_judul ON naskah (jenis, mitra_id, lower(judul), tgl_mulai);
            CREATE INDEX idx_naskah_duplikat_nomor ON naskah (jenis, lower(nomor_dokumen));
            CREATE INDEX idx_naskah_judul_trgm ON naskah USING GIN (judul gin_trgm_ops);
            CREATE INDEX idx_naskah_nomor_trgm ON naskah USING GIN (nomor_dokumen gin_trgm_ops);

            -- 3. naskah_unit
            CREATE TABLE naskah_unit (
                id BIGSERIAL PRIMARY KEY,
                naskah_id BIGINT NOT NULL REFERENCES naskah(id) ON DELETE CASCADE,
                fakultas_id INTEGER NOT NULL REFERENCES fakultas(id) ON DELETE RESTRICT,
                prodi_id INTEGER NULL REFERENCES modul_b_prodi(id) ON DELETE RESTRICT
            );

            CREATE INDEX idx_naskah_unit_naskah_id ON naskah_unit (naskah_id);
            CREATE UNIQUE INDEX uq_naskah_unit_kombinasi ON naskah_unit (naskah_id, fakultas_id, COALESCE(prodi_id, 0));

            -- 4. naskah_tridharma
            CREATE TABLE naskah_tridharma (
                naskah_id BIGINT NOT NULL REFERENCES naskah(id) ON DELETE CASCADE,
                tridharma VARCHAR(12) NOT NULL,
                PRIMARY KEY (naskah_id, tridharma),
                CONSTRAINT chk_naskah_tridharma CHECK (tridharma IN ('Pendidikan', 'Penelitian', 'PKM'))
            );

            -- 5. adendum
            CREATE TABLE adendum (
                id BIGSERIAL PRIMARY KEY,
                naskah_id BIGINT NOT NULL REFERENCES naskah(id) ON DELETE RESTRICT,
                nomor VARCHAR(150) NULL,
                tanggal DATE NOT NULL,
                keterangan TEXT NULL,
                berkas_pdf_path VARCHAR(255) NOT NULL,
                dibuat_oleh BIGINT NOT NULL REFERENCES pengguna(id) ON DELETE RESTRICT,
                dibuat_pada TIMESTAMP(0) NOT NULL DEFAULT CURRENT_TIMESTAMP
            );

            CREATE INDEX idx_adendum_naskah_id ON adendum (naskah_id);

            -- 6. impor_batch
            CREATE TABLE impor_batch (
                id BIGSERIAL PRIMARY KEY,
                jenis VARCHAR(3) NOT NULL,
                nama_file VARCHAR(255) NOT NULL,
                pengguna_id BIGINT NOT NULL REFERENCES pengguna(id) ON DELETE RESTRICT,
                waktu_unggah TIMESTAMP(0) NOT NULL DEFAULT CURRENT_TIMESTAMP,
                jumlah_baris INTEGER NOT NULL DEFAULT 0,
                jumlah_valid INTEGER NOT NULL DEFAULT 0,
                jumlah_anomali INTEGER NOT NULL DEFAULT 0,
                mode_impor VARCHAR(10) NULL,
                status VARCHAR(10) NOT NULL DEFAULT 'Pratinjau',
                diimpor_pada TIMESTAMP(0) NULL,

                CONSTRAINT chk_impor_batch_jenis CHECK (jenis IN ('MoU', 'PKS', 'IA')),
                CONSTRAINT chk_impor_batch_jumlah_baris CHECK (jumlah_baris >= 0),
                CONSTRAINT chk_impor_batch_jumlah_valid CHECK (jumlah_valid >= 0),
                CONSTRAINT chk_impor_batch_jumlah_anomali CHECK (jumlah_anomali >= 0),
                CONSTRAINT chk_impor_batch_mode CHECK (
                    mode_impor IS NULL OR mode_impor IN ('Semua', 'Valid saja')
                ),
                CONSTRAINT chk_impor_batch_status CHECK (
                    status IN ('Pratinjau', 'Diimpor', 'Dibatalkan')
                ),
                CONSTRAINT chk_impor_batch_diimpor_pada CHECK (
                    (status = 'Diimpor' AND diimpor_pada IS NOT NULL)
                    OR (status <> 'Diimpor' AND diimpor_pada IS NULL)
                )
            );

            -- 7. impor_baris
            CREATE TABLE impor_baris (
                id BIGSERIAL PRIMARY KEY,
                impor_batch_id BIGINT NOT NULL REFERENCES impor_batch(id) ON DELETE CASCADE,
                nomor_baris_excel INTEGER NOT NULL,
                data_asli JSONB NOT NULL,
                hasil VARCHAR(8) NOT NULL,
                alasan JSONB NULL,
                duplikat_naskah_id BIGINT NULL REFERENCES naskah(id) ON DELETE SET NULL,
                naskah_id BIGINT NULL REFERENCES naskah(id) ON DELETE SET NULL,

                CONSTRAINT uq_impor_baris_batch_nomor UNIQUE (impor_batch_id, nomor_baris_excel),
                CONSTRAINT chk_impor_baris_hasil CHECK (hasil IN ('Valid', 'Anomali')),
                CONSTRAINT chk_impor_baris_alasan CHECK (
                    hasil <> 'Anomali' OR alasan IS NOT NULL
                )
            );

            CREATE INDEX idx_impor_baris_batch_id ON impor_baris (impor_batch_id);
        SQL);
    }

    public function down(): void
    {
        DB::unprepared(<<<'SQL'
            DROP TABLE IF EXISTS impor_baris;
            DROP TABLE IF EXISTS impor_batch;
            DROP TABLE IF EXISTS adendum;
            DROP TABLE IF EXISTS naskah_tridharma;
            DROP TABLE IF EXISTS naskah_unit;
            DROP TABLE IF EXISTS naskah;
            DROP TABLE IF EXISTS mitra;
        SQL);
    }
};
