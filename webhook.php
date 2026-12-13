<?php
ini_set('display_errors', 0);
error_reporting(E_ALL);
http_response_code(200);

$token = getenv('TELEGRAM_BOT_TOKEN') ?: '9019614740:AAGg2Ykp56rjNmM7EvBCYEZM2gPTUhx3JuI';

function kirimTelegram($token, $method, $data) {
    $url = "https://api.telegram.org/bot{$token}/{$method}";
    if (function_exists('curl_init')) {
        $ch = curl_init($url);
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_POST, true);
        curl_setopt($ch, CURLOPT_HTTPHEADER, ['Content-Type: application/json']);
        curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($data));
        curl_setopt($ch, CURLOPT_TIMEOUT, 8);
        $res = curl_exec($ch);
        curl_close($ch);
        return $res;
    }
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

$raw    = file_get_contents('php://input');
$update = json_decode($raw, true);

if (!$update) {
    echo "OK";
    exit;
}

register_shutdown_function(function () use ($token, $update) {
    $err = error_get_last();
    if ($err && in_array($err['type'], [E_ERROR, E_PARSE, E_CORE_ERROR, E_COMPILE_ERROR])) {
        $chat_id = $update['message']['chat']['id'] ?? ($update['callback_query']['message']['chat']['id'] ?? null);
        if ($chat_id) {
            kirimTelegram($token, 'sendMessage', [
                'chat_id' => $chat_id,
                'text'    => "⚠️ Fatal PHP Error: {$err['message']} (Baris {$err['line']})"
            ]);
        }
    }
});

$koneksi_file = __DIR__ . '/koneksi.php';
if (!file_exists($koneksi_file)) {
    exit;
}
require_once $koneksi_file;

if (!isset($conn) && isset($koneksi)) {
    $conn = $koneksi;
}

function menuUtama($token, $chat_id, $message_id = null) {
    $teks = "<b>🤖 Sistem Inventaris Gudang (Full Telegram)</b>\n"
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
        $payload['message_id'] = $message_id;
        kirimTelegram($token, 'editMessageText', $payload);
    } else {
        kirimTelegram($token, 'sendMessage', $payload);
    }
}

