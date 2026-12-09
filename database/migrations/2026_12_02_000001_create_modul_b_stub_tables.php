<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Stub lokal tabel Modul A (pengguna, fakultas, prodi) + ekstensi pg_trgm.
     * Menggunakan CREATE TABLE IF NOT EXISTS agar aman bila Modul A sudah/akan membuatnya.
     */
    public function up(): void
    {
        DB::unprepared(<<<'SQL'
            CREATE EXTENSION IF NOT EXISTS pg_trgm;

            CREATE TABLE IF NOT EXISTS pengguna (
                id BIGSERIAL PRIMARY KEY,
                nama VARCHAR(150) NOT NULL,
                peran VARCHAR(20) NOT NULL
            );

            CREATE TABLE IF NOT EXISTS fakultas (
                id SERIAL PRIMARY KEY,
                kode VARCHAR(10) NOT NULL UNIQUE,
                nama VARCHAR(100) NOT NULL
            );

            CREATE TABLE IF NOT EXISTS modul_b_prodi (
                id SERIAL PRIMARY KEY,
                fakultas_id INTEGER NOT NULL REFERENCES fakultas(id) ON DELETE RESTRICT,
                kode VARCHAR(10) NOT NULL UNIQUE,
                nama VARCHAR(100) NOT NULL
            );
        SQL);
    }

    public function down(): void
    {
        // Stub Modul A tidak di-drop secara paksa di produksi bila dipakai modul lain;
        // hanya dibersihkan saat rollback penuh Modul B pada environment kosong.
        DB::unprepared(<<<'SQL'
            DROP TABLE IF EXISTS modul_b_prodi;
            DROP TABLE IF EXISTS fakultas;
            DROP TABLE IF EXISTS pengguna;
        SQL);
    }
};
