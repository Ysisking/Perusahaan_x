<?php
declare(strict_types=1);
require_once __DIR__ . '/inc/layout.php';

$pdo = db();
$per = $_GET['per'] ?? date('Y-m-d');
if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $per)) {
    $per = date('Y-m-d');
}
$st = $pdo->prepare(
    "SELECT no_faktur, nama_usaha, jatuh_tempo, total, dibayar, sisa,
            GREATEST(DATEDIFF(:per, jatuh_tempo), 0) AS hari_lewat,
            CASE WHEN sisa <= 0 THEN 'LUNAS'
                 WHEN :per2 > jatuh_tempo THEN 'JATUH TEMPO'
                 ELSE 'BERJALAN' END AS keterangan
     FROM (" . SQL_V_PIUTANG . ") v_piutang
     ORDER BY sisa = 0, jatuh_tempo");
$st->execute(['per' => $per, 'per2' => $per]);
$rows = $st->fetchAll();
$sisa = array_sum(array_column($rows, 'sisa'));

header_html('Laporan Piutang');
?>
<form method="get" class="box"><div class="row">
  <div><label>Per tanggal</label><input type="date" name="per" value="<?= e($per) ?>"></div>
  <div style="align-self:end"><button>Tampilkan</button></div></div></form>
<?php
table_html($rows, [
    'total' => fn($v) => rp($v), 'dibayar' => fn($v) => rp($v), 'sisa' => fn($v) => rp($v),
    'hari_lewat' => fn($v) => (string)(int)$v,
    'keterangan' => fn($v) => '<span class="' . ($v === 'JATUH TEMPO' ? 'err-t' : 'ok-t') . '">' . e($v) . '</span>',
]);
echo '<p><b>Total piutang belum tertagih: ' . rp($sisa) . '</b></p>';
footer_html();
