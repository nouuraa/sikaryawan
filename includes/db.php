<?php
require_once __DIR__ . '/config.php';

function db(): PDO
{
    static $pdo = null;
    if ($pdo === null) {
        try {
            if (DB_DRIVER === 'pgsql') {
                $dsn = 'pgsql:host=' . DB_HOST
                    . ';port=' . DB_PORT
                    . ';dbname=' . DB_NAME
                    . ';sslmode=' . DB_SSLMODE;
            } elseif (DB_DRIVER === 'mysql') {
                $dsn = 'mysql:host=' . DB_HOST
                    . ';dbname=' . DB_NAME
                    . ';charset=' . DB_CHARSET;
            } else {
                throw new RuntimeException('DB_DRIVER tidak didukung.');
            }

            $pdo = new PDO(
                $dsn,
                DB_USER,
                DB_PASS,
                [
                    PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
                    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                    PDO::ATTR_EMULATE_PREPARES   => false,
                ]
            );
            $pdo->exec(DB_DRIVER === 'pgsql'
                ? "SET TIME ZONE 'Asia/Jakarta'"
                : "SET time_zone = '+07:00'");
        } catch (PDOException | RuntimeException $e) {
            error_log('Database connection failed: ' . $e->getMessage());
            http_response_code(500);
            exit('<h3>Koneksi database gagal</h3><p>Periksa environment variable database dan pastikan schema sudah di-import.</p>');
        }
    }
    return $pdo;
}
