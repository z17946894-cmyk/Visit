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

// Cek apakah ada data di session
if (!isset($_SESSION['lost_data'])) {
    echo "<script>alert('Data tidak ditemukan! Silakan isi form ulang.'); window.location='tambah.php';</script>";
    exit;
}

$snapToken = $_SESSION['snap_token'] ?? null;

if (!$snapToken) {
    echo "<script>alert('Token pembayaran tidak ditemukan!'); window.location='tambah.php';</script>";
    exit;
}

// Ambil data untuk ditampilkan
$data = $_SESSION['lost_data'];
$judul = $data['judul'] ?? '-';
$lokasi = $data['lokasi'] ?? '-';

include "../includes/header.php";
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
            background: #f5f5f5; 
            color: #1a1a2e;
        }

        .payment-container {
            max-width: 480px;
            margin: 0 auto;
            padding: 0 0 2rem 0;
            background: #ffffff;
            min-height: 100vh;
        }

        /* ===== HEADER ===== */
        .payment-header {
            background: #ffffff;
            padding: 1.2rem 1.5rem 0.8rem;
            border-bottom: 1px solid #eee;
            display: flex;
            align-items: center;
            gap: 1rem;
        }
        .payment-header .back-btn {
            background: none;
            border: none;
            font-size: 1.2rem;
            color: #1a1a2e;
            cursor: pointer;
            padding: 0.3rem;
        }
        .payment-header h2 {
            font-size: 1.1rem;
            font-weight: 700;
            color: #1a1a2e;
            margin: 0;
            flex: 1;
        }
        .payment-header .brand {
            font-size: 0.85rem;
            font-weight: 600;
            color: #1F5E52;
        }

        /* ===== PAYMENT CARD ===== */
        .payment-card {
            background: #ffffff;
            padding: 1.5rem 1.5rem 1.5rem;
            margin: 0;
        }

        .payment-card .icon-section {
            text-align: center;
            margin-bottom: 0.5rem;
        }
        .payment-card .icon-section .icon {
            font-size: 2.8rem;
            color: #dc3545;
        }
        .payment-card .icon-section h3 {
            font-size: 1.1rem;
            font-weight: 700;
            color: #1a1a2e;
            margin: 0.2rem 0;
        }
        .payment-card .icon-section p {
            font-size: 0.8rem;
            color: #6c757d;
            margin: 0;
        }

        /* Detail Info */
        .detail-info {
            background: #f8f9fa;
            border-radius: 10px;
            padding: 1rem;
            margin: 1rem 0;
        }
        .detail-info .row {
            display: flex;
            justify-content: space-between;
            padding: 0.3rem 0;
            border-bottom: 1px solid #eee;
            font-size: 0.85rem;
        }
        .detail-info .row:last-child {
            border-bottom: none;
        }
        .detail-info .row .label {
            color: #6c757d;
            font-weight: 500;
        }
        .detail-info .row .value {
            font-weight: 600;
            color: #1a1a2e;
        }
        .detail-info .row .value.price {
            color: #dc3545;
        }

        .amount-display {
            text-align: center;
            font-size: 2rem;
            font-weight: 800;
            color: #dc3545;
            padding: 0.5rem 0;
            margin: 0.5rem 0;
        }
        .amount-display small {
            font-size: 0.8rem;
            font-weight: 400;
            color: #6c757d;
        }

        /* ===== STATUS ===== */
        .status-box {
            background: #fff3cd;
            padding: 0.7rem 1rem;
            border-radius: 8px;
            text-align: center;
            margin: 0.5rem 0 1rem;
            font-size: 0.85rem;
            color: #856404;
        }
        .status-box i { margin-right: 0.4rem; }

        .status-success {
            background: #d4edda;
            color: #155724;
            display: none;
        }
        .status-success.show { display: block; }

        /* ===== PAYMENT METHODS ===== */
        .payment-methods {
            display: flex;
            flex-wrap: wrap;
            justify-content: center;
            gap: 0.4rem;
            margin: 0.5rem 0 1.2rem;
        }
        .payment-methods span {
            background: #e9ecef;
            padding: 0.25rem 0.8rem;
            border-radius: 20px;
            font-size: 0.65rem;
            color: #495057;
            font-weight: 500;
        }
        .payment-methods span i { margin-right: 0.3rem; }

        /* ===== BUTTON ===== */
        .btn-pay {
            width: 100%;
            padding: 0.9rem;
            background: #1F5E52;
            color: #fff;
            border: none;
            border-radius: 10px;
            font-size: 1rem;
            font-weight: 700;
            cursor: pointer;
            transition: all 0.3s;
        }
        .btn-pay:hover { 
            background: #155a4a; 
            transform: translateY(-2px);
            box-shadow: 0 4px 16px rgba(31,94,82,0.25);
        }
        .btn-pay i { margin-right: 0.5rem; }
        .btn-pay:disabled {
            opacity: 0.6;
            cursor: not-allowed;
            transform: none;
            box-shadow: none;
        }
        .btn-pay.success {
            background: #28a745;
        }
        .btn-pay.success:hover {
            background: #1e7e34;
        }

        /* ===== ORDER ID ===== */
        .order-id-display {
            text-align: center;
            font-size: 0.75rem;
            color: #6c757d;
            margin: 0.8rem 0 0.5rem;
        }
        .order-id-display strong {
            color: #1a1a2e;
        }

        /* ===== QRIS DETAIL PAGE (HALAMAN 2) ===== */
        .qris-detail-page {
            display: none;
            padding: 0 1.5rem 2rem;
        }
        .qris-detail-page.active {
            display: block;
        }

        .qris-detail-page .qr-header {
            display: flex;
            align-items: center;
            justify-content: space-between;
            padding: 0.5rem 0 1rem;
            border-bottom: 1px solid #eee;
        }
        .qris-detail-page .qr-header .left {
            display: flex;
            align-items: center;
            gap: 0.5rem;
        }
        .qris-detail-page .qr-header .left .back-btn {
            background: none;
            border: none;
            font-size: 1.1rem;
            cursor: pointer;
            color: #1a1a2e;
        }
        .qris-detail-page .qr-header .left h4 {
            font-size: 0.95rem;
            font-weight: 600;
            margin: 0;
        }
        .qris-detail-page .qr-header .status-badge {
            font-size: 0.7rem;
            padding: 0.2rem 0.8rem;
            border-radius: 20px;
            background: #fff3cd;
            color: #856404;
            font-weight: 600;
        }
        .qris-detail-page .qr-header .status-badge.success {
            background: #d4edda;
            color: #155724;
        }

        /* QR Code Display */
        .qr-display {
            text-align: center;
            padding: 1.5rem 0;
        }
        .qr-display .qr-box {
            display: inline-block;
            background: #ffffff;
            padding: 1rem;
            border-radius: 12px;
            border: 2px solid #e8ecf1;
        }
        .qr-display .qr-box #qr-canvas {
            width: 200px !important;
            height: 200px !important;
        }
        .qr-display .qr-box #qr-canvas canvas,
        .qr-display .qr-box #qr-canvas img {
            width: 200px !important;
            height: 200px !important;
        }
        .qr-display .qr-label {
            font-size: 0.7rem;
            color: #6c757d;
            margin-top: 0.5rem;
        }
        .qr-display .qr-nominal {
            font-size: 1.5rem;
            font-weight: 700;
            color: #dc3545;
            margin-top: 0.3rem;
        }

        /* Instruction */
        .qr-instruction {
            background: #f8f9fa;
            border-radius: 10px;
            padding: 1rem;
            margin: 1rem 0;
        }
        .qr-instruction .step {
            display: flex;
            align-items: center;
            gap: 0.8rem;
            padding: 0.4rem 0;
            font-size: 0.85rem;
            color: #495057;
        }
        .qr-instruction .step .num {
            width: 24px;
            height: 24px;
            border-radius: 50%;
            background: #1F5E52;
            color: #fff;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 0.7rem;
            font-weight: 700;
            flex-shrink: 0;
        }

        /* Countdown Timer */
        .countdown {
            text-align: center;
            padding: 0.5rem 0;
            font-size: 0.85rem;
            color: #dc3545;
        }
        .countdown .timer {
            font-size: 1.3rem;
            font-weight: 700;
            color: #dc3545;
        }
        .countdown .timer.warning {
            color: #ffc107;
        }
        .countdown .timer.danger {
            color: #dc3545;
            animation: blink 1s infinite;
        }
        @keyframes blink {
            0%, 100% { opacity: 1; }
            50% { opacity: 0.3; }
        }

        /* Download QR Button */
        .btn-download-qr {
            display: inline-flex;
            align-items: center;
            gap: 0.5rem;
            padding: 0.6rem 1.5rem;
            background: #1a1a2e;
            color: #fff;
            border: none;
            border-radius: 8px;
            font-size: 0.85rem;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.3s;
            width: 100%;
            justify-content: center;
        }
        .btn-download-qr:hover {
            background: #1F5E52;
            transform: translateY(-2px);
        }

        .check-status-btn {
            display: inline-flex;
            align-items: center;
            gap: 0.5rem;
            padding: 0.6rem 1.5rem;
            background: transparent;
            color: #1a1a2e;
            border: 1px solid #ddd;
            border-radius: 8px;
            font-size: 0.85rem;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.3s;
            width: 100%;
            justify-content: center;
            margin-top: 0.5rem;
        }
        .check-status-btn:hover {
            background: #f5f5f5;
        }

        /* ===== RESPONSIVE ===== */
        @media (max-width: 480px) {
            .qr-display .qr-box #qr-canvas {
                width: 160px !important;
                height: 160px !important;
            }
            .qr-display .qr-box #qr-canvas canvas,
            .qr-display .qr-box #qr-canvas img {
                width: 160px !important;
                height: 160px !important;
            }
            .payment-card {
                padding: 1rem 1rem 1.2rem;
            }
            .detail-info {
                padding: 0.8rem;
            }
            .amount-display {
                font-size: 1.6rem;
            }
            .payment-header h2 {
                font-size: 0.95rem;
            }
            .qris-detail-page {
                padding: 0 1rem 1.5rem;
            }
        }

        @media (max-width: 360px) {
            .qr-display .qr-box #qr-canvas {
                width: 130px !important;
                height: 130px !important;
            }
            .qr-display .qr-box #qr-canvas canvas,
            .qr-display .qr-box #qr-canvas img {
                width: 130px !important;
                height: 130px !important;
            }
        }
    </style>
