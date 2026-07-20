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

// ============================================ //
// FITUR FILTER & SEARCH
// ============================================ //

// Variabel untuk filter
$search = isset($_GET['search']) ? trim($_GET['search']) : '';
$filter_role = isset($_GET['role']) ? $_GET['role'] : '';
$filter_status = isset($_GET['status']) ? $_GET['status'] : '';

// Membangun query dengan filter
$where_conditions = [];
$params = [];
$types = "";

if (!empty($search)) {
    $where_conditions[] = "(nama_lengkap LIKE ? OR email LIKE ? OR no_hp LIKE ?)";
    $search_term = "%$search%";
    $params[] = $search_term;
    $params[] = $search_term;
    $params[] = $search_term;
    $types .= "sss";
}

if (!empty($filter_role)) {
    $where_conditions[] = "role = ?";
    $params[] = $filter_role;
    $types .= "s";
}

if (!empty($filter_status)) {
    $where_conditions[] = "status = ?";
    $params[] = $filter_status;
    $types .= "s";
}

$where_clause = !empty($where_conditions) ? "WHERE " . implode(" AND ", $where_conditions) : "";

// Query dengan filter dan sorting
$sql = "SELECT * FROM users $where_clause ORDER BY id DESC";

if (!empty($params)) {
    $stmt = mysqli_prepare($conn, $sql);
    if ($stmt) {
        mysqli_stmt_bind_param($stmt, $types, ...$params);
        mysqli_stmt_execute($stmt);
        $data = mysqli_stmt_get_result($stmt);
    } else {
        $data = mysqli_query($conn, $sql);
    }
} else {
    $data = mysqli_query($conn, $sql);
}

// Hitung total user dengan filter
$count_sql = "SELECT COUNT(*) as total FROM users $where_clause";
if (!empty($params)) {
    $stmt_count = mysqli_prepare($conn, $count_sql);
    if ($stmt_count) {
        mysqli_stmt_bind_param($stmt_count, $types, ...$params);
        mysqli_stmt_execute($stmt_count);
        $count_result = mysqli_stmt_get_result($stmt_count);
        $total_user = mysqli_fetch_assoc($count_result)['total'];
    } else {
        $count_result = mysqli_query($conn, $count_sql);
        $total_user = mysqli_fetch_assoc($count_result)['total'];
    }
} else {
    $count_result = mysqli_query($conn, $count_sql);
    $total_user = mysqli_fetch_assoc($count_result)['total'];
}

// Statistik
$total_active = mysqli_num_rows(mysqli_query($conn, "SELECT * FROM users WHERE status='active'"));
$total_suspended = mysqli_num_rows(mysqli_query($conn, "SELECT * FROM users WHERE status='suspended'"));
$total_admin = mysqli_num_rows(mysqli_query($conn, "SELECT * FROM users WHERE role='admin'"));
$total_user_role = mysqli_num_rows(mysqli_query($conn, "SELECT * FROM users WHERE role='user'"));
$total_seller = mysqli_num_rows(mysqli_query($conn, "SELECT * FROM users WHERE role='seller'"));
$total_pending = mysqli_num_rows(mysqli_query($conn, "SELECT * FROM marketplace_posts WHERE status = 'pending'"));
$total_unread_messages = mysqli_num_rows(mysqli_query($conn, "SELECT * FROM marketplace_messages WHERE is_read = 0 AND receiver_id = " . $_SESSION['id'] . " AND deleted_at IS NULL"));
$total_new_this_month = mysqli_num_rows(mysqli_query($conn, "SELECT * FROM users WHERE MONTH(created_at) = MONTH(CURRENT_DATE()) AND YEAR(created_at) = YEAR(CURRENT_DATE())"));

