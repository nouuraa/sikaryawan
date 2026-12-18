<?php
require_once __DIR__ . '/includes/layout.php';
require_once __DIR__ . '/includes/queries.php';
$u = require_admin();
$db = db();

$hari   = date('Y-m-d');
$kemarin = date('Y-m-d', strtotime('-1 day'));
$now  = hitung_per_jenis($hari);
$lalu = hitung_per_jenis($kemarin);

// Kartu rekap: [kode, label, ikon, warna tile]
$kartu = [
    ['sakit', 'Sakit',        'medkit',     'tile-red'],
    ['wfc',   'WFC (Client)', 'building',   'tile-sky'],
    ['cuti',  'Cuti',         'calendar-x', 'tile-violet'],
    ['wfh',   'WFH (Remote)', 'home',       'tile-navy-soft'],
];
$maxKode = array_search(max($now), $now, true);

function badge_rekap(string $kode, array $now, array $lalu, string $maxKode): array
{
    if ($kode === 'cuti') return ['Terjadwal', 'chip-violet'];
    if ($kode === $maxKode && ($now[$kode] ?? 0) > 0) return ['Mayoritas', 'chip-navy'];
    $d = ($now[$kode] ?? 0) - ($lalu[$kode] ?? 0);
    if ($d > 0) return ['+' . $d . ' dari kemarin', $kode === 'sakit' ? 'chip-red' : 'chip-sky'];
    if ($d < 0) return [$d . ' dari kemarin', 'chip-sky'];
    return ['Stabil', 'chip-sky'];
}

$terlambat = $now['terlambat'] ?? 0;
$pending = (int)$db->query("SELECT COUNT(*) FROM laporan WHERE status = 'pending'")->fetchColumn();

$awalBulan = date('Y-m-01');
$statKaryawan = $db->prepare(
    "SELECT u.id, u.nama,
            COALESCE(SUM(CASE WHEN j.kategori = 'hadir' THEN 1 ELSE 0 END), 0) AS hadir,
            COALESCE(SUM(CASE WHEN j.kategori = 'tidak_hadir' THEN 1 ELSE 0 END), 0) AS tidak_hadir
     FROM users u
     LEFT JOIN laporan l
       ON l.user_id = u.id AND l.tanggal BETWEEN ? AND ? AND l.status <> 'ditolak'
     LEFT JOIN jenis_status j
       ON j.id = l.jenis_id AND j.kategori IN ('hadir', 'tidak_hadir')
     WHERE u.role = 'karyawan' AND u.aktif = 1
     GROUP BY u.id, u.nama
     ORDER BY u.nama"
);
$statKaryawan->execute([$awalBulan, $hari]);
$statKaryawan = $statKaryawan->fetchAll();
$totalHadir = array_sum(array_column($statKaryawan, 'hadir'));
$totalTidakHadir = array_sum(array_column($statKaryawan, 'tidak_hadir'));
$totalTercatat = $totalHadir + $totalTidakHadir;
$persenHadir = $totalTercatat ? round($totalHadir / $totalTercatat * 100, 1) : 0;
$persenTidakHadir = $totalTercatat ? round($totalTidakHadir / $totalTercatat * 100, 1) : 0;

$terbaru = $db->query(
    'SELECT l.id, l.keterangan, l.status, u.nama, j.label_pendek
     FROM laporan l JOIN users u ON u.id = l.user_id JOIN jenis_status j ON j.id = l.jenis_id
     ORDER BY l.created_at DESC, l.id DESC LIMIT 5'
)->fetchAll();

page_start('Admin Dashboard', 'admin');
?>
<section class="hero hero-admin">
    <div class="hero-main">
        <p class="hero-kicker"><span class="tag">Administrator</span> • Live Monitor</p>
        <h2>Selamat Datang, <?= h($u['nama']) ?></h2>
        <p>Sistem absensi dan laporan operasional berjalan optimal.</p>
    </div>
    <span class="hero-shield"><?= icon('shield', 26) ?></span>
    <div class="hero-foot">
        <span><i class="dot dot-live"></i> Database Sinkron</span>
        <span>Update terakhir: <?= date('H:i') ?> WIB</span>
    </div>
</section>

<div class="section-head">
    <h3>Rekapitulasi Kehadiran &amp; Izin</h3>
    <span class="chip chip-soft">Hari Ini</span>
</div>
<section class="stat-grid">
    <?php foreach ($kartu as [$kode, $label, $ic, $tile]):
        [$teks, $kelas] = badge_rekap($kode, $now, $lalu, (string)$maxKode); ?>
        <a class="card stat stat-link" href="data_laporan.php?mulai=<?= $hari ?>&amp;selesai=<?= $hari ?>&amp;jenis=<?= $kode ?>">
            <div class="stat-top">
                <span class="tile <?= $tile ?>"><?= icon($ic, 20) ?></span>
                <span class="chip <?= $kelas ?>"><?= h($teks) ?></span>
            </div>
            <strong class="stat-num"><?= (int)($now[$kode] ?? 0) ?></strong>
            <span class="stat-label"><?= h($label) ?></span>
        </a>
    <?php endforeach; ?>
