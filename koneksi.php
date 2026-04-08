<?php
$host = "sql100.infinityfree.com";
$user = "if0_41571279";
$pass = "rafizhaf123";
$db   = "if0_41571279_mommylaundry";

$conn = mysqli_connect($host, $user, $pass, $db);

if (!$conn) {
    die("Koneksi gagal: " . mysqli_connect_error());
}
?>