-- ==========================================================
-- SKEMA DATABASE MODUL C (Kelompok 2) - VERSI LENGKAP
-- Dasbor Analitik, SPMI/AMI & Laporan
--
-- Bentuk AKHIR semua tabel yang dipakai Modul C setelah menyesuaikan
-- schema_all_modules.sql (MASTER) + schema_modul_c_v2.sql + kolom komentar S4-03.
-- Pengganti dokumen schema_modul_c.sql versi 1.
--
-- !! FILE INI UNTUK DIBACA / DIBANDINGKAN, BUKAN UNTUK DIJALANKAN !!
--   Database dibuat lewat:  php artisan migrate
--   (migration 2026_12_02_000001 = master, 2026_12_02_000002 = Modul C v2,
--    2026_12_02_000003 = status komentar S4-03, 2026_12_02_000004 = provinsi mitra S4-05,
--    2026_12_04_000001 = target IND-5 > 0%, 2026_12_06_000001 = sumber hasil AMI S5-02,
--    2026_12_08_000001 = tindak lanjut komentar, 2026_12_09_000001 = comment_id notifikasi).
--   Menjalankan file ini di atas master akan dilewati diam-diam karena
--   memakai CREATE TABLE IF NOT EXISTS. Di database KOSONG file ini bisa
--   dijalankan sendiri dan menghasilkan struktur yang sama.
--
-- Label pada setiap kolom:
--   [v2]     kolom/aturan tambahan Modul C (belum ada di master)
--   [S4-03]  kolom komentar ketidaksesuaian (migration 2026_12_02_000003)
--   [S4-05]  lokasi mitra untuk peta dasbor (migration 2026_12_02_000004)
--   [S5-02]  asal angka capaian AMI (migration 2026_12_06_000001)
--   [TL]     tindak lanjut komentar: dibaca/ditindaklanjuti admin (migration 2026_12_08_000001
--            dan 2026_12_09_000001)
--   [N3]     nilai indikator boleh kosong (migration 2026_12_13_000001)
--   tanpa label = sama persis dengan master
--
-- PEMETAAN VERSI 1 -> VERSI LENGKAP
--   prodi (prodi_id VARCHAR)        -> prodi (id UUID), kode singkat di kolom kode
--   pengguna                        -> users (+ roles)
--   mitra (mitra_id UUID)           -> mitra (mitra_id BIGINT)
--   naskah (naskah_id UUID)         -> naskah (naskah_id BIGINT)
--   naskah.is_tridharma/pendidikan/ -> naskah_tridharma (bisa lebih dari satu)
--     penelitian/pkm
--   naskah.status_aktif             -> dihitung dari tgl_mulai/tgl_berakhir
--   naskah.status_kelengkapan       -> naskah.status_validasi
--   naskah.file_pdf_url             -> berkas (milik Modul B, tidak dimuat di sini)
--   naskah_prodi                    -> naskah_prodi (PK gabungan, tanpa kolom id)
--   kegiatan_hasil                  -> benefits + evidence_files
--   komentar_naskah                 -> comments
--   ami_capaian (1 baris, 6 kolom)  -> ami_indicators + ami_results (1 baris/indikator)
--   ami_capaian.tahun_ts            -> academic_years
--   ami_capaian.status_ami          -> view v_ami_status
--   log_ekspor_laporan              -> export_logs
--
-- KEPEMILIKAN TABEL
--   Modul A : faculties, prodi, roles, users, academic_years
--   Modul B : mitra, naskah, naskah_tridharma, naskah_prodi, kegiatan
--   Modul B & C : benefits, evidence_files, comments
--   Modul C : ami_indicators, ami_results, ami_result_documents,
--             document_year_carryovers, export_logs, accreditation_reports
--
-- Butuh PostgreSQL 15+ (UNIQUE NULLS NOT DISTINCT).
-- ==========================================================

CREATE EXTENSION IF NOT EXISTS "pgcrypto";

