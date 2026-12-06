<?php
header('Content-Type: application/json; charset=utf-8');

$kunci_rahasia = 'gudang2026';
if (($_GET['key'] ?? '') !== $kunci_rahasia) {
    http_response_code(403);
    echo json_encode(['status' => 'error', 'message' => 'Akses ditolak']);
    exit;
}

require_once __DIR__ . '/koneksi.php';

// 1. Ambil Data Stok Produk
$produk = [];
$res1 = mysqli_query($conn, "SELECT id_produk, nama_produk, stok FROM produk ORDER BY id_produk ASC");
if ($res1) {
    while ($r = mysqli_fetch_assoc($res1)) {
        $stok   = (int)$r['stok'];
        $status = ($stok <= 0) ? 'Habis' : (($stok <= 5) ? 'Menipis' : 'Aman');
        $produk[] = [
            $r['id_produk'],
            $r['nama_produk'],
            $stok,
            $status
        ];
    }
}

// 2. Ambil 100 Riwayat Transaksi Terakhir
$riwayat = [];
$q = "SELECT * FROM (
        SELECT bm.tanggal, 'Barang Masuk' AS jenis, p.nama_produk, bm.jumlah FROM barang_masuk bm JOIN produk p ON bm.id_produk = p.id_produk
        UNION ALL
        SELECT bk.tanggal, 'Barang Keluar' AS jenis, p.nama_produk, bk.jumlah FROM barang_keluar bk JOIN produk p ON bk.id_produk = p.id_produk
      ) AS r ORDER BY tanggal DESC LIMIT 100";
$res2 = mysqli_query($conn, $q);
if ($res2) {
    while ($r = mysqli_fetch_assoc($res2)) {
        $riwayat[] = [
            $r['tanggal'],
            $r['jenis'],
            $r['nama_produk'],
            (int)$r['jumlah']
        ];
    }
}

echo json_encode([
    'status'     => 'ok',
    'updated_at' => date('Y-m-d H:i:s'),
    'produk'     => $produk,
    'riwayat'    => $riwayat
]);
