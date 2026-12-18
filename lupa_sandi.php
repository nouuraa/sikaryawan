<?php
require_once __DIR__ . '/includes/layout.php';
page_start('Lupa Sandi', '', ['body' => 'page-login', 'nav' => false]);
?>
<section class="login-card">
    <div class="login-brand">
        <span class="brand-mark"><?= icon('key', 30) ?></span>
        <h1>Lupa sandi?</h1>
        <p>Reset password dilakukan oleh HR Admin demi keamanan akun.</p>
    </div>
    <div class="info-box">
        <?= icon('info', 18) ?>
        <p>Hubungi HR Admin di <strong><?= h(HR_CONTACT) ?></strong> dengan menyebutkan ID Karyawan Anda. Password baru akan diberikan setelah identitas diverifikasi.</p>
    </div>
    <a class="btn btn-dark btn-block" href="login.php"><?= icon('arrow-left', 18) ?> Kembali ke Login</a>
</section>
<?php page_end(); ?>
