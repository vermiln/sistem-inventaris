<?php
ini_set('display_errors', 0);
error_reporting(E_ALL);
http_response_code(200);

$link_spreadsheet = 'https://docs.google.com/spreadsheets/d/1PlPkI4RADNllrZTBorkCqRY_QON3iHEPfgTe7WnXLqc/edit?gid=190530728#gid=190530728';

$koneksi_file = __DIR__ . '/koneksi.php';
if (!file_exists($koneksi_file)) {
    exit;
}
require_once $koneksi_file;

$token  = getenv('TELEGRAM_BOT_TOKEN');$raw    = file_get_contents('php://input');
$update = json_decode($raw, true);

if (!$token \vert{}\vert{} !$update) {
    exit;
}

function kirimTelegram($token,$method, $data) {$url  = "https://api.telegram.org/bot{$token}/{$method}";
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

function menuUtama($token, $chat_id,$link_spreadsheet, $message_id = null) {$teks = "<b>🤖 Sistem Inventaris Gudang (Full Telegram)</b>\nPilih aksi melalui tombol di bawah:";
    $kb = [
        'inline_keyboard' => [
            [
                ['text' => '➕ Barang Masuk', 'callback_data' => 'aksi:masuk'],
                ['text' => '➖ Barang Keluar', 'callback_data' => 'aksi:keluar']
            ],
            [
                ['text' => '📦 Cek Stok', 'callback_data' => 'menu:stok'],
                ['text' => '🕒 Riwayat', 'callback_data' => 'menu:riwayat']
            ],
            [
                ['text' => '🆕 Produk Baru', 'callback_data' => 'menu:tambah_produk'],
                ['text' => '📊 Buka Spreadsheet', 'url' => $link_spreadsheet]
            ],
            [
                ['text' => '✅ Selesai / Tutup Menu', 'callback_data' => 'menu:selesai']
            ]
        ]
    ];
    $payload = [
        'chat_id'      => $chat_id,
        'text'         => $teks,
        'parse_mode'   => 'HTML',
        'reply_markup' => $kb
    ];
    if ($message_id) {
        $payload['message_id'] =$message_id;
        kirimTelegram($token, 'editMessageText',$payload);
    } else {
        kirimTelegram($token, 'sendMessage',$payload);
    }
}

try {
    if (isset($update['callback_query'])) {
        $cb         =$update['callback_query'];
        $chat_id    =$cb['message']['chat']['id'];
        $message_id =$cb['message']['message_id'];
        $data       =$cb['data'];

        kirimTelegram($token, 'answerCallbackQuery', ['callback_query_id' =>$cb['id']]);
        $parts = explode(':',$data);

        if ($data === 'menu:utama') {
            menuUtama($token,$chat_id, $link_spreadsheet,$message_id);

        } elseif ($data === 'menu:selesai') {
            $waktu = date('d M Y, H:i');$teks  = "✅ <b>Sesi Inventaris Selesai</b>\n\nTerima kasih telah menggunakan Bot Inventaris.\n<i>Ditutup pada {$waktu}.</i>";
            kirimTelegram($token, 'editMessageText', [
                'chat_id'      => $chat_id,
                'message_id'   => $message_id,
                'text'         => $teks,
                'parse_mode'   => 'HTML',
                'reply_markup' => ['inline_keyboard' => [
                    [['text' => '📊 Buka Laporan Spreadsheet', 'url' => $link_spreadsheet]],
                    [['text' => '🔄 Buka Menu Lagi', 'callback_data' => 'menu:utama']]
                ]]
            ]);

        } elseif ($data === 'menu:tambah_produk') {$teks = "<b>🆕 Tambah Produk Baru</b>\n\n"
                  . "Ketik perintah dengan format:\n"
                  . "<code>/produk [nama_produk] | [stok_awal]</code>\n\n"
                  . "Contoh:\n<code>/produk Kabel LAN 10m | 25</code>";
            kirimTelegram($token, 'editMessageText', [
                'chat_id'      => $chat_id,
                'message_id'   => $message_id,
                'text'         => $teks,
                'parse_mode'   => 'HTML',
                'reply_markup' => ['inline_keyboard' => [[['text' => '⬅️ Kembali ke Menu', 'callback_data' => 'menu:utama']]]]
            ]);

        } elseif ($data === 'menu:stok') {
            $res  = mysqli_query($conn, "SELECT id_produk, nama_produk, stok FROM produk ORDER BY id_produk ASC");
            $teks = "<b>📦 Daftar Stok Saat Ini:</b>\n\n";
            if ($res && mysqli_num_rows($res) > 0) {
                while ($r = mysqli_fetch_assoc($res)) {$teks .= "• <code>[ID:{$r['id_produk']}]</code> <b>" . htmlspecialchars($r['nama_produk']) . "
