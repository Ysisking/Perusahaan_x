<?php
declare(strict_types=1);
require_once __DIR__ . '/config.php';
require_once __DIR__ . '/queries.php';

/** Satu objek PDO dipakai bersama selama satu request. */
function db(): PDO
{
    static $pdo = null;
    if ($pdo instanceof PDO) {
        return $pdo;
    }
    if (!extension_loaded('pdo_mysql')) {
        fatal('Ekstensi PHP pdo_mysql belum aktif.',
              'Buka C:\\xampp\\php\\php.ini, hapus tanda ; di depan baris extension=pdo_mysql, lalu restart Apache.');
    }
    $dsn = sprintf('mysql:host=%s;port=%d;dbname=%s;charset=utf8mb4', DB_HOST, DB_PORT, DB_NAME);
    try {
        $pdo = new PDO($dsn, DB_USER, DB_PASS, [
            PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES   => false,
        ]);
    } catch (PDOException $e) {
        fatal('Gagal terhubung ke basis data: ' . $e->getMessage(), hint_koneksi((int)($e->errorInfo[1] ?? $e->getCode())));
    }
    return $pdo;
}

/** Petunjuk perbaikan berdasarkan kode galat MariaDB/MySQL. */
function hint_koneksi(int $code): string
{
    return match ($code) {
        2002, 2006 => 'MySQL belum berjalan atau port salah. Start MySQL di XAMPP Control Panel dan cocokkan DB_PORT di inc/config.php.',
        1045, 1698 => 'Pengguna/password ditolak. Samakan DB_USER dan DB_PASS di inc/config.php dengan akun MySQL Anda.',
        1049       => 'Basis data ' . DB_NAME . ' belum ada. Impor perusahaan_x.sql lewat phpMyAdmin (tab Import).',
        default    => 'Periksa apakah MySQL berjalan dan isi inc/config.php sudah benar.',
    };
}

function fatal(string $msg, string $hint): never
{
    http_response_code(500);
    echo '<!doctype html><meta charset="utf-8"><title>Galat</title>'
       . '<link rel="stylesheet" href="assets/style.css"><main class="wrap">'
       . '<div class="alert err"><b>' . e($msg) . '</b><br>' . e($hint) . '</div>'
       . '</main>';
    exit;
}

/* ---------- utilitas tampilan dan keamanan ---------- */
function e(?string $s): string
{
    return htmlspecialchars((string)$s, ENT_QUOTES, 'UTF-8');
}

function rp(float|int|string|null $n): string
{
    return 'Rp ' . number_format((float)$n, 0, ',', '.');
}

function flash(?string $msg = null, string $type = 'ok'): ?array
{
    if (session_status() !== PHP_SESSION_ACTIVE) {
        session_start();
    }
    if ($msg !== null) {
        $_SESSION['flash'] = ['msg' => $msg, 'type' => $type];
        return null;
    }
    $f = $_SESSION['flash'] ?? null;
    unset($_SESSION['flash']);
    return $f;
}

function csrf_token(): string
{
    if (session_status() !== PHP_SESSION_ACTIVE) {
        session_start();
    }
    return $_SESSION['csrf'] ??= bin2hex(random_bytes(16));
}

function csrf_check(): void
{
    if (!hash_equals(csrf_token(), (string)($_POST['csrf'] ?? ''))) {
        http_response_code(400);
        exit('Token formulir tidak valid. Muat ulang halaman lalu coba lagi.');
    }
}

function redirect(string $url): never
{
    header('Location: ' . $url);
    exit;
}

/** Ubah galat SQL menjadi pesan yang dapat dipahami pengguna. */
function pesan_sql(PDOException $e): string
{
    $code = (int)($e->errorInfo[1] ?? 0);
    $txt = match ($code) {
        1062 => 'Data dengan kode tersebut sudah ada.',
        1451 => 'Data tidak dapat dihapus karena masih dipakai oleh data lain (mis. pelanggan yang sudah memiliki pesanan).',
        1452 => 'Data rujukan tidak ditemukan.',
        4025, 3819 => 'Nilai tidak memenuhi aturan (CHECK constraint).',
        1406 => 'Isian terlalu panjang.',
        default => 'Terjadi galat basis data.',
    };
    return APP_DEBUG ? $txt . ' [#' . $code . '] ' . $e->getMessage() : $txt;
}
