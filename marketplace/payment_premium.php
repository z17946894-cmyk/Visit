<?php
session_start();
include "../config/koneksi.php";

if (!isset($_SESSION['id'])) {
    header("Location: ../loginn.php");
    exit;
}

// Include Midtrans
require_once __DIR__ . '/../config/midtrans.php';

$order_id = $_GET['order_id'] ?? $_SESSION['order_id'] ?? '';

if (empty($order_id)) {
    header("Location: premium.php");
    exit;
}

// Ambil data boost dari database
$query = "SELECT * FROM marketplace_boosts WHERE order_id = '$order_id' AND user_id = " . $_SESSION['id'];
$result = mysqli_query($conn, $query);
$boost = mysqli_fetch_assoc($result);

if (!$boost) {
    echo "<script>alert('Data tidak ditemukan'); window.location='premium.php';</script>";
    exit;
}

// Cek apakah sudah dibayar
if ($boost['payment_status'] == 'success' && $boost['status'] == 'aktif') {
    echo "<script>alert('✅ Paket sudah aktif!'); window.location='my_boosts.php';</script>";
    exit;
}

// Generate Snap Token
$snapToken = $_SESSION['snap_token'] ?? null;

if (!$snapToken) {
    // Ambil data user
    $user_query = "SELECT nama_lengkap, email, no_hp FROM users WHERE id = " . $_SESSION['id'];
    $user_result = mysqli_query($conn, $user_query);
    $user_data = mysqli_fetch_assoc($user_result);
    
    // Ambil judul post
    $post_query = mysqli_query($conn, "SELECT judul FROM marketplace_posts WHERE id = '" . $boost['post_id'] . "'");
    $post_data = mysqli_fetch_assoc($post_query);
    $judul = $post_data['judul'] ?? 'Iklan Marketplace';
    
    $params = array(
        'transaction_details' => array(
            'order_id' => $order_id,
            'gross_amount' => (int)$boost['harga'],
        ),
        'customer_details' => array(
            'first_name' => $user_data['nama_lengkap'] ?? $_SESSION['nama_lengkap'] ?? 'Customer',
            'email' => $user_data['email'] ?? $_SESSION['email'] ?? 'customer@email.com',
            'phone' => $user_data['no_hp'] ?? '',
        ),
        'item_details' => array(
            array(
                'id' => 'PREMIUM_' . strtoupper($boost['paket']),
                'price' => (int)$boost['harga'],
                'quantity' => 1,
                'name' => 'Paket Premium ' . $boost['paket'] . ' - ' . substr($judul, 0, 30)
            )
        )
    );
    
    try {
        $snapToken = \Midtrans\Snap::getSnapToken($params);
        $_SESSION['snap_token'] = $snapToken;
    } catch (Exception $e) {
        echo "<script>alert('Gagal membuat token pembayaran: " . addslashes($e->getMessage()) . "'); window.location='premium.php';</script>";
        exit;
    }
}

