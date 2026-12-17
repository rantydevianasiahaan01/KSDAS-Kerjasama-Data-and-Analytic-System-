-- =====================================================================
-- KSDAS IT Del - Modul B (Naskah, Relasi Pohon & Impor Excel)
-- Physical Data Model (PDM) untuk PostgreSQL 14+ (diuji di PostgreSQL 16)
-- Versi 1.0 - 2 Des 2026
-- Sumber: ERD_Modul_B_v4, Kamus Data Modul B v6, SRS Modul B v1.0,
--         keputusan Albert 2 Des 2026.
--
-- Konvensi fisik:
--  * ENUM ditulis sebagai VARCHAR + CHECK (sama dengan $table->enum()
--    Laravel di PostgreSQL), sehingga nilai mudah ditambah.
--  * BIGINT PK = BIGSERIAL (sama dengan $table->id() Laravel).
--  * DATETIME = TIMESTAMP(0) (sama dengan $table->timestamp() Laravel).
--  * JSON = JSONB.
--  * Nama tabel/kolom mengikuti Kamus Data v6 (KA-B08).
--  * Tabel Modul A (pengguna, fakultas, prodi) DIBUAT OLEH MODUL A.
--    Blok "STUB MODUL A" di bawah hanya untuk basis data lokal developer;
--    lewati bila tabel Modul A sudah ada. Bila Modul A memakai nama lain
--    (mis. users), ganti referensi FK ke pengguna(id).
--  * Aturan yang hanya bisa dicek lintas baris (aturan induk, anti-siklus,
--    hapus hanya Draft, adendum hanya untuk Aktif, tingkat Unit wajib
--    punya naskah_unit) dijaga dua lapis: di aplikasi Laravel (pesan
--    ramah) dan di trigger basis data (jaring pengaman).
-- =====================================================================

BEGIN;

CREATE EXTENSION IF NOT EXISTS pg_trgm;   -- pencarian cepat (NF-B01)

-- ---------------------------------------------------------------------
-- STUB MODUL A (hanya untuk lingkungan lokal; milik Modul A)
-- ---------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS fakultas (
    id    SERIAL       PRIMARY KEY,
    kode  VARCHAR(10)  NOT NULL CONSTRAINT uq_fakultas_kode UNIQUE,
    nama  VARCHAR(100) NOT NULL
);

CREATE TABLE IF NOT EXISTS prodi (
    id           SERIAL       PRIMARY KEY,
    fakultas_id  INTEGER      NOT NULL CONSTRAINT fk_prodi_fakultas REFERENCES fakultas(id),
    kode         VARCHAR(10)  NOT NULL CONSTRAINT uq_prodi_kode UNIQUE,
    nama         VARCHAR(100) NOT NULL
);

CREATE TABLE IF NOT EXISTS pengguna (
    id     BIGSERIAL    PRIMARY KEY,
    nama   VARCHAR(150) NOT NULL,
    peran  VARCHAR(20)  NOT NULL CONSTRAINT ck_pengguna_peran CHECK (peran IN ('Admin','Pengguna'))
);

-- ---------------------------------------------------------------------
-- 1. mitra
-- ---------------------------------------------------------------------
CREATE TABLE mitra (
    id            BIGSERIAL    PRIMARY KEY,
    nama          VARCHAR(255) NOT NULL,
    asal_mitra    VARCHAR(20)  NULL,
    bidang_mitra  VARCHAR(20)  NULL,
    dibuat_pada   TIMESTAMP(0) NOT NULL DEFAULT CURRENT_TIMESTAMP,
    diubah_pada   TIMESTAMP(0) NOT NULL DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT ck_mitra_nama_isi    CHECK (btrim(nama) <> ''),
    CONSTRAINT ck_mitra_asal        CHECK (asal_mitra   IN ('Internasional','Nasional','Lokal')),
    CONSTRAINT ck_mitra_bidang      CHECK (bidang_mitra IN ('Pendidikan','Industri','Pemerintah','Lembaga','Organisasi'))
);
-- Nama mitra unik tanpa membedakan huruf besar/kecil dan spasi tepi
-- (acuan pencocokan saat impor, KF-B32).
CREATE UNIQUE INDEX uq_mitra_nama_norm ON mitra (lower(btrim(nama)));
CREATE INDEX ix_mitra_nama_trgm ON mitra USING gin (nama gin_trgm_ops);

