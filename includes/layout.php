<?php
require_once __DIR__ . '/auth.php';

/**
 * Membuka halaman.
 * $opts: back (url tombol kembali), nav (bool, default true), body (class tambahan)
 */
function page_start(string $title, string $active = '', array $opts = []): void
{
    $u = current_user();
    $back = $opts['back'] ?? null;
    $showNav = ($opts['nav'] ?? true) && $u;
    ?>
<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
<meta name="theme-color" content="#1e293b">
<title><?= h($title) ?> · <?= h(APP_NAME) ?></title>
<link rel="stylesheet" href="assets/css/style.css">
</head>
<body class="<?= h($opts['body'] ?? '') ?>">
<div class="app">
<?php if ($u): ?>
    <header class="topbar">
        <?php if ($back): ?>
            <a class="icon-btn ghost" href="<?= h($back) ?>" aria-label="Kembali"><?= icon('arrow-left', 22) ?></a>
        <?php endif; ?>
        <span class="logo" aria-hidden="true"><?= icon('id-card', 18) ?></span>
        <h1 class="topbar-title"><?= h($opts['heading'] ?? $title) ?></h1>
        <div class="user-wrap">
            <button class="icon-btn dark" id="userBtn" aria-haspopup="true" aria-expanded="false" aria-label="Menu akun"><?= icon('user', 18) ?></button>
            <div class="user-menu" id="userMenu" hidden>
                <div class="um-name"><?= h($u['nama']) ?></div>
                <div class="um-sub"><?= h($u['id_karyawan']) ?> · <?= $u['role'] === 'admin' ? 'Administrator' : h($u['divisi'] ?? 'Karyawan') ?></div>
                <form method="post" action="logout.php">
                    <?= csrf_field() ?>
                    <button class="um-logout" type="submit"><?= icon('log-out', 16) ?> Keluar</button>
                </form>
            </div>
        </div>
    </header>
<?php endif; ?>
    <main class="content<?= $showNav ? ' has-nav' : '' ?>">
<?= flash_render() ?>
<?php
}

function page_end(string $active = ''): void
{
    $u = current_user();
    ?>
    </main>
<?php if ($u):
    if ($u['role'] === 'admin') {
        $items = [
            ['admin.php', 'shield', 'Admin', 'admin'],
            ['karyawan.php', 'users', 'Karyawan', 'karyawan'],
            ['data_laporan.php', 'folder', 'Laporan', 'data'],
        ];
    } else {
        $items = [
            ['dashboard.php', 'dashboard', 'Dashboard', 'dashboard'],
            ['buat_laporan.php', 'file-plus', 'Buat Laporan', 'buat'],
            ['data_laporan.php', 'folder', 'Data Laporan', 'data'],
        ];
    }
    ?>
    <nav class="bottom-nav" aria-label="Navigasi utama">
        <?php foreach ($items as [$href, $ic, $label, $key]): ?>
            <a href="<?= $href ?>" class="nav-item<?= $active === $key ? ' active' : '' ?>"<?= $active === $key ? ' aria-current="page"' : '' ?>>
                <?= icon($ic, 22) ?><span><?= h($label) ?></span>
            </a>
        <?php endforeach; ?>
    </nav>
<?php endif; ?>
</div>
<script src="assets/js/app.js"></script>
</body>
</html>
<?php
}
