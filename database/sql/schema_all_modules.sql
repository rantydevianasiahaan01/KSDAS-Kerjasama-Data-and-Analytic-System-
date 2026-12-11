-- ARSIP (09/12/2026): file ini TIDAK lagi dijalankan migrasi. mitra/naskah/naskah_tridharma
-- memakai rancangan Modul B; sisanya dipecah ke ksdas_base.sql dan ksdas_naskah_dependents.sql.
-- Disimpan sebagai dokumen ERD S3-03 (lintas 3 kelompok).
-- ==========================================================
-- MASTER SCHEMA: SISTEM KSDAS (MODUL A, B, DAN C)
-- ==========================================================

-- 1. EKSTENSI & ENUM (Tipe Data Khusus)
CREATE EXTENSION IF NOT EXISTS "pgcrypto";

CREATE TYPE status_import_enum AS ENUM ('selesai', 'proses', 'gagal');
CREATE TYPE aksi_import_enum AS ENUM ('tambah', 'update', 'skip');
CREATE TYPE kondisi_import_enum AS ENUM ('valid', 'duplikat', 'error');
CREATE TYPE status_unggah_enum AS ENUM ('sukses', 'gagal');
CREATE TYPE status_validasi_enum AS ENUM ('menunggu', 'valid', 'ditolak');
CREATE TYPE tridharma_enum AS ENUM ('pendidikan', 'penelitian', 'pengabdian');
CREATE TYPE status_publikasi_enum AS ENUM ('draft', 'terbit', 'arsip');
CREATE TYPE tipe_kegiatan_enum AS ENUM ('kegiatan', 'kunjungan');

-- ==========================================================
-- 2. MASTER DATA (Modul A & C)
-- ==========================================================

CREATE TABLE IF NOT EXISTS roles (
    id SERIAL PRIMARY KEY,
    name VARCHAR(50) UNIQUE NOT NULL
);

CREATE TABLE IF NOT EXISTS faculties (
    id UUID PRIMARY KEY DEFAULT gen_random_uuid(),
    name VARCHAR(100) UNIQUE NOT NULL
);

CREATE TABLE IF NOT EXISTS prodi (
    id UUID PRIMARY KEY DEFAULT gen_random_uuid(),
    faculty_id UUID REFERENCES faculties(id) ON DELETE CASCADE,
    name VARCHAR(100) NOT NULL
);

CREATE TABLE IF NOT EXISTS academic_years (
    id SERIAL PRIMARY KEY,
    name VARCHAR(20) UNIQUE NOT NULL,
    start_date DATE NOT NULL,
    end_date DATE NOT NULL,
    is_current BOOLEAN DEFAULT FALSE,
    CHECK (end_date > start_date)
);

-- ==========================================================
-- 3. MODUL A: USERS & AUTH
-- ==========================================================

