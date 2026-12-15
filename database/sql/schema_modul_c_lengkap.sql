-- ======================================================================
-- SKEMA DATABASE MODUL C (Kelompok 2) - Dasbor Analitik, SPMI/AMI & Laporan
-- Versi 15 Desember 2026, sesuai 44 migration di database/migrations
--
-- Isi file ini diambil dari database yang sudah menjalankan
--   php artisan migrate   (semua 44 migration, PostgreSQL 17)
-- lalu disusun ulang per modul dan diberi keterangan. File ini sudah diuji:
-- dijalankan di schema kosong, hasilnya sama dengan database asli
-- (kolom, tipe, default, constraint, index, foreign key, dan view).
--
-- CARA PAKAI
--   * Database proyek tetap dibuat lewat  php artisan migrate.
--   * File ini untuk dibaca, dibandingkan, atau membuat database Modul C
--     sendiri di database KOSONG (PostgreSQL 15 ke atas):
--       psql -d nama_db -f database/sql/schema_modul_c_lengkap.sql
--   * Jangan dijalankan di database yang sudah dimigrasi: CREATE TABLE akan gagal.
--
-- YANG SENGAJA TIDAK DITULIS (milik Modul B, tidak dibutuhkan Modul C)
--   * Tabel Modul B lain: pengguna, fakultas, modul_b_prodi, naskah_unit, berkas, dll.
--   * FK naskah.dibuat_oleh -> pengguna.
--   * 7 trigger tabel naskah/mitra (validasi hierarki, proteksi hapus, magang = MBKM,
--     diubah_pada, validasi unit). Aturannya tetap berlaku di database proyek.
--
-- PERUBAHAN DARI VERSI SEBELUMNYA
--   * Tabel kegiatan sudah dihapus. Kolom benefits.kegiatan_id dan
--     evidence_files.kegiatan_id masih ada di database tetapi tidak diisi.
--   * Tambahan: comments.reply_message, comments.nilai_seharusnya,
--     notifications.comment_id, notifications.naskah_id, ami_results.sumber,
--     ami_results.value boleh NULL, ami_indicators.target_operator ('>' untuk IND-5).
--
-- ISI FILE
--   1. Extension            5. Tabel milik Modul C
--   2. Catatan peran        6. Relasi (foreign key)
--   3. Tabel acuan Modul A  7. View Modul C
--   4. Tabel acuan Modul B  8. Data awal (peran dan 6 indikator AMI)
-- ======================================================================

-- ======================================================================
-- 1. EXTENSION
-- ======================================================================
CREATE EXTENSION IF NOT EXISTS pgcrypto;   -- gen_random_uuid()
CREATE EXTENSION IF NOT EXISTS pg_trgm;    -- index pencarian nama mitra/naskah (gin_trgm_ops)

-- ======================================================================
-- 2. CATATAN PERAN (dibaca ProdiScope)
-- ======================================================================
--   admin   : WR3, Kabiro Kerja Sama, Staf Biro. Semua prodi, impor/hitung AMI.
--   wr      : Pejabat (Rektor, WR1, WR2). Semua prodi, hanya melihat.
--   dekan   : prodi di fakultasnya (users.faculty_id).
--   kaprodi : prodinya sendiri (users.prodi_id).
--   dosen   : peran bawaan Modul A; ditolak di halaman Modul C.
--   Akun nonaktif (users.is_active = false) ditolak di semua data Modul C.
--   Ekspor daftar naskah (POST /ekspor/naskah) terbuka untuk semua pengguna login;
--   Analisis, AMI, Laporan Dikti, dan unduhan bukti dibatasi per peran.

-- ======================================================================
-- 3. TABEL ACUAN MODUL A (dibaca Modul C, dikelola Modul A)
-- ======================================================================


-- roles: Peran pengguna (Modul A).
CREATE TABLE roles (
    id integer NOT NULL,
    name character varying(50) NOT NULL,                                -- admin | wr (Pejabat: Rektor, WR1, WR2) | dekan | kaprodi; 'dosen' = bawaan Modul A untuk akun tanpa jabatan, ditolak Modul C
    created_at timestamp(0) without time zone DEFAULT CURRENT_TIMESTAMP NOT NULL
);
CREATE SEQUENCE roles_id_seq
    AS integer
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;
ALTER SEQUENCE roles_id_seq OWNED BY roles.id;
ALTER TABLE ONLY roles ALTER COLUMN id SET DEFAULT nextval('roles_id_seq'::regclass);
ALTER TABLE ONLY roles
    ADD CONSTRAINT roles_name_key UNIQUE (name);
ALTER TABLE ONLY roles
    ADD CONSTRAINT roles_pkey PRIMARY KEY (id);

-- faculties: Fakultas (Modul A, dari SDI).
CREATE TABLE faculties (
    id uuid DEFAULT gen_random_uuid() NOT NULL,
    name character varying(100) NOT NULL,                               -- nama fakultas
    sdi_faculty_id character varying(64),
    abbreviation character varying(20) DEFAULT ''::character varying NOT NULL
);
ALTER TABLE ONLY faculties
    ADD CONSTRAINT faculties_name_key UNIQUE (name);
ALTER TABLE ONLY faculties
    ADD CONSTRAINT faculties_pkey PRIMARY KEY (id);
ALTER TABLE ONLY faculties
    ADD CONSTRAINT faculties_sdi_faculty_id_unique UNIQUE (sdi_faculty_id);

-- prodi: Program studi (Modul A). Sumber prodi di server: ModulBSeeder (10 prodi, 4 fakultas).
CREATE TABLE prodi (
    id uuid DEFAULT gen_random_uuid() NOT NULL,
    faculty_id uuid,                                                    -- fakultas induk (dipakai pembatasan Dekan)
    name character varying(100) NOT NULL,
    kode character varying(20),                                         -- kode singkat, mis. S1-IF, S-TRPL (sama dengan ModulBSeeder)
    jenjang character varying(10),
    is_active boolean DEFAULT true NOT NULL,                            -- prodi nonaktif tidak ikut AMI
    source character varying(10) DEFAULT 'API'::character varying NOT NULL,
    CONSTRAINT chk_prodi_jenjang CHECK (jenjang IN ('D3', 'D4', 'S1'))
);
ALTER TABLE ONLY prodi
    ADD CONSTRAINT prodi_kode_key UNIQUE (kode);