DO $$
BEGIN
    IF NOT EXISTS (SELECT 1 FROM pg_type WHERE typname = 'tridharma_enum') THEN
        CREATE TYPE tridharma_enum AS ENUM ('pendidikan', 'penelitian', 'pengabdian');
    END IF;
    IF NOT EXISTS (SELECT 1 FROM pg_type WHERE typname = 'tipe_kegiatan_enum') THEN
        CREATE TYPE tipe_kegiatan_enum AS ENUM ('kegiatan', 'kunjungan');
    END IF;
END $$;


-- ==========================================================
-- BAGIAN 1. MASTER DATA & PENGGUNA (milik Modul A)
-- ==========================================================

-- 1. FACULTIES
CREATE TABLE IF NOT EXISTS faculties (
    id   UUID         PRIMARY KEY DEFAULT gen_random_uuid(),
    name VARCHAR(100) NOT NULL UNIQUE
);

-- 2. PRODI
CREATE TABLE IF NOT EXISTS prodi (
    id         UUID         PRIMARY KEY DEFAULT gen_random_uuid(),
    faculty_id UUID         NULL REFERENCES faculties(id) ON DELETE CASCADE,
    name       VARCHAR(100) NOT NULL,                       -- contoh: S1 Informatika
    kode       VARCHAR(20)  NULL UNIQUE,                    -- [v2] contoh: S1-IF, D3-TI
    jenjang    VARCHAR(10)  NULL,                           -- [v2] D3/D4/S1
    is_active  BOOLEAN      NOT NULL DEFAULT TRUE,          -- [v2]
    CONSTRAINT chk_prodi_jenjang CHECK (jenjang IN ('D3','D4','S1'))
);

-- 3. ROLES
CREATE TABLE IF NOT EXISTS roles (
    id   SERIAL      PRIMARY KEY,
    name VARCHAR(50) NOT NULL UNIQUE                         -- admin/wr/dekan/kaprodi/dosen
);

-- 4. USERS (pengganti "pengguna")
CREATE TABLE IF NOT EXISTS users (
    id            UUID         PRIMARY KEY DEFAULT gen_random_uuid(),
    email         VARCHAR(100) NOT NULL UNIQUE,
    password_hash VARCHAR(255) NOT NULL,
    role_id       INT          NULL REFERENCES roles(id),
    faculty_id    UUID         NULL REFERENCES faculties(id) ON DELETE SET NULL,
    prodi_id      UUID         NULL REFERENCES prodi(id) ON DELETE SET NULL,
    is_active     BOOLEAN      DEFAULT FALSE,
    created_at    TIMESTAMP    DEFAULT CURRENT_TIMESTAMP
);

-- 5. ACADEMIC_YEARS (pengganti tahun_ts)
CREATE TABLE IF NOT EXISTS academic_years (
    id         SERIAL      PRIMARY KEY,
    name       VARCHAR(20) NOT NULL UNIQUE,                  -- contoh: 2025/2026
    start_date DATE        NOT NULL,
    end_date   DATE        NOT NULL,
    is_current BOOLEAN     DEFAULT FALSE,   -- tidak dibaca lagi; tahun berjalan dari tanggal (N16)
    CHECK (end_date > start_date)
);

-- 6. NOTIFICATIONS (milik Modul A; Modul C menulis notifikasi komentar ketidaksesuaian)
CREATE TABLE IF NOT EXISTS notifications (
    id         UUID         PRIMARY KEY DEFAULT gen_random_uuid(),
    user_id    UUID         REFERENCES users(id) ON DELETE CASCADE,
    title      VARCHAR(100) NOT NULL,
    message    TEXT         NOT NULL,
    type       VARCHAR(50)  NOT NULL,       -- Modul C: KOMENTAR_BARU / KOMENTAR_DIBACA / KOMENTAR_DITINDAKLANJUTI
    is_read    BOOLEAN      DEFAULT FALSE,
    created_at TIMESTAMP    DEFAULT CURRENT_TIMESTAMP,
    comment_id UUID         NULL            -- [TL] komentar yang dirujuk (migration 2026_12_09_000001, sama dengan Modul A)
);
CREATE INDEX IF NOT EXISTS notifications_comment_id_index ON notifications(comment_id);   -- [TL]