CREATE TABLE IF NOT EXISTS users (
    id UUID PRIMARY KEY DEFAULT gen_random_uuid(),
    email VARCHAR(100) UNIQUE NOT NULL,
    password_hash VARCHAR(255) NOT NULL,
    role_id INT REFERENCES roles(id),
    faculty_id UUID REFERENCES faculties(id) ON DELETE SET NULL,
    prodi_id UUID REFERENCES prodi(id) ON DELETE SET NULL,
    is_active BOOLEAN DEFAULT FALSE,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

CREATE TABLE IF NOT EXISTS refresh_tokens (
    id UUID PRIMARY KEY DEFAULT gen_random_uuid(),
    user_id UUID REFERENCES users(id) ON DELETE CASCADE,
    token TEXT NOT NULL,
    expires_at TIMESTAMP NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- ==========================================================
-- 4. MODUL B: MITRA & NASKAH
-- ==========================================================

CREATE TABLE IF NOT EXISTS mitra (
    mitra_id BIGINT GENERATED ALWAYS AS IDENTITY PRIMARY KEY,
    nama VARCHAR(255) NOT NULL,
    alamat TEXT,
    bidang VARCHAR(100),
    negara VARCHAR(100),
    aktif BOOLEAN DEFAULT TRUE
);

CREATE TABLE IF NOT EXISTS naskah (
    naskah_id BIGINT GENERATED ALWAYS AS IDENTITY PRIMARY KEY,
    jenis VARCHAR(50) NOT NULL, -- LoI, MoU, MoA, PKS, CA, IA
    nomor VARCHAR(150),
    judul TEXT NOT NULL,
    mitra_id BIGINT REFERENCES mitra(mitra_id) ON DELETE RESTRICT,
    tgl_mulai DATE NOT NULL,
    tgl_berakhir DATE,
    keterangan VARCHAR(255),
    is_naskah_induk BOOLEAN DEFAULT FALSE,
    status_validasi VARCHAR(50) DEFAULT 'menunggu',
    dibuat_oleh UUID REFERENCES users(id) ON DELETE SET NULL,
    waktu_dibuat TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    diubah_oleh UUID REFERENCES users(id) ON DELETE SET NULL,
    waktu_diubah TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

CREATE TABLE IF NOT EXISTS naskah_tridharma (
    naskah_id BIGINT PRIMARY KEY REFERENCES naskah(naskah_id) ON DELETE CASCADE,
    tridharma tridharma_enum NOT NULL
);

CREATE TABLE IF NOT EXISTS naskah_fakultas (
    naskah_id BIGINT REFERENCES naskah(naskah_id) ON DELETE CASCADE,
    fakultas_id UUID REFERENCES faculties(id) ON DELETE CASCADE,
    PRIMARY KEY (naskah_id, fakultas_id)
);

CREATE TABLE IF NOT EXISTS naskah_prodi (
    naskah_id BIGINT REFERENCES naskah(naskah_id) ON DELETE CASCADE,
    prodi_id UUID REFERENCES prodi(id) ON DELETE CASCADE,
    PRIMARY KEY (naskah_id, prodi_id)
);

-- ==========================================================
-- 5. MODUL A: NOTIFIKASI, AUDIT & ORGANISASI
-- ==========================================================

CREATE TABLE IF NOT EXISTS audit_logs (
    id UUID PRIMARY KEY DEFAULT gen_random_uuid(),
    user_id UUID REFERENCES users(id) ON DELETE SET NULL,
    action VARCHAR(255) NOT NULL,
    entity_name VARCHAR(100),
    entity_id VARCHAR(100),
    ip_address VARCHAR(45),
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

CREATE TABLE IF NOT EXISTS notifications (
    id UUID PRIMARY KEY DEFAULT gen_random_uuid(),
    user_id UUID REFERENCES users(id) ON DELETE CASCADE,
    title VARCHAR(100) NOT NULL,
    message TEXT NOT NULL,
    type VARCHAR(50) NOT NULL,
    is_read BOOLEAN DEFAULT FALSE,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

CREATE TABLE IF NOT EXISTS comments (
    id UUID PRIMARY KEY DEFAULT gen_random_uuid(),
    user_id UUID REFERENCES users(id) ON DELETE CASCADE,
    naskah_id BIGINT REFERENCES naskah(naskah_id) ON DELETE CASCADE,
    content TEXT NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

CREATE TABLE IF NOT EXISTS org_structures (
    id UUID PRIMARY KEY DEFAULT gen_random_uuid(),
    title VARCHAR(100) NOT NULL,
    image_url TEXT NOT NULL,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

CREATE TABLE IF NOT EXISTS signatories (
    id UUID PRIMARY KEY DEFAULT gen_random_uuid(),
    name VARCHAR(100) NOT NULL,
    position VARCHAR(100) NOT NULL,
    period_start DATE,
    period_end DATE,
    is_active BOOLEAN DEFAULT TRUE
);

-- ==========================================================
-- 6. MODUL B: INGEST, FILE & VALIDASI
-- ==========================================================

CREATE TABLE IF NOT EXISTS unggah_batch (
    id BIGINT GENERATED ALWAYS AS IDENTITY PRIMARY KEY,
    pengguna_id UUID REFERENCES users(id) ON DELETE SET NULL,
    waktu TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    jumlah_berkas INT DEFAULT 0,
    jumlah_berhasil INT DEFAULT 0,
    jumlah_gagal INT DEFAULT 0
);

CREATE TABLE IF NOT EXISTS berkas (
    id BIGINT GENERATED ALWAYS AS IDENTITY PRIMARY KEY,
    naskah_id BIGINT REFERENCES naskah(naskah_id) ON DELETE CASCADE,
    nama_file VARCHAR(255) NOT NULL,
    jenis_mime VARCHAR(100),
    ukuran BIGINT,
    path_terenkripsi VARCHAR(500),
    hash CHAR(64),
    status_unggah status_unggah_enum DEFAULT 'sukses',
    status_validasi status_validasi_enum DEFAULT 'menunggu'
);

CREATE TABLE IF NOT EXISTS import_batch (
    id BIGINT GENERATED ALWAYS AS IDENTITY PRIMARY KEY,
    pengguna_id UUID REFERENCES users(id) ON DELETE SET NULL,
    nama_file VARCHAR(255),
    waktu TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    jumlah_baris INT DEFAULT 0,
    jumlah_berhasil INT DEFAULT 0,
    jumlah_duplikat INT DEFAULT 0,
    status status_import_enum DEFAULT 'proses'
);

CREATE TABLE IF NOT EXISTS import_baris (
    id BIGINT GENERATED ALWAYS AS IDENTITY PRIMARY KEY,
    import_batch_id BIGINT REFERENCES import_batch(id) ON DELETE CASCADE,
    nomor_baris INT,
    data_json JSONB,
    naskah_id BIGINT REFERENCES naskah(naskah_id) ON DELETE SET NULL,
    duplikat_naskah_id BIGINT REFERENCES naskah(naskah_id) ON DELETE SET NULL,
    mitra_id BIGINT REFERENCES mitra(mitra_id) ON DELETE SET NULL,
    aksi aksi_import_enum DEFAULT 'tambah',
    kondisi kondisi_import_enum DEFAULT 'valid'
);

CREATE TABLE IF NOT EXISTS masalah_import (
    id BIGINT GENERATED ALWAYS AS IDENTITY PRIMARY KEY,
    import_baris_id BIGINT REFERENCES import_baris(id) ON DELETE CASCADE,
    kolom VARCHAR(255),
    jenis VARCHAR(100),
    nilai TEXT,
    sudah_diperbaiki BOOLEAN DEFAULT FALSE
);

CREATE TABLE IF NOT EXISTS riwayat_validasi (
    id BIGINT GENERATED ALWAYS AS IDENTITY PRIMARY KEY,
    naskah_id BIGINT REFERENCES naskah(naskah_id) ON DELETE CASCADE,
    berkas_id BIGINT REFERENCES berkas(id) ON DELETE CASCADE,
    status_dari status_validasi_enum,
    status_ke status_validasi_enum,
    pengguna_id UUID REFERENCES users(id) ON DELETE SET NULL,
    waktu TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    catatan TEXT
);

CREATE TABLE IF NOT EXISTS pusat_ekstraksi (
    id BIGINT GENERATED ALWAYS AS IDENTITY PRIMARY KEY,
    berkas_id BIGINT REFERENCES berkas(id) ON DELETE CASCADE,
    field VARCHAR(100),
    nilai_hasil TEXT,
    nilai_akhir TEXT,
    ditinjau BOOLEAN DEFAULT FALSE
);

-- ==========================================================
-- 7. MODUL B & C: KEGIATAN, BUKTI & MANFAAT
-- ==========================================================

CREATE TABLE IF NOT EXISTS kegiatan (
    id BIGINT GENERATED ALWAYS AS IDENTITY PRIMARY KEY,
    naskah_id BIGINT REFERENCES naskah(naskah_id) ON DELETE CASCADE,
    prodi_id UUID REFERENCES prodi(id) ON DELETE SET NULL,
    tipe tipe_kegiatan_enum DEFAULT 'kegiatan',
    judul VARCHAR(200) NOT NULL,
    uraian TEXT,
    tanggal DATE NOT NULL,
    pinak_terkait TEXT,
    aktif BOOLEAN DEFAULT TRUE,
    dibuat_oleh UUID REFERENCES users(id) ON DELETE SET NULL,
    waktu_dibuat TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

CREATE TABLE IF NOT EXISTS bukti (
    id BIGINT GENERATED ALWAYS AS IDENTITY PRIMARY KEY,
    naskah_id BIGINT REFERENCES naskah(naskah_id) ON DELETE CASCADE,
    kegiatan_id BIGINT REFERENCES kegiatan(id) ON DELETE CASCADE,
    jenis VARCHAR(50),
    nama_file VARCHAR(255),
    path_terenkripsi VARCHAR(500),
    ukuran BIGINT,
    status_validasi status_validasi_enum DEFAULT 'menunggu',
    diunggah_oleh UUID REFERENCES users(id) ON DELETE SET NULL,
    waktu_unggah TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    divalidasi_oleh UUID REFERENCES users(id) ON DELETE SET NULL,
    waktu_validasi TIMESTAMP,
    catatan_penolakan TEXT
);

CREATE TABLE IF NOT EXISTS benefits (
    id UUID PRIMARY KEY DEFAULT gen_random_uuid(),
    naskah_id BIGINT REFERENCES naskah(naskah_id) ON DELETE CASCADE,
    prodi_id UUID REFERENCES prodi(id) ON DELETE SET NULL,
    kegiatan_id BIGINT REFERENCES kegiatan(id) ON DELETE SET NULL,
    benefit_type VARCHAR(50) NOT NULL,
    description TEXT NOT NULL,
    quantity NUMERIC(12,2),
    unit VARCHAR(30),
    academic_year_id INT REFERENCES academic_years(id) ON DELETE SET NULL,
    created_by UUID REFERENCES users(id) ON DELETE SET NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

CREATE TABLE IF NOT EXISTS evidence_files (
    id UUID PRIMARY KEY DEFAULT gen_random_uuid(),
    kegiatan_id BIGINT REFERENCES kegiatan(id) ON DELETE CASCADE,
    benefit_id UUID REFERENCES benefits(id) ON DELETE CASCADE,
    file_name VARCHAR(255) NOT NULL,
    file_url TEXT NOT NULL,
    mime_type VARCHAR(100),
    uploaded_by UUID REFERENCES users(id) ON DELETE SET NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    CHECK (kegiatan_id IS NOT NULL OR benefit_id IS NOT NULL)
);

CREATE TABLE IF NOT EXISTS publikasi (
    id BIGINT GENERATED ALWAYS AS IDENTITY PRIMARY KEY,
    naskah_id BIGINT REFERENCES naskah(naskah_id) ON DELETE CASCADE,
    kegiatan_id BIGINT REFERENCES kegiatan(id) ON DELETE SET NULL,
    status status_publikasi_enum DEFAULT 'draft',
    url VARCHAR(500)
);

-- ==========================================================
-- 8. MODUL C: SPMI, AMI & LAPORAN
-- ==========================================================

CREATE TABLE IF NOT EXISTS ami_indicators (
    id SERIAL PRIMARY KEY,
    code VARCHAR(20) UNIQUE NOT NULL,
    name VARCHAR(200) NOT NULL,
    description TEXT,
    formula_note TEXT,
    unit VARCHAR(30) DEFAULT 'jumlah',
    sort_order INT DEFAULT 0
);

CREATE TABLE IF NOT EXISTS ami_results (
    id UUID PRIMARY KEY DEFAULT gen_random_uuid(),
    prodi_id UUID NOT NULL REFERENCES prodi(id) ON DELETE CASCADE,
    academic_year_id INT NOT NULL REFERENCES academic_years(id) ON DELETE RESTRICT,
    indicator_id INT NOT NULL REFERENCES ami_indicators(id) ON DELETE RESTRICT,
    value NUMERIC(12,2) NOT NULL DEFAULT 0,
    numerator NUMERIC(12,2),
    denominator NUMERIC(12,2),
    calculated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    calculated_by UUID REFERENCES users(id) ON DELETE SET NULL,
    UNIQUE (prodi_id, academic_year_id, indicator_id)
);

CREATE TABLE IF NOT EXISTS ami_result_documents (
    result_id UUID NOT NULL REFERENCES ami_results(id) ON DELETE CASCADE,
    naskah_id BIGINT NOT NULL REFERENCES naskah(naskah_id) ON DELETE CASCADE,
    PRIMARY KEY (result_id, naskah_id)
);

CREATE TABLE IF NOT EXISTS document_year_carryovers (
    id UUID PRIMARY KEY DEFAULT gen_random_uuid(),
    naskah_id BIGINT NOT NULL REFERENCES naskah(naskah_id) ON DELETE CASCADE,
    prodi_id UUID NOT NULL REFERENCES prodi(id) ON DELETE CASCADE,
    academic_year_id INT NOT NULL REFERENCES academic_years(id) ON DELETE RESTRICT,
    source_year_id INT REFERENCES academic_years(id) ON DELETE SET NULL,
    is_auto BOOLEAN DEFAULT TRUE,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    UNIQUE (naskah_id, prodi_id, academic_year_id)
);

CREATE TABLE IF NOT EXISTS export_logs (
    id UUID PRIMARY KEY DEFAULT gen_random_uuid(),
    user_id UUID REFERENCES users(id) ON DELETE SET NULL,
    export_type VARCHAR(50) NOT NULL,
    filters JSONB DEFAULT '{}'::jsonb,
    row_count INT DEFAULT 0,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

CREATE TABLE IF NOT EXISTS accreditation_reports (
    id UUID PRIMARY KEY DEFAULT gen_random_uuid(),
    prodi_id UUID NOT NULL REFERENCES prodi(id) ON DELETE CASCADE,
    academic_year_id INT NOT NULL REFERENCES academic_years(id) ON DELETE RESTRICT,
    report_data JSONB NOT NULL DEFAULT '{}'::jsonb,
    missing_fields JSONB DEFAULT '[]'::jsonb,
    is_complete BOOLEAN DEFAULT FALSE,
    file_url TEXT,
    generated_by UUID REFERENCES users(id) ON DELETE SET NULL,
    generated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- ==========================================================
-- 9. SEED DATA (Data Awal)
-- ==========================================================

INSERT INTO roles (name) VALUES 
('admin'), ('wr'), ('dekan'), ('kaprodi'), ('dosen') 
ON CONFLICT (name) DO NOTHING;

INSERT INTO ami_indicators (code, name, sort_order) VALUES
('IND-1', 'Indikator AMI 1', 1),
('IND-2', 'Indikator AMI 2', 2),
('IND-3', 'Indikator AMI 3', 3),
('IND-4', 'Indikator AMI 4', 4),
('IND-5', 'Indikator AMI 5', 5),
('IND-6', 'Indikator AMI 6', 6)
ON CONFLICT (code) DO NOTHING;

-- ==========================================================
-- 10. VIEWS (Untuk Dasbor Modul C)
-- ==========================================================

CREATE OR REPLACE VIEW v_prodi_document_summary AS
SELECT
    p.id AS prodi_id,
    p.name AS prodi_name,
    f.id AS faculty_id,
    f.name AS faculty_name,
    COUNT(np.naskah_id) AS total_documents,
    COUNT(np.naskah_id) FILTER (WHERE n.status_validasi = 'valid') AS active_documents
FROM prodi p
JOIN faculties f ON f.id = p.faculty_id
LEFT JOIN naskah_prodi np ON np.prodi_id = p.id
LEFT JOIN naskah n ON n.naskah_id = np.naskah_id
GROUP BY p.id, p.name, f.id, f.name;

CREATE OR REPLACE VIEW v_ami_trend AS
SELECT
    r.prodi_id,
    p.name AS prodi_name,
    i.code AS indicator_code,
    i.name AS indicator_name,
    ay.name AS academic_year,
    r.value
FROM ami_results r
JOIN prodi p ON p.id = r.prodi_id
JOIN ami_indicators i ON i.id = r.indicator_id
JOIN academic_years ay ON ay.id = r.academic_year_id
ORDER BY r.prodi_id, i.sort_order, ay.start_date;