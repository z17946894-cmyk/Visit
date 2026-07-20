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
    header("Location: tambah_lost&found.php");
    exit;
}

// Cek apakah ada data di session
if (!isset($_SESSION['lost_data'])) {
    echo "<script>alert('Data tidak ditemukan! Silakan isi form ulang.'); window.location='tambah_lost&found.php';</script>";
    exit;
}

// Generate Snap Token
$snapToken = $_SESSION['snap_token'] ?? null;

if (!$snapToken) {
    // Ambil data user
    $user_query = "SELECT nama_lengkap, email, no_hp FROM users WHERE id = " . $_SESSION['id'];
    $user_result = mysqli_query($conn, $user_query);
    $user_data = mysqli_fetch_assoc($user_result);
    
    $data = $_SESSION['lost_data'];
    
    $params = array(
        'transaction_details' => array(
            'order_id' => $order_id,
            'gross_amount' => 25000,
        ),
        'customer_details' => array(
            'first_name' => $user_data['nama_lengkap'] ?? $_SESSION['nama_lengkap'] ?? 'Customer',
            'email' => $user_data['email'] ?? $_SESSION['email'] ?? 'customer@email.com',
            'phone' => $user_data['no_hp'] ?? $data['wa'] ?? '',
        ),
        'item_details' => array(
            array(
                'id' => 'LOST_FOUND_FEE',
                'price' => 25000,
                'quantity' => 1,
                'name' => 'Biaya Laporan Hilang - ' . substr($data['judul'] ?? 'Laporan', 0, 30)
            )
        ),
        'callbacks' => array(
            'finish' => 'https://' . $_SERVER['HTTP_HOST'] . '/marketplace/tambah_lost&found.php?payment_success=1'
        )
    );
    
    try {
        $snapToken = \Midtrans\Snap::getSnapToken($params);
        $_SESSION['snap_token'] = $snapToken;
    } catch (Exception $e) {
        echo "<script>alert('Gagal membuat token pembayaran: " . addslashes($e->getMessage()) . "'); window.location='tambah_lost&found.php';</script>";
        exit;
    }
}

include "../includes/header.php";

