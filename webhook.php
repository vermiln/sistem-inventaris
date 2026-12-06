<?php
include 'koneksi.php';

$token           = getenv('TELEGRAM_BOT_TOKEN');
$allowed_chat_id = getenv('TELEGRAM_CHAT_ID');
$update          = json_decode(file_get_contents('php://input'), true);

if (!$update || !isset($update['message']['text'])) {
    exit;
}

$chat_id = $update['message']['chat']['id'];
$text    = trim($update['message']['text']);
$parts   = explode(' ', $text);
$cmd     = strtolower($parts[0]);

function balasTelegram($token, $chat_id, $pesan) {
    $url  = "https://api.telegram.org/bot{$token}/sendMessage";
    $data = ['chat_id' => $chat_id, 'text' => $pesan, 'parse_mode' => 'HTML'];
    $opts = ['http' => [
        'header'  => "Content-Type: application/x-www-form-urlencoded\r\n",
        'method'  => 'POST',
        'content' => http_build_query($data),
        'timeout' => 5
    ]];
    @file_get_contents($url, false, stream_context_create($opts));
}

// Verifikasi keamanan: hanya Chat ID admin terdaftar yang dapat mengakses bot
if ($allowed_chat_id && (string)$chat_id !== (string)$allowed_chat_id) {
    balasTelegram($token, $chat_id, "⛔ Akses ditolak. Akun Anda tidak terdaftar sebagai admin.");
    exit;
}

if ($cmd == '/start' || $cmd == '/help') {
    $balasan = "<b>🤖 Bot Sistem Inventaris</b>\n\n"
             . "Perintah yang tersedia:\n"
             . "• <code>/stok</code> — Lihat daftar stok semua produk\n"
             . "• <code>/masuk [ID] [Jumlah]</code> — Tambah stok (Contoh: <code>/masuk 1 10</code>)\n"
             . "• <code>/keluar [ID] [Jumlah]</code> — Kurangi stok (Contoh: <code>/keluar 1 5</code>)\n"
             . "• <code>/riwayat</code> — Lihat 10 riwayat mutasi terakhir";
    balasTelegram($token, $chat_id, $balasan);

} elseif ($cmd == '/stok') {
    $res = mysqli_query($conn, "SELECT id_produk, nama_produk, stok FROM produk ORDER BY id_produk ASC");
    $balasan = "<b>📦 Daftar Stok Saat Ini:</b>\n\n";
    while ($row = mysqli_fetch_assoc($res)) {
        $balasan .= "<b>[{$row['id_produk']}]</b> " . htmlspecialchars($row['nama_produk']) . " — <b>{$row['stok']}</b>\n";
    }
    balasTelegram($token, $chat_id, $balasan);

} elseif (($cmd == '/masuk' || $cmd == '/keluar') && count($parts) == 3) {
    $id_produk = (int) $parts[1];
    $jumlah    = (int) $parts[2];

    try {
        $sp   = ($cmd == '/masuk') ? "CALL sp_isi_stok(?, ?)" : "CALL sp_kurangi_stok(?, ?)";
        $stmt = mysqli_prepare($conn, $sp);
        mysqli_stmt_bind_param($stmt, "ii", $id_produk, $jumlah);
        mysqli_stmt_execute($stmt);
        mysqli_stmt_close($stmt);

        while (mysqli_more_results($conn) && mysqli_next_result($conn)) {}

        $q = mysqli_query($conn, "SELECT nama_produk, stok FROM produk WHERE id_produk = $id_produk");
        $p = mysqli_fetch_assoc($q);

        $status = ($cmd == '/masuk') ? "📥 Stok Ditambahkan" : "📤 Stok Dikurangi";
        balasTelegram($token, $chat_id, "<b>{$status}</b>\nProduk: {$p['nama_produk']}\nSisa Stok: <b>{$p['stok']}</b>");
    } catch (Exception $e) {
        balasTelegram($token, $chat_id, "❌ Gagal: " . $e->getMessage());
    }

} elseif ($cmd == '/riwayat') {
    $q_riwayat = "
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
        LIMIT 10
    ";
    $res = mysqli_query($conn, $q_riwayat);
    if (mysqli_num_rows($res) > 0) {
        $balasan = "<b>🕒 10 Riwayat Transaksi Terakhir:</b>\n\n";
        while ($row = mysqli_fetch_assoc($res)) {
            $ikon  = ($row['jenis'] == 'Masuk') ? "📥 +" : "📤 -";
            $waktu = date('d/m H:i', strtotime($row['tanggal']));
            $balasan .= "• <code>{$waktu}</code> | {$ikon}<b>{$row['jumlah']}</b> {$row['nama_produk']}\n";
        }
    } else {
        $balasan = "Belum ada riwayat transaksi masuk maupun keluar.";
    }
    balasTelegram($token, $chat_id, $balasan);

} else {
    balasTelegram($token, $chat_id, "Perintah tidak dikenali. Ketik /help untuk melihat daftar perintah.");
}
?>
