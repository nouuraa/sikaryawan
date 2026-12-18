
<?php

// Aktifkan output buffering untuk mencegah output
// terkirim sebelum header dan session disiapkan.
ob_start();

// Jalankan router
$path = parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH);
$path = trim($path, '/');

if ($path === '') {
    $page = 'index.php';
} else {
    $page = preg_replace('/\.php$/', '', $path) . '.php';
}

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

$file = dirname(__DIR__) . '/' . $page;

if (is_file($file)) {
    require $file;
} else {
    http_response_code(404);
    exit('File tidak ditemukan.');
}
