<?php
include 'koneksi.php';

function kirimNotifikasiTelegram($pesan_teks) {
    $token   = getenv('TELEGRAM_BOT_TOKEN');
    $chat_id = getenv('TELEGRAM_CHAT_ID');
    if (!$token || !$chat_id) return;

    $url  = "https://api.telegram.org/bot{$token}/sendMessage";
    $data = [
        'chat_id'    => $chat_id,
        'text'       => $pesan_teks,
        'parse_mode' => 'HTML'
    ];
    $options = [
        'http' => [
            'header'  => "Content-Type: application/x-www-form-urlencoded\r\n",
            'method'  => 'POST',
            'content' => http_build_query($data),
            'timeout' => 5
        ]
    ];
    @file_get_contents($url, false, stream_context_create($options));
}

$pesan = "";
$tipe_pesan = "";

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
            mysqli_stmt_close($stmt);
            while (mysqli_more_results($conn) && mysqli_next_result($conn)) {}

            $q_info = mysqli_query($conn, "SELECT nama_produk, stok FROM produk WHERE id_produk = $id_produk");
            $info   = mysqli_fetch_assoc($q_info);

            $jenis_label = ($aksi == 'masuk') ? "📥 BARANG MASUK" : "📤 BARANG KELUAR";
            $teks_notif  = "<b>{$jenis_label}</b>\n"
                         . "Produk: <b>" . htmlspecialchars($info['nama_produk']) . "</b>\n"
                         . "Jumlah: <b>{$jumlah} unit</b>\n"
                         . "Sisa Stok Sekarang: <b>{$info['stok']} unit</b>";

            kirimNotifikasiTelegram($teks_notif);

            $pesan = "Transaksi stok berhasil diproses!";
            $tipe_pesan = "success";
        } else {
            $pesan = "Error: " . mysqli_error($conn);
            $tipe_pesan = "error";
            mysqli_stmt_close($stmt);
        }
    } catch (Exception $e) {
        $pesan = $e->getMessage();
        $tipe_pesan = "error";
    }
}

$produk_list = mysqli_query($conn, "SELECT * FROM produk ORDER BY id_produk ASC");
$produk_dropdown = mysqli_query($conn, "SELECT * FROM produk ORDER BY nama_produk ASC");

// Query gabungan riwayat barang masuk dan barang keluar (15 transaksi terakhir)
$riwayat_query = "
    SELECT * FROM (
        SELECT bm.tanggal, p.nama_produk, 'Masuk' AS jenis, bm.jumlah
        FROM barang_masuk bm
        JOIN produk p ON bm.id_produk = p.id_produk
        UNION ALL
        SELECT bk.tanggal, p.nama_produk, 'Keluar' AS jenis, bk.jumlah
        FROM barang_keluar bk
        JOIN produk p ON bk.id_produk = p.id_produk
    ) AS riwayat
    ORDER BY tanggal DESC
    LIMIT 15
";
$riwayat_list = mysqli_query($conn, $riwayat_query);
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

    <div class="card">
        <h2>Riwayat Barang Masuk & Keluar</h2>
        <table>
            <thead>
                <tr>
                    <th style="width: 180px; text-align: left;">Waktu</th>
                    <th>Nama Produk</th>
                    <th style="width: 110px; text-align: center;">Jenis</th>
                    <th>Jumlah</th>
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
                        <td><strong><?= ($r['jenis'] == 'Masuk' ? '+' : '-') . $r['jumlah'] ?></strong></td>
                    </tr>
                    <?php endwhile; ?>
                <?php else: ?>
                    <tr>
                        <td colspan="4" style="text-align: center; color: #64748b; padding: 24px;">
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