try {
    if (isset($update['callback_query'])) {
        $cb         = $update['callback_query'];
        $chat_id    = $cb['message']['chat']['id'];
        $message_id = $cb['message']['message_id'];
        $data       = $cb['data'];

        kirimTelegram($token, 'answerCallbackQuery', ['callback_query_id' => $cb['id']]);
        $parts = explode(':', $data);

        if ($data === 'menu:utama') {
            menuUtama($token, $chat_id, $message_id);

        } elseif ($data === 'menu:selesai') {
            $waktu = date('d M Y, H:i');
            $teks  = "✅ <b>Sesi Inventaris Selesai</b>\n\nTerima kasih telah menggunakan Bot Inventaris.\n<i>Ditutup pada {$waktu}.</i>";
            kirimTelegram($token, 'editMessageText', [
                'chat_id'      => $chat_id,
                'message_id'   => $message_id,
                'text'         => $teks,
                'parse_mode'   => 'HTML',
                'reply_markup' => ['inline_keyboard' => [
                    [['text' => '🔄 Buka Menu Lagi', 'callback_data' => 'menu:utama']]
                ]]
            ]);

        } elseif ($data === 'menu:tambah_produk') {
            $teks = "<b>🆕 Tambah Produk Baru (Tabel Master produk)</b>\n\n"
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

        } elseif ($data === 'menu:audit') {
            $q = "SELECT r.*, p.nama_produk 
                  FROM riwayat r 
                  JOIN produk p ON r.id_produk = p.id_produk 
                  ORDER BY r.tanggal DESC, r.id_riwayat DESC LIMIT 10";
            $res  = mysqli_query($conn, $q);
            $teks = "<b>📜 10 Log Audit Otomatis (Tabel Fisik <code>riwayat</code>):</b>\n"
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

        } elseif ($data === 'menu:riwayat') {
            $q = "SELECT * FROM (
                    SELECT bm.id_masuk AS id_trx, bm.tanggal, p.nama_produk, 'masuk' AS jenis, bm.jumlah FROM barang_masuk bm JOIN produk p ON bm.id_produk = p.id_produk
                    UNION ALL
                    SELECT bk.id_keluar AS id_trx, bk.tanggal, p.nama_produk, 'keluar' AS jenis, bk.jumlah FROM barang_keluar bk JOIN produk p ON bk.id_produk = p.id_produk
                  ) AS r ORDER BY tanggal DESC LIMIT 8";
            $res  = mysqli_query($conn, $q);
            $teks = "<b>🕒 8 Transaksi Terakhir (Trigger Update & Delete):</b>\n"
                  . "<i>Klik salah satu transaksi di bawah untuk menguji Trigger Update atau Trigger Delete:</i>\n\n";
            $btns = [];

            if ($res && mysqli_num_rows($res) > 0) {
                while ($r = mysqli_fetch_assoc($res)) {
                    $ikon  = ($r['jenis'] === 'masuk') ? "📥 +" : "📤 -";
                    $waktu = date('d/m H:i', strtotime($r['tanggal']));
                    $teks .= "• <code>{$waktu}</code> | {$ikon}<b>{$r['jumlah']}</b> {$r['nama_produk']}\n";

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
            $jenis  = $parts[1];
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
                    [['text' => '✏️ Edit Jumlah (Trigger Update)', 'callback_data' => "editform:{$jenis}:{$id_trx}"]],
                    [['text' => '🗑️ Hapus Data (Trigger Delete)', 'callback_data' => "delask:{$jenis}:{$id_trx}"]],
                    [['text' => '⬅️ Kembali ke Riwayat', 'callback_data' => 'menu:riwayat']]
                ]]
            ]);

        } elseif ($parts[0] === 'editform') {
            $jenis  = $parts[1];
            $id_trx = (int)$parts[2];
            $teks   = "<b>✏️ Edit Jumlah Transaksi #{$id_trx} (Trigger Update)</b>\n\n"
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
                    [['text' => '⬅️ Batal', 'callback_data' => "trx:{$jenis}:{$id_trx}"]]
                ]]
            ]);

        } elseif ($parts[0] === 'updexec') {
            $jenis       = $parts[1];
            $id_trx      = (int)$parts[2];
            $jumlah_baru = (int)$parts[3];
            $tabel       = ($jenis === 'masuk') ? 'barang_masuk' : 'barang_keluar';
            $kol_id      = ($jenis === 'masuk') ? 'id_masuk' : 'id_keluar';

            try {
                $q_lama = mysqli_query($conn, "SELECT t.jumlah, t.id_produk, p.nama_produk, p.stok FROM {$tabel} t JOIN produk p ON t.id_produk = p.id_produk WHERE t.{$kol_id} = {$id_trx}");
                $lama   = mysqli_fetch_assoc($q_lama);

                $stmt = mysqli_prepare($conn, "UPDATE {$tabel} SET jumlah = ? WHERE {$kol_id} = ?");
                mysqli_stmt_bind_param($stmt, "ii", $jumlah_baru, $id_trx);
                mysqli_stmt_execute($stmt);
                mysqli_stmt_close($stmt);

                $q_baru = mysqli_query($conn, "SELECT stok FROM produk WHERE id_produk = {$lama['id_produk']}");
                $baru   = mysqli_fetch_assoc($q_baru);

                $teks = "✅ <b>Berhasil! (Trigger UPDATE Aktif)</b>\n\n"
                      . "Tabel Transaksi: <code>{$tabel}</code> (#{$id_trx})\n"
                      . "Produk: <b>" . htmlspecialchars($lama['nama_produk']) . "</b>\n"
                      . "Jumlah: <code>{$lama['jumlah']} (OLD)</code> ➡️ <code>{$jumlah_baru} (NEW)</code>\n"
                      . "Stok Produk: <code>{$lama['stok']}</code> ➡️ <b>{$baru['stok']} unit</b>\n"
                      . "<i>Log otomatis dicatat ke tabel <code>riwayat</code>.</i>";
            } catch (Throwable $e) {
                $teks = "❌ <b>Ditolak Trigger BEFORE UPDATE:</b>\n" . htmlspecialchars($e->getMessage());
            }

            kirimTelegram($token, 'editMessageText', [
                'chat_id'      => $chat_id,
                'message_id'   => $message_id,
                'text'         => $teks,
                'parse_mode'   => 'HTML',
                'reply_markup' => ['inline_keyboard' => [
                    [
                        ['text' => '📜 Cek Log Audit (riwayat)', 'callback_data' => 'menu:audit'],
                        ['text' => '📦 Cek Stok', 'callback_data' => 'menu:stok']
                    ],
                    [['text' => '🏠 Menu Utama', 'callback_data' => 'menu:utama']]
                ]]
            ]);

        } elseif ($parts[0] === 'delask') {
            $jenis  = $parts[1];
            $id_trx = (int)$parts[2];
            $teks   = "⚠️ <b>Konfirmasi Hapus Transaksi #{$id_trx} (Trigger Delete)</b>\n\n"
                    . "Yakin ingin menghapus baris ini? <b>Trigger AFTER DELETE</b> akan otomatis mengembalikan stok produk dan mencatatnya ke tabel <code>riwayat</code>.";

            kirimTelegram($token, 'editMessageText', [
                'chat_id'      => $chat_id,
                'message_id'   => $message_id,
                'text'         => $teks,
                'parse_mode'   => 'HTML',
                'reply_markup' => ['inline_keyboard' => [
                    [['text' => '✅ Ya, Hapus (Trigger Delete)', 'callback_data' => "delexec:{$jenis}:{$id_trx}"]],
                    [['text' => '❌ Batal', 'callback_data' => "trx:{$jenis}:{$id_trx}"]]
                ]]
            ]);

        } elseif ($parts[0] === 'delexec') {
            $jenis  = $parts[1];
            $id_trx = (int)$parts[2];
            $tabel  = ($jenis === 'masuk') ? 'barang_masuk' : 'barang_keluar';
            $kol_id = ($jenis === 'masuk') ? 'id_masuk' : 'id_keluar';

            try {
                $q_lama = mysqli_query($conn, "SELECT t.jumlah, t.id_produk, p.nama_produk, p.stok FROM {$tabel} t JOIN produk p ON t.id_produk = p.id_produk WHERE t.{$kol_id} = {$id_trx}");
                $lama   = mysqli_fetch_assoc($q_lama);

                $stmt = mysqli_prepare($conn, "DELETE FROM {$tabel} WHERE {$kol_id} = ?");
                mysqli_stmt_bind_param($stmt, "i", $id_trx);
                mysqli_stmt_execute($stmt);
                mysqli_stmt_close($stmt);

                $q_baru = mysqli_query($conn, "SELECT stok FROM produk WHERE id_produk = {$lama['id_produk']}");
                $baru   = mysqli_fetch_assoc($q_baru);

                $teks = "🗑️ <b>Transaksi Dihapus! (Trigger DELETE Aktif)</b>\n\n"
                      . "Tabel Transaksi: <code>{$tabel}</code> (#{$id_trx} dihapus)\n"
                      . "Produk: <b>" . htmlspecialchars($lama['nama_produk']) . "</b>\n"
                      . "Jumlah Dihapus: <code>{$lama['jumlah']} unit (OLD)</code>\n"
                      . "Stok Produk: <code>{$lama['stok']}</code> ➡️ <b>{$baru['stok']} unit</b>\n"
                      . "<i>Bukti penghapusan otomatis tercatat di tabel <code>riwayat</code>.</i>";
            } catch (Throwable $e) {
                $teks = "❌ <b>Ditolak Trigger BEFORE DELETE:</b>\n" . htmlspecialchars($e->getMessage());
            }

            kirimTelegram($token, 'editMessageText', [
                'chat_id'      => $chat_id,
                'message_id'   => $message_id,
                'text'         => $teks,
                'parse_mode'   => 'HTML',
                'reply_markup' => ['inline_keyboard' => [
                    [
                        ['text' => '📜 Cek Log Audit (riwayat)', 'callback_data' => 'menu:audit'],
                        ['text' => '📦 Cek Stok', 'callback_data' => 'menu:stok']
                    ],
                    [['text' => '🏠 Menu Utama', 'callback_data' => 'menu:utama']]
                ]]
            ]);

        } elseif ($parts[0] === 'aksi') {
            $aksi  = $parts[1];
            $label = ($aksi === 'masuk') ? "➕ BARANG MASUK (Trigger Insert)" : "➖ BARANG KELUAR (Trigger Insert)";
            $res   = mysqli_query($conn, "SELECT id_produk, nama_produk, stok FROM produk ORDER BY nama_produk ASC");
            $btns  = [];
            while ($p = mysqli_fetch_assoc($res)) {
                $btns[] = [[
                    'text'          => "{$p['nama_produk']} (Stok: {$p['stok']})",
                    'callback_data' => "pilih:{$aksi}:{$p['id_produk']}"
                ]];
            }
            $btns[] = [
                ['text' => '⬅️ Menu Utama', 'callback_data' => 'menu:utama'],
                ['text' => '✅ Selesai', 'callback_data' => 'menu:selesai']
            ];
            kirimTelegram($token, 'editMessageText', [
                'chat_id'      => $chat_id,
                'message_id'   => $message_id,
                'text'         => "<b>{$label}</b>\nPilih produk:",
                'parse_mode'   => 'HTML',
                'reply_markup' => ['inline_keyboard' => $btns]
            ]);

        } elseif ($parts[0] === 'pilih') {
            $aksi      = $parts[1];
            $id_produk = (int)$parts[2];
            $q         = mysqli_query($conn, "SELECT nama_produk, stok FROM produk WHERE id_produk = $id_produk");
            $p         = mysqli_fetch_assoc($q);
            $label     = ($aksi === 'masuk') ? "➕ Tambah Stok (Trigger Insert)" : "➖ Kurangi Stok (Trigger Insert)";
            $teks      = "<b>{$label}</b>\nProduk: <b>" . htmlspecialchars($p['nama_produk']) . "</b> (Stok: {$p['stok']})\n\nPilih jumlah (atau ketik <code>/{$aksi} {$id_produk} [jumlah]</code>):";
            $kb        = [
                'inline_keyboard' => [
                    [
                        ['text' => '1 (Insert)', 'callback_data' => "exec:{$aksi}:{$id_produk}:1"],
                        ['text' => '5 (Insert)', 'callback_data' => "exec:{$aksi}:{$id_produk}:5"],
                        ['text' => '10 (Insert)', 'callback_data' => "exec:{$aksi}:{$id_produk}:10"]
                    ],
                    [
                        ['text' => '20 (Insert)', 'callback_data' => "exec:{$aksi}:{$id_produk}:20"],
                        ['text' => '50 (Insert)', 'callback_data' => "exec:{$aksi}:{$id_produk}:50"]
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
                'reply_markup' => $kb
            ]);

        } elseif ($parts[0] === 'exec') {
            $aksi      = $parts[1];
            $id_produk = (int)$parts[2];
            $jumlah    = (int)$parts[3];
            try {
                $q_lama = mysqli_query($conn, "SELECT nama_produk, stok FROM produk WHERE id_produk = $id_produk");
                $lama   = mysqli_fetch_assoc($q_lama);

                $sp   = ($aksi === 'masuk') ? "CALL sp_isi_stok(?, ?)" : "CALL sp_kurangi_stok(?, ?)";
                $stmt = mysqli_prepare($conn, $sp);
                mysqli_stmt_bind_param($stmt, "ii", $id_produk, $jumlah);
                mysqli_stmt_execute($stmt);
                mysqli_stmt_close($stmt);
                while (mysqli_more_results($conn) && mysqli_next_result($conn)) {}

                $q      = mysqli_query($conn, "SELECT nama_produk, stok FROM produk WHERE id_produk = $id_produk");
                $p      = mysqli_fetch_assoc($q);
                $tabel  = ($aksi === 'masuk') ? 'barang_masuk' : 'barang_keluar';
                $status = ($aksi === 'masuk') ? "✅ Stok Ditambahkan (Trigger INSERT Aktif)" : "✅ Stok Dikurangi (Trigger INSERT Aktif)";
                $teks   = "<b>{$status}</b>\n\n"
                        . "Tabel Transaksi: <code>{$tabel}</code> (+1 baris baru)\n"
                        . "Produk: <b>" . htmlspecialchars($p['nama_produk']) . "</b>\n"
                        . "Jumlah: <b>{$jumlah} unit (NEW)</b>\n"
                        . "Stok Produk: <code>{$lama['stok']}</code> ➡️ <b>{$p['stok']} unit</b>\n"
                        . "<i>Log otomatis dicatat ke tabel <code>riwayat</code>.</i>";
            } catch (Throwable $e) {
                $q_sisa = mysqli_query($conn, "SELECT stok FROM produk WHERE id_produk = $id_produk");
                $sisa   = mysqli_fetch_assoc($q_sisa);
                $stok_tetap = $sisa ? $sisa['stok'] : 0;

                if (stripos($e->getMessage(), 'Stok tidak mencukupi') !== false) {
                    $teks = "❌ <b>\"Stok tidak mencukupi untuk transaksi keluar!”; stok tetap {$stok_tetap}</b>";
                } else {
                    $teks = "❌ <b>Gagal:</b> " . htmlspecialchars($e->getMessage()) . "; stok tetap {$stok_tetap}";
                }
            }
            kirimTelegram($token, 'editMessageText', [
                'chat_id'      => $chat_id,
                'message_id'   => $message_id,
                'text'         => $teks,
                'parse_mode'   => 'HTML',
                'reply_markup' => ['inline_keyboard' => [
                    [['text' => '📜 Cek Log Audit (riwayat)', 'callback_data' => 'menu:audit']],
                    [
                        ['text' => '🏠 Menu Utama', 'callback_data' => 'menu:utama'],
                        ['text' => '✅ Selesai', 'callback_data' => 'menu:selesai']
                    ]
                ]]
            ]);
        }
        exit;
    }

    if (isset($update['message']['text'])) {
        $chat_id = $update['message']['chat']['id'];
        $text    = trim($update['message']['text']);

        if (stripos($text, '/edit ') === 0) {
            $p = explode(' ', $text);
            if (count($p) === 4 && in_array(strtolower($p[1]), ['masuk', 'keluar'])) {
                $jenis       = strtolower($p[1]);
                $id_trx      = (int)$p[2];
                $jumlah_baru = (int)$p[3];
                $tabel       = ($jenis === 'masuk') ? 'barang_masuk' : 'barang_keluar';
                $kol_id      = ($jenis === 'masuk') ? 'id_masuk' : 'id_keluar';

                try {
                    $stmt = mysqli_prepare($conn, "UPDATE {$tabel} SET jumlah = ? WHERE {$kol_id} = ?");
                    mysqli_stmt_bind_param($stmt, "ii", $jumlah_baru, $id_trx);
                    mysqli_stmt_execute($stmt);
                    mysqli_stmt_close($stmt);
                    $teks = "✅ <b>Berhasil Update Transaksi #{$id_trx} (Trigger UPDATE Aktif)</b> menjadi <b>{$jumlah_baru} unit</b>.";
                } catch (Throwable $e) {
                    $teks = "❌ <b>Ditolak Trigger BEFORE UPDATE:</b> " . htmlspecialchars($e->getMessage());
                }
            } else {
                $teks = "⚠️ Format salah. Gunakan:\n<code>/edit masuk [id_transaksi] [jumlah_baru]</code>";
            }
            kirimTelegram($token, 'sendMessage', [
                'chat_id'      => $chat_id,
                'text'         => $teks,
                'parse_mode'   => 'HTML',
                'reply_markup' => ['inline_keyboard' => [[['text' => '🏠 Menu Utama', 'callback_data' => 'menu:utama']]]]
            ]);
            exit;
        }

        if (stripos($text, '/produk ') === 0) {
            $isi   = trim(substr($text, 8));
            $pecah = explode('|', $isi);
            $nama  = trim($pecah[0] ?? '');
            $stok  = isset($pecah[1]) ? (int)trim($pecah[1]) : 0;

            if ($nama !== '') {
                $stmt = mysqli_prepare($conn, "INSERT INTO produk (nama_produk, stok) VALUES (?, ?)");
                mysqli_stmt_bind_param($stmt, "si", $nama, $stok);
                mysqli_stmt_execute($stmt);
                mysqli_stmt_close($stmt);
                $teks = "✅ <b>Produk Baru Ditambahkan</b>\nNama: <b>" . htmlspecialchars($nama) . "</b>\nStok Awal: <b>{$stok} unit</b>";
            } else {
                $teks = "⚠️ Format salah. Gunakan:\n<code>/produk Nama Barang | 10</code>";
            }
            kirimTelegram($token, 'sendMessage', [
                'chat_id'      => $chat_id,
                'text'         => $teks,
                'parse_mode'   => 'HTML',
                'reply_markup' => ['inline_keyboard' => [[['text' => '🏠 Menu Utama', 'callback_data' => 'menu:utama']]]]
            ]);
            exit;
        }

        $parts = explode(' ', $text);
        $cmd   = strtolower($parts[0]);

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

                $q      = mysqli_query($conn, "SELECT nama_produk, stok FROM produk WHERE id_produk = $id_produk");
                $p      = mysqli_fetch_assoc($q);
                $status = ($aksi === 'masuk') ? "✅ Stok Ditambahkan (Trigger INSERT Aktif)" : "✅ Stok Dikurangi (Trigger INSERT Aktif)";
                $teks   = "<b>{$status}</b>\nProduk: <b>" . htmlspecialchars($p['nama_produk']) . "</b>\nJumlah: <b>{$jumlah} unit</b>\nSisa Stok: <b>{$p['stok']} unit</b>";
            } catch (Throwable $e) {
                $q_sisa = mysqli_query($conn, "SELECT stok FROM produk WHERE id_produk = $id_produk");
                $sisa   = mysqli_fetch_assoc($q_sisa);
                $stok_tetap = $sisa ? $sisa['stok'] : 0;

                if (stripos($e->getMessage(), 'Stok tidak mencukupi') !== false) {
                    $teks = "❌ <b>\"Stok tidak mencukupi untuk transaksi keluar!”; stok tetap {$stok_tetap}</b>";
                } else {
                    $teks = "❌ <b>Gagal:</b> " . htmlspecialchars($e->getMessage()) . "; stok tetap {$stok_tetap}";
                }
            }
            kirimTelegram($token, 'sendMessage', [
                'chat_id'      => $chat_id,
                'text'         => $teks,
                'parse_mode'   => 'HTML',
                'reply_markup' => ['inline_keyboard' => [
                    [['text' => '📜 Cek Log Audit (riwayat)', 'callback_data' => 'menu:audit']],
                    [
                        ['text' => '🏠 Menu Utama', 'callback_data' => 'menu:utama'],
                        ['text' => '✅ Selesai', 'callback_data' => 'menu:selesai']
                    ]
                ]]
            ]);
        } else {
            menuUtama($token, $chat_id);
        }
    }
} catch (Throwable $err) {
    $chat_id = $update['message']['chat']['id'] ?? ($update['callback_query']['message']['chat']['id'] ?? null);
    if ($chat_id) {
        kirimTelegram($token, 'sendMessage', [
            'chat_id' => $chat_id,
            'text'    => "⚠️ Error: " . $err->getMessage()
        ]);
    }
}
