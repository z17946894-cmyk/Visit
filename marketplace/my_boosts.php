<?php
session_start();
include "../config/koneksi.php";
include "../includes/header.php";

// ========================================== //
// CEK LOGIN
// ========================================== //
if (!isset($_SESSION['id'])) {
    header("Location: ../loginn.php");
    exit;
}

$user_id = $_SESSION['id'];

// ========================================== //
// PROSES CANCEL BOOST (PENDING)
// ========================================== //
if (isset($_GET['action']) && $_GET['action'] == 'cancel' && isset($_GET['id'])) {
    $boost_id = (int)$_GET['id'];
    
    mysqli_query($conn, "
        UPDATE marketplace_boosts 
        SET status = 'dibatalkan' 
        WHERE id = '$boost_id' AND user_id = '$user_id' AND status = 'pending'
    ");
    
    echo "<script>
        alert('Pesanan berhasil dibatalkan!');
        window.location='my_boosts.php';
    </script>";
    exit;
}

// ========================================== //
// PROSES HAPUS BOOST (EXPIRED/CANCELLED)
// ========================================== //
if (isset($_GET['action']) && $_GET['action'] == 'delete' && isset($_GET['id'])) {
    $boost_id = (int)$_GET['id'];
    
    mysqli_query($conn, "
        DELETE FROM marketplace_boosts 
        WHERE id = '$boost_id' AND user_id = '$user_id' 
        AND status IN ('expired', 'dibatalkan')
    ");
    
    echo "<script>
        alert('Data berhasil dihapus!');
        window.location='my_boosts.php';
    </script>";
    exit;
}

// ========================================== //
// AMBIL DATA BOOSTS
// ========================================== //
$boosts_query = mysqli_query($conn, "
    SELECT 
        b.*,
        p.judul as post_title,
        p.id as post_id,
        p.is_premium
    FROM marketplace_boosts b
    LEFT JOIN marketplace_posts p ON b.post_id = p.id
    WHERE b.user_id = '$user_id'
    ORDER BY 
        CASE 
            WHEN b.status = 'aktif' THEN 1
            WHEN b.status = 'pending' THEN 2
            WHEN b.status = 'expired' THEN 3
            ELSE 4
        END,
        b.created_at DESC
");

// ========================================== //
// STATISTIK BOOSTS
// ========================================== //
$total_boosts = mysqli_num_rows($boosts_query);

$active_query = mysqli_query($conn, "
    SELECT COUNT(*) as total 
    FROM marketplace_boosts 
    WHERE user_id = '$user_id' AND status = 'aktif'
");
$active_data = mysqli_fetch_assoc($active_query);
$active_boosts = $active_data['total'];

$expired_query = mysqli_query($conn, "
    SELECT COUNT(*) as total 
    FROM marketplace_boosts 
    WHERE user_id = '$user_id' AND status = 'expired'
");
$expired_data = mysqli_fetch_assoc($expired_query);
$expired_boosts = $expired_data['total'];

$pending_query = mysqli_query($conn, "
    SELECT COUNT(*) as total 
    FROM marketplace_boosts 
    WHERE user_id = '$user_id' AND status = 'pending'
");
$pending_data = mysqli_fetch_assoc($pending_query);
$pending_boosts = $pending_data['total'];

// ========================================== //
// TAMPILKAN NOTIFIKASI
// ========================================== //
$notification = '';
if (isset($_GET['status'])) {
    if ($_GET['status'] == 'success') {
        $notification = '
            <div class="alert-success" style="
                background: #e8f5e9;
                border: 1px solid #a5d6a7;
                border-radius: 10px;
                padding: 1rem 1.25rem;
                margin-bottom: 1.5rem;
                display: flex;
                align-items: center;
                gap: 0.75rem;
                color: #2e7d32;
            ">
                <i class="fas fa-check-circle" style="font-size:1.5rem;color:#43a047;"></i>
                <div>
                    <strong>Pembayaran Berhasil!</strong> 
                    <span style="font-weight:400;">Boost Anda telah aktif. Selamat!</span>
                </div>
            </div>
        ';
    } elseif ($_GET['status'] == 'pending') {
        $notification = '
            <div class="alert-warning" style="
                background: #fff3e0;
                border: 1px solid #ffcc80;
                border-radius: 10px;
                padding: 1rem 1.25rem;
                margin-bottom: 1.5rem;
                display: flex;
                align-items: center;
                gap: 0.75rem;
                color: #e65100;
            ">
                <i class="fas fa-clock" style="font-size:1.5rem;color:#f57c00;"></i>
                <div>
                    <strong>Pembayaran Pending!</strong> 
                    <span style="font-weight:400;">Silakan selesaikan pembayaran Anda.</span>
                </div>
            </div>
        ';
    } elseif ($_GET['status'] == 'error') {
        $notification = '
            <div class="alert-error" style="
                background: #fce4ec;
                border: 1px solid #ef9a9a;
                border-radius: 10px;
                padding: 1rem 1.25rem;
                margin-bottom: 1.5rem;
                display: flex;
                align-items: center;
                gap: 0.75rem;
                color: #c62828;
            ">
                <i class="fas fa-times-circle" style="font-size:1.5rem;color:#e53935;"></i>
                <div>
                    <strong>Pembayaran Gagal!</strong> 
                    <span style="font-weight:400;">Silakan coba lagi atau hubungi support.</span>
                </div>
            </div>
        ';
    }
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>My Boosts - Visit Batam</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        /* ============================================ */
        /* FONTS */
        /* ============================================ */
        @import url('https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800&display=swap');

        /* ============================================ */
        /* GLOBAL RESET & DESIGN TOKENS */
        /* ============================================ */
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        .my-boosts-page {
            --bg: #FAFAF8;
            --ink: #1C1C1A;
            --ink-soft: #6B6B63;
            --line: #E7E4DC;
            --surface: #FFFFFF;
            --radius: 10px;
            --shadow-sm: 0 2px 8px rgba(0,0,0,0.06);
            --shadow-md: 0 8px 30px rgba(28, 28, 26, 0.07);
            --shadow-lg: 0 15px 50px rgba(28, 28, 26, 0.1);
            --transition: all 0.3s cubic-bezier(0.4, 0, 0.2, 1);

            font-family: 'Inter', sans-serif;
            color: var(--ink);
            max-width: 1200px;
            margin: 0 auto;
            padding: 2rem 1.5rem;
            min-height: 80vh;
            background: var(--bg);
        }

        /* ============================================ */
        /* PAGE HEADER */
        /* ============================================ */
        .my-boosts-page .page-header {
            margin-bottom: 2rem;
            padding-bottom: 1.5rem;
            border-bottom: 1px solid var(--line);
            display: flex;
            justify-content: space-between;
            align-items: flex-end;
            flex-wrap: wrap;
            gap: 1rem;
        }

        .my-boosts-page .page-header .header-left h1 {
            font-family: 'Inter', sans-serif;
            font-size: 2rem;
            font-weight: 800;
            color: var(--ink);
            margin: 0 0 0.5rem 0;
            letter-spacing: -1px;
            line-height: 1.2;
        }

        .my-boosts-page .page-header .header-left h1 .highlight {
            background: linear-gradient(135deg, #6c5ce7, #fd79a8);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            background-clip: text;
        }

        .my-boosts-page .page-header .header-left p {
            color: var(--ink-soft);
            font-size: 0.95rem;
            font-weight: 600;
            margin: 0;
        }

        .my-boosts-page .page-header .header-right .btn-boost-new {
            display: inline-block;
            background: linear-gradient(135deg, #6c5ce7, #a29bfe);
            color: #ffffff;
            font-size: 0.85rem;
            font-weight: 700;
            padding: 0.6rem 1.5rem;
            border-radius: 100px;
            text-decoration: none;
            transition: var(--transition);
            letter-spacing: 0.5px;
            border: none;
            cursor: pointer;
        }

        .my-boosts-page .page-header .header-right .btn-boost-new:hover {
            transform: translateY(-3px);
            box-shadow: 0 8px 25px rgba(108, 92, 231, 0.3);
        }

        .my-boosts-page .page-header .header-right .btn-boost-new i {
            margin-right: 0.5rem;
        }

        /* ============================================ */
        /* STATISTIK CARDS */
        /* ============================================ */
        .my-boosts-page .stats-grid {
            display: grid;
            grid-template-columns: repeat(4, 1fr);
            gap: 1rem;
            margin-bottom: 2rem;
        }

        .my-boosts-page .stat-card {
            background: var(--surface);
            border-radius: var(--radius);
            padding: 1.25rem 1.5rem;
            border: 1px solid var(--line);
            text-align: center;
            transition: var(--transition);
        }

        .my-boosts-page .stat-card:hover {
            transform: translateY(-4px);
            box-shadow: var(--shadow-sm);
        }

        .my-boosts-page .stat-card .stat-number {
            font-size: 2rem;
            font-weight: 800;
            color: var(--ink);
            display: block;
            line-height: 1.2;
        }

        .my-boosts-page .stat-card .stat-label {
            font-size: 0.85rem;
            color: var(--ink-soft);
            font-weight: 500;
        }

        .my-boosts-page .stat-card .stat-icon {
            font-size: 1.5rem;
            margin-bottom: 0.25rem;
            display: block;
        }

        .my-boosts-page .stat-card.total .stat-number { color: #6c5ce7; }
        .my-boosts-page .stat-card.active .stat-number { color: #00b894; }
        .my-boosts-page .stat-card.expired .stat-number { color: #e17055; }
        .my-boosts-page .stat-card.pending .stat-number { color: #fdcb6e; }

        /* ============================================ */
        /* TABLE WRAPPER */
        /* ============================================ */
        .my-boosts-page .table-wrapper {
            background: var(--surface);
            border-radius: var(--radius);
            border: 1px solid var(--line);
            overflow: hidden;
            margin-bottom: 2rem;
        }

        .my-boosts-page .table-wrapper .table-header {
            padding: 1rem 1.5rem;
            border-bottom: 1px solid var(--line);
            display: flex;
            justify-content: space-between;
            align-items: center;
            flex-wrap: wrap;
            gap: 0.75rem;
        }

        .my-boosts-page .table-wrapper .table-header h3 {
            font-size: 1.1rem;
            font-weight: 700;
            color: var(--ink);
            margin: 0;
        }

        .my-boosts-page .table-wrapper .table-header .badge-count {
            background: var(--bg);
            padding: 0.2rem 0.8rem;
            border-radius: 100px;
            font-size: 0.8rem;
            color: var(--ink-soft);
            font-weight: 600;
        }

        /* ============================================ */
        /* TABLE */
        /* ============================================ */
        .my-boosts-page .table-responsive {
            overflow-x: auto;
            -webkit-overflow-scrolling: touch;
        }

        .my-boosts-page table {
            width: 100%;
            border-collapse: collapse;
            font-size: 0.9rem;
        }

        .my-boosts-page table thead {
            background: var(--bg);
        }

        .my-boosts-page table th {
            padding: 0.75rem 1.25rem;
            text-align: left;
            font-weight: 600;
            color: var(--ink-soft);
            font-size: 0.75rem;
            text-transform: uppercase;
            letter-spacing: 0.5px;
            border-bottom: 1px solid var(--line);
        }

        .my-boosts-page table td {
            padding: 0.75rem 1.25rem;
            border-bottom: 1px solid var(--line);
            vertical-align: middle;
        }

        .my-boosts-page table tbody tr {
            transition: var(--transition);
        }

        .my-boosts-page table tbody tr:hover {
            background: var(--bg);
        }

        .my-boosts-page table tbody tr:last-child td {
            border-bottom: none;
        }

        /* ============================================ */
        /* BADGE STATUS */
        /* ============================================ */
        .my-boosts-page .badge-status {
            display: inline-block;
            padding: 0.2rem 0.8rem;
            border-radius: 100px;
            font-size: 0.7rem;
            font-weight: 700;
            text-transform: uppercase;
            letter-spacing: 0.3px;
        }

        .my-boosts-page .badge-status.aktif {
            background: #e8f5e9;
            color: #2e7d32;
        }

        .my-boosts-page .badge-status.expired {
            background: #fce4ec;
            color: #c62828;
        }

        .my-boosts-page .badge-status.pending {
            background: #fff3e0;
            color: #e65100;
            animation: pulse-pending 1.5s infinite;
        }

        @keyframes pulse-pending {
            0%, 100% { opacity: 1; }
            50% { opacity: 0.6; }
        }

        .my-boosts-page .badge-status.dibatalkan {
            background: #f5f5f5;
            color: #616161;
        }

        .my-boosts-page .badge-paket {
            display: inline-block;
            padding: 0.2rem 0.8rem;
            border-radius: 100px;
            font-size: 0.7rem;
            font-weight: 700;
            text-transform: uppercase;
            letter-spacing: 0.3px;
        }

        .my-boosts-page .badge-paket.bronze {
            background: #fff3e0;
            color: #bf6e30;
        }

        .my-boosts-page .badge-paket.silver {
            background: #e8eaf6;
            color: #3949ab;
        }

        .my-boosts-page .badge-paket.gold {
            background: #fff8e1;
            color: #f57f17;
        }

        .my-boosts-page .badge-paket.premium {
            background: #f3e5f5;
            color: #6a1b9a;
        }

        .my-boosts-page .badge-paket.featured {
            background: #e3f2fd;
            color: #0d47a1;
        }

        /* ============================================ */
        /* ACTION BUTTONS */
        /* ============================================ */
        .my-boosts-page .btn-action {
            display: inline-flex;
            align-items: center;
            gap: 0.3rem;
            padding: 0.3rem 0.8rem;
            border-radius: var(--radius);
            font-size: 0.75rem;
            font-weight: 600;
            text-decoration: none;
            transition: var(--transition);
            border: none;
            cursor: pointer;
        }

        .my-boosts-page .btn-action:hover {
            transform: translateY(-2px);
        }

        .my-boosts-page .btn-action.btn-pay {
            background: linear-gradient(135deg, #6c5ce7, #a29bfe);
            color: #fff;
        }

        .my-boosts-page .btn-action.btn-pay:hover {
            background: linear-gradient(135deg, #5a4bd1, #8b7fe0);
            box-shadow: 0 4px 15px rgba(108, 92, 231, 0.3);
        }

        .my-boosts-page .btn-action.btn-extend {
            background: #e8f5e9;
            color: #2e7d32;
        }

        .my-boosts-page .btn-action.btn-extend:hover {
            background: #2e7d32;
            color: #fff;
        }

        .my-boosts-page .btn-action.btn-cancel {
            background: #fce4ec;
            color: #c62828;
        }

        .my-boosts-page .btn-action.btn-cancel:hover {
            background: #c62828;
            color: #fff;
        }

        .my-boosts-page .btn-action.btn-view {
            background: #e3f2fd;
            color: #0d47a1;
        }

        .my-boosts-page .btn-action.btn-view:hover {
            background: #0d47a1;
            color: #fff;
        }

        .my-boosts-page .btn-action.btn-delete {
            background: #f5f5f5;
            color: #616161;
        }

        .my-boosts-page .btn-action.btn-delete:hover {
            background: #616161;
            color: #fff;
        }

        .my-boosts-page .btn-action i {
            font-size: 0.7rem;
        }

        /* ============================================ */
        /* EMPTY STATE */
        /* ============================================ */
        .my-boosts-page .empty-state {
            text-align: center;
            padding: 3rem 2rem;
            color: var(--ink-soft);
        }

        .my-boosts-page .empty-state .empty-icon {
            font-size: 4rem;
            color: var(--line);
            margin-bottom: 1rem;
        }

        .my-boosts-page .empty-state h4 {
            font-size: 1.2rem;
            color: var(--ink);
            margin-bottom: 0.5rem;
        }

        .my-boosts-page .empty-state p {
            max-width: 400px;
            margin: 0 auto 1.5rem;
            font-size: 0.95rem;
            line-height: 1.6;
        }

        .my-boosts-page .empty-state .btn-primary {
            display: inline-block;
            padding: 0.6rem 1.8rem;
            background: linear-gradient(135deg, #6c5ce7, #a29bfe);
            color: #fff;
            border-radius: 100px;
            text-decoration: none;
            font-weight: 700;
            transition: var(--transition);
        }

        .my-boosts-page .empty-state .btn-primary:hover {
            transform: translateY(-3px);
            box-shadow: 0 8px 25px rgba(108, 92, 231, 0.3);
        }

        /* ============================================ */
        /* RESPONSIVE */
        /* ============================================ */
        @media (max-width: 992px) {
            .my-boosts-page .stats-grid {
                grid-template-columns: repeat(2, 1fr);
            }
        }

        @media (max-width: 768px) {
            .my-boosts-page {
                padding: 1.25rem 1rem;
            }

            .my-boosts-page .page-header {
                flex-direction: column;
                align-items: flex-start;
            }

            .my-boosts-page .page-header .header-left h1 {
                font-size: 1.65rem;
            }

            .my-boosts-page .stats-grid {
                grid-template-columns: repeat(2, 1fr);
                gap: 0.75rem;
            }

            .my-boosts-page .stat-card {
                padding: 1rem;
            }

            .my-boosts-page .stat-card .stat-number {
                font-size: 1.5rem;
            }

            .my-boosts-page table th,
            .my-boosts-page table td {
                padding: 0.5rem 0.75rem;
                font-size: 0.8rem;
            }

            .my-boosts-page .table-wrapper .table-header {
                flex-direction: column;
                align-items: flex-start;
            }

            .my-boosts-page .btn-action {
                font-size: 0.65rem;
                padding: 0.2rem 0.5rem;
            }
            
            .my-boosts-page .btn-action span {
                display: none;
            }
        }

        @media (max-width: 480px) {
            .my-boosts-page .page-header .header-left h1 {
                font-size: 1.35rem;
            }

            .my-boosts-page .stats-grid {
                grid-template-columns: 1fr 1fr;
                gap: 0.5rem;
            }

            .my-boosts-page .stat-card .stat-number {
                font-size: 1.25rem;
            }

            .my-boosts-page .stat-card .stat-label {
                font-size: 0.7rem;
            }

            .my-boosts-page table th,
            .my-boosts-page table td {
                padding: 0.4rem 0.5rem;
                font-size: 0.7rem;
            }

            .my-boosts-page .badge-status,
            .my-boosts-page .badge-paket {
                font-size: 0.55rem;
                padding: 0.1rem 0.5rem;
            }

            .my-boosts-page .btn-action {
                font-size: 0.6rem;
                padding: 0.15rem 0.4rem;
            }
        }
    </style>
</head>
<body>

<div class="my-boosts-page">

    <!-- ========================================== -->
    <!-- PAGE HEADER -->
    <!-- ========================================== -->
    <div class="page-header">
        <div class="header-left">
            <h1>My <span class="highlight">Boosts</span></h1>
            <p>Kelola semua paket premium dan boost iklan Anda</p>
        </div>
        <div class="header-right">
            <a href="premium.php" class="btn-boost-new">
                <i class="fas fa-plus-circle"></i> Boost Baru
            </a>
        </div>
    </div>

    <!-- ========================================== -->
    <!-- TAMPILKAN NOTIFIKASI -->
    <!-- ========================================== -->
    <?php echo $notification; ?>

    <!-- ========================================== -->
    <!-- STATISTIK -->
    <!-- ========================================== -->
    <div class="stats-grid">
        <div class="stat-card total">
            <span class="stat-icon">📊</span>
            <span class="stat-number"><?php echo $total_boosts; ?></span>
            <span class="stat-label">Total Boost</span>
        </div>
        <div class="stat-card active">
            <span class="stat-icon">✅</span>
            <span class="stat-number"><?php echo $active_boosts; ?></span>
            <span class="stat-label">Aktif</span>
        </div>
        <div class="stat-card pending">
            <span class="stat-icon">⏳</span>
            <span class="stat-number"><?php echo $pending_boosts; ?></span>
            <span class="stat-label">Pending</span>
        </div>
        <div class="stat-card expired">
            <span class="stat-icon">⏰</span>
            <span class="stat-number"><?php echo $expired_boosts; ?></span>
            <span class="stat-label">Kadaluarsa</span>
        </div>
    </div>

    <!-- ========================================== -->
    <!-- TABLE BOOSTS -->
    <!-- ========================================== -->
    <div class="table-wrapper">
        <div class="table-header">
            <h3>Riwayat Boost</h3>
            <span class="badge-count"><?php echo $total_boosts; ?> item</span>
        </div>

        <?php if ($total_boosts > 0): ?>
        <div class="table-responsive">
            <table>
                <thead>
                    <tr>
                        <th>Iklan</th>
                        <th>Paket</th>
                        <th>Harga</th>
                        <th>Durasi</th>
                        <th>Mulai</th>
                        <th>Berakhir</th>
                        <th>Status</th>
                        <th>Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    <?php 
                    // Reset pointer untuk looping
                    mysqli_data_seek($boosts_query, 0);
                    while ($boost = mysqli_fetch_assoc($boosts_query)): 
                        $is_active = ($boost['status'] == 'aktif');
                        $is_expired = ($boost['status'] == 'expired');
                        $is_pending = ($boost['status'] == 'pending');
                        $is_cancelled = ($boost['status'] == 'dibatalkan');
                        
                        $paket_class = strtolower($boost['paket']);
                        $paket_class = str_replace(' ', '-', $paket_class);
                        
                        // Cek apakah sudah melewati tanggal berakhir
                        if ($is_active && strtotime($boost['tanggal_berakhir']) < time()) {
                            mysqli_query($conn, "
                                UPDATE marketplace_boosts 
                                SET status = 'expired' 
                                WHERE id = '{$boost['id']}'
                            ");
                            $is_active = false;
                            $is_expired = true;
                        }
                    ?>
                    <tr>
                        <td>
                            <strong><?php echo htmlspecialchars($boost['post_title'] ?? 'Iklan #' . $boost['post_id']); ?></strong>
                            <?php if ($boost['is_premium'] == '1'): ?>
                                <span class="badge-status aktif" style="font-size:0.55rem;padding:0.1rem 0.4rem;">Premium</span>
                            <?php endif; ?>
                        </td>
                        <td>
                            <span class="badge-paket <?php echo $paket_class; ?>">
                                <?php echo htmlspecialchars($boost['paket']); ?>
                            </span>
                        </td>
                        <td>Rp <?php echo number_format($boost['harga'], 0, ',', '.'); ?></td>
                        <td><?php echo $boost['durasi']; ?> hari</td>
                        <td><?php echo date('d M Y', strtotime($boost['tanggal_mulai'])); ?></td>
                        <td>
                            <?php echo date('d M Y', strtotime($boost['tanggal_berakhir'])); ?>
                            <?php if ($is_expired): ?>
                                <span class="badge-status expired" style="font-size:0.55rem;">Expired</span>
                            <?php endif; ?>
                        </td>
                        <td>
                            <?php if ($is_active): ?>
                                <span class="badge-status aktif">Aktif</span>
                            <?php elseif ($is_expired): ?>
                                <span class="badge-status expired">Kadaluarsa</span>
                            <?php elseif ($is_pending): ?>
                                <span class="badge-status pending">Pending</span>
                            <?php elseif ($is_cancelled): ?>
                                <span class="badge-status dibatalkan">Dibatalkan</span>
                            <?php else: ?>
                                <span class="badge-status"><?php echo $boost['status']; ?></span>
                            <?php endif; ?>
                        </td>
                        <td>
                            <div style="display:flex;gap:0.3rem;flex-wrap:wrap;">
                                <?php if ($is_pending): ?>
                                    <a href="payment_boost.php?order_id=<?php echo $boost['order_id']; ?>" 
                                       class="btn-action btn-pay">
                                        <i class="fas fa-credit-card"></i> <span>Bayar</span>
                                    </a>
                                    <a href="?action=cancel&id=<?php echo $boost['id']; ?>" 
                                       class="btn-action btn-cancel"
                                       onclick="return confirm('Batalkan pesanan ini?')">
                                        <i class="fas fa-times"></i> <span>Batal</span>
                                    </a>
                                <?php elseif ($is_active): ?>
                                    <a href="premium.php?post_id=<?php echo $boost['post_id']; ?>" 
                                       class="btn-action btn-extend">
                                        <i class="fas fa-clock"></i> <span>Perpanjang</span>
                                    </a>
                                <?php elseif ($is_expired || $is_cancelled): ?>
                                    <a href="premium.php?post_id=<?php echo $boost['post_id']; ?>" 
                                       class="btn-action btn-pay">
                                        <i class="fas fa-redo"></i> <span>Boost Ulang</span>
                                    </a>
                                    <?php if ($is_cancelled): ?>
                                        <a href="?action=delete&id=<?php echo $boost['id']; ?>" 
                                           class="btn-action btn-delete"
                                           onclick="return confirm('Hapus data ini?')">
                                            <i class="fas fa-trash"></i> <span>Hapus</span>
                                        </a>
                                    <?php endif; ?>
                                <?php endif; ?>
                                <a href="../marketplace/detail.php?id=<?php echo $boost['post_id']; ?>" 
                                   class="btn-action btn-view" target="_blank">
                                    <i class="fas fa-eye"></i> <span>Lihat</span>
                                </a>
                            </div>
                        </td>
                    </tr>
                    <?php endwhile; ?>
                </tbody>
            </table>
        </div>
        <?php else: ?>
            <!-- ========================================== -->
            <!-- EMPTY STATE -->
            <!-- ========================================== -->
            <div class="empty-state">
                <div class="empty-icon">🚀</div>
                <h4>Belum Ada Boost</h4>
                <p>Anda belum memiliki paket premium atau boost. Tingkatkan visibilitas iklan Anda sekarang!</p>
                <a href="premium.php" class="btn-primary">
                    <i class="fas fa-rocket"></i> Buat Boost Sekarang
                </a>
            </div>
        <?php endif; ?>
    </div>

    <!-- ========================================== -->
    <!-- FOOTER ACTIONS -->
    <!-- ========================================== -->
    <div style="display:flex;justify-content:center;gap:1rem;flex-wrap:wrap;padding-top:1rem;border-top:1px solid var(--line);">
        <a href="../marketplace/index.php" style="background:var(--surface);color:var(--ink);border:1px solid var(--line);padding:0.6rem 1.8rem;border-radius:100px;text-decoration:none;font-weight:700;font-size:0.9rem;transition:var(--transition);display:inline-flex;align-items:center;gap:0.5rem;">
            <i class="fas fa-store"></i> Ke Marketplace
        </a>
    </div>

</div>

<?php include "../includes/footer.php"; ?>
</body>
</html>