ALTER TABLE ONLY prodi
    ADD CONSTRAINT prodi_pkey PRIMARY KEY (id);

-- users: Akun KSDAS (Modul A). Akun SDI dicatat di sini saat login.
CREATE TABLE users (
    id uuid DEFAULT gen_random_uuid() NOT NULL,
    email character varying(100) NOT NULL,
    password_hash character varying(255) NOT NULL,
    role_id integer,                                                    -- peran KSDAS, dibaca ProdiScope
    faculty_id uuid,                                                    -- lingkup Dekan
    prodi_id uuid,                                                      -- lingkup Kaprodi
    is_active boolean DEFAULT false,                                    -- akun nonaktif ditolak di semua data Modul C (H7)
    created_at timestamp without time zone DEFAULT CURRENT_TIMESTAMP,
    sso_user_id character varying(64),                                  -- id akun SDI (login OpenID Connect)
    name character varying(150) DEFAULT ''::character varying NOT NULL,
    "position" character varying(100) DEFAULT ''::character varying NOT NULL,
    study_program_id bigint,
    term_start date,
    term_end date,
    status character varying(10) DEFAULT 'Enrolled'::character varying NOT NULL,
    cis_active boolean DEFAULT true NOT NULL,
    theme_pref character varying(5) DEFAULT 'light'::character varying NOT NULL,
    nim character varying(32),
    username character varying(100),
    akses text,
    peran character varying(50) DEFAULT 'pegawai'::character varying NOT NULL,
    scope character varying(100),
    cakupan character varying(150),
    is_master_admin boolean DEFAULT false NOT NULL,                     -- Master Admin: tidak dibatasi prodi
    updated_at timestamp(0) without time zone DEFAULT CURRENT_TIMESTAMP
);
ALTER TABLE ONLY users
    ADD CONSTRAINT users_email_key UNIQUE (email);
ALTER TABLE ONLY users
    ADD CONSTRAINT users_nim_unique UNIQUE (nim);
ALTER TABLE ONLY users
    ADD CONSTRAINT users_pkey PRIMARY KEY (id);
ALTER TABLE ONLY users
    ADD CONSTRAINT users_sso_user_id_unique UNIQUE (sso_user_id);
ALTER TABLE ONLY users
    ADD CONSTRAINT users_username_unique UNIQUE (username);

-- notifications: Notifikasi lonceng (Modul A). Modul C menulis notifikasi komentar.
CREATE TABLE notifications (
    id uuid DEFAULT gen_random_uuid() NOT NULL,
    user_id uuid,
    title character varying(100) NOT NULL,
    message text NOT NULL,
    type character varying(50) NOT NULL,                               -- Modul C: KOMENTAR_BARU | KOMENTAR_DIBACA | KOMENTAR_DITINDAKLANJUTI
    is_read boolean DEFAULT false,
    created_at timestamp without time zone DEFAULT CURRENT_TIMESTAMP,
    notification_key character varying(191),
    document_id uuid,
    comment_id uuid,                                                   -- komentar ketidaksesuaian terkait (tanpa FK; lonceng memuat yang belum ditindaklanjuti, N8)
    naskah_id bigint                                                   -- naskah terkait, untuk tautan dari lonceng
);
ALTER TABLE ONLY notifications
    ADD CONSTRAINT notifications_notification_key_unique UNIQUE (notification_key);
ALTER TABLE ONLY notifications
    ADD CONSTRAINT notifications_pkey PRIMARY KEY (id);
CREATE INDEX idx_notifications_naskah_id ON notifications USING btree (naskah_id) WHERE (naskah_id IS NOT NULL);
CREATE INDEX notifications_comment_id_index ON notifications USING btree (comment_id);
CREATE INDEX notifications_document_id_index ON notifications USING btree (document_id);

-- audit_logs: Jejak audit (Modul A). Modul C mencatat penolakan akses dan tindak lanjut komentar.
CREATE SEQUENCE audit_logs_seq_seq   -- nomor urut log (tidak OWNED BY, sama dengan migration 2026_12_08_000001)
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;
CREATE TABLE audit_logs (
    id uuid DEFAULT gen_random_uuid() NOT NULL,
    user_id uuid,
    action character varying(255) NOT NULL,                             -- Modul C: ACCESS_DENIED, COMMENT_CREATE, COMMENT_FOLLOW_UP, ...
    entity_name character varying(100),
    entity_id character varying(100),
    ip_address character varying(45),
    created_at timestamp without time zone DEFAULT CURRENT_TIMESTAMP,
    seq bigint DEFAULT nextval('audit_logs_seq_seq'::regclass),
    entity_affected character varying(100) DEFAULT ''::character varying NOT NULL,  -- Modul C: ami_results, accreditation_reports, benefits, evidence_files, comments
    old_value json,
    new_value json,                                                     -- detail, mis. {action, status: 403, login_id} untuk penolakan (H5, N11)
    integrity_hash character varying(64) DEFAULT ''::character varying NOT NULL
);
ALTER TABLE ONLY audit_logs
    ADD CONSTRAINT audit_logs_pkey PRIMARY KEY (id);

-- provinsi: Provinsi dan negara untuk peta (Modul A).
CREATE TABLE provinsi (
    kode character varying(10) NOT NULL,
    nama character varying(100) NOT NULL,
    ibu_kota character varying(100) NOT NULL,
    latitude numeric(9,6) NOT NULL,                                     -- titik pin peta bila mitra tanpa koordinat
    longitude numeric(9,6) NOT NULL,
    lingkup character varying(20) DEFAULT 'nasional'::character varying NOT NULL,  -- nasional | internasional (peta dibedakan)
    CONSTRAINT chk_provinsi_lingkup CHECK (lingkup IN ('nasional', 'internasional'))
);
ALTER TABLE ONLY provinsi
    ADD CONSTRAINT provinsi_nama_key UNIQUE (nama);
