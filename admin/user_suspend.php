<?php
session_start();
include "../config/koneksi.php";

// Cek login
if (!isset($_SESSION['id'])) {
    header("Location: ../loginn.php");
    exit();
}

// Cek role admin
if ($_SESSION['role'] != 'admin') {
    header("Location: ../index.php");
    exit();
}

// Ambil ID dari URL
$id = isset($_GET['id']) ? $_GET['id'] : 0;

// Validasi ID
if ($id <= 0) {
    header("Location: users.php?error=invalid_id");
    exit();
}

// Cek apakah user ada dan bukan admin
$check_query = mysqli_query($conn, "SELECT * FROM users WHERE id = '$id' AND role != 'admin'");
if (mysqli_num_rows($check_query) == 0) {
    header("Location: users.php?error=user_not_found");
    exit();
}

// Update status menjadi suspended
$update_query = mysqli_query($conn, "
    UPDATE users 
    SET status = 'suspended' 
    WHERE id = '$id' AND role != 'admin'
");

if ($update_query) {
    // Redirect dengan pesan sukses
    header("Location: users.php?success=user_suspended");
} else {
    // Redirect dengan pesan error
    header("Location: users.php?error=suspend_failed");
}
exit();
?>