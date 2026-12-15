-- ==========================================================
-- SKEMA DATABASE MODUL C (Kelompok 2) - VERSI 2
-- Dasbor Analitik, SPMI/AMI & Laporan
--
-- Menggantikan schema_modul_c.sql (versi 1) agar sesuai dengan
-- schema_all_modules.sql (MASTER).
--
-- CARA PAKAI
--   Cukup: php artisan migrate
--   (dijalankan oleh migration 2026_12_02_000006_apply_modul_c_schema_v2,
--    setelah ksdas_base.sql, tabel Modul B, dan ksdas_naskah_dependents.sql).
--   Manual lewat psql/pgAdmin juga bisa dengan urutan yang sama.
--   Aman dijalankan berulang kali.
--   Butuh PostgreSQL 15 atau lebih baru (UNIQUE NULLS NOT DISTINCT).
--   Jangan mengedit file ini setelah di-merge; ubah skema lewat migration baru.
--
-- KENAPA ALTER, BUKAN CREATE TABLE?
--   Master sudah membuat tabel-tabel di bawah dengan CREATE TABLE IF NOT EXISTS.
--   Bila tabelnya ditulis ulang di sini, PostgreSQL akan melewatinya tanpa
--   error sehingga kolom baru tidak pernah ada. ALTER ... IF NOT EXISTS
--   menjamin kolom tambahan benar-benar masuk.
--
-- PEMETAAN VERSI 1 -> VERSI 2
--   prodi (prodi_id VARCHAR)        -> prodi (id UUID) + kolom kode, jenjang, is_active
--   pengguna                        -> users
--   mitra (mitra_id UUID)           -> mitra Modul B (id BIGINT); skala = asal_mitra
--   naskah (naskah_id UUID)         -> naskah Modul B (id BIGINT); induk = induk_id
--
-- PENYELARASAN DENGAN MODUL B (09/12/2026)
--   mitra & naskah memakai rancangan Modul B. Kolom Modul C yang sudah punya padanan
--   di Modul B tidak ditambahkan lagi:
--     mitra.skala_wilayah    -> mitra.asal_mitra   ('Internasional' | 'Nasional' | 'Lokal/Wilayah')
--     mitra.kategori_mitra   -> mitra.bidang_mitra
--     mitra.nama_normalisasi -> lower(btrim(mitra.nama))  (indeks unik Modul B)
--     naskah.parent_id       -> naskah.induk_id
--   Pemetaannya ada di app/Services/ModulC/NaskahModulB.php.
--   naskah_prodi                    -> naskah_prodi + peran_prodi, jumlah_partisipan
--   kegiatan_hasil                  -> benefits (+ tanggal_manfaat) + evidence_files
--   ami_capaian (1 baris, 6 kolom)  -> ami_results (1 baris per indikator) + ami_indicators
--   ami_capaian.tahun_ts INT        -> academic_years
--   ami_capaian.status_ami          -> view v_ami_status
--   log_ekspor_laporan              -> export_logs
--
-- KEPEMILIKAN
--   Bagian 1 mengubah tabel milik Modul A/B  -> PERLU PERSETUJUAN kelompok pemilik.
--   Bagian 2 mengubah tabel milik Modul C.
--   Tabel Modul C di master yang tidak diubah: ami_result_documents,
--   document_year_carryovers, accreditation_reports.
-- ==========================================================

CREATE EXTENSION IF NOT EXISTS "pgcrypto";


-- ==========================================================
-- BAGIAN 1. USULAN PERUBAHAN TABEL BERSAMA (milik Modul A / B)
-- Kolom baru dibuat nullable atau berdefault supaya data lama tetap valid.
-- Kewajiban mengisi kolom baru ditegakkan oleh validasi aplikasi.
-- ==========================================================

-- 1.1 PRODI (Modul A) -------------------------------------------------
-- Filter Analisis dan laporan Dikti butuh kode singkat dan jenjang.
ALTER TABLE prodi
    ADD COLUMN IF NOT EXISTS kode      VARCHAR(20) UNIQUE,                 -- contoh: S1-IF, D3-TI
    ADD COLUMN IF NOT EXISTS jenjang   VARCHAR(10)
        CONSTRAINT chk_prodi_jenjang CHECK (jenjang IN ('D3', 'D4', 'S1')),
    ADD COLUMN IF NOT EXISTS is_active BOOLEAN NOT NULL DEFAULT TRUE;