-- ==========================================================
-- BAGIAN 2. MITRA & NASKAH (milik Modul B)
-- ==========================================================

-- 6a. PROVINSI (referensi lokasi mitra untuk peta pin dasbor)   [S4-05]
--     38 provinsi (kode Kemendagri) + koordinat perkiraan ibu kota.
--     Isinya ditambahkan migration 2026_12_02_000004.
CREATE TABLE IF NOT EXISTS provinsi (
    kode      VARCHAR(2)   PRIMARY KEY,
    nama      VARCHAR(100) NOT NULL UNIQUE,
    ibu_kota  VARCHAR(100) NOT NULL,
    latitude  NUMERIC(9,6) NOT NULL,
    longitude NUMERIC(9,6) NOT NULL
);

-- 6. MITRA
CREATE TABLE IF NOT EXISTS mitra (
    mitra_id         BIGINT       GENERATED ALWAYS AS IDENTITY PRIMARY KEY,
    nama             VARCHAR(255) NOT NULL,
    alamat           TEXT         NULL,
    bidang           VARCHAR(100) NULL,
    negara           VARCHAR(100) NULL,                      -- mitra luar negeri: pin per negara
    aktif            BOOLEAN      DEFAULT TRUE,
    skala_wilayah    VARCHAR(20)  NULL,                      -- [v2] Indikator 1-3
    kategori_mitra   VARCHAR(30)  NULL,                      -- [v2] "bidang" pada grafik dasbor
    nama_normalisasi VARCHAR(255) NULL,                      -- [v2] anti-duplikat Indikator 4
    provinsi_kode    VARCHAR(2)   NULL REFERENCES provinsi(kode) ON DELETE SET NULL,   -- [S4-05] pin per provinsi
    CONSTRAINT chk_mitra_skala CHECK (skala_wilayah IN ('INTERNASIONAL','NASIONAL','LOKAL')),
    CONSTRAINT chk_mitra_kategori CHECK (kategori_mitra IN
        ('PENDIDIKAN','INDUSTRI','PEMERINTAH','ORGANISASI','LEMBAGA','YAYASAN','UMKM'))
);
CREATE INDEX IF NOT EXISTS idx_mitra_skala_wilayah    ON mitra(skala_wilayah);       -- [v2]
CREATE INDEX IF NOT EXISTS idx_mitra_nama_normalisasi ON mitra(nama_normalisasi);    -- [v2]
CREATE INDEX IF NOT EXISTS idx_mitra_provinsi         ON mitra(provinsi_kode);       -- [S4-05]

-- 7. NASKAH
CREATE TABLE IF NOT EXISTS naskah (
    naskah_id                   BIGINT       GENERATED ALWAYS AS IDENTITY PRIMARY KEY,
    jenis                       VARCHAR(50)  NOT NULL,       -- LoI/MoU/MoA/PKS/CA/IA
    nomor                       VARCHAR(150) NULL,
    judul                       TEXT         NOT NULL,
    mitra_id                    BIGINT       NULL REFERENCES mitra(mitra_id) ON DELETE RESTRICT,
    tgl_mulai                   DATE         NOT NULL,
    tgl_berakhir                DATE         NULL,
    keterangan                  VARCHAR(255) NULL,
    is_naskah_induk             BOOLEAN      DEFAULT FALSE,
    status_validasi             VARCHAR(50)  DEFAULT 'menunggu',
    dibuat_oleh                 UUID         NULL REFERENCES users(id) ON DELETE SET NULL,
    waktu_dibuat                TIMESTAMP    DEFAULT CURRENT_TIMESTAMP,
    diubah_oleh                 UUID         NULL REFERENCES users(id) ON DELETE SET NULL,
    waktu_diubah                TIMESTAMP    DEFAULT CURRENT_TIMESTAMP,
    parent_id                   BIGINT       NULL REFERENCES naskah(naskah_id) ON DELETE SET NULL,  -- [v2] Indikator 6
    is_pembelajaran_luar_kampus BOOLEAN      NOT NULL DEFAULT FALSE,  -- [v2] Indikator 4 (MBKM)
    is_tanpa_batas_waktu        BOOLEAN      NOT NULL DEFAULT FALSE,  -- [v2] beda dari tgl_berakhir kosong
    CONSTRAINT chk_naskah_jenis  CHECK (jenis IN ('LoI','MoU','MoA','PKS','CA','IA')),       -- [v2]
    CONSTRAINT chk_naskah_parent CHECK (parent_id IS NULL OR parent_id <> naskah_id)         -- [v2]
);
CREATE INDEX IF NOT EXISTS idx_naskah_parent_id    ON naskah(parent_id);      -- [v2] Indikator 6
CREATE INDEX IF NOT EXISTS idx_naskah_mitra_id     ON naskah(mitra_id);       -- [v2]
CREATE INDEX IF NOT EXISTS idx_naskah_tgl_mulai    ON naskah(tgl_mulai);      -- [v2] hitung TS & tren
CREATE INDEX IF NOT EXISTS idx_naskah_tgl_berakhir ON naskah(tgl_berakhir);   -- [v2] carry-over

