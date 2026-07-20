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

// ============================================
// FUNGSI UNTUK CEK KOLOM
// ============================================
function columnExists($conn, $table, $column) {
    $result = mysqli_query($conn, "SHOW COLUMNS FROM $table LIKE '$column'");
    return mysqli_num_rows($result) > 0;
}

// ============================================
// QUERY TOTAL DATA DARI SEMUA TABEL
// ============================================

// Users
$total_users = mysqli_num_rows(mysqli_query($conn, "SELECT * FROM users"));
$total_active_users = mysqli_num_rows(mysqli_query($conn, "SELECT * FROM users WHERE status='active'"));
$total_suspended_users = mysqli_num_rows(mysqli_query($conn, "SELECT * FROM users WHERE status='suspended'"));

// Content Management
$total_news = mysqli_num_rows(mysqli_query($conn, "SELECT * FROM news"));
$total_events = mysqli_num_rows(mysqli_query($conn, "SELECT * FROM events"));
$total_guides = mysqli_num_rows(mysqli_query($conn, "SELECT * FROM guides"));
$total_banners = mysqli_num_rows(mysqli_query($conn, "SELECT * FROM banners"));

// Business Directory
$total_business = mysqli_num_rows(mysqli_query($conn, "SELECT * FROM business_directory"));
if (columnExists($conn, 'business_directory', 'status')) {
    $total_business_active = mysqli_num_rows(mysqli_query($conn, "SELECT * FROM business_directory WHERE status='active'"));
    $total_business_pending = mysqli_num_rows(mysqli_query($conn, "SELECT * FROM business_directory WHERE status='pending'"));
} else {
    $total_business_active = 0;
    $total_business_pending = 0;
}

// Marketplace
$total_marketplace = mysqli_num_rows(mysqli_query($conn, "SELECT * FROM marketplace_posts"));
if (columnExists($conn, 'marketplace_posts', 'status')) {
    $total_marketplace_pending = mysqli_num_rows(mysqli_query($conn, "SELECT * FROM marketplace_posts WHERE status='pending'"));
    $total_marketplace_approved = mysqli_num_rows(mysqli_query($conn, "SELECT * FROM marketplace_posts WHERE status='approved'"));
    $total_marketplace_rejected = mysqli_num_rows(mysqli_query($conn, "SELECT * FROM marketplace_posts WHERE status='rejected'"));
} else {
    $total_marketplace_pending = 0;
    $total_marketplace_approved = 0;
    $total_marketplace_rejected = 0;
}

// UMKM
$total_umkm_products = mysqli_num_rows(mysqli_query($conn, "SELECT * FROM umkm_products"));
$total_umkm_brands = mysqli_num_rows(mysqli_query($conn, "SELECT * FROM umkm_brands"));

// Bazaar
$total_bazaars = mysqli_num_rows(mysqli_query($conn, "SELECT * FROM bazaars"));
$total_bazaar_registrations = mysqli_num_rows(mysqli_query($conn, "SELECT * FROM bazaar_registrations"));
if (columnExists($conn, 'bazaar_registrations', 'status')) {
    $total_bazaar_pending = mysqli_num_rows(mysqli_query($conn, "SELECT * FROM bazaar_registrations WHERE status='pending'"));
} else {
    $total_bazaar_pending = 0;
}

// Investment
$total_investment_requests = mysqli_num_rows(mysqli_query($conn, "SELECT * FROM investment_requests"));
if (columnExists($conn, 'investment_requests', 'status')) {
    $total_investment_pending = mysqli_num_rows(mysqli_query($conn, "SELECT * FROM investment_requests WHERE status='pending'"));
    $total_investment_approved = mysqli_num_rows(mysqli_query($conn, "SELECT * FROM investment_requests WHERE status='approved'"));
} else {
    $total_investment_pending = 0;
    $total_investment_approved = 0;
}

// Subscription
$total_subscription_packages = mysqli_num_rows(mysqli_query($conn, "SELECT * FROM subscription_packages"));
$total_subscriptions = mysqli_num_rows(mysqli_query($conn, "SELECT * FROM subscriptions"));