ALTER TABLE ONLY provinsi
    ADD CONSTRAINT provinsi_pkey PRIMARY KEY (kode);

-- ======================================================================
-- 4. TABEL ACUAN MODUL B (dibaca Modul C, dikelola Modul B)
-- ======================================================================


-- mitra: Mitra kerja sama (Modul B).
CREATE TABLE mitra (
    id bigint NOT NULL,
    nama character varying(255) NOT NULL,
    asal_mitra character varying(20),                                   -- skala mitra untuk IND-1..IND-3: Internasional | Nasional | Lokal/Wilayah
    bidang_mitra character varying(20),
    dibuat_pada timestamp(0) without time zone DEFAULT CURRENT_TIMESTAMP NOT NULL,
    diubah_pada timestamp(0) without time zone DEFAULT CURRENT_TIMESTAMP NOT NULL,
    provinsi_kode character varying(10),
    alamat text,
    negara character varying(100),
    aktif boolean DEFAULT true NOT NULL,                                -- hanya mitra aktif tampil di peta
    latitude numeric(10,7),                                             -- koordinat pin peta Analisis
    longitude numeric(10,7),
    CONSTRAINT chk_mitra_asal CHECK (((asal_mitra IS NULL) OR asal_mitra IN ('Internasional', 'Nasional', 'Lokal/Wilayah', 'Lokal'))),
    CONSTRAINT chk_mitra_bidang CHECK (((bidang_mitra IS NULL) OR bidang_mitra IN ('Pendidikan', 'Industri', 'Pemerintah', 'Lembaga', 'Organisasi', 'Yayasan', 'UMKM', 'Lainnya')))
);
CREATE SEQUENCE mitra_id_seq
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;
ALTER SEQUENCE mitra_id_seq OWNED BY mitra.id;
ALTER TABLE ONLY mitra ALTER COLUMN id SET DEFAULT nextval('mitra_id_seq'::regclass);
ALTER TABLE ONLY mitra
    ADD CONSTRAINT mitra_pkey PRIMARY KEY (id);
CREATE INDEX idx_mitra_nama_trgm ON mitra USING gin (nama public.gin_trgm_ops);
CREATE INDEX idx_mitra_provinsi ON mitra USING btree (provinsi_kode);
CREATE UNIQUE INDEX uq_mitra_nama_norm ON mitra USING btree (lower(btrim((nama)::text)));

-- naskah: Naskah MoU/PKS/IA (Modul B). Sumber utama Analisis, AMI, dan Laporan Dikti.
CREATE TABLE naskah (
    id bigint NOT NULL,
    kode_dokumen character varying(16) GENERATED ALWAYS AS (('DOC-'::text || lpad((id)::text, GREATEST(2, length((id)::text)), '0'::text))) STORED NOT NULL,
    jenis character varying(3) NOT NULL,                                -- MoU | PKS | IA
    induk_id bigint,                                                    -- PKS/IA -> naskah induk; MoU dengan turunan dihitung IND-6
    perpanjangan_dari_id bigint,
    mitra_id bigint,
    nomor_dokumen character varying(150),
    judul text,
    tgl_mulai date,
    tgl_berakhir date,
    tingkat character varying(10),
    is_magang boolean DEFAULT false NOT NULL,                           -- dihitung sebagai MBKM untuk IND-4
    penandatangan_itdel character varying(150),
    penandatangan_mitra character varying(150),
    berkas_pdf_path character varying(255),
    berkas_lampiran_path character varying(500),
    status character varying(10) DEFAULT 'Draft'::character varying NOT NULL,  -- Draft tidak dihitung di Analisis, AMI, maupun ekspor
    label_draf character varying(15),
    alasan_tetap_simpan text,
    dibuat_oleh bigint NOT NULL,                                        -- FK ke pengguna (Modul B) tidak ditulis di file ini
    dibuat_pada timestamp(0) without time zone DEFAULT CURRENT_TIMESTAMP NOT NULL,
    diubah_pada timestamp(0) without time zone DEFAULT CURRENT_TIMESTAMP NOT NULL,
    is_pembelajaran_luar_kampus boolean DEFAULT false NOT NULL,
    is_tanpa_batas_waktu boolean DEFAULT false NOT NULL,                -- naskah tanpa tanggal berakhir tetap aktif
    CONSTRAINT chk_naskah_ia_terbit_wajib_induk CHECK ((((jenis)::text <> 'IA'::text) OR ((status)::text = 'Draft'::text) OR (induk_id IS NOT NULL))),
    CONSTRAINT chk_naskah_jenis CHECK (jenis IN ('MoU', 'PKS', 'IA')),
    CONSTRAINT chk_naskah_label_draf CHECK (((label_draf IS NULL) OR label_draf IN ('Perlu PDF', 'Belum lengkap'))),
    CONSTRAINT chk_naskah_label_hanya_draft CHECK ((((status)::text = 'Draft'::text) OR (label_draf IS NULL))),
    CONSTRAINT chk_naskah_mou_tanpa_induk CHECK ((((jenis)::text <> 'MoU'::text) OR (induk_id IS NULL))),
    CONSTRAINT chk_naskah_status CHECK (status IN ('Draft', 'Aktif', 'Nonaktif')),
    CONSTRAINT chk_naskah_tanggal CHECK (((tgl_berakhir IS NULL) OR (tgl_mulai IS NULL) OR (tgl_berakhir >= tgl_mulai))),
    CONSTRAINT chk_naskah_terbit_wajib CHECK ((((status)::text = 'Draft'::text) OR ((mitra_id IS NOT NULL) AND (nomor_dokumen IS NOT NULL) AND (judul IS NOT NULL) AND (tgl_mulai IS NOT NULL) AND (tingkat IS NOT NULL) AND (berkas_pdf_path IS NOT NULL)))),
    CONSTRAINT chk_naskah_tingkat CHECK (((tingkat IS NULL) OR tingkat IN ('Institusi', 'Unit')))
);
CREATE SEQUENCE naskah_id_seq
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;
ALTER SEQUENCE naskah_id_seq OWNED BY naskah.id;
ALTER TABLE ONLY naskah ALTER COLUMN id SET DEFAULT nextval('naskah_id_seq'::regclass);
ALTER TABLE ONLY naskah
    ADD CONSTRAINT naskah_kode_dokumen_key UNIQUE (kode_dokumen);
