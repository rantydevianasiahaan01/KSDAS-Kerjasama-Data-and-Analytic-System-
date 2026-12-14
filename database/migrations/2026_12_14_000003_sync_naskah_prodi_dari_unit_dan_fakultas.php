<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Audit integrasi Modul C #10: naskah_prodi (dibaca laporan per prodi Modul C) dihitung ulang
 * dari naskah_unit, sumber kebenarannya.
 *
 *  - Unit dengan prodi       → prodi itu (jika sudah tertaut ke tabel prodi Modul A).
 *  - Unit fakultas saja      → semua prodi tertaut di fakultas itu (termasuk prodi yang dibuka belakangan).
 *  - Tingkat Institusi       → sengaja tidak disebar ke prodi; tetap dihitung di laporan INSTITUSI.
 *
 * Hitung ulang dipicu saat naskah_unit berubah dan saat modul_b_prodi ditambah/ditautkan/dipindah fakultas,
 * sehingga naskah yang dibuat sebelum prodinya tertaut ikut menyusul.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (DB::getDriverName() !== 'pgsql'
            || ! Schema::hasTable('naskah_prodi')
            || ! Schema::hasColumn('modul_b_prodi', 'prodi_uuid')) {
            return;
        }

        DB::unprepared(<<<'SQL'
            -- Prodi (UUID Modul A) yang seharusnya tercatat untuk satu naskah
            CREATE OR REPLACE FUNCTION fn_prodi_target_naskah(p_naskah_id BIGINT)
            RETURNS TABLE (prodi_id UUID) AS $$
                SELECT mbp.prodi_uuid
                FROM naskah_unit nu
                JOIN modul_b_prodi mbp ON mbp.id = nu.prodi_id
                WHERE nu.naskah_id = p_naskah_id AND mbp.prodi_uuid IS NOT NULL
                UNION
                SELECT mbp.prodi_uuid
                FROM naskah_unit nu
                JOIN modul_b_prodi mbp ON mbp.fakultas_id = nu.fakultas_id
                WHERE nu.naskah_id = p_naskah_id AND nu.prodi_id IS NULL AND mbp.prodi_uuid IS NOT NULL;
            $$ LANGUAGE sql STABLE;

            CREATE OR REPLACE FUNCTION fn_hitung_ulang_naskah_prodi(p_naskah_id BIGINT)
            RETURNS VOID AS $$
            BEGIN
                DELETE FROM naskah_prodi np
                WHERE np.naskah_id = p_naskah_id
                  AND np.prodi_id NOT IN (SELECT t.prodi_id FROM fn_prodi_target_naskah(p_naskah_id) t);

                IF EXISTS (SELECT 1 FROM naskah WHERE id = p_naskah_id) THEN
                    INSERT INTO naskah_prodi (naskah_id, prodi_id)
                    SELECT p_naskah_id, t.prodi_id FROM fn_prodi_target_naskah(p_naskah_id) t
                    ON CONFLICT DO NOTHING;
                END IF;
            END;
            $$ LANGUAGE plpgsql;

            -- Ganti trigger lama (hanya menyalin prodi yang sudah tertaut, tanpa fakultas)
            CREATE OR REPLACE FUNCTION fn_sync_naskah_unit_to_naskah_prodi()
            RETURNS TRIGGER AS $$
            BEGIN
                IF TG_OP <> 'INSERT' THEN
                    PERFORM fn_hitung_ulang_naskah_prodi(OLD.naskah_id);
                END IF;
                IF TG_OP = 'INSERT' OR (TG_OP = 'UPDATE' AND NEW.naskah_id <> OLD.naskah_id) THEN
                    PERFORM fn_hitung_ulang_naskah_prodi(NEW.naskah_id);
                END IF;
                RETURN NULL;
            END;
            $$ LANGUAGE plpgsql;

            DROP TRIGGER IF EXISTS trg_naskah_unit_sync_modul_c ON naskah_unit;
            CREATE TRIGGER trg_naskah_unit_sync_modul_c
            AFTER INSERT OR UPDATE OR DELETE ON naskah_unit
            FOR EACH ROW
            EXECUTE FUNCTION fn_sync_naskah_unit_to_naskah_prodi();

            -- Prodi ditambah, ditautkan ke Modul A, atau dipindah fakultas → naskah terkait menyusul
            CREATE OR REPLACE FUNCTION fn_sync_modul_b_prodi_to_naskah_prodi()
            RETURNS TRIGGER AS $$
            DECLARE
                v_naskah_id BIGINT;
            BEGIN
                FOR v_naskah_id IN
                    SELECT DISTINCT nu.naskah_id
                    FROM naskah_unit nu
                    WHERE (TG_OP <> 'INSERT' AND (nu.prodi_id = OLD.id OR (nu.prodi_id IS NULL AND nu.fakultas_id = OLD.fakultas_id)))
                       OR (TG_OP <> 'DELETE' AND (nu.prodi_id = NEW.id OR (nu.prodi_id IS NULL AND nu.fakultas_id = NEW.fakultas_id)))
                LOOP
                    PERFORM fn_hitung_ulang_naskah_prodi(v_naskah_id);
                END LOOP;
                RETURN NULL;
            END;
            $$ LANGUAGE plpgsql;

            DROP TRIGGER IF EXISTS trg_modul_b_prodi_sync_modul_c ON modul_b_prodi;
            CREATE TRIGGER trg_modul_b_prodi_sync_modul_c
            AFTER INSERT OR DELETE OR UPDATE OF prodi_uuid, fakultas_id ON modul_b_prodi
            FOR EACH ROW
            EXECUTE FUNCTION fn_sync_modul_b_prodi_to_naskah_prodi();
        SQL);

        // Data lama: hanya menambah baris yang terlewat (tidak menghapus apa pun).
        DB::unprepared(<<<'SQL'
            INSERT INTO naskah_prodi (naskah_id, prodi_id)
            SELECT nu.naskah_id, mbp.prodi_uuid
            FROM naskah_unit nu
            JOIN modul_b_prodi mbp ON mbp.id = nu.prodi_id
            WHERE mbp.prodi_uuid IS NOT NULL
            UNION
            SELECT nu.naskah_id, mbp.prodi_uuid
            FROM naskah_unit nu
            JOIN modul_b_prodi mbp ON mbp.fakultas_id = nu.fakultas_id
            WHERE nu.prodi_id IS NULL AND mbp.prodi_uuid IS NOT NULL
            ON CONFLICT DO NOTHING;
        SQL);
    }

    public function down(): void
    {
        if (DB::getDriverName() !== 'pgsql' || ! Schema::hasTable('naskah_prodi')) {
            return;
        }

        // Kembalikan trigger versi 2026_12_10_000001. Baris naskah_prodi hasil isi ulang dibiarkan.
        DB::unprepared(<<<'SQL'
            DROP TRIGGER IF EXISTS trg_modul_b_prodi_sync_modul_c ON modul_b_prodi;
            DROP FUNCTION IF EXISTS fn_sync_modul_b_prodi_to_naskah_prodi();

            CREATE OR REPLACE FUNCTION fn_sync_naskah_unit_to_naskah_prodi()
            RETURNS TRIGGER AS $$
            DECLARE
                v_prodi_uuid UUID;
            BEGIN
                IF TG_OP = 'DELETE' OR TG_OP = 'UPDATE' THEN
                    IF OLD.prodi_id IS NOT NULL THEN
                        SELECT prodi_uuid INTO v_prodi_uuid FROM modul_b_prodi WHERE id = OLD.prodi_id;
                        IF v_prodi_uuid IS NOT NULL AND NOT EXISTS (
                            SELECT 1 FROM naskah_unit nu
                            JOIN modul_b_prodi mbp ON mbp.id = nu.prodi_id
                            WHERE nu.naskah_id = OLD.naskah_id AND mbp.prodi_uuid = v_prodi_uuid
                        ) THEN
                            DELETE FROM naskah_prodi WHERE naskah_id = OLD.naskah_id AND prodi_id = v_prodi_uuid;
                        END IF;
                    END IF;
                END IF;

                IF TG_OP = 'INSERT' OR TG_OP = 'UPDATE' THEN
                    IF NEW.prodi_id IS NOT NULL THEN
                        SELECT prodi_uuid INTO v_prodi_uuid FROM modul_b_prodi WHERE id = NEW.prodi_id;
                        IF v_prodi_uuid IS NOT NULL THEN
                            INSERT INTO naskah_prodi (naskah_id, prodi_id) VALUES (NEW.naskah_id, v_prodi_uuid)
                            ON CONFLICT DO NOTHING;
                        END IF;
                    END IF;
                END IF;

                RETURN NULL;
            END;
            $$ LANGUAGE plpgsql;

            DROP FUNCTION IF EXISTS fn_hitung_ulang_naskah_prodi(BIGINT);
            DROP FUNCTION IF EXISTS fn_prodi_target_naskah(BIGINT);
        SQL);
    }
};
