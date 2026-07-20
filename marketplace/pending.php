<?php
session_start();
include "../config/koneksi.php";
include "../includes/header.php";

if (!isset($_SESSION['id'])) {
    header("Location: ../login.php");
    exit;
}

$user_id = $_SESSION['id'];

// ============================================================
// AUTO-CLEANUP: HAPUS POSTINGAN PENDING YANG SUDAH LEWAT 10 MENIT
// ============================================================
$expired_query = mysqli_query($conn, "SELECT id, gambar FROM marketplace_posts WHERE status='pending' AND is_paid='0' AND created_at < (NOW() - INTERVAL 10 MINUTE)");
if ($expired_query) {
    while ($expired = mysqli_fetch_assoc($expired_query)) {
        if (!empty($expired['gambar'])) {
            foreach (explode(",", $expired['gambar']) as $g) {
                $g = trim($g);
                $file_path = "../uploads/marketplace/" . $g;
                if (!empty($g) && file_exists($file_path)) unlink($file_path);
            }
        }
        mysqli_query($conn, "DELETE FROM marketplace_posts WHERE id='" . (int)$expired['id'] . "'");
    }
}

// ============================================================
// AMBIL DATA POSTINGAN PENDING
// ============================================================
$query = "SELECT 
            mp.*,
            u.nama_lengkap,
            u.email,
            u.no_hp
          FROM marketplace_posts mp
          LEFT JOIN users u ON mp.user_id = u.id
          WHERE mp.user_id = '$user_id' 
            AND mp.status = 'pending'
            AND mp.is_paid = '0'
          ORDER BY mp.created_at DESC";

$pending_data = mysqli_query($conn, $query);

// ============================================================
// HITUNG TOTAL PENDING
// ============================================================
$total_pending = mysqli_num_rows($pending_data);

// ============================================================
// PROSES HAPUS / BATAL PENDING
// ============================================================
if (isset($_GET['action']) && $_GET['action'] == 'delete' && isset($_GET['id'])) {
    $post_id = (int)$_GET['id'];
    
    // Ambil gambar untuk dihapus
    $img_query = mysqli_query($conn, "SELECT gambar FROM marketplace_posts WHERE id = '$post_id' AND user_id = '$user_id' AND status = 'pending'");
    $img_data = mysqli_fetch_assoc($img_query);
    
    if ($img_data) {
        // Hapus gambar dari folder
        $gambar_list = explode(",", $img_data['gambar']);
        foreach ($gambar_list as $gambar) {
            $file_path = "../uploads/marketplace/" . trim($gambar);
            if (file_exists($file_path) && !empty(trim($gambar))) {
                unlink($file_path);
            }
        }
    }
    
    // Hapus dari database
    mysqli_query($conn, "DELETE FROM marketplace_posts WHERE id = '$post_id' AND user_id = '$user_id' AND status = 'pending'");
    
    echo "<script>
        alert('✅ Postingan pending berhasil dihapus!');
        window.location='pending.php';
    </script>";
    exit;
}

// ============================================================
// PROSES LANJUTKAN PEMBAYARAN
// ============================================================
if (isset($_GET['action']) && $_GET['action'] == 'pay' && isset($_GET['id'])) {
    $post_id = (int)$_GET['id'];
    
    // Ambil data postingan
    $post_query = mysqli_query($conn, "SELECT * FROM marketplace_posts WHERE id = '$post_id' AND user_id = '$user_id' AND status = 'pending'");
    $post = mysqli_fetch_assoc($post_query);
    
    if ($post) {
        // Simpan ke session
        $_SESSION['order_id'] = $post['order_id'];
        $_SESSION['snap_token'] = null; // Reset token
        
        // Redirect ke payment
        header("Location: payment.php?order_id=" . $post['order_id']);
        exit;
    } else {
        echo "<script>
            alert('⏱️ Waktu pembayaran sudah habis, postingan ini telah dihapus otomatis.');
            window.location='pending.php';
        </script>";
        exit;
    }
}

