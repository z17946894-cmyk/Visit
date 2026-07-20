<?php
session_start();
include "../config/koneksi.php";

if (!isset($_SESSION['id'])) {
    header("Location: ../login.php");
    exit;
}

// Include Midtrans
require_once __DIR__ . '/../config/midtrans.php';

$order_id = $_GET['order_id'] ?? $_SESSION['order_id'] ?? '';

if (empty($order_id)) {
    header("Location: tambah.php");
    exit;
}

// Ambil data transaksi dari database
$query = "SELECT * FROM marketplace_posts WHERE order_id = '$order_id' AND user_id = " . $_SESSION['id'];
$result = mysqli_query($conn, $query);
$post = mysqli_fetch_assoc($result);

if (!$post) {
    echo "<script>alert('Data tidak ditemukan'); window.location='tambah.php';</script>";
    exit;
}

// Cek apakah sudah dibayar
if ($post['is_paid'] == 1) {
    echo "<script>alert('✅ Produk sudah dibayar!'); window.location='index.php';</script>";
    exit;
}

// Generate Snap Token
$snapToken = $_SESSION['snap_token'] ?? null;

if (!$snapToken) {
    // Ambil data user
    $user_query = "SELECT nama_lengkap, email, no_hp FROM users WHERE id = " . $_SESSION['id'];
    $user_result = mysqli_query($conn, $user_query);
    $user_data = mysqli_fetch_assoc($user_result);
    
    $params = array(
        'transaction_details' => array(
            'order_id' => $order_id,
            'gross_amount' => 25000,
        ),
        'customer_details' => array(
            'first_name' => $user_data['nama_lengkap'] ?? $_SESSION['nama_lengkap'] ?? 'Customer',
            'email' => $user_data['email'] ?? $_SESSION['email'] ?? 'customer@email.com',
            'phone' => $user_data['no_hp'] ?? $post['nomor_wa'] ?? '',
        ),
        'item_details' => array(
            array(
                'id' => 'MARKETPLACE_FEE',
                'price' => 25000,
                'quantity' => 1,
                'name' => 'Biaya Premium Marketplace - ' . substr($post['judul'], 0, 50)
            )
        )
    );
    
    try {
        $snapToken = \Midtrans\Snap::getSnapToken($params);
        $_SESSION['snap_token'] = $snapToken;
    } catch (Exception $e) {
        echo "<script>alert('Gagal membuat token pembayaran: " . addslashes($e->getMessage()) . "'); window.location='tambah.php';</script>";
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
    <title>Pembayaran Marketplace</title>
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
            color: #1F5E52;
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
            background: #1F5E52;
            color: #fff;
            border: none;
            border-radius: 10px;
            font-size: 1.1rem;
            font-weight: 700;
            cursor: pointer;
            transition: all 0.3s;
        }
        .btn-pay:hover { background: #155a4a; transform: translateY(-2px); box-shadow: 0 4px 16px rgba(31,94,82,0.2); }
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
        .btn-cancel:hover { color: #1F5E52; }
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

        .warning-box {
            background: #f8d7da;
            color: #721c24;
            padding: 0.8rem;
            border-radius: 8px;
            margin-bottom: 1rem;
            font-size: 0.85rem;
            border: 1px solid #f5c6cb;
        }
        .warning-box i { margin-right: 0.5rem; }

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
        <div class="icon">🛒</div>
        <h2>Pembayaran Marketplace</h2>
        <p class="info"><i class="fas fa-tag"></i> Biaya administrasi untuk postingan premium</p>

        <!-- Warning jika pending -->
        <div class="warning-box">
            <i class="fas fa-info-circle"></i>
            <strong>Status: Pending</strong><br>
            <small>Jika Anda menutup popup pembayaran, produk akan tetap tersimpan sebagai <strong>Pending</strong>. 
            Anda dapat melanjutkan pembayaran nanti dari halaman <a href="pending.php" style="color:#721c24;font-weight:700;">Daftar Pending</a>.</small>
        </div>

        <div class="product-info">
            <div class="row">
                <span class="label">Judul Produk</span>
                <span class="value"><?php echo htmlspecialchars($post['judul']); ?></span>
            </div>
            <div class="row">
                <span class="label">Harga Produk</span>
                <span class="value">Rp <?php echo number_format($post['harga'], 0, ',', '.'); ?></span>
            </div>
            <div class="row">
                <span class="label">Lokasi</span>
                <span class="value"><?php echo htmlspecialchars($post['lokasi']); ?></span>
            </div>
            <div class="row">
                <span class="label">Biaya Admin</span>
                <span class="value" style="color:#dc3545;">Rp 25.000</span>
            </div>
        </div>

        <div class="amount">Rp 25.000</div>

        <div class="status-pending" id="statusPending">
            <i class="fas fa-clock"></i> Menunggu pembayaran... Silakan selesaikan pembayaran Anda.
        </div>
        <div class="status-success" id="statusSuccess">
            <i class="fas fa-check-circle"></i> ✅ Pembayaran berhasil! Produk akan segera dipublikasikan.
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

        <a href="pending.php" class="btn-cancel" style="margin-top:0.5rem;">
            <i class="fas fa-clock"></i> Lihat Semua Pending
        </a>
        <a href="tambah.php" class="btn-cancel"><i class="fas fa-arrow-left"></i> Kembali</a>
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
                window.location.href = 'index.php';
            }, 3000);
        },
        onPending: function(result) {
            payBtn.disabled = false;
            payBtn.innerHTML = '<i class="fas fa-credit-card"></i> Bayar Sekarang';
            alert('⏳ Pembayaran pending. Silakan selesaikan pembayaran Anda di aplikasi pembayaran.');
            // Redirect ke halaman pending
            window.location.href = 'pending.php';
        },
        onError: function(result) {
            payBtn.disabled = false;
            payBtn.innerHTML = '<i class="fas fa-credit-card"></i> Bayar Sekarang';
            alert('❌ Terjadi kesalahan: ' + JSON.stringify(result));
            // Redirect ke halaman pending
            window.location.href = 'pending.php';
        },
        onClose: function() {
            payBtn.disabled = false;
            payBtn.innerHTML = '<i class="fas fa-credit-card"></i> Bayar Sekarang';
            // Jika user menutup popup, tetap di halaman pending
            alert('⚠️ Anda menutup popup pembayaran. Produk akan tetap tersimpan sebagai Pending.');
            window.location.href = 'pending.php';
        }
    });
};
</script>

<?php include "../includes/footer.php"; ?>
</body>
</html>