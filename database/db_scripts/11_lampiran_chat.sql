-- =====================================================================
--  11_lampiran_chat.sql
--  Tombol tambah file pada chat: gambar (JPG/PNG/WEBP) dan PDF, maksimal 5 MB.
--  Menambah kolom lampiran pada pesan (antar mahasiswa) dan pesan_tu (PIC TU),
--  serta menyesuaikan trigger pesan: pesan boleh tanpa teks bila ada lampiran.
--  Jalankan SEKALI, setelah 10_draft_boleh_kosong.sql:
--    cmd /c "mysql -u root -p -P 3307 -h 127.0.0.1 roomaster < database\db_scripts\11_lampiran_chat.sql"
--  (Jalankan dua kali akan error "Duplicate column name"; abaikan jika itu terjadi.)
-- =====================================================================

ALTER TABLE pesan
    ADD COLUMN lampiran_path   VARCHAR(255)  NULL,
    ADD COLUMN lampiran_nama   VARCHAR(255)  NULL,
    ADD COLUMN lampiran_jenis  ENUM('gambar','pdf') NULL,
    ADD COLUMN lampiran_ukuran INT UNSIGNED  NULL;

ALTER TABLE pesan_tu
    ADD COLUMN lampiran_path   VARCHAR(255)  NULL,
    ADD COLUMN lampiran_nama   VARCHAR(255)  NULL,
    ADD COLUMN lampiran_jenis  ENUM('gambar','pdf') NULL,
    ADD COLUMN lampiran_ukuran INT UNSIGNED  NULL;

DROP TRIGGER IF EXISTS trg_pesan_bi;
DROP TRIGGER IF EXISTS trg_pesan_ai;

DELIMITER $$

CREATE TRIGGER trg_pesan_bi BEFORE INSERT ON pesan
FOR EACH ROW
BEGIN
    IF fn_peserta_percakapan(NEW.id_percakapan, NEW.id_pengirim) = 0 THEN
        SIGNAL SQLSTATE '45000'
            SET MESSAGE_TEXT = 'Pengirim bukan peserta percakapan ini.';
    END IF;

    -- Teks boleh kosong hanya jika ada lampiran.
    IF CHAR_LENGTH(TRIM(NEW.isi_pesan)) = 0 AND NEW.lampiran_path IS NULL THEN
        SIGNAL SQLSTATE '45000'
            SET MESSAGE_TEXT = 'Isi pesan tidak boleh kosong.';
    END IF;
END$$

CREATE TRIGGER trg_pesan_ai AFTER INSERT ON pesan
FOR EACH ROW
BEGIN
    DECLARE v_penerima BIGINT UNSIGNED;
    DECLARE v_nama     VARCHAR(100);
    DECLARE v_judul    VARCHAR(100);

    SET v_penerima = (SELECT IF(c.id_mahasiswa_1 = NEW.id_pengirim, c.id_mahasiswa_2, c.id_mahasiswa_1)
                        FROM percakapan c WHERE c.id = NEW.id_percakapan);
    SET v_nama  = (SELECT nama FROM mahasiswa_its WHERE id = NEW.id_pengirim);
    SET v_judul = LEFT(CONCAT('Pesan baru dari ', v_nama), 100);

    -- Satu notifikasi untuk setiap pesan baru (BUG-003).
    IF v_penerima IS NOT NULL THEN
        INSERT INTO notifikasi (id_mahasiswa, judul, isi, kategori)
        VALUES (v_penerima, v_judul,
                IF(CHAR_LENGTH(TRIM(NEW.isi_pesan)) = 0, 'Mengirim sebuah lampiran', LEFT(NEW.isi_pesan, 255)),
                'pesan');
    END IF;
END$$

DELIMITER ;