-- ---------------------------------------------------------------------
-- 2. naskah
-- ---------------------------------------------------------------------
CREATE TABLE naskah (
    id                    BIGSERIAL    PRIMARY KEY,
    kode_dokumen          VARCHAR(12)  GENERATED ALWAYS AS ('DOC-' || lpad(id::text, 2, '0')) STORED,
    jenis                 VARCHAR(3)   NOT NULL,
    induk_id              BIGINT       NULL,
    perpanjangan_dari_id  BIGINT       NULL,
    mitra_id              BIGINT       NULL,
    nomor_dokumen         VARCHAR(150) NULL,
    judul                 TEXT         NULL,
    tgl_mulai             DATE         NULL,
    tgl_berakhir          DATE         NULL,
    tingkat               VARCHAR(10)  NULL,
    is_magang             BOOLEAN      NOT NULL DEFAULT FALSE,
    penandatangan_itdel   VARCHAR(150) NULL,
    penandatangan_mitra   VARCHAR(150) NULL,
    berkas_pdf_path       VARCHAR(255) NULL,
    berkas_lampiran_path  VARCHAR(500) NULL,
    status                VARCHAR(10)  NOT NULL DEFAULT 'Draft',
    label_draf            VARCHAR(15)  NULL,
    alasan_tetap_simpan   TEXT         NULL,
    dibuat_oleh           BIGINT       NOT NULL,
    dibuat_pada           TIMESTAMP(0) NOT NULL DEFAULT CURRENT_TIMESTAMP,
    diubah_pada           TIMESTAMP(0) NOT NULL DEFAULT CURRENT_TIMESTAMP,

    CONSTRAINT uq_naskah_kode_dokumen UNIQUE (kode_dokumen),
    CONSTRAINT fk_naskah_induk        FOREIGN KEY (induk_id)             REFERENCES naskah(id)   ON DELETE RESTRICT,
    CONSTRAINT fk_naskah_perpanjangan FOREIGN KEY (perpanjangan_dari_id) REFERENCES naskah(id)   ON DELETE RESTRICT,
    CONSTRAINT fk_naskah_mitra        FOREIGN KEY (mitra_id)             REFERENCES mitra(id)    ON DELETE RESTRICT,
    CONSTRAINT fk_naskah_dibuat_oleh  FOREIGN KEY (dibuat_oleh)          REFERENCES pengguna(id) ON DELETE RESTRICT,

    CONSTRAINT ck_naskah_jenis    CHECK (jenis   IN ('MoU','PKS','IA')),
    CONSTRAINT ck_naskah_status   CHECK (status  IN ('Draft','Aktif','Nonaktif')),
    CONSTRAINT ck_naskah_tingkat  CHECK (tingkat IN ('Institusi','Unit')),
    CONSTRAINT ck_naskah_label    CHECK (label_draf IN ('Perlu PDF','Belum lengkap')),
    -- label_draf hanya untuk Draft (BR-B02)
    CONSTRAINT ck_naskah_label_hanya_draft CHECK (status = 'Draft' OR label_draf IS NULL),
    -- Aktif/Nonaktif wajib 5 isian + tingkat + PDF (BR-B02, BR-B11)
    CONSTRAINT ck_naskah_lengkap_bila_terbit CHECK (
        status = 'Draft' OR (
            mitra_id IS NOT NULL AND nomor_dokumen IS NOT NULL AND btrim(nomor_dokumen) <> '' AND
            judul IS NOT NULL AND btrim(judul) <> '' AND tgl_mulai IS NOT NULL AND
            tingkat IS NOT NULL AND berkas_pdf_path IS NOT NULL)),
    -- Berlaku s.d. tidak boleh sebelum tanggal mulai
    CONSTRAINT ck_naskah_rentang_tanggal CHECK (tgl_berakhir IS NULL OR tgl_mulai IS NULL OR tgl_berakhir >= tgl_mulai),
    -- MoU tanpa induk; IA terbit wajib berinduk (BR-B07)
    CONSTRAINT ck_naskah_mou_tanpa_induk CHECK (jenis <> 'MoU' OR induk_id IS NULL),
    CONSTRAINT ck_naskah_ia_wajib_induk  CHECK (jenis <> 'IA'  OR status = 'Draft' OR induk_id IS NOT NULL),
    CONSTRAINT ck_naskah_induk_bukan_diri        CHECK (induk_id IS NULL OR induk_id <> id),
    CONSTRAINT ck_naskah_perpanjangan_bukan_diri CHECK (perpanjangan_dari_id IS NULL OR perpanjangan_dari_id <> id)
);