// ============================================================
// PROSES HAPUS SEMUA PENDING
// ============================================================
if (isset($_GET['action']) && $_GET['action'] == 'delete_all') {
    // Ambil semua gambar
    $img_query = mysqli_query($conn, "SELECT gambar FROM marketplace_posts WHERE user_id = '$user_id' AND status = 'pending'");
    while ($img_data = mysqli_fetch_assoc($img_query)) {
        $gambar_list = explode(",", $img_data['gambar']);
        foreach ($gambar_list as $gambar) {
            $file_path = "../uploads/marketplace/" . trim($gambar);
            if (file_exists($file_path) && !empty(trim($gambar))) {
                unlink($file_path);
            }
        }
    }
    
    // Hapus semua pending
    mysqli_query($conn, "DELETE FROM marketplace_posts WHERE user_id = '$user_id' AND status = 'pending'");
    
    echo "<script>
        alert('✅ Semua postingan pending berhasil dihapus!');
        window.location='pending.php';
    </script>";
    exit;
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Postingan Pending - Marketplace</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body { 
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif; 
            background: #f0f2f5; 
            color: #1a1a2e;
        }

        .pending-container {
            max-width: 900px;
            margin: 0 auto;
            padding: 2rem 1.5rem 4rem;
        }

        .page-header {
            background: #ffffff;
            padding: 1.5rem 2rem;
            border-radius: 16px;
            margin-bottom: 2rem;
            border: 1px solid #e8ecf1;
            box-shadow: 0 4px 16px rgba(0,0,0,0.04);
            display: flex;
            justify-content: space-between;
            align-items: center;
            flex-wrap: wrap;
            gap: 1rem;
        }
        .page-header .header-left h2 {
            font-size: 1.5rem;
            font-weight: 700;
            color: #1a1a2e;
            margin: 0;
        }
        .page-header .header-left h2 .badge {
            background: #ffc107;
            color: #856404;
            font-size: 0.8rem;
            padding: 0.2rem 0.8rem;
            border-radius: 20px;
            margin-left: 0.5rem;
            font-weight: 700;
        }
        .page-header .header-left p {
            color: #6c757d;
            font-size: 0.9rem;
            margin: 0.2rem 0 0;
        }
        .page-header .header-right .btn-back {
            display: inline-flex;
            align-items: center;
            gap: 0.4rem;
            padding: 0.6rem 1.2rem;
            background: #1F5E52;
            color: #fff;
            text-decoration: none;
            border-radius: 10px;
            font-weight: 600;
            font-size: 0.9rem;
            transition: all 0.3s;
        }
        .page-header .header-right .btn-back:hover {
            background: #155a4a;
            transform: translateY(-2px);
        }

        .alert-info {
            background: #fff3cd;
            border-left: 4px solid #ffc107;
            padding: 0.8rem 1rem;
            border-radius: 10px;
            margin-bottom: 1.5rem;
            font-size: 0.9rem;
            color: #856404;
            display: flex;
            align-items: center;
            gap: 0.8rem;
            flex-wrap: wrap;
        }
        .alert-info i { font-size: 1.2rem; }
        .alert-info .btn-delete-all {
            background: #dc3545;
            color: #fff;
            border: none;
            padding: 0.3rem 1rem;
            border-radius: 6px;
            font-size: 0.8rem;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.3s;
            margin-left: auto;
        }
        .alert-info .btn-delete-all:hover {
            background: #c82333;
        }

        /* Card Grid */
        .card-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(250px, 1fr));
            gap: 1rem;
        }

        .card-item {
            background: #ffffff;
            border-radius: 12px;
            border: 1px solid #e8ecf1;
            overflow: hidden;
            transition: all 0.3s;
            display: flex;
            flex-direction: column;
        }
        .card-item:hover {
            box-shadow: 0 8px 30px rgba(0,0,0,0.08);
            transform: translateY(-3px);
        }

        .card-item .card-image {
            position: relative;
            width: 100%;
            aspect-ratio: 5/4;
            background: #f8f9fa;
            overflow: hidden;
        }
        .card-item .card-image img {
            width: 100%;
            height: 100%;
            object-fit: cover;
        }
        .card-item .card-image .no-image {
            display: flex;
            align-items: center;
            justify-content: center;
            height: 100%;
            color: #adb5bd;
            font-size: 2.5rem;
        }
        .card-item .card-image .status-badge {
            position: absolute;
            top: 8px;
            left: 8px;
            background: #ffc107;
            color: #856404;
            font-size: 0.6rem;
            font-weight: 700;
            padding: 0.2rem 0.8rem;
            border-radius: 20px;
            text-transform: uppercase;
            letter-spacing: 0.3px;
        }
        .card-item .card-image .time-badge {
            position: absolute;
            bottom: 8px;
            right: 8px;
            background: rgba(0,0,0,0.7);
            color: #fff;
            font-size: 0.6rem;
            padding: 0.2rem 0.6rem;
            border-radius: 12px;
        }
        .card-item .card-image .countdown-badge {
            position: absolute;
            bottom: 8px;
            left: 8px;
            background: #dc3545;
            color: #fff;
            font-size: 0.65rem;
            font-weight: 700;
            padding: 0.25rem 0.7rem;
            border-radius: 12px;
            display: flex;
            align-items: center;
            gap: 0.3rem;
            transition: all 0.3s;
        }
        .card-item .card-image .countdown-badge.expired {
            background: #5a6268;
        }

        .card-item .card-body {
            padding: 0.8rem 1rem 1rem;
            flex: 1;
            display: flex;
            flex-direction: column;
        }
        .card-item .card-body .title {
            font-size: 0.9rem;
            font-weight: 600;
            color: #1a1a2e;
            margin: 0 0 0.3rem;
            display: -webkit-box;
            -webkit-line-clamp: 2;
            -webkit-box-orient: vertical;
            overflow: hidden;
        }
        .card-item .card-body .meta {
            font-size: 0.75rem;
            color: #6c757d;
            margin-bottom: 0.3rem;
        }
        .card-item .card-body .meta i { margin-right: 0.2rem; }
        .card-item .card-body .price {
            font-size: 1rem;
            font-weight: 700;
            color: #1F5E52;
            margin: 0.2rem 0 0.5rem;
        }

        .card-item .card-body .actions {
            display: flex;
            gap: 0.5rem;
            margin-top: auto;
            padding-top: 0.5rem;
            border-top: 1px solid #e8ecf1;
        }
        .card-item .card-body .actions .btn-pay {
            flex: 1;
            padding: 0.4rem 0.8rem;
            background: #1F5E52;
            color: #fff;
            border: none;
            border-radius: 8px;
            font-size: 0.8rem;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.3s;
            text-decoration: none;
            text-align: center;
        }
        .card-item .card-body .actions .btn-pay:hover {
            background: #155a4a;
        }
        .card-item .card-body .actions .btn-delete {
            padding: 0.4rem 0.8rem;
            background: #dc3545;
            color: #fff;
            border: none;
            border-radius: 8px;
            font-size: 0.8rem;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.3s;
            text-decoration: none;
            text-align: center;
        }
        .card-item .card-body .actions .btn-delete:hover {
            background: #c82333;
        }

        /* Empty State */
        .empty-state {
            text-align: center;
            padding: 4rem 2rem;
            background: #ffffff;
            border-radius: 16px;
            border: 1px solid #e8ecf1;
        }
        .empty-state .icon {
            font-size: 4rem;
            color: #adb5bd;
            margin-bottom: 1rem;
        }
        .empty-state h3 {
            font-size: 1.3rem;
            font-weight: 700;
            color: #1a1a2e;
            margin-bottom: 0.5rem;
        }
        .empty-state p {
            color: #6c757d;
            max-width: 400px;
            margin: 0 auto 1.5rem;
        }
        .empty-state .btn-back {
            display: inline-flex;
            align-items: center;
            gap: 0.5rem;
            padding: 0.6rem 1.5rem;
            background: #1F5E52;
            color: #fff;
            text-decoration: none;
            border-radius: 10px;
            font-weight: 600;
        }
        .empty-state .btn-back:hover {
            background: #155a4a;
        }

        @media (max-width: 768px) {
            .pending-container {
                padding: 1rem 0.8rem 3rem;
            }
            .page-header {
                padding: 1rem 1.2rem;
                flex-direction: column;
                align-items: flex-start;
            }
            .page-header .header-right .btn-back {
                width: 100%;
                justify-content: center;
            }
            .card-grid {
                grid-template-columns: 1fr 1fr;
            }
            .alert-info {
                flex-direction: column;
                text-align: center;
            }
            .alert-info .btn-delete-all {
                margin-left: 0;
                width: 100%;
            }
        }

        @media (max-width: 480px) {
            .card-grid {
                grid-template-columns: 1fr;
            }
            .page-header .header-left h2 {
                font-size: 1.2rem;
            }
        }
    </style>
