<?php
require_once __DIR__ . '/includes/auth.php';
$u = require_admin();

$bulan = (string)($_GET['bulan'] ?? date('Y-m'));
if (!preg_match('/^\d{4}-(0[1-9]|1[0-2])$/', $bulan)) {
    http_response_code(400);
    exit('Bulan tidak valid. Gunakan format YYYY-MM.');
}

$awalBulan = $bulan . '-01';
$akhirBulan = (new DateTimeImmutable($awalBulan))->modify('last day of this month')->format('Y-m-d');
$jenisList = daftar_jenis();

$st = db()->prepare(
    "SELECT u.id, u.id_karyawan, u.nama, u.aktif, d.nama AS divisi,
            j.kode, j.label_pendek, j.kategori,
            COUNT(l.id) AS total_laporan,
            COALESCE(SUM(CASE WHEN l.status = 'pending' THEN 1 ELSE 0 END), 0) AS pending,
            COALESCE(SUM(CASE WHEN l.status = 'disetujui' THEN 1 ELSE 0 END), 0) AS disetujui,
            COALESCE(SUM(CASE WHEN l.status = 'ditolak' THEN 1 ELSE 0 END), 0) AS ditolak,
            COALESCE(SUM(CASE WHEN l.status <> 'ditolak' THEN 1 ELSE 0 END), 0) AS tidak_ditolak
     FROM users u
     LEFT JOIN divisi d ON d.id = u.divisi_id
     LEFT JOIN laporan l ON l.user_id = u.id AND l.tanggal BETWEEN ? AND ?
     LEFT JOIN jenis_status j ON j.id = l.jenis_id
     WHERE u.role = 'karyawan'
     GROUP BY u.id, u.id_karyawan, u.nama, u.aktif, d.nama, j.id, j.kode, j.label_pendek, j.kategori
     ORDER BY u.nama, j.id"
);
$st->execute([$awalBulan, $akhirBulan]);

$rekap = [];
while ($row = $st->fetch()) {
    $id = (int)$row['id'];
    if (!isset($rekap[$id])) {
        $rekap[$id] = [
            'id_karyawan' => $row['id_karyawan'],
            'nama' => $row['nama'],
            'divisi' => $row['divisi'] ?? '-',
            'aktif' => (int)$row['aktif'],
            'jenis' => array_fill_keys(array_column($jenisList, 'kode'), 0),
            'hadir' => 0,
            'tidak_hadir' => 0,
            'terlambat' => 0,
            'pending' => 0,
            'disetujui' => 0,
            'ditolak' => 0,
            'total_laporan' => 0,
        ];
    }

    $jumlah = (int)$row['tidak_ditolak'];
    if ($row['kode'] !== null) {
        $rekap[$id]['jenis'][$row['kode']] = $jumlah;
        if ($row['kategori'] === 'hadir') {
            $rekap[$id]['hadir'] += $jumlah;
        } elseif ($row['kategori'] === 'tidak_hadir') {
            $rekap[$id]['tidak_hadir'] += $jumlah;
        } elseif ($row['kategori'] === 'terlambat') {
            $rekap[$id]['terlambat'] += $jumlah;
        }
    }
    $rekap[$id]['pending'] += (int)$row['pending'];
    $rekap[$id]['disetujui'] += (int)$row['disetujui'];
    $rekap[$id]['ditolak'] += (int)$row['ditolak'];
    $rekap[$id]['total_laporan'] += (int)$row['total_laporan'];
}

$filename = 'rekap_karyawan_' . $bulan . '.csv';
header('Content-Type: text/csv; charset=utf-8');
header('Content-Disposition: attachment; filename="' . $filename . '"');

$out = fopen('php://output', 'w');
fwrite($out, "\xEF\xBB\xBF");
fwrite($out, "sep=;\r\n");
fputcsv($out, ['Rekap Bulanan SiKaryawan'], ';', '"', '');
fputcsv($out, ['Periode', bulan_tahun($awalBulan)], ';', '"', '');
fputcsv($out, ['Catatan', 'Jumlah per jenis dan persentase mengecualikan laporan yang ditolak; terlambat tidak masuk persentase. Status dan total laporan mencakup semua pengajuan.'], ';', '"', '');
fwrite($out, "\r\n");

$header = ['ID Karyawan', 'Nama', 'Divisi', 'Status Akun'];
foreach ($jenisList as $jenis) {
    $header[] = $jenis['label_pendek'] . ' (laporan)';
}
array_push(
    $header,
    'Total Hadir', 'Total Tidak Hadir', 'Total Terlambat',
    'Persentase Hadir', 'Persentase Tidak Hadir',
    'Menunggu Review', 'Disetujui', 'Ditolak', 'Total Laporan'
);
fputcsv($out, array_map('csv_safe_value', $header), ';', '"', '');

$total = [
    'jenis' => array_fill_keys(array_column($jenisList, 'kode'), 0),
    'hadir' => 0,
    'tidak_hadir' => 0,
    'terlambat' => 0,
    'pending' => 0,
    'disetujui' => 0,
    'ditolak' => 0,
    'total_laporan' => 0,
];

foreach ($rekap as $employee) {
    $penyebut = $employee['hadir'] + $employee['tidak_hadir'];
    $persenHadir = $penyebut ? number_format($employee['hadir'] / $penyebut * 100, 1, ',', '') . '%' : '0,0%';
    $persenTidakHadir = $penyebut ? number_format($employee['tidak_hadir'] / $penyebut * 100, 1, ',', '') . '%' : '0,0%';
    $values = [
        $employee['id_karyawan'],
        $employee['nama'],
        $employee['divisi'],
        $employee['aktif'] ? 'Aktif' : 'Nonaktif',
    ];
    foreach ($jenisList as $jenis) {
        $values[] = $employee['jenis'][$jenis['kode']];
        $total['jenis'][$jenis['kode']] += $employee['jenis'][$jenis['kode']];
    }
    array_push(
        $values,
        $employee['hadir'], $employee['tidak_hadir'], $employee['terlambat'],
        $persenHadir, $persenTidakHadir,
        $employee['pending'], $employee['disetujui'], $employee['ditolak'], $employee['total_laporan']
    );
    fputcsv($out, array_map('csv_safe_value', $values), ';', '"', '');

    foreach (['hadir', 'tidak_hadir', 'terlambat', 'pending', 'disetujui', 'ditolak', 'total_laporan'] as $key) {
        $total[$key] += $employee[$key];
    }
}

$totalPenyebut = $total['hadir'] + $total['tidak_hadir'];
$values = ['', 'TOTAL KESELURUHAN', '', ''];
foreach ($jenisList as $jenis) {
    $values[] = $total['jenis'][$jenis['kode']];
}
array_push(
    $values,
    $total['hadir'], $total['tidak_hadir'], $total['terlambat'],
    $totalPenyebut ? number_format($total['hadir'] / $totalPenyebut * 100, 1, ',', '') . '%' : '0,0%',
    $totalPenyebut ? number_format($total['tidak_hadir'] / $totalPenyebut * 100, 1, ',', '') . '%' : '0,0%',
    $total['pending'], $total['disetujui'], $total['ditolak'], $total['total_laporan']
);
fputcsv($out, array_map('csv_safe_value', $values), ';', '"', '');
fclose($out);