CREATE INDEX ix_naskah_jenis_status       ON naskah (jenis, status);
CREATE INDEX ix_naskah_induk              ON naskah (induk_id);
CREATE INDEX ix_naskah_perpanjangan       ON naskah (perpanjangan_dari_id);
CREATE INDEX ix_naskah_mitra              ON naskah (mitra_id);
CREATE INDEX ix_naskah_tgl_berakhir_aktif ON naskah (tgl_berakhir) WHERE status = 'Aktif';   -- job status harian & "Akan berakhir"
CREATE INDEX ix_naskah_tgl_mulai          ON naskah (tgl_mulai);
-- cek duplikasi (BR-B09): jenis + mitra + judul + tgl_mulai, atau nomor_dokumen
CREATE INDEX ix_naskah_duplikat_isi       ON naskah (jenis, mitra_id, lower(judul), tgl_mulai);
CREATE INDEX ix_naskah_duplikat_nomor     ON naskah (jenis, lower(btrim(nomor_dokumen)));
-- pencarian judul / nomor (KF-B22, NF-B01)
CREATE INDEX ix_naskah_judul_trgm         ON naskah USING gin (judul gin_trgm_ops);
CREATE INDEX ix_naskah_nomor_trgm         ON naskah USING gin (nomor_dokumen gin_trgm_ops);

-- ---------------------------------------------------------------------
-- 3. naskah_unit (fakultas/prodi terkait; kosong bila tingkat Institusi)
-- ---------------------------------------------------------------------
CREATE TABLE naskah_unit (
    id           BIGSERIAL PRIMARY KEY,
    naskah_id    BIGINT    NOT NULL CONSTRAINT fk_naskah_unit_naskah   REFERENCES naskah(id)   ON DELETE CASCADE,
    fakultas_id  INTEGER   NOT NULL CONSTRAINT fk_naskah_unit_fakultas REFERENCES fakultas(id) ON DELETE RESTRICT,
    prodi_id     INTEGER   NULL     CONSTRAINT fk_naskah_unit_prodi    REFERENCES prodi(id)    ON DELETE RESTRICT
);
-- satu fakultas/prodi tidak boleh tercatat dua kali pada naskah yang sama
CREATE UNIQUE INDEX uq_naskah_unit_fakultas ON naskah_unit (naskah_id, fakultas_id) WHERE prodi_id IS NULL;
CREATE UNIQUE INDEX uq_naskah_unit_prodi    ON naskah_unit (naskah_id, prodi_id)    WHERE prodi_id IS NOT NULL;
CREATE INDEX ix_naskah_unit_fakultas ON naskah_unit (fakultas_id);
CREATE INDEX ix_naskah_unit_prodi    ON naskah_unit (prodi_id);

-- ---------------------------------------------------------------------
-- 4. naskah_tridharma
-- ---------------------------------------------------------------------
CREATE TABLE naskah_tridharma (
    naskah_id  BIGINT      NOT NULL CONSTRAINT fk_naskah_tridharma_naskah REFERENCES naskah(id) ON DELETE CASCADE,
    tridharma  VARCHAR(12) NOT NULL CONSTRAINT ck_naskah_tridharma CHECK (tridharma IN ('Pendidikan','Penelitian','PKM')),
    CONSTRAINT pk_naskah_tridharma PRIMARY KEY (naskah_id, tridharma)
);