// Payments
$total_payments = mysqli_num_rows(mysqli_query($conn, "SELECT * FROM payments"));
if (columnExists($conn, 'payments', 'status')) {
    $total_payments_paid = mysqli_num_rows(mysqli_query($conn, "SELECT * FROM payments WHERE status='paid'"));
    $total_payments_pending = mysqli_num_rows(mysqli_query($conn, "SELECT * FROM payments WHERE status='pending'"));
} else {
    $total_payments_paid = 0;
    $total_payments_pending = 0;
}

// Total Revenue
$revenue = mysqli_fetch_array(mysqli_query($conn, "SELECT SUM(amount) AS total FROM payments"));
$total_revenue = $revenue['total'] ?? 0;

// Lost & Found
$total_lost_found = mysqli_num_rows(mysqli_query($conn, "SELECT * FROM lost_found"));
if (columnExists($conn, 'lost_found', 'jenis')) {
    $total_lost = mysqli_num_rows(mysqli_query($conn, "SELECT * FROM lost_found WHERE jenis='lost'"));
    $total_found = mysqli_num_rows(mysqli_query($conn, "SELECT * FROM lost_found WHERE jenis='found'"));
} else {
    $total_lost = 0;
    $total_found = 0;
}

// Reviews
$total_reviews = mysqli_num_rows(mysqli_query($conn, "SELECT * FROM reviews"));
$avg_rating = mysqli_fetch_array(mysqli_query($conn, "SELECT AVG(rating) AS avg FROM reviews"));
$average_rating = round($avg_rating['avg'] ?? 0, 1);

// Reports
$total_reports = mysqli_num_rows(mysqli_query($conn, "SELECT * FROM reports"));
if (columnExists($conn, 'reports', 'status')) {
    $total_reports_pending = mysqli_num_rows(mysqli_query($conn, "SELECT * FROM reports WHERE status='pending'"));
} else {
    $total_reports_pending = 0;
}

// Reports Listing
$total_reports_listing = mysqli_num_rows(mysqli_query($conn, "SELECT * FROM reports_listing"));

// Activity Logs
$total_activity_logs = mysqli_num_rows(mysqli_query($conn, "SELECT * FROM activity_logs"));

// Notifications
$total_notifications = mysqli_num_rows(mysqli_query($conn, "SELECT * FROM notifications"));