</head>
<body>

<div class="pending-container">

    <!-- PAGE HEADER -->
    <div class="page-header">
        <div class="header-left">
            <h2>
                <i class="fas fa-clock" style="color:#ffc107;"></i>
                Postingan Pending
                <span class="badge"><?php echo $total_pending; ?></span>
            </h2>
            <p>Produk yang belum selesai pembayarannya. Batas waktu 10 menit sejak dibuat.</p>
        </div>
        <div class="header-right">
            <a href="index.php" class="btn-back">
                <i class="fas fa-arrow-left"></i>
                Kembali ke Marketplace
            </a>
        </div>
    </div>

    <!-- ALERT INFO -->
    <?php if ($total_pending > 0): ?>
    <div class="alert-info">
        <i class="fas fa-info-circle"></i>
        <span>
            <strong><?php echo $total_pending; ?></strong> produk menunggu pembayaran. 
            Batas waktu <strong>10 menit</strong> sejak dibuat — lewat dari itu akan <strong>terhapus otomatis</strong>. 
            Klik <strong>"Lanjutkan Bayar"</strong> untuk melanjutkan atau <strong>"Hapus"</strong> untuk membatalkan.
        </span>
        <button class="btn-delete-all" onclick="deleteAllPending()">
            <i class="fas fa-trash"></i> Hapus Semua
        </button>
    </div>
    <?php endif; ?>

    <!-- ========================================== -->
    <!-- DAFTAR POSTINGAN PENDING -->
    <!-- ========================================== -->
    <?php if ($total_pending > 0): ?>
    <div class="card-grid">
        <?php while ($post = mysqli_fetch_assoc($pending_data)): 
            $gambar_list = !empty($post['gambar']) ? explode(",", $post['gambar']) : [];
            $gambar_utama = !empty($gambar_list[0]) ? trim($gambar_list[0]) : '';
            $image_path = "../uploads/marketplace/" . $gambar_utama;
            $image_exists = !empty($gambar_utama) && file_exists($image_path);
            
            $created = date('d M Y H:i', strtotime($post['created_at']));
            $expiry_ms = (strtotime($post['created_at']) + 600) * 1000;
        ?>
        <div class="card-item">
            <div class="card-image">
                <?php if ($image_exists): ?>
                    <img src="../uploads/marketplace/<?php echo htmlspecialchars($gambar_utama); ?>" 
                         alt="<?php echo htmlspecialchars($post['judul']); ?>"
                         onerror="this.style.display='none';this.parentElement.querySelector('.no-image').style.display='flex';">
                <?php endif; ?>
                <div class="no-image" style="<?php echo $image_exists ? 'display:none;' : ''; ?>">
                    <i class="fas fa-image"></i>
                </div>
                <span class="status-badge"><i class="fas fa-clock"></i> Pending</span>
                <span class="time-badge"><i class="far fa-calendar-alt"></i> <?php echo $created; ?></span>
                <span class="countdown-badge" data-expiry="<?php echo $expiry_ms; ?>">
                    <i class="fas fa-hourglass-half"></i> <span class="countdown-text">10:00</span>
                </span>
            </div>
            <div class="card-body">
                <h5 class="title"><?php echo htmlspecialchars($post['judul']); ?></h5>
                <div class="meta">
                    <i class="fas fa-map-marker-alt"></i> <?php echo htmlspecialchars($post['lokasi']); ?>
                </div>
                <div class="meta">
                    <i class="fas fa-tag"></i> Rp <?php echo number_format($post['harga'], 0, ',', '.'); ?>
                </div>
                <div class="price">
                    <i class="fas fa-credit-card"></i> Admin: Rp 25.000
                </div>
                <div class="actions">
                    <a href="?action=pay&id=<?php echo $post['id']; ?>" class="btn-pay">
                        <i class="fas fa-credit-card"></i> Lanjutkan Bayar
                    </a>
                    <a href="?action=delete&id=<?php echo $post['id']; ?>" class="btn-delete" 
                       onclick="return confirm('Hapus postingan ini?')">
                        <i class="fas fa-trash"></i>
                    </a>
                </div>
            </div>
        </div>
        <?php endwhile; ?>
    </div>
    <?php else: ?>

    <!-- EMPTY STATE -->
    <div class="empty-state">
        <div class="icon">
            <i class="fas fa-check-circle" style="color:#28a745;"></i>
        </div>
        <h3>Tidak Ada Postingan Pending</h3>
        <p>Semua produk Anda sudah selesai diproses. Tidak ada produk yang menunggu pembayaran.</p>
        <a href="tambah.php" class="btn-back">
            <i class="fas fa-plus-circle"></i>
            Tambah Produk Baru
        </a>
    </div>
    <?php endif; ?>

