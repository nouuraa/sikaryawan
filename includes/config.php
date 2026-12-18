<?php
/**
 * Konfigurasi SiKaryawan
 * PostgreSQL/Supabase menggunakan environment variable PG*.
 */
define('APP_NAME', 'SiKaryawan');
define('APP_VERSION', 'v2.4');

// --- Database ---
define('DB_DRIVER', getenv('DB_DRIVER') ?: 'pgsql');
define('DB_HOST', getenv('PGHOST') ?: 'aws-1-eu-west-1.pooler.supabase.com');
define('DB_PORT', getenv('PGPORT') ?: '6543');
define('DB_NAME', getenv('PGDATABASE') ?: 'postgres');
define('DB_USER', getenv('PGUSER') ?: 'postgres.hcbnmdagebyoclhdxjjn');
define('DB_PASS', getenv('PGPASSWORD') ?: 'NouraZT_123');
define('DB_SSLMODE', getenv('PGSSLMODE') ?: 'require');
define('DB_CHARSET', 'utf8mb4');

// --- Aplikasi ---
define('PER_PAGE', 8);                 // jumlah laporan per halaman
define('HR_CONTACT', 'hr@perusahaan.co.id'); // kontak HR yang ditampilkan di aplikasi
define('DEADLINE_LAPOR', '09:00');     // batas jam lapor (ditampilkan di tips)

date_default_timezone_set('Asia/Jakarta');