-- 8. NASKAH_TRIDHARMA
CREATE TABLE IF NOT EXISTS naskah_tridharma (
    naskah_id BIGINT         NOT NULL REFERENCES naskah(naskah_id) ON DELETE CASCADE,
    tridharma tridharma_enum NOT NULL,
    PRIMARY KEY (naskah_id, tridharma)               -- [v2] master: PK naskah_id saja (1 tridharma/naskah)
);

-- 9. NASKAH_PRODI (many-to-many, US-2.12)
CREATE TABLE IF NOT EXISTS naskah_prodi (
    naskah_id         BIGINT      NOT NULL REFERENCES naskah(naskah_id) ON DELETE CASCADE,
    prodi_id          UUID        NOT NULL REFERENCES prodi(id) ON DELETE CASCADE,
    peran_prodi       VARCHAR(50) NOT NULL DEFAULT 'PELAKSANA_UTAMA',   -- [v2]
    jumlah_partisipan INT         NULL,                                 -- [v2]
    PRIMARY KEY (naskah_id, prodi_id),
    CONSTRAINT chk_naskah_prodi_partisipan CHECK (jumlah_partisipan IS NULL OR jumlah_partisipan >= 0)
);
CREATE INDEX IF NOT EXISTS idx_naskah_prodi_prodi ON naskah_prodi(prodi_id);   -- [v2]

-- 10. KEGIATAN (dirujuk benefits & evidence_files)
CREATE TABLE IF NOT EXISTS kegiatan (
    id            BIGINT             GENERATED ALWAYS AS IDENTITY PRIMARY KEY,
    naskah_id     BIGINT             NULL REFERENCES naskah(naskah_id) ON DELETE CASCADE,
    prodi_id      UUID               NULL REFERENCES prodi(id) ON DELETE SET NULL,
    tipe          tipe_kegiatan_enum DEFAULT 'kegiatan',
    judul         VARCHAR(200)       NOT NULL,
    uraian        TEXT               NULL,
    tanggal       DATE               NOT NULL,
    pinak_terkait TEXT               NULL,
    aktif         BOOLEAN            DEFAULT TRUE,
    dibuat_oleh   UUID               NULL REFERENCES users(id) ON DELETE SET NULL,
    waktu_dibuat  TIMESTAMP          DEFAULT CURRENT_TIMESTAMP
);


-- ==========================================================
-- BAGIAN 3. MANFAAT, BUKTI & KOMENTAR (Modul B & C)
-- ==========================================================