-- 1.2 MITRA (Modul B) -------------------------------------------------
-- Tidak ada kolom tambahan: skala (IND 1-3), kategori, dan nama normal memakai
-- kolom Modul B (lihat PENYELARASAN di atas). Lokasi mitra: 2026_12_02_000004_add_provinsi_to_mitra.

-- 1.3 NASKAH (Modul B) ------------------------------------------------
-- Induk naskah (IND-6) memakai naskah.induk_id milik Modul B.
-- Dua kolom di bawah belum punya padanan di Modul B (fase 2: diisi lewat formulir Modul B):
-- is_pembelajaran_luar_kampus : TIDAK DIPAKAI LAGI. Sejak 14/12 Indikator 4 (mitra MBKM) memakai
--                               naskah.is_magang milik Modul B (keputusan PM; migrasi 2026_12_14_000001).
-- is_tanpa_batas_waktu        : membedakan "tanpa batas" dari "tanggal belum diisi"
--                               saat tgl_berakhir NULL.
ALTER TABLE naskah
    ADD COLUMN IF NOT EXISTS is_pembelajaran_luar_kampus BOOLEAN NOT NULL DEFAULT FALSE,
    ADD COLUMN IF NOT EXISTS is_tanpa_batas_waktu        BOOLEAN NOT NULL DEFAULT FALSE;

CREATE INDEX IF NOT EXISTS idx_naskah_tgl_mulai    ON naskah (tgl_mulai);     -- hitung TS & tren
CREATE INDEX IF NOT EXISTS idx_naskah_tgl_berakhir ON naskah (tgl_berakhir);  -- carry-over

-- 1.4 NASKAH_TRIDHARMA (Modul B) --------------------------------------
-- Tidak diubah: primary key Modul B sudah (naskah_id, tridharma).

-- 1.5 NASKAH_PRODI (Modul B) ------------------------------------------
-- Detail keterlibatan prodi untuk US-2.12.
ALTER TABLE naskah_prodi
    ADD COLUMN IF NOT EXISTS peran_prodi       VARCHAR(50) NOT NULL DEFAULT 'PELAKSANA_UTAMA',
    ADD COLUMN IF NOT EXISTS jumlah_partisipan INT
        CONSTRAINT chk_naskah_prodi_partisipan CHECK (jumlah_partisipan IS NULL OR jumlah_partisipan >= 0);

CREATE INDEX IF NOT EXISTS idx_naskah_prodi_prodi ON naskah_prodi (prodi_id);

-- 1.6 BENEFITS (Modul B & C) ------------------------------------------
-- Pengganti kegiatan_hasil (US-2.15). Satu entri di panel "Manfaat & bukti
-- pendukung" = satu baris benefits. kegiatan_id boleh NULL, jadi entri tidak
-- wajib membuat baris di tabel kegiatan (yang mewajibkan judul).
ALTER TABLE benefits
    ADD COLUMN IF NOT EXISTS tanggal_manfaat DATE,                         -- wajib diisi lewat aplikasi
    ADD COLUMN IF NOT EXISTS updated_by UUID REFERENCES users (id) ON DELETE SET NULL,
    ADD COLUMN IF NOT EXISTS updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP;

DO $$
BEGIN
    IF NOT EXISTS (SELECT 1 FROM pg_constraint WHERE conname = 'chk_benefits_type') THEN
        ALTER TABLE benefits
            ADD CONSTRAINT chk_benefits_type CHECK (benefit_type IN
                ('MAGANG', 'FASILITAS', 'KUNJUNGAN', 'KULIAH_TAMU', 'RISET', 'BEASISWA', 'LAINNYA'));
    END IF;
END $$;

CREATE INDEX IF NOT EXISTS idx_benefits_naskah   ON benefits (naskah_id);
CREATE INDEX IF NOT EXISTS idx_benefits_kegiatan ON benefits (kegiatan_id);

