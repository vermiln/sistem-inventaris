<?php
include 'koneksi.php';

$pesan = "";
$tipe_pesan = "";

// Proses form saat tombol submit ditekan
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $id_produk = (int) $_POST['id_produk'];
    $jumlah    = (int) $_POST['jumlah'];
    $aksi      = $_POST['aksi'];

    try {
        if ($aksi == 'masuk') {
            $stmt = mysqli_prepare($conn, "CALL sp_isi_stok(?, ?)");
        } else {
            $stmt = mysqli_prepare($conn, "CALL sp_kurangi_stok(?, ?)");
        }
        mysqli_stmt_bind_param($stmt, "ii", $id_produk, $jumlah);
        
        if (mysqli_stmt_execute($stmt)) {
            $pesan = "Transaksi stok berhasil diproses!";
            $tipe_pesan = "success";
        } else {
            $pesan = "Error: " . mysqli_error($conn);
            $tipe_pesan = "error";
        }
        mysqli_stmt_close($stmt);
    } catch (Exception $e) {
        $pesan = $e->getMessage();
        $tipe_pesan = "error";
    }
}

$produk_list = mysqli_query($conn, "SELECT * FROM produk ORDER BY id_produk ASC");
$produk_dropdown = mysqli_query($conn, "SELECT * FROM produk ORDER BY nama_produk ASC");
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Sistem Inventaris Stok</title>
    <link rel="stylesheet" href="assets/css/style.css">
</head>
<body>
<div class="container">
    <h1>Manajemen Stok Barang</h1>
    
    <?php if ($pesan): ?>
        <div class="alert <?= $tipe_pesan ?>"><?= htmlspecialchars($pesan) ?></div>
    <?php endif; ?>

    <div class="card">
        <h2>Transaksi Stok (Stored Procedure & Trigger)</h2>
        <form method="POST" action="">
            <label>Pilih Produk:</label>
            <select name="id_produk" required>
                <?php while($p = mysqli_fetch_assoc($produk_dropdown)): ?>
                    <option value="<?= $p['id_produk'] ?>"><?= htmlspecialchars($p['nama_produk']) ?> (Stok: <?= $p['stok'] ?>)</option>
                <?php endwhile; ?>
            </select>

            <label>Jenis Transaksi:</label>
            <select name="aksi" required>
                <option value="masuk">Barang Masuk (Tambah Stok)</option>
                <option value="keluar">Barang Keluar (Kurangi Stok)</option>
            </select>

            <label>Jumlah:</label>
            <input type="number" name="jumlah" min="1" required placeholder="Masukkan jumlah unit">

            <button type="submit">Proses Transaksi</button>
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
