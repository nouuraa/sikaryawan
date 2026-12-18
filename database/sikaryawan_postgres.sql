-- SiKaryawan - PostgreSQL / Supabase
-- Jalankan seluruh file ini di Supabase SQL Editor.

DROP TABLE IF EXISTS laporan CASCADE;
DROP TABLE IF EXISTS jenis_status CASCADE;
DROP TABLE IF EXISTS users CASCADE;
DROP TABLE IF EXISTS divisi CASCADE;
DROP TYPE IF EXISTS laporan_status;
DROP TYPE IF EXISTS kategori_status;
DROP TYPE IF EXISTS user_role;

CREATE TYPE user_role AS ENUM ('admin', 'karyawan');
CREATE TYPE kategori_status AS ENUM ('hadir', 'tidak_hadir', 'terlambat');
CREATE TYPE laporan_status AS ENUM ('pending', 'disetujui', 'ditolak');

CREATE TABLE divisi (
  id SERIAL PRIMARY KEY,
  nama VARCHAR(60) NOT NULL UNIQUE
);

CREATE TABLE users (
  id SERIAL PRIMARY KEY,
  id_karyawan VARCHAR(20) NOT NULL UNIQUE,
  nama VARCHAR(100) NOT NULL,
  password VARCHAR(255) NOT NULL,
  role user_role NOT NULL DEFAULT 'karyawan',
  divisi_id INTEGER NULL REFERENCES divisi(id) ON DELETE SET NULL,
  aktif SMALLINT NOT NULL DEFAULT 1 CHECK (aktif IN (0, 1)),
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP
);

CREATE TABLE jenis_status (
  id SERIAL PRIMARY KEY,
  kode VARCHAR(20) NOT NULL UNIQUE,
  nama VARCHAR(60) NOT NULL,
  label_pendek VARCHAR(30) NOT NULL,
  kategori kategori_status NOT NULL
);

CREATE TABLE laporan (
  id SERIAL PRIMARY KEY,
  no_referensi VARCHAR(20) NOT NULL UNIQUE,
  user_id INTEGER NOT NULL REFERENCES users(id) ON DELETE CASCADE,
  tanggal DATE NOT NULL,
  jenis_id INTEGER NOT NULL REFERENCES jenis_status(id),
  keterangan TEXT NULL,
  status laporan_status NOT NULL DEFAULT 'pending',
  catatan_hr VARCHAR(500) NULL,
  direview_oleh INTEGER NULL REFERENCES users(id) ON DELETE SET NULL,
  direview_pada TIMESTAMP NULL,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  UNIQUE (user_id, tanggal, jenis_id)
);

CREATE INDEX idx_users_divisi ON users(divisi_id);
CREATE INDEX idx_laporan_tanggal ON laporan(tanggal);
CREATE INDEX idx_laporan_status ON laporan(status);
CREATE INDEX idx_laporan_jenis ON laporan(jenis_id);
CREATE INDEX idx_laporan_reviewer ON laporan(direview_oleh);

INSERT INTO divisi (id, nama) VALUES
  (1, 'Hrd'),
  (2, 'Social media'),
  (3, 'in house');

INSERT INTO jenis_status (id, kode, nama, label_pendek, kategori) VALUES
  (1, 'wfh', 'WFH (Work From Home)', 'WFH', 'hadir'),
  (2, 'wfc', 'WFC (Work From Client)', 'WFC', 'hadir'),
  (3, 'sakit', 'Sakit', 'Sakit', 'tidak_hadir'),
  (4, 'cuti', 'Cuti', 'Cuti', 'tidak_hadir'),
  (5, 'izin', 'Izin (Keperluan Pribadi/Keluarga)', 'Izin', 'tidak_hadir'),
  (6, 'terlambat', 'Terlambat Masuk', 'Terlambat Masuk', 'terlambat');

-- Akun contoh (password di-hash dengan bcrypt)
INSERT INTO users (id, id_karyawan, nama, password, role, divisi_id) VALUES
  (1, 'ADM001', 'Admin HR', '$2y$10$E/CuYpDb/DTPzoo5H7.vieu7LJLdEZDYs6kGygd2JTksqRUoiq9QS', 'admin', 1),
  (2, 'EMP001', 'Budi Santoso', '$2y$10$4lTnywdgBCuWBkYeHzoDSupAioGZEcZQUaIvTbDBPsSP2CZPkiIsG', 'karyawan', 1),
  (3, 'EMP002', 'Siti Rahma', '$2y$10$4lTnywdgBCuWBkYeHzoDSupAioGZEcZQUaIvTbDBPsSP2CZPkiIsG', 'karyawan', 2),
  (4, 'EMP003', 'Ahmad Dani', '$2y$10$4lTnywdgBCuWBkYeHzoDSupAioGZEcZQUaIvTbDBPsSP2CZPkiIsG', 'karyawan', 3),
  (5, 'EMP004', 'Dewi Lestari', '$2y$10$4lTnywdgBCuWBkYeHzoDSupAioGZEcZQUaIvTbDBPsSP2CZPkiIsG', 'karyawan', 1),
  (6, 'EMP005', 'Ahmad Setiawan', '$2y$10$4lTnywdgBCuWBkYeHzoDSupAioGZEcZQUaIvTbDBPsSP2CZPkiIsG', 'karyawan', 1),
  (7, 'EMP006', 'Dewi Nuraini', '$2y$10$4lTnywdgBCuWBkYeHzoDSupAioGZEcZQUaIvTbDBPsSP2CZPkiIsG', 'karyawan', 3),
  (8, 'EMP007', 'Rizky Pratama', '$2y$10$4lTnywdgBCuWBkYeHzoDSupAioGZEcZQUaIvTbDBPsSP2CZPkiIsG', 'karyawan', 3),
  (9, 'EMP008', 'Putri Anggraini', '$2y$10$4lTnywdgBCuWBkYeHzoDSupAioGZEcZQUaIvTbDBPsSP2CZPkiIsG', 'karyawan', 2),
  (10, 'EMP009', 'Fajar Nugroho', '$2y$10$4lTnywdgBCuWBkYeHzoDSupAioGZEcZQUaIvTbDBPsSP2CZPkiIsG', 'karyawan', 1),
  (11, 'EMP010', 'Nanda Wijaya', '$2y$10$4lTnywdgBCuWBkYeHzoDSupAioGZEcZQUaIvTbDBPsSP2CZPkiIsG', 'karyawan', 3);

SELECT setval(pg_get_serial_sequence('divisi', 'id'), (SELECT MAX(id) FROM divisi));
SELECT setval(pg_get_serial_sequence('users', 'id'), (SELECT MAX(id) FROM users));
SELECT setval(pg_get_serial_sequence('jenis_status', 'id'), (SELECT MAX(id) FROM jenis_status));
