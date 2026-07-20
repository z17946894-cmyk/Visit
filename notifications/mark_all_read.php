<?php
session_start();
include "../config/koneksi.php";

// ============================================ //
// CEK LOGIN
// ============================================ //
if(!isset($_SESSION['id'])) {
    header("Location: ../loginn.php");
    exit();
}

$user_id = $_SESSION['id'];

// ============================================ //
// TANDAI SEMUA NOTIFIKASI SEBAGAI DIBACA
// ============================================ //
$query = "UPDATE notifications SET is_read = 1 WHERE user_id = '$user_id' AND is_read = 0";
$result = mysqli_query($conn, $query);

// ============================================ //
// REDIRECT KEMBALI KE HALAMAN NOTIFIKASI
// ============================================ //
if($result) {
    // Hitung berapa yang berhasil diupdate
    $affected_rows = mysqli_affected_rows($conn);
    
    // Set pesan sukses di session (opsional)
    $_SESSION['success_message'] = "Semua notifikasi berhasil ditandai sebagai dibaca. ($affected_rows notifikasi)";
} else {
    $_SESSION['error_message'] = "Gagal menandai notifikasi. Silakan coba lagi.";
}

// Redirect kembali ke halaman notifikasi
header("Location: /notifications/index.php");
exit();
?>