</head>
<body>

<div class="payment-container">

    <!-- ========================================================= -->
    <!-- HALAMAN 1: RINGKASAN PEMBAYARAN (Screenshot 3099) -->
    <!-- ========================================================= -->
    <div id="pageSummary">
        <!-- Header -->
        <div class="payment-header">
            <button class="back-btn" onclick="window.location.href='tambah.php'">
                <i class="fas fa-arrow-left"></i>
            </button>
            <h2>Pembayaran Laporan Hilang</h2>
            <span class="brand">VISIT Batam</span>
        </div>

        <!-- Content -->
        <div class="payment-card">
            <div class="icon-section">
                <div class="icon">🔴</div>
                <h3>Pembayaran Laporan Hilang</h3>
                <p><i class="fas fa-tag"></i> Biaya administrasi untuk laporan barang hilang</p>
            </div>

            <!-- Detail -->
            <div class="detail-info">
                <div class="row">
                    <span class="label">Judul Laporan</span>
                    <span class="value"><?php echo htmlspecialchars($judul); ?></span>
                </div>
                <div class="row">
                    <span class="label">Lokasi</span>
                    <span class="value"><?php echo htmlspecialchars($lokasi); ?></span>
                </div>
                <div class="row">
                    <span class="label">Biaya Admin</span>
                    <span class="value price">Rp 25.000</span>
                </div>
            </div>

            <div class="amount-display">
                Rp 25.000
            </div>

            <div class="status-box" id="statusPending">
                <i class="fas fa-clock"></i> Menunggu pembayaran... Silakan selesaikan pembayaran Anda.
            </div>
            <div class="status-box status-success" id="statusSuccess">
                <i class="fas fa-check-circle"></i> ✅ Pembayaran berhasil! Laporan akan segera dipublikasikan.
            </div>

            <div class="payment-methods">
                <span><i class="fas fa-qrcode"></i> QRIS</span>
                <span><i class="fas fa-university"></i> Bank Transfer</span>
                <span><i class="fas fa-mobile-alt"></i> E-Wallet</span>
                <span><i class="fas fa-credit-card"></i> Kartu Kredit</span>
            </div>

            <button class="btn-pay" id="payButton">
                <i class="fas fa-credit-card"></i> Bayar Sekarang
            </button>

            <div class="order-id-display">
                Order ID: <strong><?php echo htmlspecialchars($order_id); ?></strong>
            </div>
        </div>
    </div>

    <!-- ========================================================= -->
    <!-- HALAMAN 2: DETAIL QRIS (Screenshot 3100) -->
    <!-- ========================================================= -->
    <div class="qris-detail-page" id="pageQrisDetail">
        <!-- Header -->
        <div class="qr-header">
            <div class="left">
                <button class="back-btn" onclick="backToSummary()">
                    <i class="fas fa-arrow-left"></i>
                </button>
                <h4>Bayar dengan QRIS</h4>
            </div>
            <span class="status-badge" id="qrisStatus">Menunggu</span>
        </div>

        <!-- QR Code Display -->
        <div class="qr-display">
            <div class="qr-box">
                <div id="qr-canvas-detail"></div>
            </div>
            <div class="qr-label">
                <i class="fas fa-qrcode"></i> Scan QRIS untuk membayar
            </div>
            <div class="qr-nominal">Rp 25.000</div>
        </div>

        <!-- Countdown Timer -->
        <div class="countdown">
            <i class="fas fa-clock"></i> Bayar dalam:
            <div class="timer" id="countdownTimer">00:14:37</div>
        </div>

        <!-- Payment Info -->
        <div class="qr-instruction">
            <div class="step">
                <span class="num">1</span>
                <span>Buka aplikasi QRIS (GoPay, OVO, DANA, dll)</span>
            </div>
            <div class="step">
                <span class="num">2</span>
                <span>Scan QR Code di atas</span>
            </div>
            <div class="step">
                <span class="num">3</span>
                <span>Konfirmasi pembayaran sebesar <strong>Rp 25.000</strong></span>
            </div>
        </div>

        <!-- Buttons -->
        <button class="btn-download-qr" onclick="downloadQR()">
            <i class="fas fa-download"></i> Download QRIS
        </button>
        <button class="check-status-btn" onclick="checkPaymentStatus()">
            <i class="fas fa-sync-alt"></i> Cek status pembayaran
        </button>
    </div>