// Ambil data untuk dashboard sidebar
$total_users = $total_user;
$total_marketplace_all = mysqli_num_rows(mysqli_query($conn, "SELECT * FROM marketplace_posts"));
$total_umkm = mysqli_num_rows(mysqli_query($conn, "SELECT * FROM umkm_brands WHERE status='aktif'"));
$total_lostfound_all = mysqli_num_rows(mysqli_query($conn, "SELECT * FROM lost_found"));
$total_business = mysqli_num_rows(mysqli_query($conn, "SELECT * FROM business_directory WHERE status='aktif'"));
$total_events = mysqli_num_rows(mysqli_query($conn, "SELECT * FROM events"));
$total_news = mysqli_num_rows(mysqli_query($conn, "SELECT * FROM news"));
$total_bazaars = mysqli_num_rows(mysqli_query($conn, "SELECT * FROM bazaars"));
$total_bazaar_registrations = mysqli_num_rows(mysqli_query($conn, "SELECT * FROM bazaar_registrations"));
$total_investment = mysqli_num_rows(mysqli_query($conn, "SELECT * FROM investment_requests"));
$total_subscriptions = mysqli_num_rows(mysqli_query($conn, "SELECT * FROM subscription_packages"));
$total_active_subscriptions = mysqli_num_rows(mysqli_query($conn, "SELECT * FROM user_subscriptions WHERE status='active'"));
$total_reports = mysqli_num_rows(mysqli_query($conn, "SELECT * FROM reports_listing"));
$total_reviews = mysqli_num_rows(mysqli_query($conn, "SELECT * FROM reviews"));
$total_activity_logs = mysqli_num_rows(mysqli_query($conn, "SELECT * FROM activity_logs"));
$total_notifications = mysqli_num_rows(mysqli_query($conn, "SELECT * FROM notifications WHERE is_read=0"));
$total_payments = mysqli_num_rows(mysqli_query($conn, "SELECT * FROM payments"));
$total_paid_payments = mysqli_num_rows(mysqli_query($conn, "SELECT * FROM payments WHERE status='paid'"));
$total_guides = mysqli_num_rows(mysqli_query($conn, "SELECT * FROM guides"));
$total_banners = mysqli_num_rows(mysqli_query($conn, "SELECT * FROM banners"));
$total_sellers = mysqli_num_rows(mysqli_query($conn, "SELECT * FROM sellers WHERE status='aktif'"));
$total_favorites = mysqli_num_rows(mysqli_query($conn, "SELECT * FROM favorites"));
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>User Management - Admin VISIT Batam</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
    
    <style>
        /* ============================================ */
        /* GLOBAL STYLE */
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
        /* SIDEBAR STYLES */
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
        /* HEADER */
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
        /* STATISTICS CARDS - UKURAN KECIL */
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
        /* FILTER SECTION - SEJAJAR KE KANAN */
        /* ============================================ */
        .filter-section {
            background: #ffffff;
            border-radius: 12px;
            padding: 0.8rem 1.2rem;
            margin-bottom: 1.2rem;
            border: 1px solid rgba(0,0,0,0.04);
            box-shadow: 0 2px 8px rgba(0,0,0,0.04);
            transition: all 0.3s ease;
        }

        .filter-section:hover {
            box-shadow: 0 4px 16px rgba(0,0,0,0.08);
            border-color: #f7971e;
        }

        .filter-section .filter-row {
            display: flex;
            align-items: center;
            justify-content: flex-end;
            gap: 0.6rem;
            flex-wrap: wrap;
        }

        .filter-section .filter-row .form-control,
        .filter-section .filter-row .form-select {
            border-radius: 8px;
            border: 1.5px solid #e5e7eb;
            font-size: 0.78rem;
            padding: 0.3rem 0.7rem;
            background: #fafafa;
            transition: all 0.3s ease;
            height: 34px;
        }

        .filter-section .filter-row .form-control:focus,
        .filter-section .filter-row .form-select:focus {
            border-color: #f7971e;
            box-shadow: 0 0 0 3px rgba(247, 151, 30, 0.08);
            background: #fff;
        }

        .filter-section .filter-row .form-control {
            min-width: 180px;
            flex: 0 1 auto;
        }

        .filter-section .filter-row .form-select {
            min-width: 120px;
            flex: 0 1 auto;
        }

        .filter-section .filter-row .btn-group-custom {
            display: flex;
            gap: 4px;
            flex-shrink: 0;
        }

        .filter-section .filter-row .btn {
            border-radius: 8px;
            font-size: 0.72rem;
            font-weight: 600;
            padding: 0.3rem 0.8rem;
            transition: all 0.3s ease;
            border: none;
            height: 34px;
            display: inline-flex;
            align-items: center;
            gap: 4px;
        }

        .filter-section .filter-row .btn-filter {
            background: #1a1a2e;
            color: #fff;
        }

        .filter-section .filter-row .btn-filter:hover {
            background: #2d2d4a;
            transform: translateY(-1px);
            box-shadow: 0 4px 12px rgba(26, 26, 46, 0.2);
        }

        .filter-section .filter-row .btn-reset {
            background: #f3f4f6;
            color: #4b5563;
        }

        .filter-section .filter-row .btn-reset:hover {
            background: #e5e7eb;
            transform: translateY(-1px);
        }

        .filter-section .filter-row .btn-print {
            background: #22c55e;
            color: #fff;
        }

        .filter-section .filter-row .btn-print:hover {
            background: #16a34a;
            transform: translateY(-1px);
            box-shadow: 0 4px 12px rgba(34, 197, 94, 0.25);
        }

        .filter-section .filter-info {
            margin-top: 0.5rem;
            padding-top: 0.5rem;
            border-top: 1px solid #f3f4f6;
            font-size: 0.72rem;
            color: #6b7280;
            display: flex;
            align-items: center;
            justify-content: space-between;
            flex-wrap: wrap;
            gap: 0.3rem;
        }

        .filter-section .filter-info .result-info strong {
            color: #1a1a2e;
        }

        .filter-section .filter-info .result-info .highlight {
            color: #f7971e;
            font-weight: 600;
        }

        .filter-section .filter-info .result-stats {
            display: flex;
            gap: 6px;
            flex-wrap: wrap;
        }

        .filter-section .filter-info .result-stats .stat-item {
            display: flex;
            align-items: center;
            gap: 3px;
            font-size: 0.65rem;
            font-weight: 500;
            color: #4b5563;
        }

        .filter-section .filter-info .result-stats .stat-item .dot {
            width: 6px;
            height: 6px;
            border-radius: 50%;
            display: inline-block;
        }

        .filter-section .filter-info .result-stats .stat-item .dot.green { background: #22c55e; }
        .filter-section .filter-info .result-stats .stat-item .dot.red { background: #ef4444; }
        .filter-section .filter-info .result-stats .stat-item .dot.blue { background: #3b82f6; }
        .filter-section .filter-info .result-stats .stat-item .dot.purple { background: #8b5cf6; }

        /* ============================================ */
        /* TABLE */
        /* ============================================ */
        .section-title {
            font-size: 1.1rem;
            font-weight: 700;
            color: #1a1a2e;
            margin: 1.5rem 0 1rem;
            padding-bottom: 0.4rem;
            border-bottom: 2px solid #f0f0f0;
        }

        .section-title i { color: #f7971e; margin-right: 6px; }

        .table-wrapper {
            background: #ffffff;
            border-radius: 12px;
            border: 1px solid rgba(0,0,0,0.04);
            overflow: hidden;
            box-shadow: 0 2px 8px rgba(0,0,0,0.04);
            transition: all 0.3s ease;
        }

        .table-wrapper:hover {
            box-shadow: 0 4px 16px rgba(0,0,0,0.08);
            border-color: #f7971e;
        }

        .table-wrapper .table-header {
            padding: 0.6rem 1.2rem;
            border-bottom: 1px solid #f3f4f6;
            display: flex;
            align-items: center;
            justify-content: space-between;
            flex-wrap: wrap;
            gap: 0.3rem;
        }

        .table-wrapper .table-header h5 {
            font-weight: 700;
            font-size: 0.85rem;
            margin: 0;
            color: #1a1a2e;
        }

        .table-wrapper .table-header h5 i {
            color: #f7971e;
        }

        .table-wrapper .table-header .badge-total {
            background: #f3f4f6;
            color: #4b5563;
            padding: 0.05rem 0.5rem;
            border-radius: 12px;
            font-size: 0.65rem;
            font-weight: 600;
        }

        .table-wrapper .table-header .header-badges {
            display: flex;
            gap: 4px;
            flex-wrap: wrap;
        }

        .table-wrapper .table-header .header-badges .badge {
            font-size: 0.6rem;
            font-weight: 600;
            padding: 0.1rem 0.5rem;
        }

        .table-custom {
            margin: 0;
            width: 100%;
        }

        .table-custom thead {
            background: #f8fafc;
        }

        .table-custom thead th {
            font-weight: 600;
            font-size: 0.7rem;
            text-transform: uppercase;
            letter-spacing: 0.4px;
            padding: 0.5rem 1rem;
            color: #4b5563;
            border-bottom: 2px solid #f1f5f9;
            white-space: nowrap;
        }

        .table-custom tbody td {
            padding: 0.5rem 1rem;
            vertical-align: middle;
            font-size: 0.8rem;
            border-bottom: 1px solid #f1f5f9;
            color: #1a1a2e;
        }

        .table-custom tbody tr {
            transition: all 0.2s ease;
        }

        .table-custom tbody tr:hover {
            background: #f8fafc;
        }

        .table-custom tbody tr:last-child td {
            border-bottom: none;
        }

        /* User Info */
        .user-info {
            display: flex;
            align-items: center;
            gap: 10px;
        }

        .user-avatar {
            width: 34px;
            height: 34px;
            border-radius: 50%;
            object-fit: cover;
            background: linear-gradient(135deg, #e0e7ff, #dbeafe);
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 0.75rem;
            font-weight: 700;
            color: #4f46e5;
            border: 2px solid #fff;
            box-shadow: 0 2px 6px rgba(0,0,0,0.06);
            flex-shrink: 0;
        }

        .user-avatar img {
            width: 100%;
            height: 100%;
            border-radius: 50%;
            object-fit: cover;
        }

        .user-detail {
            display: flex;
            flex-direction: column;
        }

        .user-detail .user-name {
            font-weight: 600;
            font-size: 0.8rem;
            color: #1a1a2e;
        }

        .user-detail .user-id {
            font-size: 0.6rem;
            color: #9ca3af;
        }

        /* Status Badge */
        .status-badge {
            padding: 0.15rem 0.6rem;
            border-radius: 12px;
            font-size: 0.65rem;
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

        /* Role Badge */
        .role-badge {
            padding: 0.15rem 0.6rem;
            border-radius: 12px;
            font-size: 0.65rem;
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

        /* Action Buttons */
        .action-buttons {
            display: flex;
            gap: 3px;
            flex-wrap: wrap;
            justify-content: center;
        }

        .btn-action {
            border-radius: 6px;
            font-size: 0.6rem;
            font-weight: 600;
            padding: 0.15rem 0.5rem;
            transition: all 0.3s ease;
            border: none;
            display: inline-flex;
            align-items: center;
            gap: 3px;
        }

        .btn-action.btn-view {
            background: #dbeafe;
            color: #1e40af;
        }

        .btn-action.btn-view:hover {
            background: #bfdbfe;
            transform: translateY(-1px);
            box-shadow: 0 2px 8px rgba(37, 99, 235, 0.15);
        }

        .btn-action.btn-suspend {
            background: #fee2e2;
            color: #991b1b;
        }

        .btn-action.btn-suspend:hover {
            background: #fecaca;
            transform: translateY(-1px);
            box-shadow: 0 2px 8px rgba(220, 38, 38, 0.15);
        }

        .btn-action.btn-activate {
            background: #d1fae5;
            color: #065f46;
        }

        .btn-action.btn-activate:hover {
            background: #a7f3d0;
            transform: translateY(-1px);
            box-shadow: 0 2px 8px rgba(22, 163, 74, 0.15);
        }

        .btn-action.btn-admin-lock {
            background: #f3f4f6;
            color: #6b7280;
            cursor: default;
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
        /* PRINT */
        /* ============================================ */
        @media print {
            * { -webkit-print-color-adjust: exact !important; print-color-adjust: exact !important; }
            body { background: #fff !important; font-size: 10px !important; }
            .sidebar, .sidebar-overlay, .sidebar-toggle,
            .dashboard-header .header-actions,
            .filter-section .filter-row .btn,
            .action-buttons,
            .no-print { display: none !important; }
            .main-content { margin-left: 0 !important; padding: 0 !important; }
            .dashboard-header {
                border-bottom: 1px solid #ddd !important;
                padding: 0.5rem 1rem !important;
                position: static !important;
            }
            .content-wrapper { padding: 0.5rem 1rem !important; }
            .stat-card {
                border: 1px solid #ddd !important;
                box-shadow: none !important;
                padding: 0.4rem 0.6rem !important;
            }
            .stat-card .stat-number { font-size: 1rem !important; }
            .stat-card .stat-footer { display: none !important; }
            .filter-section {
                border: 1px solid #ddd !important;
                background: #f9f9f9 !important;
                box-shadow: none !important;
                padding: 0.4rem 0.8rem !important;
            }
            .table-wrapper {
                border: 1px solid #ddd !important;
                box-shadow: none !important;
            }
            .table-wrapper .table-header { padding: 0.3rem 0.8rem !important; }
            .table-custom thead { background: #f5f5f5 !important; }
            .table-custom thead th {
                border-bottom: 1px solid #ddd !important;
                padding: 0.2rem 0.5rem !important;
                font-size: 0.5rem !important;
            }
            .table-custom tbody td {
                padding: 0.2rem 0.5rem !important;
                font-size: 0.6rem !important;
            }
            .user-avatar { width: 24px !important; height: 24px !important; font-size: 0.6rem !important; }
            .dashboard-footer {
                margin-top: 0.5rem !important;
                border-top: 1px solid #ddd !important;
                font-size: 0.5rem !important;
            }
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
                padding: 0.8rem 1.2rem;
            }

            .dashboard-header h2 { font-size: 1.1rem; }
            .content-wrapper { padding: 1rem 1.2rem; }
            
            .filter-section .filter-row {
                flex-direction: column;
                align-items: stretch;
            }
            
            .filter-section .filter-row .form-control { min-width: 100%; flex: 1; }
            .filter-section .filter-row .form-select { min-width: 100%; flex: 1; }
            .filter-section .filter-row .btn-group-custom { justify-content: stretch; }
            .filter-section .filter-row .btn-group-custom .btn { flex: 1; }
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
            .table-custom thead th,
            .table-custom tbody td { padding: 0.3rem 0.5rem; }
            .user-avatar { width: 28px; height: 28px; font-size: 0.7rem; }
            .user-detail .user-name { font-size: 0.7rem; }
            .user-detail .user-id { font-size: 0.5rem; }
            .filter-section .filter-info { flex-direction: column; align-items: stretch; }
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
            .filter-section { padding: 0.6rem 0.8rem; }
            .table-wrapper .table-header { flex-direction: column; align-items: stretch; }
            .table-wrapper .table-header .header-badges { justify-content: center; }
            .action-buttons { justify-content: center; }
            .btn-action { font-size: 0.5rem; padding: 0.1rem 0.35rem; }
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
                <span class="badge bg-info"><?php echo number_format($total_umkm_products ?? 0); ?></span>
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
                        <i class="fas fa-users-cog"></i> 
                        User Management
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
        <!-- STATISTICS CARDS -->
        <!-- ============================================ -->
        <div class="row g-3">
            <div class="col-xl-2 col-lg-4 col-md-6 col-6">
                <div class="stat-card blue">
                    <div class="stat-top">
                        <div class="stat-icon blue"><i class="fas fa-users"></i></div>
                        <span class="stat-trend up"><i class="fas fa-arrow-up"></i> +<?php echo $total_new_this_month; ?></span>
                    </div>
                    <div class="stat-number"><?php echo number_format($total_user); ?></div>
                    <div class="stat-label">Total Users</div>
                    <div class="stat-footer">
                        <span class="stat-change up"><i class="fas fa-arrow-up"></i> Terdaftar</span>
                        <span class="stat-time"><i class="far fa-clock"></i> Bulan ini</span>
                    </div>
                </div>
            </div>

            <div class="col-xl-2 col-lg-4 col-md-6 col-6">
                <div class="stat-card green">
                    <div class="stat-top">
                        <div class="stat-icon green"><i class="fas fa-user-check"></i></div>
                        <span class="stat-trend up"><i class="fas fa-arrow-up"></i> <?php echo $total_user > 0 ? round(($total_active / $total_user) * 100) : 0; ?>%</span>
                    </div>
                    <div class="stat-number"><?php echo number_format($total_active); ?></div>
                    <div class="stat-label">Active Users</div>
                    <div class="stat-footer">
                        <span class="stat-change up"><i class="fas fa-check-circle"></i> Aktif</span>
                        <span class="stat-time"><i class="far fa-user"></i> Online</span>
                    </div>
                </div>
            </div>

            <div class="col-xl-2 col-lg-4 col-md-6 col-6">
                <div class="stat-card red">
                    <div class="stat-top">
                        <div class="stat-icon red"><i class="fas fa-user-slash"></i></div>
                        <span class="stat-trend down"><i class="fas fa-arrow-down"></i> <?php echo $total_user > 0 ? round(($total_suspended / $total_user) * 100) : 0; ?>%</span>
                    </div>
                    <div class="stat-number"><?php echo number_format($total_suspended); ?></div>
                    <div class="stat-label">Suspended</div>
                    <div class="stat-footer">
                        <span class="stat-change down"><i class="fas fa-times-circle"></i> Nonaktif</span>
                        <span class="stat-time"><i class="far fa-clock"></i> Diblokir</span>
                    </div>
                </div>
            </div>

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

            <div class="col-xl-2 col-lg-4 col-md-6 col-6">
                <div class="stat-card purple">
                    <div class="stat-top">
                        <div class="stat-icon purple"><i class="fas fa-user-shield"></i></div>
                        <span class="stat-trend up"><i class="fas fa-arrow-up"></i> <?php echo $total_user > 0 ? round(($total_admin / $total_user) * 100) : 0; ?>%</span>
                    </div>
                    <div class="stat-number"><?php echo number_format($total_admin); ?></div>
                    <div class="stat-label">Administrators</div>
                    <div class="stat-footer">
                        <span class="stat-change up"><i class="fas fa-crown"></i> Admin</span>
                        <span class="stat-time"><i class="far fa-shield-alt"></i> Level 1</span>
                    </div>
                </div>
            </div>

            <div class="col-xl-2 col-lg-4 col-md-6 col-6">
                <div class="stat-card teal">
                    <div class="stat-top">
                        <div class="stat-icon teal"><i class="fas fa-user"></i></div>
                        <span class="stat-trend up"><i class="fas fa-arrow-up"></i> <?php echo $total_user > 0 ? round(($total_user_role / $total_user) * 100) : 0; ?>%</span>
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
        <!-- FILTER SECTION - SEJAJAR KE KANAN -->
        <!-- ============================================ -->
        <div class="filter-section">
            <form method="GET" action="" id="filterForm">
                <div class="filter-row">
                    <input type="text" 
                           name="search" 
                           class="form-control" 
                           placeholder="🔍 Cari nama, email, atau no HP..."
                           value="<?php echo htmlspecialchars($search); ?>">

                    <select name="role" class="form-select" onchange="this.form.submit()">
                        <option value="">📌 Semua Role</option>
                        <option value="admin" <?php echo $filter_role == 'admin' ? 'selected' : ''; ?>>👑 Admin</option>
                        <option value="seller" <?php echo $filter_role == 'seller' ? 'selected' : ''; ?>>🏪 Seller</option>
                        <option value="user" <?php echo $filter_role == 'user' ? 'selected' : ''; ?>>👤 User</option>
                    </select>

                    <select name="status" class="form-select" onchange="this.form.submit()">
                        <option value="">📊 Semua Status</option>
                        <option value="active" <?php echo $filter_status == 'active' ? 'selected' : ''; ?>>✅ Active</option>
                        <option value="suspended" <?php echo $filter_status == 'suspended' ? 'selected' : ''; ?>>⛔ Suspended</option>
                    </select>

                    <div class="btn-group-custom">
                        <button type="submit" class="btn btn-filter">
                            <i class="fas fa-search"></i> Cari
                        </button>
                        <a href="users.php" class="btn btn-reset" title="Reset Filter">
                            <i class="fas fa-undo"></i>
                        </a>
                        <button type="button" class="btn btn-print" onclick="window.print()" title="Cetak">
                            <i class="fas fa-print"></i>
                        </button>
                    </div>
                </div>

                <div class="filter-info">
                    <div class="result-info">
                        <i class="fas fa-database me-1"></i>
                        Menampilkan <strong><?php echo number_format($total_user); ?></strong> pengguna
                        <?php if(!empty($search)): ?>
                            dari hasil pencarian "<span class="highlight"><?php echo htmlspecialchars($search); ?></span>"
                        <?php endif; ?>
                        <?php if(!empty($filter_role)): ?>
                            dengan role <span class="highlight"><?php echo ucfirst($filter_role); ?></span>
                        <?php endif; ?>
                        <?php if(!empty($filter_status)): ?>
                            dengan status <span class="highlight"><?php echo ucfirst($filter_status); ?></span>
                        <?php endif; ?>
                    </div>
                    <div class="result-stats">
                        <span class="stat-item">
                            <span class="dot green"></span> <?php echo $total_active; ?> Active
                        </span>
                        <span class="stat-item">
                            <span class="dot red"></span> <?php echo $total_suspended; ?> Suspended
                        </span>
                        <span class="stat-item">
                            <span class="dot blue"></span> <?php echo $total_admin; ?> Admin
                        </span>
                        <span class="stat-item">
                            <span class="dot purple"></span> <?php echo $total_seller; ?> Seller
                        </span>
                    </div>
                </div>
            </form>
        </div>

        <!-- ============================================ -->
        <!-- TABLE -->
        <!-- ============================================ -->
        <div class="section-title">
            <i class="fas fa-list"></i> Daftar Pengguna
            <span class="badge bg-light text-dark ms-2"><?php echo number_format($total_user); ?> total</span>
        </div>

        <div class="table-wrapper">
            <div class="table-header">
                <h5>
                    <i class="fas fa-users"></i> Data Pengguna
                    <span class="badge-total"><?php echo number_format($total_user); ?> total</span>
                </h5>
                <div class="header-badges no-print">
                    <span class="badge bg-success">Active: <?php echo $total_active; ?></span>
                    <span class="badge bg-danger">Suspended: <?php echo $total_suspended; ?></span>
                    <span class="badge bg-primary">Admin: <?php echo $total_admin; ?></span>
                    <span class="badge bg-purple">Seller: <?php echo $total_seller; ?></span>
                </div>
            </div>

            <div class="table-responsive">
                <table class="table table-custom">
                    <thead>
                        <tr>
                            <th>ID</th>
                            <th>User</th>
                            <th>Email</th>
                            <th>No HP</th>
                            <th>Role</th>
                            <th>Status</th>
                            <th class="text-center no-print">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if(mysqli_num_rows($data) > 0): ?>
                            <?php while($user = mysqli_fetch_array($data)): ?>
                            <tr>
                                <td>
                                    <span class="fw-bold">#<?php echo $user['id']; ?></span>
                                </td>
                                <td>
                                    <div class="user-info">
                                        <div class="user-avatar">
                                            <?php if(!empty($user['foto'])): ?>
                                                <img src="../uploads/profile/<?php echo $user['foto']; ?>" 
                                                     alt="Avatar"
                                                     onerror="this.style.display='none'; this.parentElement.textContent='<?php echo strtoupper(substr($user['nama_lengkap'] ?? 'U', 0, 2)); ?>'">
                                            <?php else: ?>
                                                <?php echo strtoupper(substr($user['nama_lengkap'] ?? 'U', 0, 2)); ?>
                                            <?php endif; ?>
                                        </div>
                                        <div class="user-detail">
                                            <span class="user-name"><?php echo htmlspecialchars($user['nama_lengkap'] ?? '-'); ?></span>
                                            <span class="user-id">ID: #<?php echo $user['id']; ?> • <?php echo date('d M Y', strtotime($user['created_at'])); ?></span>
                                        </div>
                                    </div>
                                </td>
                                <td>
                                    <div><?php echo htmlspecialchars($user['email']); ?></div>
                                </td>
                                <td>
                                    <?php echo !empty($user['no_hp']) ? htmlspecialchars($user['no_hp']) : '<span class="text-muted">-</span>'; ?>
                                </td>
                                <td>
                                    <span class="role-badge <?php echo $user['role']; ?>">
                                        <i class="fas fa-<?php echo $user['role'] == 'admin' ? 'crown' : ($user['role'] == 'seller' ? 'store' : 'user'); ?>"></i>
                                        <?php echo ucfirst($user['role']); ?>
                                    </span>
                                </td>
                                <td>
                                    <span class="status-badge <?php echo $user['status']; ?>">
                                        <i class="fas fa-<?php echo $user['status'] == 'active' ? 'check-circle' : 'times-circle'; ?>"></i>
                                        <?php echo ucfirst($user['status']); ?>
                                    </span>
                                </td>
                                <td class="text-center no-print">
                                    <div class="action-buttons">
                                        <a href="user_detail.php?id=<?php echo $user['id']; ?>" 
                                           class="btn btn-action btn-view" title="Detail">
                                            <i class="fas fa-eye"></i> Detail
                                        </a>
                                        
                                        <?php if($user['role'] != 'admin'): ?>
                                            <?php if($user['status'] == 'active'): ?>
                                                <a href="user_suspend.php?id=<?php echo $user['id']; ?>" 
                                                   class="btn btn-action btn-suspend"
                                                   onclick="return confirm('Apakah Anda yakin ingin menonaktifkan akun ini?')"
                                                   title="Nonaktifkan Akun">
                                                    <i class="fas fa-pause"></i> Nonaktifkan
                                                </a>
                                            <?php else: ?>
                                                <a href="user_activate.php?id=<?php echo $user['id']; ?>" 
                                                   class="btn btn-action btn-activate"
                                                   onclick="return confirm('Apakah Anda yakin ingin mengaktifkan akun ini?')"
                                                   title="Aktifkan Akun">
                                                    <i class="fas fa-play"></i> Aktifkan
                                                </a>
                                            <?php endif; ?>
                                        <?php else: ?>
                                            <span class="btn btn-action btn-admin-lock" title="Admin tidak bisa dinonaktifkan">
                                                <i class="fas fa-lock"></i> Admin
                                            </span>
                                        <?php endif; ?>
                                    </div>
                                </td>
                            </tr>
                            <?php endwhile; ?>
                        <?php else: ?>
                            <tr>
                                <td colspan="7" class="text-center py-3 text-muted">
                                    <i class="fas fa-inbox fa-2x d-block mb-1"></i>
                                    <?php if(!empty($search) || !empty($filter_role) || !empty($filter_status)): ?>
                                        Tidak ada pengguna yang sesuai dengan filter yang dipilih
                                    <?php else: ?>
                                        Belum ada pengguna terdaftar
                                    <?php endif; ?>
                                </td>
                            </tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>

        <!-- ============================================ -->
        <!-- FOOTER -->
        <!-- ============================================ -->
        <div class="dashboard-footer">
            <p class="mb-0">
                <i class="fas fa-code"></i> User Management VISIT Batam 
                &copy; <?php echo date('Y'); ?> 
                <span class="mx-2">|</span> 
                <i class="fas fa-users"></i> Total: <strong><?php echo number_format($total_user); ?></strong>
                <span class="mx-2">|</span>
                <i class="fas fa-store"></i> Seller: <strong><?php echo number_format($total_seller); ?></strong>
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

    // ============================================ //
    // KEYBOARD SHORTCUT: Ctrl+F
    // ============================================ //
    document.addEventListener('keydown', function(e) {
        if ((e.ctrlKey || e.metaKey) && e.key === 'f') {
            e.preventDefault();
            const searchInput = document.querySelector('input[name="search"]');
            if (searchInput) {
                searchInput.focus();
                searchInput.select();
            }
        }
    });

    // ============================================ //
    // AUTO SUBMIT ON ENTER
    // ============================================ //
    document.querySelector('input[name="search"]')?.addEventListener('keydown', function(e) {
        if (e.key === 'Enter') {
            e.preventDefault();
            this.closest('form').submit();
        }
    });

    console.log('👥 User Management VISIT Batam');
    console.log('📋 Total pengguna: <?php echo number_format($total_user); ?>');
    console.log('🏪 Total Seller: <?php echo number_format($total_seller); ?>');
    console.log('🔍 Shortcut: Ctrl+F untuk fokus ke pencarian');
    console.log('🖨️ Tekan Ctrl+P atau klik tombol Print');
</script>

</body>
</html>