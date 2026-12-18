<?php
require_once __DIR__ . '/includes/layout.php';
$u = require_admin();
$db = db();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $aksi = (string)($_POST['aksi'] ?? '');

    if (!csrf_valid()) {
        flash('error', 'Sesi formulir kedaluwarsa. Coba lagi.');
        redirect('karyawan.php');
    }

    if ($aksi === 'tambah') {
        $idk   = strtoupper(trim((string)($_POST['id_karyawan'] ?? '')));
        $nama  = trim((string)($_POST['nama'] ?? ''));
        $pass  = (string)($_POST['password'] ?? '');
        $divId = (int)($_POST['divisi_id'] ?? 0) ?: null;

        if (!preg_match('/^[A-Z0-9._-]{3,20}$/', $idk)) {
            flash('error', 'ID Karyawan 3–20 karakter (huruf, angka, titik, strip).');
        } elseif (mb_strlen($nama) < 3 || mb_strlen($nama) > 100) {
            flash('error', 'Nama lengkap 3–100 karakter.');
        } elseif (strlen($pass) < 6) {
            flash('error', 'Password minimal 6 karakter.');
        } else {
            $cek = $db->prepare('SELECT 1 FROM users WHERE id_karyawan = ?');
            $cek->execute([$idk]);
            if ($cek->fetchColumn()) {
                flash('error', 'ID Karyawan ' . $idk . ' sudah dipakai.');
            } else {
                $db->prepare("INSERT INTO users (id_karyawan, nama, password, role, divisi_id) VALUES (?, ?, ?, 'karyawan', ?)")
                   ->execute([$idk, $nama, password_hash($pass, PASSWORD_DEFAULT), $divId]);
                flash('success', 'Akun ' . $idk . ' berhasil dibuat.');
            }
        }
    } elseif ($aksi === 'ubah_nama') {
        $uid = (int)($_POST['uid'] ?? 0);
        $nama = trim((string)($_POST['nama'] ?? ''));
        if (mb_strlen($nama) < 3 || mb_strlen($nama) > 100) {
            flash('error', 'Nama lengkap harus 3–100 karakter.');
        } else {
            $st = $db->prepare("UPDATE users SET nama = ? WHERE id = ? AND role = 'karyawan'");
            $st->execute([$nama, $uid]);
            if ($st->rowCount()) {
                flash('success', 'Nama akun karyawan berhasil diperbarui.');
            } else {
                flash('error', 'Akun karyawan tidak ditemukan atau nama tidak berubah.');
            }
        }
    } elseif ($aksi === 'hapus') {
        $uid = (int)($_POST['uid'] ?? 0);
        if ($uid === (int)$u['id']) {
            flash('error', 'Anda tidak dapat menghapus akun sendiri.');
        } else {
            $st = $db->prepare("DELETE FROM users WHERE id = ? AND role = 'karyawan'");
            $st->execute([$uid]);
            if ($st->rowCount()) {
                flash('success', 'Akun karyawan dan seluruh riwayat laporannya berhasil dihapus.');
            } else {
                flash('error', 'Akun karyawan tidak ditemukan.');
            }
        }
    } elseif ($aksi === 'reset') {
        $uid = (int)($_POST['uid'] ?? 0);
        $pass = (string)($_POST['password'] ?? '');
        if (strlen($pass) < 6) {
            flash('error', 'Password baru minimal 6 karakter.');
        } else {
            $st = $db->prepare("UPDATE users SET password = ? WHERE id = ? AND role = 'karyawan'");
            $st->execute([password_hash($pass, PASSWORD_DEFAULT), $uid]);
            $berhasil = $st->rowCount() > 0;
            flash($berhasil ? 'success' : 'error', $berhasil ? 'Password berhasil direset.' : 'Akun karyawan tidak ditemukan.');
        }
    } elseif ($aksi === 'toggle') {
        $uid = (int)($_POST['uid'] ?? 0);
        if ($uid === (int)$u['id']) {
            flash('error', 'Anda tidak dapat menonaktifkan akun sendiri.');
        } else {
            $st = $db->prepare("UPDATE users SET aktif = 1 - aktif WHERE id = ? AND role = 'karyawan'");
            $st->execute([$uid]);
            flash($st->rowCount() ? 'success' : 'error', $st->rowCount() ? 'Status akun diperbarui.' : 'Akun karyawan tidak ditemukan.');
        }
    }
    redirect('karyawan.php');
}

$users = $db->query(
    'SELECT u.*, d.nama AS divisi FROM users u LEFT JOIN divisi d ON d.id = u.divisi_id ORDER BY u.role, u.nama'
)->fetchAll();
$divisi = $db->query('SELECT * FROM divisi ORDER BY nama')->fetchAll();

