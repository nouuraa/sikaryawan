
<?php

// Ambil alamat halaman yang diminta
$path = parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH);
$path = trim($path, '/');

// Jika halaman utama
if ($path === '') {
    $page = 'index.php';
} else {
    // Hilangkan ekstensi .php jika ada
    $page = preg_replace('/\.php$/', '', $path) . '.php';
}

// Daftar halaman yang boleh dibuka
$allowedPages = [
    'index.php',
    'login.php',
    'logout.php',
    'daftar.php',
    'lupa_sandi.php',
    'admin.php',
    'dashboard.php',
    'karyawan.php',
    'buat_laporan.php',
    'data_laporan.php',
    'detail.php',
    'export.php',
    'export_bulanan.php'
];

if (!in_array($page, $allowedPages, true)) {
    http_response_code(404);
    exit('Halaman tidak ditemukan.');
}

// Jalankan halaman PHP
$file = dirname(__DIR__) . '/' . $page;

if (is_file($file)) {
    require $file;
} else {
    http_response_code(404);
    exit('File tidak ditemukan.');
}
