<?php
// Sesuaikan 4 variabel di bawah ini dengan data MySQL Databases di InfinityFree Anda
$host = "sqlXXX.infinityfree.com"; // Ganti dengan MySQL Host Name Anda
$user = "if0_XXXXXXXX";            // Ganti dengan MySQL User Name Anda
$pass = "PasswordHostingAnda";     // Ganti dengan MySQL Password Anda
$db   = "if0_XXXXXXXX_inventaris"; // Ganti dengan MySQL DB Name Anda

$conn = mysqli_connect($host, $user, $pass, $db);

if (!$conn) {
    die("Koneksi database gagal: " . mysqli_connect_error());
}
?>