</section>

<div class="section-head">
    <h3>Persentase Kehadiran Karyawan</h3>
    <span class="chip chip-soft"><?= h(bulan_tahun()) ?></span>
</div>
<section class="stat-grid">
    <div class="card stat">
        <span class="tile tile-sky"><?= icon('calendar-check', 20) ?></span>
        <strong class="stat-num"><?= number_format($persenHadir, 1, ',', '.') ?>%</strong>
        <span class="stat-label">Kehadiran (<?= (int)$totalHadir ?> laporan)</span>
    </div>
    <div class="card stat">
        <span class="tile tile-red"><?= icon('heart', 20) ?></span>
        <strong class="stat-num"><?= number_format($persenTidakHadir, 1, ',', '.') ?>%</strong>
        <span class="stat-label">Ketidakhadiran (<?= (int)$totalTidakHadir ?> laporan)</span>
    </div>
</section>
<section class="card">
    <div class="section-head inner">
        <h3>Rincian per Karyawan</h3>
        <a class="link" href="karyawan.php">Kelola Karyawan</a>
    </div>
    <p class="muted">Persentase membandingkan jumlah laporan hadir dan tidak hadir bulan ini yang tidak ditolak, bukan total hari kerja. Laporan terlambat tidak dihitung.</p>
    <?php foreach ($statKaryawan as $r):
        $jumlah = (int)$r['hadir'] + (int)$r['tidak_hadir'];
        $hadirKaryawan = $jumlah ? round((int)$r['hadir'] / $jumlah * 100, 1) : 0;
        $tidakHadirKaryawan = $jumlah ? round((int)$r['tidak_hadir'] / $jumlah * 100, 1) : 0;
    ?>
        <div class="mini-report">
            <span class="avatar"><?= h(inisial($r['nama'])) ?></span>
            <div class="row-main">
                <strong><?= h($r['nama']) ?></strong>
                <small>
                    <?= $jumlah
                        ? 'Hadir ' . number_format($hadirKaryawan, 1, ',', '.') . '% · Tidak hadir ' . number_format($tidakHadirKaryawan, 1, ',', '.') . '%'
                        : 'Belum ada laporan bulan ini' ?>
                </small>
            </div>
        </div>
    <?php endforeach; ?>
</section>

<section class="card">
    <div class="section-head inner">
        <h3>Unduh Rekap Bulanan</h3>
    </div>
    <p class="muted">Unduh ringkasan per karyawan, status laporan, dan persentase kehadiran dalam format CSV yang bisa dibuka di Excel.</p>
    <form method="get" action="export_bulanan.php">
        <label class="field-label" for="bulan_rekap">Pilih Bulan</label>
        <input class="input" type="month" id="bulan_rekap" name="bulan" value="<?= date('Y-m') ?>" required>
        <button class="btn btn-dark btn-block" type="submit"><?= icon('download', 18) ?> Unduh Rekap Excel</button>
    </form>
</section>

<section class="card action-row">
    <span class="tile tile-gray"><?= icon('clock', 22) ?></span>
    <div class="row-main">
        <strong>Izin Terlambat Masuk</strong>
        <small><?= (int)$terlambat ?> Karyawan hari ini</small>
    </div>
    <a class="btn btn-dark btn-sm" href="data_laporan.php?mulai=<?= $hari ?>&amp;selesai=<?= $hari ?>&amp;jenis=terlambat">Kelola</a>
</section>

<section class="card action-row">
    <span class="tile tile-violet"><?= icon('hourglass', 22) ?></span>
    <div class="row-main">
        <strong>Menunggu Validasi</strong>
        <small><?= $pending ?> laporan perlu ditinjau HR</small>
    </div>
    <a class="btn btn-primary btn-sm" href="data_laporan.php?status=pending&amp;mulai=&amp;selesai=">Tinjau</a>
</section>

<section class="card">
    <div class="section-head inner">
        <h3>Laporan Terbaru</h3>
        <a class="link" href="data_laporan.php">Lihat Semua</a>
    </div>
    <?php if (!$terbaru): ?>
        <p class="muted center">Belum ada laporan masuk.</p>
    <?php endif; ?>
    <?php foreach ($terbaru as $r): ?>
        <a class="mini-report" href="detail.php?id=<?= (int)$r['id'] ?>">
            <span class="avatar"><?= h(inisial($r['nama'])) ?></span>
            <div class="row-main">
                <strong><?= h($r['nama']) ?></strong>
                <small><?= h($r['label_pendek']) ?><?= $r['keterangan'] ? ' • ' . h(potong($r['keterangan'], 40)) : '' ?></small>
            </div>
            <?= status_chip($r['status']) ?>
        </a>
    <?php endforeach; ?>
</section>

<a class="card action-row link-card" href="karyawan.php">
    <span class="tile tile-sky"><?= icon('users', 22) ?></span>
    <div class="row-main">
        <strong>Kelola Karyawan</strong>
        <small>Tambah akun, reset password, nonaktifkan</small>
    </div>
    <?= icon('arrow-right', 18) ?>
</a>
<?php page_end('admin'); ?>
