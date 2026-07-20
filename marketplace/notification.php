<?php
require_once __DIR__ . '/vendor/autoload.php';
include "config/koneksi.php";

// ========================================== //
// KONFIGURASI MIDTRANS
// ========================================== //
require_once __DIR__ . '/../config/midtrans.php';

// ========================================== //
// AMBIL NOTIFIKASI DARI MIDTRANS
// ========================================== //
$notif = new \Midtrans\Notification();

$order_id = $notif->order_id;
$status_code = $notif->status_code;
$gross_amount = $notif->gross_amount;
$transaction_status = $notif->transaction_status;
$payment_type = $notif->payment_type;
$signature_key = $notif->signature_key;

// ========================================== //
// VERIFIKASI SIGNATURE
// ========================================== //
$serverKey = \Midtrans\Config::$serverKey;
$hashed = hash("sha512", $order_id . $status_code . $gross_amount . $serverKey);

if ($hashed !== $signature_key) {
    http_response_code(403);
    echo "Invalid signature";
    exit;
}

// ========================================== //
// LOG UNTUK DEBUG
// ========================================== //
$log = date('Y-m-d H:i:s') . " - Order: $order_id - Status: $transaction_status - Payment: $payment_type\n";
file_put_contents(__DIR__ . '/midtrans_log.txt', $log, FILE_APPEND);

// ========================================== //
// PROSES BERDASARKAN STATUS TRANSAKSI
// ========================================== //

// Cek apakah order_id ada di tabel marketplace_boosts
$check_boost = mysqli_query($conn, "SELECT id, post_id, user_id FROM marketplace_boosts WHERE order_id = '$order_id'");
$boost_data = mysqli_fetch_assoc($check_boost);

// Cek apakah order_id ada di tabel marketplace_posts (untuk keperluan lain)
$check_marketplace = mysqli_query($conn, "SELECT id FROM marketplace_posts WHERE order_id = '$order_id'");
$check_lostfound = mysqli_query($conn, "SELECT id FROM lost_found WHERE order_id = '$order_id'");

if ($transaction_status == 'capture' || $transaction_status == 'settlement') {
    // ========================================== //
    // STATUS: PEMBAYARAN BERHASIL
    // ========================================== //
    
    if (mysqli_num_rows($check_boost) > 0) {
        // Update marketplace_boosts menjadi aktif
        $query = "UPDATE marketplace_boosts SET 
                  status = 'aktif'
                  WHERE order_id = '$order_id'";
        
        if (mysqli_query($conn, $query)) {
            // Update marketplace_posts is_premium
            $post_id = $boost_data['post_id'];
            mysqli_query($conn, "UPDATE marketplace_posts SET is_premium = '1' WHERE id = '$post_id'");
            
            // Log success
            file_put_contents(__DIR__ . '/midtrans_log.txt', "SUCCESS: Boost activated for post_id: $post_id\n", FILE_APPEND);
            
            http_response_code(200);
            echo "OK - Boost activated";
        } else {
            file_put_contents(__DIR__ . '/midtrans_log.txt', "ERROR: Failed to update boost: " . mysqli_error($conn) . "\n", FILE_APPEND);
            http_response_code(500);
            echo "Database error";
        }
        
    } elseif (mysqli_num_rows($check_marketplace) > 0) {
        // Update marketplace_posts (untuk keperluan lain)
        $query = "UPDATE marketplace_posts SET 
                  is_paid = '1', 
                  status = 'approved',
                  payment_type = '$payment_type',
                  payment_date = NOW()
                  WHERE order_id = '$order_id'";
        
        if (mysqli_query($conn, $query)) {
            http_response_code(200);
            echo "OK";
        } else {
            http_response_code(500);
            echo "Database error";
        }
        
    } elseif (mysqli_num_rows($check_lostfound) > 0) {
        // Update lost_found
        $query = "UPDATE lost_found SET 
                  is_paid = '1', 
                  status = 'approved',
                  payment_type = '$payment_type',
                  payment_date = NOW()
                  WHERE order_id = '$order_id'";
        
        if (mysqli_query($conn, $query)) {
            http_response_code(200);
            echo "OK";
        } else {
            http_response_code(500);
            echo "Database error";
        }
        
    } else {
        file_put_contents(__DIR__ . '/midtrans_log.txt', "ERROR: Order not found: $order_id\n", FILE_APPEND);
        http_response_code(404);
        echo "Order not found";
    }
    
} elseif ($transaction_status == 'pending') {
    // ========================================== //
    // STATUS: PEMBAYARAN PENDING
    // ========================================== //
    
    if (mysqli_num_rows($check_boost) > 0) {
        // Biarkan status pending
        file_put_contents(__DIR__ . '/midtrans_log.txt', "PENDING: Order $order_id waiting for payment\n", FILE_APPEND);
    }
    
    http_response_code(200);
    echo "Pending";
    
} elseif ($transaction_status == 'deny' || $transaction_status == 'expire' || $transaction_status == 'cancel') {
    // ========================================== //
    // STATUS: PEMBAYARAN GAGAL
    // ========================================== //
    
    if (mysqli_num_rows($check_boost) > 0) {
        // Update status menjadi dibatalkan/expired
        mysqli_query($conn, "UPDATE marketplace_boosts SET status = 'dibatalkan' WHERE order_id = '$order_id'");
        file_put_contents(__DIR__ . '/midtrans_log.txt', "FAILED: Order $order_id status: $transaction_status\n", FILE_APPEND);
    }
    
    if (mysqli_num_rows($check_marketplace) > 0) {
        mysqli_query($conn, "UPDATE marketplace_posts SET status = 'failed' WHERE order_id = '$order_id'");
    }
    
    if (mysqli_num_rows($check_lostfound) > 0) {
        mysqli_query($conn, "UPDATE lost_found SET status = 'failed' WHERE order_id = '$order_id'");
    }
    
    http_response_code(200);
    echo "Failed";
    
} else {
    // ========================================== //
    // STATUS: UNKNOWN
    // ========================================== //
    file_put_contents(__DIR__ . '/midtrans_log.txt', "UNKNOWN: Order $order_id status: $transaction_status\n", FILE_APPEND);
    http_response_code(200);
    echo "Unknown status: " . $transaction_status;
}
?>