-- 11. BENEFITS (pengganti kegiatan_hasil, US-2.15)
--     Satu entri panel "Manfaat & bukti pendukung" = satu baris.
CREATE TABLE IF NOT EXISTS benefits (
    id               UUID          PRIMARY KEY DEFAULT gen_random_uuid(),
    naskah_id        BIGINT        NULL REFERENCES naskah(naskah_id) ON DELETE CASCADE,
    prodi_id         UUID          NULL REFERENCES prodi(id) ON DELETE SET NULL,
    kegiatan_id      BIGINT        NULL REFERENCES kegiatan(id) ON DELETE SET NULL,
    benefit_type     VARCHAR(50)   NOT NULL,                 -- v1: jenis_manfaat
    description      TEXT          NOT NULL,                 -- v1: deskripsi_manfaat
    quantity         NUMERIC(12,2) NULL,
    unit             VARCHAR(30)   NULL,
    academic_year_id INT           NULL REFERENCES academic_years(id) ON DELETE SET NULL,
    created_by       UUID          NULL REFERENCES users(id) ON DELETE SET NULL,   -- v1: diinput_oleh
    created_at       TIMESTAMP     DEFAULT CURRENT_TIMESTAMP,
    tanggal_manfaat  DATE          NULL,                     -- [v2] v1: tanggal_kegiatan (wajib via aplikasi)
    updated_by       UUID          NULL REFERENCES users(id) ON DELETE SET NULL,   -- [v2]
    updated_at       TIMESTAMP     DEFAULT CURRENT_TIMESTAMP,                      -- [v2]
    CONSTRAINT chk_benefits_type CHECK (benefit_type IN
        ('MAGANG','FASILITAS','KUNJUNGAN','KULIAH_TAMU','RISET','BEASISWA','LAINNYA'))   -- [v2]
);
CREATE INDEX IF NOT EXISTS idx_benefits_naskah   ON benefits(naskah_id);     -- [v2]
CREATE INDEX IF NOT EXISTS idx_benefits_kegiatan ON benefits(kegiatan_id);   -- [v2]

-- 12. EVIDENCE_FILES (pengganti kegiatan_hasil.bukti_dukung_url)
--     Link bukti   : is_tautan = TRUE,  file_url = alamat http(s)
--     PDF diunggah : is_tautan = FALSE, file_url = path di storage
CREATE TABLE IF NOT EXISTS evidence_files (
    id          UUID         PRIMARY KEY DEFAULT gen_random_uuid(),
    kegiatan_id BIGINT       NULL REFERENCES kegiatan(id) ON DELETE CASCADE,
    benefit_id  UUID         NULL REFERENCES benefits(id) ON DELETE CASCADE,
    file_name   VARCHAR(255) NOT NULL,
    file_url    TEXT         NOT NULL,
    mime_type   VARCHAR(100) NULL,
    uploaded_by UUID         NULL REFERENCES users(id) ON DELETE SET NULL,
    created_at  TIMESTAMP    DEFAULT CURRENT_TIMESTAMP,
    jenis_bukti VARCHAR(30)  NOT NULL DEFAULT 'BUKTI_PENDUKUNG',  -- [v2]
    is_tautan   BOOLEAN      NOT NULL DEFAULT FALSE,              -- [v2]
    ukuran      BIGINT       NULL,                                -- [v2] byte
    CHECK (kegiatan_id IS NOT NULL OR benefit_id IS NOT NULL),
    CONSTRAINT chk_evidence_jenis CHECK (jenis_bukti IN ('BUKTI_PENDUKUNG','LAPORAN_TINDAK_LANJUT')),  -- [v2]
    CONSTRAINT chk_evidence_ukuran CHECK (ukuran IS NULL OR ukuran >= 0)                              -- [v2]
);
CREATE INDEX IF NOT EXISTS idx_evidence_benefit  ON evidence_files(benefit_id);    -- [v2]
CREATE INDEX IF NOT EXISTS idx_evidence_kegiatan ON evidence_files(kegiatan_id);   -- [v2]

