<?php // Membuka tag skrip PHP
// Halaman web dinonaktifkan — seluruh sistem inventaris beroperasi 100% melalui Telegram Bot // Komentar informasi bahwa antarmuka web tidak dipakai
header('Content-Type: text/html; charset=utf-8'); // Mengatur header HTTP agar browser merender halaman sebagai HTML dengan encoding UTF-8
?> // Menutup tag skrip PHP
<!DOCTYPE html> <!-- Mendeklarasikan tipe dokumen sebagai HTML5 -->
<html lang="id"> <!-- Membuka elemen root HTML dengan bahasa utama Indonesia -->
<head> <!-- Membuka bagian kepala dokumen (metadata dan styling) -->
    <meta charset="UTF-8"> <!-- Menetapkan pengodean karakter halaman ke UTF-8 -->
    <meta name="viewport" content="width=device-width, initial-scale=1.0"> <!-- Mengatur skala tampilan agar responsif di layar perangkat mobile maupun desktop -->
    <title>Sistem Inventaris Bot</title> <!-- Menentukan judul halaman yang tampil pada tab browser -->
    <style> <!-- Membuka blok CSS internal untuk mengatur gaya tampilan halaman -->
        body { font-family: sans-serif; display: flex; justify-content: center; align-items: center; height: 100vh; margin: 0; background: #0f172a; color: #f8fafc; text-align: center; } /* Mengatur tata letak body ke tengah layar secara vertikal & horizontal dengan tema gelap */
        .box { padding: 30px; border-radius: 12px; background: #1e293b; box-shadow: 0 4px 20px rgba(0,0,0,0.3); max-width: 400px; } /* Mengatur gaya kotak kartu informasi di tengah halaman */
        a { display: inline-block; margin-top: 15px; padding: 12px 24px; background: #0088cc; color: #fff; text-decoration: none; border-radius: 8px; font-weight: bold; } /* Mengatur gaya tombol tautan berwarna biru khas Telegram */
    </style> <!-- Menutup blok CSS -->
</head> <!-- Menutup bagian head -->
<body> <!-- Membuka bagian badan dokumen yang tampil di layar -->
    <div class="box"> <!-- Membuat wadah kotak utama di tengah layar -->
        <h2>🤖 Sistem Inventaris Gudang</h2> <!-- Menampilkan judul utama sistem -->
        <p>Antarmuka web telah dinonaktifkan. Seluruh pencatatan stok kini beroperasi penuh melalui Bot Telegram.</p> <!-- Menampilkan paragraf informasi pengalihan ke Telegram -->
        <a href="https://t.me/inventaris_gudang_saya_bot" target="_blank">Buka Bot di Telegram</a> <!-- Menampilkan tombol tautan untuk membuka bot Telegram di tab baru -->
    </div> <!-- Menutup wadah kotak utama -->
</body> <!-- Menutup bagian body -->
</html> <!-- Menutup dokumen HTML -->