ALTER TABLE ONLY naskah
    ADD CONSTRAINT naskah_pkey PRIMARY KEY (id);
CREATE INDEX idx_naskah_duplikat_judul ON naskah USING btree (jenis, mitra_id, lower(judul), tgl_mulai);
CREATE INDEX idx_naskah_duplikat_nomor ON naskah USING btree (jenis, lower((nomor_dokumen)::text));
CREATE INDEX idx_naskah_induk_id ON naskah USING btree (induk_id);
CREATE INDEX idx_naskah_jenis_status ON naskah USING btree (jenis, status);
CREATE INDEX idx_naskah_judul_trgm ON naskah USING gin (judul public.gin_trgm_ops);
CREATE INDEX idx_naskah_mitra_id ON naskah USING btree (mitra_id);
CREATE INDEX idx_naskah_nomor_trgm ON naskah USING gin (nomor_dokumen public.gin_trgm_ops);
CREATE INDEX idx_naskah_tgl_berakhir ON naskah USING btree (tgl_berakhir);
CREATE INDEX idx_naskah_tgl_berakhir_aktif ON naskah USING btree (tgl_berakhir) WHERE ((status)::text = 'Aktif'::text);
CREATE INDEX idx_naskah_tgl_mulai ON naskah USING btree (tgl_mulai);
CREATE UNIQUE INDEX uq_naskah_perpanjangan_dari_id ON naskah USING btree (perpanjangan_dari_id) WHERE (perpanjangan_dari_id IS NOT NULL);

-- naskah_prodi: Prodi pelaksana naskah (Modul B, diisi trigger dari naskah_unit).
CREATE TABLE naskah_prodi (
    naskah_id bigint NOT NULL,
    prodi_id uuid NOT NULL,                                             -- prodi pelaksana; dasar pembatasan Kaprodi/Dekan (ProdiScope)
    peran_prodi character varying(50) DEFAULT 'PELAKSANA_UTAMA'::character varying NOT NULL,
    jumlah_partisipan integer,
    CONSTRAINT chk_naskah_prodi_partisipan CHECK (((jumlah_partisipan IS NULL) OR (jumlah_partisipan >= 0)))
);
ALTER TABLE ONLY naskah_prodi
    ADD CONSTRAINT naskah_prodi_pkey PRIMARY KEY (naskah_id, prodi_id);
CREATE INDEX idx_naskah_prodi_prodi ON naskah_prodi USING btree (prodi_id);

-- naskah_tridharma: Kategori Tri Dharma naskah (Modul B).
CREATE TABLE naskah_tridharma (
    naskah_id bigint NOT NULL,
    tridharma character varying(12) NOT NULL,                           -- naskah tanpa Tri Dharma tidak dihitung di AMI dan Laporan Dikti (keputusan PM 14/12)
    CONSTRAINT chk_naskah_tridharma CHECK (tridharma IN ('Pendidikan', 'Penelitian', 'PKM'))
);
ALTER TABLE ONLY naskah_tridharma
    ADD CONSTRAINT naskah_tridharma_pkey PRIMARY KEY (naskah_id, tridharma);

-- ======================================================================
-- 5. TABEL MILIK MODUL C
-- ======================================================================


-- academic_years: Tahun akademik. Dibuat otomatis sampai TA berjalan (N16).
CREATE TABLE academic_years (
    id integer NOT NULL,
    name character varying(20) NOT NULL,                             -- format 2025/2026
    start_date date NOT NULL,                                        -- TA dimulai 1 Agustus
    end_date date NOT NULL,                                          -- TA berakhir 31 Juli
    is_current boolean DEFAULT false,                                -- tidak dipakai; TA berjalan dihitung dari tanggal hari ini
    CONSTRAINT academic_years_check CHECK ((end_date > start_date))
);
CREATE SEQUENCE academic_years_id_seq
    AS integer
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;
ALTER SEQUENCE academic_years_id_seq OWNED BY academic_years.id;
ALTER TABLE ONLY academic_years ALTER COLUMN id SET DEFAULT nextval('academic_years_id_seq'::regclass);
ALTER TABLE ONLY academic_years
    ADD CONSTRAINT academic_years_name_key UNIQUE (name);
ALTER TABLE ONLY academic_years
    ADD CONSTRAINT academic_years_pkey PRIMARY KEY (id);

-- ami_indicators: 6 indikator SPMI/AMI beserta target (data awal di bagian 6).
CREATE TABLE ami_indicators (
    id integer NOT NULL,
    code character varying(20) NOT NULL,                                -- IND-1 .. IND-6
    name character varying(200) NOT NULL,
    description text,
    formula_note text,
    unit character varying(30) DEFAULT 'jumlah'::character varying,     -- jumlah | persen
    sort_order integer DEFAULT 0,
    target_value numeric(12,2),                                         -- NULL = belum ada target, dianggap belum tercapai
    target_operator character varying(2) DEFAULT '>='::character varying NOT NULL,  -- IND-5 memakai '>' (tren harus naik), lainnya '>='
    CONSTRAINT chk_ami_target_operator CHECK (target_operator IN ('>=', '<=', '>', '<'))
);
CREATE SEQUENCE ami_indicators_id_seq
    AS integer
    START WITH 1
    INCREMENT BY 1
    NO MINVALUE
    NO MAXVALUE
    CACHE 1;