</div>

<!-- ============================================================ -->
<!-- SCRIPTS -->
<!-- ============================================================ -->
<script src="https://cdnjs.cloudflare.com/ajax/libs/qrcodejs/1.0.0/qrcode.min.js"></script>
<script>
// ============================================================ //
// DATA
// ============================================================ //
var snapToken = '<?php echo $snapToken; ?>';
var orderId = '<?php echo $order_id; ?>';
var isPaid = false;

// ============================================================ //
// QR CODE GENERATOR
// ============================================================ //
function generateQR(containerId, text) {
    var el = document.getElementById(containerId);
    if (!el) return;
    el.innerHTML = '';
    new QRCode(el, {
        text: text,
        width: 200,
        height: 200,
        colorDark: '#1a1a2e',
        colorLight: '#ffffff',
        correctLevel: QRCode.CorrectLevel.M
    });
}

// ============================================================ //
// HALAMAN 1: BAYAR SEKARANG
// ============================================================ //
document.getElementById('payButton').onclick = function() {
    var payBtn = this;
    payBtn.disabled = true;
    payBtn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Memproses...';
    
    // Generate QR di halaman 2
    var qrText = 'https://payment.midtrans.com/' + snapToken;
    generateQR('qr-canvas-detail', qrText);
    
    // Tampilkan halaman 2
    document.getElementById('pageSummary').style.display = 'none';
    document.getElementById('pageQrisDetail').classList.add('active');
    
    // Mulai countdown
    startCountdown(14 * 60 + 37); // 14 menit 37 detik
    
    // Update status
    document.getElementById('qrisStatus').textContent = 'Menunggu';
    document.getElementById('qrisStatus').className = 'status-badge';
    
    payBtn.disabled = false;
    payBtn.innerHTML = '<i class="fas fa-credit-card"></i> Bayar Sekarang';
};

