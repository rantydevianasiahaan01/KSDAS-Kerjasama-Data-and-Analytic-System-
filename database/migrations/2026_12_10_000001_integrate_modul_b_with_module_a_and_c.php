<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Menyatukan tabel stub Modul B (pengguna, fakultas, modul_b_prodi, naskah_unit)
     * dengan tabel resmi Modul A & C (users, faculties, prodi, naskah_prodi) bertipe UUID
     * tanpa merusak API, trigger, maupun kompatibilitas Modul B.
     */
    public function up(): void
    {
        if (DB::getDriverName() !== 'pgsql') {
            return;
        }

        if (Schema::hasTable('pengguna') && Schema::hasTable('users')) {
            DB::unprepared(<<<'SQL'
                ALTER TABLE pengguna
                    ADD COLUMN IF NOT EXISTS user_id UUID NULL REFERENCES users(id) ON DELETE SET NULL;

                CREATE UNIQUE INDEX IF NOT EXISTS uq_pengguna_user_id
                    ON pengguna (user_id)
                    WHERE user_id IS NOT NULL;
            SQL);
        }

        if (Schema::hasTable('fakultas') && Schema::hasTable('faculties')) {
            DB::unprepared(<<<'SQL'
                ALTER TABLE fakultas
                    ADD COLUMN IF NOT EXISTS faculty_uuid UUID NULL REFERENCES faculties(id) ON DELETE SET NULL;

                CREATE UNIQUE INDEX IF NOT EXISTS uq_fakultas_faculty_uuid
                    ON fakultas (faculty_uuid)
                    WHERE faculty_uuid IS NOT NULL;
            SQL);
        }

        if (Schema::hasTable('modul_b_prodi') && Schema::hasTable('prodi')) {
            DB::unprepared(<<<'SQL'
                ALTER TABLE modul_b_prodi
                    ADD COLUMN IF NOT EXISTS prodi_uuid UUID NULL REFERENCES prodi(id) ON DELETE SET NULL;

                CREATE UNIQUE INDEX IF NOT EXISTS uq_modul_b_prodi_prodi_uuid
                    ON modul_b_prodi (prodi_uuid)
                    WHERE prodi_uuid IS NOT NULL;
            SQL);
        }

        if (Schema::hasTable('naskah_unit') && Schema::hasTable('naskah_prodi') && Schema::hasTable('modul_b_prodi')) {
            DB::unprepared(<<<'SQL'
                CREATE OR REPLACE FUNCTION fn_sync_naskah_unit_to_naskah_prodi()
                RETURNS TRIGGER AS $$
                DECLARE
                    v_prodi_uuid UUID;
                BEGIN
                    IF TG_OP = 'DELETE' OR TG_OP = 'UPDATE' THEN
                        IF OLD.prodi_id IS NOT NULL THEN
                            SELECT prodi_uuid INTO v_prodi_uuid
                            FROM modul_b_prodi
                            WHERE id = OLD.prodi_id;

                            IF v_prodi_uuid IS NOT NULL AND NOT EXISTS (
                                SELECT 1
                                FROM naskah_unit nu
                                JOIN modul_b_prodi mbp ON mbp.id = nu.prodi_id
                                WHERE nu.naskah_id = OLD.naskah_id
                                  AND mbp.prodi_uuid = v_prodi_uuid
                            ) THEN
                                DELETE FROM naskah_prodi
                                WHERE naskah_id = OLD.naskah_id
                                  AND prodi_id = v_prodi_uuid;
                            END IF;
                        END IF;
                    END IF;

                    IF TG_OP = 'INSERT' OR TG_OP = 'UPDATE' THEN
                        IF NEW.prodi_id IS NOT NULL THEN
                            SELECT prodi_uuid INTO v_prodi_uuid
                            FROM modul_b_prodi
                            WHERE id = NEW.prodi_id;

                            IF v_prodi_uuid IS NOT NULL THEN
                                INSERT INTO naskah_prodi (naskah_id, prodi_id)
                                VALUES (NEW.naskah_id, v_prodi_uuid)
                                ON CONFLICT DO NOTHING;
                            END IF;
                        END IF;
                    END IF;

                    RETURN NULL;
                END;
                $$ LANGUAGE plpgsql;

                DROP TRIGGER IF EXISTS trg_naskah_unit_sync_modul_c ON naskah_unit;
                CREATE TRIGGER trg_naskah_unit_sync_modul_c
                AFTER INSERT OR UPDATE OR DELETE ON naskah_unit
                FOR EACH ROW
                EXECUTE FUNCTION fn_sync_naskah_unit_to_naskah_prodi();
            SQL);
        }
    }

    public function down(): void
    {
        if (DB::getDriverName() !== 'pgsql') {
            return;
        }

        DB::unprepared(<<<'SQL'
            DROP TRIGGER IF EXISTS trg_naskah_unit_sync_modul_c ON naskah_unit;
            DROP FUNCTION IF EXISTS fn_sync_naskah_unit_to_naskah_prodi();
            DROP INDEX IF EXISTS uq_modul_b_prodi_prodi_uuid;
            DROP INDEX IF EXISTS uq_fakultas_faculty_uuid;
            DROP INDEX IF EXISTS uq_pengguna_user_id;
        SQL);

        if (Schema::hasTable('modul_b_prodi')) {
            DB::unprepared('ALTER TABLE modul_b_prodi DROP COLUMN IF EXISTS prodi_uuid;');
        }
        if (Schema::hasTable('fakultas')) {
            DB::unprepared('ALTER TABLE fakultas DROP COLUMN IF EXISTS faculty_uuid;');
        }
        if (Schema::hasTable('pengguna')) {
            DB::unprepared('ALTER TABLE pengguna DROP COLUMN IF EXISTS user_id;');
        }
    }
};
