<?php
// Mengeluarkan data produk & stok dalam format CSV untuk Google Sheets
header('Content-Type: text/csv; charset=utf-8');
header('Content-Disposition: inline; filename="stok_inventaris.csv"');

// Kunci keamanan sederhana agar tidak sembarang orang mengunduh data
$kunci_rahasia = 'gudang2026';
if (($_GET['key'] ?? '') !== $kunci_rahasia) {
    http_response_code(403);
    echo "Akses Ditolak";
    exit;
}

require_once __DIR__ . '/koneksi.php';

$out = fopen('php://output', 'w');

// Header kolom di Google Sheets
fputcsv($out, ['ID Produk', 'Nama Produk', 'Stok Saat Ini', 'Status Stok', 'Terakhir Diperbarui']);

$waktu_sekarang = date('Y-m-d H:i:s');
$res = mysqli_query($conn, "SELECT id_produk, nama_produk, stok FROM produk ORDER BY id_produk ASC");

if ($res) {
    while ($row = mysqli_fetch_assoc($res)) {
        $stok   = (int)$row['stok'];
        $status = ($stok <= 0) ? 'Habis' : (($stok <= 5) ? 'Menipis' : 'Aman');
        fputcsv($out, [
            $row['id_produk'],
            $row['nama_produk'],
            $stok,
            $status,
            $waktu_sekarang
        ]);
    }
}
fclose($out);
