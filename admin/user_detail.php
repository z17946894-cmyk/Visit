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

// Ambil ID dari URL
$id = isset($_GET['id']) ? $_GET['id'] : 0;

// Validasi ID
if ($id <= 0) {
    header("Location: users.php");
    exit();
}

// Query untuk mendapatkan detail user
$query = mysqli_query($conn, "SELECT * FROM users WHERE id = '$id'");
$user = mysqli_fetch_array($query);

// Jika user tidak ditemukan
if(!$user) {
    header("Location: users.php");
    exit();
}

// Statistik untuk sidebar dan cards - SAMA DENGAN USERS.PHP
$total_users = mysqli_num_rows(mysqli_query($conn, "SELECT * FROM users"));
$total_active = mysqli_num_rows(mysqli_query($conn, "SELECT * FROM users WHERE status='active'"));
$total_suspended = mysqli_num_rows(mysqli_query($conn, "SELECT * FROM users WHERE status='suspended'"));
$total_admin = mysqli_num_rows(mysqli_query($conn, "SELECT * FROM users WHERE role='admin'"));
$total_seller = mysqli_num_rows(mysqli_query($conn, "SELECT * FROM users WHERE role='seller'"));
$total_user_role = mysqli_num_rows(mysqli_query($conn, "SELECT * FROM users WHERE role='user'"));
$total_new_this_month = mysqli_num_rows(mysqli_query($conn, "SELECT * FROM users WHERE MONTH(created_at) = MONTH(CURRENT_DATE()) AND YEAR(created_at) = YEAR(CURRENT_DATE())"));
$total_pending = mysqli_num_rows(mysqli_query($conn, "SELECT * FROM marketplace_posts WHERE status='pending'"));
$total_unread_messages = mysqli_num_rows(mysqli_query($conn, "SELECT * FROM marketplace_messages WHERE is_read=0 AND receiver_id=" . $_SESSION['id'] . " AND deleted_at IS NULL"));

