<?php
/*
 * Pengganti view v_piutang dan v_perlu_restok.
 * InfinityFree tidak mengizinkan CREATE VIEW, jadi definisinya dipakai sebagai subkueri:
 *   'SELECT ... FROM (' . SQL_V_PIUTANG . ') v_piutang'
 * Definisinya sama persis dengan view di basis data lokal.
 */
const SQL_V_PIUTANG =
    'SELECT f.no_faktur, pl.nama_usaha, f.jatuh_tempo, f.total,
            COALESCE(SUM(b.jumlah), 0) AS dibayar,
            f.total - COALESCE(SUM(b.jumlah), 0) AS sisa
     FROM faktur f
     JOIN faktur_penjualan fj ON fj.no_faktur = f.no_faktur
     JOIN pesanan_penjualan p ON p.no_pesanan = fj.no_pesanan
     JOIN pelanggan pl ON pl.id_pelanggan = p.id_pelanggan
     LEFT JOIN pembayaran b ON b.no_faktur = f.no_faktur
     GROUP BY f.no_faktur, pl.nama_usaha, f.jatuh_tempo, f.total';

const SQL_V_PERLU_RESTOK =
    'SELECT pr.id_produk, pr.nama_produk, s.qty_onhand - s.qty_reserved AS qty_tersedia, s.reorder_point
     FROM produk pr
     JOIN persediaan s ON s.id_produk = pr.id_produk
     WHERE s.qty_onhand - s.qty_reserved <= s.reorder_point';
