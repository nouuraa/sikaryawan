<?php
/**
 * Konfigurasi SiKaryawan
 * Sesuaikan jika pengaturan MySQL XAMPP Anda berbeda.
 */
define('APP_NAME', 'SiKaryawan');
define('APP_VERSION', 'v2.4');

// --- Database (default XAMPP: user "root", password kosong) ---
define('DB_HOST', 'localhost');
define('DB_NAME', 'sikaryawan');
define('DB_USER', 'root');
define('DB_PASS', '');
define('DB_CHARSET', 'utf8mb4');

// --- Aplikasi ---
define('PER_PAGE', 8);                 // jumlah laporan per halaman
define('HR_CONTACT', 'hr@perusahaan.co.id'); // kontak HR yang ditampilkan di aplikasi
define('DEADLINE_LAPOR', '09:00');     // batas jam lapor (ditampilkan di tips)

date_default_timezone_set('Asia/Jakarta');
