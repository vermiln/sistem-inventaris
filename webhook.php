<?php
ini_set('display_errors', 0);
error_reporting(E_ALL);
http_response_code(200);

$koneksi_file = __DIR__ . '/koneksi.php';
if (!file_exists($koneksi_file)) {
    exit;
}
require_once $koneksi_file;

if (!isset($conn) && isset($koneksi)) {
    $conn =$koneksi;
}

$token  = getenv('TELEGRAM_BOT_TOKEN');$raw    = file_get_contents('php://input');
$update = json_decode($raw, true);

if (!$token || !$update \vert{}\vert{} !isset($conn)) {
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

function menuUtama($token,$chat_id, $message_id = null) {$teks = "<b>🤖 Sistem Inventaris Gudang (Full Telegram)</b>\n"
          . "Pilih aksi di bawah (setiap transaksi memicu Trigger MySQL otomatis):";
    $kb = [
        'inline_keyboard' => [
            [
                ['text' => '➕ Masuk (Trigger Insert)', 'callback_data' => 'aksi:masuk'],
                ['text' => '➖ Keluar (Trigger Insert)', 'callback_data' => 'aksi:keluar']
            ],
            [
                ['text' => '🕒 Edit/Hapus (Update & Delete)', 'callback_data' => 'menu:riwayat']
            ],
            [
                ['text' => '📜 Log Audit Trigger (Tabel riwayat)', 'callback_data' => 'menu:audit']
            ],
            [
                ['text' => '📦 Cek Stok', 'callback_data' => 'menu:stok'],
                ['text' => '🆕 Produk Baru', 'callback_data' => 'menu:tambah_produk']
            ],
            [
                ['text' => '✅ Selesai', 'callback_data' => 'menu:selesai']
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
            menuUtama($token, $chat_id,$message_id);

        } elseif ($data === 'menu:selesai') {
            $waktu = date('d M Y, H:i');$teks  = "✅ <b>Sesi Inventaris Selesai</b>\n\nTerima kasih telah menggunakan Bot Inventaris.\n<i>Ditutup pada {$waktu}.</i>";
            kirimTelegram($token, 'editMessageText', [
                'chat_id'      => $chat_id,
                'message_id'   => $message_id,
                'text'         => $teks,
                'parse_mode'   => 'HTML',
                'reply_markup' => ['inline_keyboard' => [
                    [['text' => '🔄 Buka Menu Lagi', 'callback_data' => 'menu:utama']]
                ]]
            ]);

        } elseif ($data === 'menu:tambah_produk') {$teks = "<b>🆕 Tambah Produk Baru (Tabel Master produk)</b>\n\n"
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
            $teks = "<b>📦 Daftar Stok Saat Ini (Tabel Master produk):</b>\n\n";
            if ($res && mysqli_num_rows($res) > 0) {
                while ($r = mysqli_fetch_assoc($res)) {
                    $teks .= "• <code>[ID:{$r['id_produk']}]</code> <b>" . htmlspecialchars($r['nama_produk']) . "</b> — <code>{$r['stok']} unit</code>\n";
                }
            } else {
                $teks .= "Belum ada data produk.";
            }
            kirimTelegram($token, 'editMessageText', [
                'chat_id'      => $chat_id,
                'message_id'   => $message_id,
                'text'         => $teks,
                'parse_mode'   => 'HTML',
                'reply_markup' => ['inline_keyboard' => [
                    [
                        ['text' => '⬅️ Menu Utama', 'callback_data' => 'menu:utama'],
                        ['text' => '✅ Selesai', 'callback_data' => 'menu:selesai']
                    ]
                ]]
            ]);

        // --- TABEL FISIK 'riwayat' (LOG AUDIT TRIGGER SQL) ---
        } elseif ($data === 'menu:audit') {$q = "SELECT r.*, p.nama_produk 
                  FROM riwayat r 
                  JOIN produk p ON r.id_produk = p.id_produk 
                  ORDER BY r.tanggal DESC, r.id_riwayat DESC LIMIT 10";
            $res  = mysqli_query($conn, $q);$teks = "<b>📜 10 Log Audit Otomatis (Tabel Fisik <code>riwayat</code>):</b>\n"
                  . "<i>Dicatat otomatis oleh Trigger MySQL (INSERT, UPDATE, DELETE):</i>\n\n";

            if ($res && mysqli_num_rows($res) > 0) {
                while ($log = mysqli_fetch_assoc($res)) {
                    $waktu = date('d/m H:i:s', strtotime($log['tanggal']));
                    $ikon  = ($log['jenis_transaksi'] === 'MASUK') ? "📥" : "📤";
                    $aksi  = htmlspecialchars($log['aksi_trigger']);
                    $nama  = htmlspecialchars($log['nama_produk']);
                    $ket   = htmlspecialchars($log['keterangan']);

                    $teks .= "• <code>{$waktu}</code> | <b>[AFTER {$aksi}]</b> {$ikon}\n"
                           . "  <b>{$nama}</b> — <i>{$ket}</i>\n";
                }
            } else {
                $teks .= "Belum ada catatan di tabel fisik <code>riwayat</code>.";
            }

            kirimTelegram($token, 'editMessageText', [
                'chat_id'      => $chat_id,
                'message_id'   => $message_id,
                'text'         => $teks,
                'parse_mode'   => 'HTML',
                'reply_markup' => ['inline_keyboard' => [
                    [
                        ['text' => '🔄 Refresh Log', 'callback_data' => 'menu:audit'],
                        ['text' => '🕒 Edit/Hapus Transaksi', 'callback_data' => 'menu:riwayat']
                    ],
                    [
                        ['text' => '⬅️ Menu Utama', 'callback_data' => 'menu:utama'],
                        ['text' => '✅ Selesai', 'callback_data' => 'menu:selesai']
                    ]
                ]]
            ]);

        // --- RIWAYAT TRANSAKSI AKTIF (UNTUK TRIGGER UPDATE & DELETE) ---
        } elseif ($data === 'menu:riwayat') {$q = "SELECT * FROM (
                    SELECT bm.id_masuk AS id_trx, bm.tanggal, p.nama_produk, 'masuk' AS jenis, bm.jumlah FROM barang_masuk bm JOIN produk p ON bm.id_produk = p.id_produk
                    UNION ALL
                    SELECT bk.id_keluar AS id_trx, bk.tanggal, p.nama_produk, 'keluar' AS jenis, bk.jumlah FROM barang_keluar bk JOIN produk p ON bk.id_produk = p.id_produk
                  ) AS r ORDER BY tanggal DESC LIMIT 8";
            $res  = mysqli_query($conn, $q);$teks = "<b>🕒 8 Transaksi Terakhir (Trigger Update & Delete):</b>\n"
                  . "<i>Klik salah satu transaksi di bawah untuk menguji Trigger Update atau Trigger Delete:</i>\n\n";
            $btns = [];

            if ($res && mysqli_num_rows($res) > 0) {
                while ($r = mysqli_fetch_assoc($res)) {
                    $ikon  = ($r['jenis'] === 'masuk') ? "📥 +" : "📤 -";
                    $waktu = date('d/m H:i', strtotime($r['tanggal']));$teks .= "• <code>{$waktu}</code> \vert{} {$ikon}<b>{$r['jumlah']}</b> {$r['nama_produk']}\n";

                    $btns[] = [[
                        'text'          => "{$ikon}{$r['jumlah']} {$r['nama_produk']} ({$waktu})",
                        'callback_data' => "trx:{$r['jenis']}:{$r['id_trx']}"
                    ]];
                }
            } else {
                $teks .= "Belum ada riwayat transaksi aktif.";
            }

            $btns[] = [
                ['text' => '📜 Lihat Log Audit (Tabel riwayat)', 'callback_data' => 'menu:audit']
            ];
            $btns[] = [
                ['text' => '⬅️ Menu Utama', 'callback_data' => 'menu:utama'],
                ['text' => '✅ Selesai', 'callback_data' => 'menu:selesai']
            ];

            kirimTelegram($token, 'editMessageText', [
                'chat_id'      => $chat_id,
                'message_id'   => $message_id,
                'text'         => $teks,
                'parse_mode'   => 'HTML',
                'reply_markup' => ['inline_keyboard' => $btns]
            ]);

        } elseif ($parts[0] === 'trx') {
            $jenis  =$parts[1];
            $id_trx = (int)$parts[2];
            $tabel  = ($jenis === 'masuk') ? 'barang_masuk' : 'barang_keluar';
            $kol_id = ($jenis === 'masuk') ? 'id_masuk' : 'id_keluar';

            $q = mysqli_query($conn, "SELECT t.*, p.nama_produk, p