-- ---------------------------------------------------------------------
-- 5. adendum
-- ---------------------------------------------------------------------
CREATE TABLE adendum (
    id               BIGSERIAL    PRIMARY KEY,
    naskah_id        BIGINT       NOT NULL CONSTRAINT fk_adendum_naskah      REFERENCES naskah(id)   ON DELETE RESTRICT,
    nomor            VARCHAR(150) NULL,
    tanggal          DATE         NOT NULL,
    keterangan       TEXT         NULL,
    berkas_pdf_path  VARCHAR(255) NOT NULL,
    dibuat_oleh      BIGINT       NOT NULL CONSTRAINT fk_adendum_dibuat_oleh REFERENCES pengguna(id) ON DELETE RESTRICT,
    dibuat_pada      TIMESTAMP(0) NOT NULL DEFAULT CURRENT_TIMESTAMP
);
CREATE INDEX ix_adendum_naskah ON adendum (naskah_id, tanggal);

-- ---------------------------------------------------------------------
-- 6. impor_batch
-- ---------------------------------------------------------------------
CREATE TABLE impor_batch (
    id              BIGSERIAL    PRIMARY KEY,
    jenis           VARCHAR(3)   NOT NULL,
    nama_file       VARCHAR(255) NOT NULL,
    pengguna_id     BIGINT       NOT NULL CONSTRAINT fk_impor_batch_pengguna REFERENCES pengguna(id) ON DELETE RESTRICT,
    waktu_unggah    TIMESTAMP(0) NOT NULL DEFAULT CURRENT_TIMESTAMP,
    jumlah_baris    INTEGER      NOT NULL DEFAULT 0,
    jumlah_valid    INTEGER      NOT NULL DEFAULT 0,
    jumlah_anomali  INTEGER      NOT NULL DEFAULT 0,
    mode_impor      VARCHAR(10)  NULL,
    status          VARCHAR(10)  NOT NULL DEFAULT 'Pratinjau',
    diimpor_pada    TIMESTAMP(0) NULL,
    CONSTRAINT ck_impor_batch_jenis  CHECK (jenis IN ('MoU','PKS','IA')),
    CONSTRAINT ck_impor_batch_mode   CHECK (mode_impor IN ('Semua','Valid saja')),
    CONSTRAINT ck_impor_batch_status CHECK (status IN ('Pratinjau','Diimpor','Dibatalkan')),
    CONSTRAINT ck_impor_batch_jumlah CHECK (jumlah_baris >= 0 AND jumlah_valid >= 0 AND jumlah_anomali >= 0
                                            AND jumlah_valid + jumlah_anomali = jumlah_baris),
    -- mode dan waktu impor terisi tepat saat status Diimpor (tanpa rollback, BR-B14)
    CONSTRAINT ck_impor_batch_diimpor CHECK ((status = 'Diimpor') = (diimpor_pada IS NOT NULL AND mode_impor IS NOT NULL))
);
CREATE INDEX ix_impor_batch_pengguna ON impor_batch (pengguna_id, waktu_unggah DESC);
CREATE INDEX ix_impor_batch_pratinjau ON impor_batch (waktu_unggah) WHERE status = 'Pratinjau';

-- ---------------------------------------------------------------------
-- 7. impor_baris
-- ---------------------------------------------------------------------
CREATE TABLE impor_baris (
    id                  BIGSERIAL   PRIMARY KEY,
    impor_batch_id      BIGINT      NOT NULL CONSTRAINT fk_impor_baris_batch    REFERENCES impor_batch(id) ON DELETE CASCADE,
    nomor_baris_excel   INTEGER     NOT NULL,
    data_asli           JSONB       NOT NULL,
    hasil               VARCHAR(8)  NOT NULL,
    alasan              JSONB       NULL,
    duplikat_naskah_id  BIGINT      NULL CONSTRAINT fk_impor_baris_duplikat REFERENCES naskah(id) ON DELETE SET NULL,
    naskah_id           BIGINT      NULL CONSTRAINT fk_impor_baris_naskah   REFERENCES naskah(id) ON DELETE SET NULL,
    CONSTRAINT uq_impor_baris_nomor UNIQUE (impor_batch_id, nomor_baris_excel),
    CONSTRAINT ck_impor_baris_hasil CHECK (hasil IN ('Valid','Anomali')),
    CONSTRAINT ck_impor_baris_alasan CHECK (alasan IS NULL OR jsonb_typeof(alasan) = 'array'),
    CONSTRAINT ck_impor_baris_anomali_beralasan CHECK (hasil = 'Valid' OR (alasan IS NOT NULL AND jsonb_array_length(alasan) > 0))
);
CREATE INDEX ix_impor_baris_naskah ON impor_baris (naskah_id);

