<?php // Membuka tag skrip PHP
ini_set('display_errors', 0); // Menyembunyikan pesan error PHP agar tidak merusak respons webhook Telegram
error_reporting(E_ALL); // Tetap mencatat semua jenis error di log server internal
http_response_code(200); // Langsung mengirim status HTTP 200 OK agar server Telegram tidak menganggap webhook gagal/timeout

$link_spreadsheet = 'https://docs.google.com/spreadsheets/d/1PlPkI4RADNllrZTBorkCqRY_QON3iHEPfgTe7WnXLqc/edit?gid=190530728#gid=190530728'; // Menyimpan URL Google Spreadsheet laporan inventaris

$koneksi_file = __DIR__ . '/koneksi.php'; // Menentukan lokasi absolut file koneksi database
if (!file_exists($koneksi_file)) { // Mengecek apakah file koneksi.php tersedia
    exit; // Menghentikan eksekusi skrip jika file koneksi tidak ditemukan
} // Menutup blok pengecekan file
require_once $koneksi_file; // Memuat dan menjalankan file koneksi.php satu kali

$token  = getenv('TELEGRAM_BOT_TOKEN'); // Mengambil token Bot Telegram dari environment variable server
$raw    = file_get_contents('php://input'); // Membaca data mentah (JSON) yang dikirim oleh server Telegram melalui POST
$update = json_decode($raw, true); // Mengubah data JSON mentah menjadi array asosiatif PHP

if (!$token || !$update) { // Mengecek apakah token kosong atau data update dari Telegram tidak valid
    exit; // Menghentikan skrip jika salah satu syarat tidak terpenuhi
} // Menutup blok validasi awal

function kirimTelegram($token, $method, $data) { // Mendefinisikan fungsi pembantu untuk mengirim request ke API Telegram
    $url  = "https://api.telegram.org/bot{$token}/{$method}"; // Menyusun URL endpoint API Telegram sesuai metode yang dipanggil
    $opts = [ // Membuat array opsi konfigurasi HTTP stream context
        'http' => [ // Konfigurasi khusus protokol HTTP
            'header'        => "Content-Type: application/json\r\n", // Menetapkan header bahwa data yang dikirim berformat JSON
            'method'        => 'POST', // Menggunakan metode HTTP POST
            'content'       => json_encode($data), // Mengubah array payload menjadi string JSON
            'timeout'       => 8, // Menetapkan batas waktu tunggu koneksi maksimal 8 detik
            'ignore_errors' => true // Tetap mengambil isi respons meskipun server Telegram mengembalikan kode error HTTP
        ] // Menutup array konfigurasi 'http'
    ]; // Menutup array $opts
    return @file_get_contents($url, false, stream_context_create($opts)); // Mengirim request ke Telegram dan mengembalikan responsnya (tanda @ menekan warning jika gagal)
} // Menutup fungsi kirimTelegram

