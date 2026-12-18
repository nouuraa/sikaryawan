<?php
require_once __DIR__ . '/includes/layout.php';

if ($u = current_user()) {
    redirect(home_for($u));
}

flash('error', 'Pendaftaran mandiri ditutup. Hubungi Administrator untuk membuat akun.');
redirect('login.php');
