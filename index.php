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

            $jenis_label = ($aksi == 'masuk') ? "📥 BARANG MASUK (WEB)" : "📤 BARANG KELUAR (WEB)";
            $teks_notif  = "<b>{$jenis_label}</b>\n"
                         . "Produk: <b>" . htmlspecialchars($info['nama_produk']) . "</b>\n"
                         . "Jumlah: <b>{$jumlah} unit</b>\n"
                         . "Sisa Stok Sekarang: <b>{$info['stok']} unit</b>";

            kirimNotifikasiTelegram($teks_notif);

            $pesan = "Transaksi stok berhasil diproses! Sisa stok " . htmlspecialchars($info['nama_produk']) . ": {$info['stok']} unit.";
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

$produk_dropdown = mysqli_query($conn, "SELECT * FROM produk ORDER BY nama_produk ASC");
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Transaksi Stok — Sistem Inventaris</title>
    <link rel="stylesheet" href="assets/css/style.css">
</head>
<body>
<div class="container">
    <h1>Manajemen Stok Barang</h1>

    <!-- Navigasi Button Antar Halaman -->
    <div class="nav-buttons">
        <a href="index.php" class="nav-btn active">🔄 Transaksi Stok</a>
        <a href="stok.php" class="nav-btn">📦 Daftar Stok & Produk</a>
        <a href="riwayat.php" class="nav-btn">🕒 Riwayat (Update & Delete)</a>
        <a href="https://docs.google.com/spreadsheets/d/1PlPkI4RADNllrZTBorkCqRY_QON3iHEPfgTe7WnXLqc/edit?gid=190530728#gid=190530728" target="_blank" class="nav-btn nav-sheet">📊 Spreadsheet</a>
    </div>
    
    <?php if ($pesan): ?>
        <div class="alert <?= $tipe_pesan ?>"><?= htmlspecialchars($pesan) ?></div>
    <?php endif; ?>

    <div class="card">
        <h2>Input Transaksi Stok (Trigger Insert)</h2>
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
</div>
<script src="assets/js/script.js"></script>
</body>
</html>