function menuUtama($token, $chat_id, $link_spreadsheet, $message_id = null) { // Fungsi untuk menampilkan atau memperbarui tampilan menu utama bot
    $teks = "<b>🤖 Sistem Inventaris Gudang (Full Telegram)</b>\nPilih aksi melalui tombol di bawah:"; // Menyusun teks header menu utama berformat HTML
    $kb = [ // Membuat struktur keyboard inline (tombol di dalam pesan)
        'inline_keyboard' => [ // Array utama berisi baris-baris tombol
            [ // Baris tombol ke-1
                ['text' => '➕ Barang Masuk', 'callback_data' => 'aksi:masuk'], // Tombol aksi barang masuk dengan data callback 'aksi:masuk'
                ['text' => '➖ Barang Keluar', 'callback_data' => 'aksi:keluar'] // Tombol aksi barang keluar dengan data callback 'aksi:keluar'
            ], // Menutup baris ke-1
            [ // Baris tombol ke-2
                ['text' => '📦 Cek Stok', 'callback_data' => 'menu:stok'], // Tombol cek stok dengan data callback 'menu:stok'
                ['text' => '🕒 Riwayat', 'callback_data' => 'menu:riwayat'] // Tombol riwayat transaksi dengan data callback 'menu:riwayat'
            ], // Menutup baris ke-2
            [ // Baris tombol ke-3
                ['text' => '🆕 Produk Baru', 'callback_data' => 'menu:tambah_produk'], // Tombol panduan tambah produk baru
                ['text' => '📊 Buka Spreadsheet', 'url' => $link_spreadsheet] // Tombol tautan eksternal langsung menuju Google Spreadsheet
            ], // Menutup baris ke-3
            [ // Baris tombol ke-4
                ['text' => '✅ Selesai / Tutup Menu', 'callback_data' => 'menu:selesai'] // Tombol untuk menutup/mengakhiri sesi menu
            ] // Menutup baris ke-4
        ] // Menutup array inline_keyboard
    ]; // Menutup variabel $kb
    $payload = [ // Menyiapkan data utama yang akan dikirim ke API Telegram
        'chat_id'      => $chat_id, // ID obrolan tujuan
        'text'         => $teks, // Isi teks pesan
        'parse_mode'   => 'HTML', // Mengaktifkan format HTML untuk teks pesan
        'reply_markup' => $kb // Melampirkan tombol inline keyboard ke pesan
    ]; // Menutup array $payload
    if ($message_id) { // Mengecek apakah parameter $message_id diisi (artinya mengedit pesan lama)
        $payload['message_id'] = $message_id; // Menambahkan ID pesan yang akan diedit ke dalam payload
        kirimTelegram($token, 'editMessageText', $payload); // Memanggil API editMessageText untuk mengubah pesan yang sudah ada
    } else { // Jika tidak ada $message_id (artinya mengirim pesan baru)
        kirimTelegram($token, 'sendMessage', $payload); // Memanggil API sendMessage untuk mengirim pesan menu baru
    } // Menutup percabangan if-else
} // Menutup fungsi menuUtama

