<?php
include 'koneksi.php';

$pesan = "";
$tipe_pesan = "";

if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['tambah_produk'])) {
    $nama_produk = trim($_POST['nama_produk']);
    $stok_awal   = (int) $_POST['stok_awal'];

    if ($nama_produk !== '' && $stok_awal >= 0) {
        $stmt = mysqli_prepare($conn, "INSERT INTO produk (nama_produk, stok) VALUES (?, ?)");
        mysqli_stmt_bind_param($stmt, "si", $nama_produk, $stok_awal);
        if (mysqli_stmt_execute($stmt)) {
            $pesan = "Produk baru '" . htmlspecialchars($nama_produk) . "' berhasil ditambahkan!";
            $tipe_pesan = "success";
        } else {
            $pesan = "Gagal menambah produk: " . mysqli_error($conn);
            $tipe_pesan = "error";
        }
        mysqli_stmt_close($stmt);
    }
}

$produk_list = mysqli_query($conn, "SELECT * FROM produk ORDER BY id_produk ASC");
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Daftar Stok — Sistem Inventaris</title>
    <link rel="stylesheet" href="assets/css/style.css">
</head>
<body>
<div class="container">
    <h1>Manajemen Stok Barang</h1>

    <!-- Navigasi Button Antar Halaman -->
    <div class="nav-buttons">
        <a href="index.php" class="nav-btn">🔄 Transaksi Stok</a>
        <a href="stok.php" class="nav-btn active">📦 Daftar Stok & Produk</a>
        <a href="riwayat.php" class="nav-btn">🕒 Riwayat (Update & Delete)</a>
        <a href="https://docs.google.com/spreadsheets/d/1PlPkI4RADNllrZTBorkCqRY_QON3iHEPfgTe7WnXLqc/edit?gid=190530728#gid=190530728" target="_blank" class="nav-btn nav-sheet">📊 Spreadsheet</a>
    </div>

    <?php if ($pesan): ?>
        <div class="alert <?= $tipe_pesan ?>"><?= htmlspecialchars($pesan) ?></div>
    <?php endif; ?>

    <div class="card">
        <h2>Tambah Produk Baru</h2>
        <form method="POST" action="" class="form-produk">
            <div>
                <label>Nama Produk:</label>
                <input type="text" name="nama_produk" required placeholder="Contoh: Kabel LAN Cat6 15m">
            </div>
            <div>
                <label>Stok Awal:</label>
                <input type="number" name="stok_awal" min="0" value="0" required>
            </div>
            <button type="submit" name="tambah_produk">Simpan Produk Baru</button>
        </form>
    </div>

    <div class="card">
        <h2>Daftar Stok Saat Ini</h2>
        <table>
            <thead>
                <tr>
                    <th>ID</th>
                    <th>Nama Produk</th>
                    <th>Sisa Stok</th>
                </tr>
            </thead>
            <tbody>
                <?php while($row = mysqli_fetch_assoc($produk_list)): ?>
                <tr>
                    <td><?= $row['id_produk'] ?></td>
                    <td><?= htmlspecialchars($row['nama_produk']) ?></td>
                    <td><strong><?= $row['stok'] ?></strong></td>
                </tr>
                <?php endwhile; ?>
            </tbody>
        </table>
    </div>
</div>
<script src="assets/js/script.js"></script>
</body>
</html>
