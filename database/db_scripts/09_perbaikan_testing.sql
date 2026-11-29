-- =====================================================================
--  ROOMASTER - 09_perbaikan_testing.sql
--  Perubahan skema hasil Testing & BugFinding (November 2026). WAJIB
--  dijalankan, SETELAH 01..08. Aman dijalankan ulang.
--      mysql -u root -p roomaster < 09_perbaikan_testing.sql
-- =====================================================================

USE roomaster;

-- 1. Chat ke TU (simulasi). TU bukan akun, jadi tidak ada balasan.
--    Satu percakapan = pasangan (id_mahasiswa, id_tu).
CREATE TABLE IF NOT EXISTS pesan_tu (
    id              BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    id_mahasiswa    BIGINT UNSIGNED NOT NULL,
    id_tu           BIGINT UNSIGNED NOT NULL,
    isi_pesan       TEXT            NOT NULL,
    waktu_kirim     DATETIME        NOT NULL DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT pk_pesan_tu PRIMARY KEY (id),
    CONSTRAINT fk_pesan_tu_mahasiswa FOREIGN KEY (id_mahasiswa)
        REFERENCES mahasiswa_its (id) ON UPDATE CASCADE ON DELETE CASCADE,
    CONSTRAINT fk_pesan_tu_tu FOREIGN KEY (id_tu)
        REFERENCES informasi_tu (id) ON UPDATE CASCADE ON DELETE CASCADE,
    INDEX idx_pesan_tu_percakapan (id_mahasiswa, id_tu, waktu_kirim)
) ENGINE=InnoDB;

-- 2. Draft laporan boleh belum punya kategori. Saat dikirim, aplikasi tetap mewajibkannya.
ALTER TABLE laporan_kerusakan
    MODIFY kategori_kerusakan ENUM('listrik','ac','furnitur','proyektor_av',
                                   'jaringan','kebersihan','lainnya') NULL;

-- 3. is_upcoming = tombol Check-In tampil: 1 jam sebelum mulai sampai
--    15 menit setelah mulai (dan sebelum jam selesai).
CREATE OR REPLACE VIEW v_peminjaman_tampil AS
SELECT
    p.id,
    p.id_mahasiswa,
    m.nama          AS nama_tamu,
    p.id_ruangan,
    r.kode_ruangan,
    r.nama_ruangan,
    p.nama_kegiatan,
    p.tujuan,
    p.departemen_penyelenggara,
    p.tanggal_pakai,
    p.waktu_mulai,
    p.waktu_selesai,
    p.status,
    p.tanggal_pengajuan,
    p.waktu_checkin,
    p.waktu_checkout,
    CASE WHEN p.status = 'disetujui'
          AND NOW() >= TIMESTAMP(p.tanggal_pakai, p.waktu_mulai) - INTERVAL 1 HOUR
          AND NOW() <= TIMESTAMP(p.tanggal_pakai, p.waktu_mulai) + INTERVAL 15 MINUTE
          AND NOW() <  TIMESTAMP(p.tanggal_pakai, p.waktu_selesai)
         THEN 1 ELSE 0 END AS is_upcoming
FROM peminjaman p
JOIN mahasiswa_its m ON m.id = p.id_mahasiswa
JOIN data_ruangan  r ON r.id = p.id_ruangan;
