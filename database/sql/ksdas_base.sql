-- ==========================================================
-- KSDAS: TABEL DASAR (tidak bergantung pada naskah/mitra)
-- Dipecah dari schema_all_modules.sql (ERD S3-03) pada 09/12/2026.
-- Dijalankan migrasi 2026_12_02_000001_create_ksdas_master_schema, SEBELUM migrasi Modul B.
-- mitra, naskah, naskah_tridharma dibuat Modul B (2026_12_02_000002_create_modul_b_core_tables).
-- Tabel yang bergantung pada naskah/mitra ada di ksdas_naskah_dependents.sql.
-- ==========================================================

CREATE EXTENSION IF NOT EXISTS "pgcrypto";

CREATE TYPE status_import_enum AS ENUM ('selesai', 'proses', 'gagal');
CREATE TYPE aksi_import_enum AS ENUM ('tambah', 'update', 'skip');
CREATE TYPE kondisi_import_enum AS ENUM ('valid', 'duplikat', 'error');
CREATE TYPE status_unggah_enum AS ENUM ('sukses', 'gagal');
CREATE TYPE status_validasi_enum AS ENUM ('menunggu', 'valid', 'ditolak');
CREATE TYPE tridharma_enum AS ENUM ('pendidikan', 'penelitian', 'pengabdian');
CREATE TYPE status_publikasi_enum AS ENUM ('draft', 'terbit', 'arsip');
CREATE TYPE tipe_kegiatan_enum AS ENUM ('kegiatan', 'kunjungan');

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

CREATE TABLE IF NOT EXISTS unggah_batch (
    id BIGINT GENERATED ALWAYS AS IDENTITY PRIMARY KEY,
    pengguna_id UUID REFERENCES users(id) ON DELETE SET NULL,
    waktu TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    jumlah_berkas INT DEFAULT 0,
    jumlah_berhasil INT DEFAULT 0,
    jumlah_gagal INT DEFAULT 0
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
