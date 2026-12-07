<?php // Membuka tag skrip PHP
header('Content-Type: application/json; charset=utf-8'); // Mengatur header respons HTTP agar output dikenali sebagai data JSON UTF-8

$kunci_rahasia = 'gudang2026'; // Menetapkan kunci autentikasi sederhana untuk mengakses endpoint API ini
if (($_GET['key'] ?? '') !== $kunci_rahasia) { // Mengecek apakah parameter URL '?key=' cocok dengan kunci rahasia
    http_response_code(403); // Mengirim kode status HTTP 403 Forbidden jika kunci salah atau kosong
    echo json_encode(['status' => 'error', 'message' => 'Akses ditolak']); // Mengembalikan respons JSON berisi pesan penolakan akses
    exit; // Menghentikan eksekusi skrip
} // Menutup blok validasi kunci keamanan

require_once __DIR__ . '/koneksi.php'; // Memuat file koneksi.php untuk menghubungkan skrip ke database MySQL

// 1. Ambil Data Stok Produk // Komentar penanda bagian pengambilan data stok
$produk = []; // Menyiapkan array kosong untuk menampung daftar produk
$res1 = mysqli_query($conn, "SELECT id_produk, nama_produk, stok FROM produk ORDER BY id_produk ASC"); // Mengambil seluruh data produk diurutkan berdasarkan ID
if ($res1) { // Mengecek apakah query daftar produk berhasil dijalankan
    while ($r = mysqli_fetch_assoc($res1)) { // Melakukan perulangan untuk membaca setiap baris data produk
        $stok   = (int)$r['stok']; // Mengonversi nilai stok menjadi tipe data integer
        $status = ($stok <= 0) ? 'Habis' : (($stok <= 5) ? 'Menipis' : 'Aman'); // Menentukan label status stok otomatis berdasarkan jumlah unit
        $produk[] = [ // Menambahkan baris array berindeks numerik (format baris tabel untuk Google Sheets)
            $r['id_produk'], // Kolom 1: ID Produk
            $r['nama_produk'], // Kolom 2: Nama Produk
            $stok, // Kolom 3: Jumlah Stok
            $status // Kolom 4: Status Ketersediaan Stok
        ]; // Menutup array satu baris produk
    } // Menutup perulangan data produk
} // Menutup blok pengecekan hasil query produk

// 2. Ambil 100 Riwayat Transaksi Terakhir // Komentar penanda bagian pengambilan data riwayat
$riwayat = []; // Menyiapkan array kosong untuk menampung daftar riwayat transaksi
$q = "SELECT * FROM ( // Query gabungan untuk mengambil riwayat masuk dan keluar
        SELECT bm.tanggal, 'Barang Masuk' AS jenis, p.nama_produk, bm.jumlah FROM barang_masuk bm JOIN produk p ON bm.id_produk = p.id_produk // Mengambil data barang masuk beserta nama produk
        UNION ALL // Menggabungkan semua baris dari kedua tabel tanpa menghapus duplikat
        SELECT bk.tanggal, 'Barang Keluar' AS jenis, p.nama_produk, bk.jumlah FROM barang_keluar bk JOIN produk p ON bk.id_produk = p.id_produk // Mengambil data barang keluar beserta nama produk
      ) AS r ORDER BY tanggal DESC LIMIT 100"; // Mengurutkan gabungan riwayat dari waktu terbaru maksimal 100 data
$res2 = mysqli_query($conn, $q); // Menjalankan query riwayat transaksi ke database
if ($res2) { // Mengecek apakah query riwayat berhasil dijalankan
    while ($r = mysqli_fetch_assoc($res2)) { // Melakukan perulangan untuk setiap baris riwayat
        $riwayat[] = [ // Menambahkan baris array berindeks numerik ke dalam array $riwayat
            $r['tanggal'], // Kolom 1: Tanggal & Waktu Transaksi
            $r['jenis'], // Kolom 2: Jenis Transaksi ('Barang Masuk' atau 'Barang Keluar')
            $r['nama_produk'], // Kolom 3: Nama Produk
            (int)$r['jumlah'] // Kolom 4: Jumlah Barang (integer)
        ]; // Menutup array satu baris riwayat
    } // Menutup perulangan data riwayat
} // Menutup blok pengecekan hasil query riwayat

echo json_encode([ // Mengubah array hasil akhir menjadi string JSON dan menampilkannya sebagai output API
    'status'     => 'ok', // Indikator bahwa pengambilan data sukses
    'updated_at' => date('Y-m-d H:i:s'), // Stempel waktu saat data diambil dari server
    'produk'     => $produk, // Daftar array data stok produk
    'riwayat'    => $riwayat // Daftar array data riwayat transaksi
]); // Menutup fungsi json_encode dan mengakhiri skrip
