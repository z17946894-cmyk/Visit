<?php
session_start();
include "../config/koneksi.php";

if(!isset($_SESSION['id'])) {
    header("Location: ../loginn.php");
    exit();
}

if($_SESSION['role'] != 'admin') {
    header("Location: ../index.php");
    exit();
}

// Query untuk mendapatkan semua reviews dengan join users
$data = mysqli_query($conn, "
    SELECT 
        reviews.*,
        users.nama_lengkap as nama_user,
        users.email as email_user,
        users.foto as foto_user
    FROM reviews
    LEFT JOIN users ON reviews.user_id = users.id
    ORDER BY reviews.created_at DESC
");

// Hitung total data untuk sidebar dan statistik
$total_user = mysqli_num_rows(mysqli_query($conn, "SELECT * FROM users"));
$total_news = mysqli_num_rows(mysqli_query($conn, "SELECT * FROM news"));
$total_events = mysqli_num_rows(mysqli_query($conn, "SELECT * FROM events"));
$total_marketplace = mysqli_num_rows(mysqli_query($conn, "SELECT * FROM marketplace_posts"));
$total_pending_marketplace = mysqli_num_rows(mysqli_query($conn, "SELECT * FROM marketplace_posts WHERE status='pending'"));
$total_reviews = mysqli_num_rows($data);

// Hitung reviews berdasarkan rating
$total_rating_5 = mysqli_num_rows(mysqli_query($conn, "SELECT * FROM reviews WHERE rating=5"));
$total_rating_4 = mysqli_num_rows(mysqli_query($conn, "SELECT * FROM reviews WHERE rating=4"));
$total_rating_3 = mysqli_num_rows(mysqli_query($conn, "SELECT * FROM reviews WHERE rating=3"));
$total_rating_2 = mysqli_num_rows(mysqli_query($conn, "SELECT * FROM reviews WHERE rating=2"));
$total_rating_1 = mysqli_num_rows(mysqli_query($conn, "SELECT * FROM reviews WHERE rating=1"));

// Hitung rata-rata rating
$avg_rating = mysqli_fetch_array(mysqli_query($conn, "SELECT AVG(rating) AS avg FROM reviews"));
$average_rating = round($avg_rating['avg'] ?? 0, 1);

// Hitung berdasarkan status
$total_pending = mysqli_num_rows(mysqli_query($conn, "SELECT * FROM reviews WHERE status='pending'"));
$total_approved = mysqli_num_rows(mysqli_query($conn, "SELECT * FROM reviews WHERE status='approved'"));
$total_rejected = mysqli_num_rows(mysqli_query($conn, "SELECT * FROM reviews WHERE status='rejected'"));
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Reviews Management - Admin VISIT Batam</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
    
    <style>
        /* ============================================ */
        /* GLOBAL STYLE */
        /* ============================================ */
        * { margin: 0; padding: 0; box-sizing: border-box; }

        body {
            background: #f4f6f9 !important;
            color: #1a1a1a !important;
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            display: flex;
            min-height: 100vh;
        }

        /* ============================================ */
        /* SIDEBAR STYLES - IMPROVED */
        /* ============================================ */
        .sidebar {
            width: 260px;
            background: linear-gradient(180deg, #1a1a2e 0%, #16213e 100%);
            color: #fff;
            position: fixed;
            top: 0;
            left: 0;
            height: 100vh;
            overflow-y: auto;
            z-index: 1000;
            transition: all 0.3s cubic-bezier(0.4, 0, 0.2, 1);
            padding: 0;
            box-shadow: 2px 0 10px rgba(0,0,0,0.2);
        }

        /* Tombol Close Sidebar */
        .sidebar-close {
            display: none;
            position: absolute;
            top: 12px;
            right: 12px;
            background: rgba(255,255,255,0.1);
            border: none;
            color: #fff;
            width: 32px;
            height: 32px;
            border-radius: 50%;
            cursor: pointer;
            transition: all 0.3s ease;
            z-index: 10;
        }

        .sidebar-close:hover {
            background: rgba(255,255,255,0.2);
            transform: rotate(90deg);
        }

        .sidebar-close i {
            font-size: 1rem;
        }

        /* Sidebar Brand */
        .sidebar-brand {
            padding: 1.5rem 1.2rem 1rem;
            border-bottom: 1px solid rgba(255,255,255,0.06);
            display: flex;
            align-items: center;
            gap: 12px;
            position: sticky;
            top: 0;
            background: inherit;
            z-index: 5;
        }

        .sidebar-brand i {
            font-size: 1.8rem;
            color: #f7971e;
            filter: drop-shadow(0 2px 4px rgba(247, 151, 30, 0.3));
        }

        .sidebar-brand h5 {
            color: #fff;
            font-weight: 700;
            margin: 0;
            font-size: 1rem;
            letter-spacing: 0.5px;
        }

        .sidebar-brand small {
            color: rgba(255,255,255,0.4);
            font-size: 0.65rem;
            display: block;
            margin-top: -2px;
        }

        /* Sidebar Menu */
        .sidebar-menu {
            padding: 0.5rem 0 2rem;
            list-style: none;
            margin: 0;
        }

        .sidebar-menu .menu-label {
            font-size: 0.6rem;
            text-transform: uppercase;
            letter-spacing: 1.5px;
            color: rgba(255,255,255,0.25);
            padding: 0.8rem 1.2rem 0.3rem;
            font-weight: 700;
        }

        .sidebar-menu .nav-item {
            list-style: none;
        }

        .sidebar-menu .nav-link {
            display: flex;
            align-items: center;
            padding: 0.5rem 1.2rem;
            color: rgba(255,255,255,0.6);
            text-decoration: none;
            transition: all 0.25s ease;
            border-left: 3px solid transparent;
            gap: 12px;
            font-size: 0.82rem;
            position: relative;
        }

        .sidebar-menu .nav-link:hover {
            background: rgba(255,255,255,0.05);
            color: #fff;
            border-left-color: #f7971e;
        }

        .sidebar-menu .nav-link.active {
            background: rgba(247, 151, 30, 0.12);
            color: #f7971e;
            border-left-color: #f7971e;
        }

        .sidebar-menu .nav-link.active::after {
            content: '';
            position: absolute;
            right: 0;
            top: 50%;
            transform: translateY(-50%);
            width: 3px;
            height: 20px;
            background: #f7971e;
            border-radius: 3px 0 0 3px;
        }

        .sidebar-menu .nav-link i {
            width: 20px;
            font-size: 0.9rem;
            text-align: center;
            color: rgba(255,255,255,0.35);
            flex-shrink: 0;
            transition: all 0.3s ease;
        }

        .sidebar-menu .nav-link:hover i,
        .sidebar-menu .nav-link.active i {
            color: #f7971e;
        }

        .sidebar-menu .nav-link .nav-text {
            flex: 1;
        }

        .sidebar-menu .nav-link .badge {
            margin-left: auto;
            font-size: 0.6rem;
            padding: 0.15rem 0.5rem;
            border-radius: 20px;
            font-weight: 600;
            flex-shrink: 0;
        }

        .sidebar-menu .nav-link .badge.bg-warning {
            background: #f7971e !important;
            color: #fff;
        }

        .sidebar-menu .nav-link .badge.bg-danger {
            background: #ef4444 !important;
        }

        .sidebar-menu .nav-link .badge.bg-success {
            background: #22c55e !important;
        }

        .sidebar-menu .nav-link .badge.bg-info {
            background: #3b82f6 !important;
        }

        .sidebar-menu .nav-link .badge.bg-purple {
            background: #8b5cf6 !important;
        }

        /* Sidebar Footer */
        .sidebar-footer {
            padding: 1rem 1.2rem;
            border-top: 1px solid rgba(255,255,255,0.06);
            text-align: center;
            color: rgba(255,255,255,0.2);
            font-size: 0.65rem;
            position: sticky;
            bottom: 0;
            background: inherit;
        }

        /* Scrollbar */
        .sidebar::-webkit-scrollbar {
            width: 4px;
        }

        .sidebar::-webkit-scrollbar-thumb {
            background: rgba(255,255,255,0.15);
            border-radius: 10px;
        }

        .sidebar::-webkit-scrollbar-thumb:hover {
            background: rgba(255,255,255,0.25);
        }

        .sidebar::-webkit-scrollbar-track {
            background: transparent;
        }

        /* ============================================ */
        /* SIDEBAR OVERLAY */
        /* ============================================ */
        .sidebar-overlay {
            display: none;
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background: rgba(0,0,0,0.5);
            z-index: 999;
            backdrop-filter: blur(2px);
            transition: all 0.3s ease;
        }

        .sidebar-overlay.show {
            display: block;
            animation: fadeIn 0.3s ease;
        }

        @keyframes fadeIn {
            from { opacity: 0; }
            to { opacity: 1; }
        }

        /* ============================================ */
        /* MAIN CONTENT */
        /* ============================================ */
        .main-content {
            margin-left: 260px;
            flex: 1;
            min-height: 100vh;
            transition: margin-left 0.3s cubic-bezier(0.4, 0, 0.2, 1);
        }

        /* ============================================ */
        /* HEADER */
        /* ============================================ */
        .dashboard-header {
            background: #ffffff;
            padding: 1.2rem 2rem;
            border-bottom: 1px solid #e8e8e8;
            position: sticky;
            top: 0;
            z-index: 999;
            box-shadow: 0 1px 4px rgba(0,0,0,0.04);
        }

        .dashboard-header h2 {
            font-weight: 800;
            color: #1a1a1a;
            font-size: 1.4rem;
            letter-spacing: -0.5px;
            margin: 0;
        }

        .dashboard-header h2 i { color: #f7971e; }

        .dashboard-header .welcome-text {
            color: #666;
            font-size: 0.9rem;
            margin: 0;
        }

        .dashboard-header .welcome-text strong { color: #1a1a1a; }

        /* Sidebar Toggle Button */
        .sidebar-toggle {
            display: none;
            background: none;
            border: none;
            font-size: 1.3rem;
            color: #1a1a1a;
            padding: 0.4rem 0.6rem;
            margin-right: 0.8rem;
            border-radius: 8px;
            transition: all 0.3s ease;
            cursor: pointer;
        }

        .sidebar-toggle:hover {
            background: rgba(0,0,0,0.05);
        }

        .header-actions .btn {
            border-radius: 10px;
            font-size: 0.8rem;
            padding: 0.35rem 0.9rem;
        }

        .header-actions .btn-outline-dark {
            border-color: #e0e0e0;
            color: #333;
        }

        .header-actions .btn-outline-dark:hover {
            background: #f5f5f5;
            border-color: #ccc;
        }

        .header-actions .btn-dark {
            background: #1a1a2e;
            border-color: #1a1a2e;
        }

        .header-actions .btn-dark:hover {
            background: #2d2d4a;
            border-color: #2d2d4a;
        }

        /* ============================================ */
        /* CONTENT WRAPPER */
        /* ============================================ */
        .content-wrapper {
            padding: 1.8rem 2rem 2rem;
        }

        /* ============================================ */
        /* STATISTICS CARDS */
        /* ============================================ */
        .stat-card {
            background: #ffffff !important;
            border: 1px solid #e8e8e8 !important;
            border-radius: 14px !important;
            padding: 1.3rem 1.5rem;
            transition: all 0.3s ease;
            box-shadow: 0 2px 8px rgba(0,0,0,0.04);
            height: 100%;
        }

        .stat-card:hover {
            transform: translateY(-4px);
            box-shadow: 0 8px 30px rgba(0,0,0,0.08);
            border-color: #f7971e !important;
        }

        .stat-card .stat-icon {
            width: 44px;
            height: 44px;
            border-radius: 12px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 1.3rem;
            margin-bottom: 0.6rem;
        }

        .stat-card .stat-icon.blue { background: #ebf5ff; color: #0066cc; }
        .stat-card .stat-icon.green { background: #e6f9ed; color: #00a854; }
        .stat-card .stat-icon.orange { background: #fff3e6; color: #f7971e; }
        .stat-card .stat-icon.purple { background: #f0ebff; color: #7c3aed; }
        .stat-card .stat-icon.red { background: #fde8e8; color: #dc2626; }
        .stat-card .stat-icon.teal { background: #e6f7f7; color: #0d9488; }
        .stat-card .stat-icon.pink { background: #fce7f3; color: #db2777; }
        .stat-card .stat-icon.indigo { background: #e0e7ff; color: #4f46e5; }
        .stat-card .stat-icon.amber { background: #fef3c7; color: #d97706; }

        .stat-card .stat-number {
            font-size: 2rem;
            font-weight: 800;
            color: #1a1a1a;
            line-height: 1.2;
            margin-bottom: 0.15rem;
        }

        .stat-card .stat-label {
            font-size: 0.85rem;
            color: #666;
            font-weight: 500;
            margin: 0;
        }

        .stat-card .stat-change {
            font-size: 0.75rem;
            font-weight: 600;
            margin-top: 0.4rem;
        }

        .stat-card .stat-change.up { color: #00a854; }
        .stat-card .stat-change.down { color: #dc2626; }

        /* ============================================ */
        /* RATING STARS */
        /* ============================================ */
        .rating-stars {
            color: #f7971e;
            font-size: 0.9rem;
            letter-spacing: 1px;
        }

        .rating-stars .empty {
            color: #d1d5db;
        }

        /* ============================================ */
        /* TABLE STYLES */
        /* ============================================ */
        .section-title {
            font-size: 1.2rem;
            font-weight: 700;
            color: #1a1a1a;
            margin: 2rem 0 1.2rem;
            padding-bottom: 0.5rem;
            border-bottom: 2px solid #f0f0f0;
        }

        .section-title i { color: #f7971e; margin-right: 8px; }

        .table-custom {
            border-radius: 12px;
            overflow: hidden;
            border: 1px solid #e8e8e8;
            background: #fff;
        }

        .table-custom thead {
            background: #f8f9fa;
        }

        .table-custom thead th {
            font-weight: 600;
            font-size: 0.8rem;
            text-transform: uppercase;
            letter-spacing: 0.5px;
            border-bottom: 2px solid #e8e8e8;
            padding: 0.8rem 1rem;
            color: #1a1a1a;
        }

        .table-custom tbody td {
            padding: 0.8rem 1rem;
            border-bottom: 1px solid #f0f0f0;
            color: #1a1a1a;
            font-size: 0.9rem;
            vertical-align: middle;
        }

        .table-custom tbody tr:hover { background: #fafafa; }

        .table-custom .review-text {
            max-width: 250px;
            white-space: nowrap;
            overflow: hidden;
            text-overflow: ellipsis;
        }

        .table-custom .user-avatar {
            width: 40px;
            height: 40px;
            border-radius: 50%;
            object-fit: cover;
            background: #f3f4f6;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 1rem;
            color: #9ca3af;
            flex-shrink: 0;
        }

        .table-custom .user-avatar img {
            width: 100%;
            height: 100%;
            border-radius: 50%;
            object-fit: cover;
        }

        /* Status Badge */
        .status-badge {
            padding: 0.25rem 0.75rem;
            border-radius: 20px;
            font-size: 0.75rem;
            font-weight: 600;
            display: inline-block;
        }

        .status-badge.pending {
            background: #fef3c7;
            color: #92400e;
        }

        .status-badge.approved {
            background: #d1fae5;
            color: #065f46;
        }

        .status-badge.rejected {
            background: #fee2e2;
            color: #991b1b;
        }

        /* Button Action */
        .btn-action {
            border-radius: 8px;
            font-size: 0.75rem;
            padding: 0.25rem 0.75rem;
            margin: 0 2px;
        }

        .btn-action.btn-info {
            background: #e0e7ff;
            border-color: #e0e7ff;
            color: #3730a3;
        }

        .btn-action.btn-info:hover {
            background: #c7d2fe;
            border-color: #c7d2fe;
        }

        .btn-action.btn-success {
            background: #d1fae5;
            border-color: #d1fae5;
            color: #065f46;
        }

        .btn-action.btn-success:hover {
            background: #a7f3d0;
            border-color: #a7f3d0;
        }

        .btn-action.btn-danger {
            background: #fee2e2;
            border-color: #fee2e2;
            color: #991b1b;
        }

        .btn-action.btn-danger:hover {
            background: #fecaca;
            border-color: #fecaca;
        }

        .btn-action i {
            margin-right: 4px;
        }

        /* ============================================ */
        /* RATING DISTRIBUTION CARD */
        /* ============================================ */
        .progress {
            height: 8px;
            border-radius: 4px;
            background-color: #f3f4f6;
        }

        /* ============================================ */
        /* FOOTER */
        /* ============================================ */
        .dashboard-footer {
            text-align: center;
            padding: 1.5rem 0 0.5rem;
            border-top: 1px solid #e8e8e8;
            color: #999;
            font-size: 0.8rem;
            margin-top: 2rem;
        }

        /* ============================================ */
        /* RESPONSIVE */
        /* ============================================ */
        @media (max-width: 992px) {
            .sidebar {
                transform: translateX(-100%);
                width: 280px;
                border-radius: 0 16px 16px 0;
            }

            .sidebar.show {
                transform: translateX(0);
                animation: slideIn 0.3s cubic-bezier(0.4, 0, 0.2, 1);
            }

            .sidebar-close {
                display: block;
            }

            @keyframes slideIn {
                from {
                    transform: translateX(-100%);
                    opacity: 0;
                }
                to {
                    transform: translateX(0);
                    opacity: 1;
                }
            }

            .main-content {
                margin-left: 0 !important;
            }

            .sidebar-toggle {
                display: block !important;
            }

            .dashboard-header {
                padding: 1rem 1.5rem;
            }

            .dashboard-header h2 { font-size: 1.2rem; }
            .content-wrapper { padding: 1.2rem 1.5rem; }
        }

        @media (min-width: 993px) {
            .sidebar {
                transform: translateX(0) !important;
            }
            
            .sidebar-close {
                display: none !important;
            }
        }

        @media (max-width: 768px) {
            .stat-card .stat-number { font-size: 1.6rem; }
            .dashboard-header .welcome-text { font-size: 0.8rem; }
            .dashboard-header .header-actions .btn {
                font-size: 0.7rem;
                padding: 0.25rem 0.6rem;
            }
            
            .table-responsive {
                font-size: 0.8rem;
            }
            
            .table-custom thead th,
            .table-custom tbody td {
                padding: 0.5rem 0.6rem;
            }

            .table-custom .review-text {
                max-width: 120px;
            }

            .table-custom .user-avatar {
                width: 32px;
                height: 32px;
                font-size: 0.8rem;
            }

            .btn-action {
                font-size: 0.65rem;
                padding: 0.15rem 0.4rem;
                margin: 0 1px;
            }

            .rating-stars {
                font-size: 0.75rem;
            }

            .status-badge {
                font-size: 0.65rem;
                padding: 0.15rem 0.5rem;
            }
        }

        @media (max-width: 576px) {
            .content-wrapper { padding: 0.8rem 0.8rem 1.5rem; }
            .stat-card { padding: 0.8rem 1rem; }
            .stat-card .stat-number { font-size: 1.3rem; }
            .stat-card .stat-icon {
                width: 36px;
                height: 36px;
                font-size: 1rem;
            }
            .dashboard-header {
                padding: 0.8rem 1rem;
            }
            .dashboard-header h2 { font-size: 1rem; }
            .dashboard-header .welcome-text { font-size: 0.7rem; }
            
            .btn-action {
                font-size: 0.6rem;
                padding: 0.1rem 0.3rem;
                margin: 0 1px;
            }

            .table-custom .review-text {
                max-width: 80px;
            }

            .table-custom .user-avatar {
                width: 28px;
                height: 28px;
                font-size: 0.7rem;
            }

            .rating-stars {
                font-size: 0.65rem;
            }

            .status-badge {
                font-size: 0.55rem;
                padding: 0.1rem 0.4rem;
            }
        }
    </style>
</head>

<body>

<!-- ============================================ -->
<!-- SIDEBAR OVERLAY (Mobile) -->
<!-- ============================================ -->
<div class="sidebar-overlay" id="sidebarOverlay"></div>

<!-- ============================================ -->
<!-- SIDEBAR -->
<!-- ============================================ -->
<div class="sidebar" id="sidebar">
    <!-- Tombol Close untuk Mobile -->
    <button class="sidebar-close" id="sidebarClose">
        <i class="fas fa-times"></i>
    </button>

    <div class="sidebar-brand">
        <i class="fas fa-map-marked-alt"></i>
        <div>
            <h5>VISIT Batam</h5>
            <small>Administrator Panel</small>
        </div>
    </div>

    <ul class="sidebar-menu">
        <!-- ===== MAIN ===== -->
        <li class="menu-label">Main</li>
        <li class="nav-item">
            <a href="dashboard.php" class="nav-link">
                <i class="fas fa-th-large"></i> 
                <span class="nav-text">Dashboard</span>
            </a>
        </li>

        <!-- ===== USER MANAGEMENT ===== -->
        <li class="menu-label">User Management</li>
        <li class="nav-item">
            <a href="verifikasi_seller.php" class="nav-link">
                <i class="fas fa-user-check"></i> 
                <span class="nav-text">Verifikasi Seller</span>
                <span class="badge bg-warning"><?php echo number_format($total_pending_marketplace); ?></span>
            </a>
        </li>
        <li class="nav-item">
            <a href="users.php" class="nav-link">
                <i class="fas fa-users"></i> 
                <span class="nav-text">Users</span>
                <span class="badge bg-info"><?php echo number_format($total_user); ?></span>
            </a>
        </li>

        <!-- ===== CONTENT MANAGEMENT ===== -->
        <li class="menu-label">Content</li>
        <li class="nav-item">
            <a href="news.php" class="nav-link">
                <i class="fas fa-newspaper"></i> 
                <span class="nav-text">News</span>
                <span class="badge bg-info"><?php echo number_format($total_news); ?></span>
            </a>
        </li>
        <li class="nav-item">
            <a href="events.php" class="nav-link">
                <i class="fas fa-calendar-alt"></i> 
                <span class="nav-text">Events</span>
                <span class="badge bg-info"><?php echo number_format($total_events); ?></span>
            </a>
        </li>
        <li class="nav-item">
            <a href="guide.php" class="nav-link">
                <i class="fas fa-map-marked-alt"></i> 
                <span class="nav-text">Guide & Wisata</span>
            </a>
        </li>
        <li class="nav-item">
            <a href="banner.php" class="nav-link">
                <i class="fas fa-image"></i> 
                <span class="nav-text">Banner</span>
            </a>
        </li>

        <!-- ===== BUSINESS DIRECTORY ===== -->
        <li class="menu-label">Business</li>
        <li class="nav-item">
            <a href="business.php" class="nav-link">
                <i class="fas fa-building"></i> 
                <span class="nav-text">Business Directory</span>
            </a>
        </li>

        <!-- ===== MARKETPLACE ===== -->
        <li class="menu-label">Marketplace</li>
        <li class="nav-item">
            <a href="marketplace.php" class="nav-link">
                <i class="fas fa-store"></i> 
                <span class="nav-text">Marketplace</span>
                <span class="badge bg-info"><?php echo number_format($total_marketplace); ?></span>
            </a>
        </li>

        <!-- ===== UMKM ===== -->
        <li class="menu-label">UMKM</li>
        <li class="nav-item">
            <a href="umkm_brand.php" class="nav-link">
                <i class="fas fa-handshake"></i> 
                <span class="nav-text">Brands</span>
            </a>
        </li>
        <li class="nav-item">
            <a href="umkm_product.php" class="nav-link">
                <i class="fas fa-boxes"></i> 
                <span class="nav-text">Products</span>
            </a>
        </li>

        <!-- ===== BAZAAR ===== -->
        <li class="menu-label">Bazaar</li>
        <li class="nav-item">
            <a href="bazaar.php" class="nav-link">
                <i class="fas fa-store-alt"></i> 
                <span class="nav-text">Bazaars</span>
            </a>
        </li>
        <li class="nav-item">
            <a href="bazaar_registrations.php" class="nav-link">
                <i class="fas fa-user-plus"></i> 
                <span class="nav-text">Registrations</span>
            </a>
        </li>

        <!-- ===== INVESTMENT ===== -->
        <li class="menu-label">Investment</li>
        <li class="nav-item">
            <a href="investment.php" class="nav-link">
                <i class="fas fa-chart-line"></i> 
                <span class="nav-text">Requests</span>
            </a>
        </li>

        <!-- ===== SUBSCRIPTION ===== -->
        <li class="menu-label">Subscription</li>
        <li class="nav-item">
            <a href="subscriptions.php" class="nav-link">
                <i class="fas fa-crown"></i> 
                <span class="nav-text">Subscriptions</span>
            </a>
        </li>

        <!-- ===== PAYMENTS ===== -->
        <li class="menu-label">Payments</li>
        <li class="nav-item">
            <a href="payments.php" class="nav-link">
                <i class="fas fa-credit-card"></i> 
                <span class="nav-text">Payments</span>
            </a>
        </li>

        <!-- ===== SERVICES ===== -->
        <li class="menu-label">Services</li>
        <li class="nav-item">
            <a href="lost_found.php" class="nav-link">
                <i class="fas fa-search"></i> 
                <span class="nav-text">Lost & Found</span>
            </a>
        </li>
        <li class="nav-item">
            <a href="reviews.php" class="nav-link active">
                <i class="fas fa-star"></i> 
                <span class="nav-text">Reviews</span>
                <span class="badge bg-info"><?php echo number_format($total_reviews); ?></span>
            </a>
        </li>

        <!-- ===== REPORTS ===== -->
        <li class="menu-label">Reports</li>
        <li class="nav-item">
            <a href="reports.php" class="nav-link">
                <i class="fas fa-flag"></i> 
                <span class="nav-text">Reports</span>
            </a>
        </li>

        <!-- ===== SYSTEM ===== -->
        <li class="menu-label">System</li>
        <li class="nav-item">
            <a href="activity_logs.php" class="nav-link">
                <i class="fas fa-history"></i> 
                <span class="nav-text">Activity Logs</span>
            </a>
        </li>
        <li class="nav-item">
            <a href="notifications.php" class="nav-link">
                <i class="fas fa-bell"></i> 
                <span class="nav-text">Notifications</span>
            </a>
        </li>
        <li class="nav-item">
            <a href="map.php" class="nav-link">
                <i class="fas fa-map"></i> 
                <span class="nav-text">Map Management</span>
            </a>
        </li>
        <li class="nav-item">
            <a href="roles.php" class="nav-link">
                <i class="fas fa-user-shield"></i> 
                <span class="nav-text">Roles</span>
            </a>
        </li>

        <!-- ===== ACCOUNT ===== -->
        <li class="menu-label">Account</li>
        <li class="nav-item">
            <a href="logout.php" class="nav-link" style="color: #ef4444;">
                <i class="fas fa-sign-out-alt" style="color: #ef4444;"></i> 
                <span class="nav-text">Logout</span>
            </a>
        </li>
    </ul>

    <!-- Sidebar Footer -->
    <div class="sidebar-footer">
        <small>VISIT Batam v2.0</small>
    </div>
</div>

<!-- ============================================ -->
<!-- MAIN CONTENT -->
<!-- ============================================ -->
<div class="main-content">

    <!-- ============================================ -->
    <!-- HEADER -->
    <!-- ============================================ -->
    <div class="dashboard-header">
        <div class="d-flex align-items-center justify-content-between">
            <div class="d-flex align-items-center">
                <button class="sidebar-toggle" id="sidebarToggle">
                    <i class="fas fa-bars"></i>
                </button>
                <div>
                    <h2>
                        <i class="fas fa-star"></i> 
                        Reviews Management
                    </h2>
                    <p class="welcome-text">
                        <i class="fas fa-user-circle"></i> 
                        Selamat Datang, <strong><?php echo htmlspecialchars($_SESSION['nama']); ?></strong>
                        <span class="badge bg-light text-dark ms-2">
                            <i class="fas fa-shield-alt"></i> Administrator
                        </span>
                    </p>
                </div>
            </div>
            <div class="header-actions d-none d-sm-block">
                <a href="../index.php" class="btn btn-outline-dark btn-sm me-2">
                    <i class="fas fa-globe"></i> Website
                </a>
                <button onclick="location.reload()" class="btn btn-dark btn-sm me-2">
                    <i class="fas fa-sync-alt"></i> Refresh
                </button>
                <a href="logout.php" class="btn btn-dark btn-sm">
                    <i class="fas fa-sign-out-alt"></i> Logout
                </a>
            </div>
        </div>
    </div>

    <!-- ============================================ -->
    <!-- CONTENT WRAPPER -->
    <!-- ============================================ -->
    <div class="content-wrapper">

        <!-- ============================================ -->
        <!-- STATISTICS CARDS -->
        <!-- ============================================ -->
        <div class="row g-3 g-md-4">

            <div class="col-lg-3 col-md-6">
                <div class="stat-card">
                    <div class="stat-icon blue"><i class="fas fa-star"></i></div>
                    <div class="stat-number"><?php echo number_format($total_reviews); ?></div>
                    <p class="stat-label">Total Reviews</p>
                    <div class="stat-change up"><i class="fas fa-arrow-up"></i> Semua</div>
                </div>
            </div>

            <div class="col-lg-3 col-md-6">
                <div class="stat-card">
                    <div class="stat-icon amber"><i class="fas fa-star-half-alt"></i></div>
                    <div class="stat-number"><?php echo $average_rating; ?></div>
                    <p class="stat-label">Rata-rata Rating</p>
                    <div class="stat-change up">
                        <i class="fas fa-star" style="color:#f7971e;"></i>
                        <?php echo number_format($average_rating, 1); ?> / 5.0
                    </div>
                </div>
            </div>

            <div class="col-lg-3 col-md-6">
                <div class="stat-card">
                    <div class="stat-icon orange"><i class="fas fa-clock"></i></div>
                    <div class="stat-number"><?php echo number_format($total_pending); ?></div>
                    <p class="stat-label">Pending</p>
                    <div class="stat-change down"><i class="fas fa-arrow-down"></i> Menunggu</div>
                </div>
            </div>

            <div class="col-lg-3 col-md-6">
                <div class="stat-card">
                    <div class="stat-icon green"><i class="fas fa-check-circle"></i></div>
                    <div class="stat-number"><?php echo number_format($total_approved); ?></div>
                    <p class="stat-label">Approved</p>
                    <div class="stat-change up"><i class="fas fa-arrow-up"></i> Disetujui</div>
                </div>
            </div>

        </div>

        <!-- ============================================ -->
        <!-- REVIEWS TABLE -->
        <!-- ============================================ -->
        <div class="section-title">
            <i class="fas fa-list"></i> Daftar Reviews
            <span class="badge bg-light text-dark ms-2"><?php echo $total_reviews; ?> reviews</span>
            <div class="float-end">
                <span class="badge bg-warning me-1">Pending: <?php echo $total_pending; ?></span>
                <span class="badge bg-success me-1">Approved: <?php echo $total_approved; ?></span>
                <span class="badge bg-danger">Rejected: <?php echo $total_rejected; ?></span>
            </div>
        </div>

        <div class="table-responsive">
            <table class="table table-custom">
                <thead>
                    <tr>
                        <th>ID</th>
                        <th>User</th>
                        <th>Rating</th>
                        <th>Review</th>
                        <th>Status</th>
                        <th>Tanggal</th>
                        <th class="text-center">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if(mysqli_num_rows($data) > 0): ?>
                        <?php while($row = mysqli_fetch_array($data)): ?>
                        <tr>
                            <td>
                                <span class="fw-bold">#<?php echo $row['id']; ?></span>
                            </td>
                            <td>
                                <div class="d-flex align-items-center gap-2">
                                    <div class="user-avatar">
                                        <?php if(!empty($row['foto_user']) && file_exists("../uploads/users/" . $row['foto_user'])): ?>
                                            <img src="../uploads/users/<?php echo $row['foto_user']; ?>" 
                                                 alt="<?php echo htmlspecialchars($row['nama_user']); ?>"
                                                 onerror="this.style.display='none'; this.parentElement.innerHTML='<i class=\'fas fa-user\'></i>'">
                                        <?php else: ?>
                                            <i class="fas fa-user"></i>
                                        <?php endif; ?>
                                    </div>
                                    <div>
                                        <strong><?php echo htmlspecialchars($row['nama_user'] ?? 'Guest'); ?></strong>
                                        <br>
                                        <small class="text-muted">
                                            <i class="fas fa-envelope me-1"></i>
                                            <?php echo htmlspecialchars($row['email_user'] ?? '-'); ?>
                                        </small>
                                    </div>
                                </div>
                            </td>
                            <td>
                                <div class="rating-stars">
                                    <?php for($i = 1; $i <= 5; $i++): ?>
                                        <?php if($i <= $row['rating']): ?>
                                            <i class="fas fa-star"></i>
                                        <?php else: ?>
                                            <i class="fas fa-star empty"></i>
                                        <?php endif; ?>
                                    <?php endfor; ?>
                                    <span class="text-muted ms-1" style="font-size:0.7rem;">
                                        (<?php echo $row['rating']; ?>/5)
                                    </span>
                                </div>
                            </td>
                            <td>
                                <div class="review-text" title="<?php echo htmlspecialchars($row['review'] ?? ''); ?>">
                                    <?php echo htmlspecialchars($row['review'] ?? '-'); ?>
                                </div>
                            </td>
                            <td>
                                <span class="status-badge <?php echo $row['status']; ?>">
                                    <i class="fas fa-<?php echo $row['status'] == 'pending' ? 'clock' : ($row['status'] == 'approved' ? 'check-circle' : 'times-circle'); ?> me-1"></i>
                                    <?php echo ucfirst($row['status']); ?>
                                </span>
                            </td>
                            <td>
                                <i class="far fa-calendar-alt me-1 text-muted"></i>
                                <?php echo date('d M Y', strtotime($row['created_at'])); ?>
                            </td>
                            <td class="text-center">
                                <a href="review_detail.php?id=<?php echo $row['id']; ?>" 
                                   class="btn btn-action btn-info">
                                    <i class="fas fa-eye"></i> Detail
                                </a>
                                
                                <?php if($row['status'] == 'pending'): ?>
                                    <a href="review_approve.php?id=<?php echo $row['id']; ?>" 
                                       class="btn btn-action btn-success"
                                       onclick="return confirm('Apakah Anda yakin ingin menyetujui review ini?')">
                                        <i class="fas fa-check"></i> Approve
                                    </a>
                                    <a href="review_reject.php?id=<?php echo $row['id']; ?>" 
                                       class="btn btn-action btn-danger"
                                       onclick="return confirm('Apakah Anda yakin ingin menolak review ini?')">
                                        <i class="fas fa-times"></i> Reject
                                    </a>
                                <?php endif; ?>
                            </td>
                        </tr>
                        <?php endwhile; ?>
                    <?php else: ?>
                        <tr>
                            <td colspan="7" class="text-center py-4 text-muted">
                                <i class="fas fa-star fa-3x d-block mb-3"></i>
                                <h5>Belum ada review</h5>
                                <p class="mb-0">Belum ada review yang masuk</p>
                            </td>
                        </tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>

        <!-- ============================================ -->
        <!-- RATING DISTRIBUTION -->
        <!-- ============================================ -->
        <div class="section-title mt-4">
            <i class="fas fa-chart-bar"></i> Distribusi Rating
            <span class="badge bg-light text-dark ms-2"><?php echo $total_reviews; ?> total</span>
        </div>

        <div class="row g-3 g-md-4">
            <div class="col-md-7">
                <div class="card border-0 shadow-sm">
                    <div class="card-body">
                        <div class="d-flex align-items-center gap-2 mb-2">
                            <div style="min-width:80px;">
                                <i class="fas fa-star" style="color:#f7971e;"></i>
                                <span class="fw-bold ms-1">5</span>
                            </div>
                            <div class="progress flex-grow-1">
                                <div class="progress-bar bg-success" style="width:<?php echo $total_reviews > 0 ? ($total_rating_5/$total_reviews)*100 : 0; ?>%;"></div>
                            </div>
                            <span class="badge bg-light text-dark ms-2" style="min-width:45px; text-align:center;"><?php echo number_format($total_rating_5); ?></span>
                        </div>

                        <div class="d-flex align-items-center gap-2 mb-2">
                            <div style="min-width:80px;">
                                <i class="fas fa-star" style="color:#f7971e;"></i>
                                <span class="fw-bold ms-1">4</span>
                            </div>
                            <div class="progress flex-grow-1">
                                <div class="progress-bar bg-primary" style="width:<?php echo $total_reviews > 0 ? ($total_rating_4/$total_reviews)*100 : 0; ?>%;"></div>
                            </div>
                            <span class="badge bg-light text-dark ms-2" style="min-width:45px; text-align:center;"><?php echo number_format($total_rating_4); ?></span>
                        </div>

                        <div class="d-flex align-items-center gap-2 mb-2">
                            <div style="min-width:80px;">
                                <i class="fas fa-star" style="color:#f7971e;"></i>
                                <span class="fw-bold ms-1">3</span>
                            </div>
                            <div class="progress flex-grow-1">
                                <div class="progress-bar bg-info" style="width:<?php echo $total_reviews > 0 ? ($total_rating_3/$total_reviews)*100 : 0; ?>%;"></div>
                            </div>
                            <span class="badge bg-light text-dark ms-2" style="min-width:45px; text-align:center;"><?php echo number_format($total_rating_3); ?></span>
                        </div>

                        <div class="d-flex align-items-center gap-2 mb-2">
                            <div style="min-width:80px;">
                                <i class="fas fa-star" style="color:#f7971e;"></i>
                                <span class="fw-bold ms-1">2</span>
                            </div>
                            <div class="progress flex-grow-1">
                                <div class="progress-bar bg-warning" style="width:<?php echo $total_reviews > 0 ? ($total_rating_2/$total_reviews)*100 : 0; ?>%;"></div>
                            </div>
                            <span class="badge bg-light text-dark ms-2" style="min-width:45px; text-align:center;"><?php echo number_format($total_rating_2); ?></span>
                        </div>

                        <div class="d-flex align-items-center gap-2">
                            <div style="min-width:80px;">
                                <i class="fas fa-star" style="color:#f7971e;"></i>
                                <span class="fw-bold ms-1">1</span>
                            </div>
                            <div class="progress flex-grow-1">
                                <div class="progress-bar bg-danger" style="width:<?php echo $total_reviews > 0 ? ($total_rating_1/$total_reviews)*100 : 0; ?>%;"></div>
                            </div>
                            <span class="badge bg-light text-dark ms-2" style="min-width:45px; text-align:center;"><?php echo number_format($total_rating_1); ?></span>
                        </div>

                        <div class="mt-3 pt-2 border-top">
                            <small class="text-muted">
                                <i class="fas fa-info-circle me-1"></i>
                                Total: <?php echo number_format($total_reviews); ?> review | 
                                Rata-rata: <strong><?php echo $average_rating; ?></strong> / 5.0
                            </small>
                        </div>
                    </div>
                </div>
            </div>
            <div class="col-md-5">
                <div class="card border-0 shadow-sm h-100">
                    <div class="card-body d-flex flex-column align-items-center justify-content-center">
                        <div class="text-center">
                            <div style="font-size:4rem; font-weight:800; color:#f7971e;">
                                <?php echo $average_rating; ?>
                            </div>
                            <div class="rating-stars mb-2" style="font-size:1.8rem;">
                                <?php 
                                $full_stars = floor($average_rating);
                                $half_star = ($average_rating - $full_stars) >= 0.5;
                                for($i = 1; $i <= 5; $i++): ?>
                                    <?php if($i <= $full_stars): ?>
                                        <i class="fas fa-star"></i>
                                    <?php elseif($half_star && $i == $full_stars + 1): ?>
                                        <i class="fas fa-star-half-alt"></i>
                                    <?php else: ?>
                                        <i class="fas fa-star empty"></i>
                                    <?php endif; ?>
                                <?php endfor; ?>
                            </div>
                            <p class="text-muted">
                                dari <?php echo number_format($total_reviews); ?> review
                            </p>
                            <div class="mt-2">
                                <span class="badge bg-success me-1">5★ <?php echo $total_rating_5; ?></span>
                                <span class="badge bg-primary me-1">4★ <?php echo $total_rating_4; ?></span>
                                <span class="badge bg-info me-1">3★ <?php echo $total_rating_3; ?></span>
                                <span class="badge bg-warning me-1">2★ <?php echo $total_rating_2; ?></span>
                                <span class="badge bg-danger">1★ <?php echo $total_rating_1; ?></span>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- ============================================ -->
        <!-- FOOTER -->
        <!-- ============================================ -->
        <div class="dashboard-footer">
            <p class="mb-0">
                <i class="fas fa-code"></i> Reviews Management VISIT Batam 
                &copy; <?php echo date('Y'); ?> 
                <span class="mx-2">|</span> 
                <i class="fas fa-star"></i> Total Reviews: <?php echo number_format($total_reviews); ?>
                <span class="mx-2">|</span> 
                <i class="fas fa-star" style="color:#f7971e;"></i> 
                Rating: <?php echo $average_rating; ?> / 5.0
                <span class="mx-2">|</span>
                <i class="fas fa-calendar-alt"></i>
                <?php echo date('d F Y H:i:s'); ?> WIB
            </p>
        </div>

    </div>
    <!-- END content-wrapper -->

</div>
<!-- END main-content -->

<!-- ============================================ -->
<!-- SCRIPTS -->
<!-- ============================================ -->
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>

<script>
    // ============================================ //
    // SIDEBAR TOGGLE
    // ============================================ //

    // Toggle sidebar untuk mobile
    const sidebarToggle = document.getElementById('sidebarToggle');
    const sidebar = document.getElementById('sidebar');
    const sidebarOverlay = document.getElementById('sidebarOverlay');
    const sidebarClose = document.getElementById('sidebarClose');

    if (sidebarToggle) {
        sidebarToggle.addEventListener('click', function(e) {
            e.stopPropagation();
            sidebar.classList.toggle('show');
            sidebarOverlay.classList.toggle('show');
            document.body.style.overflow = sidebar.classList.contains('show') ? 'hidden' : '';
        });
    }

    // Close dengan overlay
    if (sidebarOverlay) {
        sidebarOverlay.addEventListener('click', function() {
            sidebar.classList.remove('show');
            sidebarOverlay.classList.remove('show');
            document.body.style.overflow = '';
        });
    }

    // Close dengan tombol close
    if (sidebarClose) {
        sidebarClose.addEventListener('click', function() {
            sidebar.classList.remove('show');
            sidebarOverlay.classList.remove('show');
            document.body.style.overflow = '';
        });
    }

    // Auto close saat resize ke desktop
    window.addEventListener('resize', function() {
        if (window.innerWidth > 992) {
            sidebar.classList.remove('show');
            sidebarOverlay.classList.remove('show');
            document.body.style.overflow = '';
        }
    });

    // Close dengan tombol ESC
    document.addEventListener('keydown', function(e) {
        if (e.key === 'Escape' && sidebar.classList.contains('show')) {
            sidebar.classList.remove('show');
            sidebarOverlay.classList.remove('show');
            document.body.style.overflow = '';
        }
    });

    // ============================================ //
    // AUTO CLOSE SIDEBAR SAAT KLIK LINK (MOBILE)
    // ============================================ //
    document.querySelectorAll('.sidebar-menu .nav-link').forEach(function(link) {
        link.addEventListener('click', function() {
            if (window.innerWidth <= 992) {
                sidebar.classList.remove('show');
                sidebarOverlay.classList.remove('show');
                document.body.style.overflow = '';
            }
        });
    });
</script>

</body>
</html>