try { // Memulai blok try untuk menangkap error tak terduga selama proses berjalan
    if (isset($update['callback_query'])) { // Mengecek apakah interaksi user berupa klik tombol inline (callback query)
        $cb         = $update['callback_query']; // Menyimpan objek callback_query ke variabel $cb
        $chat_id    = $cb['message']['chat']['id']; // Mengambil ID obrolan tempat tombol diklik
        $message_id = $cb['message']['message_id']; // Mengambil ID pesan yang memuat tombol tersebut
        $data       = $cb['data']; // Mengambil string payload callback_data dari tombol yang ditekan

        kirimTelegram($token, 'answerCallbackQuery', ['callback_query_id' => $cb['id']]); // Memberi tahu Telegram bahwa klik tombol sudah diterima (menghilangkan ikon loading di tombol)
        $parts = explode(':', $data); // Memecah string $data berdasarkan tanda titik dua (:) menjadi array

        if ($data === 'menu:utama') { // Jika user menekan tombol kembali ke menu utama
            menuUtama($token, $chat_id, $link_spreadsheet, $message_id); // Menampilkan ulang menu utama dengan mengedit pesan saat ini

        } elseif ($data === 'menu:selesai') { // Jika user menekan tombol selesai / tutup menu
            $waktu = date('d M Y, H:i'); // Mengambil waktu server saat ini dengan format tanggal dan jam
            $teks  = "✅ <b>Sesi Inventaris Selesai</b>\n\nTerima kasih telah menggunakan Bot Inventaris.\n<i>Ditutup pada {$waktu}.</i>"; // Menyusun pesan penutup sesi
            kirimTelegram($token, 'editMessageText', [ // Mengedit pesan saat ini menjadi pesan penutup
                'chat_id'      => $chat_id, // ID obrolan tujuan
                'message_id'   => $message_id, // ID pesan yang diedit
                'text'         => $teks, // Teks penutup
                'parse_mode'   => 'HTML', // Format HTML
                'reply_markup' => ['inline_keyboard' => [ // Menampilkan tombol opsi lanjutan setelah ditutup
                    [['text' => '📊 Buka Laporan Spreadsheet', 'url' => $link_spreadsheet]], // Tombol link spreadsheet
                    [['text' => '🔄 Buka Menu Lagi', 'callback_data' => 'menu:utama']] // Tombol untuk membuka kembali menu utama
                ]] // Menutup struktur tombol
            ]); // Mengirim permintaan edit pesan

        } elseif ($data === 'menu:tambah_produk') { // Jika user memilih menu tambah produk baru
            $teks = "<b>🆕 Tambah Produk Baru</b>\n\n" // Menyusun judul panduan tambah produk
                  . "Ketik perintah dengan format:\n" // Menyambung instruksi pengetikan
                  . "<code>/produk [nama_produk] | [stok_awal]</code>\n\n" // Menampilkan format perintah dalam tag code
                  . "Contoh:\n<code>/produk Kabel LAN 10m | 25</code>"; // Memberikan contoh penggunaan perintah
            kirimTelegram($token, 'editMessageText', [ // Mengedit pesan menjadi tampilan panduan tambah produk
                'chat_id'      => $chat_id, // ID obrolan tujuan
                'message_id'   => $message_id, // ID pesan yang diedit
                'text'         => $teks, // Teks panduan
                'parse_mode'   => 'HTML', // Format HTML
                'reply_markup' => ['inline_keyboard' => [[['text' => '⬅️ Kembali ke Menu', 'callback_data' => 'menu:utama']]]] // Tombol kembali ke menu utama
            ]); // Mengirim permintaan edit pesan

        } elseif ($data === 'menu:stok') { // Jika user memilih menu cek stok
            $res  = mysqli_query($conn, "SELECT id_produk, nama_produk, stok FROM produk ORDER BY id_produk ASC"); // Mengambil semua data produk dari database diurutkan berdasarkan ID
            $teks = "<b>📦 Daftar Stok Saat Ini:</b>\n\n"; // Judul daftar stok
            if ($res && mysqli_num_rows($res) > 0) { // Mengecek apakah query berhasil dan terdapat minimal 1 data produk
                while ($r = mysqli_fetch_assoc($res)) { // Melakukan perulangan untuk setiap baris data produk
                    $teks .= "• <code>[ID:{$r['id_produk']}]</code> <b>" . htmlspecialchars($r['nama_produk']) . "</b> — <code>{$r['stok']} unit</code>\n"; // Menambahkan baris info ID, nama produk (diamankan dengan htmlspecialchars), dan jumlah stok
                } // Menutup perulangan while
            } else { // Jika tabel produk masih kosong
                $teks .= "Belum ada data produk."; // Menambahkan keterangan bahwa data kosong
            } // Menutup percabangan cek data
            kirimTelegram($token, 'editMessageText', [ // Mengedit pesan untuk menampilkan daftar stok
                'chat_id'      => $chat_id, // ID obrolan tujuan
                'message_id'   => $message_id, // ID pesan yang diedit
                'text'         => $teks, // Teks daftar stok
                'parse_mode'   => 'HTML', // Format HTML
                'reply_markup' => ['inline_keyboard' => [ // Tombol navigasi di bawah daftar stok
                    [['text' => '📊 Lihat di Spreadsheet', 'url' => $link_spreadsheet]], // Tombol link ke Google Sheets
                    [ // Baris tombol navigasi bawah
                        ['text' => '⬅️ Menu Utama', 'callback_data' => 'menu:utama'], // Tombol kembali ke menu utama
                        ['text' => '✅ Selesai', 'callback_data' => 'menu:selesai'] // Tombol tutup menu
                    ] // Menutup baris navigasi bawah
                ]] // Menutup inline_keyboard
            ]); // Mengirim permintaan edit pesan

        } elseif ($data === 'menu:riwayat') { // Jika user memilih menu riwayat transaksi
            $q = "SELECT * FROM ( // Query gabungan untuk mengambil riwayat barang masuk dan keluar
                    SELECT bm.tanggal, p.nama_produk, 'Masuk' AS jenis, bm.jumlah FROM barang_masuk bm JOIN produk p ON bm.id_produk = p.id_produk // Mengambil data barang masuk beserta nama produknya
                    UNION ALL // Menggabungkan hasil query barang masuk dengan barang keluar
                    SELECT bk.tanggal, p.nama_produk, 'Keluar' AS jenis, bk.jumlah FROM barang_keluar bk JOIN produk p ON bk.id_produk = p.id_produk // Mengambil data barang keluar beserta nama produknya
                  ) AS r ORDER BY tanggal DESC LIMIT 10"; // Mengurutkan gabungan data dari yang terbaru dan membatasi 10 baris
            $res  = mysqli_query($conn, $q); // Menjalankan query riwayat ke database
            $teks = "<b>🕒 10 Riwayat Terakhir:</b>\n\n"; // Judul daftar riwayat
            if ($res && mysqli_num_rows($res) > 0) { // Mengecek apakah ada data riwayat transaksi
                while ($r = mysqli_fetch_assoc($res)) { // Melakukan perulangan untuk setiap baris riwayat
                    $ikon  = ($r['jenis'] == 'Masuk') ? "📥 +" : "📤 -"; // Menentukan ikon dan tanda tambah/kurang berdasarkan jenis transaksi
                    $waktu = date('d/m H:i', strtotime($r['tanggal'])); // Memformat stempel waktu transaksi menjadi tanggal/bulan jam:menit
                    $teks .= "• <code>{$waktu}</code> | {$ikon}<b>{$r['jumlah']}</b> {$r['nama_produk']}\n"; // Menyusun satu baris rincian riwayat transaksi
                } // Menutup perulangan while
            } else { // Jika belum ada transaksi sama sekali
                $teks .= "Belum ada riwayat transaksi."; // Menambahkan pesan bahwa riwayat masih kosong
            } // Menutup percabangan cek riwayat
            kirimTelegram($token, 'editMessageText', [ // Mengedit pesan untuk menampilkan daftar riwayat
                'chat_id'      => $chat_id, // ID obrolan tujuan
                'message_id'   => $message_id, // ID pesan yang diedit
                'text'         => $teks, // Teks daftar riwayat
                'parse_mode'   => 'HTML', // Format HTML
                'reply_markup' => ['inline_keyboard' => [ // Tombol navigasi di bawah daftar riwayat
                    [['text' => '📊 Lihat Riwayat Lengkap (Sheets)', 'url' => $link_spreadsheet]], // Tombol menuju spreadsheet
                    [ // Baris tombol bawah
                        ['text' => '⬅️ Menu Utama', 'callback_data' => 'menu:utama'], // Tombol kembali ke menu utama
                        ['text' => '✅ Selesai', 'callback_data' => 'menu:selesai'] // Tombol selesai
                    ] // Menutup baris tombol bawah
                ]] // Menutup inline_keyboard
            ]); // Mengirim permintaan edit pesan

        } elseif ($parts[0] === 'aksi') { // Jika user menekan tombol 'aksi:masuk' atau 'aksi:keluar'
            $aksi  = $parts[1]; // Mengambil jenis aksi ('masuk' atau 'keluar')
            $label = ($aksi === 'masuk') ? "➕ BARANG MASUK" : "➖ BARANG KELUAR"; // Menentukan judul header sesuai aksi
            $res   = mysqli_query($conn, "SELECT id_produk, nama_produk, stok FROM produk ORDER BY nama_produk ASC"); // Mengambil daftar produk diurutkan berdasarkan abjad nama
            $btns  = []; // Menyiapkan array kosong untuk menampung tombol daftar produk
            while ($p = mysqli_fetch_assoc($res)) { // Melakukan perulangan untuk setiap produk
                $btns[] = [[ // Menambahkan satu baris tombol untuk setiap produk
                    'text'          => "{$p['nama_produk']} (Stok: {$p['stok']})", // Label tombol berisi nama produk dan sisa stoknya
                    'callback_data' => "pilih:{$aksi}:{$p['id_produk']}" // Data callback memuat aksi dan ID produk yang dipilih
                ]]; // Menutup definisi baris tombol produk
            } // Menutup perulangan daftar produk
            $btns[] = [ // Menambahkan baris tombol navigasi di bagian paling bawah
                ['text' => '⬅️ Menu Utama', 'callback_data' => 'menu:utama'], // Tombol kembali ke menu utama
                ['text' => '✅ Selesai', 'callback_data' => 'menu:selesai'] // Tombol tutup menu
            ]; // Menutup baris tombol navigasi
            kirimTelegram($token, 'editMessageText', [ // Mengedit pesan untuk menampilkan pilihan produk
                'chat_id'      => $chat_id, // ID obrolan tujuan
                'message_id'   => $message_id, // ID pesan yang diedit
                'text'         => "<b>{$label}</b>\nPilih produk:", // Teks instruksi pemilihan produk
                'parse_mode'   => 'HTML', // Format HTML
                'reply_markup' => ['inline_keyboard' => $btns] // Melampirkan tombol-tombol produk
            ]); // Mengirim permintaan edit pesan

        } elseif ($parts[0] === 'pilih') { // Jika user sudah memilih produk (callback 'pilih:aksi:id_produk')
            $aksi      = $parts[1]; // Mengambil jenis aksi ('masuk' atau 'keluar')
            $id_produk = (int)$parts[2]; // Mengambil ID produk dan mengonversinya menjadi integer agar aman
            $q         = mysqli_query($conn, "SELECT nama_produk, stok FROM produk WHERE id_produk = $id_produk"); // Mengambil detail nama dan stok produk terpilih dari database
            $p         = mysqli_fetch_assoc($q); // Mengambil hasil query sebagai array asosiatif
            $label     = ($aksi === 'masuk') ? "➕ Tambah Stok" : "➖ Kurangi Stok"; // Menentukan teks judul sesuai aksi
            $teks      = "<b>{$label}</b>\nProduk: <b>" . htmlspecialchars($p['nama_produk']) . "</b> (Stok: {$p['stok']})\n\nPilih jumlah atau ketik <code>/{$aksi} {$id_produk} [jumlah]</code>:"; // Menyusun pesan konfirmasi produk dan instruksi input jumlah
            $kb        = [ // Membuat keyboard pilihan jumlah cepat dan tombol navigasi
                'inline_keyboard' => [ // Array baris tombol
                    [ // Baris tombol angka cepat
                        ['text' => '1', 'callback_data' => "exec:{$aksi}:{$id_produk}:1"], // Tombol eksekusi jumlah 1
                        ['text' => '5', 'callback_data' => "exec:{$aksi}:{$id_produk}:5"], // Tombol eksekusi jumlah 5
                        ['text' => '10', 'callback_data' => "exec:{$aksi}:{$id_produk}:10"], // Tombol eksekusi jumlah 10
                        ['text' => '20', 'callback_data' => "exec:{$aksi}:{$id_produk}:20"], // Tombol eksekusi jumlah 20
                        ['text' => '50', 'callback_data' => "exec:{$aksi}:{$id_produk}:50"] // Tombol eksekusi jumlah 50
                    ], // Menutup baris angka cepat
                    [ // Baris tombol navigasi kembali
                        ['text' => '⬅️ Ganti Produk', 'callback_data' => "aksi:{$aksi}"], // Tombol kembali ke daftar produk
                        ['text' => '🏠 Menu Utama', 'callback_data' => 'menu:utama'] // Tombol kembali ke menu utama
                    ] // Menutup baris tombol navigasi
                ] // Menutup inline_keyboard
            ]; // Menutup variabel $kb
            kirimTelegram($token, 'editMessageText', [ // Mengedit pesan untuk menampilkan pilihan jumlah
                'chat_id'      => $chat_id, // ID obrolan tujuan
                'message_id'   => $message_id, // ID pesan yang diedit
                'text'         => $teks, // Teks detail produk dan opsi jumlah
                'parse_mode'   => 'HTML', // Format HTML
                'reply_markup' => $kb // Melampirkan keyboard pilihan jumlah
            ]); // Mengirim permintaan edit pesan

        } elseif ($parts[0] === 'exec') { // Jika user menekan tombol eksekusi jumlah (callback 'exec:aksi:id:jumlah')
            $aksi      = $parts[1]; // Mengambil jenis aksi ('masuk' atau 'keluar')
            $id_produk = (int)$parts[2]; // Mengambil ID produk sebagai integer
            $jumlah    = (int)$parts[3]; // Mengambil jumlah unit sebagai integer
            try { // Memulai blok try khusus untuk eksekusi Stored Procedure database
                $sp   = ($aksi === 'masuk') ? "CALL sp_isi_stok(?, ?)" : "CALL sp_kurangi_stok(?, ?)"; // Memilih query Stored Procedure sesuai aksi masuk/keluar
                $stmt = mysqli_prepare($conn, $sp); // Menyiapkan prepared statement SQL
                mysqli_stmt_bind_param($stmt, "ii", $id_produk, $jumlah); // Mengikat parameter integer ($id_produk dan $jumlah) ke statement
                mysqli_stmt_execute($stmt); // Menjalankan Stored Procedure di database
                mysqli_stmt_close($stmt); // Menutup prepared statement
                while (mysqli_more_results($conn) && mysqli_next_result($conn)) {} // Membersihkan sisa hasil result-set dari pemanggilan Stored Procedure agar query berikutnya tidak error

                $q      = mysqli_query($conn, "SELECT nama_produk, stok FROM produk WHERE id_produk = $id_produk"); // Mengambil ulang data produk terbaru setelah stok diperbarui
                $p      = mysqli_fetch_assoc($q); // Menyimpan hasil data produk terbaru
                $status = ($aksi === 'masuk') ? "✅ Stok Ditambahkan" : "✅ Stok Dikurangi"; // Menentukan pesan status berhasil
                $teks   = "<b>{$status}</b>\nProduk: <b>" . htmlspecialchars($p['nama_produk']) . "</b>\nJumlah: <b>{$jumlah} unit</b>\nSisa Stok: <b>{$p['stok']} unit</b>"; // Menyusun laporan hasil transaksi stok
            } catch (Throwable $e) { // Menangkap error jika Stored Procedure gagal (misalnya stok tidak mencukupi)
                $teks = "❌ <b>Gagal:</b> " . htmlspecialchars($e->getMessage()); // Menampilkan pesan error dari database
            } // Menutup blok try-catch eksekusi database
            kirimTelegram($token, 'editMessageText', [ // Mengedit pesan dengan hasil eksekusi transaksi
                'chat_id'      => $chat_id, // ID obrolan tujuan
                'message_id'   => $message_id, // ID pesan yang diedit
                'text'         => $teks, // Teks laporan transaksi
                'parse_mode'   => 'HTML', // Format HTML
                'reply_markup' => ['inline_keyboard' => [ // Tombol navigasi setelah transaksi selesai
                    [['text' => '📊 Cek Hasil di Spreadsheet', 'url' => $link_spreadsheet]], // Tombol menuju spreadsheet
                    [ // Baris tombol navigasi bawah
                        ['text' => '🏠 Menu Utama', 'callback_data' => 'menu:utama'], // Tombol kembali ke menu utama
                        ['text' => '✅ Selesai', 'callback_data' => 'menu:selesai'] // Tombol tutup menu
                    ] // Menutup baris bawah
                ]] // Menutup inline_keyboard
            ]); // Mengirim permintaan edit pesan
        } // Menutup rangkaian percabangan callback_data
        exit; // Menghentikan eksekusi skrip karena callback query sudah selesai ditangani
    } // Menutup blok pengecekan callback_query

    if (isset($update['message']['text'])) { // Mengecek apakah interaksi user berupa pesan teks biasa / perintah ketik
        $chat_id = $update['message']['chat']['id']; // Mengambil ID obrolan pengirim pesan
        $text    = trim($update['message']['text']); // Mengambil isi teks pesan dan menghapus spasi berlebih di awal/akhir

        if (strtolower($text) === '/sheet' || strtolower($text) === '/spreadsheet') { // Mengecek apakah user mengetik perintah /sheet atau /spreadsheet
            kirimTelegram($token, 'sendMessage', [ // Mengirim pesan baru berisi tautan Google Sheets
                'chat_id'      => $chat_id, // ID obrolan tujuan
                'text'         => "📊 <b>Laporan Inventaris Google Sheets</b>\nKlik tombol di bawah untuk membuka tabel stok dan riwayat mutasi:", // Teks pengantar link spreadsheet
                'parse_mode'   => 'HTML', // Format HTML
                'reply_markup' => ['inline_keyboard' => [ // Tombol inline di bawah pesan
                    [['text' => '📊 Buka Spreadsheet Sekarang', 'url' => $link_spreadsheet]], // Tombol link ke Google Sheets
                    [['text' => '🏠 Menu Utama', 'callback_data' => 'menu:utama']] // Tombol kembali ke menu utama
                ]] // Menutup inline_keyboard
            ]); // Mengirim pesan
            exit; // Menghentikan eksekusi skrip
        } // Menutup blok perintah /sheet

        if (stripos($text, '/produk ') === 0) { // Mengecek apakah teks diawali dengan perintah '/produk ' (tidak peka huruf besar/kecil)
            $isi   = trim(substr($text, 8)); // Mengambil teks setelah kata '/produk ' (8 karakter pertama dipotong)
            $pecah = explode('|', $isi); // Memisahkan nama produk dan stok awal berdasarkan karakter pemisah '|'
            $nama  = trim($pecah[0] ?? ''); // Mengambil bagian pertama sebagai nama produk
            $stok  = isset($pecah[1]) ? (int)trim($pecah[1]) : 0; // Mengambil bagian kedua sebagai angka stok awal (default 0 jika tidak diisi)

            if ($nama !== '') { // Mengecek apakah nama produk tidak kosong
                $stmt = mysqli_prepare($conn, "INSERT INTO produk (nama_produk, stok) VALUES (?, ?)"); // Menyiapkan query INSERT untuk menambahkan produk baru
                mysqli_stmt_bind_param($stmt, "si", $nama, $stok); // Mengikat parameter string ($nama) dan integer ($stok)
                mysqli_stmt_execute($stmt); // Menjalankan query INSERT ke database
                mysqli_stmt_close($stmt); // Menutup prepared statement
                $teks = "✅ <b>Produk Baru Ditambahkan</b>\nNama: <b>" . htmlspecialchars($nama) . "</b>\nStok Awal: <b>{$stok} unit</b>"; // Menyusun pesan konfirmasi produk baru berhasil disimpan
            } else { // Jika nama produk kosong
                $teks = "⚠️ Format salah. Gunakan:\n<code>/produk Nama Barang | 10</code>"; // Menyusun pesan peringatan format salah
            } // Menutup pengecekan nama produk
            kirimTelegram($token, 'sendMessage', [ // Mengirim pesan hasil penambahan produk baru
                'chat_id'      => $chat_id, // ID obrolan tujuan
                'text'         => $teks, // Teks status penambahan produk
                'parse_mode'   => 'HTML', // Format HTML
                'reply_markup' => ['inline_keyboard' => [[['text' => '🏠 Menu Utama', 'callback_data' => 'menu:utama']]]] // Tombol kembali ke menu utama
            ]); // Mengirim pesan
            exit; // Menghentikan eksekusi skrip
        } // Menutup blok perintah /produk

        $parts = explode(' ', $text); // Memecah teks pesan berdasarkan spasi untuk mendeteksi perintah manual
        $cmd   = strtolower($parts[0]); // Mengambil kata pertama dalam huruf kecil sebagai nama perintah

        if (($cmd === '/masuk' || $cmd === '/keluar') && count($parts) === 3) { // Mengecek apakah perintah adalah /masuk atau /keluar dengan tepat 3 bagian (/perintah id jumlah)
            $aksi      = ltrim($cmd, '/'); // Menghapus tanda garis miring '/' di depan perintah sehingga menjadi 'masuk' atau 'keluar'
            $id_produk = (int)$parts[1]; // Mengambil argumen kedua sebagai ID produk (integer)
            $jumlah    = (int)$parts[2]; // Mengambil argumen ketiga sebagai jumlah barang (integer)
            try { // Memulai blok try untuk eksekusi Stored Procedure stok
                $sp   = ($aksi === 'masuk') ? "CALL sp_isi_stok(?, ?)" : "CALL sp_kurangi_stok(?, ?)"; // Memilih Stored Procedure sesuai perintah
                $stmt = mysqli_prepare($conn, $sp); // Menyiapkan prepared statement
                mysqli_stmt_bind_param($stmt, "ii", $id_produk, $jumlah); // Mengikat parameter ID produk dan jumlah
                mysqli_stmt_execute($stmt); // Menjalankan Stored Procedure
                mysqli_stmt_close($stmt); // Menutup statement
                while (mysqli_more_results($conn) && mysqli_next_result($conn)) {} // Membersihkan sisa result-set dari Stored Procedure

                $q      = mysqli_query($conn, "SELECT nama_produk, stok FROM produk WHERE id_produk = $id_produk"); // Mengambil data nama dan stok terbaru produk
                $p      = mysqli_fetch_assoc($q); // Menyimpan hasil query produk
                $status = ($aksi === 'masuk') ? "✅ Stok Ditambahkan" : "✅ Stok Dikurangi"; // Menentukan label status berhasil
                $teks   = "<b>{$status}</b>\nProduk: <b>" . htmlspecialchars($p['nama_produk']) . "</b>\nJumlah: <b>{$jumlah} unit</b>\nSisa Stok: <b>{$p['stok']} unit</b>"; // Menyusun laporan hasil transaksi manual
            } catch (Throwable $e) { // Menangkap error jika proses database gagal
                $teks = "❌ <b>Gagal:</b> " . htmlspecialchars($e->getMessage()); // Menyusun pesan error
            } // Menutup blok try-catch
            kirimTelegram($token, 'sendMessage', [ // Mengirim pesan baru berisi hasil transaksi manual
                'chat_id'      => $chat_id, // ID obrolan tujuan
                'text'         => $teks, // Teks laporan hasil
                'parse_mode'   => 'HTML', // Format HTML
                'reply_markup' => ['inline_keyboard' => [ // Tombol navigasi lanjutan
                    [['text' => '📊 Cek Hasil di Spreadsheet', 'url' => $link_spreadsheet]], // Tombol menuju spreadsheet
                    [ // Baris tombol bawah
                        ['text' => '🏠 Menu Utama', 'callback_data' => 'menu:utama'], // Tombol kembali ke menu utama
                        ['text' => '✅ Selesai', 'callback_data' => 'menu:selesai'] // Tombol tutup menu
                    ] // Menutup baris bawah
                ]] // Menutup inline_keyboard
            ]); // Mengirim pesan
        } else { // Jika pesan teks yang dikirim bukan perintah khusus di atas (misalnya /start atau teks bebas)
            menuUtama($token, $chat_id, $link_spreadsheet); // Menampilkan pesan menu utama baru kepada user
        } // Menutup percabangan perintah teks
    } // Menutup blok pengecekan pesan teks
} catch (Throwable $err) { // Menangkap error fatal apa pun yang terjadi di seluruh blok utama
    $chat_id = $update['message']['chat']['id'] ?? ($update['callback_query']['message']['chat']['id'] ?? null); // Mencari chat_id dari pesan atau callback query yang sedang aktif
    if ($chat_id) { // Jika chat_id berhasil ditemukan
        kirimTelegram($token, 'sendMessage', [ // Mengirim notifikasi error langsung ke chat Telegram user
            'chat_id' => $chat_id, // ID obrolan tujuan
            'text'    => "⚠️ Error: " . $err->getMessage() // Isi pesan error sistem
        ]); // Mengirim pesan error
    } // Menutup pengecekan chat_id
} // Menutup blok catch utama
