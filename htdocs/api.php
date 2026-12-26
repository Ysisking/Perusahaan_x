<?php
declare(strict_types=1);
/*
 * API baca-saja untuk halaman data.html.
 *   api.php              -> daftar tabel/view beserta jumlah baris
 *   api.php?tabel=produk -> kolom dan baris tabel tersebut (maks. 500 baris)
 * Nama tabel dicocokkan dengan daftar dari information_schema (whitelist), tidak pernah disambung mentah ke SQL.
 */
require_once __DIR__ . '/inc/db.php';

header('Content-Type: application/json; charset=utf-8');
header('X-Content-Type-Options: nosniff');

function keluar(array $data, int $kode = 200): never
{
    http_response_code($kode);
    echo json_encode($data, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
    keluar(['galat' => 'Hanya metode GET.'], 405);
}

try {
    $pdo = db();
    $st = $pdo->prepare('SELECT table_name AS nama, table_type AS jenis FROM information_schema.tables
                         WHERE table_schema = ? ORDER BY table_type, table_name');
    $st->execute([DB_NAME]);
    $objek = $st->fetchAll();
    $nama = array_column($objek, 'nama');

    if (!isset($_GET['tabel'])) {
        foreach ($objek as &$o) {
            $o['jenis'] = $o['jenis'] === 'VIEW' ? 'view' : 'tabel';
            $o['jumlah'] = (int)$pdo->query('SELECT COUNT(*) FROM `' . $o['nama'] . '`')->fetchColumn();
        }
        keluar(['database' => DB_NAME, 'objek' => $objek]);
    }

    $t = (string)$_GET['tabel'];
    if (!in_array($t, $nama, true)) {
        keluar(['galat' => 'Tabel tidak dikenal.'], 404);
    }
    $baris = $pdo->query('SELECT * FROM `' . $t . '` LIMIT 500')->fetchAll();
    $kolom = [];
    foreach ($pdo->query('SHOW COLUMNS FROM `' . $t . '`')->fetchAll() as $k) {
        $kolom[] = ['nama' => $k['Field'], 'tipe' => $k['Type'], 'kunci' => $k['Key']];
    }
    keluar(['tabel' => $t, 'kolom' => $kolom, 'baris' => $baris]);
} catch (Throwable $e) {
    keluar(['galat' => APP_DEBUG ? $e->getMessage() : 'Terjadi galat server.'], 500);
}