$data = $_SESSION['lost_data'];
?>
<!DOCTYPE html>
<html>
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Pembayaran Laporan Hilang</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <script src="https://app.sandbox.midtrans.com/snap/snap.js" data-client-key="Mid-client-gzsTM5U6uxngYhgJ"></script>
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body { 
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif; 
            background: #f0f2f5; 
            color: #1a1a2e;
        }

        .payment-page { 
            max-width: 500px; 
            margin: 1.5rem auto; 
            padding: 0 1rem; 
        }

        .payment-card {
            background: #ffffff;
            border-radius: 16px;
            padding: 2rem;
            box-shadow: 0 4px 20px rgba(0,0,0,0.08);
            text-align: center;
            border: 1px solid #e8ecf1;
        }

        .payment-card .back-btn {
            display: flex;
            align-items: center;
            gap: 0.5rem;
            color: #6c757d;
            text-decoration: none;
            font-size: 0.85rem;
            font-weight: 500;
            margin-bottom: 1.5rem;
            transition: all 0.3s;
        }
        .payment-card .back-btn:hover {
            color: #1a1a2e;
        }

        .payment-card .icon {
            font-size: 3.5rem;
            margin-bottom: 0.5rem;
        }

        .payment-card h2 {
            font-size: 1.3rem;
            font-weight: 700;
            color: #1a1a2e;
            margin-bottom: 0.2rem;
        }

        .payment-card .subtitle {
            color: #6c757d;
            font-size: 0.85rem;
            margin-bottom: 1.5rem;
        }

        /* Product Info */
        .payment-card .product-info {
            background: #f8f9fa;
            padding: 1rem 1.2rem;
            border-radius: 12px;
            margin-bottom: 1.5rem;
            text-align: left;
            border: 1px solid #e8ecf1;
        }
        .payment-card .product-info .row {
            display: flex;
            justify-content: space-between;
            padding: 0.4rem 0;
            border-bottom: 1px solid #e8ecf1;
        }
        .payment-card .product-info .row:last-child {
            border-bottom: none;
        }
        .payment-card .product-info .label {
            color: #6c757d;
            font-size: 0.85rem;
        }
        .payment-card .product-info .value {
            font-weight: 600;
            color: #1a1a2e;
            font-size: 0.9rem;
        }
        .payment-card .product-info .value.price {
            color: #dc3545;
        }

        .payment-card .amount {
            font-size: 2.2rem;
            font-weight: 800;
            color: #dc3545;
            margin: 0.5rem 0 1rem;
        }

        .payment-card .status-pending {
            background: #fff3cd;
            padding: 0.8rem;
            border-radius: 8px;
            margin-bottom: 1rem;
            color: #856404;
            font-size: 0.9rem;
            font-weight: 500;
        }
        .payment-card .status-pending i { margin-right: 0.5rem; }

        .payment-card .status-success {
            background: #d4edda;
            padding: 0.8rem;
            border-radius: 8px;
            margin-bottom: 1rem;
            color: #155724;
            font-weight: 500;
            font-size: 0.9rem;
            display: none;
        }
        .payment-card .status-success i { margin-right: 0.5rem; }

        /* Payment Methods */
        .payment-methods {
            display: flex;
            flex-wrap: wrap;
            justify-content: center;
            gap: 0.5rem;
            margin: 0.8rem 0 1.2rem;
        }
        .payment-methods span {
            background: #f0f0f0;
            padding: 0.3rem 0.9rem;
            border-radius: 20px;
            font-size: 0.7rem;
            font-weight: 600;
            color: #495057;
            display: flex;
            align-items: center;
            gap: 0.3rem;
        }
        .payment-methods span i { font-size: 0.8rem; }

        .btn-pay {
            width: 100%;
            padding: 0.9rem;
            background: #1F5E52;
            color: #fff;
            border: none;
            border-radius: 12px;
            font-size: 1rem;
            font-weight: 700;
            cursor: pointer;
            transition: all 0.3s;
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 0.5rem;
        }
        .btn-pay:hover { 
            background: #155a4a; 
            transform: translateY(-2px); 
            box-shadow: 0 6px 20px rgba(31,94,82,0.3); 
        }
        .btn-pay:disabled {
            opacity: 0.6;
            cursor: not-allowed;
            transform: none;
            box-shadow: none;
        }

        .btn-pay .spinner {
            display: none;
            width: 20px;
            height: 20px;
            border: 3px solid rgba(255,255,255,0.3);
            border-top: 3px solid #fff;
            border-radius: 50%;
            animation: spin 0.8s linear infinite;
        }
        .btn-pay.loading .spinner {
            display: inline-block;
        }
        .btn-pay.loading .btn-text {
            display: none;
        }

        @keyframes spin {
            0% { transform: rotate(0deg); }
            100% { transform: rotate(360deg); }
        }

        .payment-card .order-id {
            font-size: 0.75rem;
            color: #6c757d;
            margin-top: 1rem;
            padding-top: 1rem;
            border-top: 1px solid #e8ecf1;
        }
        .payment-card .order-id strong { color: #1a1a2e; }

        .btn-cancel {
            display: block;
            margin-top: 0.8rem;
            color: #6c757d;
            text-decoration: none;
            font-size: 0.85rem;
            transition: all 0.3s;
        }
        .btn-cancel:hover { color: #dc3545; }

        @media (max-width: 480px) {
            .payment-card { padding: 1.5rem; }
            .payment-card .amount { font-size: 1.8rem; }
            .payment-card .product-info .row {
                flex-direction: column;
                gap: 0.2rem;
            }
            .payment-card .product-info .value {
                font-size: 0.85rem;
            }
        }
    </style>
</head>
<body>
<div class="payment-page">
    <div class="payment-card">
        
        <!-- Back Button -->
        <a href="tambah_lost&found.php" class="back-btn" id="btnCancel">
            <i class="fas fa-arrow-left"></i> Kembali
        </a>

        <!-- Icon -->
        <div class="icon">🔴</div>

        <!-- Title -->
        <h2>Pembayaran Laporan Hilang</h2>
        <p class="subtitle">Biaya administrasi untuk laporan barang hilang</p>

        <!-- Product Info -->
        <div class="product-info">
            <div class="row">
                <span class="label">Judul Laporan</span>
                <span class="value"><?php echo htmlspecialchars($data['judul'] ?? '-'); ?></span>
            </div>
            <div class="row">
                <span class="label">Lokasi</span>
                <span class="value"><?php echo htmlspecialchars($data['lokasi'] ?? '-'); ?></span>
            </div>
            <div class="row">
                <span class="label">Biaya Admin</span>
                <span class="value price">Rp 25.000</span>
            </div>
        </div>

        <!-- Amount -->
        <div class="amount">Rp 25.000</div>

        <!-- Status -->
        <div class="status-pending" id="statusPending">
            <i class="fas fa-clock"></i> Menunggu pembayaran... Silakan selesaikan pembayaran Anda.
        </div>
        <div class="status-success" id="statusSuccess">
            <i class="fas fa-check-circle"></i> ✅ Pembayaran berhasil! Laporan akan segera dipublikasikan.
        </div>

        <!-- Payment Methods -->
        <div class="payment-methods">
            <span><i class="fas fa-qrcode"></i> QRIS</span>
            <span><i class="fas fa-university"></i> Bank Transfer</span>
            <span><i class="fas fa-mobile-alt"></i> E-Wallet</span>
            <span><i class="fas fa-credit-card"></i> Kartu Kredit</span>
        </div>

        <!-- Pay Button -->
        <button class="btn-pay" id="pay-button">
            <span class="spinner"></span>
            <span class="btn-text"><i class="fas fa-credit-card"></i> Bayar Sekarang</span>
        </button>

        <!-- Order ID -->
        <div class="order-id">
            Order ID: <strong><?php echo htmlspecialchars($order_id); ?></strong>
        </div>

        <a href="tambah_lost&found.php" class="btn-cancel" id="btnCancel2">
            <i class="fas fa-arrow-left"></i> Kembali ke Form
        </a>

    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function() {
    var payBtn = document.getElementById('pay-button');
    var statusPending = document.getElementById('statusPending');
    var statusSuccess = document.getElementById('statusSuccess');
    var snapToken = '<?php echo $snapToken; ?>';
    var orderId = '<?php echo $order_id; ?>';
    var isPaid = false;

    // Function to handle payment
    function processPayment() {
        if (isPaid) return;
        
        // Show loading state
        payBtn.classList.add('loading');
        payBtn.disabled = true;
        
        // Open Snap payment popup
        snap.pay(snapToken, {
            onSuccess: function(result) {
                isPaid = true;
                statusPending.style.display = 'none';
                statusSuccess.style.display = 'block';
                payBtn.classList.remove('loading');
                payBtn.innerHTML = '<i class="fas fa-check-circle"></i> Pembayaran Berhasil';
                payBtn.style.background = '#28a745';
                payBtn.disabled = false;
                
                // Redirect after 3 seconds
                setTimeout(function() {
                    window.location.href = 'tambah_lost&found.php?payment_success=1';
                }, 3000);
            },
            onPending: function(result) {
                payBtn.classList.remove('loading');
                payBtn.disabled = false;
                alert('⏳ Pembayaran pending. Silakan selesaikan pembayaran Anda.');
            },
            onError: function(result) {
                payBtn.classList.remove('loading');
                payBtn.disabled = false;
                alert('❌ Terjadi kesalahan: ' + JSON.stringify(result));
            },
            onClose: function() {
                payBtn.classList.remove('loading');
                payBtn.disabled = false;
                if (!isPaid) {
                    if (confirm('⚠️ Pembayaran dibatalkan. Data laporan akan dihapus. Lanjutkan?')) {
                        window.location.href = 'tambah_lost&found.php';
                    }
                }
            }
        });
    }

    // Click event
    payBtn.addEventListener('click', processPayment);

    // Cancel buttons - confirm before leaving
    document.querySelectorAll('#btnCancel, #btnCancel2').forEach(function(btn) {
        btn.addEventListener('click', function(e) {
            if (!isPaid) {
                if (!confirm('⚠️ Anda akan membatalkan pembayaran. Data laporan akan dihapus. Lanjutkan?')) {
                    e.preventDefault();
                }
            }
        });
    });

    // Auto redirect if payment already success from callback
    // Check if we came back from payment success
    const urlParams = new URLSearchParams(window.location.search);
    if (urlParams.get('payment_success') === '1') {
        statusPending.style.display = 'none';
        statusSuccess.style.display = 'block';
        payBtn.style.display = 'none';
        setTimeout(function() {
            window.location.href = 'tambah_lost&found.php?payment_success=1';
        }, 3000);
    }
});
</script>

<?php include "../includes/footer.php"; ?>
</body>
</html>