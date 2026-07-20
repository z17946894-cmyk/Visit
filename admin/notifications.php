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

// Query untuk mendapatkan semua notifications dengan join users
$data = mysqli_query($conn, "
    SELECT 
        notifications.*,
        users.nama_lengkap as nama_user,
        users.email as email_user
    FROM notifications
    LEFT JOIN users ON notifications.user_id = users.id
    ORDER BY notifications.created_at DESC
");

// Hitung total data untuk sidebar dan statistik
$total_user = mysqli_num_rows(mysqli_query($conn, "SELECT * FROM users"));
$total_news = mysqli_num_rows(mysqli_query($conn, "SELECT * FROM news"));
$total_events = mysqli_num_rows(mysqli_query($conn, "SELECT * FROM events"));
$total_marketplace = mysqli_num_rows(mysqli_query($conn, "SELECT * FROM marketplace_posts"));
$total_pending_marketplace = mysqli_num_rows(mysqli_query($conn, "SELECT * FROM marketplace_posts WHERE status='pending'"));
$total_notifications = mysqli_num_rows($data);

// Hitung notifikasi berdasarkan status is_read
$total_unread = mysqli_num_rows(mysqli_query($conn, "SELECT * FROM notifications WHERE is_read=0"));
$total_read = mysqli_num_rows(mysqli_query($conn, "SELECT * FROM notifications WHERE is_read=1"));

// Cek apakah kolom type ada
$has_type = columnExists($conn, 'notifications', 'type');

// Hitung notifikasi berdasarkan jenis (jika kolom type ada)
if ($has_type) {
    $total_info = mysqli_num_rows(mysqli_query($conn, "SELECT * FROM notifications WHERE type='info'"));
    $total_success = mysqli_num_rows(mysqli_query($conn, "SELECT * FROM notifications WHERE type='success'"));
    $total_warning = mysqli_num_rows(mysqli_query($conn, "SELECT * FROM notifications WHERE type='warning'"));
    $total_danger = mysqli_num_rows(mysqli_query($conn, "SELECT * FROM notifications WHERE type='danger'"));
} else {
    $total_info = 0;
    $total_success = 0;
    $total_warning = 0;
    $total_danger = 0;
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Notifications - Admin VISIT Batam</title>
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
        .stat-card .stat-icon.cyan { background: #e0f7fa; color: #0891b2; }
        .stat-card .stat-icon.pink { background: #fce7f3; color: #db2777; }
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
        /* NOTIFICATION ITEMS */
        /* ============================================ */
        .notification-list {
            background: #ffffff;
            border: 1px solid #e8e8e8;
            border-radius: 12px;
            overflow: hidden;
        }

        .notification-item {
            display: flex;
            align-items: flex-start;
            padding: 1rem 1.25rem;
            border-bottom: 1px solid #f0f0f0;
            transition: all 0.2s ease;
            text-decoration: none;
            color: #1a1a1a;
            cursor: default;
        }

        .notification-item:last-child {
            border-bottom: none;
        }

        .notification-item:hover {
            background: #fafafa;
        }

        .notification-item.unread {
            background: #f0f7ff;
            border-left: 4px solid #3b82f6;
        }

        .notification-item.unread:hover {
            background: #e8f0fe;
        }

        .notification-item .notification-icon {
            width: 44px;
            height: 44px;
            border-radius: 12px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 1.2rem;
            flex-shrink: 0;
            margin-right: 1rem;
        }

        .notification-item .notification-icon.default {
            background: #f3f4f6;
            color: #6b7280;
        }

        .notification-item .notification-icon.info {
            background: #ebf5ff;
            color: #0066cc;
        }

        .notification-item .notification-icon.success {
            background: #e6f9ed;
            color: #00a854;
        }

        .notification-item .notification-icon.warning {
            background: #fff3e6;
            color: #f7971e;
        }

        .notification-item .notification-icon.danger {
            background: #fde8e8;
            color: #dc2626;
        }

        .notification-item .notification-content {
            flex: 1;
            min-width: 0;
        }

        .notification-item .notification-content .notification-title {
            font-weight: 600;
            font-size: 0.95rem;
            color: #1a1a1a;
            margin-bottom: 0.2rem;
        }

        .notification-item .notification-content .notification-message {
            font-size: 0.85rem;
            color: #666;
            margin-bottom: 0.2rem;
        }

        .notification-item .notification-content .notification-meta {
            font-size: 0.75rem;
            color: #999;
            display: flex;
            align-items: center;
            gap: 1rem;
            flex-wrap: wrap;
        }

        .notification-item .notification-content .notification-meta i {
            margin-right: 3px;
        }

        .notification-item .notification-actions {
            display: flex;
            gap: 0.5rem;
            margin-left: 0.5rem;
            flex-shrink: 0;
        }

        .notification-item .notification-actions .btn-action {
            border-radius: 8px;
            font-size: 0.7rem;
            padding: 0.25rem 0.6rem;
            background: transparent;
            border: 1px solid #e8e8e8;
            color: #666;
            transition: all 0.2s ease;
            text-decoration: none;
            display: inline-flex;
            align-items: center;
            gap: 4px;
        }

        .notification-item .notification-actions .btn-action:hover {
            background: #f0f0f0;
            border-color: #ccc;
        }

        .notification-item .notification-actions .btn-action.read {
            color: #3b82f6;
            border-color: #3b82f6;
        }

        .notification-item .notification-actions .btn-action.read:hover {
            background: #ebf5ff;
        }

        .notification-item .notification-actions .btn-action.delete {
            color: #dc2626;
            border-color: #dc2626;
        }

        .notification-item .notification-actions .btn-action.delete:hover {
            background: #fde8e8;
        }

        /* Unread indicator dot */
        .notification-item .unread-dot {
            width: 8px;
            height: 8px;
            border-radius: 50%;
            background: #3b82f6;
            flex-shrink: 0;
            margin-right: 0.5rem;
            margin-top: 6px;
        }

        /* ============================================ */
        /* SECTION TITLE */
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

        .section-title .btn-action-group {
            float: right;
        }

        .section-title .btn-action-group .btn-sm {
            border-radius: 8px;
            font-size: 0.75rem;
            padding: 0.25rem 0.8rem;
            margin-left: 0.5rem;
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

            .notification-item {
                padding: 0.8rem 1rem;
                flex-wrap: wrap;
            }

            .notification-item .notification-actions {
                margin-left: 0;
                margin-top: 0.5rem;
                width: 100%;
                justify-content: flex-end;
            }

            .notification-item .notification-content .notification-meta {
                font-size: 0.7rem;
            }

            .notification-item .notification-icon {
                width: 36px;
                height: 36px;
                font-size: 1rem;
                margin-right: 0.8rem;
            }

            .section-title .btn-action-group {
                float: none;
                display: block;
                margin-top: 0.5rem;
            }

            .section-title .btn-action-group .btn-sm {
                font-size: 0.7rem;
                padding: 0.2rem 0.6rem;
            }

            .notification-item .unread-dot {
                margin-top: 4px;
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

            .notification-item .notification-content .notification-title {
                font-size: 0.85rem;
            }

            .notification-item .notification-content .notification-message {
                font-size: 0.75rem;
            }

            .notification-item .notification-icon {
                width: 32px;
                height: 32px;
                font-size: 0.85rem;
                margin-right: 0.6rem;
            }

            .notification-item .notification-actions .btn-action {
                font-size: 0.6rem;
                padding: 0.15rem 0.4rem;
            }

            .section-title {
                font-size: 0.95rem;
            }

            .section-title .btn-action-group .btn-sm {
                font-size: 0.65rem;
                padding: 0.15rem 0.5rem;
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
            <a href="reviews.php" class="nav-link">
                <i class="fas fa-star"></i> 
                <span class="nav-text">Reviews</span>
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
            <a href="notifications.php" class="nav-link active">
                <i class="fas fa-bell"></i> 
                <span class="nav-text">Notifications</span>
                <span class="badge bg-danger"><?php echo number_format($total_unread); ?></span>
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
                        <i class="fas fa-bell"></i> 
                        Notifications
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
                    <div class="stat-icon blue"><i class="fas fa-bell"></i></div>
                    <div class="stat-number"><?php echo number_format($total_notifications); ?></div>
                    <p class="stat-label">Total Notifikasi</p>
                    <div class="stat-change up"><i class="fas fa-arrow-up"></i> Semua</div>
                </div>
            </div>

            <div class="col-lg-3 col-md-6">
                <div class="stat-card">
                    <div class="stat-icon orange"><i class="fas fa-circle" style="color:#3b82f6;"></i></div>
                    <div class="stat-number"><?php echo number_format($total_unread); ?></div>
                    <p class="stat-label">Belum Dibaca</p>
                    <div class="stat-change <?php echo $total_unread > 0 ? 'down' : 'up'; ?>">
                        <?php if($total_unread > 0): ?>
                            <i class="fas fa-arrow-down"></i> Perlu diperhatikan
                        <?php else: ?>
                            <i class="fas fa-check-circle"></i> Semua telah dibaca
                        <?php endif; ?>
                    </div>
                </div>
            </div>

            <div class="col-lg-3 col-md-6">
                <div class="stat-card">
                    <div class="stat-icon green"><i class="fas fa-check-circle"></i></div>
                    <div class="stat-number"><?php echo number_format($total_read); ?></div>
                    <p class="stat-label">Sudah Dibaca</p>
                    <div class="stat-change up"><i class="fas fa-arrow-up"></i> Telah dibaca</div>
                </div>
            </div>

            <div class="col-lg-3 col-md-6">
                <div class="stat-card">
                    <div class="stat-icon purple"><i class="fas fa-tag"></i></div>
                    <div class="stat-number">
                        <?php if($has_type): ?>
                            <span class="badge bg-info me-1"><?php echo $total_info; ?></span>
                            <span class="badge bg-success me-1"><?php echo $total_success; ?></span>
                            <span class="badge bg-warning me-1"><?php echo $total_warning; ?></span>
                            <span class="badge bg-danger"><?php echo $total_danger; ?></span>
                        <?php else: ?>
                            <span class="text-muted" style="font-size:0.8rem;">-</span>
                        <?php endif; ?>
                    </div>
                    <p class="stat-label">Jenis Notifikasi</p>
                    <div class="stat-change up">
                        <?php if($has_type): ?>
                            <i class="fas fa-info-circle text-info"></i> Info
                            <i class="fas fa-check-circle text-success"></i> Sukses
                            <i class="fas fa-exclamation-triangle text-warning"></i> Warning
                            <i class="fas fa-times-circle text-danger"></i> Danger
                        <?php else: ?>
                            <span class="text-muted">Tidak tersedia</span>
                        <?php endif; ?>
                    </div>
                </div>
            </div>

        </div>

        <!-- ============================================ -->
        <!-- NOTIFICATION LIST -->
        <!-- ============================================ -->
        <div class="section-title">
            <i class="fas fa-list"></i> Daftar Notifikasi
            <span class="badge bg-light text-dark ms-2"><?php echo $total_notifications; ?> notifikasi</span>
            <span class="btn-action-group">
                <?php if($total_unread > 0): ?>
                    <a href="notifications_read_all.php" class="btn btn-primary btn-sm" onclick="return confirm('Tandai semua notifikasi sebagai sudah dibaca?')">
                        <i class="fas fa-check-double"></i> Tandai Semua
                    </a>
                <?php endif; ?>
                <a href="notifications_clear.php" class="btn btn-danger btn-sm" onclick="return confirm('Hapus semua notifikasi?')">
                    <i class="fas fa-trash"></i> Hapus Semua
                </a>
            </span>
        </div>

        <div class="notification-list">
            <?php if(mysqli_num_rows($data) > 0): ?>
                <?php while($notif = mysqli_fetch_array($data)): 
                    // Tentukan icon type (jika kolom type tidak ada, gunakan default)
                    $type = isset($notif['type']) ? $notif['type'] : 'default';
                    $icon_class = $type;
                    $icon_name = $type == 'info' ? 'info-circle' : ($type == 'success' ? 'check-circle' : ($type == 'warning' ? 'exclamation-triangle' : ($type == 'danger' ? 'times-circle' : 'bell')));
                ?>
                    <div class="notification-item <?php echo $notif['is_read'] == 0 ? 'unread' : ''; ?>">
                        <?php if($notif['is_read'] == 0): ?>
                            <div class="unread-dot"></div>
                        <?php endif; ?>
                        
                        <div class="notification-icon <?php echo $icon_class; ?>">
                            <i class="fas fa-<?php echo $icon_name; ?>"></i>
                        </div>
                        
                        <div class="notification-content">
                            <div class="notification-title">
                                <?php echo htmlspecialchars($notif['title'] ?? 'Notifikasi'); ?>
                            </div>
                            <div class="notification-message">
                                <?php echo htmlspecialchars($notif['message'] ?? ''); ?>
                            </div>
                            <div class="notification-meta">
                                <span>
                                    <i class="far fa-clock"></i>
                                    <?php echo date('d M Y, H:i', strtotime($notif['created_at'])); ?>
                                </span>
                                <?php if(!empty($notif['nama_user'])): ?>
                                    <span>
                                        <i class="fas fa-user"></i>
                                        <?php echo htmlspecialchars($notif['nama_user']); ?>
                                    </span>
                                <?php endif; ?>
                                <?php if($notif['is_read'] == 0): ?>
                                    <span class="badge bg-primary">Belum Dibaca</span>
                                <?php else: ?>
                                    <span class="badge bg-light text-dark">Sudah Dibaca</span>
                                <?php endif; ?>
                            </div>
                        </div>
                        
                        <div class="notification-actions">
                            <?php if($notif['is_read'] == 0): ?>
                                <a href="notifications_read.php?id=<?php echo $notif['id']; ?>" class="btn-action read" title="Tandai sudah dibaca">
                                    <i class="fas fa-check"></i> Baca
                                </a>
                            <?php endif; ?>
                            <a href="notifications_delete.php?id=<?php echo $notif['id']; ?>" class="btn-action delete" onclick="return confirm('Hapus notifikasi ini?')" title="Hapus notifikasi">
                                <i class="fas fa-trash"></i> Hapus
                            </a>
                        </div>
                    </div>
                <?php endwhile; ?>
            <?php else: ?>
                <div class="text-center py-5 text-muted">
                    <i class="fas fa-bell-slash fa-3x d-block mb-3"></i>
                    <h5>Belum ada notifikasi</h5>
                    <p class="mb-0">Semua notifikasi akan muncul di sini</p>
                </div>
            <?php endif; ?>
        </div>

        <!-- ============================================ -->
        <!-- FOOTER -->
        <!-- ============================================ -->
        <div class="dashboard-footer">
            <p class="mb-0">
                <i class="fas fa-code"></i> Notifications VISIT Batam 
                &copy; <?php echo date('Y'); ?> 
                <span class="mx-2">|</span> 
                <i class="fas fa-bell"></i> Total Notifikasi: <?php echo number_format($total_notifications); ?>
                <span class="mx-2">|</span> 
                <i class="fas fa-circle" style="color:#3b82f6;"></i> Belum Dibaca: <?php echo number_format($total_unread); ?>
                <span class="mx-2">|</span>
                <i class="fas fa-check-circle text-success"></i> Sudah Dibaca: <?php echo number_format($total_read); ?>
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