page_start('Kelola Karyawan', 'karyawan', ['back' => 'admin.php']);
?>
<div class="page-intro tight">
    <div>
        <h2>Akun Karyawan</h2>
        <p><?= count($users) ?> akun terdaftar. Password disimpan terenkripsi (hash).</p>
    </div>
</div>

<details class="card collapsible">
    <summary><?= icon('plus-circle', 18) ?> Tambah akun baru</summary>
    <form method="post">
        <?= csrf_field() ?><input type="hidden" name="aksi" value="tambah">
        <label class="field-label" for="id_karyawan">ID Karyawan</label>
        <input class="input" id="id_karyawan" name="id_karyawan" placeholder="mis. EMP011" required>
        <label class="field-label" for="nama">Nama Lengkap</label>
        <input class="input" id="nama" name="nama" required>
        <div class="grid-2">
            <div>
                <label class="field-label" for="divisi_id">Divisi</label>
                <select class="input" id="divisi_id" name="divisi_id">
                    <option value="0">—</option>
                    <?php foreach ($divisi as $d): ?><option value="<?= (int)$d['id'] ?>"><?= h($d['nama']) ?></option><?php endforeach; ?>
                </select>
            </div>
        </div>
        <label class="field-label" for="password">Password awal</label>
        <input class="input" type="text" id="password" name="password" minlength="6" autocomplete="off" required>
        <button class="btn btn-primary btn-block" type="submit"><?= icon('plus', 18) ?> Buat Akun</button>
    </form>
</details>

<section class="list">
<?php foreach ($users as $r): ?>
    <article class="card user-row<?= $r['aktif'] ? '' : ' off' ?>">
        <div class="report-head">
            <span class="avatar"><?= h(inisial($r['nama'])) ?></span>
            <div class="row-main">
                <strong><?= h($r['nama']) ?></strong>
                <small><?= h($r['id_karyawan']) ?> · <?= h($r['divisi'] ?? '-') ?> · <?= $r['role'] === 'admin' ? 'Admin' : 'Karyawan' ?></small>
            </div>
            <span class="chip <?= $r['aktif'] ? 'chip-disetujui' : 'chip-ditolak' ?>"><?= $r['aktif'] ? 'Aktif' : 'Nonaktif' ?></span>
        </div>
        <div class="user-actions">
            <?php if ($r['role'] === 'karyawan'): ?>
            <details>
                <summary class="btn btn-soft btn-sm"><?= icon('user', 14) ?> Ubah nama</summary>
                <form method="post" class="inline-form">
                    <?= csrf_field() ?><input type="hidden" name="aksi" value="ubah_nama"><input type="hidden" name="uid" value="<?= (int)$r['id'] ?>">
                    <input class="input" type="text" name="nama" value="<?= h($r['nama']) ?>" minlength="3" maxlength="100" required>
                    <button class="btn btn-primary btn-sm" type="submit">Simpan</button>
                </form>
            </details>
            <details>
                <summary class="btn btn-soft btn-sm"><?= icon('key', 14) ?> Reset password</summary>
                <form method="post" class="inline-form">
                    <?= csrf_field() ?><input type="hidden" name="aksi" value="reset"><input type="hidden" name="uid" value="<?= (int)$r['id'] ?>">
                    <input class="input" type="text" name="password" placeholder="Password baru (min. 6)" minlength="6" autocomplete="off" required>
                    <button class="btn btn-primary btn-sm" type="submit">Simpan</button>
                </form>
            </details>
            <?php if ((int)$r['id'] !== (int)$u['id']): ?>
            <form method="post">
                <?= csrf_field() ?><input type="hidden" name="aksi" value="toggle"><input type="hidden" name="uid" value="<?= (int)$r['id'] ?>">
                <button class="btn btn-soft btn-sm" type="submit"><?= icon('power', 14) ?> <?= $r['aktif'] ? 'Nonaktifkan' : 'Aktifkan' ?></button>
            </form>
            <form method="post" onsubmit="return confirm('Hapus akun beserta seluruh riwayat laporannya? Tindakan ini tidak dapat dibatalkan.');">
                <?= csrf_field() ?><input type="hidden" name="aksi" value="hapus"><input type="hidden" name="uid" value="<?= (int)$r['id'] ?>">
                <button class="btn btn-danger btn-sm" type="submit"><?= icon('x', 14) ?> Hapus akun</button>
            </form>
            <?php endif; ?>
            <?php endif; ?>
        </div>
    </article>
<?php endforeach; ?>
</section>
<?php page_end('karyawan'); ?>