// ============================================================ //
// BACK TO SUMMARY
// ============================================================ //
function backToSummary() {
    document.getElementById('pageSummary').style.display = 'block';
    document.getElementById('pageQrisDetail').classList.remove('active');
    stopCountdown();
}

// ============================================================ //
// COUNTDOWN TIMER
// ============================================================ //
var countdownInterval = null;
var totalSeconds = 0;

function startCountdown(seconds) {
    totalSeconds = seconds;
    updateTimerDisplay();
    clearInterval(countdownInterval);
    countdownInterval = setInterval(function() {
        totalSeconds--;
        if (totalSeconds <= 0) {
            clearInterval(countdownInterval);
            document.getElementById('countdownTimer').textContent = '00:00:00';
            document.getElementById('countdownTimer').className = 'timer danger';
            document.getElementById('qrisStatus').textContent = 'Kadaluwarsa';
            document.getElementById('qrisStatus').className = 'status-badge';
            return;
        }
        updateTimerDisplay();
    }, 1000);
}

function updateTimerDisplay() {
    var hours = Math.floor(totalSeconds / 3600);
    var minutes = Math.floor((totalSeconds % 3600) / 60);
    var secs = totalSeconds % 60;
    
    var display = 
        String(hours).padStart(2, '0') + ':' +
        String(minutes).padStart(2, '0') + ':' +
        String(secs).padStart(2, '0');
    
    var timerEl = document.getElementById('countdownTimer');
    timerEl.textContent = display;
    
    if (totalSeconds < 60) {
        timerEl.className = 'timer danger';
    } else if (totalSeconds < 300) {
        timerEl.className = 'timer warning';
    } else {
        timerEl.className = 'timer';
    }
}