ALTER SEQUENCE ami_indicators_id_seq OWNED BY ami_indicators.id;
ALTER TABLE ONLY ami_indicators ALTER COLUMN id SET DEFAULT nextval('ami_indicators_id_seq'::regclass);
ALTER TABLE ONLY ami_indicators
    ADD CONSTRAINT ami_indicators_code_key UNIQUE (code);
ALTER TABLE ONLY ami_indicators
    ADD CONSTRAINT ami_indicators_pkey PRIMARY KEY (id);

-- ami_results: Hasil 6 indikator per prodi atau institusi per TA. Impor ulang/hitung ulang menimpa data lama.
CREATE TABLE ami_results (
    id uuid DEFAULT gen_random_uuid() NOT NULL,
    prodi_id uuid,                                                      -- NULL bila lingkup_data = INSTITUSI
    academic_year_id integer NOT NULL,
    indicator_id integer NOT NULL,
    value numeric(12,2),                                                -- NULL = tanpa pembanding, tampil "–" (N3)
    numerator numeric(12,2),                                            -- pembilang untuk indikator persentase
    denominator numeric(12,2),
    calculated_at timestamp without time zone DEFAULT CURRENT_TIMESTAMP,
    calculated_by uuid,                                                 -- admin yang mengimpor/menghitung; NULL bila dari jadwal harian (M4)
    lingkup_data character varying(20) DEFAULT 'PRODI'::character varying NOT NULL,  -- PRODI | INSTITUSI
    is_tercapai boolean DEFAULT false NOT NULL,
    sumber character varying(20) DEFAULT 'IMPOR'::character varying NOT NULL,  -- IMPOR (Excel) | KALKULASI (ami:hitung)
    CONSTRAINT chk_ami_lingkup CHECK (lingkup_data IN ('PRODI', 'INSTITUSI')),
    CONSTRAINT chk_ami_lingkup_prodi CHECK (((((lingkup_data)::text = 'INSTITUSI'::text) AND (prodi_id IS NULL)) OR (((lingkup_data)::text = 'PRODI'::text) AND (prodi_id IS NOT NULL)))),
    CONSTRAINT chk_ami_sumber CHECK (sumber IN ('IMPOR', 'KALKULASI'))
);
ALTER TABLE ONLY ami_results
    ADD CONSTRAINT ami_results_pkey PRIMARY KEY (id);
ALTER TABLE ONLY ami_results
    ADD CONSTRAINT uq_ami_results_lingkup UNIQUE NULLS NOT DISTINCT (lingkup_data, prodi_id, academic_year_id, indicator_id);
CREATE INDEX idx_ami_results_prodi_tahun ON ami_results USING btree (prodi_id, academic_year_id);

-- ami_result_documents: Naskah yang menjadi dasar satu hasil AMI.
CREATE TABLE ami_result_documents (
    result_id uuid NOT NULL,   -- naskah yang dihitung untuk satu hasil (drill-down "Lihat bukti")
    naskah_id bigint NOT NULL
);
ALTER TABLE ONLY ami_result_documents
    ADD CONSTRAINT ami_result_documents_pkey PRIMARY KEY (result_id, naskah_id);

-- document_year_carryovers: Naskah multi-tahun yang terbawa ke TA berikutnya.
CREATE TABLE document_year_carryovers (
    id uuid DEFAULT gen_random_uuid() NOT NULL,
    naskah_id bigint NOT NULL,
    prodi_id uuid NOT NULL,
    academic_year_id integer NOT NULL,                                -- TA tujuan: naskah multi-tahun yang masih aktif ikut dihitung
    source_year_id integer,                                           -- TA asal naskah
    is_auto boolean DEFAULT true,                                     -- dibuat otomatis oleh kalkulasi AMI
    created_at timestamp without time zone DEFAULT CURRENT_TIMESTAMP
);
ALTER TABLE ONLY document_year_carryovers
    ADD CONSTRAINT document_year_carryovers_naskah_id_prodi_id_academic_year_i_key UNIQUE (naskah_id, prodi_id, academic_year_id);
ALTER TABLE ONLY document_year_carryovers
    ADD CONSTRAINT document_year_carryovers_pkey PRIMARY KEY (id);

-- benefits: Bukti manfaat nyata naskah IA (US-2.15).
CREATE TABLE benefits (
    id uuid DEFAULT gen_random_uuid() NOT NULL,
    naskah_id bigint,                                                   -- naskah IA (manfaat nyata, US-2.15)
    prodi_id uuid,
    kegiatan_id bigint,                                                 -- SISA: tabel kegiatan sudah dihapus (N9 ditunda PM); tidak diisi
    benefit_type character varying(50) NOT NULL,                        -- MAGANG | FASILITAS | KUNJUNGAN | KULIAH_TAMU | RISET | BEASISWA | LAINNYA
    description text NOT NULL,
    quantity numeric(12,2),
    unit character varying(30),
    academic_year_id integer,
    created_by uuid,
    created_at timestamp without time zone DEFAULT CURRENT_TIMESTAMP,
    tanggal_manfaat date,                                               -- menentukan TA manfaat
    updated_by uuid,
    updated_at timestamp without time zone DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT chk_benefits_type CHECK (benefit_type IN ('MAGANG', 'FASILITAS', 'KUNJUNGAN', 'KULIAH_TAMU', 'RISET', 'BEASISWA', 'LAINNYA'))
);
ALTER TABLE ONLY benefits
    ADD CONSTRAINT benefits_pkey PRIMARY KEY (id);
CREATE INDEX idx_benefits_kegiatan ON benefits USING btree (kegiatan_id);
CREATE INDEX idx_benefits_naskah ON benefits USING btree (naskah_id);

