<?php
ini_set('display_errors', 0);
error_reporting(E_ALL);
http_response_code(200);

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

function menuUtama($token,$chat_id, $message_id = null) {$teks = "<b>🤖 Sistem Inventaris Gudang (Full Telegram)</b>\n"
          . "Pilih aksi di bawah (setiap transaksi memicu Trigger MySQL otomatis):";
    $kb = [
        'inline_keyboard' => [
            [
                ['text' => '➕ Masuk (Trigger Insert)', 'callback_data' => 'aksi:masuk'],
                ['text' => '➖ Keluar (Trigger Insert)', 'callback_data' => 'aksi:keluar']
            ],
            [
                ['text' => '🕒 Riwayat (Trigger Update & Delete)', 'callback_data' => 'menu:riwayat']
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

        // --- DAFTAR RIWAYAT UNTUK TRIGGER UPDATE & DELETE ---
        } elseif ($data === 'menu:riwayat') {$q = "SELECT * FROM (
                    SELECT bm.id_masuk AS id_trx, bm.tanggal, p.nama_produk, 'masuk' AS jenis, bm.jumlah FROM barang_masuk bm JOIN produk p ON bm.id_produk = p.id_produk
                    UNION ALL
                    SELECT bk.id_keluar AS id_trx, bk.tanggal, p.nama_produk, 'keluar' AS jenis, bk.jumlah FROM barang_keluar bk JOIN produk p ON bk.id_produk = p.id_produk
                  ) AS r ORDER BY tanggal DESC LIMIT 8";
            $res  = mysqli_query($conn, $q);$teks = "<b>🕒 8 Riwayat Terakhir (Trigger Update & Delete):</b>\n"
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
                $teks .= "Belum ada riwayat transaksi.";
            }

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

        // --- PILIH AKSI TRIGGER UPDATE ATAU TRIGGER DELETE ---
        } elseif ($parts[0] === 'trx') {
            $jenis  =$parts[1];
            $id_trx = (int)$parts[2];
            $tabel  = ($jenis === 'masuk') ? 'barang_masuk' : 'barang_keluar';
            $kol_id = ($jenis === 'masuk') ? 'id_masuk' : 'id_keluar';

            $q = mysqli_query($conn, "SELECT t.*, p.nama_produk, p.stok FROM {$tabel} t JOIN produk p ON t.id_produk = p.id_produk WHERE t.{$kol_id} = {$id_trx}");
            $r = mysqli_fetch_assoc($q);

            if (!$r) {
                kirimTelegram($token, 'editMessageText', [
                    'chat_id'      => $chat_id,
                    'message_id'   => $message_id,
                    'text'         => "⚠️ Data transaksi tidak ditemukan (sudah dihapus).",
                    'reply_markup' => ['inline_keyboard' => [[['text' => '⬅️ Kembali ke Riwayat', 'callback_data' => 'menu:riwayat']]]]
                ]);
                exit;
            }

            $label = ($jenis === 'masuk') ? "📥 Barang Masuk" : "📤 Barang Keluar";
            $teks  = "<b>⚙️ Kelola Transaksi ({$label})</b>\n\n"
                   . "Tabel Transaksi: <code>{$tabel}</code> (ID: <code>#{$id_trx}</code>)\n"
                   . "Produk: <b>" . htmlspecialchars($r['nama_produk']) . "</b> (Stok sekarang: <b>{$r['stok']}</b>)\n"
                   . "Jumlah Tercatat: <b>{$r['jumlah']} unit</b>\n"
                   . "Waktu: <code>{$r['tanggal']}</code>\n\n"
                   . "Pilih tombol aksi di bawah:";

            kirimTelegram($token, 'editMessageText', [
                'chat_id'      => $chat_id,
                'message_id'   => $message_id,
                'text'         => $teks,
                'parse_mode'   => 'HTML',
                'reply_markup' => ['inline_keyboard' => [
                    [
                        ['text' => '✏️ Edit Jumlah (Trigger Update)', 'callback_data' => "editform:{$jenis}:{$id_trx}"]
                    ],
                    [
                        ['text' => '🗑️ Hapus Data (Trigger Delete)', 'callback_data' => "delask:{$jenis}:{$id_trx}"]
                    ],
                    [
                        ['text' => '⬅️ Kembali ke Riwayat', 'callback_data' => 'menu:riwayat']
                    ]
                ]]
            ]);

        // --- FORM PILIH JUMLAH BARU (TRIGGER UPDATE) ---
        } elseif ($parts[0] === 'editform') {$jenis  = $parts[1];$id_trx = (int)$parts[2];$teks   = "<b>✏️ Edit Jumlah Transaksi #{$id_trx} (Trigger Update)</b>\n\n"
                    . "Pilih jumlah baru di bawah (atau ketik <code>/edit {$jenis} {$id_trx} [jumlah_baru]</code>):";

            kirimTelegram($token, 'editMessageText', [
                'chat_id'      => $chat_id,
                'message_id'   => $message_id,
                'text'         => $teks,
                'parse_mode'   => 'HTML',
                'reply_markup' => ['inline_keyboard' => [
                    [
                        ['text' => '1 (Update)', 'callback_data' => "updexec:{$jenis}:{$id_trx}:1"],
                        ['text' => '5 (Update)', 'callback_data' => "updexec:{$jenis}:{$id_trx}:5"],
                        ['text' => '10 (Update)', 'callback_data' => "updexec:{$jenis}:{$id_trx}:10"]
                    ],
                    [
                        ['text' => '20 (Update)', 'callback_data' => "updexec:{$jenis}:{$id_trx}:20"],
                        ['text' => '50 (Update)', 'callback_data' => "updexec:{$jenis}:{$id_trx}:50"]
                    ],
                    [
                        ['text' => '⬅️ Batal', 'callback_data' => "trx:{$jenis}:{$id_trx}"]
                    ]
                ]]
            ]);

        // --- EKSEKUSI SQL UPDATE (MEMICU TRIGGER BEFORE & AFTER UPDATE) ---
        } elseif ($parts[0] === 'updexec') {
            $jenis       =$parts[1];
            $id_trx      = (int)$parts[2];
            $jumlah_baru = (int)$parts[3];
            $tabel       = ($jenis === 'masuk') ? 'barang_masuk' : 'barang_keluar';
            $kol_id      = ($jenis === 'masuk') ? 'id_masuk' : 'id_keluar';

            try {
                $q_lama = mysqli_query($conn, "SELECT t.jumlah, t.id_produk, p.nama_produk, p.stok FROM {$tabel} t JOIN produk p ON t.id_produk = p.id_produk WHERE t.{$kol_id} = {$id_trx}");
                $lama   = mysqli_fetch_assoc($q_lama);

                $stmt = mysqli_prepare($conn, "UPDATE {$tabel} SET jumlah = ? WHERE {$kol_id} = ?");
                mysqli_stmt_bind_param($stmt, "ii", $jumlah_baru,$id_trx);
                mysqli_stmt_execute($stmt);
                mysqli_stmt_close($stmt);

                $q_baru = mysqli_query($conn, "SELECT stok FROM produk WHERE id_produk = {$lama['id_produk']}");
                $baru   = mysqli_fetch_assoc($q_baru);

                $teks = "✅ <b>Berhasil! (Trigger UPDATE Aktif)</b>\n\n"
                      . "Tabel Transaksi: <code>{$tabel}</code> (#{$id_trx})\n"
                      . "Produk: <b>" . htmlspecialchars($lama['nama_produk']) . "</b>\n"
                      . "Jumlah: <code>{$lama['jumlah']} (OLD)</code> ➡️ <code>{$jumlah_baru} (NEW)</code>\n"
                      . "Stok Produk: <code>{$lama['stok']}</code> ➡️ <b>{$baru['stok']} unit</b>";
            } catch (Throwable $e) {$teks = "❌ <b>Ditolak Trigger BEFORE UPDATE:</b>\n" . htmlspecialchars($e->getMessage());
            }

            kirimTelegram($token, 'editMessageText', [
                'chat_id'      => $chat_id,
                'message_id'   => $message_id,
                'text'         => $teks,
                'parse_mode'   => 'HTML',
                'reply_markup' => ['inline_keyboard' => [
                    [['text' => '📦 Cek Stok Terbaru', 'callback_data' => 'menu:stok']],
                    [['text' => '🏠 Menu Utama', 'callback_data' => 'menu:utama']]
                ]]
            ]);

        // --- KONFIRMASI HAPUS (TRIGGER DELETE) ---
        } elseif ($parts
