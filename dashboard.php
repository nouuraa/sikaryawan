<?php
require_once __DIR__ . '/includes/layout.php';
$u = require_login();
if ($u['role'] === 'admin') {
    redirect(home_for($u));
}

$db = db();
$awalBulan = date('Y-m-01');
$akhirBulan = date('Y-m-t');

// Statistik bulan ini (laporan yang tidak ditolak)
$st = $db->prepare(
    "SELECT
        COALESCE(SUM(CASE WHEN j.kategori = 'hadir' THEN 1 ELSE 0 END), 0) AS hadir,
        COALESCE(SUM(CASE WHEN j.kategori <> 'hadir' THEN 1 ELSE 0 END), 0) AS izin
     FROM laporan l JOIN jenis_status j ON j.id = l.jenis_id
     WHERE l.user_id = ? AND l.tanggal BETWEEN ? AND ? AND l.status <> 'ditolak'"
);
$st->execute([$u['id'], $awalBulan, $akhirBulan]);
$stat = $st->fetch();

// Riwayat terakhir
$st = $db->prepare(
    'SELECT l.*, j.kode, j.label_pendek ' . 'FROM laporan l JOIN jenis_status j ON j.id = l.jenis_id
     WHERE l.user_id = ? ORDER BY l.tanggal DESC, l.id DESC LIMIT 3'
);
$st->execute([$u['id']]);
$riwayat = $st->fetchAll();

// Laporan hari ini
$st = $db->prepare(
    'SELECT l.status, j.label_pendek FROM laporan l JOIN jenis_status j ON j.id = l.jenis_id
     WHERE l.user_id = ? AND l.tanggal = ? ORDER BY l.id DESC'
);
$st->execute([$u['id'], date('Y-m-d')]);
$hariIni = $st->fetchAll();

page_start('Employee Dashboard', 'dashboard');
?>
<section class="hero hero-employee">
    <div class="hero-top">
        <span class="tag"><?= h($u['divisi'] ?? ($u['role'] === 'admin' ? 'Administrator' : 'Karyawan')) ?></span>
        <span class="hero-date"><?= h(hari_tgl()) ?></span>
    </div>
    <h2>Selamat Datang, <?= h($u['nama']) ?>!</h2>
    <?php if ($hariIni): ?>
        <p>Laporan hari ini sudah tercatat:
            <?= h(implode(', ', array_map(fn($r) => $r['label_pendek'] . ' (' . status_label($r['status']) . ')', $hariIni))) ?>.</p>
    <?php else: ?>
        <p>Semoga hari kerjamu menyenangkan dan produktif. Jangan lupa catat kehadiranmu hari ini.</p>
    <?php endif; ?>
</section>

<section class="card cta-card">
    <div class="cta-row">
        <span class="tile tile-indigo"><?= icon('file-plus', 24) ?></span>
        <div>
            <h3>Lapor Ketidakhadiran</h3>
            <p>Ajukan izin sakit, cuti, atau keperluan mendesak dengan cepat.</p>
        </div>
    </div>
    <a class="btn btn-primary btn-block" href="buat_laporan.php"><?= icon('plus-circle', 18) ?> Buat Laporan Ketidakhadiran</a>
</section>

<div class="section-head">
    <h3>Statistik Bulan Ini</h3>
    <a class="link" href="data_laporan.php"><?= h(bulan_tahun()) ?></a>
</div>
<section class="stat-grid">
    <div class="card stat">
        <span class="tile tile-gray"><?= icon('calendar-check', 20) ?></span>
        <strong class="stat-num"><?= (int)$stat['hadir'] ?></strong>
        <span class="stat-label">Hadir Tepat Waktu</span>
    </div>
    <div class="card stat">
        <span class="tile tile-sky"><?= icon('heart', 20) ?></span>
        <strong class="stat-num"><?= (int)$stat['izin'] ?></strong>
        <span class="stat-label">Sakit / Izin</span>
    </div>
</section>

<div class="section-head">
    <h3>Riwayat Terakhir</h3>
    <a class="link" href="data_laporan.php">Lihat Semua</a>
</div>
<section class="list">
    <?php if (!$riwayat): ?>
        <div class="card empty">
            <?= icon('file-text', 28) ?>
            <p>Belum ada laporan. Buat laporan pertamamu hari ini.</p>
        </div>
    <?php endif; ?>
    <?php foreach ($riwayat as $r): ?>
        <a class="card row-link" href="detail.php?id=<?= (int)$r['id'] ?>">
            <span class="tile tile-gray"><?= icon(jenis_icon($r['kode']), 20) ?></span>
            <div class="row-main">
                <strong><?= h($r['label_pendek']) ?><?= $r['keterangan'] ? ', ' . h(potong($r['keterangan'], 38)) : '' ?></strong>
                <small><?= h(tgl_id($r['tanggal'])) ?> • <?= h(status_label($r['status'])) ?></small>
            </div>
            <?= status_chip($r['status']) ?>
        </a>
    <?php endforeach; ?>
</section>
<?php page_end('dashboard'); ?>