-- evidence_files: Berkas bukti dan laporan tindak lanjut sebuah manfaat.
CREATE TABLE evidence_files (
    id uuid DEFAULT gen_random_uuid() NOT NULL,
    kegiatan_id bigint,                                                 -- SISA: tidak diisi (lihat benefits.kegiatan_id)
    benefit_id uuid,                                                    -- manfaat pemilik berkas
    file_name character varying(255) NOT NULL,
    file_url text NOT NULL,                                             -- path di storage lokal, atau URL bila is_tautan
    mime_type character varying(100),
    uploaded_by uuid,
    created_at timestamp without time zone DEFAULT CURRENT_TIMESTAMP,
    jenis_bukti character varying(30) DEFAULT 'BUKTI_PENDUKUNG'::character varying NOT NULL,  -- BUKTI_PENDUKUNG | LAPORAN_TINDAK_LANJUT (unduhan dibatasi per peran, N22)
    is_tautan boolean DEFAULT false NOT NULL,
    ukuran bigint,                                                      -- byte
    CONSTRAINT chk_evidence_jenis CHECK (jenis_bukti IN ('BUKTI_PENDUKUNG', 'LAPORAN_TINDAK_LANJUT')),
    CONSTRAINT chk_evidence_ukuran CHECK (((ukuran IS NULL) OR (ukuran >= 0))),
    CONSTRAINT evidence_files_check CHECK (((kegiatan_id IS NOT NULL) OR (benefit_id IS NOT NULL)))
);
ALTER TABLE ONLY evidence_files
    ADD CONSTRAINT evidence_files_pkey PRIMARY KEY (id);
CREATE INDEX idx_evidence_benefit ON evidence_files USING btree (benefit_id);
CREATE INDEX idx_evidence_kegiatan ON evidence_files USING btree (kegiatan_id);

-- comments: Komentar ketidaksesuaian naskah (US-5.4).
CREATE TABLE comments (
    id uuid DEFAULT gen_random_uuid() NOT NULL,
    user_id uuid,                                                       -- pelapor (pemilik komentar)
    naskah_id bigint,                                                   -- naskah yang dikomentari
    content text NOT NULL,
    created_at timestamp without time zone DEFAULT CURRENT_TIMESTAMP,
    updated_at timestamp without time zone DEFAULT CURRENT_TIMESTAMP,
    status character varying(20) DEFAULT 'MENUNGGU'::character varying NOT NULL,  -- MENUNGGU -> DIBACA -> DITINDAKLANJUTI; ubah/hapus pemilik hanya saat MENUNGGU (M7)
    dibaca_oleh uuid,
    dibaca_pada timestamp without time zone,
    jenis_ketidaksesuaian character varying(60),                        -- pilihan di form komentar
    bagian_naskah character varying(60),                                -- bagian naskah yang salah
    ditindaklanjuti_oleh uuid,
    ditindaklanjuti_pada timestamp without time zone,
    reply_message text,                                                 -- balasan admin saat menindaklanjuti (juga dari halaman Modul A, M6)
    nilai_seharusnya character varying(500),                            -- opsional, maks. 500 karakter (H9)
    CONSTRAINT chk_comments_status CHECK (status IN ('MENUNGGU', 'DIBACA', 'DITINDAKLANJUTI'))
);
ALTER TABLE ONLY comments
    ADD CONSTRAINT comments_pkey PRIMARY KEY (id);
CREATE INDEX idx_comments_naskah ON comments USING btree (naskah_id, created_at);

-- export_logs: Log setiap ekspor Excel dan Laporan Dikti.
CREATE TABLE export_logs (
    id uuid DEFAULT gen_random_uuid() NOT NULL,
    user_id uuid,                                                       -- NULL bila akun tidak ada di tabel users (master admin, akun demo)
    export_type character varying(50) NOT NULL,
    filters jsonb DEFAULT '{}'::jsonb,                                  -- filter ekspor; filters.login = {id, name} bila user_id NULL (M9); filters.documentIds = id dari daftar (N14)
    row_count integer DEFAULT 0,                                        -- jumlah baris di file
    created_at timestamp without time zone DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT chk_export_type CHECK (export_type IN ('EXCEL_NASKAH', 'EXCEL_AMI', 'LAPORAN_DIKTI'))
);
ALTER TABLE ONLY export_logs
    ADD CONSTRAINT export_logs_pkey PRIMARY KEY (id);
CREATE INDEX idx_export_logs_user ON export_logs USING btree (user_id);

-- accreditation_reports: Arsip Laporan Dikti per prodi dan TA (S5-05).
CREATE TABLE accreditation_reports (
    id uuid DEFAULT gen_random_uuid() NOT NULL,
    prodi_id uuid NOT NULL,
    academic_year_id integer NOT NULL,
    report_data jsonb DEFAULT '{}'::jsonb NOT NULL,                     -- isi Laporan Dikti (tabel 1.a-1.c)
    missing_fields jsonb DEFAULT '[]'::jsonb,                           -- isian kosong, ditandai kuning di Excel
    is_complete boolean DEFAULT false,
    file_url text,                                                      -- tidak dipakai; berkas dibuat ulang saat diunduh
    generated_by uuid,                                                  -- admin/kaprodi pembuat laporan
    generated_at timestamp without time zone DEFAULT CURRENT_TIMESTAMP
);
ALTER TABLE ONLY accreditation_reports
    ADD CONSTRAINT accreditation_reports_pkey PRIMARY KEY (id);

-- ======================================================================
-- 6. RELASI (FOREIGN KEY)
-- ======================================================================

-- Ditulis setelah semua tabel dibuat. naskah_dibuat_oleh_fkey (naskah.dibuat_oleh -> pengguna, Modul B) sengaja tidak ditulis.

-- prodi
ALTER TABLE ONLY prodi
    ADD CONSTRAINT prodi_faculty_id_fkey FOREIGN KEY (faculty_id) REFERENCES faculties(id) ON DELETE CASCADE;

-- users
ALTER TABLE ONLY users
    ADD CONSTRAINT users_faculty_id_fkey FOREIGN KEY (faculty_id) REFERENCES faculties(id) ON DELETE SET NULL;
