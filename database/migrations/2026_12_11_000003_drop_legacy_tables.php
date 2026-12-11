<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Menghapus tabel rancangan awal yang tidak lagi dipakai oleh Modul A/B/C.
 *
 * Daftar ini mencakup seluruh 13 tabel yang disebutkan pada ERD lama:
 * 3 tabel impor awal, 4 tabel upload/validasi, 3 tabel kegiatan lama,
 * naskah_fakultas, refresh_tokens, dan personal_access_tokens.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (DB::getDriverName() !== 'pgsql') {
            return;
        }

        DB::unprepared(<<<'SQL'
            DROP TABLE IF EXISTS
                personal_access_tokens,
                refresh_tokens,
                import_batch,
                import_baris,
                masalah_import,
                berkas,
                pusat_ekstraksi,
                riwayat_validasi,
                unggah_batch,
                kegiatan,
                bukti,
                publikasi,
                naskah_fakultas
            CASCADE;
        SQL);
    }

    public function down(): void
    {
        if (DB::getDriverName() !== 'pgsql') {
            return;
        }

        DB::unprepared(<<<'SQL'
            CREATE TABLE IF NOT EXISTS refresh_tokens (
                id UUID PRIMARY KEY DEFAULT gen_random_uuid(),
                user_id UUID REFERENCES users(id) ON DELETE CASCADE,
                token TEXT NOT NULL,
                expires_at TIMESTAMP NOT NULL,
                created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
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

            CREATE TABLE IF NOT EXISTS naskah_fakultas (
                naskah_id BIGINT REFERENCES naskah(id) ON DELETE CASCADE,
                fakultas_id UUID REFERENCES faculties(id) ON DELETE CASCADE,
                PRIMARY KEY (naskah_id, fakultas_id)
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

            CREATE TABLE IF NOT EXISTS publikasi (
                id BIGINT GENERATED ALWAYS AS IDENTITY PRIMARY KEY,
                naskah_id BIGINT REFERENCES naskah(id) ON DELETE CASCADE,
                kegiatan_id BIGINT REFERENCES kegiatan(id) ON DELETE SET NULL,
                status status_publikasi_enum DEFAULT 'draft',
                url VARCHAR(500)
            );

            ALTER TABLE benefits DROP CONSTRAINT IF EXISTS benefits_kegiatan_id_fkey;
            ALTER TABLE benefits
                ADD CONSTRAINT benefits_kegiatan_id_fkey
                FOREIGN KEY (kegiatan_id) REFERENCES kegiatan(id) ON DELETE SET NULL;

            ALTER TABLE evidence_files DROP CONSTRAINT IF EXISTS evidence_files_kegiatan_id_fkey;
            ALTER TABLE evidence_files
                ADD CONSTRAINT evidence_files_kegiatan_id_fkey
                FOREIGN KEY (kegiatan_id) REFERENCES kegiatan(id) ON DELETE CASCADE;
        SQL);

        if (! Schema::hasTable('personal_access_tokens')) {
            Schema::create('personal_access_tokens', function (Blueprint $table) {
                $table->id();
                $table->morphs('tokenable');
                $table->text('name');
                $table->string('token', 64)->unique();
                $table->text('abilities')->nullable();
                $table->timestamp('last_used_at')->nullable();
                $table->timestamp('expires_at')->nullable()->index();
                $table->timestamps();
            });
        }
    }
};
