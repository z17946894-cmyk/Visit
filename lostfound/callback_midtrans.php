<?php
require_once __DIR__ . '/../config/midtrans.php';
include "../config/koneksi.php";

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

// Update status pembayaran
if ($transaction_status == 'capture' || $transaction_status == 'settlement') {
    // Cek apakah order_id ada di tabel marketplace_posts atau lost_found
    $check_marketplace = mysqli_query($conn, "SELECT id FROM marketplace_posts WHERE order_id = '$order_id'");
    $check_lostfound = mysqli_query($conn, "SELECT id FROM lost_found WHERE order_id = '$order_id'");
    
    if (mysqli_num_rows($check_marketplace) > 0) {
        // Update marketplace_posts
        $query = "UPDATE marketplace_posts SET 
                  is_paid = '1', 
                  status = 'approved',
                  payment_type = '$payment_type',
                  payment_date = NOW()
                  WHERE order_id = '$order_id'";
    } elseif (mysqli_num_rows($check_lostfound) > 0) {
        // Update lost_found
        $query = "UPDATE lost_found SET 
                  is_paid = '1', 
                  status = 'approved',
                  payment_type = '$payment_type',
                  payment_date = NOW()
                  WHERE order_id = '$order_id'";
    } else {
        http_response_code(404);
        echo "Order not found";
        exit;
    }
    
    if (mysqli_query($conn, $query)) {
        http_response_code(200);
        echo "OK";
    } else {
        http_response_code(500);
        echo "Database error: " . mysqli_error($conn);
    }
} elseif ($transaction_status == 'pending') {
    http_response_code(200);
    echo "Pending";
} elseif ($transaction_status == 'deny' || $transaction_status == 'expire' || $transaction_status == 'cancel') {
    // Update status menjadi failed di kedua tabel
    mysqli_query($conn, "UPDATE marketplace_posts SET status = 'failed' WHERE order_id = '$order_id'");
    mysqli_query($conn, "UPDATE lost_found SET status = 'failed' WHERE order_id = '$order_id'");
    http_response_code(200);
    echo "Failed";
} else {
    http_response_code(200);
    echo "Unknown status: " . $transaction_status;
}
?>