include "../includes/header.php";
?>
<!DOCTYPE html>
<html>
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Pembayaran Premium</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <script src="https://app.sandbox.midtrans.com/snap/snap.js" data-client-key="Mid-client-gzsTM5U6uxngYhgJ"></script>
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body { font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif; background: #f0f2f5; }

        .payment-page { max-width: 500px; margin: 2rem auto; padding: 0 1rem; }
        .payment-card {
            background: #ffffff;
            border-radius: 16px;
            padding: 2rem;
            box-shadow: 0 4px 16px rgba(0,0,0,0.08);
            text-align: center;
        }
        .payment-card .icon {
            font-size: 4rem;
            margin-bottom: 1rem;
        }
        .payment-card h2 { font-size: 1.5rem; margin-bottom: 0.5rem; color: #1a1a2e; }
        .payment-card .product-info {
            background: #f8f9fa;
            padding: 1rem;
            border-radius: 10px;
            margin-bottom: 1rem;
            text-align: left;
        }
        .payment-card .product-info .label {
            color: #6c757d;
            font-size: 0.8rem;
        }
        .payment-card .product-info .value {
            font-weight: 600;
            color: #1a1a2e;
        }
        .payment-card .product-info .row {
            display: flex;
            justify-content: space-between;
            padding: 0.3rem 0;
            border-bottom: 1px solid #e9ecef;
        }
        .payment-card .product-info .row:last-child {
            border-bottom: none;
        }
        .payment-card .amount {
            font-size: 2rem;
            font-weight: 700;
            color: #dc3545;
            margin: 1rem 0;
        }
        .payment-card .info {
            color: #6c757d;
            margin-bottom: 1.5rem;
            line-height: 1.6;
        }
        .payment-card .info i { margin-right: 0.3rem; }
        .btn-pay {
            width: 100%;
            padding: 1rem;
            background: #6c5ce7;
            color: #fff;
            border: none;
            border-radius: 10px;
            font-size: 1.1rem;
            font-weight: 700;
            cursor: pointer;
            transition: all 0.3s;
        }
        .btn-pay:hover { background: #5a4bd1; transform: translateY(-2px); box-shadow: 0 4px 16px rgba(108,92,231,0.3); }
        .btn-pay i { margin-right: 0.5rem; }
        .btn-pay:disabled {
            opacity: 0.6;
            cursor: not-allowed;
            transform: none;
        }
        .btn-cancel {
            display: block;
            margin-top: 1rem;
            color: #6c757d;
            text-decoration: none;
            font-size: 0.9rem;
        }
        .btn-cancel:hover { color: #dc3545; }
        .status-pending {
            background: #fff3cd;
            padding: 0.8rem;
            border-radius: 8px;
            margin-bottom: 1rem;
            color: #856404;
        }
        .status-success {
            background: #d4edda;
            padding: 0.8rem;
            border-radius: 8px;
            margin-bottom: 1rem;
            color: #155724;
            display: none;
        }
        .payment-methods {
            display: flex;
            flex-wrap: wrap;
            justify-content: center;
            gap: 0.5rem;
            margin: 1rem 0;
        }
        .payment-methods span {
            background: #e9ecef;
            padding: 0.3rem 0.8rem;
            border-radius: 20px;
            font-size: 0.7rem;
            color: #495057;
        }
        .payment-methods span i { margin-right: 0.3rem; }
        .order-id {
            font-size: 0.8rem;
            color: #6c757d;
            margin-top: 0.5rem;
        }
        .order-id strong { color: #1a1a2e; }

        @media (max-width: 480px) {
            .payment-card { padding: 1.5rem; }
            .payment-card .amount { font-size: 1.5rem; }
            .btn-pay { font-size: 1rem; padding: 0.8rem; }
        }
    </style>
</head>
<body>
<div class="payment-page">
    <div class="payment-card">
        <div class="icon">⭐</div>
        <h2>Pembayaran Premium</h2>
        <p class="info"><i class="fas fa-tag"></i> Biaya untuk mengaktifkan paket premium</p>

        <div class="product-info">
            <div class="row">
                <span class="label">Paket</span>
                <span class="value"><?php echo htmlspecialchars($boost['paket']); ?></span>
            </div>
            <div class="row">
                <span class="label">Durasi</span>
                <span class="value"><?php echo $boost['durasi']; ?> hari</span>
            </div>
            <div class="row">
                <span class="label">Biaya</span>
                <span class="value" style="color:#dc3545;">Rp <?php echo number_format($boost['harga'], 0, ',', '.'); ?></span>
            </div>
        </div>

        <div class="amount">Rp <?php echo number_format($boost['harga'], 0, ',', '.'); ?></div>

        <div class="status-pending" id="statusPending">
            <i class="fas fa-clock"></i> Menunggu pembayaran... Silakan selesaikan pembayaran Anda.
        </div>
        <div class="status-success" id="statusSuccess">
            <i class="fas fa-check-circle"></i> ✅ Pembayaran berhasil! Paket Premium akan segera aktif.
        </div>

        <div class="payment-methods">
            <span><i class="fas fa-qrcode"></i> QRIS</span>
            <span><i class="fas fa-university"></i> Bank Transfer</span>
            <span><i class="fas fa-mobile-alt"></i> E-Wallet</span>
            <span><i class="fas fa-credit-card"></i> Kartu Kredit</span>
        </div>

        <button class="btn-pay" id="pay-button">
            <i class="fas fa-credit-card"></i> Bayar Sekarang
        </button>

        <div class="order-id">
            Order ID: <strong><?php echo htmlspecialchars($order_id); ?></strong>
        </div>

        <a href="premium.php" class="btn-cancel"><i class="fas fa-arrow-left"></i> Kembali</a>
    </div>
</div>

<script>
document.getElementById('pay-button').onclick = function() {
    var payBtn = this;
    payBtn.disabled = true;
    payBtn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Memproses...';
    
    snap.pay('<?php echo $snapToken; ?>', {
        onSuccess: function(result) {
            document.getElementById('statusPending').style.display = 'none';
            document.getElementById('statusSuccess').style.display = 'block';
            payBtn.innerHTML = '<i class="fas fa-check-circle"></i> Pembayaran Berhasil';
            payBtn.style.background = '#28a745';
            
            setTimeout(function() {
                window.location.href = 'my_boosts.php';
            }, 3000);
        },
        onPending: function(result) {
            payBtn.disabled = false;
            payBtn.innerHTML = '<i class="fas fa-credit-card"></i> Bayar Sekarang';
            alert('⏳ Pembayaran pending. Silakan selesaikan pembayaran Anda.');
        },
        onError: function(result) {
            payBtn.disabled = false;
            payBtn.innerHTML = '<i class="fas fa-credit-card"></i> Bayar Sekarang';
            alert('❌ Terjadi kesalahan: ' + JSON.stringify(result));
        },
        onClose: function() {
            payBtn.disabled = false;
            payBtn.innerHTML = '<i class="fas fa-credit-card"></i> Bayar Sekarang';
            alert('⚠️ Pembayaran dibatalkan. Silakan coba lagi.');
        }
    });
};
</script>

<?php include "../includes/footer.php"; ?>
</body>
</html>