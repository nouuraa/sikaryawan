-- =====================================================================
--  SiKaryawan - Sistem Pelaporan Ketidakhadiran dan Izin Karyawan
--  Database: MySQL / MariaDB (XAMPP)
--  Cara pakai: phpMyAdmin -> tab "Import" -> pilih file ini -> Go
--  (database "sikaryawan" akan dibuat otomatis)
--
--  AKUN CONTOH
--    Admin    : ADM001  / admin123
--    Karyawan : EMP001 s.d. EMP010 / karyawan123
--  Segera ganti password setelah login pertama!
-- =====================================================================

SET NAMES utf8mb4;
SET FOREIGN_KEY_CHECKS = 0;

CREATE DATABASE IF NOT EXISTS `sikaryawan` DEFAULT CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE `sikaryawan`;

DROP TABLE IF EXISTS `laporan`;
DROP TABLE IF EXISTS `jenis_status`;
DROP TABLE IF EXISTS `users`;
DROP TABLE IF EXISTS `divisi`;

-- ---------------------------------------------------------------------
CREATE TABLE `divisi` (
  `id`   INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `nama` VARCHAR(60) NOT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_divisi_nama` (`nama`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `users` (
  `id`          INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `id_karyawan` VARCHAR(20)  NOT NULL,
  `nama`        VARCHAR(100) NOT NULL,
  `password`    VARCHAR(255) NOT NULL,
  `role`        ENUM('admin','karyawan') NOT NULL DEFAULT 'karyawan',
  `divisi_id`   INT UNSIGNED NULL,
  `aktif`       TINYINT(1)   NOT NULL DEFAULT 1,
  `created_at`  TIMESTAMP    NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_users_idk` (`id_karyawan`),
  KEY `idx_users_divisi` (`divisi_id`),
  CONSTRAINT `fk_users_divisi` FOREIGN KEY (`divisi_id`) REFERENCES `divisi` (`id`) ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `jenis_status` (
  `id`           INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `kode`         VARCHAR(20)  NOT NULL,
  `nama`         VARCHAR(60)  NOT NULL,
  `label_pendek` VARCHAR(30)  NOT NULL,
  `kategori`     ENUM('hadir','tidak_hadir','terlambat') NOT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_jenis_kode` (`kode`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `laporan` (
  `id`            INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `no_referensi`  VARCHAR(20)  NOT NULL,
  `user_id`       INT UNSIGNED NOT NULL,
  `tanggal`       DATE         NOT NULL,
  `jenis_id`      INT UNSIGNED NOT NULL,
  `keterangan`    TEXT NULL,
  `status`        ENUM('pending','disetujui','ditolak') NOT NULL DEFAULT 'pending',
  `catatan_hr`    VARCHAR(500) NULL,
  `direview_oleh` INT UNSIGNED NULL,
  `direview_pada` DATETIME NULL,
  `created_at`    DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_laporan_ref` (`no_referensi`),
  UNIQUE KEY `uq_laporan_user_tgl_jenis` (`user_id`,`tanggal`,`jenis_id`),
  KEY `idx_laporan_tanggal` (`tanggal`),
  KEY `idx_laporan_status` (`status`),
  KEY `idx_laporan_jenis` (`jenis_id`),
  KEY `idx_laporan_reviewer` (`direview_oleh`),
  CONSTRAINT `fk_laporan_user`  FOREIGN KEY (`user_id`)  REFERENCES `users` (`id`) ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT `fk_laporan_jenis` FOREIGN KEY (`jenis_id`) REFERENCES `jenis_status` (`id`) ON UPDATE CASCADE,
  CONSTRAINT `fk_laporan_review` FOREIGN KEY (`direview_oleh`) REFERENCES `users` (`id`) ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------
-- Data master
INSERT INTO `divisi` (`id`,`nama`) VALUES
 (1,'Hrd'),(2,'Social media'),(3,'in house');

INSERT INTO `jenis_status` (`id`,`kode`,`nama`,`label_pendek`,`kategori`) VALUES
 (1,'wfh','WFH (Work From Home)','WFH','hadir'),
 (2,'wfc','WFC (Work From Client)','WFC','hadir'),
 (3,'sakit','Sakit','Sakit','tidak_hadir'),
 (4,'cuti','Cuti','Cuti','tidak_hadir'),
 (5,'izin','Izin (Keperluan Pribadi/Keluarga)','Izin','tidak_hadir'),
 (6,'terlambat','Terlambat Masuk','Terlambat Masuk','terlambat');

-- Akun contoh (password di-hash dengan bcrypt)
INSERT INTO `users` (`id`,`id_karyawan`,`nama`,`password`,`role`,`divisi_id`) VALUES
 (1,'ADM001','Admin HR','$2y$10$E/CuYpDb/DTPzoo5H7.vieu7LJLdEZDYs6kGygd2JTksqRUoiq9QS','admin',1),
 (2,'EMP001','Budi Santoso','$2y$10$4lTnywdgBCuWBkYeHzoDSupAioGZEcZQUaIvTbDBPsSP2CZPkiIsG','karyawan',1),
 (3,'EMP002','Siti Rahma','$2y$10$4lTnywdgBCuWBkYeHzoDSupAioGZEcZQUaIvTbDBPsSP2CZPkiIsG','karyawan',2),
 (4,'EMP003','Ahmad Dani','$2y$10$4lTnywdgBCuWBkYeHzoDSupAioGZEcZQUaIvTbDBPsSP2CZPkiIsG','karyawan',3),
 (5,'EMP004','Dewi Lestari','$2y$10$4lTnywdgBCuWBkYeHzoDSupAioGZEcZQUaIvTbDBPsSP2CZPkiIsG','karyawan',1),
 (6,'EMP005','Ahmad Setiawan','$2y$10$4lTnywdgBCuWBkYeHzoDSupAioGZEcZQUaIvTbDBPsSP2CZPkiIsG','karyawan',1),
 (7,'EMP006','Dewi Nuraini','$2y$10$4lTnywdgBCuWBkYeHzoDSupAioGZEcZQUaIvTbDBPsSP2CZPkiIsG','karyawan',3),
 (8,'EMP007','Rizky Pratama','$2y$10$4lTnywdgBCuWBkYeHzoDSupAioGZEcZQUaIvTbDBPsSP2CZPkiIsG','karyawan',3),
 (9,'EMP008','Putri Anggraini','$2y$10$4lTnywdgBCuWBkYeHzoDSupAioGZEcZQUaIvTbDBPsSP2CZPkiIsG','karyawan',2),
 (10,'EMP009','Fajar Nugroho','$2y$10$4lTnywdgBCuWBkYeHzoDSupAioGZEcZQUaIvTbDBPsSP2CZPkiIsG','karyawan',1),
 (11,'EMP010','Nanda Wijaya','$2y$10$4lTnywdgBCuWBkYeHzoDSupAioGZEcZQUaIvTbDBPsSP2CZPkiIsG','karyawan',4);

-- Data contoh laporan (tanggal relatif terhadap hari import, agar dashboard langsung terisi)
INSERT INTO `laporan` (`no_referensi`,`user_id`,`tanggal`,`jenis_id`,`keterangan`,`status`,`catatan_hr`,`direview_oleh`,`direview_pada`,`created_at`) VALUES
 ('REP-8801',2,CURDATE(),1,'Mengerjakan modul laporan dan code review sprint ini.','disetujui',NULL,1,(CURDATE()) + INTERVAL 15 HOUR,(CURDATE()) + INTERVAL 8 HOUR),
 ('REP-8802',3,CURDATE(),2,'Presentasi kampanye digital Q4 bersama klien strategis di Jakarta Selatan.','pending',NULL,NULL,NULL,(CURDATE()) + INTERVAL 8 HOUR),
 ('REP-8803',4,CURDATE(),2,'Inspeksi gudang logistik cabang timur dan rekapitulasi inventaris barang masuk bulan ini.','pending',NULL,NULL,NULL,(CURDATE()) + INTERVAL 8 HOUR),
 ('REP-8804',5,CURDATE(),1,'Menyusun materi wawancara kandidat Senior Frontend Engineer.','disetujui',NULL,1,(CURDATE()) + INTERVAL 15 HOUR,(CURDATE()) + INTERVAL 8 HOUR),
 ('REP-8805',6,CURDATE(),6,'Macet parah di tol, estimasi tiba pukul 10.30.','pending',NULL,NULL,NULL,(CURDATE()) + INTERVAL 8 HOUR),
 ('REP-8806',7,CURDATE(),3,'Demam dan flu, surat dokter dilampirkan.','disetujui',NULL,1,(CURDATE()) + INTERVAL 15 HOUR,(CURDATE()) + INTERVAL 8 HOUR),
 ('REP-8807',8,CURDATE(),3,'Sakit perut, istirahat atas anjuran dokter.','pending',NULL,NULL,NULL,(CURDATE()) + INTERVAL 8 HOUR),
 ('REP-8808',9,CURDATE(),4,'Cuti tahunan, keperluan keluarga.','disetujui',NULL,1,(CURDATE()) + INTERVAL 15 HOUR,(CURDATE()) + INTERVAL 8 HOUR),
 ('REP-8809',10,CURDATE(),1,'Pengembangan fitur dashboard internal.','pending',NULL,NULL,NULL,(CURDATE()) + INTERVAL 8 HOUR),
 ('REP-8810',11,CURDATE(),1,'Rekonsiliasi laporan keuangan bulanan.','pending',NULL,NULL,NULL,(CURDATE()) + INTERVAL 8 HOUR),
 ('REP-8811',2,CURDATE() - INTERVAL 1 DAY,1,'Optimasi query database dan perbaikan bug modul absensi.','disetujui',NULL,1,(CURDATE() - INTERVAL 1 DAY) + INTERVAL 15 HOUR,(CURDATE() - INTERVAL 1 DAY) + INTERVAL 8 HOUR),
 ('REP-8812',3,CURDATE() - INTERVAL 1 DAY,2,'Meeting kick-off kampanye bersama klien.','disetujui',NULL,1,(CURDATE() - INTERVAL 1 DAY) + INTERVAL 15 HOUR,(CURDATE() - INTERVAL 1 DAY) + INTERVAL 8 HOUR),
 ('REP-8813',4,CURDATE() - INTERVAL 1 DAY,2,'Audit stok gudang pusat bersama tim klien.','disetujui',NULL,1,(CURDATE() - INTERVAL 1 DAY) + INTERVAL 15 HOUR,(CURDATE() - INTERVAL 1 DAY) + INTERVAL 8 HOUR),
 ('REP-8814',5,CURDATE() - INTERVAL 1 DAY,1,'Screening CV pelamar dan penjadwalan wawancara.','disetujui',NULL,1,(CURDATE() - INTERVAL 1 DAY) + INTERVAL 15 HOUR,(CURDATE() - INTERVAL 1 DAY) + INTERVAL 8 HOUR),
 ('REP-8815',6,CURDATE() - INTERVAL 1 DAY,1,'Pembaruan dokumentasi API internal.','disetujui',NULL,1,(CURDATE() - INTERVAL 1 DAY) + INTERVAL 15 HOUR,(CURDATE() - INTERVAL 1 DAY) + INTERVAL 8 HOUR),
 ('REP-8816',7,CURDATE() - INTERVAL 1 DAY,1,'Penyusunan laporan pajak bulanan.','disetujui',NULL,1,(CURDATE() - INTERVAL 1 DAY) + INTERVAL 15 HOUR,(CURDATE() - INTERVAL 1 DAY) + INTERVAL 8 HOUR),
 ('REP-8817',8,CURDATE() - INTERVAL 1 DAY,1,'Koordinasi jadwal pengiriman barang.','disetujui',NULL,1,(CURDATE() - INTERVAL 1 DAY) + INTERVAL 15 HOUR,(CURDATE() - INTERVAL 1 DAY) + INTERVAL 8 HOUR),
 ('REP-8818',9,CURDATE() - INTERVAL 1 DAY,4,'Cuti tahunan, keperluan keluarga.','disetujui',NULL,1,(CURDATE() - INTERVAL 1 DAY) + INTERVAL 15 HOUR,(CURDATE() - INTERVAL 1 DAY) + INTERVAL 8 HOUR),
 ('REP-8819',10,CURDATE() - INTERVAL 1 DAY,1,'Pengembangan fitur dashboard internal.','disetujui',NULL,1,(CURDATE() - INTERVAL 1 DAY) + INTERVAL 15 HOUR,(CURDATE() - INTERVAL 1 DAY) + INTERVAL 8 HOUR),
 ('REP-8820',11,CURDATE() - INTERVAL 1 DAY,1,'Pengecekan invoice vendor.','disetujui',NULL,1,(CURDATE() - INTERVAL 1 DAY) + INTERVAL 15 HOUR,(CURDATE() - INTERVAL 1 DAY) + INTERVAL 8 HOUR),
 ('REP-8821',2,CURDATE() - INTERVAL 2 DAY,2,'Melakukan maintenance server utama gedung B dan perbaikan jaringan kabel LAN lantai 2.','disetujui',NULL,1,(CURDATE() - INTERVAL 2 DAY) + INTERVAL 15 HOUR,(CURDATE() - INTERVAL 2 DAY) + INTERVAL 8 HOUR),
 ('REP-8822',3,CURDATE() - INTERVAL 2 DAY,2,'Presentasi kampanye digital Q4 bersama klien strategis di Jakarta Selatan. (Revisi lampiran nota dinas).','ditolak','Lampiran nota dinas belum lengkap. Silakan ajukan ulang dengan dokumen pendukung.',1,(CURDATE() - INTERVAL 2 DAY) + INTERVAL 15 HOUR,(CURDATE() - INTERVAL 2 DAY) + INTERVAL 8 HOUR),
 ('REP-8823',4,CURDATE() - INTERVAL 3 DAY,1,'Rekapitulasi inventaris dari rumah.','disetujui',NULL,1,(CURDATE() - INTERVAL 3 DAY) + INTERVAL 15 HOUR,(CURDATE() - INTERVAL 3 DAY) + INTERVAL 8 HOUR),
 ('REP-8824',5,CURDATE() - INTERVAL 3 DAY,2,'Wawancara kandidat pelamar posisi Senior Frontend Engineer gelombang pertama.','disetujui',NULL,1,(CURDATE() - INTERVAL 3 DAY) + INTERVAL 15 HOUR,(CURDATE() - INTERVAL 3 DAY) + INTERVAL 8 HOUR),
 ('REP-8825',6,CURDATE() - INTERVAL 2 DAY,6,'Kereta mengalami gangguan sinyal.','disetujui',NULL,1,(CURDATE() - INTERVAL 2 DAY) + INTERVAL 15 HOUR,(CURDATE() - INTERVAL 2 DAY) + INTERVAL 8 HOUR),
 ('REP-8826',7,CURDATE() - INTERVAL 3 DAY,5,'Keperluan keluarga, mengurus dokumen di kantor kelurahan.','disetujui',NULL,1,(CURDATE() - INTERVAL 3 DAY) + INTERVAL 15 HOUR,(CURDATE() - INTERVAL 3 DAY) + INTERVAL 8 HOUR),
 ('REP-8827',8,CURDATE() - INTERVAL 4 DAY,3,'Pemeriksaan gigi, surat dokter dilampirkan.','disetujui',NULL,1,(CURDATE() - INTERVAL 4 DAY) + INTERVAL 15 HOUR,(CURDATE() - INTERVAL 4 DAY) + INTERVAL 8 HOUR),
 ('REP-8828',9,CURDATE() - INTERVAL 5 DAY,5,'Mengantar anak ke dokter.','disetujui',NULL,1,(CURDATE() - INTERVAL 5 DAY) + INTERVAL 15 HOUR,(CURDATE() - INTERVAL 5 DAY) + INTERVAL 8 HOUR),
 ('REP-8829',10,CURDATE() - INTERVAL 4 DAY,6,'Ban motor bocor di perjalanan.','ditolak','Tidak ada bukti pendukung keterlambatan.',1,(CURDATE() - INTERVAL 4 DAY) + INTERVAL 15 HOUR,(CURDATE() - INTERVAL 4 DAY) + INTERVAL 8 HOUR),
 ('REP-8830',11,CURDATE() - INTERVAL 5 DAY,3,'Migrain, istirahat total.','disetujui',NULL,1,(CURDATE() - INTERVAL 5 DAY) + INTERVAL 15 HOUR,(CURDATE() - INTERVAL 5 DAY) + INTERVAL 8 HOUR),
 ('REP-8831',2,CURDATE() - INTERVAL 4 DAY,1,'Penyusunan spesifikasi teknis modul baru.','disetujui',NULL,1,(CURDATE() - INTERVAL 4 DAY) + INTERVAL 15 HOUR,(CURDATE() - INTERVAL 4 DAY) + INTERVAL 8 HOUR),
 ('REP-8832',3,CURDATE() - INTERVAL 5 DAY,1,'Menyusun konsep konten media sosial.','disetujui',NULL,1,(CURDATE() - INTERVAL 5 DAY) + INTERVAL 15 HOUR,(CURDATE() - INTERVAL 5 DAY) + INTERVAL 8 HOUR),
 ('REP-8833',6,CURDATE() - INTERVAL 6 DAY,1,'Perbaikan bug aplikasi mobile.','disetujui',NULL,1,(CURDATE() - INTERVAL 6 DAY) + INTERVAL 15 HOUR,(CURDATE() - INTERVAL 6 DAY) + INTERVAL 8 HOUR),
 ('REP-8834',7,CURDATE() - INTERVAL 6 DAY,4,'Cuti bersama keluarga.','disetujui',NULL,1,(CURDATE() - INTERVAL 6 DAY) + INTERVAL 15 HOUR,(CURDATE() - INTERVAL 6 DAY) + INTERVAL 8 HOUR),
 ('REP-8835',8,CURDATE() - INTERVAL 7 DAY,2,'Kunjungan ke mitra distribusi.','disetujui',NULL,1,(CURDATE() - INTERVAL 7 DAY) + INTERVAL 15 HOUR,(CURDATE() - INTERVAL 7 DAY) + INTERVAL 8 HOUR),
 ('REP-8836',9,CURDATE() - INTERVAL 7 DAY,1,'Riset tren pasar.','disetujui',NULL,1,(CURDATE() - INTERVAL 7 DAY) + INTERVAL 15 HOUR,(CURDATE() - INTERVAL 7 DAY) + INTERVAL 8 HOUR);

SET FOREIGN_KEY_CHECKS = 1;
