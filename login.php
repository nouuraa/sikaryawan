<?php
require_once __DIR__ . '/includes/layout.php';

if ($u = current_user()) {
    redirect(home_for($u));
}

$error = '';
$idInput = '';
$maxGagal = 5;
$kunciDetik = 300;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $idInput  = trim((string)($_POST['username'] ?? ''));
    $password = (string)($_POST['password'] ?? '');

    if (!csrf_valid()) {
        $error = 'Sesi formulir kedaluwarsa. Muat ulang halaman lalu coba lagi.';
    } elseif (($_SESSION['gagal'] ?? 0) >= $maxGagal && time() - ($_SESSION['gagal_waktu'] ?? 0) < $kunciDetik) {
        $error = 'Terlalu banyak percobaan gagal. Coba lagi dalam beberapa menit.';
    } elseif ($idInput === '' || $password === '') {
        $error = 'Isi ID Karyawan dan password.';
    } else {
        $st = db()->prepare('SELECT * FROM users WHERE id_karyawan = ? AND aktif = 1');
        $st->execute([$idInput]);
        $row = $st->fetch();

        if ($row && password_verify($password, $row['password'])) {
            session_regenerate_id(true);
            $_SESSION['uid'] = (int)$row['id'];
            unset($_SESSION['gagal'], $_SESSION['gagal_waktu']);

            if (!empty($_POST['ingat'])) {
                // "Ingat perangkat ini": cookie sesi bertahan 30 hari
                setcookie(session_name(), session_id(), [
                    'expires' => time() + 30 * 86400, 'path' => '/', 'httponly' => true, 'samesite' => 'Lax',
                ]);
            }
            redirect(home_for($row));
        }
        $_SESSION['gagal'] = ($_SESSION['gagal'] ?? 0) + 1;
        $_SESSION['gagal_waktu'] = time();
        $error = 'ID Karyawan atau password salah.';
    }
}

page_start('Masuk', '', ['body' => 'page-login', 'nav' => false]);
?>
<section class="login-card">
    <div class="login-brand">
        <span class="brand-mark"><?= icon('id-card', 32) ?></span>
        <h1><?= h(APP_NAME) ?></h1>
        <p>Sistem Pelaporan Ketidakhadiran<br>dan Izin Karyawan</p>
    </div>

    <?php if ($error): ?>
        <div class="alert alert-error" role="alert"><?= icon('alert', 18) ?><span><?= h($error) ?></span></div>
    <?php endif; ?>

    <form method="post" autocomplete="on" novalidate>
        <?= csrf_field() ?>
        <label class="field-label" for="username">Username</label>
        <div class="input-icon">
            <?= icon('user', 18) ?>
            <input type="text" id="username" name="username" placeholder="Masukkan ID Karyawan"
                   value="<?= h($idInput) ?>" autocomplete="username" autocapitalize="characters" required autofocus>
        </div>

        <div class="label-row">
            <label class="field-label" for="password">Password</label>
            <a class="link" href="lupa_sandi.php">Lupa sandi?</a>
        </div>
        <div class="input-icon">
            <?= icon('lock', 18) ?>
            <input type="password" id="password" name="password" placeholder="••••••••" autocomplete="current-password" required>
            <button type="button" class="eye" data-toggle-password="#password" aria-label="Tampilkan password">
                <span class="eye-on"><?= icon('eye', 18) ?></span><span class="eye-off" hidden><?= icon('eye-off', 18) ?></span>
            </button>
        </div>

        <label class="check">
            <input type="checkbox" name="ingat" value="1"> <span>Ingat perangkat ini</span>
        </label>

        <button class="btn btn-dark btn-block" type="submit">Login <?= icon('arrow-right', 18) ?></button>
    </form>

    <p class="secure-note">Akun karyawan dibuat oleh Administrator. Hubungi HR untuk mendapatkan akses.</p>
    <p class="secure-note"><?= icon('shield', 16) ?> Koneksi Aman &amp; Terenkripsi · HR Portal <?= h(APP_VERSION) ?></p>
</section>
<?php page_end(); ?>
