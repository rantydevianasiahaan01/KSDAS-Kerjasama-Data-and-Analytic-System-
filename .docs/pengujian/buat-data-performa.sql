-- Data uji performa Modul C: menggandakan naskah terbit (bukan Draft) beserta prodi, unit, dan tridharmanya.
-- HANYA untuk database salinan (itdel_kerjasama_perf). Jangan dijalankan di database pengembangan/produksi.
-- Ubah nilai `kali` untuk mengatur jumlah: total naskah baru = kali x jumlah naskah terbit yang ada.
DO $$
DECLARE
    kali int := 500;
    r record;
    i int;
    baru bigint;
BEGIN
    IF current_database() NOT LIKE '%\_perf' THEN
        RAISE EXCEPTION 'Dihentikan: database aktif "%" bukan database uji performa (*_perf).', current_database();
    END IF;

    CREATE TEMP TABLE asli ON COMMIT DROP AS
        SELECT * FROM naskah WHERE status <> 'Draft' ORDER BY id;

    FOR i IN 1..kali LOOP
        FOR r IN SELECT * FROM asli ORDER BY id LOOP
            INSERT INTO naskah (
                jenis, induk_id, mitra_id, nomor_dokumen, judul, tgl_mulai, tgl_berakhir, tingkat,
                is_magang, penandatangan_itdel, penandatangan_mitra, berkas_pdf_path, berkas_lampiran_path,
                status, dibuat_oleh, is_pembelajaran_luar_kampus, is_tanpa_batas_waktu
            ) VALUES (
                r.jenis, r.induk_id, r.mitra_id, r.nomor_dokumen || '/PERF-' || i, r.judul || ' (data uji ' || i || ')',
                -- Tanggal digeser 0-5 tahun ke belakang agar grafik per tahun terisi.
                r.tgl_mulai - make_interval(years => i % 6), r.tgl_berakhir - make_interval(years => i % 6), r.tingkat,
                r.is_magang, r.penandatangan_itdel, r.penandatangan_mitra, r.berkas_pdf_path, r.berkas_lampiran_path,
                r.status, r.dibuat_oleh, r.is_pembelajaran_luar_kampus, r.is_tanpa_batas_waktu
            ) RETURNING id INTO baru;

            INSERT INTO naskah_unit (naskah_id, fakultas_id, prodi_id)
                SELECT baru, fakultas_id, prodi_id FROM naskah_unit WHERE naskah_id = r.id;
            INSERT INTO naskah_prodi
                SELECT (jsonb_populate_record(NULL::naskah_prodi, to_jsonb(p) || jsonb_build_object('naskah_id', baru))).*
                FROM naskah_prodi p WHERE p.naskah_id = r.id;
            INSERT INTO naskah_tridharma
                SELECT (jsonb_populate_record(NULL::naskah_tridharma, to_jsonb(t) || jsonb_build_object('naskah_id', baru))).*
                FROM naskah_tridharma t WHERE t.naskah_id = r.id;
        END LOOP;
    END LOOP;

    RAISE NOTICE 'Selesai: % naskah baru.', kali * (SELECT count(*) FROM asli);
END $$;
