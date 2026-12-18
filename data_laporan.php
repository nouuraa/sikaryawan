<?php
require_once __DIR__ . '/includes/layout.php';
require_once __DIR__ . '/includes/queries.php';
$u = require_login();
$admin = $u['role'] === 'admin';
$db = db();

[$where, $params, $f] = filter_laporan($u, $_GET);

$st = $db->prepare('SELECT COUNT(*) ' . SQL_LAPORAN_FROM . ' ' . $where);
$st->execute($params);
$total = (int)$st->fetchColumn();

$totalHal = max(1, (int)ceil($total / PER_PAGE));
$hal = min(max(1, (int)($_GET['hal'] ?? 1)), $totalHal);
$offset = ($hal - 1) * PER_PAGE;

$st = $db->prepare(
    'SELECT l.id, l.no_referensi, l.tanggal, l.keterangan, l.status, u.nama, j.label_pendek, j.kode '
    . SQL_LAPORAN_FROM . ' ' . $where
    . ' ORDER BY l.tanggal DESC, l.id DESC LIMIT ' . (int)PER_PAGE . ' OFFSET ' . (int)$offset
);
$st->execute($params);
$rows = $st->fetchAll();

$karyawan = $admin ? $db->query("SELECT id, nama FROM users WHERE aktif = 1 ORDER BY nama")->fetchAll() : [];

// Query string untuk pagination & export (mempertahankan filter)
$qs = [
    'karyawan' => $f['karyawan'] ?: '',
    'mulai' => $f['mulai'], 'selesai' => $f['selesai'],
    'status' => $f['status'], 'jenis' => $f['jenis'],
];
$qsStr = http_build_query($qs);

page_start('Data Laporan', 'data');
?>
<div class="page-intro">
    <div>
        <h2><?= $admin ? 'Arsip Laporan Karyawan' : 'Riwayat Laporan Saya' ?></h2>
        <p><?= $admin ? 'Kelola dan verifikasi laporan harian seluruh personel.' : 'Pantau status semua laporan yang pernah kamu kirim.' ?></p>
    </div>
    <span class="tile tile-indigo-solid"><?= icon('folder', 22) ?></span>
</div>

<form class="card filter" method="get" action="data_laporan.php">
    <div class="filter-head">
        <span><?= icon('filter', 16) ?> Filter Laporan</span>
        <a class="link" href="data_laporan.php">Reset</a>
    </div>

    <?php if ($admin): ?>
        <label class="field-label" for="karyawan">Nama Karyawan</label>
        <select class="input" id="karyawan" name="karyawan">
            <option value="0">Semua Karyawan</option>
            <?php foreach ($karyawan as $k): ?>
                <option value="<?= (int)$k['id'] ?>" <?= $f['karyawan'] === (int)$k['id'] ? 'selected' : '' ?>><?= h($k['nama']) ?></option>
            <?php endforeach; ?>
        </select>
    <?php endif; ?>

    <div class="grid-2">
        <div>
            <label class="field-label" for="mulai">Tanggal Mulai</label>
            <input class="input" type="date" id="mulai" name="mulai" value="<?= h($f['mulai']) ?>">
        </div>
        <div>
            <label class="field-label" for="selesai">Tanggal Selesai</label>
            <input class="input" type="date" id="selesai" name="selesai" value="<?= h($f['selesai']) ?>">
        </div>
    </div>

    <div class="grid-2">
        <div>
            <label class="field-label" for="status">Status</label>
            <select class="input" id="status" name="status">
                <option value="">Semua</option>
                <?php foreach (['pending', 'disetujui', 'ditolak'] as $s): ?>
                    <option value="<?= $s ?>" <?= $f['status'] === $s ? 'selected' : '' ?>><?= h(status_label($s)) ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        <div>
            <label class="field-label" for="jenis">Jenis</label>
            <select class="input" id="jenis" name="jenis">
                <option value="">Semua</option>
                <?php foreach (daftar_jenis() as $j): ?>
                    <option value="<?= h($j['kode']) ?>" <?= $f['jenis'] === $j['kode'] ? 'selected' : '' ?>><?= h($j['label_pendek']) ?></option>
                <?php endforeach; ?>
            </select>
        </div>
    </div>

    <button class="btn btn-primary btn-block" type="submit"><?= icon('search', 18) ?> Tampilkan Laporan</button>
</form>

<div class="section-head">
    <h3>Daftar Data <span class="chip chip-sky"><?= $total ?> Data</span></h3>
    <a class="btn btn-soft btn-sm" href="export.php?<?= h($qsStr) ?>"><?= icon('download', 16) ?> Export</a>
</div>

<section class="list">
    <?php if (!$rows): ?>
        <div class="card empty">
            <?= icon('search', 28) ?>
            <p>Tidak ada laporan yang cocok. Ubah rentang tanggal atau filter lalu coba lagi.</p>
        </div>
    <?php endif; ?>

    <?php foreach ($rows as $i => $r): ?>
        <article class="card report">
            <div class="report-head">
                <span class="num"><?= str_pad((string)($offset + $i + 1), 2, '0', STR_PAD_LEFT) ?></span>
                <div class="row-main">
                    <strong><?= h($r['nama']) ?></strong>
                    <small><?= h(tgl_id($r['tanggal'])) ?> · <?= h($r['label_pendek']) ?></small>
                </div>
                <?= status_chip($r['status']) ?>
            </div>
            <p class="report-text"><?= $r['keterangan'] ? h(potong($r['keterangan'], 160)) : '<em>Tanpa keterangan</em>' ?></p>
            <div class="report-foot">
                <span class="muted">ID: #<?= h($r['no_referensi']) ?></span>
                <a class="btn btn-primary btn-sm" href="detail.php?id=<?= (int)$r['id'] ?>"><?= icon('eye', 16) ?> Detail</a>
            </div>
        </article>
    <?php endforeach; ?>
</section>

<?php if ($totalHal > 1 || $total > 0): ?>
<nav class="pager" aria-label="Halaman">
    <?php if ($hal > 1): ?>
        <a class="btn btn-soft btn-sm" href="?<?= h($qsStr . '&hal=' . ($hal - 1)) ?>">Sebelumnya</a>
    <?php else: ?>
        <span class="btn btn-soft btn-sm disabled">Sebelumnya</span>
    <?php endif; ?>
    <span>Hal <?= $hal ?> dari <?= $totalHal ?></span>
    <?php if ($hal < $totalHal): ?>
        <a class="btn btn-primary btn-sm" href="?<?= h($qsStr . '&hal=' . ($hal + 1)) ?>">Selanjutnya</a>
    <?php else: ?>
        <span class="btn btn-primary btn-sm disabled">Selanjutnya</span>
    <?php endif; ?>
</nav>
<?php endif; ?>
<?php page_end('data'); ?>