function stopCountdown() {
    clearInterval(countdownInterval);
}

// ============================================================ //
// DOWNLOAD QR
// ============================================================ //
function downloadQR() {
    var canvas = document.querySelector('#qr-canvas-detail canvas');
    if (!canvas) {
        alert('QR Code belum tersedia!');
        return;
    }
    var link = document.createElement('a');
    link.download = 'QRIS_Payment_' + orderId + '.png';
    link.href = canvas.toDataURL('image/png');
    link.click();
}

// ============================================================ //
// CEK STATUS PEMBAYARAN
// ============================================================ //
function checkPaymentStatus() {
    var btn = document.querySelector('.check-status-btn');
    btn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Mengecek...';
    btn.disabled = true;
    
    // Simulasi cek status - sebenarnya ini akan dipanggil dari callback
    // Untuk demo, kita cek apakah sudah ada notifikasi sukses
    setTimeout(function() {
        btn.innerHTML = '<i class="fas fa-sync-alt"></i> Cek status pembayaran';
        btn.disabled = false;
        
        // Cek apakah sudah dibayar (dari session atau callback)
        // Dalam implementasi nyata, ini akan cek ke database via AJAX
        if (isPaid) {
            document.getElementById('qrisStatus').textContent = 'Berhasil ✅';
            document.getElementById('qrisStatus').className = 'status-badge success';
            document.getElementById('countdownTimer').textContent = 'Pembayaran Selesai!';
            document.getElementById('countdownTimer').className = 'timer';
            alert('✅ Pembayaran Anda telah terkonfirmasi!');
            window.location.href = 'tambah.php?payment_success=1';
        } else {
            alert('⏳ Pembayaran masih dalam proses. Silakan tunggu beberapa saat.');
        }
    }, 1500);
}

// ============================================================ //
// SNAP PAYMENT (Jika user memilih metode lain via Snap)
// ============================================================ //
function openSnapPayment() {
    snap.pay(snapToken, {
        onSuccess: function(result) {
            isPaid = true;
            document.getElementById('statusPending').style.display = 'none';
            document.getElementById('statusSuccess').style.display = 'block';
            document.getElementById('payButton').className = 'btn-pay success';
            document.getElementById('payButton').innerHTML = '<i class="fas fa-check-circle"></i> Pembayaran Berhasil';
            document.getElementById('qrisStatus').textContent = 'Berhasil ✅';
            document.getElementById('qrisStatus').className = 'status-badge success';
            
            setTimeout(function() {
                window.location.href = 'tambah.php?payment_success=1';
            }, 2000);
        },
        onPending: function(result) {
            alert('⏳ Pembayaran pending. Silakan selesaikan pembayaran Anda.');
        },
        onError: function(result) {
            alert('❌ Terjadi kesalahan: ' + JSON.stringify(result));
        },
        onClose: function() {
            if (confirm('⚠️ Pembayaran dibatalkan. Data laporan akan dihapus. Lanjutkan?')) {
                window.location.href = 'tambah.php';
            }
        }
    });
}

// ============================================================ //
// INISIALISASI
// ============================================================ //
document.addEventListener('DOMContentLoaded', function() {
    // Tampilkan halaman 1
    document.getElementById('pageSummary').style.display = 'block';
});
</script>

<?php include "../includes/footer.php"; ?>
</body>
</html>