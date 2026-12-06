<?php
// Tangkap semua error agar server selalu membalas 200 OK ke Telegram
ini_set('display_errors', 0);
error_reporting(E_ALL);

http_response_code(200);

$koneksi_file = __DIR__ . '/koneksi.php';
if (!file_exists($koneksi_file)) {
    exit;
}
require_once $koneksi_file;

$token  = getenv('TELEGRAM_BOT_TOKEN');
$raw    = file_get_contents('php://input');
$update = json_decode($raw, true);

if (!$token || !$update) {
    exit;
}

function kirimTelegram($token, $method, $data) {
    $url  = "https://api.telegram.org/bot{$token}/{$method}";
    $opts = [
        'http' => [
            'header'        => "Content-Type: application/json\r\n",
            'method'        => 'POST',
            'content'       => json_encode($data),
            'timeout'       => 8,
            'ignore_errors' => true
        ]
    ];
    return @file_get_contents($url, false, stream_context_create($opts));
}

function tampilkanMenuUtama($token, $chat_id, $message_id = null) {
    $teks = "<b>🤖 Sistem Inventaris Gudang</b>\nPilih aksi yang ingin dilakukan melalui tombol di bawah:";
    $keyboard = [
        'inline_keyboard' => [
            [
                ['text' => '➕ Barang Masuk', 'callback_data' => 'aksi:masuk'],
                ['text' => '➖ Barang Keluar', 'callback_data' => 'aksi:keluar']
            ],
            [
                ['text' => '📦 Cek Semua Stok', 'callback_data' => 'menu:stok'],
                ['text' => '🕒 Riwayat Mutasi', 'callback_data' => 'menu:riwayat']
            ]
        ]
    ];

    if ($message_id) {
        kirimTelegram($token, 'editMessageText', [
            'chat_id'      => $chat_id,
            'message_id'   => $message_id,
            'text'         => $teks,
            'parse_mode'   => 'HTML',
            'reply_markup' => $keyboard
        ]);
    } else {
        kirimTelegram($token, 'sendMessage', [
            'chat_id'      => $chat_id,
            'text'         => $teks,
            'parse_mode'   => 'HTML',
            'reply_markup' => $keyboard
        ]);
    }
}