// Total seluruh data
$total_all_data = $total_users + $total_news + $total_events + $total_guides + $total_business + 
                  $total_marketplace + $total_umkm_products + $total_umkm_brands + 
                  $total_bazaars + $total_investment_requests + $total_lost_found + 
                  $total_reviews + $total_reports + $total_reports_listing + 
                  $total_payments + $total_subscriptions + $total_banners + 
                  $total_activity_logs + $total_notifications;
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Reports - Admin VISIT Batam</title>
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
        /* SECTION TITLE */
        /* ============================================ */
        .section-title {
            font-size: 1.2rem;
            font-weight: 700;
            color: #1a1a1a;
            margin: 1.8rem 0 1.2rem;
            padding-bottom: 0.5rem;
            border-bottom: 2px solid #f0f0f0;
        }

        .section-title i { color: #f7971e; margin-right: 8px; }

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
        .stat-card .stat-icon.cyan { background: #e0f7fa; color: #0891b2; }
        .stat-card .stat-icon.amber { background: #fef3c7; color: #d97706; }
        .stat-card .stat-icon.emerald { background: #d1fae5; color: #059669; }
        .stat-card .stat-icon.rose { background: #ffe4e6; color: #e11d48; }

        .stat-card .stat-number {
            font-size: 1.8rem;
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

        .stat-card .stat-sub {
            font-size: 0.75rem;
            color: #999;
            margin-top: 0.3rem;
        }

        .stat-card .stat-sub i {
            margin-right: 3px;
        }

        /* ============================================ */
        /* REVENUE CARD - SPECIAL */
        /* ============================================ */
        .revenue-card {
            background: linear-gradient(135deg, #1a1a2e 0%, #2d2d4a 100%) !important;
            border: none !important;
            border-radius: 14px !important;
            padding: 1.3rem 1.5rem;
            color: #ffffff !important;
            box-shadow: 0 4px 20px rgba(0,0,0,0.1);
            height: 100%;
            transition: all 0.3s ease;
        }

        .revenue-card:hover {
            transform: translateY(-4px);
            box-shadow: 0 8px 30px rgba(0,0,0,0.15);
        }

        .revenue-card .stat-icon {
            background: rgba(255,255,255,0.1) !important;
            color: #f7971e !important;
        }

        .revenue-card .stat-number {
            color: #ffffff !important;
            font-size: 1.8rem;
            font-weight: 800;
        }

        .revenue-card .stat-label {
            color: rgba(255,255,255,0.7) !important;
        }

        .revenue-card .stat-number .currency {
            font-size: 1rem;
            font-weight: 600;
            opacity: 0.7;
            margin-right: 4px;
        }

        .revenue-card .stat-sub {
            color: rgba(255,255,255,0.5);
            font-size: 0.75rem;
            margin-top: 0.3rem;
        }

        /* ============================================ */
        /* SUMMARY CARD */
        /* ============================================ */
        .summary-card {
            border-color: #f7971e !important;
            border-width: 2px !important;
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
            .dashboard-header .welcome-text { font-size: 0.8rem; }
            .dashboard-header .header-actions .btn {
                font-size: 0.7rem;
                padding: 0.25rem 0.6rem;
            }

            .stat-card .stat-number { 
                font-size: 1.5rem; 
            }
            .stat-card { 
                padding: 1rem 1.2rem; 
            }
            .revenue-card .stat-number { 
                font-size: 1.5rem; 
            }
            
            .section-title {
                font-size: 1rem;
            }
        }

        @media (max-width: 576px) {
            .content-wrapper { padding: 0.8rem 0.8rem 1.5rem; }
            .dashboard-header {
                padding: 0.8rem 1rem;
            }
            .dashboard-header h2 { font-size: 1rem; }
            .dashboard-header .welcome-text { font-size: 0.7rem; }

            .stat-card .stat-number { font-size: 1.2rem; }
            .stat-card .stat-label { font-size: 0.75rem; }
            .stat-card .stat-icon {
                width: 36px;
                height: 36px;
                font-size: 1rem;
            }
            .stat-card .stat-sub {
                font-size: 0.65rem;
            }
            .revenue-card .stat-number { font-size: 1.2rem; }
            .revenue-card .stat-number .currency {
                font-size: 0.8rem;
            }

            .section-title {
                font-size: 0.9rem;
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
                <span class="badge bg-warning"><?php echo number_format($total_marketplace_pending); ?></span>
            </a>
        </li>
        <li class="nav-item">
            <a href="users.php" class="nav-link">
                <i class="fas fa-users"></i> 
                <span class="nav-text">Users</span>
                <span class="badge bg-info"><?php echo number_format($total_users); ?></span>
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
                <span class="badge bg-info"><?php echo number_format($total_guides); ?></span>
            </a>
        </li>
        <li class="nav-item">
            <a href="banner.php" class="nav-link">
                <i class="fas fa-image"></i> 
                <span class="nav-text">Banner</span>
                <span class="badge bg-info"><?php echo number_format($total_banners); ?></span>
            </a>
        </li>

        <!-- ===== BUSINESS DIRECTORY ===== -->
        <li class="menu-label">Business</li>
        <li class="nav-item">
            <a href="business.php" class="nav-link">
                <i class="fas fa-building"></i> 
                <span class="nav-text">Business Directory</span>
                <span class="badge bg-info"><?php echo number_format($total_business); ?></span>
            </a>
        </li>

        <!-- ===== MARKETPLACE ===== -->
        <li class="menu-label">Marketplace</li>
        <li class="nav-item">
            <a href="marketplace.php" class="nav-link">
                <i class="fas fa-store"></i> 
                <span class="nav-text">Marketplace</span>
                <span class="badge bg-warning"><?php echo number_format($total_marketplace_pending); ?></span>
            </a>
        </li>

        <!-- ===== UMKM ===== -->
        <li class="menu-label">UMKM</li>
        <li class="nav-item">
            <a href="umkm_brand.php" class="nav-link">
                <i class="fas fa-handshake"></i> 
                <span class="nav-text">Brands</span>
                <span class="badge bg-info"><?php echo number_format($total_umkm_brands); ?></span>
            </a>
        </li>
        <li class="nav-item">
            <a href="umkm_product.php" class="nav-link">
                <i class="fas fa-boxes"></i> 
                <span class="nav-text">Products</span>
                <span class="badge bg-info"><?php echo number_format($total_umkm_products); ?></span>
            </a>
        </li>

        <!-- ===== BAZAAR ===== -->
        <li class="menu-label">Bazaar</li>
        <li class="nav-item">
            <a href="bazaar.php" class="nav-link">
                <i class="fas fa-store-alt"></i> 
                <span class="nav-text">Bazaars</span>
                <span class="badge bg-info"><?php echo number_format($total_bazaars); ?></span>
            </a>
        </li>
        <li class="nav-item">
            <a href="bazaar_registrations.php" class="nav-link">
                <i class="fas fa-user-plus"></i> 
                <span class="nav-text">Registrations</span>
                <span class="badge bg-warning"><?php echo number_format($total_bazaar_pending); ?></span>
            </a>
        </li>

        <!-- ===== INVESTMENT ===== -->
        <li class="menu-label">Investment</li>
        <li class="nav-item">
            <a href="investment.php" class="nav-link">
                <i class="fas fa-chart-line"></i> 
                <span class="nav-text">Requests</span>
                <span class="badge bg-warning"><?php echo number_format($total_investment_pending); ?></span>
            </a>
        </li>

        <!-- ===== SUBSCRIPTION ===== -->
        <li class="menu-label">Subscription</li>
        <li class="nav-item">
            <a href="subscriptions.php" class="nav-link">
                <i class="fas fa-crown"></i> 
                <span class="nav-text">Subscriptions</span>
                <span class="badge bg-info"><?php echo number_format($total_subscriptions); ?></span>
            </a>
        </li>

        <!-- ===== PAYMENTS ===== -->
        <li class="menu-label">Payments</li>
        <li class="nav-item">
            <a href="payments.php" class="nav-link">
                <i class="fas fa-credit-card"></i> 
                <span class="nav-text">Payments</span>
                <span class="badge bg-info"><?php echo number_format($total_payments); ?></span>
            </a>
        </li>

        <!-- ===== SERVICES ===== -->
        <li class="menu-label">Services</li>
        <li class="nav-item">
            <a href="lost_found.php" class="nav-link">
                <i class="fas fa-search"></i> 
                <span class="nav-text">Lost & Found</span>
                <span class="badge bg-info"><?php echo number_format($total_lost_found); ?></span>
            </a>
        </li>
        <li class="nav-item">
            <a href="reviews.php" class="nav-link">
                <i class="fas fa-star"></i> 
                <span class="nav-text">Reviews</span>
                <span class="badge bg-info"><?php echo number_format($total_reviews); ?></span>
            </a>
        </li>

        <!-- ===== REPORTS ===== -->
        <li class="menu-label">Reports</li>
        <li class="nav-item">
            <a href="reports.php" class="nav-link active">
                <i class="fas fa-file-alt"></i> 
                <span class="nav-text">Reports</span>
                <span class="badge bg-danger"><?php echo number_format($total_reports_pending); ?></span>
            </a>
        </li>

        <!-- ===== SYSTEM ===== -->
        <li class="menu-label">System</li>
        <li class="nav-item">
            <a href="activity_logs.php" class="nav-link">
                <i class="fas fa-history"></i> 
                <span class="nav-text">Activity Logs</span>
                <span class="badge bg-info"><?php echo number_format($total_activity_logs); ?></span>
            </a>
        </li>
        <li class="nav-item">
            <a href="notifications.php" class="nav-link">
                <i class="fas fa-bell"></i> 
                <span class="nav-text">Notifications</span>
                <span class="badge bg-warning"><?php echo number_format($total_notifications); ?></span>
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
                        <i class="fas fa-file-alt"></i> 
                        VISIT Reports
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
        <!-- ROW 1: USER & REVENUE -->
        <!-- ============================================ -->
        <div class="section-title">
            <i class="fas fa-chart-pie"></i> Ringkasan Data
        </div>

        <div class="row g-3 g-md-4">

            <div class="col-lg-3 col-md-6">
                <div class="stat-card">
                    <div class="stat-icon blue"><i class="fas fa-users"></i></div>
                    <div class="stat-number"><?php echo number_format($total_users); ?></div>
                    <p class="stat-label">Total Users</p>
                    <div class="stat-sub">
                        <i class="fas fa-check-circle text-success"></i> Active: <?php echo number_format($total_active_users); ?>
                        | <i class="fas fa-times-circle text-danger"></i> Suspended: <?php echo number_format($total_suspended_users); ?>
                    </div>
                </div>
            </div>

            <div class="col-lg-3 col-md-6">
                <div class="stat-card">
                    <div class="stat-icon green"><i class="fas fa-store"></i></div>
                    <div class="stat-number"><?php echo number_format($total_marketplace); ?></div>
                    <p class="stat-label">Marketplace</p>
                    <div class="stat-sub">
                        <i class="fas fa-check-circle text-success"></i> Approved: <?php echo number_format($total_marketplace_approved); ?>
                        | <i class="fas fa-clock text-warning"></i> Pending: <?php echo number_format($total_marketplace_pending); ?>
                    </div>
                </div>
            </div>

            <div class="col-lg-3 col-md-6">
                <div class="stat-card">
                    <div class="stat-icon purple"><i class="fas fa-building"></i></div>
                    <div class="stat-number"><?php echo number_format($total_business); ?></div>
                    <p class="stat-label">Business Directory</p>
                    <div class="stat-sub">
                        <i class="fas fa-check-circle text-success"></i> Active: <?php echo number_format($total_business_active); ?>
                        | <i class="fas fa-clock text-warning"></i> Pending: <?php echo number_format($total_business_pending); ?>
                    </div>
                </div>
            </div>

            <div class="col-lg-3 col-md-6">
                <div class="revenue-card">
                    <div class="d-flex align-items-start">
                        <div class="stat-icon me-3">
                            <i class="fas fa-money-bill-wave"></i>
                        </div>
                        <div class="flex-grow-1">
                            <p class="stat-label mb-1">Total Revenue</p>
                            <div class="stat-number">
                                <span class="currency">Rp</span> 
                                <?php echo number_format($total_revenue, 0, ',', '.'); ?>
                            </div>
                            <div class="stat-sub">
                                <i class="fas fa-credit-card"></i> 
                                Dari <?php echo number_format($total_payments_paid); ?> transaksi
                            </div>
                        </div>
                    </div>
                </div>
            </div>

        </div>

        <!-- ============================================ -->
        <!-- ROW 2: UMKM, BAZAAR, INVESTMENT, SUBSCRIPTION -->
        <!-- ============================================ -->
        <div class="row g-3 g-md-4 mt-2">

            <div class="col-lg-3 col-md-6">
                <div class="stat-card">
                    <div class="stat-icon pink"><i class="fas fa-handshake"></i></div>
                    <div class="stat-number"><?php echo number_format($total_umkm_brands); ?></div>
                    <p class="stat-label">UMKM Brands</p>
                    <div class="stat-sub">
                        <i class="fas fa-boxes"></i> Products: <?php echo number_format($total_umkm_products); ?>
                    </div>
                </div>
            </div>

            <div class="col-lg-3 col-md-6">
                <div class="stat-card">
                    <div class="stat-icon orange"><i class="fas fa-store-alt"></i></div>
                    <div class="stat-number"><?php echo number_format($total_bazaars); ?></div>
                    <p class="stat-label">Bazaars</p>
                    <div class="stat-sub">
                        <i class="fas fa-user-plus"></i> Registrations: <?php echo number_format($total_bazaar_registrations); ?>
                        | <i class="fas fa-clock text-warning"></i> Pending: <?php echo number_format($total_bazaar_pending); ?>
                    </div>
                </div>
            </div>

            <div class="col-lg-3 col-md-6">
                <div class="stat-card">
                    <div class="stat-icon teal"><i class="fas fa-chart-line"></i></div>
                    <div class="stat-number"><?php echo number_format($total_investment_requests); ?></div>
                    <p class="stat-label">Investment Requests</p>
                    <div class="stat-sub">
                        <i class="fas fa-check-circle text-success"></i> Approved: <?php echo number_format($total_investment_approved); ?>
                        | <i class="fas fa-clock text-warning"></i> Pending: <?php echo number_format($total_investment_pending); ?>
                    </div>
                </div>
            </div>

            <div class="col-lg-3 col-md-6">
                <div class="stat-card">
                    <div class="stat-icon indigo"><i class="fas fa-crown"></i></div>
                    <div class="stat-number"><?php echo number_format($total_subscriptions); ?></div>
                    <p class="stat-label">Subscriptions</p>
                    <div class="stat-sub">
                        <i class="fas fa-box"></i> Packages: <?php echo number_format($total_subscription_packages); ?>
                    </div>
                </div>
            </div>

        </div>

        <!-- ============================================ -->
        <!-- ROW 3: CONTENT, LOST & FOUND, REVIEWS, REPORTS -->
        <!-- ============================================ -->
        <div class="row g-3 g-md-4 mt-2">

            <div class="col-lg-3 col-md-6">
                <div class="stat-card">
                    <div class="stat-icon cyan"><i class="fas fa-newspaper"></i></div>
                    <div class="stat-number"><?php echo number_format($total_news + $total_events + $total_guides + $total_banners); ?></div>
                    <p class="stat-label">Content Management</p>
                    <div class="stat-sub">
                        <i class="fas fa-newspaper"></i> News: <?php echo number_format($total_news); ?>
                        | <i class="fas fa-calendar"></i> Events: <?php echo number_format($total_events); ?>
                        <br>
                        <i class="fas fa-map"></i> Guides: <?php echo number_format($total_guides); ?>
                        | <i class="fas fa-image"></i> Banners: <?php echo number_format($total_banners); ?>
                    </div>
                </div>
            </div>

            <div class="col-lg-3 col-md-6">
                <div class="stat-card">
                    <div class="stat-icon amber"><i class="fas fa-search"></i></div>
                    <div class="stat-number"><?php echo number_format($total_lost_found); ?></div>
                    <p class="stat-label">Lost & Found</p>
                    <div class="stat-sub">
                        <i class="fas fa-frown text-danger"></i> Lost: <?php echo number_format($total_lost); ?>
                        | <i class="fas fa-smile text-success"></i> Found: <?php echo number_format($total_found); ?>
                    </div>
                </div>
            </div>

            <div class="col-lg-3 col-md-6">
                <div class="stat-card">
                    <div class="stat-icon rose"><i class="fas fa-star"></i></div>
                    <div class="stat-number"><?php echo number_format($total_reviews); ?></div>
                    <p class="stat-label">Reviews</p>
                    <div class="stat-sub">
                        <i class="fas fa-star" style="color:#f7971e;"></i> 
                        Rating: <?php echo $average_rating; ?> / 5.0
                    </div>
                </div>
            </div>

            <div class="col-lg-3 col-md-6">
                <div class="stat-card">
                    <div class="stat-icon red"><i class="fas fa-flag"></i></div>
                    <div class="stat-number"><?php echo number_format($total_reports); ?></div>
                    <p class="stat-label">Reports</p>
                    <div class="stat-sub">
                        <?php if($total_reports_pending > 0): ?>
                            <i class="fas fa-clock text-warning"></i> Pending: <?php echo number_format($total_reports_pending); ?>
                        <?php else: ?>
                            <i class="fas fa-check-circle text-success"></i> Semua selesai
                        <?php endif; ?>
                    </div>
                </div>
            </div>

        </div>

        <!-- ============================================ -->
        <!-- ROW 4: PAYMENTS, ACTIVITY LOGS, NOTIFICATIONS -->
        <!-- ============================================ -->
        <div class="row g-3 g-md-4 mt-2">

            <div class="col-lg-4 col-md-6">
                <div class="stat-card">
                    <div class="stat-icon blue"><i class="fas fa-credit-card"></i></div>
                    <div class="stat-number"><?php echo number_format($total_payments); ?></div>
                    <p class="stat-label">Payments</p>
                    <div class="stat-sub">
                        <i class="fas fa-check-circle text-success"></i> Paid: <?php echo number_format($total_payments_paid); ?>
                        | <i class="fas fa-clock text-warning"></i> Pending: <?php echo number_format($total_payments_pending); ?>
                    </div>
                </div>
            </div>

            <div class="col-lg-4 col-md-6">
                <div class="stat-card">
                    <div class="stat-icon purple"><i class="fas fa-history"></i></div>
                    <div class="stat-number"><?php echo number_format($total_activity_logs); ?></div>
                    <p class="stat-label">Activity Logs</p>
                    <div class="stat-sub">
                        <i class="fas fa-clock"></i> Total aktivitas tercatat
                    </div>
                </div>
            </div>

            <div class="col-lg-4 col-md-6">
                <div class="stat-card">
                    <div class="stat-icon orange"><i class="fas fa-bell"></i></div>
                    <div class="stat-number"><?php echo number_format($total_notifications); ?></div>
                    <p class="stat-label">Notifications</p>
                    <div class="stat-sub">
                        <i class="fas fa-bell"></i> Total notifikasi
                    </div>
                </div>
            </div>

        </div>

        <!-- ============================================ -->
        <!-- SUMMARY CARD -->
        <!-- ============================================ -->
        <div class="row mt-4">
            <div class="col-12">
                <div class="stat-card text-center summary-card">
                    <div class="stat-icon mx-auto" style="width:60px; height:60px; font-size:1.8rem; background:#fff3e6; color:#f7971e;">
                        <i class="fas fa-database"></i>
                    </div>
                    <div class="stat-number" style="font-size:2.5rem;">
                        <?php echo number_format($total_all_data); ?>
                    </div>
                    <p class="stat-label" style="font-size:1rem;">
                        Total Seluruh Data di Database VISIT Batam
                    </p>
                    <div class="stat-sub" style="font-size:0.85rem;">
                        <span class="badge bg-light text-dark me-2">
                            <i class="fas fa-users"></i> <?php echo number_format($total_users); ?> Users
                        </span>
                        <span class="badge bg-light text-dark me-2">
                            <i class="fas fa-store"></i> <?php echo number_format($total_marketplace); ?> Marketplace
                        </span>
                        <span class="badge bg-light text-dark me-2">
                            <i class="fas fa-building"></i> <?php echo number_format($total_business); ?> Business
                        </span>
                        <span class="badge bg-light text-dark me-2">
                            <i class="fas fa-handshake"></i> <?php echo number_format($total_umkm_brands); ?> UMKM
                        </span>
                        <span class="badge bg-light text-dark me-2">
                            <i class="fas fa-store-alt"></i> <?php echo number_format($total_bazaars); ?> Bazaar
                        </span>
                        <span class="badge bg-light text-dark">
                            <i class="fas fa-star"></i> <?php echo number_format($total_reviews); ?> Reviews
                        </span>
                    </div>
                </div>
            </div>
        </div>

        <!-- ============================================ -->
        <!-- FOOTER -->
        <!-- ============================================ -->
        <div class="dashboard-footer">
            <p class="mb-0">
                <i class="fas fa-code"></i> Reports VISIT Batam 
                &copy; <?php echo date('Y'); ?> 
                <span class="mx-2">|</span> 
                <i class="fas fa-file-alt"></i> Total Data: <?php echo number_format($total_all_data); ?> records
                <span class="mx-2">|</span> 
                <i class="fas fa-money-bill-wave"></i> Revenue: Rp <?php echo number_format($total_revenue, 0, ',', '.'); ?>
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