-- 1.7 EVIDENCE_FILES (Modul B & C) ------------------------------------
-- Menyimpan link bukti dan file PDF laporan tindak lanjut (US-2.15).
--   Link bukti    : is_tautan = TRUE,  file_url = alamat link
--   PDF terunggah : is_tautan = FALSE, file_url = path di storage
ALTER TABLE evidence_files
    ADD COLUMN IF NOT EXISTS jenis_bukti VARCHAR(30) NOT NULL DEFAULT 'BUKTI_PENDUKUNG'
        CONSTRAINT chk_evidence_jenis CHECK (jenis_bukti IN ('BUKTI_PENDUKUNG', 'LAPORAN_TINDAK_LANJUT')),
    ADD COLUMN IF NOT EXISTS is_tautan   BOOLEAN NOT NULL DEFAULT FALSE,
    ADD COLUMN IF NOT EXISTS ukuran      BIGINT
        CONSTRAINT chk_evidence_ukuran CHECK (ukuran IS NULL OR ukuran >= 0);  -- byte

CREATE INDEX IF NOT EXISTS idx_evidence_benefit  ON evidence_files (benefit_id);
CREATE INDEX IF NOT EXISTS idx_evidence_kegiatan ON evidence_files (kegiatan_id);


-- ==========================================================
-- BAGIAN 2. TABEL MODUL C (sudah ada di master bagian 8)
-- ==========================================================

-- 2.1 AMI_INDICATORS --------------------------------------------------
-- Target tiap indikator disimpan di tabel, bukan ditulis di kode.
ALTER TABLE ami_indicators
    ADD COLUMN IF NOT EXISTS target_value    NUMERIC(12,2),
    ADD COLUMN IF NOT EXISTS target_operator VARCHAR(2) NOT NULL DEFAULT '>='
        CONSTRAINT chk_ami_target_operator CHECK (target_operator IN ('>=', '<='));

INSERT INTO ami_indicators (code, name, description, formula_note, unit, target_value, target_operator, sort_order) VALUES
    ('IND-1', 'Kerja sama internasional',
        'Jumlah kerja sama dengan mitra berskala internasional pada TS.',
        'COUNT naskah, mitra.asal_mitra = Internasional', 'jumlah', 2, '>=', 1),
    ('IND-2', 'Kerja sama nasional',
        'Jumlah kerja sama dengan mitra berskala nasional pada TS.',
        'COUNT naskah, mitra.asal_mitra = Nasional', 'jumlah', 6, '>=', 2),
    ('IND-3', 'Kerja sama wilayah/lokal',
        'Jumlah kerja sama dengan mitra berskala lokal pada TS.',
        'COUNT naskah, mitra.asal_mitra = Lokal/Wilayah', 'jumlah', 2, '>=', 3),
    ('IND-4', 'Persentase mitra MBKM',
        'Persentase mitra yang terlibat pembelajaran di luar kampus.',
        'mitra unik (nama dinormalisasi) dengan naskah.is_magang (magang = MBKM) / seluruh mitra unik x 100', 'persen', 17, '>=', 4),
    ('IND-5', 'Tren kerja sama aktif',
        'Pertumbuhan jumlah kerja sama aktif dibanding TS sebelumnya.',
        '(jumlah TS - jumlah TS-1) / jumlah TS-1 x 100', 'persen', 0, '>=', 5),
    ('IND-6', 'Persentase MoU ditindaklanjuti',
        'Persentase MoU yang memiliki turunan PKS/IA.',
        'MoU yang menjadi naskah.induk_id dari PKS/IA / seluruh MoU x 100', 'persen', 45, '>=', 6)
ON CONFLICT (code) DO UPDATE SET
    name            = EXCLUDED.name,
    description     = EXCLUDED.description,
    formula_note    = EXCLUDED.formula_note,
    unit            = EXCLUDED.unit,
    target_value    = EXCLUDED.target_value,
    target_operator = EXCLUDED.target_operator,
    sort_order      = EXCLUDED.sort_order;

-- 2.2 AMI_RESULTS -----------------------------------------------------
-- Versi 1 bisa menyimpan capaian tingkat INSTITUSI (prodi kosong).
-- Di master prodi_id wajib, jadi dilonggarkan dan diberi lingkup_data.
ALTER TABLE ami_results ALTER COLUMN prodi_id DROP NOT NULL;