// Ambil data untuk sidebar
$total_news = mysqli_num_rows(mysqli_query($conn, "SELECT * FROM news"));
$total_events = mysqli_num_rows(mysqli_query($conn, "SELECT * FROM events"));
$total_guides = mysqli_num_rows(mysqli_query($conn, "SELECT * FROM guides"));
$total_banners = mysqli_num_rows(mysqli_query($conn, "SELECT * FROM banners"));
$total_business = mysqli_num_rows(mysqli_query($conn, "SELECT * FROM business_directory WHERE status='aktif'"));
$total_umkm = mysqli_num_rows(mysqli_query($conn, "SELECT * FROM umkm_brands WHERE status='aktif'"));
$total_umkm_products = mysqli_num_rows(mysqli_query($conn, "SELECT * FROM umkm_products WHERE status='aktif'"));
$total_bazaars = mysqli_num_rows(mysqli_query($conn, "SELECT * FROM bazaars"));
$total_bazaar_registrations = mysqli_num_rows(mysqli_query($conn, "SELECT * FROM bazaar_registrations"));
$total_investment = mysqli_num_rows(mysqli_query($conn, "SELECT * FROM investment_requests"));
$total_subscriptions = mysqli_num_rows(mysqli_query($conn, "SELECT * FROM subscription_packages"));
$total_payments = mysqli_num_rows(mysqli_query($conn, "SELECT * FROM payments"));
$total_lostfound_all = mysqli_num_rows(mysqli_query($conn, "SELECT * FROM lost_found"));
$total_reviews = mysqli_num_rows(mysqli_query($conn, "SELECT * FROM reviews"));
$total_reports = mysqli_num_rows(mysqli_query($conn, "SELECT * FROM reports_listing"));
$total_activity_logs = mysqli_num_rows(mysqli_query($conn, "SELECT * FROM activity_logs"));
$total_notifications = mysqli_num_rows(mysqli_query($conn, "SELECT * FROM notifications WHERE is_read=0"));
$total_sellers = mysqli_num_rows(mysqli_query($conn, "SELECT * FROM sellers WHERE status='aktif'"));
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>User Detail - Admin VISIT Batam</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
    
    <style>
        /* ============================================ */
        /* GLOBAL STYLE - SAMA DENGAN USERS.PHP */
        /* ============================================ */
        * { margin: 0; padding: 0; box-sizing: border-box; }

        body {
            background: #f0f2f5 !important;
            color: #1a1a2e !important;
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            display: flex;
            min-height: 100vh;
        }

        /* ============================================ */
        /* SIDEBAR STYLES - SAMA DENGAN USERS.PHP */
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

        .badge.bg-warning { background: #f7971e !important; color: #fff; }
        .badge.bg-danger { background: #ef4444 !important; }
        .badge.bg-success { background: #22c55e !important; }
        .badge.bg-info { background: #3b82f6 !important; }
        .badge.bg-purple { background: #8b5cf6 !important; }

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
        /* HEADER - SAMA DENGAN USERS.PHP */
        /* ============================================ */
        .dashboard-header {
            background: #ffffff;
            padding: 1rem 2rem;
            border-bottom: 1px solid #e8e8e8;
            position: sticky;
            top: 0;
            z-index: 999;
            box-shadow: 0 1px 4px rgba(0,0,0,0.04);
        }

        .dashboard-header h2 {
            font-weight: 800;
            color: #1a1a2e;
            font-size: 1.3rem;
            letter-spacing: -0.5px;
            margin: 0;
        }

        .dashboard-header h2 i { color: #f7971e; }

        .dashboard-header .welcome-text {
            color: #666;
            font-size: 0.85rem;
            margin: 0;
        }

        .dashboard-header .welcome-text strong { color: #1a1a2e; }

        .sidebar-toggle {
            display: none;
            background: none;
            border: none;
            font-size: 1.2rem;
            color: #1a1a2e;
            padding: 0.3rem 0.5rem;
            margin-right: 0.6rem;
            border-radius: 8px;
            transition: all 0.3s ease;
            cursor: pointer;
        }

        .sidebar-toggle:hover {
            background: rgba(0,0,0,0.05);
        }

        .header-actions .btn {
            border-radius: 8px;
            font-size: 0.75rem;
            padding: 0.25rem 0.8rem;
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
            padding: 1.2rem 2rem 2rem;
        }

        /* ============================================ */
        /* STATISTICS CARDS - SAMA DENGAN USERS.PHP (6 CARD) */
        /* ============================================ */
        .stat-card {
            background: #ffffff;
            border-radius: 12px;
            padding: 0.8rem 1.2rem;
            transition: all 0.4s cubic-bezier(0.4, 0, 0.2, 1);
            box-shadow: 0 2px 8px rgba(0,0,0,0.04);
            border: 1px solid rgba(0,0,0,0.04);
            height: 100%;
            position: relative;
            overflow: hidden;
            cursor: pointer;
        }

        .stat-card::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            height: 3px;
            border-radius: 12px 12px 0 0;
            transition: all 0.4s ease;
        }

        .stat-card:hover {
            transform: translateY(-3px);
            box-shadow: 0 8px 24px rgba(0,0,0,0.10);
            border-color: transparent;
        }

        .stat-card:hover::before {
            height: 4px;
        }

        .stat-card.blue::before { background: linear-gradient(90deg, #3b82f6, #60a5fa); }
        .stat-card.green::before { background: linear-gradient(90deg, #22c55e, #4ade80); }
        .stat-card.red::before { background: linear-gradient(90deg, #ef4444, #f87171); }
        .stat-card.orange::before { background: linear-gradient(90deg, #f7971e, #fbbf24); }
        .stat-card.purple::before { background: linear-gradient(90deg, #8b5cf6, #a78bfa); }
        .stat-card.teal::before { background: linear-gradient(90deg, #0d9488, #2dd4bf); }

        .stat-card .stat-top {
            display: flex;
            align-items: center;
            justify-content: space-between;
            margin-bottom: 0.3rem;
        }

        .stat-card .stat-icon {
            width: 38px;
            height: 38px;
            border-radius: 10px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 1rem;
            flex-shrink: 0;
            transition: all 0.4s ease;
        }

        .stat-card:hover .stat-icon {
            transform: scale(1.05);
        }

        .stat-card .stat-icon.blue { background: #eff6ff; color: #2563eb; }
        .stat-card .stat-icon.green { background: #f0fdf4; color: #16a34a; }
        .stat-card .stat-icon.red { background: #fef2f2; color: #dc2626; }
        .stat-card .stat-icon.orange { background: #fffbeb; color: #f7971e; }
        .stat-card .stat-icon.purple { background: #f5f3ff; color: #7c3aed; }
        .stat-card .stat-icon.teal { background: #f0fdfa; color: #0d9488; }

        .stat-card .stat-trend {
            font-size: 0.55rem;
            font-weight: 700;
            padding: 0.1rem 0.5rem;
            border-radius: 12px;
            display: inline-flex;
            align-items: center;
            gap: 3px;
        }

        .stat-card .stat-trend.up {
            background: #f0fdf4;
            color: #16a34a;
        }

        .stat-card .stat-trend.down {
            background: #fef2f2;
            color: #dc2626;
        }

        .stat-card .stat-number {
            font-size: 1.5rem;
            font-weight: 800;
            color: #1a1a2e;
            line-height: 1.1;
            margin-bottom: 0.05rem;
            letter-spacing: -0.3px;
        }

        .stat-card .stat-label {
            font-size: 0.7rem;
            color: #6b7280;
            font-weight: 500;
            margin: 0;
        }

        .stat-card .stat-footer {
            margin-top: 0.4rem;
            padding-top: 0.4rem;
            border-top: 1px solid #f3f4f6;
            display: flex;
            align-items: center;
            justify-content: space-between;
            font-size: 0.6rem;
            color: #6b7280;
        }

        .stat-card .stat-footer .stat-change {
            display: flex;
            align-items: center;
            gap: 3px;
            font-weight: 600;
        }

        .stat-card .stat-footer .stat-change.up { color: #16a34a; }
        .stat-card .stat-footer .stat-change.down { color: #dc2626; }

        .stat-card .stat-footer .stat-time {
            font-size: 0.55rem;
            color: #9ca3af;
        }

        /* ============================================ */
        /* PROFILE CARD - MODERN */
        /* ============================================ */
        .profile-card {
            background: #ffffff;
            border-radius: 12px;
            border: 1px solid rgba(0,0,0,0.04);
            overflow: hidden;
            box-shadow: 0 2px 8px rgba(0,0,0,0.04);
            transition: all 0.3s ease;
        }

        .profile-card:hover {
            box-shadow: 0 8px 24px rgba(0,0,0,0.08);
            border-color: #f7971e;
        }

        .profile-card .profile-header {
            background: linear-gradient(135deg, #1a1a2e 0%, #2d2d4a 100%);
            padding: 2rem 2rem 1.5rem;
            color: #fff;
            position: relative;
        }

        .profile-card .profile-header .profile-avatar {
            width: 80px;
            height: 80px;
            border-radius: 50%;
            border: 4px solid rgba(255,255,255,0.2);
            object-fit: cover;
            background: rgba(255,255,255,0.1);
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 2.5rem;
            color: #fff;
            flex-shrink: 0;
        }

        .profile-card .profile-header .profile-avatar img {
            width: 100%;
            height: 100%;
            border-radius: 50%;
            object-fit: cover;
        }

        .profile-card .profile-header .profile-name {
            font-size: 1.5rem;
            font-weight: 700;
            margin: 0.5rem 0 0.2rem;
        }

        .profile-card .profile-header .profile-email {
            color: rgba(255,255,255,0.7);
            font-size: 0.9rem;
        }

        .profile-card .profile-body {
            padding: 1.5rem 2rem 2rem;
        }

        .profile-card .info-row {
            display: flex;
            padding: 0.7rem 0;
            border-bottom: 1px solid #f3f4f6;
        }

        .profile-card .info-row:last-child {
            border-bottom: none;
        }

        .profile-card .info-label {
            width: 150px;
            font-weight: 600;
            color: #6b7280;
            font-size: 0.8rem;
            flex-shrink: 0;
        }

        .profile-card .info-label i {
            width: 20px;
            color: #9ca3af;
            margin-right: 6px;
        }

        .profile-card .info-value {
            flex: 1;
            color: #1a1a2e;
            font-size: 0.9rem;
        }

        /* Badge styles - sama dengan users.php */
        .status-badge {
            padding: 0.15rem 0.6rem;
            border-radius: 12px;
            font-size: 0.7rem;
            font-weight: 600;
            display: inline-flex;
            align-items: center;
            gap: 3px;
        }

        .status-badge.active {
            background: #d1fae5;
            color: #065f46;
        }

        .status-badge.suspended {
            background: #fee2e2;
            color: #991b1b;
        }

        .role-badge {
            padding: 0.15rem 0.6rem;
            border-radius: 12px;
            font-size: 0.7rem;
            font-weight: 600;
            display: inline-flex;
            align-items: center;
            gap: 3px;
        }

        .role-badge.admin {
            background: #dbeafe;
            color: #1e40af;
        }

        .role-badge.user {
            background: #d1fae5;
            color: #065f46;
        }

        .role-badge.seller {
            background: #ede9fe;
            color: #5b21b6;
        }

        .verified-badge {
            padding: 0.15rem 0.6rem;
            border-radius: 12px;
            font-size: 0.7rem;
            font-weight: 600;
            display: inline-flex;
            align-items: center;
            gap: 3px;
        }

        .verified-badge.verified {
            background: #d1fae5;
            color: #065f46;
        }

        .verified-badge.unverified {
            background: #fef3c7;
            color: #92400e;
        }

        /* ============================================ */
        /* BUTTON */
        /* ============================================ */
        .btn-back {
            border-radius: 8px;
            padding: 0.4rem 1.2rem;
            font-weight: 600;
            font-size: 0.8rem;
            border: 1px solid #e5e7eb;
            color: #4b5563;
            background: #fff;
            transition: all 0.3s ease;
        }

        .btn-back:hover {
            background: #f3f4f6;
            border-color: #d1d5db;
            transform: translateY(-1px);
        }

        .btn-back i {
            margin-right: 6px;
        }

        .btn-action-group .btn {
            border-radius: 8px;
            padding: 0.4rem 1.2rem;
            font-weight: 600;
            font-size: 0.8rem;
            transition: all 0.3s ease;
            border: none;
        }

        .btn-action-group .btn i {
            margin-right: 6px;
        }

        .btn-action-group .btn-danger {
            background: #ef4444;
            color: #fff;
        }

        .btn-action-group .btn-danger:hover {
            background: #dc2626;
            transform: translateY(-2px);
            box-shadow: 0 4px 12px rgba(239, 68, 68, 0.3);
        }

        .btn-action-group .btn-success {
            background: #22c55e;
            color: #fff;
        }

        .btn-action-group .btn-success:hover {
            background: #16a34a;
            transform: translateY(-2px);
            box-shadow: 0 4px 12px rgba(34, 197, 94, 0.3);
        }

        .btn-action-group .btn-secondary {
            background: #f3f4f6;
            color: #4b5563;
        }

        .btn-action-group .btn-secondary:hover {
            background: #e5e7eb;
            transform: translateY(-2px);
        }

        /* ============================================ */
        /* FOOTER */
        /* ============================================ */
        .dashboard-footer {
            text-align: center;
            padding: 1rem 0 0.3rem;
            border-top: 1px solid #f0f0f0;
            color: #9ca3af;
            font-size: 0.7rem;
            margin-top: 1.5rem;
        }

        /* ============================================ */
        /* RESPONSIVE - SAMA DENGAN USERS.PHP */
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
                padding: 0.8rem 1.2rem;
            }

            .dashboard-header h2 { font-size: 1.1rem; }
            .content-wrapper { padding: 1rem 1.2rem; }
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
            .stat-card .stat-number { font-size: 1.2rem; }
            .stat-card { padding: 0.6rem 0.8rem; }
            .stat-card .stat-icon { width: 32px; height: 32px; font-size: 0.85rem; }
            .dashboard-header .welcome-text { font-size: 0.75rem; }
            .dashboard-header .header-actions .btn {
                font-size: 0.65rem;
                padding: 0.2rem 0.5rem;
            }
            
            .profile-card .profile-header {
                padding: 1.5rem;
            }

            .profile-card .profile-body {
                padding: 1rem 1.5rem;
            }

            .profile-card .info-row {
                flex-direction: column;
                gap: 4px;
            }

            .profile-card .info-label {
                width: 100%;
                font-size: 0.75rem;
            }

            .profile-card .profile-header .profile-avatar {
                width: 60px;
                height: 60px;
                font-size: 2rem;
            }

            .profile-card .profile-header .profile-name {
                font-size: 1.2rem;
            }

            .btn-action-group .btn {
                font-size: 0.7rem;
                padding: 0.3rem 0.8rem;
                margin-bottom: 4px;
            }
        }

        @media (max-width: 576px) {
            .content-wrapper { padding: 0.6rem 0.6rem 1rem; }
            .stat-card { padding: 0.5rem 0.6rem; }
            .stat-card .stat-number { font-size: 1rem; }
            .stat-card .stat-icon {
                width: 28px;
                height: 28px;
                font-size: 0.75rem;
            }
            .dashboard-header {
                padding: 0.6rem 0.8rem;
            }
            .dashboard-header h2 { font-size: 0.9rem; }
            .dashboard-header .welcome-text { font-size: 0.65rem; }
            
            .profile-card .profile-header .profile-avatar {
                width: 50px;
                height: 50px;
                font-size: 1.5rem;
            }
            
            .profile-card .profile-header .profile-name {
                font-size: 1rem;
            }
            
            .profile-card .profile-header .profile-email {
                font-size: 0.75rem;
            }
            
            .btn-back {
                font-size: 0.7rem;
                padding: 0.3rem 0.8rem;
            }
            
            .btn-action-group .btn {
                font-size: 0.65rem;
                padding: 0.25rem 0.6rem;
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
<!-- SIDEBAR - SAMA DENGAN USERS.PHP -->
<!-- ============================================ -->
<div class="sidebar" id="sidebar">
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
        <li class="menu-label">Main</li>
        <li class="nav-item">
            <a href="dashboard.php" class="nav-link">
                <i class="fas fa-th-large"></i> 
                <span class="nav-text">Dashboard</span>
            </a>
        </li>

        <li class="menu-label">User Management</li>
        <li class="nav-item">
            <a href="users.php" class="nav-link active">
                <i class="fas fa-users"></i> 
                <span class="nav-text">Users</span>
                <span class="badge bg-info"><?php echo number_format($total_users); ?></span>
            </a>
        </li>
        <li class="nav-item">
            <a href="verifikasi_seller.php" class="nav-link">
                <i class="fas fa-user-check"></i> 
                <span class="nav-text">Verifikasi Seller</span>
                <span class="badge bg-warning"><?php echo number_format($total_sellers); ?></span>
            </a>
        </li>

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

        <li class="menu-label">Business</li>
        <li class="nav-item">
            <a href="business.php" class="nav-link">
                <i class="fas fa-building"></i> 
                <span class="nav-text">Business Directory</span>
                <span class="badge bg-info"><?php echo number_format($total_business); ?></span>
            </a>
        </li>

        <li class="menu-label">Marketplace</li>
        <li class="nav-item">
            <a href="marketplace.php" class="nav-link">
                <i class="fas fa-store"></i> 
                <span class="nav-text">Marketplace</span>
                <span class="badge bg-warning"><?php echo number_format($total_pending); ?></span>
            </a>
        </li>

        <li class="menu-label">UMKM</li>
        <li class="nav-item">
            <a href="umkm_brand.php" class="nav-link">
                <i class="fas fa-handshake"></i> 
                <span class="nav-text">Brands</span>
                <span class="badge bg-info"><?php echo number_format($total_umkm); ?></span>
            </a>
        </li>
        <li class="nav-item">
            <a href="umkm_product.php" class="nav-link">
                <i class="fas fa-boxes"></i> 
                <span class="nav-text">Products</span>
                <span class="badge bg-info"><?php echo number_format($total_umkm_products); ?></span>
            </a>
        </li>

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
                <span class="badge bg-info"><?php echo number_format($total_bazaar_registrations); ?></span>
            </a>
        </li>

        <li class="menu-label">Communication</li>
        <li class="nav-item">
            <a href="chat_admin.php" class="nav-link">
                <i class="fas fa-comment-dots"></i> 
                <span class="nav-text">Chat Admin</span>
                <span class="badge bg-danger"><?php echo number_format($total_unread_messages); ?></span>
            </a>
        </li>

        <li class="menu-label">Investment</li>
        <li class="nav-item">
            <a href="investment.php" class="nav-link">
                <i class="fas fa-chart-line"></i> 
                <span class="nav-text">Requests</span>
                <span class="badge bg-info"><?php echo number_format($total_investment); ?></span>
            </a>
        </li>

        <li class="menu-label">Subscription</li>
        <li class="nav-item">
            <a href="subscriptions.php" class="nav-link">
                <i class="fas fa-crown"></i> 
                <span class="nav-text">Subscriptions</span>
                <span class="badge bg-info"><?php echo number_format($total_subscriptions); ?></span>
            </a>
        </li>

        <li class="menu-label">Payments</li>
        <li class="nav-item">
            <a href="payments.php" class="nav-link">
                <i class="fas fa-credit-card"></i> 
                <span class="nav-text">Payments</span>
                <span class="badge bg-info"><?php echo number_format($total_payments); ?></span>
            </a>
        </li>

        <li class="menu-label">Services</li>
        <li class="nav-item">
            <a href="lost_found.php" class="nav-link">
                <i class="fas fa-search"></i> 
                <span class="nav-text">Lost & Found</span>
                <span class="badge bg-info"><?php echo number_format($total_lostfound_all); ?></span>
            </a>
        </li>
        <li class="nav-item">
            <a href="reviews.php" class="nav-link">
                <i class="fas fa-star"></i> 
                <span class="nav-text">Reviews</span>
                <span class="badge bg-info"><?php echo number_format($total_reviews); ?></span>
            </a>
        </li>

        <li class="menu-label">Reports</li>
        <li class="nav-item">
            <a href="reports.php" class="nav-link">
                <i class="fas fa-flag"></i> 
                <span class="nav-text">Reports</span>
                <span class="badge bg-info"><?php echo number_format($total_reports); ?></span>
            </a>
        </li>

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
                <span class="badge bg-danger"><?php echo number_format($total_notifications); ?></span>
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

        <li class="menu-label">Account</li>
        <li class="nav-item">
            <a href="logout.php" class="nav-link" style="color: #ef4444;">
                <i class="fas fa-sign-out-alt" style="color: #ef4444;"></i> 
                <span class="nav-text">Logout</span>
            </a>
        </li>
    </ul>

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
                        <i class="fas fa-user-circle"></i> 
                        User Detail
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
                <a href="../index.php" class="btn btn-outline-dark btn-sm me-1">
                    <i class="fas fa-globe"></i> Website
                </a>
                <button onclick="location.reload()" class="btn btn-dark btn-sm me-1">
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
        <!-- STATISTICS CARDS - SAMA DENGAN USERS.PHP (6 CARD) -->
        <!-- ============================================ -->
        <div class="row g-3">
            <!-- Card 1: Total Users -->
            <div class="col-xl-2 col-lg-4 col-md-6 col-6">
                <div class="stat-card blue">
                    <div class="stat-top">
                        <div class="stat-icon blue"><i class="fas fa-users"></i></div>
                        <span class="stat-trend up"><i class="fas fa-arrow-up"></i> +<?php echo $total_new_this_month; ?></span>
                    </div>
                    <div class="stat-number"><?php echo number_format($total_users); ?></div>
                    <div class="stat-label">Total Users</div>
                    <div class="stat-footer">
                        <span class="stat-change up"><i class="fas fa-arrow-up"></i> Terdaftar</span>
                        <span class="stat-time"><i class="far fa-clock"></i> Bulan ini</span>
                    </div>
                </div>
            </div>

            <!-- Card 2: Active Users -->
            <div class="col-xl-2 col-lg-4 col-md-6 col-6">
                <div class="stat-card green">
                    <div class="stat-top">
                        <div class="stat-icon green"><i class="fas fa-user-check"></i></div>
                        <span class="stat-trend up"><i class="fas fa-arrow-up"></i> <?php echo $total_users > 0 ? round(($total_active / $total_users) * 100) : 0; ?>%</span>
                    </div>
                    <div class="stat-number"><?php echo number_format($total_active); ?></div>
                    <div class="stat-label">Active Users</div>
                    <div class="stat-footer">
                        <span class="stat-change up"><i class="fas fa-check-circle"></i> Aktif</span>
                        <span class="stat-time"><i class="far fa-user"></i> Online</span>
                    </div>
                </div>
            </div>

            <!-- Card 3: Suspended -->
            <div class="col-xl-2 col-lg-4 col-md-6 col-6">
                <div class="stat-card red">
                    <div class="stat-top">
                        <div class="stat-icon red"><i class="fas fa-user-slash"></i></div>
                        <span class="stat-trend down"><i class="fas fa-arrow-down"></i> <?php echo $total_users > 0 ? round(($total_suspended / $total_users) * 100) : 0; ?>%</span>
                    </div>
                    <div class="stat-number"><?php echo number_format($total_suspended); ?></div>
                    <div class="stat-label">Suspended</div>
                    <div class="stat-footer">
                        <span class="stat-change down"><i class="fas fa-times-circle"></i> Nonaktif</span>
                        <span class="stat-time"><i class="far fa-clock"></i> Diblokir</span>
                    </div>
                </div>
            </div>

            <!-- Card 4: Sellers -->
            <div class="col-xl-2 col-lg-4 col-md-6 col-6">
                <div class="stat-card orange">
                    <div class="stat-top">
                        <div class="stat-icon orange"><i class="fas fa-store"></i></div>
                        <span class="stat-trend up"><i class="fas fa-arrow-up"></i> Terdaftar</span>
                    </div>
                    <div class="stat-number"><?php echo number_format($total_seller); ?></div>
                    <div class="stat-label">Sellers</div>
                    <div class="stat-footer">
                        <span class="stat-change up"><i class="fas fa-store"></i> Aktif</span>
                        <span class="stat-time"><i class="far fa-building"></i> UMKM</span>
                    </div>
                </div>
            </div>

            <!-- Card 5: Administrators -->
            <div class="col-xl-2 col-lg-4 col-md-6 col-6">
                <div class="stat-card purple">
                    <div class="stat-top">
                        <div class="stat-icon purple"><i class="fas fa-user-shield"></i></div>
                        <span class="stat-trend up"><i class="fas fa-arrow-up"></i> <?php echo $total_users > 0 ? round(($total_admin / $total_users) * 100) : 0; ?>%</span>
                    </div>
                    <div class="stat-number"><?php echo number_format($total_admin); ?></div>
                    <div class="stat-label">Administrators</div>
                    <div class="stat-footer">
                        <span class="stat-change up"><i class="fas fa-crown"></i> Admin</span>
                        <span class="stat-time"><i class="far fa-shield-alt"></i> Level 1</span>
                    </div>
                </div>
            </div>

            <!-- Card 6: Regular Users -->
            <div class="col-xl-2 col-lg-4 col-md-6 col-6">
                <div class="stat-card teal">
                    <div class="stat-top">
                        <div class="stat-icon teal"><i class="fas fa-user"></i></div>
                        <span class="stat-trend up"><i class="fas fa-arrow-up"></i> <?php echo $total_users > 0 ? round(($total_user_role / $total_users) * 100) : 0; ?>%</span>
                    </div>
                    <div class="stat-number"><?php echo number_format($total_user_role); ?></div>
                    <div class="stat-label">Regular Users</div>
                    <div class="stat-footer">
                        <span class="stat-change up"><i class="fas fa-users"></i> Member</span>
                        <span class="stat-time"><i class="far fa-user-circle"></i> Standar</span>
                    </div>
                </div>
            </div>
        </div>

        <!-- ============================================ -->
        <!-- PROFILE CARD -->
        <!-- ============================================ -->
        <div class="row mt-3">
            <div class="col-lg-10 mx-auto">
                <div class="profile-card">
                    <!-- Header Profile -->
                    <div class="profile-header">
                        <div class="d-flex align-items-center flex-wrap">
                            <div class="profile-avatar me-4">
                                <?php if(!empty($user['foto'])): ?>
                                    <img src="../uploads/profile/<?php echo $user['foto']; ?>" 
                                         alt="Profile Photo"
                                         onerror="this.style.display='none'; this.parentElement.innerHTML='<i class=\'fas fa-user\'></i>'">
                                <?php else: ?>
                                    <i class="fas fa-user"></i>
                                <?php endif; ?>
                            </div>
                            <div>
                                <div class="profile-name">
                                    <?php echo htmlspecialchars($user['nama_lengkap']); ?>
                                </div>
                                <div class="profile-email">
                                    <i class="fas fa-envelope me-2"></i>
                                    <?php echo htmlspecialchars($user['email']); ?>
                                </div>
                                <div class="mt-2">
                                    <span class="status-badge <?php echo $user['status']; ?> me-2">
                                        <i class="fas fa-<?php echo $user['status'] == 'active' ? 'check-circle' : 'times-circle'; ?> me-1"></i>
                                        <?php echo ucfirst($user['status']); ?>
                                    </span>
                                    <span class="role-badge <?php echo $user['role']; ?>">
                                        <i class="fas fa-<?php echo $user['role'] == 'admin' ? 'crown' : ($user['role'] == 'seller' ? 'store' : 'user'); ?> me-1"></i>
                                        <?php echo ucfirst($user['role']); ?>
                                    </span>
                                    <span class="verified-badge <?php echo $user['email_verified'] == 1 ? 'verified' : 'unverified'; ?> ms-2">
                                        <i class="fas fa-<?php echo $user['email_verified'] == 1 ? 'check-circle' : 'times-circle'; ?> me-1"></i>
                                        <?php echo $user['email_verified'] == 1 ? 'Terverifikasi' : 'Belum'; ?>
                                    </span>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Body Profile -->
                    <div class="profile-body">
                        <div class="row">
                            <div class="col-md-6">
                                <div class="info-row">
                                    <div class="info-label">
                                        <i class="fas fa-id-card"></i> ID User
                                    </div>
                                    <div class="info-value">
                                        <span class="fw-bold">#<?php echo $user['id']; ?></span>
                                    </div>
                                </div>

                                <div class="info-row">
                                    <div class="info-label">
                                        <i class="fas fa-user"></i> Nama Lengkap
                                    </div>
                                    <div class="info-value">
                                        <?php echo htmlspecialchars($user['nama_lengkap']); ?>
                                    </div>
                                </div>

                                <div class="info-row">
                                    <div class="info-label">
                                        <i class="fas fa-envelope"></i> Email
                                    </div>
                                    <div class="info-value">
                                        <?php echo htmlspecialchars($user['email']); ?>
                                    </div>
                                </div>

                                <div class="info-row">
                                    <div class="info-label">
                                        <i class="fas fa-phone"></i> No. HP
                                    </div>
                                    <div class="info-value">
                                        <?php echo !empty($user['no_hp']) ? htmlspecialchars($user['no_hp']) : '<span class="text-muted">-</span>'; ?>
                                    </div>
                                </div>
                            </div>

                            <div class="col-md-6">
                                <div class="info-row">
                                    <div class="info-label">
                                        <i class="fas fa-user-shield"></i> Role
                                    </div>
                                    <div class="info-value">
                                        <span class="role-badge <?php echo $user['role']; ?>">
                                            <i class="fas fa-<?php echo $user['role'] == 'admin' ? 'crown' : ($user['role'] == 'seller' ? 'store' : 'user'); ?> me-1"></i>
                                            <?php echo ucfirst($user['role']); ?>
                                        </span>
                                    </div>
                                </div>

                                <div class="info-row">
                                    <div class="info-label">
                                        <i class="fas fa-circle"></i> Status
                                    </div>
                                    <div class="info-value">
                                        <span class="status-badge <?php echo $user['status']; ?>">
                                            <i class="fas fa-<?php echo $user['status'] == 'active' ? 'check-circle' : 'times-circle'; ?> me-1"></i>
                                            <?php echo ucfirst($user['status']); ?>
                                        </span>
                                    </div>
                                </div>

                                <div class="info-row">
                                    <div class="info-label">
                                        <i class="fas fa-check-circle"></i> Verifikasi Email
                                    </div>
                                    <div class="info-value">
                                        <span class="verified-badge <?php echo $user['email_verified'] == 1 ? 'verified' : 'unverified'; ?>">
                                            <i class="fas fa-<?php echo $user['email_verified'] == 1 ? 'check-circle' : 'times-circle'; ?> me-1"></i>
                                            <?php echo $user['email_verified'] == 1 ? 'Terverifikasi' : 'Belum Terverifikasi'; ?>
                                        </span>
                                    </div>
                                </div>

                                <div class="info-row">
                                    <div class="info-label">
                                        <i class="fas fa-calendar-alt"></i> Bergabung
                                    </div>
                                    <div class="info-value">
                                        <?php echo date('d F Y, H:i', strtotime($user['created_at'])); ?>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <!-- Action Buttons -->
                        <div class="mt-4 pt-3 border-top">
                            <div class="d-flex flex-wrap align-items-center gap-2">
                                <a href="users.php" class="btn-back">
                                    <i class="fas fa-arrow-left"></i> Kembali
                                </a>
                                
                                <div class="btn-action-group ms-auto">
                                    <?php if($user['role'] != 'admin'): ?>
                                        <?php if($user['status'] == 'active'): ?>
                                            <a href="user_suspend.php?id=<?php echo $user['id']; ?>" 
                                               class="btn btn-danger"
                                               onclick="return confirm('Apakah Anda yakin ingin menonaktifkan akun ini?')">
                                                <i class="fas fa-pause"></i> Nonaktifkan
                                            </a>
                                        <?php else: ?>
                                            <a href="user_activate.php?id=<?php echo $user['id']; ?>" 
                                               class="btn btn-success"
                                               onclick="return confirm('Apakah Anda yakin ingin mengaktifkan akun ini?')">
                                                <i class="fas fa-play"></i> Aktifkan
                                            </a>
                                        <?php endif; ?>
                                    <?php else: ?>
                                        <span class="btn btn-secondary" style="cursor: default;">
                                            <i class="fas fa-lock"></i> Admin (Tidak bisa diubah)
                                        </span>
                                    <?php endif; ?>
                                </div>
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
                <i class="fas fa-code"></i> User Detail VISIT Batam 
                &copy; <?php echo date('Y'); ?> 
                <span class="mx-2">|</span> 
                <i class="fas fa-user"></i> Detail User: <strong><?php echo htmlspecialchars($user['nama_lengkap']); ?></strong>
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
    // SIDEBAR TOGGLE - SAMA DENGAN USERS.PHP
    // ============================================ //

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

    if (sidebarOverlay) {
        sidebarOverlay.addEventListener('click', function() {
            sidebar.classList.remove('show');
            sidebarOverlay.classList.remove('show');
            document.body.style.overflow = '';
        });
    }

    if (sidebarClose) {
        sidebarClose.addEventListener('click', function() {
            sidebar.classList.remove('show');
            sidebarOverlay.classList.remove('show');
            document.body.style.overflow = '';
        });
    }

    window.addEventListener('resize', function() {
        if (window.innerWidth > 992) {
            sidebar.classList.remove('show');
            sidebarOverlay.classList.remove('show');
            document.body.style.overflow = '';
        }
    });

    document.addEventListener('keydown', function(e) {
        if (e.key === 'Escape' && sidebar.classList.contains('show')) {
            sidebar.classList.remove('show');
            sidebarOverlay.classList.remove('show');
            document.body.style.overflow = '';
        }
    });

    document.querySelectorAll('.sidebar-menu .nav-link').forEach(function(link) {
        link.addEventListener('click', function() {
            if (window.innerWidth <= 992) {
                sidebar.classList.remove('show');
                sidebarOverlay.classList.remove('show');
                document.body.style.overflow = '';
            }
        });
    });

    console.log('👤 User Detail - <?php echo htmlspecialchars($user['nama_lengkap']); ?>');
    console.log('📋 ID: #<?php echo $user['id']; ?>');
    console.log('📧 Email: <?php echo htmlspecialchars($user['email']); ?>');
    console.log('🔒 Role: <?php echo ucfirst($user['role']); ?>');
    console.log('📊 Status: <?php echo ucfirst($user['status']); ?>');
</script>

</body>
</html>