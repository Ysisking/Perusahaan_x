<?php
declare(strict_types=1);
require_once __DIR__ . '/inc/layout.php';

$pdo = db();

/* ---------- proses formulir (POST) ---------- */
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $aksi = $_POST['aksi'] ?? '';
    try {
        if ($aksi === 'simpan') {
            $d = [
                'id'     => strtoupper(trim((string)$_POST['id_pelanggan'])),
                'nama'   => trim((string)$_POST['nama_usaha']),
                'kota'   => trim((string)$_POST['kota']),
                'limit'  => (float)$_POST['limit_kredit'],
                'termin' => (int)$_POST['termin_hari'],
                'status' => $_POST['status'] === 'NONAKTIF' ? 'NONAKTIF' : 'AKTIF',
            ];
            if (!preg_match('/^PLG\d{3}$/', $d['id']) || $d['nama'] === '' || $d['kota'] === '') {
                throw new InvalidArgumentException('Kode harus berformat PLGnnn; nama dan kota wajib diisi.');
            }
            // INSERT bila kode baru, UPDATE bila kode sudah ada
            $sql = 'INSERT INTO pelanggan (id_pelanggan, nama_usaha, kota, limit_kredit, termin_hari, status)
                    VALUES (:id, :nama, :kota, :limit, :termin, :status)
                    ON DUPLICATE KEY UPDATE nama_usaha = VALUES(nama_usaha), kota = VALUES(kota),
                      limit_kredit = VALUES(limit_kredit), termin_hari = VALUES(termin_hari), status = VALUES(status)';
            $pdo->prepare($sql)->execute($d);
            flash("Pelanggan {$d['id']} tersimpan.");
        } elseif ($aksi === 'hapus') {
            // MyISAM tidak punya FOREIGN KEY: aturan RESTRICT dijaga di aplikasi
            $c = $pdo->prepare('SELECT COUNT(*) FROM pesanan_penjualan WHERE id_pelanggan = ?');
            $c->execute([$_POST['id_pelanggan']]);
            if ((int)$c->fetchColumn() > 0) {
                throw new InvalidArgumentException('Data tidak dapat dihapus karena masih dipakai oleh data lain (mis. pelanggan yang sudah memiliki pesanan).');
            }
            $pdo->prepare('DELETE FROM pelanggan WHERE id_pelanggan = ?')->execute([$_POST['id_pelanggan']]);
            flash('Pelanggan ' . $_POST['id_pelanggan'] . ' dihapus.');
        }
    } catch (PDOException $e) {
        flash(pesan_sql($e), 'err');
    } catch (InvalidArgumentException $e) {
        flash($e->getMessage(), 'err');
    }
    redirect('pelanggan.php');   // pola Post/Redirect/Get: refresh tidak mengirim ulang formulir
}

/* ---------- data untuk tampilan (GET) ---------- */
$edit = ['id_pelanggan' => '', 'nama_usaha' => '', 'kota' => '', 'limit_kredit' => 0, 'termin_hari' => 30, 'status' => 'AKTIF'];
if (isset($_GET['ubah'])) {
    $st = $pdo->prepare('SELECT * FROM pelanggan WHERE id_pelanggan = ?');
    $st->execute([$_GET['ubah']]);
    $edit = $st->fetch() ?: $edit;
}
$rows = $pdo->query(
    'SELECT pl.id_pelanggan, pl.nama_usaha, pl.kota, pl.limit_kredit, pl.termin_hari, pl.status,
            COUNT(p.no_pesanan) AS jml_pesanan
     FROM pelanggan pl LEFT JOIN pesanan_penjualan p ON p.id_pelanggan = pl.id_pelanggan
     GROUP BY pl.id_pelanggan, pl.nama_usaha, pl.kota, pl.limit_kredit, pl.termin_hari, pl.status
     ORDER BY pl.id_pelanggan'
)->fetchAll();
$token = csrf_token();

header_html('Data Pelanggan');
?>
<form method="post" class="box">
  <input type="hidden" name="csrf" value="<?= $token ?>"><input type="hidden" name="aksi" value="simpan">
  <div class="row">
    <div><label>Kode</label><input name="id_pelanggan" value="<?= e($edit['id_pelanggan']) ?>" placeholder="PLG005" maxlength="6" required></div>
    <div><label>Nama usaha</label><input name="nama_usaha" value="<?= e($edit['nama_usaha']) ?>" maxlength="100" required></div>
    <div><label>Kota</label><input name="kota" value="<?= e($edit['kota']) ?>" maxlength="50" required></div>
  </div>
  <div class="row">
    <div><label>Limit kredit (Rp)</label><input type="number" name="limit_kredit" min="0" step="1000" value="<?= e((string)(float)$edit['limit_kredit']) ?>"></div>
    <div><label>Termin (hari)</label><input type="number" name="termin_hari" min="0" max="255" value="<?= (int)$edit['termin_hari'] ?>"></div>
    <div><label>Status</label><select name="status">
      <?php foreach (['AKTIF', 'NONAKTIF'] as $s): ?>
        <option <?= $edit['status'] === $s ? 'selected' : '' ?>><?= $s ?></option>
      <?php endforeach; ?></select></div>
  </div>
  <p><button>Simpan</button> <span class="muted">Kode yang sudah ada akan diperbarui.</span></p>
</form>

<table><thead><tr><th>Kode</th><th>Nama usaha</th><th>Kota</th><th>Limit kredit</th><th>Termin</th><th>Status</th><th>Pesanan</th><th>Aksi</th></tr></thead><tbody>
<?php foreach ($rows as $r): ?>
<tr>
  <td><?= e($r['id_pelanggan']) ?></td><td><?= e($r['nama_usaha']) ?></td><td><?= e($r['kota']) ?></td>
  <td class="num"><?= rp($r['limit_kredit']) ?></td><td class="num"><?= (int)$r['termin_hari'] ?> hari</td>
  <td><span class="badge"><?= e($r['status']) ?></span></td><td class="num"><?= (int)$r['jml_pesanan'] ?></td>
  <td>
    <a href="?ubah=<?= urlencode($r['id_pelanggan']) ?>">Ubah</a>
    <form method="post" class="inline" onsubmit="return confirm('Hapus pelanggan ini?')">
      <input type="hidden" name="csrf" value="<?= $token ?>"><input type="hidden" name="aksi" value="hapus">
      <input type="hidden" name="id_pelanggan" value="<?= e($r['id_pelanggan']) ?>">
      <button class="danger">Hapus</button>
    </form>
  </td>
</tr>
<?php endforeach; ?>
</tbody></table>
<p class="muted">Pelanggan yang sudah memiliki pesanan tidak dapat dihapus (dijaga oleh aplikasi; hosting memakai MyISAM tanpa FOREIGN KEY).</p>
<?php footer_html();
