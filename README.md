# SiKaryawan — Sistem Pelaporan Ketidakhadiran & Izin Karyawan

Aplikasi web PHP + MySQL (PDO) untuk XAMPP, dengan tampilan mobile-first sesuai wireframe.

## Instalasi (XAMPP)

1. Jalankan **Apache** dan **MySQL** di XAMPP Control Panel.
2. Ekstrak folder `sikaryawan` ke `C:\xampp\htdocs\` sehingga menjadi `C:\xampp\htdocs\sikaryawan\`.
3. Buka `http://localhost/phpmyadmin` → tab **Import** → pilih `database/sikaryawan.sql` → **Import**.
   (Database `sikaryawan` dibuat otomatis.)
4. Buka **http://localhost/sikaryawan/** di browser (di HP: gunakan IP komputer, mis. `http://192.168.1.10/sikaryawan/`).

Jika MySQL Anda memakai password untuk `root`, ubah `includes/config.php`.

## Akun contoh

| Peran | ID Karyawan | Password |
|---|---|---|
| Administrator | `ADM001` | `admin123` |
| Karyawan (10 akun) | `EMP001` … `EMP010` | `karyawan123` |

**Ganti password setelah login pertama** (Admin → Kelola Karyawan → Reset password).

## Fitur

**Karyawan**
- Login (dengan "Ingat perangkat ini")
- Dashboard: sambutan, statistik bulan ini, riwayat terakhir
- Buat laporan: WFH, WFC, Sakit, Cuti, Izin, Terlambat Masuk (nomor referensi otomatis)
- Data Laporan: riwayat laporan sendiri + filter + export CSV

**Administrator**
- Admin Dashboard: rekap hari ini, persentase laporan kehadiran/ketidakhadiran per karyawan untuk bulan ini, dan laporan terbaru
- Mengunduh rekap bulanan per karyawan dalam format CSV yang kompatibel dengan Excel
- Membuat akun karyawan; pendaftaran mandiri tidak tersedia
- Data Laporan: semua karyawan, filter nama/tanggal/status/jenis, pagination, export CSV (bisa dibuka di Excel)
- Detail laporan: Setujui / Tolak dengan catatan HR
- Kelola Karyawan: tambah akun, ubah nama, reset password, aktif/nonaktif, dan hapus akun beserta riwayat laporannya

## Struktur

```
sikaryawan/
├── index.php, login.php, logout.php, lupa_sandi.php
├── dashboard.php          (dashboard karyawan)
├── buat_laporan.php       (form + halaman sukses)
├── data_laporan.php       (daftar + filter + pagination)
├── detail.php             (detail + keputusan HR)
├── admin.php              (dashboard admin)
├── karyawan.php           (kelola akun, admin)
├── export.php             (CSV)
├── export_bulanan.php     (rekap bulanan admin, CSV untuk Excel)
├── includes/              (config, db, auth, layout, helper)
├── assets/css, assets/js
└── database/sikaryawan.sql
```

## Keamanan yang sudah diterapkan
Password di-hash (bcrypt), semua query memakai prepared statement, token CSRF di semua form,
output di-escape, pembatasan percobaan login, session HttpOnly, karyawan hanya bisa melihat laporannya sendiri,
dan folder `includes/` & `database/` diblokir lewat `.htaccess`.

## Mengubah pengaturan
Di `includes/config.php`: koneksi database, jumlah data per halaman, kontak HR, dan batas jam lapor.