-- =====================================================================
-- TRIGGER (jaring pengaman; aplikasi tetap memvalidasi lebih dulu)
-- Kode galat SQLSTATE 'P0001' dengan pesan berawalan 'KSDAS:' agar
-- Laravel bisa menerjemahkannya ke 409/422.
-- =====================================================================

-- T1. diubah_pada otomatis
CREATE OR REPLACE FUNCTION fn_set_diubah_pada() RETURNS trigger LANGUAGE plpgsql AS $$
BEGIN
    NEW.diubah_pada := CURRENT_TIMESTAMP;
    RETURN NEW;
END $$;
CREATE TRIGGER trg_naskah_diubah_pada BEFORE UPDATE ON naskah FOR EACH ROW EXECUTE FUNCTION fn_set_diubah_pada();
CREATE TRIGGER trg_mitra_diubah_pada  BEFORE UPDATE ON mitra  FOR EACH ROW EXECUTE FUNCTION fn_set_diubah_pada();

-- T2. Aturan induk + anti-siklus + jenis tidak boleh diubah (BR-B01, BR-B07, BR-B08)
CREATE OR REPLACE FUNCTION fn_naskah_cek_induk() RETURNS trigger LANGUAGE plpgsql AS $$
DECLARE
    v_jenis_induk VARCHAR(3);
    v_siklus      BOOLEAN;
BEGIN
    IF TG_OP = 'UPDATE' AND NEW.jenis <> OLD.jenis THEN
        RAISE EXCEPTION 'KSDAS: jenis naskah tidak dapat diubah';
    END IF;

    IF NEW.induk_id IS NOT NULL THEN
        SELECT jenis INTO v_jenis_induk FROM naskah WHERE id = NEW.induk_id;
        IF NEW.jenis = 'PKS' AND v_jenis_induk <> 'MoU' THEN
            RAISE EXCEPTION 'KSDAS: induk PKS harus MoU';
        ELSIF NEW.jenis = 'IA' AND v_jenis_induk <> 'PKS' THEN
            RAISE EXCEPTION 'KSDAS: induk IA harus PKS';
        END IF;

        -- anti-siklus: telusuri leluhur induk; bila bertemu naskah ini = siklus
        WITH RECURSIVE leluhur(id, induk_id, kedalaman) AS (
            SELECT n.id, n.induk_id, 1 FROM naskah n WHERE n.id = NEW.induk_id
            UNION ALL
            SELECT n.id, n.induk_id, l.kedalaman + 1
              FROM naskah n JOIN leluhur l ON n.id = l.induk_id
             WHERE l.kedalaman < 10
        )
        SELECT EXISTS (SELECT 1 FROM leluhur WHERE id = NEW.id) INTO v_siklus;
        IF v_siklus THEN
            RAISE EXCEPTION 'KSDAS: relasi induk membentuk lingkaran';
        END IF;
    END IF;
    RETURN NEW;
END $$;
CREATE TRIGGER trg_naskah_cek_induk BEFORE INSERT OR UPDATE OF jenis, induk_id ON naskah
    FOR EACH ROW EXECUTE FUNCTION fn_naskah_cek_induk();

-- T3. Hapus hanya untuk Draft (BR-B13)
CREATE OR REPLACE FUNCTION fn_naskah_hapus_hanya_draft() RETURNS trigger LANGUAGE plpgsql AS $$
BEGIN
    IF OLD.status <> 'Draft' THEN
        RAISE EXCEPTION 'KSDAS: hanya naskah Draft yang dapat dihapus (status %)', OLD.status;
    END IF;
    RETURN OLD;
