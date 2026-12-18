<?php
require_once __DIR__ . '/includes/layout.php';
$u = require_login();
$admin = $u['role'] === 'admin';
$db = db();

$id = (int)($_GET['id'] ?? 0);
$st = $db->prepare(
    'SELECT l.*, u.nama, u.id_karyawan, d.nama AS divisi, j.nama AS jenis_nama, j.kode, j.label_pendek,
            r.nama AS reviewer
     FROM laporan l
     JOIN users u ON u.id = l.user_id
     LEFT JOIN divisi d ON d.id = u.divisi_id
     JOIN jenis_status j ON j.id = l.jenis_id
     LEFT JOIN users r ON r.id = l.direview_oleh
     WHERE l.id = ?'
);
$st->execute([$id]);
$lap = $st->fetch();

if (!$lap || (!$admin && (int)$lap['user_id'] !== (int)$u['id'])) {
    http_response_code(404);
    flash('error', 'Laporan tidak ditemukan.');
    redirect('data_laporan.php');
}

/* ---------- Keputusan HR ---------- */
if ($_SERVER['REQUEST_METHOD'] === 'POST' && $admin) {
    $keputusan = (string)($_POST['keputusan'] ?? '');
    $catatan = trim((string)($_POST['catatan_hr'] ?? ''));

    if (!csrf_valid()) {
        flash('error', 'Sesi formulir kedaluwarsa. Coba lagi.');
    } elseif (!in_array($keputusan, ['disetujui', 'ditolak'], true)) {
        flash('error', 'Keputusan tidak valid.');
    } elseif ($keputusan === 'ditolak' && mb_strlen($catatan) < 3) {
        flash('error', 'Tuliskan alasan penolakan pada catatan HR.');
    } elseif (mb_strlen($catatan) > 500) {
        flash('error', 'Catatan HR maksimal 500 karakter.');
    } else {
        $up = $db->prepare(
            'UPDATE laporan SET status = ?, catatan_hr = ?, direview_oleh = ?, direview_pada = NOW() WHERE id = ?'
        );
        $up->execute([$keputusan, $catatan ?: null, $u['id'], $id]);
        flash('success', 'Laporan ' . $lap['no_referensi'] . ' ' . status_label($keputusan) . '.');
    }
    redirect('detail.php?id=' . $id);
}

$pending = $admin ? (int)$db->query("SELECT COUNT(*) FROM laporan WHERE status = 'pending'")->fetchColumn() : 0;
$tone = jenis_tone($lap['kode']);

page_start('Report Details', 'data', ['back' => 'data_laporan.php']);
?>
<div class="page-intro tight">
    <div>
        <p class="overline">HR Management Suite</p>
        <h2>Laporan Kehadiran Karyawan</h2>
    </div>
    <span class="help" title="Detail laporan. Hanya HR Admin yang dapat menyetujui atau menolak."><?= icon('help', 24) ?></span>
</div>

<section class="card detail">
    <div class="detail-id">
        <span class="avatar lg"><?= h(inisial($lap['nama'])) ?></span>
        <div>
            <strong><?= h($lap['nama']) ?></strong>
            <small><?= h($lap['id_karyawan']) ?> · <?= h($lap['divisi'] ?? '-') ?></small>
        </div>
        <?= status_chip($lap['status']) ?>
    </div>

    <div class="field-box">
        <span>Status Kehadiran</span>
        <strong class="tone tone-<?= $tone ?>"><i class="dot"></i><?= h($lap['jenis_nama']) ?></strong>
    </div>
    <div class="field-box">
        <span>Tanggal</span>
        <strong><?= h(HARI[(int)date('w', strtotime($lap['tanggal']))] . ', ' . tgl_id($lap['tanggal'])) ?></strong>
    </div>
    <div class="field-box">
        <span>Keterangan</span>
        <p><?= $lap['keterangan'] ? nl2br(h($lap['keterangan'])) : '<em>Tanpa keterangan</em>' ?></p>
    </div>
    <div class="field-box">
        <span>No. Referensi</span>
        <strong>#<?= h($lap['no_referensi']) ?></strong>
        <small>Dikirim <?= h(tgl_waktu_id($lap['created_at'])) ?></small>
    </div>
    <?php if ($lap['status'] !== 'pending'): ?>
        <div class="field-box">
            <span>Hasil Review HR</span>
            <strong><?= h(status_label($lap['status'])) ?><?= $lap['reviewer'] ? ' oleh ' . h($lap['reviewer']) : '' ?></strong>
            <small><?= h(tgl_waktu_id($lap['direview_pada'])) ?></small>
            <?php if ($lap['catatan_hr']): ?><p><?= nl2br(h($lap['catatan_hr'])) ?></p><?php endif; ?>
        </div>
    <?php endif; ?>
</section>

<?php if ($admin): ?>
<section class="card">
    <h3 class="card-title"><?= $lap['status'] === 'pending' ? 'Keputusan HR' : 'Ubah Keputusan' ?></h3>
    <form method="post">
        <?= csrf_field() ?>
        <label class="field-label" for="catatan_hr">Catatan HR <small class="muted">(wajib jika menolak)</small></label>
        <textarea class="input" id="catatan_hr" name="catatan_hr" rows="3" maxlength="500"
                  placeholder="Tulis catatan atau alasan keputusan..."><?= h($lap['catatan_hr'] ?? '') ?></textarea>
        <div class="btn-row split">
            <button class="btn btn-danger" type="submit" name="keputusan" value="ditolak"><?= icon('x', 16) ?> Tolak</button>
            <button class="btn btn-success" type="submit" name="keputusan" value="disetujui"><?= icon('check', 16) ?> Setujui</button>
        </div>
    </form>
</section>

<section class="card action-row">
    <span class="tile tile-navy"><?= icon('chart', 22) ?></span>
    <div class="row-main">
        <strong>Rekap Laporan Harian</strong>
        <small><?= $pending ?> laporan memerlukan validasi HR</small>
    </div>
    <a class="btn btn-soft btn-sm" href="data_laporan.php?status=pending&amp;mulai=&amp;selesai=">Kelola</a>
</section>
<?php endif; ?>
<?php page_end('data'); ?>
