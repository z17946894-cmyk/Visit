<?php
session_start();
include "../config/koneksi.php";

// ========================================== //
// CEK LOGIN
// ========================================== //
if (!isset($_SESSION['id'])) {
    header("Location: ../loginn.php");
    exit;
}

$order_id = $_GET['order_id'] ?? '';

if (empty($order_id)) {
    header("Location: premium.php");
    exit;
}

// ========================================== //
// UPDATE STATUS BOOST MENJADI AKTIF
// ========================================== //
$update_boost = mysqli_query($conn, "
    UPDATE marketplace_boosts 
    SET status = 'aktif' 
    WHERE order_id = '$order_id' AND user_id = '{$_SESSION['id']}'
");

if ($update_boost) {
    // Ambil post_id dari boost
    $boost_query = mysqli_query($conn, "
        SELECT post_id FROM marketplace_boosts 
        WHERE order_id = '$order_id'
    ");
    $boost = mysqli_fetch_assoc($boost_query);
    
    if ($boost) {
        // Update marketplace_posts is_premium
        mysqli_query($conn, "
            UPDATE marketplace_posts 
            SET is_premium = '1' 
            WHERE id = '{$boost['post_id']}'
        ");
    }
    
    // Hapus session
    unset($_SESSION['snap_token']);
    unset($_SESSION['order_id']);
    unset($_SESSION['boost_id']);
    
    // Redirect ke my_boosts.php dengan pesan sukses
    header("Location: my_boosts.php?status=success");
    exit;
} else {
    header("Location: premium.php?status=error");
    exit;
}
?>