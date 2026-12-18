<?php
require_once __DIR__ . '/auth.php';

/** Hitung laporan (non-ditolak) per jenis pada tanggal tertentu. Hasil: [kode => jumlah] */
function hitung_per_jenis(string $tanggal): array
{
    $st = db()->prepare(
        "SELECT j.kode, COUNT(l.id) AS n
         FROM jenis_status j
         LEFT JOIN laporan l ON l.jenis_id = j.id AND l.tanggal = ? AND l.status <> 'ditolak'
         GROUP BY j.id, j.kode"
    );
    $st->execute([$tanggal]);
    $out = [];
    foreach ($st->fetchAll() as $r) {
        $out[$r['kode']] = (int)$r['n'];
    }
    return $out;
}

/**
 * Membangun klausa WHERE untuk daftar laporan.
 * Karyawan biasa selalu dibatasi pada laporannya sendiri.
 * Mengembalikan [where_sql, params, filter_terpakai]
 */
function filter_laporan(array $viewer, array $get): array
{
    $where = [];
    $params = [];

    if ($viewer['role'] !== 'admin') {
        $where[] = 'l.user_id = ?';
        $params[] = $viewer['id'];
        $uid = (int)$viewer['id'];
    } else {
        $uid = (int)($get['karyawan'] ?? 0);
        if ($uid > 0) {
            $where[] = 'l.user_id = ?';
            $params[] = $uid;
        }
    }

    // Tanggal: jika parameter tidak dikirim, pakai awal bulan s/d hari ini.
    $mulai   = array_key_exists('mulai', $get) ? (string)$get['mulai'] : date('Y-m-01');
    $selesai = array_key_exists('selesai', $get) ? (string)$get['selesai'] : date('Y-m-d');
    if (!valid_date($mulai)) $mulai = '';
    if (!valid_date($selesai)) $selesai = '';
    if ($mulai !== '')   { $where[] = 'l.tanggal >= ?'; $params[] = $mulai; }
    if ($selesai !== '') { $where[] = 'l.tanggal <= ?'; $params[] = $selesai; }

    $status = (string)($get['status'] ?? '');
    if (in_array($status, ['pending', 'disetujui', 'ditolak'], true)) {
        $where[] = 'l.status = ?';
        $params[] = $status;
    } else {
        $status = '';
    }

    $jenis = (string)($get['jenis'] ?? '');
    $kodeValid = array_column(daftar_jenis(), 'kode');
    if (in_array($jenis, $kodeValid, true)) {
        $where[] = 'j.kode = ?';
        $params[] = $jenis;
    } else {
        $jenis = '';
    }

    return [
        $where ? 'WHERE ' . implode(' AND ', $where) : '',
        $params,
        ['karyawan' => $uid, 'mulai' => $mulai, 'selesai' => $selesai, 'status' => $status, 'jenis' => $jenis],
    ];
}

const SQL_LAPORAN_FROM =
    'FROM laporan l
     JOIN users u ON u.id = l.user_id
     LEFT JOIN divisi d ON d.id = u.divisi_id
     JOIN jenis_status j ON j.id = l.jenis_id';
