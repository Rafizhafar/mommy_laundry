<?php
session_start();
include 'koneksi.php';

$username = $_POST['username'];
$password = $_POST['password'];

// Gunakan prepared statement
$stmt = $conn->prepare("SELECT * FROM users WHERE username=?");
$stmt->bind_param("s", $username);
$stmt->execute();
$result = $stmt->get_result();
$data = $result->fetch_assoc();

if ($data) {
    // Verifikasi password (disarankan gunakan password_hash)
    if ($data['password'] === $password) {
        // Simpan session
        $_SESSION['id_user'] = $data['id_user'];
        $_SESSION['username'] = $data['username'];
        $_SESSION['role'] = $data['role'];

        // Redirect sesuai role
        if ($data['role'] == 'admin') {
            header("Location: admin/dashboard_admin.php");
        } elseif ($data['role'] == 'kasir') {
            header("Location: kasir/dashboard_kasir.php");
        }
        exit;
    } else {
        $_SESSION['error'] = "Password yang Anda masukkan salah!";
        header("Location: index.php");
        exit;
    }
} else {
    $_SESSION['error'] = "Username tidak ditemukan!";
    header("Location: index.php");
    exit;
}
?>
