<?php
declare(strict_types=1);
// Komentar contoh: perubahan kecil untuk alur git status, add, commit, dan push.
require_once __DIR__ . '/db.php';

function header_html(string $judul): void
{
    $menu = [
        'index.php'         => 'Dasbor',
        'pelanggan.php'     => 'Pelanggan',
        'pesanan.php'       => 'Pesanan',
        'pesanan_baru.php'  => 'Pesanan Baru',
        'piutang.php'       => 'Piutang',
        'data.html'         => 'Semua Tabel',
    ];
    $aktif = basename($_SERVER['SCRIPT_NAME']);
    echo '<!doctype html><html lang="id"><head><meta charset="utf-8">'
       . '<meta name="viewport" content="width=device-width,initial-scale=1">'
       . '<title>' . e($judul) . ' | ' . e(APP_NAME) . '</title>'
       . '<link rel="stylesheet" href="assets/style.css"></head><body>'
       . '<header class="top"><div class="wrap"><b>' . e(APP_NAME) . '</b><nav>';
    foreach ($menu as $href => $label) {
        $cls = $href === $aktif ? ' class="on"' : '';
        echo '<a href="' . $href . '"' . $cls . '>' . e($label) . '</a>';
    }
    echo '</nav></div></header><main class="wrap"><h1>' . e($judul) . '</h1>';
    $f = flash();
    if ($f) {
        echo '<div class="alert ' . ($f['type'] === 'ok' ? 'ok' : 'err') . '">' . e($f['msg']) . '</div>';
    }
}

function footer_html(): void
{
    echo '</main><footer class="wrap muted">Modul Basis Data XAMPP &middot; data fiktif</footer></body></html>';
}

/** Cetak array asosiatif sebagai tabel HTML. $fmt: nama kolom => callable format. */
function table_html(array $rows, array $fmt = []): void
{
    if (!$rows) {
        echo '<p class="muted">Tidak ada data.</p>';
        return;
    }
    echo '<table><thead><tr>';
    foreach (array_keys($rows[0]) as $c) {
        echo '<th>' . e(str_replace('_', ' ', $c)) . '</th>';
    }
    echo '</tr></thead><tbody>';
    foreach ($rows as $r) {
        echo '<tr>';
        foreach ($r as $c => $v) {
            $num = isset($fmt[$c]) ? ' class="num"' : '';
            $out = isset($fmt[$c]) ? $fmt[$c]($v, $r) : e((string)$v);
            echo '<td' . $num . '>' . $out . '</td>';
        }
        echo '</tr>';
    }
    echo '</tbody></table>';
}
