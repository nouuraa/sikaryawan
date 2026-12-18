
<?php

// Jalankan session terlebih dahulu
if (session_status() === PHP_SESSION_NONE) {
    session_name('SIKARYAWANSESS');

    ini_set('session.use_strict_mode', '1');
    ini_set('session.use_only_cookies', '1');
    ini_set('session.gc_maxlifetime', (string)(30 * 86400));

    session_set_cookie_params([
        'lifetime' => 0,
        'path' => '/',
        'secure' => true,
        'httponly' => true,
        'samesite' => 'Lax'
    ]);

    session_start();
}

// Panggil koneksi dan helpers setelah session
require_once __DIR__ . '/db.php';
require_once __DIR__ . '/helpers.php';


function current_user(): ?array
{
    static $user = false;

    if ($user === false) {
        $user = null;

        if (!empty($_SESSION['uid'])) {
            $st = db()->prepare(
                'SELECT u.*, d.nama AS divisi FROM users u
                 LEFT JOIN divisi d ON d.id = u.divisi_id
                 WHERE u.id = ? AND u.aktif = 1'
            );

            $st->execute([$_SESSION['uid']]);
            $user = $st->fetch() ?: null;

            if (!$user) {
                unset($_SESSION['uid']);
            }
        }
    }

    return $user;
}


function is_admin(): bool
{
    $u = current_user();
    return $u && $u['role'] === 'admin';
}


function require_login(): array
{
    $u = current_user();

    if (!$u) {
        redirect('login.php');
    }

    return $u;
}


function require_admin(): array
{
    $u = require_login();

    if ($u['role'] !== 'admin') {
        http_response_code(403);
        flash('error', 'Halaman ini hanya untuk Administrator.');
        redirect('dashboard.php');
    }

    return $u;
}


function home_for(array $u): string
{
    return $u['role'] === 'admin'
        ? 'admin.php'
        : 'dashboard.php';
}


function daftar_jenis(): array
{
    static $rows = null;

    if ($rows === null) {
        $rows = db()->query(
            'SELECT * FROM jenis_status ORDER BY id'
        )->fetchAll();
    }

    return $rows;
}
