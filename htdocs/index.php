<?php
declare(strict_types=1);
require_once __DIR__ . '/inc/layout.php';

$pdo = db();
$ringkas = $pdo->query(
    "SELECT
       (SELECT COUNT(*) FROM pelanggan WHERE status = 'AKTIF')                      AS pelanggan_aktif,
       (SELECT COUNT(*) FROM pesanan_penjualan WHERE status IN ('BARU','DIKONFIRMASI')) AS pesanan_terbuka,
       (SELECT COALESCE(SUM(sisa), 0) FROM (" . SQL_V_PIUTANG . ") v_piutang)                                AS total_piutang,
       (SELECT COUNT(*) FROM (" . SQL_V_PERLU_RESTOK . ") v_perlu_restok)                                         AS produk_restok"
)->fetch();
$restok = $pdo->query('SELECT * FROM (' . SQL_V_PERLU_RESTOK . ') v_perlu_restok ORDER BY qty_tersedia')->fetchAll();

header_html('Dasbor');
?>
<div class="cards">
  <div class="card">Pelanggan aktif<b><?= (int)$ringkas['pelanggan_aktif'] ?></b></div>
  <div class="card">Pesanan terbuka<b><?= (int)$ringkas['pesanan_terbuka'] ?></b></div>
  <div class="card">Total piutang<b><?= rp($ringkas['total_piutang']) ?></b></div>
  <div class="card">Produk perlu restok<b class="<?= $ringkas['produk_restok'] ? 'err-t' : 'ok-t' ?>"><?= (int)$ringkas['produk_restok'] ?></b></div>
</div>
<h2>Produk yang mencapai reorder point</h2>
<?php table_html($restok, ['qty_tersedia' => fn($v) => (string)(int)$v, 'reorder_point' => fn($v) => (string)(int)$v]); ?>
<p class="muted">Sumber: kueri <code>v_perlu_restok</code> (inc/queries.php) (stok tersedia = on hand &minus; reserved).</p>
<?php footer_html();
