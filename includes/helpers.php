<?php
require_once __DIR__ . '/icons.php';

/* ---------- Fallback jika ekstensi mbstring tidak aktif ---------- */
if (!function_exists('mb_strlen')) {
    function mb_strlen($s) { return preg_match_all('/./us', (string)$s); }
}
if (!function_exists('mb_substr')) {
    function mb_substr($s, $start, $len = null)
    {
        preg_match_all('/./us', (string)$s, $m);
        return implode('', array_slice($m[0], $start, $len));
    }
}
if (!function_exists('mb_strtoupper')) {
    function mb_strtoupper($s) { return strtoupper((string)$s); }
}

/* ---------- Output & redirect ---------- */
function h($v): string
{
    return htmlspecialchars((string)$v, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function csv_safe_value($value): string
{
    $value = (string)$value;
    return ($value !== '' && strpos("=+-@\t\r", $value[0]) !== false) ? "'" . $value : $value;
}

function redirect(string $url): void
{
    header('Location: ' . $url);
    exit;
}

/* ---------- Tanggal Indonesia ---------- */
const BULAN_PENDEK = [1 => 'Jan', 'Feb', 'Mar', 'Apr', 'Mei', 'Jun', 'Jul', 'Agu', 'Sep', 'Okt', 'Nov', 'Des'];
const BULAN_PANJANG = [1 => 'Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni', 'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember'];
const HARI = ['Minggu', 'Senin', 'Selasa', 'Rabu', 'Kamis', 'Jumat', 'Sabtu'];

/** 2026-12-10 => "10 Des 2026" */
function tgl_id(?string $date): string
{
    if (!$date) return '-';
    $t = strtotime($date);
    return date('j', $t) . ' ' . BULAN_PENDEK[(int)date('n', $t)] . ' ' . date('Y', $t);
}

/** 2026-12-10 => "Kamis, 10 Des" */
function hari_tgl(?string $date = null): string
{
    $t = $date ? strtotime($date) : time();
    return HARI[(int)date('w', $t)] . ', ' . date('j', $t) . ' ' . BULAN_PENDEK[(int)date('n', $t)];
}

function bulan_tahun(?string $date = null): string
{
    $t = $date ? strtotime($date) : time();
    return BULAN_PANJANG[(int)date('n', $t)] . ' ' . date('Y', $t);
}

function tgl_waktu_id(?string $datetime): string
{
    if (!$datetime) return '-';
    return tgl_id($datetime) . ', ' . date('H:i', strtotime($datetime)) . ' WIB';
}

function valid_date(?string $d): bool
{
    if (!$d) return false;
    $dt = DateTime::createFromFormat('Y-m-d', $d);
    return $dt && $dt->format('Y-m-d') === $d;
}

/* ---------- CSRF ---------- */
function csrf_token(): string
{
    if (empty($_SESSION['csrf'])) {
        $_SESSION['csrf'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf'];
}

function csrf_field(): string
{
    return '<input type="hidden" name="csrf" value="' . h(csrf_token()) . '">';
}

function csrf_valid(): bool
{
    return isset($_POST['csrf'], $_SESSION['csrf']) && hash_equals($_SESSION['csrf'], (string)$_POST['csrf']);
}

/* ---------- Flash message ---------- */
function flash(string $type, string $msg): void
{
    $_SESSION['flash'] = ['type' => $type, 'msg' => $msg];
}

function flash_render(): string
{
    if (empty($_SESSION['flash'])) return '';
    $f = $_SESSION['flash'];
    unset($_SESSION['flash']);
    $ic = $f['type'] === 'error' ? 'alert' : 'check-circle';
    return '<div class="alert alert-' . h($f['type']) . '" role="alert">' . icon($ic, 18) . '<span>' . h($f['msg']) . '</span></div>';
}

/* ---------- Tampilan status ---------- */
function status_label(string $s): string
{
    return ['pending' => 'Pending', 'disetujui' => 'Disetujui', 'ditolak' => 'Ditolak'][$s] ?? $s;
}

function status_chip(string $s): string
{
    $ic = ['pending' => 'hourglass', 'disetujui' => 'check-circle', 'ditolak' => 'x-circle'][$s] ?? 'info';
    return '<span class="chip chip-' . h($s) . '">' . icon($ic, 14) . h(status_label($s)) . '</span>';
}

/** Warna titik status kehadiran pada halaman detail */
function jenis_tone(string $kode): string
{
    return [
        'wfh' => 'ok', 'wfc' => 'ok',
        'sakit' => 'bad', 'terlambat' => 'bad',
        'cuti' => 'warn', 'izin' => 'warn',
    ][$kode] ?? 'ok';
}

function jenis_icon(string $kode): string
{
    return [
        'wfh' => 'home', 'wfc' => 'building', 'sakit' => 'medkit',
        'cuti' => 'calendar-x', 'izin' => 'file-text', 'terlambat' => 'clock',
    ][$kode] ?? 'file-text';
}

function inisial(string $nama): string
{
    $parts = preg_split('/\s+/', trim($nama));
    $s = mb_strtoupper(mb_substr($parts[0] ?? '', 0, 1));
    if (count($parts) > 1) $s .= mb_strtoupper(mb_substr(end($parts), 0, 1));
    return $s;
}

function potong(string $text, int $max = 70): string
{
    $text = trim(preg_replace('/\s+/', ' ', $text));
    return mb_strlen($text) > $max ? mb_substr($text, 0, $max - 1) . '…' : $text;
}

/* ---------- Nomor referensi ---------- */
function buat_no_referensi(): string
{
    $st = db()->prepare('SELECT 1 FROM laporan WHERE no_referensi = ?');
    do {
        $ref = 'REP-' . random_int(100000, 999999);
        $st->execute([$ref]);
    } while ($st->fetchColumn());
    return $ref;
}
