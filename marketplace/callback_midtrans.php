<?php
require_once __DIR__ . '/vendor/autoload.php';
include "config/koneksi.php";

// Konfigurasi Midtrans
require_once __DIR__ . '/../config/midtrans.php';

$notif = new \Midtrans\Notification();

$order_id = $notif->order_id;
$status_code = $notif->status_code;
$gross_amount = $notif->gross_amount;
$transaction_status = $notif->transaction_status;
$payment_type = $notif->payment_type;
$signature_key = $notif->signature_key;

// Verifikasi signature
$serverKey = \Midtrans\Config::$serverKey;
$hashed = hash("sha512", $order_id . $status_code . $gross_amount . $serverKey);

if ($hashed !== $signature_key) {
    http_response_code(403);
    echo "Invalid signature";
    exit;
}

if ($transaction_status == 'capture' || $transaction_status == 'settlement') {
    // Cek di tabel marketplace_posts
    $check_marketplace = mysqli_query($conn, "SELECT id FROM marketplace_posts WHERE order_id = '$order_id'");
    // Cek di tabel lost_found
    $check_lostfound = mysqli_query($conn, "SELECT id FROM lost_found WHERE order_id = '$order_id'");
    // Cek di tabel marketplace_boosts
    $check_boosts = mysqli_query($conn, "SELECT id, post_id, user_id, paket, durasi FROM marketplace_boosts WHERE order_id = '$order_id'");
    
    if (mysqli_num_rows($check_marketplace) > 0) {
        // Update marketplace_posts
        $query = "UPDATE marketplace_posts SET 
                  is_paid = '1', 
                  status = 'approved',
                  payment_type = '$payment_type',
                  payment_date = NOW()
                  WHERE order_id = '$order_id'";
        mysqli_query($conn, $query);
        
    } elseif (mysqli_num_rows($check_lostfound) > 0) {
        // Update lost_found
        $query = "UPDATE lost_found SET 
                  is_paid = '1', 
                  status = 'approved',
                  payment_type = '$payment_type',
                  payment_date = NOW()
                  WHERE order_id = '$order_id'";
        mysqli_query($conn, $query);
        
    } elseif (mysqli_num_rows($check_boosts) > 0) {
        // Update marketplace_boosts
        $boost_data = mysqli_fetch_assoc($check_boosts);
        $post_id = $boost_data['post_id'];
        $user_id = $boost_data['user_id'];
        $paket = $boost_data['paket'];
        $durasi = $boost_data['durasi'];
        
        // Update status boost
        $query = "UPDATE marketplace_boosts SET 
                  payment_status = 'success',
                  status = 'aktif',
                  payment_type = '$payment_type',
                  payment_date = NOW()
                  WHERE order_id = '$order_id'";
        mysqli_query($conn, $query);
        
        // Update marketplace_posts is_premium = 1
        mysqli_query($conn, "UPDATE marketplace_posts SET is_premium = '1' WHERE id = '$post_id'");
        
    } else {
        http_response_code(404);
        echo "Order not found";
        exit;
    }
    
    http_response_code(200);
    echo "OK";
    
} elseif ($transaction_status == 'pending') {
    http_response_code(200);
    echo "Pending";
    
} elseif ($transaction_status == 'deny' || $transaction_status == 'expire' || $transaction_status == 'cancel') {
    // Update status failed di semua tabel
    mysqli_query($conn, "UPDATE marketplace_posts SET status = 'failed' WHERE order_id = '$order_id'");
    mysqli_query($conn, "UPDATE lost_found SET status = 'failed' WHERE order_id = '$order_id'");
    mysqli_query($conn, "UPDATE marketplace_boosts SET payment_status = 'failed', status = 'failed' WHERE order_id = '$order_id'");
    http_response_code(200);
    echo "Failed";
    
} else {
    http_response_code(200);
    echo "Unknown status: " . $transaction_status;
}
?>