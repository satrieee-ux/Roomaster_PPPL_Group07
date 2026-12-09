-- =====================================================================
--  10_draft_boleh_kosong.sql
--  Draft peminjaman boleh setengah terisi (tombol Back / X di halaman pertama
--  booking menawarkan "Save as Draft"). Kolom isian peminjaman dibuat boleh NULL,
--  lalu CHECK memastikan peminjaman yang SUDAH dikirim (status selain draft)
--  tetap lengkap.
--  Jalankan SEKALI, setelah 09_perbaikan_testing.sql:
--    cmd /c "mysql -u root -p -P 3307 -h 127.0.0.1 roomaster < database\db_scripts\10_draft_boleh_kosong.sql"
--  (Jalankan dua kali akan error "Duplicate check constraint name"; abaikan jika itu terjadi.)
-- =====================================================================

ALTER TABLE peminjaman
    MODIFY nama_kegiatan            VARCHAR(150) NULL,
    MODIFY tujuan                   TEXT         NULL,
    MODIFY departemen_penyelenggara VARCHAR(100) NULL,
    MODIFY tanggal_pakai            DATE         NULL,
    MODIFY waktu_mulai              TIME         NULL,
    MODIFY waktu_selesai            TIME         NULL;

ALTER TABLE peminjaman
    ADD CONSTRAINT ck_peminjaman_lengkap CHECK (
        status = 'draft'
        OR (nama_kegiatan IS NOT NULL AND tujuan IS NOT NULL AND departemen_penyelenggara IS NOT NULL
            AND tanggal_pakai IS NOT NULL AND waktu_mulai IS NOT NULL AND waktu_selesai IS NOT NULL)
    );
