<?php
include 'koneksi.php';

$pesan = "";
$tipe_pesan = "";

// Proses UPDATE transaksi (memicu Trigger UPDATE di MySQL)
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['aksi_update'])) {
    $jenis       = $_POST['jenis'];
    $id_trx      = (int) $_POST['id_trx'];
    $jumlah_baru = (int) $_POST['jumlah_baru'];
    $tabel       = ($jenis === 'Masuk') ? 'barang_masuk' : 'barang_keluar';
    $kol_id      = ($jenis === 'Masuk') ? 'id_masuk' : 'id_keluar';

    try {
        $stmt = mysqli_prepare($conn, "UPDATE {$tabel} SET jumlah = ? WHERE {$kol_id} = ?");
        mysqli_stmt_bind_param($stmt, "ii", $jumlah_baru, $id_trx);
        mysqli_stmt_execute($stmt);
        mysqli_stmt_close($stmt);

        $pesan = "Transaksi #{$id_trx} ({$jenis}) berhasil diupdate menjadi {$jumlah_baru} unit! Stok otomatis disesuaikan Trigger UPDATE.";
        $tipe_pesan = "success";
    } catch (Exception $e) {
        $pesan = $e->getMessage();
        $tipe_pesan = "error";
    }
}

// Proses DELETE transaksi (memicu Trigger DELETE di MySQL)
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['aksi_delete'])) {
    $jenis  = $_POST['jenis'];
    $id_trx = (int) $_POST['id_trx'];
    $tabel  = ($jenis === 'Masuk') ? 'barang_masuk' : 'barang_keluar';
    $kol_id = ($jenis === 'Masuk') ? 'id_masuk' : 'id_keluar';

    try {
        $stmt = mysqli_prepare($conn, "DELETE FROM {$tabel} WHERE {$kol_id} = ?");
        mysqli_stmt_bind_param($stmt, "i", $id_trx);
        mysqli_stmt_execute($stmt);
        mysqli_stmt_close($stmt);

        $pesan = "Transaksi #{$id_trx} ({$jenis}) berhasil dihapus! Stok otomatis dikembalikan oleh Trigger DELETE.";
        $tipe_pesan = "success";
    } catch (Exception $e) {
        $pesan = $e->getMessage();
        $tipe_pesan = "error";
    }
}

$riwayat_query = "
    SELECT * FROM (
        SELECT bm.id_masuk AS id_trx, bm.tanggal, p.nama_produk, 'Masuk' AS jenis, bm.jumlah
        FROM barang_masuk bm
        JOIN produk p ON bm.id_produk = p.id_produk
        UNION ALL
        SELECT bk.id_keluar AS id_trx, bk.tanggal, p.nama_produk, 'Keluar' AS jenis, bk.jumlah
        FROM barang_keluar bk
        JOIN produk p ON bk.id_produk = p.id_produk
    ) AS riwayat
    ORDER BY tanggal DESC
    LIMIT 25
";
$riwayat_list = mysqli_query($conn, $riwayat_query);
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Riwayat Transaksi — Sistem Inventaris</title>
    <link rel="stylesheet" href="assets/css/style.css">
</head>
<body>
<div class="container">
    <h1>Manajemen Stok Barang</h1>

    <!-- Navigasi Button Antar Halaman -->
    <div class="nav-buttons">
        <a href="index.php" class="nav-btn">🔄 Transaksi Stok</a>
        <a href="stok.php" class="nav-btn">📦 Daftar Stok & Produk</a>
        <a href="riwayat.php" class="nav-btn active">🕒 Riwayat (Update & Delete)</a>
        <a href="https://docs.google.com/spreadsheets/d/1PlPkI4RADNllrZTBorkCqRY_QON3iHEPfgTe7WnXLqc/edit?gid=190530728#gid=190530728" target="_blank" class="nav-btn nav-sheet">📊 Spreadsheet</a>
    </div>

    <?php if ($pesan): ?>
        <div class="alert <?= $tipe_pesan ?>"><?= htmlspecialchars($pesan) ?></div>
    <?php endif; ?>

    <div class="card">
        <h2>Riwayat Barang Masuk & Keluar (Trigger Update & Delete)</h2>
        <table>
            <thead>
                <tr>
                    <th style="width: 155px; text-align: left;">Waktu</th>
                    <th>Nama Produk</th>
                    <th style="width: 100px; text-align: center;">Jenis</th>
                    <th style="width: 160px; text-align: center;">Edit Jumlah</th>
                    <th style="width: 90px; text-align: center;">Hapus</th>
                </tr>
            </thead>
            <tbody>
                <?php if (mysqli_num_rows($riwayat_list) > 0): ?>
                    <?php while($r = mysqli_fetch_assoc($riwayat_list)): ?>
                    <tr>
                        <td style="text-align: left; font-weight: 400; font-size: 0.85rem;">
                            <?= date('d M Y, H:i', strtotime($r['tanggal'])) ?>
                        </td>
                        <td><?= htmlspecialchars($r['nama_produk']) ?></td>
                        <td style="text-align: center;">
                            <?php if ($r['jenis'] == 'Masuk'): ?>
                                <span class="badge-masuk">+ Masuk</span>
                            <?php else: ?>
                                <span class="badge-keluar">- Keluar</span>
                            <?php endif; ?>
                        </td>
                        <td style="text-align: center;">
                            <form method="POST" action="" class="inline-form">
                                <input type="hidden" name="jenis" value="<?= $r['jenis'] ?>">
                                <input type="hidden" name="id_trx" value="<?= $r['id_trx'] ?>">
                                <input type="number" name="jumlah_baru" value="<?= $r['jumlah'] ?>" min="1" required class="input-mini">
                                <button type="submit" name="aksi_update" class="btn-mini btn-edit">Simpan</button>
                            </form>
                        </td>
                        <td style="text-align: center;">
                            <form method="POST" action="" class="inline-form" onsubmit="return confirm('Hapus riwayat ini? Stok produk akan otomatis disesuaikan oleh Trigger DELETE.');">
                                <input type="hidden" name="jenis" value="<?= $r['jenis'] ?>">
                                <input type="hidden" name="id_trx" value="<?= $r['id_trx'] ?>">
                                <button type="submit" name="aksi_delete" class="btn-mini btn-del">Hapus</button>
                            </form>
                        </td>
                    </tr>
                    <?php endwhile; ?>
                <?php else: ?>
                    <tr>
                        <td colspan="5" style="text-align: center; color: #64748b; padding: 24px;">
                            Belum ada riwayat transaksi masuk maupun keluar.
                        </td>
                    </tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>
<script src="assets/js/script.js"></script>
</body>
</html>
