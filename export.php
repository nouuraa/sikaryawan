<?php
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/queries.php';
$u = require_login();

[$where, $params] = filter_laporan($u, $_GET);
$st = db()->prepare(
    'SELECT l.no_referensi, l.tanggal, u.id_karyawan, u.nama, d.nama AS divisi, j.nama AS jenis,
            l.keterangan, l.status, l.catatan_hr, l.created_at '
    . SQL_LAPORAN_FROM . ' ' . $where . ' ORDER BY l.tanggal DESC, l.id DESC'
);
$st->execute($params);

$filename = 'laporan_kehadiran_' . date('Ymd_His') . '.csv';
header('Content-Type: text/csv; charset=utf-8');
header('Content-Disposition: attachment; filename="' . $filename . '"');

$out = fopen('php://output', 'w');
fwrite($out, "\xEF\xBB\xBF");   // BOM agar Excel membaca UTF-8
fwrite($out, "sep=;\r\n");      // Excel versi Indonesia memakai titik koma

fputcsv($out, ['No Referensi', 'Tanggal', 'ID Karyawan', 'Nama', 'Divisi', 'Jenis', 'Keterangan', 'Status', 'Catatan HR', 'Dikirim'], ';', '"', '');
while ($r = $st->fetch()) {
    fputcsv($out, array_map('csv_safe_value', [
        $r['no_referensi'], $r['tanggal'], $r['id_karyawan'], $r['nama'], $r['divisi'], $r['jenis'],
        $r['keterangan'], status_label($r['status']), $r['catatan_hr'], $r['created_at'],
    ]), ';', '"', '');
}
fclose($out);