ALTER TABLE ami_results
    ADD COLUMN IF NOT EXISTS lingkup_data VARCHAR(20) NOT NULL DEFAULT 'PRODI'
        CONSTRAINT chk_ami_lingkup CHECK (lingkup_data IN ('PRODI', 'INSTITUSI')),
    ADD COLUMN IF NOT EXISTS is_tercapai  BOOLEAN NOT NULL DEFAULT FALSE;

DO $$
BEGIN
    IF NOT EXISTS (SELECT 1 FROM pg_constraint WHERE conname = 'chk_ami_lingkup_prodi') THEN
        ALTER TABLE ami_results
            ADD CONSTRAINT chk_ami_lingkup_prodi CHECK (
                (lingkup_data = 'INSTITUSI' AND prodi_id IS NULL) OR
                (lingkup_data = 'PRODI'     AND prodi_id IS NOT NULL));
    END IF;

    -- UNIQUE bawaan master tidak mencegah dua baris INSTITUSI (prodi NULL)
    -- untuk tahun dan indikator yang sama. Diganti dengan NULLS NOT DISTINCT.
    ALTER TABLE ami_results DROP CONSTRAINT IF EXISTS ami_results_prodi_id_academic_year_id_indicator_id_key;
    IF NOT EXISTS (SELECT 1 FROM pg_constraint WHERE conname = 'uq_ami_results_lingkup') THEN
        ALTER TABLE ami_results
            ADD CONSTRAINT uq_ami_results_lingkup
            UNIQUE NULLS NOT DISTINCT (lingkup_data, prodi_id, academic_year_id, indicator_id);
    END IF;
END $$;

CREATE INDEX IF NOT EXISTS idx_ami_results_prodi_tahun ON ami_results (prodi_id, academic_year_id);

-- 2.3 EXPORT_LOGS (US-2.13, US-2.14) ----------------------------------
DO $$
BEGIN
    IF NOT EXISTS (SELECT 1 FROM pg_constraint WHERE conname = 'chk_export_type') THEN
        ALTER TABLE export_logs
            ADD CONSTRAINT chk_export_type CHECK (export_type IN
                ('EXCEL_NASKAH', 'EXCEL_AMI', 'LAPORAN_DIKTI'));
    END IF;
END $$;

CREATE INDEX IF NOT EXISTS idx_export_logs_user ON export_logs (user_id);


-- ==========================================================
-- BAGIAN 3. VIEW MODUL C
-- ==========================================================

-- 3.1 Tren AMI: versi master memakai JOIN prodi sehingga baris INSTITUSI hilang.
DROP VIEW IF EXISTS v_ami_trend;
CREATE VIEW v_ami_trend AS
SELECT
    r.lingkup_data,
    r.prodi_id,
    COALESCE(p.name, 'Institusi') AS prodi_name,
    i.code                        AS indicator_code,
    i.name                        AS indicator_name,
    ay.name                       AS academic_year,
    r.value,
    i.target_operator,
    i.target_value,
    r.is_tercapai
FROM ami_results r
LEFT JOIN prodi p        ON p.id  = r.prodi_id
JOIN ami_indicators i    ON i.id  = r.indicator_id
JOIN academic_years ay   ON ay.id = r.academic_year_id
ORDER BY r.lingkup_data, r.prodi_id, i.sort_order, ay.start_date;

-- 3.2 Status AMI per prodi/institusi per TS (pengganti ami_capaian.status_ami).
--     TERCAPAI bila keenam indikator tercapai.
CREATE OR REPLACE VIEW v_ami_status AS
SELECT
    r.lingkup_data,
    r.prodi_id,
    r.academic_year_id,
    COUNT(*)                               AS jumlah_indikator,
    COUNT(*) FILTER (WHERE r.is_tercapai)  AS jumlah_tercapai,
    CASE
        WHEN COUNT(*) = (SELECT COUNT(*) FROM ami_indicators) AND BOOL_AND(r.is_tercapai)
        THEN 'TERCAPAI' ELSE 'BELUM_TERCAPAI'
    END                                    AS status_ami,
    MAX(r.calculated_at)                   AS waktu_kalkulasi
FROM ami_results r
GROUP BY r.lingkup_data, r.prodi_id, r.academic_year_id;