try {
    // 1. PENANGANAN SAAT TOMBOL DIKLIK
    if (isset($update['callback_query'])) {
        $cb         = $update['callback_query'];
        $cb_id      = $cb['id'];
        $chat_id    = $cb['message']['chat']['id'];
        $message_id = $cb['message']['message_id'];
        $data       = $cb['data'];

        kirimTelegram($token, 'answerCallbackQuery', ['callback_query_id' => $cb_id]);

        $parts = explode(':', $data);

        if ($data === 'menu:utama') {
            tampilkanMenuUtama($token, $chat_id, $message_id);

        } elseif ($data === 'menu:stok') {
            $res  = mysqli_query($conn, "SELECT id_produk, nama_produk, stok FROM produk ORDER BY id_produk ASC");
            $teks = "<b>📦 Daftar Stok Saat Ini:</b>\n\n";
            while ($row = mysqli_fetch_assoc($res)) {
                $teks .= "• <b>" . htmlspecialchars($row['nama_produk']) . "</b> — <code>{$row['stok']} unit</code>\n";
            }
            kirimTelegram($token, 'editMessageText', [
                'chat_id'      => $chat_id,
                'message_id'   => $message_id,
                'text'         => $teks,
                'parse_mode'   => 'HTML',
                'reply_markup' => ['inline_keyboard' => [[['text' => '⬅️ Kembali ke Menu', 'callback_data' => 'menu:utama']]]]
            ]);

        } elseif ($data === 'menu:riwayat') {
            $q = "SELECT * FROM (
                    SELECT bm.tanggal, p.nama_produk, 'Masuk' AS jenis, bm.jumlah FROM barang_masuk bm JOIN produk p ON bm.id_produk = p.id_produk
                    UNION ALL
                    SELECT bk.tanggal, p.nama_produk, 'Keluar' AS jenis, bk.jumlah FROM barang_keluar bk JOIN produk p ON bk.id_produk = p.id_produk
                  ) AS r ORDER BY tanggal DESC LIMIT 10";
            $res  = mysqli_query($conn, $q);
            $teks = "<b>🕒 10 Riwayat Transaksi Terakhir:</b>\n\n";
            if ($res && mysqli_num_rows($res) > 0) {
                while ($row = mysqli_fetch_assoc($res)) {
                    $ikon  = ($row['jenis'] == 'Masuk') ? "📥 +" : "📤 -";
                    $waktu = date('d/m H:i', strtotime($row['tanggal']));
                    $teks .= "• <code>{$waktu}</code> | {$ikon}<b>{$row['jumlah']}</b> {$row['nama_produk']}\n";
                }
            } else {
                $teks .= "Belum ada riwayat transaksi.";
            }
            kirimTelegram($token, 'editMessageText', [
                'chat_id'      => $chat_id,
                'message_id'   => $message_id,
                'text'         => $teks,
                'parse_mode'   => 'HTML',
                'reply_markup' => ['inline_keyboard' => [[['text' => '⬅️ Kembali ke Menu', 'callback_data' => 'menu:utama']]]]
            ]);

        } elseif ($parts[0] === 'aksi') {
            $aksi  = $parts[1];
            $label = ($aksi === 'masuk') ? "➕ BARANG MASUK" : "➖ BARANG KELUAR";
            $res   = mysqli_query($conn, "SELECT id_produk, nama_produk, stok FROM produk ORDER BY nama_produk ASC");

            $buttons = [];
            while ($p = mysqli_fetch_assoc($res)) {
                $buttons[] = [[
                    'text'          => "{$p['nama_produk']} (Stok: {$p['stok']})",
                    'callback_data' => "pilih:{$aksi}:{$p['id_produk']}"
                ]];
            }
            $buttons[] = [['text' => '⬅️ Batal / Menu Utama', 'callback_data' => 'menu:utama']];

            kirimTelegram($token, 'editMessageText', [
                'chat_id'      => $chat_id,
                'message_id'   => $message_id,
                'text'         => "<b>{$label}</b>\nSilakan pilih produk:",
                'parse_mode'   => 'HTML',
                'reply_markup' => ['inline_keyboard' => $buttons]
            ]);

        } elseif ($parts[0] === 'pilih') {
            $aksi      = $parts[1];
            $id_produk = (int)$parts[2];
            $q         = mysqli_query($conn, "SELECT nama_produk, stok FROM produk WHERE id_produk = $id_produk");
            $p         = mysqli_fetch_assoc($q);
            $label     = ($aksi === 'masuk') ? "➕ Tambah Stok" : "➖ Kurangi Stok";

            $teks = "<b>{$label}</b>\n"
                  . "Produk: <b>" . htmlspecialchars($p['nama_produk']) . "</b> (Stok: {$p['stok']})\n\n"
                  . "Pilih jumlah cepat di bawah, atau balas dengan mengetik:\n"
                  . "<code>/{$aksi} {$id_produk} [jumlah]</code>";

            $keyboard = [
                'inline_keyboard' => [
                    [
                        ['text' => '1', 'callback_data' => "exec:{$aksi}:{$id_produk}:1"],
                        ['text' => '5', 'callback_data' => "exec:{$aksi}:{$id_produk}:5"],
                        ['text' => '10', 'callback_data' => "exec:{$aksi}:{$id_produk}:10"],
                        ['text' => '20', 'callback_data' => "exec:{$aksi}:{$id_produk}:20"],
                        ['text' => '50', 'callback_data' => "exec:{$aksi}:{$id_produk}:50"]
                    ],
                    [
                        ['text' => '⬅️ Ganti Produk', 'callback_data' => "aksi:{$aksi}"],
                        ['text' => '🏠 Menu Utama', 'callback_data' => 'menu:utama']
                    ]
                ]
            ];

            kirimTelegram($token, 'editMessageText', [
                'chat_id'      => $chat_id,
                'message_id'   => $message_id,
                'text'         => $teks,
                'parse_mode'   => 'HTML',
                'reply_markup' => $keyboard
            ]);

        } elseif ($parts[0] === 'exec') {
            $aksi      = $parts[1];
            $id_produk = (int)$parts[2];
            $jumlah    = (int)$parts[3];

            try {
                $sp   = ($aksi === 'masuk') ? "CALL sp_isi_stok(?, ?)" : "CALL sp_kurangi_stok(?, ?)";
                $stmt = mysqli_prepare($conn, $sp);
                mysqli_stmt_bind_param($stmt, "ii", $id_produk, $jumlah);
                mysqli_stmt_execute($stmt);
                mysqli_stmt_close($stmt);

                while (mysqli_more_results($conn) && mysqli_next_result($conn)) {}

                $q = mysqli_query($conn, "SELECT nama_produk, stok FROM produk WHERE id_produk = $id_produk");
                $p = mysqli_fetch_assoc($q);

                $status = ($aksi === 'masuk') ? "✅ Stok Berhasil Ditambahkan" : "✅ Stok Berhasil Dikurangi";
                $teks   = "<b>{$status}</b>\n"
                        . "Produk: <b>" . htmlspecialchars($p['nama_produk']) . "</b>\n"
                        . "Jumlah: <b>{$jumlah} unit</b>\n"
                        . "Sisa Stok Sekarang: <b>{$p['stok']} unit</b>";
            } catch (Throwable $e) {
                $teks = "❌ <b>Transaksi Gagal:</b>\n" . htmlspecialchars($e->getMessage());
            }

            kirimTelegram($token, 'editMessageText', [
                'chat_id'      => $chat_id,
                'message_id'   => $message_id,
                'text'         => $teks,
                'parse_mode'   => 'HTML',
                'reply_markup' => ['inline_keyboard' => [[['text' => '🏠 Kembali ke Menu Utama', 'callback_data' => 'menu:utama']]]]
            ]);
        }
        exit;
    }

    // 2. PENANGANAN PESAN TEKS BIASA
    if (isset($update['message']['text'])) {
        $chat_id = $update['message']['chat']['id'];
        $text    = trim($update['message']['text']);
        $parts   = explode(' ', $text);
        $cmd     = strtolower($parts[0]);

        if (($cmd === '/masuk' || $cmd === '/keluar') && count($parts) === 3) {
            $aksi      = ltrim($cmd, '/');
            $id_produk = (int)$parts[1];
            $jumlah    = (int)$parts[2];

            try {
                $sp   = ($aksi === 'masuk') ? "CALL sp_isi_stok(?, ?)" : "CALL sp_kurangi_stok(?, ?)";
                $stmt = mysqli_prepare($conn, $sp);
                mysqli_stmt_bind_param($stmt, "ii", $id_produk, $jumlah);
                mysqli_stmt_execute($stmt);
                mysqli_stmt_close($stmt);

                while (mysqli_more_results($conn) && mysqli_next_result($conn)) {}

                $q = mysqli_query($conn, "SELECT nama_produk, stok FROM produk WHERE id_produk = $id_produk");
                $p = mysqli_fetch_assoc($q);

                $status = ($aksi === 'masuk') ? "✅ Stok Berhasil Ditambahkan" : "✅ Stok Berhasil Dikurangi";
                $teks   = "<b>{$status}</b>\nProduk: <b>{$p['nama_produk']}</b>\nJumlah: <b>{$jumlah} unit</b>\nSisa Stok: <b>{$p['stok']} unit</b>";
            } catch (Throwable $e) {
                $teks = "❌ <b>Transaksi Gagal:</b>\n" . htmlspecialchars($e->getMessage());
            }

            kirimTelegram($token, 'sendMessage', [
                'chat_id'      => $chat_id,
                'text'         => $teks,
                'parse_mode'   => 'HTML',
                'reply_markup' => ['inline_keyboard' => [[['text' => '🏠 Menu Utama', 'callback_data' => 'menu:utama']]]]
            ]);
        } else {
            tampilkanMenuUtama($token, $chat_id);
        }
    }
} catch (Throwable $err) {
    // Jika terjadi error fatal database/PHP, kirim info error ke chat agar mudah dilacak
    $chat_id = $update['message']['chat']['id'] ?? ($update['callback_query']['message']['chat']['id'] ?? null);
    if ($chat_id) {
        kirimTelegram($token, 'sendMessage', [
            'chat_id' => $chat_id,
            'text'    => "⚠️ Error Server: " . $err->getMessage()
        ]);
    }
}
?>