END $$;
CREATE TRIGGER trg_naskah_hapus_hanya_draft BEFORE DELETE ON naskah
    FOR EACH ROW EXECUTE FUNCTION fn_naskah_hapus_hanya_draft();

-- T4. Adendum hanya untuk naskah Aktif (BR-B05)
CREATE OR REPLACE FUNCTION fn_adendum_hanya_aktif() RETURNS trigger LANGUAGE plpgsql AS $$
BEGIN
    IF (SELECT status FROM naskah WHERE id = NEW.naskah_id) <> 'Aktif' THEN
        RAISE EXCEPTION 'KSDAS: adendum hanya untuk naskah Aktif';
    END IF;
    RETURN NEW;
END $$;
CREATE TRIGGER trg_adendum_hanya_aktif BEFORE INSERT ON adendum
    FOR EACH ROW EXECUTE FUNCTION fn_adendum_hanya_aktif();

-- T5. Tingkat vs naskah_unit, dicek di akhir transaksi (BR-B11):
--     Unit (terbit) wajib >= 1 naskah_unit; Institusi tidak boleh punya naskah_unit.
CREATE OR REPLACE FUNCTION fn_naskah_cek_tingkat_unit() RETURNS trigger LANGUAGE plpgsql AS $$
DECLARE
    v_id      BIGINT;
    v_status  VARCHAR(10);
    v_tingkat VARCHAR(10);
    v_jumlah  INTEGER;
BEGIN
    IF TG_TABLE_NAME = 'naskah' THEN
        v_id := NEW.id;
    ELSIF TG_OP = 'DELETE' THEN
        v_id := OLD.naskah_id;
    ELSE
        v_id := NEW.naskah_id;
    END IF;
    SELECT status, tingkat INTO v_status, v_tingkat FROM naskah WHERE id = v_id;
    IF NOT FOUND THEN RETURN NULL; END IF;   -- naskah ikut terhapus
    SELECT count(*) INTO v_jumlah FROM naskah_unit WHERE naskah_id = v_id;
    IF v_tingkat = 'Institusi' AND v_jumlah > 0 THEN
        RAISE EXCEPTION 'KSDAS: naskah tingkat Institusi tidak boleh memiliki fakultas/prodi';
    ELSIF v_tingkat = 'Unit' AND v_status <> 'Draft' AND v_jumlah = 0 THEN
        RAISE EXCEPTION 'KSDAS: naskah tingkat Unit wajib memiliki minimal satu fakultas/prodi';
    END IF;
    RETURN NULL;
END $$;
CREATE CONSTRAINT TRIGGER trg_naskah_cek_tingkat AFTER INSERT OR UPDATE OF tingkat, status ON naskah
    DEFERRABLE INITIALLY DEFERRED FOR EACH ROW EXECUTE FUNCTION fn_naskah_cek_tingkat_unit();
CREATE CONSTRAINT TRIGGER trg_naskah_unit_cek_tingkat AFTER INSERT OR UPDATE OR DELETE ON naskah_unit
    DEFERRABLE INITIALLY DEFERRED FOR EACH ROW EXECUTE FUNCTION fn_naskah_cek_tingkat_unit();

-- T6. Prodi harus milik fakultas yang sama
CREATE OR REPLACE FUNCTION fn_naskah_unit_cek_prodi() RETURNS trigger LANGUAGE plpgsql AS $$
BEGIN
    IF NEW.prodi_id IS NOT NULL AND
       NOT EXISTS (SELECT 1 FROM prodi WHERE id = NEW.prodi_id AND fakultas_id = NEW.fakultas_id) THEN
        RAISE EXCEPTION 'KSDAS: prodi bukan bagian dari fakultas yang dipilih';
    END IF;
    RETURN NEW;
END $$;
CREATE TRIGGER trg_naskah_unit_cek_prodi BEFORE INSERT OR UPDATE ON naskah_unit
    FOR EACH ROW EXECUTE FUNCTION fn_naskah_unit_cek_prodi();