</div>

<script>
function deleteAllPending() {
    if (confirm('⚠️ Hapus SEMUA postingan pending? Tindakan ini tidak dapat dibatalkan!')) {
        window.location.href = '?action=delete_all';
    }
}

// ============================================
// COUNTDOWN TIMER - BATAS BAYAR 10 MENIT
// ============================================
(function() {
    var badges = document.querySelectorAll('.countdown-badge');
    if (badges.length === 0) return;

    var reloadScheduled = false;

    function tick() {
        badges.forEach(function(badge) {
            var expiry = parseInt(badge.dataset.expiry, 10);
            var diff = Math.floor((expiry - Date.now()) / 1000);
            var label = badge.querySelector('.countdown-text');

            if (diff <= 0) {
                label.textContent = 'Habis';
                badge.classList.add('expired');
                if (!reloadScheduled) {
                    reloadScheduled = true;
                    setTimeout(function() { window.location.reload(); }, 1500);
                }
            } else {
                var m = Math.floor(diff / 60);
                var s = diff % 60;
                label.textContent = (m < 10 ? '0' + m : m) + ':' + (s < 10 ? '0' + s : s);
            }
        });
    }

    tick();
    setInterval(tick, 1000);
})();
</script>

<?php include "../includes/footer.php"; ?>
</body>
</html>