<?php
require_once __DIR__ . '/includes/layout.php';
$u = require_login();
if ($u['role'] === 'admin') {
    redirect(home_for($u));
}
$db = db();
$jenisList = daftar_jenis();

/* ---------- Halaman sukses (setelah redirect) ---------- */
if (isset($_GET['sukses'])) {
    $st = $db->prepare('SELECT no_referensi, status FROM laporan WHERE no_referensi = ? AND user_id = ?');
    $st->execute([(string)$_GET['sukses'], $u['id']]);
    if ($lap = $st->fetch()) {
        page_start('Buat Laporan', 'buat');
        ?>
        <section class="card success-card">
            <span class="success-badge"><?= icon('check-circle', 48) ?></span>
            <span class="chip chip-disetujui chip-lg"><?= icon('shield', 16) ?> Terkirim Aman</span>
            <h2>Laporan berhasil dikirim!</h2>
            <p>Terima kasih. Laporan ketidakhadiran Anda telah tersimpan dalam sistem. HR akan segera meninjau permohonan Anda.</p>
            <dl class="ref-box">
                <dt>No. Referensi</dt><dd>#<?= h($lap['no_referensi']) ?></dd>
                <dt>Status</dt><dd class="text-ok">Menunggu Review</dd>
            </dl>
            <a class="btn btn-dark btn-block" href="<?= h(home_for($u)) ?>"><?= icon('dashboard', 18) ?> Kembali ke Dashboard</a>
        </section>
        <p class="help-note"><?= icon('info', 16) ?> Butuh bantuan mendesak? Hubungi HR Admin: <?= h(HR_CONTACT) ?></p>
        <?php
        page_end('buat');
        exit;
    }
}

/* ---------- Proses formulir ---------- */
$errors = [];
$form = [
    'tanggal'    => date('Y-m-d'),
    'jenis_id'   => 0,
    'keterangan' => '',
];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $form['tanggal']    = trim((string)($_POST['tanggal'] ?? ''));
    $form['jenis_id']   = (int)($_POST['jenis_id'] ?? 0);
    $form['keterangan'] = trim((string)($_POST['keterangan'] ?? ''));

    if (!csrf_valid()) {
        $errors[] = 'Sesi formulir kedaluwarsa. Muat ulang halaman lalu kirim kembali.';
    }

    if (!valid_date($form['tanggal'])) {
        $errors[] = 'Tanggal tidak valid.';
    } else {
        $selisih = (strtotime($form['tanggal']) - strtotime(date('Y-m-d'))) / 86400;
        if ($selisih < -14) $errors[] = 'Laporan hanya dapat dibuat maksimal 14 hari ke belakang.';
        if ($selisih > 90)  $errors[] = 'Tanggal laporan terlalu jauh ke depan (maksimal 90 hari).';
    }

    $jenis = null;
    foreach ($jenisList as $j) {
        if ((int)$j['id'] === $form['jenis_id']) $jenis = $j;
    }
    if (!$jenis) {
        $errors[] = 'Pilih status kehadiran.';
    } elseif ($jenis['kategori'] !== 'hadir' && mb_strlen($form['keterangan']) < 5) {
        $errors[] = 'Keterangan wajib diisi (minimal 5 karakter) untuk ' . $jenis['label_pendek'] . '.';
    }
    if (mb_strlen($form['keterangan']) > 1000) {
        $errors[] = 'Keterangan maksimal 1000 karakter.';
    }

    if (!$errors) {
        $cek = $db->prepare('SELECT 1 FROM laporan WHERE user_id = ? AND tanggal = ? AND jenis_id = ?');
        $cek->execute([$u['id'], $form['tanggal'], $form['jenis_id']]);
        if ($cek->fetchColumn()) {
            $errors[] = 'Anda sudah mengirim laporan ' . $jenis['label_pendek'] . ' untuk tanggal ' . tgl_id($form['tanggal']) . '.';
        }
    }

    if (!$errors) {
        $ref = buat_no_referensi();
        $ins = $db->prepare(
            'INSERT INTO laporan (no_referensi, user_id, tanggal, jenis_id, keterangan) VALUES (?, ?, ?, ?, ?)'
        );
        $ins->execute([$ref, $u['id'], $form['tanggal'], $form['jenis_id'], $form['keterangan'] ?: null]);
        redirect('buat_laporan.php?sukses=' . urlencode($ref));
    }
}

page_start('Buat Laporan', 'buat');
?>
<section class="card banner">
    <span class="tile tile-indigo-solid"><?= icon('file-plus', 22) ?></span>
    <div>
        <h3>Formulir Kehadiran</h3>
        <p>Catat kehadiran harianmu dengan cepat &amp; akurat.</p>
    </div>
    <span class="chip chip-sky"><?= icon('check-circle', 14) ?> Online</span>
</section>

<section class="card">
    <?php if ($errors): ?>
        <div class="alert alert-error" role="alert"><?= icon('alert', 18) ?>
            <div><?php foreach ($errors as $e): ?><div><?= h($e) ?></div><?php endforeach; ?></div>
        </div>
    <?php endif; ?>

    <form method="post" novalidate>
        <?= csrf_field() ?>

        <label class="field-label" for="tanggal"><?= icon('calendar', 16) ?> Tanggal</label>
        <input class="input" type="date" id="tanggal" name="tanggal" value="<?= h($form['tanggal']) ?>"
               min="<?= date('Y-m-d', strtotime('-14 days')) ?>" max="<?= date('Y-m-d', strtotime('+90 days')) ?>" required>
        <small class="hint">Format: Hari / Bulan / Tahun</small>

        <label class="field-label" for="jenis_id"><?= icon('id-card', 16) ?> Status Kehadiran</label>
        <select class="input" id="jenis_id" name="jenis_id" required>
            <?php foreach ($jenisList as $j): ?>
                <option value="<?= (int)$j['id'] ?>" data-wajib="<?= $j['kategori'] === 'hadir' ? '0' : '1' ?>"
                    <?= $form['jenis_id'] === (int)$j['id'] ? 'selected' : '' ?>><?= h($j['nama']) ?></option>
            <?php endforeach; ?>
        </select>

        <label class="field-label" for="keterangan"><?= icon('file-text', 16) ?> Keterangan <small id="ketWajib" class="req" hidden>wajib diisi</small></label>
        <textarea class="input" id="keterangan" name="keterangan" rows="4" maxlength="1000"
                  placeholder="Tuliskan detail aktivitas atau catatan tambahan di sini..."><?= h($form['keterangan']) ?></textarea>

        <div class="btn-row">
            <a class="btn btn-soft" href="<?= h(home_for($u)) ?>">Batal</a>
            <button class="btn btn-primary" type="submit"><?= icon('send', 16) ?> Kirim Laporan</button>
        </div>
    </form>
</section>

<section class="card tip">
    <span class="tile tile-navy"><?= icon('lightbulb', 20) ?></span>
    <div>
        <h4>Tips Kehadiran</h4>
        <p>Pastikan laporan dikirimkan sebelum jam <?= h(DEADLINE_LAPOR) ?> pagi setiap hari kerja agar status kehadiran tercatat tepat waktu oleh sistem HR.</p>
    </div>
</section>
<?php page_end('buat'); ?>
