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

$user_id = $_SESSION['id'];

// ========================================== //
// CEK DATA BOOST DARI SESSION
// ========================================== //
if (!isset($_SESSION['pending_boost'])) {
    header("Location: premium.php");
    exit;
}

$boost_data = $_SESSION['pending_boost'];
$post_id = $boost_data['post_id'];
$paket = $boost_data['paket'];
$harga = $boost_data['harga'];
$durasi = $boost_data['durasi'];
$paket_name = $boost_data['paket_name'];

// ========================================== //
// CEK APAKAH SUDAH ADA BOOST AKTIF
// ========================================== //
$check = mysqli_query($conn, "
    SELECT * FROM marketplace_boosts 
    WHERE post_id = '$post_id' AND user_id = '$user_id' AND status = 'aktif'
");

if (mysqli_num_rows($check) > 0) {
    unset($_SESSION['pending_boost']);
    echo "<script>
        alert('Iklan ini sudah memiliki paket premium aktif!');
        window.location='my_boosts.php';
    </script>";
    exit;
}

// ========================================== //
// KONFIGURASI MIDTRANS
// ========================================== //
require_once __DIR__ . '/../config/midtrans.php';

// ========================================== //
// AMBIL DATA USER
// ========================================== //
$user_query = mysqli_query($conn, "
    SELECT nama_lengkap, email, no_hp 
    FROM users 
    WHERE id = '$user_id'
");
$user_data = mysqli_fetch_assoc($user_query);

$customer_name = $user_data['nama_lengkap'] ?? $_SESSION['nama_lengkap'] ?? 'Customer';
$customer_email = $user_data['email'] ?? $_SESSION['email'] ?? 'customer@email.com';
$customer_phone = $user_data['no_hp'] ?? '08123456789';

// ========================================== //
// AMBIL JUDUL POST
// ========================================== //
$post_query = mysqli_query($conn, "
    SELECT judul FROM marketplace_posts WHERE id = '$post_id'
");
$post_data = mysqli_fetch_assoc($post_query);
$post_title = $post_data['judul'] ?? 'Iklan #' . $post_id;

// ========================================== //
// BUAT ORDER ID UNIK
// ========================================== //
$order_id = 'BOOST_' . time() . '_' . $user_id . '_' . rand(100, 999);

// ========================================== //
// SIMPAN KE DATABASE DENGAN STATUS PENDING
// ========================================== //
$tanggal_mulai = date('Y-m-d H:i:s');
$tanggal_berakhir = date('Y-m-d H:i:s', strtotime("+$durasi days"));

$insert = mysqli_query($conn, "
    INSERT INTO marketplace_boosts 
    (user_id, post_id, paket, harga, durasi, tanggal_mulai, tanggal_berakhir, status, order_id) 
    VALUES 
    ('$user_id', '$post_id', '$paket_name', '$harga', '$durasi', 
     '$tanggal_mulai', '$tanggal_berakhir', 'pending', '$order_id')
");

if (!$insert) {
    echo "<script>
        alert('Gagal menyimpan data: " . addslashes(mysqli_error($conn)) . "');
        window.location='premium.php';
    </script>";
    exit;
}

$boost_id = mysqli_insert_id($conn);

// ========================================== //
// BUAT TRANSAKSI MIDTRANS
// ========================================== //
try {
    $params = array(
        'transaction_details' => array(
            'order_id' => $order_id,
            'gross_amount' => $harga,
        ),
        'customer_details' => array(
            'first_name' => $customer_name,
            'email' => $customer_email,
            'phone' => $customer_phone,
        ),
        'item_details' => array(
            array(
                'id' => 'PAKET_' . strtoupper(str_replace(' ', '_', $paket)),
                'price' => $harga,
                'quantity' => 1,
                'name' => 'Paket ' . $paket . ' - ' . substr($post_title, 0, 30)
            )
        ),
        'metadata' => array(
            'boost_id' => $boost_id,
            'post_id' => $post_id,
            'user_id' => $user_id,
            'paket' => $paket
        ),
        'callbacks' => array(
            'finish' => 'https://yourdomain.com/payment_success.php?order_id=' . $order_id
        )
    );

    $snapToken = \Midtrans\Snap::getSnapToken($params);
    
    // Simpan ke session
    $_SESSION['snap_token'] = $snapToken;
    $_SESSION['order_id'] = $order_id;
    $_SESSION['boost_id'] = $boost_id;
    
    // Hapus data pending boost
    unset($_SESSION['pending_boost']);
    
} catch (Exception $e) {
    // Hapus data yang gagal
    mysqli_query($conn, "DELETE FROM marketplace_boosts WHERE id = '$boost_id'");
    
    echo "<script>
        alert('Gagal membuat transaksi: " . addslashes($e->getMessage()) . "');
        console.log('Error: " . addslashes($e->getMessage()) . "');
        window.location='premium.php';
    </script>";
    exit;
}

include "../includes/header.php";
?>

<!DOCTYPE html>
<html>
<head>
    <title>Pembayaran Boost - Visit Batam</title>
    <script src="https://app.midtrans.com/snap/snap.js" data-client-key="Mid-client-gzsTM5U6uxngYhgJ"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        @import url('https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800&display=swap');

        .payment-page {
            max-width: 500px;
            margin: 2rem auto;
            padding: 2rem;
            background: #fff;
            border-radius: 16px;
            box-shadow: 0 4px 20px rgba(0,0,0,0.08);
            text-align: center;
            font-family: 'Inter', sans-serif;
        }
        .payment-page .icon {
            font-size: 4rem;
            margin-bottom: 0.5rem;
        }
        .payment-page h2 {
            font-size: 1.5rem;
            font-weight: 800;
            margin-bottom: 0.25rem;
        }
        .payment-page .subtitle {
            color: #6c757d;
            font-size: 0.95rem;
            margin-bottom: 1.5rem;
        }
        .payment-page .detail-card {
            background: #f8f6ff;
            border-radius: 12px;
            padding: 1.25rem;
            margin-bottom: 1.5rem;
            text-align: left;
        }
        .payment-page .detail-card .row {
            display: flex;
            justify-content: space-between;
            padding: 0.4rem 0;
            border-bottom: 1px solid #e7e4dc;
            font-size: 0.9rem;
        }
        .payment-page .detail-card .row:last-child {
            border-bottom: none;
            font-weight: 700;
            font-size: 1.1rem;
            padding-top: 0.6rem;
        }
        .payment-page .detail-card .row .label {
            color: #6c757d;
        }
        .payment-page .detail-card .row .value {
            font-weight: 600;
            color: #1C1C1A;
        }
        .payment-page .detail-card .row .value.total {
            color: #6c5ce7;
            font-size: 1.3rem;
        }
        .payment-page .btn-pay {
            width: 100%;
            padding: 0.9rem;
            background: linear-gradient(135deg, #6c5ce7, #a29bfe);
            color: #fff;
            border: none;
            border-radius: 12px;
            font-size: 1rem;
            font-weight: 700;
            cursor: pointer;
            transition: all 0.3s;
            font-family: 'Inter', sans-serif;
        }
        .payment-page .btn-pay:hover {
            transform: translateY(-3px);
            box-shadow: 0 8px 25px rgba(108, 92, 231, 0.3);
        }
        .payment-page .btn-pay i {
            margin-right: 0.5rem;
        }
        .payment-page .btn-back {
            display: inline-block;
            margin-top: 1rem;
            color: #6c757d;
            text-decoration: none;
            font-size: 0.9rem;
            transition: all 0.3s;
        }
        .payment-page .btn-back:hover {
            color: #1C1C1A;
            text-decoration: underline;
        }
        .payment-page .payment-methods {
            display: flex;
            justify-content: center;
            gap: 1rem;
            margin-top: 1rem;
            font-size: 0.75rem;
            color: #6c757d;
        }
        .payment-page .payment-methods i {
            font-size: 1.2rem;
            color: #bdbdbd;
        }
        .payment-page .badge-status {
            display: inline-block;
            padding: 0.2rem 0.8rem;
            border-radius: 100px;
            font-size: 0.7rem;
            font-weight: 700;
            background: #fff3e0;
            color: #e65100;
            text-transform: uppercase;
            margin-top: 0.5rem;
        }
        .payment-page .loading {
            display: none;
            align-items: center;
            justify-content: center;
            gap: 0.5rem;
            margin-top: 1rem;
            color: #6c757d;
        }
        .payment-page .loading.show {
            display: flex;
        }
        .payment-page .spinner {
            width: 20px;
            height: 20px;
            border: 3px solid #e7e4dc;
            border-top: 3px solid #6c5ce7;
            border-radius: 50%;
            animation: spin 1s linear infinite;
        }
        @keyframes spin {
            0% { transform: rotate(0deg); }
            100% { transform: rotate(360deg); }
        }

        @media (max-width: 480px) {
            .payment-page {
                margin: 1rem;
                padding: 1.25rem;
            }
            .payment-page h2 {
                font-size: 1.25rem;
            }
            .payment-page .detail-card .row {
                font-size: 0.8rem;
            }
            .payment-page .detail-card .row .value.total {
                font-size: 1.1rem;
            }
        }
    </style>
</head>
<body>

<div class="payment-page">
    <div class="icon">💳</div>
    <h2>Konfirmasi Pembayaran</h2>
    <p class="subtitle">Selesaikan pembayaran untuk mengaktifkan boost</p>

    <div class="detail-card">
        <div class="row">
            <span class="label">Paket</span>
            <span class="value"><?php echo $paket; ?></span>
        </div>
        <div class="row">
            <span class="label">Iklan</span>
            <span class="value"><?php echo htmlspecialchars(substr($post_title, 0, 30)); ?></span>
        </div>
        <div class="row">
            <span class="label">Durasi</span>
            <span class="value"><?php echo $durasi; ?> hari</span>
        </div>
        <div class="row" style="border-bottom: 2px solid #e7e4dc; padding-bottom: 0.6rem; margin-bottom: 0.4rem;">
            <span class="label">Status</span>
            <span class="badge-status">Pending</span>
        </div>
        <div class="row">
            <span class="label">Total Pembayaran</span>
            <span class="value total">Rp <?php echo number_format($harga, 0, ',', '.'); ?></span>
        </div>
    </div>

    <button class="btn-pay" id="pay-button">
        <i class="fas fa-credit-card"></i> Bayar Sekarang
    </button>

    <div class="loading" id="loading">
        <div class="spinner"></div>
        <span>Memproses pembayaran...</span>
    </div>

    <a href="premium.php" class="btn-back"><i class="fas fa-arrow-left"></i> Kembali ke Premium</a>

    <div class="payment-methods">
        <span><i class="fas fa-university"></i> Bank Transfer</span>
        <span><i class="fas fa-qrcode"></i> QRIS</span>
        <span><i class="fas fa-mobile-alt"></i> E-Wallet</span>
    </div>
</div>

<script>
document.getElementById('pay-button').onclick = function() {
    var btn = this;
    var loading = document.getElementById('loading');
    
    btn.disabled = true;
    btn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Memproses...';
    loading.classList.add('show');
    
    snap.pay('<?php echo $snapToken; ?>', {
        onSuccess: function(result) {
            window.location.href = 'payment_success.php?order_id=<?php echo $order_id; ?>';
        },
        onPending: function(result) {
            window.location.href = 'payment_pending.php?order_id=<?php echo $order_id; ?>';
        },
        onError: function(result) {
            window.location.href = 'payment_error.php?order_id=<?php echo $order_id; ?>';
        },
        onClose: function() {
            btn.disabled = false;
            btn.innerHTML = '<i class="fas fa-credit-card"></i> Bayar Sekarang';
            loading.classList.remove('show');
            
            if (confirm('Pembayaran belum selesai. Ingin kembali ke halaman premium?')) {
                window.location.href = 'premium.php';
            }
        }
    });
};
</script>

<?php include "../includes/footer.php"; ?>
</body>
</html>