-- 13. COMMENTS (pengganti komentar_naskah, US-5.4 / S4-03)
--     Komentar ketidaksesuaian di Detail Naskah.
--     Hanya naskah MoU/PKS/IA. Semua peran selain admin boleh berkomentar
--     (notifikasi ke admin); pemilik boleh ubah/hapus selama belum DITINDAKLANJUTI.
--     Admin tidak menghapus; tombolnya "Tandai dibaca" dan "Ditindaklanjuti"
--     (keduanya memberi notifikasi ke pelapor).
CREATE TABLE IF NOT EXISTS comments (
    id          UUID        PRIMARY KEY DEFAULT gen_random_uuid(),
    user_id     UUID        NULL REFERENCES users(id) ON DELETE CASCADE,
    naskah_id   BIGINT      NULL REFERENCES naskah(naskah_id) ON DELETE CASCADE,
    content     TEXT        NOT NULL,
    created_at  TIMESTAMP   DEFAULT CURRENT_TIMESTAMP,
    updated_at  TIMESTAMP   DEFAULT CURRENT_TIMESTAMP,              -- [S4-03]
    status      VARCHAR(20) NOT NULL DEFAULT 'MENUNGGU',            -- [S4-03][TL] MENUNGGU/DIBACA/DITINDAKLANJUTI
    dibaca_oleh UUID        NULL REFERENCES users(id) ON DELETE SET NULL,   -- [S4-03]
    dibaca_pada TIMESTAMP   NULL,                                   -- [S4-03]
    jenis_ketidaksesuaian VARCHAR(60) NULL,                         -- [TL]
    bagian_naskah         VARCHAR(60) NULL,                         -- [TL]
    ditindaklanjuti_oleh  UUID NULL REFERENCES users(id) ON DELETE SET NULL,   -- [TL]
    ditindaklanjuti_pada  TIMESTAMP NULL,                           -- [TL]
    nilai_seharusnya      VARCHAR(500) NULL,                        -- [H9] menurut pelapor, opsional
    CONSTRAINT chk_comments_status CHECK (status IN ('MENUNGGU','DIBACA','DITINDAKLANJUTI'))   -- [TL]
);
CREATE INDEX IF NOT EXISTS idx_comments_naskah ON comments(naskah_id, created_at);   -- [S4-03]


-- ==========================================================
-- BAGIAN 4. SPMI / AMI & LAPORAN (milik Modul C)
-- ==========================================================

-- 14. AMI_INDICATORS (6 indikator AMI beserta targetnya)
CREATE TABLE IF NOT EXISTS ami_indicators (
    id              SERIAL        PRIMARY KEY,
    code            VARCHAR(20)   NOT NULL UNIQUE,
    name            VARCHAR(200)  NOT NULL,
    description     TEXT          NULL,
    formula_note    TEXT          NULL,
    unit            VARCHAR(30)   DEFAULT 'jumlah',
    sort_order      INT           DEFAULT 0,
    target_value    NUMERIC(12,2) NULL,                      -- [v2]
    target_operator VARCHAR(2)    NOT NULL DEFAULT '>=',     -- [v2]
    CONSTRAINT chk_ami_target_operator CHECK (target_operator IN ('>=','<=','>','<'))   -- [SRS 3.2.16] > dan < untuk IND-5
);

INSERT INTO ami_indicators (code, name, description, formula_note, unit, target_value, target_operator, sort_order) VALUES
    ('IND-1', 'Kerja sama internasional',
        'Jumlah kerja sama dengan mitra berskala internasional pada TS.',
        'COUNT naskah, mitra.skala_wilayah = INTERNASIONAL', 'jumlah', 2, '>=', 1),
    ('IND-2', 'Kerja sama nasional',
        'Jumlah kerja sama dengan mitra berskala nasional pada TS.',
        'COUNT naskah, mitra.skala_wilayah = NASIONAL', 'jumlah', 6, '>=', 2),
    ('IND-3', 'Kerja sama wilayah/lokal',
        'Jumlah kerja sama dengan mitra berskala lokal pada TS.',
        'COUNT naskah, mitra.skala_wilayah = LOKAL', 'jumlah', 2, '>=', 3),
    ('IND-4', 'Persentase mitra MBKM',
        'Persentase mitra yang terlibat pembelajaran di luar kampus.',
        'mitra unik (nama_normalisasi) dengan naskah.is_pembelajaran_luar_kampus / seluruh mitra unik x 100', 'persen', 17, '>=', 4),
    ('IND-5', 'Tren kerja sama aktif',
        'Pertumbuhan jumlah kerja sama aktif dibanding TS sebelumnya.',
        '(jumlah TS - jumlah TS-1) / jumlah TS-1 x 100', 'persen', 0, '>', 5),   -- [SRS 3.2.16] target > 0%
    ('IND-6', 'Persentase MoU ditindaklanjuti',
        'Persentase MoU yang memiliki turunan PKS/IA.',
        'MoU yang menjadi naskah.parent_id dari PKS/IA / seluruh MoU x 100', 'persen', 45, '>=', 6)