-- =====================================================================
-- FUNGSI JOB HARIAN: perbarui status Aktif -> Nonaktif (BR-B04, NF-B08)
-- Dipanggil scheduler Laravel setiap hari 00:05 WIB. Mengembalikan
-- daftar id yang berubah agar bisa dicatat ke audit log Modul A.
-- =====================================================================
CREATE OR REPLACE FUNCTION fn_perbarui_status_naskah(p_hari_ini DATE DEFAULT CURRENT_DATE)
RETURNS TABLE (naskah_id BIGINT) LANGUAGE sql AS $$
    UPDATE naskah SET status = 'Nonaktif'
     WHERE status = 'Aktif' AND tgl_berakhir IS NOT NULL AND tgl_berakhir < p_hari_ini
    RETURNING id;
$$;

-- =====================================================================
-- VIEW
-- =====================================================================
-- V1. Naskah + nilai turunan (Akan berakhir, MoU induk untuk IA, status
--     terhitung saat tampil). Dipakai API daftar/detail.
CREATE OR REPLACE VIEW v_naskah AS
SELECT n.*,
       CASE WHEN n.status = 'Aktif' AND n.tgl_berakhir IS NOT NULL AND n.tgl_berakhir < CURRENT_DATE
            THEN 'Nonaktif' ELSE n.status END                                   AS status_terkini,
       (n.status = 'Aktif' AND n.tgl_berakhir IS NOT NULL
            AND n.tgl_berakhir >= CURRENT_DATE
            AND n.tgl_berakhir <= CURRENT_DATE + 30)                            AS akan_berakhir,
       CASE n.jenis WHEN 'PKS' THEN n.induk_id
                    WHEN 'IA'  THEN p.induk_id END                              AS mou_induk_id,
       CASE WHEN n.jenis = 'IA' THEN n.induk_id END                             AS pks_induk_id,
       m.nama AS mitra_nama, m.asal_mitra, m.bidang_mitra
  FROM naskah n
  LEFT JOIN naskah p ON p.id = n.induk_id
  LEFT JOIN mitra  m ON m.id = n.mitra_id;

-- V2. Antarmuka baca untuk Modul C (KA-B05): hanya Aktif/Nonaktif.
CREATE OR REPLACE VIEW v_naskah_untuk_modul_c AS
SELECT id, kode_dokumen, jenis, induk_id, mou_induk_id, tgl_mulai, tgl_berakhir,
       status_terkini AS status, tingkat, is_magang, mitra_id, asal_mitra, bidang_mitra
  FROM v_naskah
 WHERE status IN ('Aktif','Nonaktif');

-- =====================================================================
-- DATA AWAL MASTER MODUL A (stub lokal; Modul A yang memiliki datanya)
-- =====================================================================
INSERT INTO fakultas (kode, nama) VALUES
 ('FV','Fakultas Vokasi'),
 ('FITE','Fakultas Informatika dan Teknik Elektro'),
 ('FTI','Fakultas Teknologi Industri'),
 ('FB','Fakultas Bioteknologi')
ON CONFLICT (kode) DO NOTHING;

INSERT INTO prodi (fakultas_id, kode, nama)
SELECT f.id, v.kode, v.nama FROM (VALUES
 ('FV','D3-TK','D3 Teknologi Komputer'),
 ('FV','D3-TI','D3 Teknologi Informasi'),
 ('FV','S-TRPL','Sarjana Terapan Teknologi Rekayasa Perangkat Lunak'),
 ('FITE','S1-IF','S1 Informatika'),
 ('FITE','S1-SI','S1 Sistem Informasi'),
 ('FITE','S1-TE','S1 Teknik Elektro'),
 ('FB','S1-TB','S1 Bioproses'),
 ('FTI','S1-MR','S1 Manajemen Rekayasa'),
 ('FTI','S1-TM','S1 Teknik Metalurgi')
) AS v(fk, kode, nama) JOIN fakultas f ON f.kode = v.fk
ON CONFLICT (kode) DO NOTHING;

COMMIT;