ALTER TABLE ONLY users
    ADD CONSTRAINT users_prodi_id_fkey FOREIGN KEY (prodi_id) REFERENCES prodi(id) ON DELETE SET NULL;
ALTER TABLE ONLY users
    ADD CONSTRAINT users_role_id_fkey FOREIGN KEY (role_id) REFERENCES roles(id);

-- notifications
ALTER TABLE ONLY notifications
    ADD CONSTRAINT notifications_naskah_id_fkey FOREIGN KEY (naskah_id) REFERENCES naskah(id) ON DELETE CASCADE;
ALTER TABLE ONLY notifications
    ADD CONSTRAINT notifications_user_id_fkey FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE;

-- audit_logs
ALTER TABLE ONLY audit_logs
    ADD CONSTRAINT audit_logs_user_id_fkey FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE SET NULL;

-- mitra
ALTER TABLE ONLY mitra
    ADD CONSTRAINT mitra_provinsi_kode_fkey FOREIGN KEY (provinsi_kode) REFERENCES provinsi(kode) ON DELETE SET NULL;

-- naskah
ALTER TABLE ONLY naskah
    ADD CONSTRAINT naskah_induk_id_fkey FOREIGN KEY (induk_id) REFERENCES naskah(id) ON DELETE RESTRICT;
ALTER TABLE ONLY naskah
    ADD CONSTRAINT naskah_mitra_id_fkey FOREIGN KEY (mitra_id) REFERENCES mitra(id) ON DELETE RESTRICT;
ALTER TABLE ONLY naskah
    ADD CONSTRAINT naskah_perpanjangan_dari_id_fkey FOREIGN KEY (perpanjangan_dari_id) REFERENCES naskah(id) ON DELETE RESTRICT;

-- naskah_prodi
ALTER TABLE ONLY naskah_prodi
    ADD CONSTRAINT naskah_prodi_naskah_id_fkey FOREIGN KEY (naskah_id) REFERENCES naskah(id) ON DELETE CASCADE;
ALTER TABLE ONLY naskah_prodi
    ADD CONSTRAINT naskah_prodi_prodi_id_fkey FOREIGN KEY (prodi_id) REFERENCES prodi(id) ON DELETE CASCADE;

-- naskah_tridharma
ALTER TABLE ONLY naskah_tridharma
    ADD CONSTRAINT naskah_tridharma_naskah_id_fkey FOREIGN KEY (naskah_id) REFERENCES naskah(id) ON DELETE CASCADE;

-- ami_results
ALTER TABLE ONLY ami_results
    ADD CONSTRAINT ami_results_academic_year_id_fkey FOREIGN KEY (academic_year_id) REFERENCES academic_years(id) ON DELETE RESTRICT;
ALTER TABLE ONLY ami_results
    ADD CONSTRAINT ami_results_calculated_by_fkey FOREIGN KEY (calculated_by) REFERENCES users(id) ON DELETE SET NULL;
ALTER TABLE ONLY ami_results
    ADD CONSTRAINT ami_results_indicator_id_fkey FOREIGN KEY (indicator_id) REFERENCES ami_indicators(id) ON DELETE RESTRICT;
ALTER TABLE ONLY ami_results
    ADD CONSTRAINT ami_results_prodi_id_fkey FOREIGN KEY (prodi_id) REFERENCES prodi(id) ON DELETE CASCADE;

-- ami_result_documents
ALTER TABLE ONLY ami_result_documents
    ADD CONSTRAINT ami_result_documents_naskah_id_fkey FOREIGN KEY (naskah_id) REFERENCES naskah(id) ON DELETE CASCADE;
ALTER TABLE ONLY ami_result_documents
    ADD CONSTRAINT ami_result_documents_result_id_fkey FOREIGN KEY (result_id) REFERENCES ami_results(id) ON DELETE CASCADE;

-- document_year_carryovers
ALTER TABLE ONLY document_year_carryovers
    ADD CONSTRAINT document_year_carryovers_academic_year_id_fkey FOREIGN KEY (academic_year_id) REFERENCES academic_years(id) ON DELETE RESTRICT;
ALTER TABLE ONLY document_year_carryovers
    ADD CONSTRAINT document_year_carryovers_naskah_id_fkey FOREIGN KEY (naskah_id) REFERENCES naskah(id) ON DELETE CASCADE;
ALTER TABLE ONLY document_year_carryovers
    ADD CONSTRAINT document_year_carryovers_prodi_id_fkey FOREIGN KEY (prodi_id) REFERENCES prodi(id) ON DELETE CASCADE;
ALTER TABLE ONLY document_year_carryovers
    ADD CONSTRAINT document_year_carryovers_source_year_id_fkey FOREIGN KEY (source_year_id) REFERENCES academic_years(id) ON DELETE SET NULL;

-- benefits
ALTER TABLE ONLY benefits
    ADD CONSTRAINT benefits_academic_year_id_fkey FOREIGN KEY (academic_year_id) REFERENCES academic_years(id) ON DELETE SET NULL;
ALTER TABLE ONLY benefits
    ADD CONSTRAINT benefits_created_by_fkey FOREIGN KEY (created_by) REFERENCES users(id) ON DELETE SET NULL;
ALTER TABLE ONLY benefits
    ADD CONSTRAINT benefits_naskah_id_fkey FOREIGN KEY (naskah_id) REFERENCES naskah(id) ON DELETE CASCADE;
ALTER TABLE ONLY benefits
    ADD CONSTRAINT benefits_prodi_id_fkey FOREIGN KEY (prodi_id) REFERENCES prodi(id) ON DELETE SET NULL;
ALTER TABLE ONLY benefits
    ADD CONSTRAINT benefits_updated_by_fkey FOREIGN KEY (updated_by) REFERENCES users(id) ON DELETE SET NULL;

-- evidence_files
ALTER TABLE ONLY evidence_files
    ADD CONSTRAINT evidence_files_benefit_id_fkey FOREIGN KEY (benefit_id) REFERENCES benefits(id) ON DELETE CASCADE;