ON CONFLICT (code) DO NOTHING;

-- 15. AMI_RESULTS (pengganti ami_capaian; 1 baris per indikator per prodi/institusi per TS)
CREATE TABLE IF NOT EXISTS ami_results (
    id               UUID          PRIMARY KEY DEFAULT gen_random_uuid(),
    prodi_id         UUID          NULL REFERENCES prodi(id) ON DELETE CASCADE,   -- [v2] NULL = institusi
    academic_year_id INT           NOT NULL REFERENCES academic_years(id) ON DELETE RESTRICT,
    indicator_id     INT           NOT NULL REFERENCES ami_indicators(id) ON DELETE RESTRICT,
    value            NUMERIC(12,2) NULL,                     -- [N3] NULL = penyebut 0, tampil "–"
    numerator        NUMERIC(12,2) NULL,                     -- pembilang (Indikator 4-6)
    denominator      NUMERIC(12,2) NULL,                     -- penyebut  (Indikator 4-6)
    calculated_at    TIMESTAMP     DEFAULT CURRENT_TIMESTAMP,
    calculated_by    UUID          NULL REFERENCES users(id) ON DELETE SET NULL,
    lingkup_data     VARCHAR(20)   NOT NULL DEFAULT 'PRODI', -- [v2] PRODI/INSTITUSI
    is_tercapai      BOOLEAN       NOT NULL DEFAULT FALSE,   -- [v2]
    sumber           VARCHAR(20)   NOT NULL DEFAULT 'IMPOR', -- [S5-02] IMPOR (Excel) / KALKULASI (otomatis)
    CONSTRAINT chk_ami_lingkup CHECK (lingkup_data IN ('PRODI','INSTITUSI')),
    CONSTRAINT chk_ami_sumber CHECK (sumber IN ('IMPOR','KALKULASI')),   -- [S5-02]
    CONSTRAINT chk_ami_lingkup_prodi CHECK (
        (lingkup_data = 'INSTITUSI' AND prodi_id IS NULL) OR
        (lingkup_data = 'PRODI'     AND prodi_id IS NOT NULL)),
    CONSTRAINT uq_ami_results_lingkup
        UNIQUE NULLS NOT DISTINCT (lingkup_data, prodi_id, academic_year_id, indicator_id)  -- [v2]
);
CREATE INDEX IF NOT EXISTS idx_ami_results_prodi_tahun ON ami_results(prodi_id, academic_year_id);   -- [v2]

-- 16. AMI_RESULT_DOCUMENTS (naskah yang dihitung pada sebuah hasil AMI)
CREATE TABLE IF NOT EXISTS ami_result_documents (
    result_id UUID   NOT NULL REFERENCES ami_results(id) ON DELETE CASCADE,
    naskah_id BIGINT NOT NULL REFERENCES naskah(naskah_id) ON DELETE CASCADE,
    PRIMARY KEY (result_id, naskah_id)
);

-- 17. DOCUMENT_YEAR_CARRYOVERS (naskah yang terbawa ke TS berikutnya)
CREATE TABLE IF NOT EXISTS document_year_carryovers (
    id               UUID      PRIMARY KEY DEFAULT gen_random_uuid(),
    naskah_id        BIGINT    NOT NULL REFERENCES naskah(naskah_id) ON DELETE CASCADE,
    prodi_id         UUID      NOT NULL REFERENCES prodi(id) ON DELETE CASCADE,
    academic_year_id INT       NOT NULL REFERENCES academic_years(id) ON DELETE RESTRICT,
    source_year_id   INT       NULL REFERENCES academic_years(id) ON DELETE SET NULL,
    is_auto          BOOLEAN   DEFAULT TRUE,
    created_at       TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    UNIQUE (naskah_id, prodi_id, academic_year_id)
);

