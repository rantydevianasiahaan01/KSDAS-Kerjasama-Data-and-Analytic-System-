<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Triggers, Function fn_perbarui_status_naskah(), dan Views (v_naskah, v_naskah_untuk_modul_c).
     */
    public function up(): void
    {
        DB::unprepared(<<<'SQL'
            -- 1. Trigger Auto-update diubah_pada (mitra & naskah)
            CREATE OR REPLACE FUNCTION fn_set_diubah_pada()
            RETURNS TRIGGER AS $$
            BEGIN
                NEW.diubah_pada := CURRENT_TIMESTAMP;
                RETURN NEW;
            END;
            $$ LANGUAGE plpgsql;

            CREATE TRIGGER trg_mitra_diubah_pada
            BEFORE UPDATE ON mitra
            FOR EACH ROW
            EXECUTE FUNCTION fn_set_diubah_pada();

            CREATE TRIGGER trg_naskah_diubah_pada
            BEFORE UPDATE ON naskah
            FOR EACH ROW
            EXECUTE FUNCTION fn_set_diubah_pada();

            -- 2. Trigger Immutability kolom jenis pada naskah
            CREATE OR REPLACE FUNCTION fn_naskah_jenis_immutable()
            RETURNS TRIGGER AS $$
            BEGIN
                IF NEW.jenis IS DISTINCT FROM OLD.jenis THEN
                    RAISE EXCEPTION 'Kolom jenis pada naskah tidak dapat diubah setelah dibuat.';
                END IF;
                RETURN NEW;
            END;
            $$ LANGUAGE plpgsql;

            CREATE TRIGGER trg_naskah_jenis_immutable
            BEFORE UPDATE OF jenis ON naskah
            FOR EACH ROW
            EXECUTE FUNCTION fn_naskah_jenis_immutable();

            -- 3. Trigger Hierarki & Anti-Siklus naskah (induk_id & perpanjangan_dari_id)
            CREATE OR REPLACE FUNCTION fn_naskah_validasi_hierarki_siklus()
            RETURNS TRIGGER AS $$
            DECLARE
                v_induk_jenis VARCHAR(3);
                v_has_cycle BOOLEAN;
            BEGIN
                -- Validasi induk_id
                IF NEW.induk_id IS NOT NULL THEN
                    IF NEW.induk_id = NEW.id THEN
                        RAISE EXCEPTION 'Naskah tidak boleh menunjuk dirinya sendiri sebagai induk.';
                    END IF;

                    SELECT jenis INTO v_induk_jenis FROM naskah WHERE id = NEW.induk_id;
                    IF NOT FOUND THEN
                        RAISE EXCEPTION 'Naskah induk dengan id % tidak ditemukan.', NEW.induk_id;
                    END IF;

                    IF NEW.jenis = 'PKS' AND v_induk_jenis <> 'MoU' THEN
                        RAISE EXCEPTION 'Induk naskah PKS harus berjenis MoU (ditemukan: %).', v_induk_jenis;
                    END IF;

                    IF NEW.jenis = 'IA' AND v_induk_jenis <> 'PKS' THEN
                        RAISE EXCEPTION 'Induk naskah IA harus berjenis PKS (ditemukan: %).', v_induk_jenis;
                    END IF;

                    IF NEW.jenis = 'MoU' THEN
                        RAISE EXCEPTION 'Naskah MoU tidak boleh memiliki induk.';
                    END IF;

                    -- Cek siklus pada rantai induk_id
                    WITH RECURSIVE rantai_induk AS (
                        SELECT id, induk_id FROM naskah WHERE id = NEW.induk_id
                        UNION ALL
                        SELECT n.id, n.induk_id
                        FROM naskah n
                        INNER JOIN rantai_induk r ON n.id = r.induk_id
                        WHERE r.induk_id IS NOT NULL
                    )
                    SELECT EXISTS (SELECT 1 FROM rantai_induk WHERE id = NEW.id) INTO v_has_cycle;

                    IF v_has_cycle THEN
                        RAISE EXCEPTION 'Terdeteksi siklus pada relasi induk_id naskah.';
                    END IF;
                END IF;

                -- Validasi perpanjangan_dari_id
                IF NEW.perpanjangan_dari_id IS NOT NULL THEN
                    IF NEW.perpanjangan_dari_id = NEW.id THEN
                        RAISE EXCEPTION 'Naskah tidak boleh memperpanjang dirinya sendiri.';
                    END IF;

                    WITH RECURSIVE rantai_perpanjangan AS (
                        SELECT id, perpanjangan_dari_id FROM naskah WHERE id = NEW.perpanjangan_dari_id
                        UNION ALL
                        SELECT n.id, n.perpanjangan_dari_id
                        FROM naskah n
                        INNER JOIN rantai_perpanjangan r ON n.id = r.perpanjangan_dari_id
                        WHERE r.perpanjangan_dari_id IS NOT NULL
                    )
                    SELECT EXISTS (SELECT 1 FROM rantai_perpanjangan WHERE id = NEW.id) INTO v_has_cycle;

                    IF v_has_cycle THEN
                        RAISE EXCEPTION 'Terdeteksi siklus pada relasi perpanjangan_dari_id naskah.';
                    END IF;
                END IF;

                RETURN NEW;
            END;
            $$ LANGUAGE plpgsql;

            CREATE TRIGGER trg_naskah_hierarki_siklus
            BEFORE INSERT OR UPDATE OF jenis, induk_id, perpanjangan_dari_id ON naskah
            FOR EACH ROW
            EXECUTE FUNCTION fn_naskah_validasi_hierarki_siklus();

            -- 4. Trigger Proteksi Hapus naskah (hanya Draft)
            CREATE OR REPLACE FUNCTION fn_naskah_proteksi_hapus()
            RETURNS TRIGGER AS $$
            BEGIN
                IF OLD.status <> 'Draft' THEN
                    RAISE EXCEPTION 'Naskah dengan status % tidak dapat dihapus. Hanya naskah berstatus Draft yang boleh dihapus.', OLD.status;
                END IF;
                RETURN OLD;
            END;
            $$ LANGUAGE plpgsql;

            CREATE TRIGGER trg_naskah_proteksi_hapus
            BEFORE DELETE ON naskah
            FOR EACH ROW
            EXECUTE FUNCTION fn_naskah_proteksi_hapus();

            -- 5. Trigger Aturan Adendum (hanya untuk naskah Aktif)
            CREATE OR REPLACE FUNCTION fn_adendum_wajib_naskah_aktif()
            RETURNS TRIGGER AS $$
            DECLARE
                v_status VARCHAR(10);
            BEGIN
                SELECT status INTO v_status FROM naskah WHERE id = NEW.naskah_id;
                IF NOT FOUND THEN
                    RAISE EXCEPTION 'Naskah dengan id % tidak ditemukan.', NEW.naskah_id;
                END IF;
                IF v_status <> 'Aktif' THEN
                    RAISE EXCEPTION 'Adendum hanya dapat ditambahkan pada naskah berstatus Aktif (status saat ini: %).', v_status;
                END IF;
                RETURN NEW;
            END;
            $$ LANGUAGE plpgsql;

            CREATE TRIGGER trg_adendum_wajib_naskah_aktif
            BEFORE INSERT ON adendum
            FOR EACH ROW
            EXECUTE FUNCTION fn_adendum_wajib_naskah_aktif();

            -- 6. Trigger Konsistensi Prodi-Fakultas pada naskah_unit
            CREATE OR REPLACE FUNCTION fn_naskah_unit_konsistensi_prodi()
            RETURNS TRIGGER AS $$
            DECLARE
                v_fakultas_id INTEGER;
            BEGIN
                IF NEW.prodi_id IS NOT NULL THEN
                    SELECT fakultas_id INTO v_fakultas_id FROM modul_b_prodi WHERE id = NEW.prodi_id;
                    IF NOT FOUND THEN
                        RAISE EXCEPTION 'Prodi dengan id % tidak ditemukan.', NEW.prodi_id;
                    END IF;
                    IF v_fakultas_id <> NEW.fakultas_id THEN
                        RAISE EXCEPTION 'Prodi id % tidak berada di bawah Fakultas id %.', NEW.prodi_id, NEW.fakultas_id;
                    END IF;
                END IF;
                RETURN NEW;
            END;
            $$ LANGUAGE plpgsql;

            CREATE TRIGGER trg_naskah_unit_konsistensi_prodi
            BEFORE INSERT OR UPDATE ON naskah_unit
            FOR EACH ROW
            EXECUTE FUNCTION fn_naskah_unit_konsistensi_prodi();

            -- 7. Deferred Constraint Trigger naskah_unit (DEFERRABLE INITIALLY DEFERRED)
            CREATE OR REPLACE FUNCTION fn_validasi_naskah_unit_deferred()
            RETURNS TRIGGER AS $$
            DECLARE
                v_naskah_id BIGINT;
                v_status VARCHAR(10);
                v_tingkat VARCHAR(10);
                v_unit_count INTEGER;
            BEGIN
                IF TG_TABLE_NAME = 'naskah' THEN
                    v_naskah_id := NEW.id;
                ELSE
                    v_naskah_id := COALESCE(NEW.naskah_id, OLD.naskah_id);
                END IF;

                SELECT status, tingkat INTO v_status, v_tingkat
                FROM naskah
                WHERE id = v_naskah_id;

                -- Jika naskah sudah dihapus (cascade), tidak perlu validasi
                IF NOT FOUND THEN
                    RETURN NULL;
                END IF;

                SELECT COUNT(*) INTO v_unit_count
                FROM naskah_unit
                WHERE naskah_id = v_naskah_id;

                IF v_tingkat = 'Institusi' AND v_unit_count > 0 THEN
                    RAISE EXCEPTION 'Naskah tingkat Institusi (id=%) tidak boleh memiliki data naskah_unit.', v_naskah_id;
                END IF;

                IF v_status IN ('Aktif', 'Nonaktif') AND v_tingkat = 'Unit' AND v_unit_count < 1 THEN
                    RAISE EXCEPTION 'Naskah terbit tingkat Unit (id=%) wajib memiliki minimal 1 data naskah_unit.', v_naskah_id;
                END IF;

                RETURN NULL;
            END;
            $$ LANGUAGE plpgsql;

            CREATE CONSTRAINT TRIGGER trg_naskah_validasi_unit_deferred
            AFTER INSERT OR UPDATE OF status, tingkat ON naskah
            DEFERRABLE INITIALLY DEFERRED
            FOR EACH ROW
            EXECUTE FUNCTION fn_validasi_naskah_unit_deferred();

            CREATE CONSTRAINT TRIGGER trg_naskah_unit_validasi_deferred
            AFTER INSERT OR UPDATE OR DELETE ON naskah_unit
            DEFERRABLE INITIALLY DEFERRED
            FOR EACH ROW
            EXECUTE FUNCTION fn_validasi_naskah_unit_deferred();

            -- 8. Function fn_perbarui_status_naskah()
            CREATE OR REPLACE FUNCTION fn_perbarui_status_naskah()
            RETURNS INTEGER AS $$
            DECLARE
                v_updated INTEGER;
            BEGIN
                UPDATE naskah
                SET status = 'Nonaktif',
                    diubah_pada = CURRENT_TIMESTAMP
                WHERE status = 'Aktif'
                  AND tgl_berakhir IS NOT NULL
                  AND tgl_berakhir < CURRENT_DATE;

                GET DIAGNOSTICS v_updated = ROW_COUNT;
                RETURN v_updated;
            END;
            $$ LANGUAGE plpgsql;

            -- 9. View v_naskah
            CREATE OR REPLACE VIEW v_naskah AS
            SELECT
                n.id,
                n.kode_dokumen,
                n.jenis,
                n.induk_id,
                n.perpanjangan_dari_id,
                n.mitra_id,
                m.nama AS mitra_nama,
                m.asal_mitra,
                m.bidang_mitra,
                n.nomor_dokumen,
                n.judul,
                n.tgl_mulai,
                n.tgl_berakhir,
                n.tingkat,
                n.is_magang,
                n.penandatangan_itdel,
                n.penandatangan_mitra,
                n.berkas_pdf_path,
                n.berkas_lampiran_path,
                n.status,
                n.label_draf,
                n.alasan_tetap_simpan,
                n.dibuat_oleh,
                n.dibuat_pada,
                n.diubah_pada,
                CASE
                    WHEN n.status = 'Aktif' AND n.tgl_berakhir IS NOT NULL AND n.tgl_berakhir < CURRENT_DATE
                        THEN 'Nonaktif'
                    ELSE n.status
                END AS status_terkini,
                (
                    n.status = 'Aktif'
                    AND n.tgl_berakhir IS NOT NULL
                    AND n.tgl_berakhir >= CURRENT_DATE
                    AND n.tgl_berakhir <= (CURRENT_DATE + INTERVAL '30 days')::date
                ) AS akan_berakhir,
                CASE
                    WHEN n.jenis = 'MoU' THEN n.id
                    WHEN n.jenis = 'PKS' THEN n.induk_id
                    WHEN n.jenis = 'IA' THEN p.induk_id
                    ELSE NULL
                END AS mou_induk_id
            FROM naskah n
            LEFT JOIN mitra m ON m.id = n.mitra_id
            LEFT JOIN naskah p ON p.id = n.induk_id;

            -- 10. View v_naskah_untuk_modul_c (Kontrak Antarmuka KA-B05)
            CREATE OR REPLACE VIEW v_naskah_untuk_modul_c AS
            SELECT
                vn.id,
                vn.kode_dokumen,
                vn.jenis,
                vn.induk_id,
                vn.mou_induk_id,
                vn.perpanjangan_dari_id,
                vn.mitra_id,
                vn.mitra_nama,
                vn.asal_mitra,
                vn.bidang_mitra,
                vn.nomor_dokumen,
                vn.judul,
                vn.tgl_mulai,
                vn.tgl_berakhir,
                vn.tingkat,
                vn.is_magang,
                vn.penandatangan_itdel,
                vn.penandatangan_mitra,
                vn.berkas_pdf_path,
                vn.berkas_lampiran_path,
                vn.status,
                vn.status_terkini,
                vn.akan_berakhir,
                vn.dibuat_oleh,
                vn.dibuat_pada,
                vn.diubah_pada,
                COALESCE(
                    (
                        SELECT jsonb_agg(
                            jsonb_build_object(
                                'fakultas_id', f.id,
                                'fakultas_kode', f.kode,
                                'fakultas_nama', f.nama,
                                'prodi_id', pr.id,
                                'prodi_kode', pr.kode,
                                'prodi_nama', pr.nama
                            )
                            ORDER BY f.id, pr.id NULLS FIRST
                        )
                        FROM naskah_unit nu
                        INNER JOIN fakultas f ON f.id = nu.fakultas_id
                        LEFT JOIN modul_b_prodi pr ON pr.id = nu.prodi_id
                        WHERE nu.naskah_id = vn.id
                    ),
                    '[]'::jsonb
                ) AS units,
                COALESCE(
                    (
                        SELECT jsonb_agg(nt.tridharma ORDER BY nt.tridharma)
                        FROM naskah_tridharma nt
                        WHERE nt.naskah_id = vn.id
                    ),
                    '[]'::jsonb
                ) AS tridharma
            FROM v_naskah vn
            WHERE vn.status IN ('Aktif', 'Nonaktif');
        SQL);
    }

    public function down(): void
    {
        DB::unprepared(<<<'SQL'
            DROP VIEW IF EXISTS v_naskah_untuk_modul_c;
            DROP VIEW IF EXISTS v_naskah;
            DROP FUNCTION IF EXISTS fn_perbarui_status_naskah();

            DROP TRIGGER IF EXISTS trg_naskah_unit_validasi_deferred ON naskah_unit;
            DROP TRIGGER IF EXISTS trg_naskah_validasi_unit_deferred ON naskah;
            DROP FUNCTION IF EXISTS fn_validasi_naskah_unit_deferred();

            DROP TRIGGER IF EXISTS trg_naskah_unit_konsistensi_prodi ON naskah_unit;
            DROP FUNCTION IF EXISTS fn_naskah_unit_konsistensi_prodi();

            DROP TRIGGER IF EXISTS trg_adendum_wajib_naskah_aktif ON adendum;
            DROP FUNCTION IF EXISTS fn_adendum_wajib_naskah_aktif();

            DROP TRIGGER IF EXISTS trg_naskah_proteksi_hapus ON naskah;
            DROP FUNCTION IF EXISTS fn_naskah_proteksi_hapus();

            DROP TRIGGER IF EXISTS trg_naskah_hierarki_siklus ON naskah;
            DROP FUNCTION IF EXISTS fn_naskah_validasi_hierarki_siklus();

            DROP TRIGGER IF EXISTS trg_naskah_jenis_immutable ON naskah;
            DROP FUNCTION IF EXISTS fn_naskah_jenis_immutable();

            DROP TRIGGER IF EXISTS trg_naskah_diubah_pada ON naskah;
            DROP TRIGGER IF EXISTS trg_mitra_diubah_pada ON mitra;
            DROP FUNCTION IF EXISTS fn_set_diubah_pada();
        SQL);
    }
};