ALTER TABLE ONLY evidence_files
    ADD CONSTRAINT evidence_files_uploaded_by_fkey FOREIGN KEY (uploaded_by) REFERENCES users(id) ON DELETE SET NULL;

-- comments
ALTER TABLE ONLY comments
    ADD CONSTRAINT comments_dibaca_oleh_fkey FOREIGN KEY (dibaca_oleh) REFERENCES users(id) ON DELETE SET NULL;
ALTER TABLE ONLY comments
    ADD CONSTRAINT comments_ditindaklanjuti_oleh_fkey FOREIGN KEY (ditindaklanjuti_oleh) REFERENCES users(id) ON DELETE SET NULL;
ALTER TABLE ONLY comments
    ADD CONSTRAINT comments_naskah_id_fkey FOREIGN KEY (naskah_id) REFERENCES naskah(id) ON DELETE CASCADE;
ALTER TABLE ONLY comments
    ADD CONSTRAINT comments_user_id_fkey FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE;

-- export_logs
ALTER TABLE ONLY export_logs
    ADD CONSTRAINT export_logs_user_id_fkey FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE SET NULL;

-- accreditation_reports
ALTER TABLE ONLY accreditation_reports
    ADD CONSTRAINT accreditation_reports_academic_year_id_fkey FOREIGN KEY (academic_year_id) REFERENCES academic_years(id) ON DELETE RESTRICT;
ALTER TABLE ONLY accreditation_reports
    ADD CONSTRAINT accreditation_reports_generated_by_fkey FOREIGN KEY (generated_by) REFERENCES users(id) ON DELETE SET NULL;
ALTER TABLE ONLY accreditation_reports
    ADD CONSTRAINT accreditation_reports_prodi_id_fkey FOREIGN KEY (prodi_id) REFERENCES prodi(id) ON DELETE CASCADE;

-- ======================================================================
-- 7. VIEW MODUL C
-- ======================================================================


-- v_ami_status: Status AMI: TERCAPAI bila keenam indikator ada dan tercapai.
CREATE VIEW v_ami_status AS
 SELECT lingkup_data,
    prodi_id,
    academic_year_id,
    count(*) AS jumlah_indikator,
    count(*) FILTER (WHERE is_tercapai) AS jumlah_tercapai,
        CASE
            WHEN ((count(*) = ( SELECT count(*) AS count
               FROM ami_indicators)) AND bool_and(is_tercapai)) THEN 'TERCAPAI'::text
            ELSE 'BELUM_TERCAPAI'::text
        END AS status_ami,
    max(calculated_at) AS waktu_kalkulasi
   FROM ami_results r
  GROUP BY lingkup_data, prodi_id, academic_year_id;

-- v_ami_trend: Tren nilai indikator per TA untuk grafik.
CREATE VIEW v_ami_trend AS
 SELECT r.lingkup_data,
    r.prodi_id,
    COALESCE(p.name, 'Institusi'::character varying) AS prodi_name,
    i.code AS indicator_code,
    i.name AS indicator_name,
    ay.name AS academic_year,
    r.value,
    i.target_operator,
    i.target_value,
    r.is_tercapai
   FROM (((ami_results r
     LEFT JOIN prodi p ON ((p.id = r.prodi_id)))
     JOIN ami_indicators i ON ((i.id = r.indicator_id)))
     JOIN academic_years ay ON ((ay.id = r.academic_year_id)))
  ORDER BY r.lingkup_data, r.prodi_id, i.sort_order, ay.start_date;

-- ======================================================================
-- 8. DATA AWAL
-- ======================================================================
-- Peran (Modul A, RoleSeeder)
INSERT INTO roles (id, name) VALUES
    (1, 'admin'), (2, 'wr'), (3, 'dekan'), (4, 'kaprodi'), (5, 'dosen');
SELECT setval('roles_id_seq', 5, true);

-- 6 indikator AMI dan targetnya (Modul C)
INSERT INTO ami_indicators (id, code, name, description, formula_note, unit, sort_order, target_value, target_operator) VALUES
    (1, 'IND-1', 'Kerja sama internasional', 'Jumlah kerja sama dengan mitra berskala internasional pada TS.', 'COUNT naskah, mitra.asal_mitra = Internasional', 'jumlah', 1, 2.00, '>='),
    (2, 'IND-2', 'Kerja sama nasional', 'Jumlah kerja sama dengan mitra berskala nasional pada TS.', 'COUNT naskah, mitra.asal_mitra = Nasional', 'jumlah', 2, 6.00, '>='),
    (3, 'IND-3', 'Kerja sama wilayah/lokal', 'Jumlah kerja sama dengan mitra berskala lokal pada TS.', 'COUNT naskah, mitra.asal_mitra = Lokal/Wilayah', 'jumlah', 3, 2.00, '>='),
    (4, 'IND-4', 'Persentase mitra MBKM', 'Persentase mitra yang terlibat pembelajaran di luar kampus.', 'mitra unik (nama dinormalisasi) dengan naskah.is_magang (magang = MBKM) / seluruh mitra unik x 100', 'persen', 4, 17.00, '>='),
    (5, 'IND-5', 'Tren kerja sama aktif', 'Pertumbuhan jumlah kerja sama aktif dibanding TS sebelumnya.', '(jumlah TS - jumlah TS-1) / jumlah TS-1 x 100', 'persen', 5, 0.00, '>'),
    (6, 'IND-6', 'Persentase MoU ditindaklanjuti', 'Persentase MoU yang memiliki turunan PKS/IA.', 'MoU yang menjadi naskah.induk_id dari PKS/IA / seluruh MoU x 100', 'persen', 6, 45.00, '>=');
SELECT setval('ami_indicators_id_seq', 6, true);

-- Tahun akademik tidak perlu diisi: AcademicYearService::ensureUntilCurrent
-- membuatnya otomatis (1 Agustus - 31 Juli) sampai TA berjalan.
