-- ==========================================================
-- KSDAS: TABEL YANG BERGANTUNG PADA naskah / mitra (Modul B)
-- Dipecah dari schema_all_modules.sql (ERD S3-03) pada 09/12/2026.
-- Dijalankan migrasi 2026_12_02_000005_create_ksdas_naskah_dependents, SETELAH Modul B
-- membuat naskah/mitra. Kunci naskah & mitra di Modul B bernama id (bukan naskah_id/mitra_id).
-- Nama kolom penghubung di tabel ini tetap naskah_id / mitra_id.
-- ==========================================================

CREATE TABLE IF NOT EXISTS naskah_fakultas (
    naskah_id BIGINT REFERENCES naskah(id) ON DELETE CASCADE,
    fakultas_id UUID REFERENCES faculties(id) ON DELETE CASCADE,
    PRIMARY KEY (naskah_id, fakultas_id)
);

CREATE TABLE IF NOT EXISTS naskah_prodi (
    naskah_id BIGINT REFERENCES naskah(id) ON DELETE CASCADE,
    prodi_id UUID REFERENCES prodi(id) ON DELETE CASCADE,
    PRIMARY KEY (naskah_id, prodi_id)
);

CREATE TABLE IF NOT EXISTS comments (
    id UUID PRIMARY KEY DEFAULT gen_random_uuid(),
    user_id UUID REFERENCES users(id) ON DELETE CASCADE,
    naskah_id BIGINT REFERENCES naskah(id) ON DELETE CASCADE,
    content TEXT NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

CREATE TABLE IF NOT EXISTS berkas (
    id BIGINT GENERATED ALWAYS AS IDENTITY PRIMARY KEY,
    naskah_id BIGINT REFERENCES naskah(id) ON DELETE CASCADE,
    nama_file VARCHAR(255) NOT NULL,
    jenis_mime VARCHAR(100),
    ukuran BIGINT,
    path_terenkripsi VARCHAR(500),
    hash CHAR(64),
    status_unggah status_unggah_enum DEFAULT 'sukses',
    status_validasi status_validasi_enum DEFAULT 'menunggu'
);

CREATE TABLE IF NOT EXISTS import_baris (
    id BIGINT GENERATED ALWAYS AS IDENTITY PRIMARY KEY,
    import_batch_id BIGINT REFERENCES import_batch(id) ON DELETE CASCADE,
    nomor_baris INT,
    data_json JSONB,
    naskah_id BIGINT REFERENCES naskah(id) ON DELETE SET NULL,
    duplikat_naskah_id BIGINT REFERENCES naskah(id) ON DELETE SET NULL,
    mitra_id BIGINT REFERENCES mitra(id) ON DELETE SET NULL,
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
    naskah_id BIGINT REFERENCES naskah(id) ON DELETE CASCADE,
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

CREATE TABLE IF NOT EXISTS kegiatan (
    id BIGINT GENERATED ALWAYS AS IDENTITY PRIMARY KEY,
    naskah_id BIGINT REFERENCES naskah(id) ON DELETE CASCADE,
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
    naskah_id BIGINT REFERENCES naskah(id) ON DELETE CASCADE,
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
    naskah_id BIGINT REFERENCES naskah(id) ON DELETE CASCADE,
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
    naskah_id BIGINT REFERENCES naskah(id) ON DELETE CASCADE,
    kegiatan_id BIGINT REFERENCES kegiatan(id) ON DELETE SET NULL,
    status status_publikasi_enum DEFAULT 'draft',
    url VARCHAR(500)
);

CREATE TABLE IF NOT EXISTS ami_result_documents (
    result_id UUID NOT NULL REFERENCES ami_results(id) ON DELETE CASCADE,
    naskah_id BIGINT NOT NULL REFERENCES naskah(id) ON DELETE CASCADE,
    PRIMARY KEY (result_id, naskah_id)
);

CREATE TABLE IF NOT EXISTS document_year_carryovers (
    id UUID PRIMARY KEY DEFAULT gen_random_uuid(),
    naskah_id BIGINT NOT NULL REFERENCES naskah(id) ON DELETE CASCADE,
    prodi_id UUID NOT NULL REFERENCES prodi(id) ON DELETE CASCADE,
    academic_year_id INT NOT NULL REFERENCES academic_years(id) ON DELETE RESTRICT,
    source_year_id INT REFERENCES academic_years(id) ON DELETE SET NULL,
    is_auto BOOLEAN DEFAULT TRUE,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    UNIQUE (naskah_id, prodi_id, academic_year_id)
);

-- ==========================================================
-- KOLOM ERD YANG BELUM ADA DI mitra MODUL B
-- Masih dipakai peta Beranda Modul A (alamat, negara, aktif) dan analitik Modul C (negara).
-- Fase 2: diisi lewat formulir mitra Modul B (perlu disepakati dengan Modul B).
-- ==========================================================

ALTER TABLE mitra
    ADD COLUMN IF NOT EXISTS alamat TEXT,
    ADD COLUMN IF NOT EXISTS negara VARCHAR(100),
    ADD COLUMN IF NOT EXISTS aktif  BOOLEAN NOT NULL DEFAULT TRUE;
