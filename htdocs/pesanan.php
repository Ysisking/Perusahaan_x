<?php
declare(strict_types=1);
require_once __DIR__ . '/inc/layout.php';

$pdo = db();

if (isset($_GET['no'])) {                      // ---------- detail satu pesanan
    $h = $pdo->prepare(
        'SELECT p.no_pesanan, p.tgl_pesanan, p.status, p.alamat_kirim, pl.nama_usaha
         FROM pesanan_penjualan p JOIN pelanggan pl ON pl.id_pelanggan = p.id_pelanggan
         WHERE p.no_pesanan = ?');
    $h->execute([$_GET['no']]);
    $head = $h->fetch();
    if (!$head) {
        flash('Pesanan tidak ditemukan.', 'err');
        redirect('pesanan.php');
    }
    $d = $pdo->prepare(
        'SELECT pr.nama_produk, i.qty, i.harga_satuan, i.qty * i.harga_satuan AS subtotal
         FROM item_pesanan i JOIN produk pr ON pr.id_produk = i.id_produk
         WHERE i.no_pesanan = ? ORDER BY pr.nama_produk');
    $d->execute([$_GET['no']]);
    $items = $d->fetchAll();
    $total = array_sum(array_column($items, 'subtotal'));

    header_html('Pesanan ' . $head['no_pesanan']);
    echo '<p>' . e($head['nama_usaha']) . ' &middot; ' . e($head['tgl_pesanan']) . ' &middot; <span class="badge">'
       . e($head['status']) . '</span><br><span class="muted">Kirim ke: ' . e($head['alamat_kirim']) . '</span></p>';
    table_html($items, ['qty' => fn($v) => (string)(int)$v, 'harga_satuan' => fn($v) => rp($v), 'subtotal' => fn($v) => rp($v)]);
    echo '<p><b>Total: ' . rp($total) . '</b></p><p><a href="pesanan.php">&larr; Kembali</a></p>';
    footer_html();
    exit;
}

/* ---------- daftar pesanan + pengiriman (LEFT JOIN) ---------- */
$rows = $pdo->query(
    'SELECT p.no_pesanan, p.tgl_pesanan, pl.nama_usaha, p.status,
            SUM(i.qty * i.harga_satuan) AS total,
            COALESCE(k.status, \'BELUM DIKIRIM\') AS pengiriman
     FROM pesanan_penjualan p
     JOIN pelanggan pl     ON pl.id_pelanggan = p.id_pelanggan
     JOIN item_pesanan i   ON i.no_pesanan   = p.no_pesanan
     LEFT JOIN pengiriman k ON k.no_pesanan  = p.no_pesanan
     GROUP BY p.no_pesanan, p.tgl_pesanan, pl.nama_usaha, p.status, k.status
     ORDER BY p.tgl_pesanan DESC, p.no_pesanan DESC'
)->fetchAll();

header_html('Daftar Pesanan Penjualan');
table_html($rows, [
    'no_pesanan' => fn($v) => '<a href="?no=' . urlencode($v) . '">' . e($v) . '</a>',
    'total'      => fn($v) => rp($v),
]);
echo '<p><a class="btn" href="pesanan_baru.php">+ Pesanan baru</a></p>';
footer_html();
