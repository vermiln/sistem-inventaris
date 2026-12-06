<?php
header('Content-Type: text/csv; charset=utf-8');
if (($_GET['key'] ?? '') !== 'gudang2026') { http_response_code(403); exit; }

require_once __DIR__ . '/koneksi.php';
$out = fopen('php://output', 'w');
fputcsv($out, ['Waktu Transaksi', 'Jenis', 'Nama Produk', 'Jumlah']);

$q = "SELECT * FROM (
        SELECT bm.tanggal, 'Barang Masuk' AS jenis, p.nama_produk, bm.jumlah FROM barang_masuk bm JOIN produk p ON bm.id_produk = p.id_produk
        UNION ALL
        SELECT bk.tanggal, 'Barang Keluar' AS jenis, p.nama_produk, bk.jumlah FROM barang_keluar bk JOIN produk p ON bk.id_produk = p.id_produk
      ) AS r ORDER BY tanggal DESC LIMIT 100";
$res = mysqli_query($conn, $q);
if ($res) {
    while ($r = mysqli_fetch_assoc($res)) {
        fputcsv($out, [$r['tanggal'], $r['jenis'], $r['nama_produk'], $r['jumlah']]);
    }
}
fclose($out);
