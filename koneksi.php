<?php // Membuka tag skrip PHP
$host = getenv('MYSQLHOST'); // Mengambil alamat host server MySQL dari environment variable
$user = getenv('MYSQLUSER'); // Mengambil username database MySQL dari environment variable
$pass = getenv('MYSQLPASSWORD'); // Mengambil password database MySQL dari environment variable
$db   = getenv('MYSQL_DATABASE'); // Mengambil nama database MySQL dari environment variable
$port = (int) getenv('MYSQLPORT'); // Mengambil nomor port MySQL dan mengonversinya menjadi integer

$conn = mysqli_connect($host, $user, $pass, $db, $port); // Membuka koneksi ke server database MySQL menggunakan ekstensi mysqli

if (!$conn) { // Mengecek apakah koneksi ke database gagal
    die("Koneksi database gagal: " . mysqli_connect_error()); // Menghentikan eksekusi program dan menampilkan alasan kegagalan koneksi
} // Menutup blok pengecekan koneksi
?> // Menutup tag skrip PHP