-- 18. EXPORT_LOGS (pengganti log_ekspor_laporan, US-2.13 & US-2.14)
CREATE TABLE IF NOT EXISTS export_logs (
    id          UUID        PRIMARY KEY DEFAULT gen_random_uuid(),
    user_id     UUID        NULL REFERENCES users(id) ON DELETE SET NULL,
    export_type VARCHAR(50) NOT NULL,
    filters     JSONB       DEFAULT '{}'::jsonb,             -- v1: filter_json
    row_count   INT         DEFAULT 0,                       -- v1: jumlah_baris
    created_at  TIMESTAMP   DEFAULT CURRENT_TIMESTAMP,       -- v1: waktu_ekspor
    CONSTRAINT chk_export_type CHECK (export_type IN ('EXCEL_NASKAH','EXCEL_AMI','LAPORAN_DIKTI'))   -- [v2]
);
CREATE INDEX IF NOT EXISTS idx_export_logs_user ON export_logs(user_id);   -- [v2]

-- 19. ACCREDITATION_REPORTS (laporan akreditasi per prodi per TS)
CREATE TABLE IF NOT EXISTS accreditation_reports (
    id               UUID      PRIMARY KEY DEFAULT gen_random_uuid(),
    prodi_id         UUID      NOT NULL REFERENCES prodi(id) ON DELETE CASCADE,
    academic_year_id INT       NOT NULL REFERENCES academic_years(id) ON DELETE RESTRICT,
    report_data      JSONB     NOT NULL DEFAULT '{}'::jsonb,
    missing_fields   JSONB     DEFAULT '[]'::jsonb,
    is_complete      BOOLEAN   DEFAULT FALSE,
    file_url         TEXT      NULL,
    generated_by     UUID      NULL REFERENCES users(id) ON DELETE SET NULL,
    generated_at     TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);


-- ==========================================================
-- BAGIAN 5. VIEW DASBOR MODUL C
-- ==========================================================

-- 20. Ringkasan dokumen per prodi
CREATE OR REPLACE VIEW v_prodi_document_summary AS
SELECT
    p.id   AS prodi_id,
    p.name AS prodi_name,
    f.id   AS faculty_id,
    f.name AS faculty_name,
    COUNT(np.naskah_id) AS total_documents,
    COUNT(np.naskah_id) FILTER (WHERE n.status_validasi = 'valid') AS active_documents
FROM prodi p
JOIN faculties f ON f.id = p.faculty_id
LEFT JOIN naskah_prodi np ON np.prodi_id = p.id
LEFT JOIN naskah n ON n.naskah_id = np.naskah_id
GROUP BY p.id, p.name, f.id, f.name;

-- 21. Tren AMI per indikator (termasuk baris INSTITUSI)   [v2]
CREATE OR REPLACE VIEW v_ami_trend AS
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
LEFT JOIN prodi p      ON p.id  = r.prodi_id
JOIN ami_indicators i  ON i.id  = r.indicator_id
JOIN academic_years ay ON ay.id = r.academic_year_id
ORDER BY r.lingkup_data, r.prodi_id, i.sort_order, ay.start_date;

-- 22. Status AMI per prodi/institusi per TS (pengganti ami_capaian.status_ami)   [v2]
--     TERCAPAI bila keenam indikator tercapai.
CREATE OR REPLACE VIEW v_ami_status AS
SELECT
    r.lingkup_data,
    r.prodi_id,
    r.academic_year_id,
    COUNT(*)                              AS jumlah_indikator,
    COUNT(*) FILTER (WHERE r.is_tercapai) AS jumlah_tercapai,
    CASE
        WHEN COUNT(*) = (SELECT COUNT(*) FROM ami_indicators) AND BOOL_AND(r.is_tercapai)
        THEN 'TERCAPAI' ELSE 'BELUM_TERCAPAI'
    END                                   AS status_ami,
    MAX(r.calculated_at)                  AS waktu_kalkulasi
FROM ami_results r
GROUP BY r.lingkup_data, r.prodi_id, r.academic_year_id;
