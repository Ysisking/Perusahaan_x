<?php
declare(strict_types=1);
require_once __DIR__ . '/inc/layout.php';

$pdo = db();
const BARIS_ITEM = 4;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $id_pel = (string)($_POST['id_pelanggan'] ?? '');
    $alamat = trim((string)($_POST['alamat_kirim'] ?? ''));
    $items = [];
    foreach ((array)($_POST['produk'] ?? []) as $k => $idp) {
        $qty = (int)($_POST['qty'][$k] ?? 0);
        if ($idp !== '' && $qty > 0) {
            $items[$idp] = ($items[$idp] ?? 0) + $qty;     // produk sama digabung
        }
    }
    $no = null; $headerOk = false; $reserved = []; $kunci = false;
    try {
        if ($id_pel === '' || $alamat === '' || !$items) {
            throw new InvalidArgumentException('Pelanggan, alamat, dan minimal satu item wajib diisi.');
        }
        // MyISAM (InfinityFree) tidak punya transaksi: penulisan diserialkan dengan GET_LOCK
        // dan dibatalkan secara manual bila gagal di tengah jalan.
        $kunci = ((int)$pdo->query("SELECT GET_LOCK('pesanan_baru', 10)")->fetchColumn() === 1);
        if (!$kunci) {
            throw new InvalidArgumentException('Server sedang sibuk, coba lagi sebentar.');
        }

        // 1. pelanggan harus aktif dan limit kredit cukup (dicek di dalam transaksi)
        $pl = $pdo->prepare("SELECT status, limit_kredit FROM pelanggan WHERE id_pelanggan = ? FOR UPDATE");
        $pl->execute([$id_pel]);
        $pel = $pl->fetch();
        if (!$pel || $pel['status'] !== 'AKTIF') {
            throw new InvalidArgumentException('Pelanggan tidak aktif.');
        }

        // 2. kunci baris stok, ambil harga, dan cek ketersediaan
        $cek = $pdo->prepare(
            'SELECT pr.harga_jual, s.qty_onhand - s.qty_reserved AS tersedia, pr.nama_produk
             FROM produk pr JOIN persediaan s ON s.id_produk = pr.id_produk
             WHERE pr.id_produk = ? FOR UPDATE');
        $harga = [];
        $nilai = 0.0;
        foreach ($items as $idp => $qty) {
            $cek->execute([$idp]);
            $p = $cek->fetch();
            if (!$p) {
                throw new InvalidArgumentException("Produk $idp tidak ditemukan.");
            }
            if ($p['tersedia'] < $qty) {
                throw new InvalidArgumentException("Stok {$p['nama_produk']} tidak cukup (tersedia {$p['tersedia']}, diminta $qty).");
            }
            $harga[$idp] = (float)$p['harga_jual'];
            $nilai += $harga[$idp] * $qty;
        }

        // 3. limit kredit: piutang berjalan + pesanan terbuka + pesanan ini
        $pakai = $pdo->prepare(
            "SELECT
               (SELECT COALESCE(SUM(v.sisa),0) FROM (" . SQL_V_PIUTANG . ") v
                  JOIN faktur_penjualan fj ON fj.no_faktur = v.no_faktur
                  JOIN pesanan_penjualan p ON p.no_pesanan = fj.no_pesanan
                 WHERE p.id_pelanggan = :a)
             + (SELECT COALESCE(SUM(i.qty * i.harga_satuan),0) FROM pesanan_penjualan p
                  JOIN item_pesanan i ON i.no_pesanan = p.no_pesanan
                  LEFT JOIN faktur_penjualan fj ON fj.no_pesanan = p.no_pesanan
                 WHERE p.id_pelanggan = :b AND p.status <> 'BATAL' AND fj.no_faktur IS NULL) AS terpakai");
        $pakai->execute(['a' => $id_pel, 'b' => $id_pel]);
        $terpakai = (float)$pakai->fetchColumn();
        if ($terpakai + $nilai > (float)$pel['limit_kredit']) {
            throw new InvalidArgumentException(sprintf('Melebihi limit kredit: terpakai %s + pesanan %s > limit %s.',
                rp($terpakai), rp($nilai), rp($pel['limit_kredit'])));
        }

        // 4. nomor pesanan berikutnya: PJ-YYYY-MM-nnnn
        $prefix = 'PJ-' . date('Y-m') . '-';
        $q = $pdo->prepare('SELECT MAX(no_pesanan) FROM pesanan_penjualan WHERE no_pesanan LIKE ? FOR UPDATE');
        $q->execute([$prefix . '%']);
        $last = $q->fetchColumn();
        if ($last) {
            $seq = (int)substr($last, -4) + 1;
        } else {   // urutan berlanjut dari nomor terbesar mana pun agar tetap unik
            $seq = (int)substr((string)$pdo->query('SELECT MAX(no_pesanan) FROM pesanan_penjualan')->fetchColumn(), -4) + 1;
        }
        $no = $prefix . str_pad((string)$seq, 4, '0', STR_PAD_LEFT);

        // 5. tulis header, item, dan reservasi stok
        $pdo->prepare("INSERT INTO pesanan_penjualan (no_pesanan, id_pelanggan, tgl_pesanan, alamat_kirim, status)
                       VALUES (?, ?, ?, ?, 'DIKONFIRMASI')")->execute([$no, $id_pel, date('Y-m-d'), $alamat]);
        $headerOk = true;
        $ins = $pdo->prepare('INSERT INTO item_pesanan (no_pesanan, id_produk, qty, harga_satuan) VALUES (?, ?, ?, ?)');
        $res = $pdo->prepare('UPDATE persediaan SET qty_reserved = qty_reserved + ? WHERE id_produk = ?');
        foreach ($items as $idp => $qty) {
            $ins->execute([$no, $idp, $qty, $harga[$idp]]);
            $res->execute([$qty, $idp]);
            $reserved[$idp] = $qty;
        }
        $pdo->query("SELECT RELEASE_LOCK('pesanan_baru')");
        flash("Pesanan $no tersimpan senilai " . rp($nilai) . '.');
        redirect('pesanan.php?no=' . urlencode($no));
    } catch (InvalidArgumentException | PDOException $e) {
        // tanpa transaksi: kembalikan reservasi dan hapus pesanan setengah jadi secara manual
        try {
            foreach ($reserved as $idp => $qty) {
                $pdo->prepare('UPDATE persediaan SET qty_reserved = qty_reserved - ? WHERE id_produk = ?')->execute([$qty, $idp]);
            }
            if ($headerOk && $no !== null) {
                $pdo->prepare('DELETE FROM item_pesanan WHERE no_pesanan = ?')->execute([$no]);
                $pdo->prepare('DELETE FROM pesanan_penjualan WHERE no_pesanan = ?')->execute([$no]);
            }
            if ($kunci) {
                $pdo->query("SELECT RELEASE_LOCK('pesanan_baru')");
            }
        } catch (PDOException $x) {
            // pembersihan gagal: biarkan pesan galat utama yang tampil
        }
        flash($e instanceof PDOException ? pesan_sql($e) : $e->getMessage(), 'err');
        redirect('pesanan_baru.php');
    }
}

$pelanggan = $pdo->query("SELECT id_pelanggan, nama_usaha, alamat_kirim_terakhir
    FROM (SELECT pl.id_pelanggan, pl.nama_usaha,
                 (SELECT p.alamat_kirim FROM pesanan_penjualan p WHERE p.id_pelanggan = pl.id_pelanggan
                   ORDER BY p.tgl_pesanan DESC LIMIT 1) AS alamat_kirim_terakhir
          FROM pelanggan pl WHERE pl.status = 'AKTIF') x ORDER BY nama_usaha")->fetchAll();
$produk = $pdo->query('SELECT pr.id_produk, pr.nama_produk, pr.harga_jual, s.qty_onhand - s.qty_reserved AS tersedia
                       FROM produk pr JOIN persediaan s ON s.id_produk = pr.id_produk ORDER BY pr.nama_produk')->fetchAll();

header_html('Pesanan Baru');
?>
<form method="post" class="box">
  <input type="hidden" name="csrf" value="<?= csrf_token() ?>">
  <div class="row">
    <div><label>Pelanggan</label><select name="id_pelanggan" required>
      <option value="">-- pilih --</option>
      <?php foreach ($pelanggan as $p): ?>
        <option value="<?= e($p['id_pelanggan']) ?>" data-alamat="<?= e($p['alamat_kirim_terakhir']) ?>"><?= e($p['nama_usaha']) ?></option>
      <?php endforeach; ?></select></div>
    <div><label>Alamat kirim</label><input name="alamat_kirim" id="alamat" maxlength="200" required></div>
  </div>
  <table><thead><tr><th>Produk</th><th style="width:140px">Qty</th></tr></thead><tbody>
  <?php for ($i = 0; $i < BARIS_ITEM; $i++): ?>
    <tr><td><select name="produk[]"><option value="">--</option>
      <?php foreach ($produk as $p): ?>
        <option value="<?= e($p['id_produk']) ?>"><?= e($p['nama_produk']) ?> &middot; <?= rp($p['harga_jual']) ?> &middot; tersedia <?= (int)$p['tersedia'] ?></option>
      <?php endforeach; ?></select></td>
      <td><input type="number" name="qty[]" min="1" step="1"></td></tr>
  <?php endfor; ?>
  </tbody></table>
  <button>Simpan pesanan</button>
  <p class="muted">Header, item, dan reservasi stok disimpan berurutan di bawah kunci; bila ada yang gagal, hasil sebagian dibatalkan otomatis.</p>
</form>
<script>
document.querySelector('[name=id_pelanggan]').addEventListener('change', function () {
  var a = this.selectedOptions[0].dataset.alamat || '';
  var f = document.getElementById('alamat'); if (!f.value) f.value = a;
});
</script>
<?php footer_html();
