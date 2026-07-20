<?php
// ============================================================
// SESSION & KONEKSI DATABASE
// ============================================================
if (session_status() == PHP_SESSION_NONE) {
    session_start();
}

include "../config/koneksi.php";

// ============================================================
// CEK LOGIN & ROLE ADMIN
// ============================================================
if (!isset($_SESSION['id'])) {
    header("Location: ../loginn.php");
    exit;
}

if ($_SESSION['role'] != 'admin') {
    header("Location: ../index.php");
    exit;
}

// ============================================================
// PROSES VERIFIKASI SELLER
// ============================================================

// Approve seller
if (isset($_GET['approve']) && isset($_GET['id'])) {
    $seller_id = (int)$_GET['id'];
    
    $update = mysqli_query($conn, "
        UPDATE sellers 
        SET status = 'approved' 
        WHERE id = '$seller_id'
    ");
    
    if ($update) {
        $seller_data = mysqli_fetch_assoc(mysqli_query($conn, "
            SELECT user_id FROM sellers WHERE id = '$seller_id'
        "));
        
        if ($seller_data) {
            mysqli_query($conn, "
                UPDATE users 
                SET role = 'seller' 
                WHERE id = '{$seller_data['user_id']}'
            ");
        }
        
        echo "<script>
            alert('✅ Seller berhasil diverifikasi!');
            window.location='verifikasi_seller.php';
        </script>";
        exit;
    }
}

// Reject seller
if (isset($_GET['reject']) && isset($_GET['id'])) {
    $seller_id = (int)$_GET['id'];
    
    $update = mysqli_query($conn, "
        UPDATE sellers 
        SET status = 'rejected' 
        WHERE id = '$seller_id'
    ");
    
    if ($update) {
        echo "<script>
            alert('❌ Seller berhasil ditolak!');
            window.location='verifikasi_seller.php';
        </script>";
        exit;
    }
}

// Hapus seller (untuk yang rejected)
if (isset($_GET['delete']) && isset($_GET['id'])) {
    $seller_id = (int)$_GET['id'];
    
    mysqli_query($conn, "
        DELETE FROM sellers 
        WHERE id = '$seller_id' AND status = 'rejected'
    ");
    
    echo "<script>
        alert('🗑️ Data seller berhasil dihapus!');
        window.location='verifikasi_seller.php';
    </script>";
    exit;
}

// ============================================================
// FITUR FILTER & SEARCH
// ============================================================

// Variabel untuk filter
$search = isset($_GET['search']) ? trim($_GET['search']) : '';
$filter_tab = isset($_GET['tab']) ? $_GET['tab'] : 'pending';

// Membangun query untuk pending dengan filter
$pending_where = "s.status = 'pending'";
$pending_params = [];
$pending_types = "";

if (!empty($search)) {
    $pending_where .= " AND (u.nama_lengkap LIKE ? OR u.email LIKE ? OR s.nama_toko LIKE ?)";
    $search_term = "%$search%";
    $pending_params[] = $search_term;
    $pending_params[] = $search_term;
    $pending_params[] = $search_term;
    $pending_types .= "sss";
}

$pending_sql = "
    SELECT s.*, u.nama_lengkap, u.email, u.no_hp, u.foto
    FROM sellers s
    JOIN users u ON s.user_id = u.id
    WHERE $pending_where
    ORDER BY s.created_at ASC
";

if (!empty($pending_params)) {
    $stmt = mysqli_prepare($conn, $pending_sql);
    if ($stmt) {
        mysqli_stmt_bind_param($stmt, $pending_types, ...$pending_params);
        mysqli_stmt_execute($stmt);
        $pending_query = mysqli_stmt_get_result($stmt);
    } else {
        $pending_query = mysqli_query($conn, $pending_sql);
    }
} else {
    $pending_query = mysqli_query($conn, $pending_sql);
}

// Query untuk approved dengan filter
$approved_where = "s.status = 'approved'";
$approved_params = [];
$approved_types = "";

if (!empty($search)) {
    $approved_where .= " AND (u.nama_lengkap LIKE ? OR u.email LIKE ? OR s.nama_toko LIKE ?)";
    $search_term = "%$search%";
    $approved_params[] = $search_term;
    $approved_params[] = $search_term;
    $approved_params[] = $search_term;
    $approved_types .= "sss";
}

$approved_sql = "
    SELECT s.*, u.nama_lengkap, u.email, u.no_hp, u.foto
    FROM sellers s
    JOIN users u ON s.user_id = u.id
    WHERE $approved_where
    ORDER BY s.created_at DESC
";

if (!empty($approved_params)) {
    $stmt = mysqli_prepare($conn, $approved_sql);
    if ($stmt) {
        mysqli_stmt_bind_param($stmt, $approved_types, ...$approved_params);
        mysqli_stmt_execute($stmt);
        $approved_query = mysqli_stmt_get_result($stmt);
    } else {
        $approved_query = mysqli_query($conn, $approved_sql);
    }
} else {
    $approved_query = mysqli_query($conn, $approved_sql);
}

// Query untuk rejected dengan filter
$rejected_where = "s.status = 'rejected'";
$rejected_params = [];
$rejected_types = "";

if (!empty($search)) {
    $rejected_where .= " AND (u.nama_lengkap LIKE ? OR u.email LIKE ? OR s.nama_toko LIKE ?)";
    $search_term = "%$search%";
    $rejected_params[] = $search_term;
    $rejected_params[] = $search_term;
    $rejected_params[] = $search_term;
    $rejected_types .= "sss";
}

$rejected_sql = "
    SELECT s.*, u.nama_lengkap, u.email, u.no_hp, u.foto
    FROM sellers s
    JOIN users u ON s.user_id = u.id
    WHERE $rejected_where
    ORDER BY s.created_at DESC
";

if (!empty($rejected_params)) {
    $stmt = mysqli_prepare($conn, $rejected_sql);
    if ($stmt) {
        mysqli_stmt_bind_param($stmt, $rejected_types, ...$rejected_params);
        mysqli_stmt_execute($stmt);
        $rejected_query = mysqli_stmt_get_result($stmt);
    } else {
        $rejected_query = mysqli_query($conn, $rejected_sql);
    }
} else {
    $rejected_query = mysqli_query($conn, $rejected_sql);
}

// ============================================================
// AMBIL DATA SELLER UNTUK STATISTIK
// ============================================================

$total_sellers = mysqli_num_rows(
    mysqli_query($conn, "SELECT * FROM sellers")
);

$total_pending = mysqli_num_rows(
    mysqli_query($conn, "SELECT * FROM sellers WHERE status = 'pending'")
);

$total_approved = mysqli_num_rows(
    mysqli_query($conn, "SELECT * FROM sellers WHERE status = 'approved'")
);

$total_rejected = mysqli_num_rows(
    mysqli_query($conn, "SELECT * FROM sellers WHERE status = 'rejected'")
);

// Total Chat Messages (unread)
$total_unread_messages = mysqli_num_rows(
    mysqli_query($conn, "SELECT * FROM marketplace_messages WHERE is_read = 0 AND receiver_id = " . $_SESSION['id'] . " AND deleted_at IS NULL")
);

// Total Users untuk sidebar
$total_users = mysqli_num_rows(
    mysqli_query($conn, "SELECT * FROM users")
);
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Verifikasi Seller - Admin VISIT Batam</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800;900&display=swap" rel="stylesheet">
    
    <style>
        /* ============================================ */
        /* ROOT VARIABLES */
        /* ============================================ */
        :root {
            --primary-gradient: linear-gradient(135deg, #1a1a2e 0%, #16213e 100%);
            --accent-color: #f7971e;
            --accent-hover: #e8890a;
            --bg-body: #f0f2f5;
            --card-shadow: 0 2px 12px rgba(0,0,0,0.04);
            --card-hover-shadow: 0 8px 32px rgba(0,0,0,0.10);
            --border-radius: 12px;
            --transition: all 0.3s cubic-bezier(0.4, 0, 0.2, 1);
            --text-primary: #1a1a2e;
            --text-secondary: #4a4a6a;
            --text-muted: #8a8aaa;
        }

        /* ============================================ */
        /* GLOBAL STYLE */
        /* ============================================ */
        * { margin: 0; padding: 0; box-sizing: border-box; }

        body {
            background: var(--bg-body) !important;
            color: var(--text-primary) !important;
            font-family: 'Inter', -apple-system, BlinkMacSystemFont, 'Segoe UI', sans-serif;
            display: flex;
            min-height: 100vh;
            line-height: 1.6;
        }

        /* ============================================ */
        /* SIDEBAR STYLES */
        /* ============================================ */
        .sidebar {
            width: 260px;
            background: var(--primary-gradient);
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
            color: var(--accent-color);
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
            border-left-color: var(--accent-color);
        }

        .sidebar-menu .nav-link.active {
            background: rgba(247, 151, 30, 0.12);
            color: var(--accent-color);
            border-left-color: var(--accent-color);
        }

        .sidebar-menu .nav-link.active::after {
            content: '';
            position: absolute;
            right: 0;
            top: 50%;
            transform: translateY(-50%);
            width: 3px;
            height: 20px;
            background: var(--accent-color);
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
            color: var(--accent-color);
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

        .badge.bg-warning { background: var(--accent-color) !important; color: #fff; }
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
            color: var(--text-primary);
            font-size: 1.3rem;
            letter-spacing: -0.5px;
            margin: 0;
        }

        .dashboard-header h2 i { color: var(--accent-color); }

        .dashboard-header .welcome-text {
            color: #666;
            font-size: 0.85rem;
            margin: 0;
        }

        .dashboard-header .welcome-text strong { color: var(--text-primary); }

        .sidebar-toggle {
            display: none;
            background: none;
            border: none;
            font-size: 1.2rem;
            color: var(--text-primary);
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
        /* STATISTICS CARDS - DIPERBAIKI DENGAN FLEXBOX */
        /* ============================================ */
        .stat-cards-wrapper {
            display: flex;
            flex-wrap: wrap;
            gap: 8px;
            margin-bottom: 1.2rem;
        }

        .stat-card-item {
            flex: 1 1 calc(25% - 8px);
            min-width: 180px;
            max-width: 100%;
        }

        .stat-card {
            background: #ffffff;
            border-radius: 10px;
            padding: 0.7rem 1rem;
            transition: all 0.4s cubic-bezier(0.4, 0, 0.2, 1);
            box-shadow: var(--card-shadow);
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
            border-radius: 10px 10px 0 0;
            transition: all 0.4s ease;
        }

        .stat-card:hover {
            transform: translateY(-2px);
            box-shadow: var(--card-hover-shadow);
            border-color: transparent;
        }

        .stat-card:hover::before {
            height: 4px;
        }

        .stat-card.blue::before { background: linear-gradient(90deg, #3b82f6, #60a5fa); }
        .stat-card.orange::before { background: linear-gradient(90deg, #f7971e, #fbbf24); }
        .stat-card.green::before { background: linear-gradient(90deg, #22c55e, #4ade80); }
        .stat-card.red::before { background: linear-gradient(90deg, #ef4444, #f87171); }

        .stat-card .stat-top {
            display: flex;
            align-items: center;
            justify-content: space-between;
            margin-bottom: 0.2rem;
        }

        .stat-card .stat-icon {
            width: 34px;
            height: 34px;
            border-radius: 8px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 0.9rem;
            flex-shrink: 0;
            transition: all 0.4s ease;
        }

        .stat-card:hover .stat-icon {
            transform: scale(1.05);
        }

        .stat-card .stat-icon.blue { background: #eff6ff; color: #2563eb; }
        .stat-card .stat-icon.orange { background: #fffbeb; color: #f7971e; }
        .stat-card .stat-icon.green { background: #f0fdf4; color: #16a34a; }
        .stat-card .stat-icon.red { background: #fef2f2; color: #dc2626; }

        .stat-card .stat-trend {
            font-size: 0.5rem;
            font-weight: 700;
            padding: 0.05rem 0.4rem;
            border-radius: 10px;
            display: inline-flex;
            align-items: center;
            gap: 2px;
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
            font-size: 1.4rem;
            font-weight: 800;
            color: var(--text-primary);
            line-height: 1.2;
            margin-bottom: 0.05rem;
            letter-spacing: -0.3px;
        }

        .stat-card .stat-label {
            font-size: 0.68rem;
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
            font-size: 0.58rem;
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

        /* ============================================ */
        /* FILTER SECTION */
        /* ============================================ */
        .filter-section {
            background: #ffffff;
            border-radius: 12px;
            padding: 0.8rem 1.2rem;
            margin-bottom: 1.2rem;
            border: 1px solid rgba(0,0,0,0.04);
            box-shadow: var(--card-shadow);
            transition: all 0.3s ease;
        }

        .filter-section:hover {
            box-shadow: var(--card-hover-shadow);
            border-color: var(--accent-color);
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
            border-color: var(--accent-color);
            box-shadow: 0 0 0 3px rgba(247, 151, 30, 0.08);
            background: #fff;
        }

        .filter-section .filter-row .form-control {
            min-width: 180px;
            flex: 0 1 auto;
        }

        .filter-section .filter-row .form-select {
            min-width: 130px;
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
            color: var(--text-primary);
        }

        .filter-section .filter-info .result-info .highlight {
            color: var(--accent-color);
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

        .filter-section .filter-info .result-stats .stat-item .dot.orange { background: #f7971e; }
        .filter-section .filter-info .result-stats .stat-item .dot.green { background: #22c55e; }
        .filter-section .filter-info .result-stats .stat-item .dot.red { background: #ef4444; }

        /* ============================================ */
        /* SECTION TITLE */
        /* ============================================ */
        .section-title {
            font-size: 1.1rem;
            font-weight: 700;
            color: var(--text-primary);
            margin: 1.5rem 0 1rem;
            padding-bottom: 0.4rem;
            border-bottom: 2px solid #f0f0f0;
            display: flex;
            align-items: center;
            gap: 8px;
            flex-wrap: wrap;
        }

        .section-title i { color: var(--accent-color); }

        .section-title .badge {
            font-size: 0.7rem;
            font-weight: 600;
            padding: 0.15rem 0.6rem;
        }

        /* ============================================ */
        /* NAV TABS */
        /* ============================================ */
        .nav-tabs {
            border-bottom: 2px solid #e8e8e8;
            gap: 4px;
        }

        .nav-tabs .nav-item {
            margin-bottom: -2px;
        }

        .nav-tabs .nav-link {
            font-weight: 600;
            color: var(--text-secondary);
            border: none;
            padding: 0.5rem 1.2rem;
            border-radius: 8px 8px 0 0;
            transition: all 0.3s ease;
            font-size: 0.82rem;
            background: transparent;
            position: relative;
        }

        .nav-tabs .nav-link:hover {
            background: rgba(0,0,0,0.04);
            color: var(--text-primary);
        }

        .nav-tabs .nav-link.active {
            background: #ffffff;
            color: var(--accent-color);
            border-bottom: 3px solid var(--accent-color);
            box-shadow: 0 -2px 8px rgba(0,0,0,0.03);
        }

        .nav-tabs .nav-link .badge {
            font-size: 0.6rem;
            padding: 0.1rem 0.5rem;
            margin-left: 4px;
        }

        .nav-tabs .nav-link i {
            margin-right: 6px;
        }

        /* ============================================ */
        /* TABLE */
        /* ============================================ */
        .table-wrapper {
            background: #ffffff;
            border-radius: 12px;
            border: 1px solid rgba(0,0,0,0.04);
            overflow: hidden;
            box-shadow: var(--card-shadow);
            transition: all 0.3s ease;
        }

        .table-wrapper:hover {
            box-shadow: var(--card-hover-shadow);
            border-color: var(--accent-color);
        }

        .table-custom {
            width: 100%;
            border-collapse: collapse;
            margin: 0;
        }

        .table-custom thead {
            background: #f8fafc;
        }

        .table-custom thead th {
            font-weight: 600;
            font-size: 0.7rem;
            text-transform: uppercase;
            letter-spacing: 0.4px;
            padding: 0.6rem 1rem;
            color: #4b5563;
            border-bottom: 2px solid #f1f5f9;
            white-space: nowrap;
        }

        .table-custom tbody td {
            padding: 0.6rem 1rem;
            vertical-align: middle;
            font-size: 0.82rem;
            border-bottom: 1px solid #f1f5f9;
            color: var(--text-primary);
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

        /* ============================================ */
        /* BADGE STATUS */
        /* ============================================ */
        .badge-status {
            padding: 0.15rem 0.6rem;
            border-radius: 12px;
            font-size: 0.65rem;
            font-weight: 600;
            display: inline-flex;
            align-items: center;
            gap: 4px;
        }

        .badge-pending {
            background: #fef3c7;
            color: #92400e;
        }

        .badge-approved {
            background: #d1fae5;
            color: #065f46;
        }

        .badge-rejected {
            background: #fee2e2;
            color: #991b1b;
        }

        /* ============================================ */
        /* USER AVATAR */
        /* ============================================ */
        .user-avatar-sm {
            width: 32px;
            height: 32px;
            border-radius: 50%;
            object-fit: cover;
            background: linear-gradient(135deg, #e0e7ff, #dbeafe);
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 0.7rem;
            font-weight: 700;
            color: #4f46e5;
            border: 2px solid #fff;
            box-shadow: 0 2px 6px rgba(0,0,0,0.06);
            flex-shrink: 0;
        }

        .user-avatar-sm img {
            width: 100%;
            height: 100%;
            border-radius: 50%;
            object-fit: cover;
        }

        .user-info-sm {
            display: flex;
            align-items: center;
            gap: 8px;
        }

        .user-info-sm .user-name {
            font-weight: 600;
            font-size: 0.8rem;
            color: var(--text-primary);
        }

        .user-info-sm .user-email {
            font-size: 0.65rem;
            color: var(--text-muted);
        }

        /* ============================================ */
        /* ACTION BUTTONS */
        /* ============================================ */
        .btn-group-action {
            display: flex;
            gap: 4px;
            flex-wrap: wrap;
        }

        .btn-sm-action {
            padding: 0.15rem 0.6rem;
            border-radius: 6px;
            font-size: 0.6rem;
            font-weight: 600;
            border: none;
            cursor: pointer;
            text-decoration: none;
            display: inline-flex;
            align-items: center;
            gap: 4px;
            transition: all 0.3s ease;
        }

        .btn-sm-action:hover {
            transform: translateY(-2px);
            text-decoration: none;
            box-shadow: 0 4px 12px rgba(0,0,0,0.15);
        }

        .btn-approve {
            background: #22c55e;
            color: #fff;
        }

        .btn-approve:hover {
            background: #16a34a;
            color: #fff;
        }

        .btn-reject {
            background: #ef4444;
            color: #fff;
        }

        .btn-reject:hover {
            background: #dc2626;
            color: #fff;
        }

        .btn-delete {
            background: #6b7280;
            color: #fff;
        }

        .btn-delete:hover {
            background: #4b5563;
            color: #fff;
        }

        .btn-view {
            background: #dbeafe;
            color: #1e40af;
        }

        .btn-view:hover {
            background: #bfdbfe;
            color: #1e3a8a;
        }

        /* ============================================ */
        /* EMPTY STATE */
        /* ============================================ */
        .empty-state {
            text-align: center;
            padding: 3rem 2rem;
            color: #6b7280;
        }

        .empty-state .empty-icon {
            font-size: 3rem;
            margin-bottom: 1rem;
            display: block;
            opacity: 0.3;
        }

        .empty-state h4 {
            font-size: 1.1rem;
            color: var(--text-primary);
            margin-bottom: 0.2rem;
            font-weight: 600;
        }

        .empty-state p {
            margin: 0;
            color: var(--text-muted);
            font-size: 0.85rem;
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
        /* PRINT - DIPERBAIKI AGAR RAPI */
        /* ============================================ */
        @media print {
            * {
                -webkit-print-color-adjust: exact !important;
                print-color-adjust: exact !important;
            }

            body {
                background: #ffffff !important;
                font-size: 11px !important;
                padding: 0 !important;
                margin: 0 !important;
            }

            .sidebar,
            .sidebar-overlay,
            .sidebar-toggle,
            .dashboard-header .header-actions,
            .filter-section .filter-row .btn,
            .filter-section .filter-row .btn-group-custom,
            .btn-group-action,
            .no-print {
                display: none !important;
            }

            .main-content {
                margin-left: 0 !important;
                padding: 0 !important;
                width: 100% !important;
            }

            .dashboard-header {
                border-bottom: 2px solid #e5e7eb !important;
                padding: 0.5rem 1rem !important;
                box-shadow: none !important;
                position: static !important;
                background: #ffffff !important;
            }

            .dashboard-header h2 {
                font-size: 1.2rem !important;
            }

            .dashboard-header .welcome-text {
                font-size: 0.75rem !important;
            }

            .content-wrapper {
                padding: 0.8rem 1rem 0.5rem !important;
            }

            .stat-cards-wrapper {
                display: grid !important;
                grid-template-columns: repeat(4, 1fr) !important;
                gap: 0.6rem !important;
                margin-bottom: 0.8rem !important;
            }

            .stat-card-item {
                flex: none !important;
                min-width: auto !important;
                max-width: 100% !important;
            }

            .stat-card {
                border: 1px solid #e5e7eb !important;
                box-shadow: none !important;
                padding: 0.4rem 0.6rem !important;
                border-radius: 8px !important;
                height: auto !important;
                page-break-inside: avoid !important;
            }

            .stat-card .stat-number {
                font-size: 1.1rem !important;
            }

            .stat-card .stat-label {
                font-size: 0.6rem !important;
            }

            .stat-card .stat-icon {
                width: 28px !important;
                height: 28px !important;
                font-size: 0.7rem !important;
            }

            .stat-card .stat-trend {
                font-size: 0.45rem !important;
                padding: 0.05rem 0.3rem !important;
            }

            .stat-card .stat-footer {
                display: none !important;
            }

            .stat-card::before {
                display: none !important;
            }

            .filter-section {
                border: 1px solid #e5e7eb !important;
                background: #f9fafb !important;
                box-shadow: none !important;
                padding: 0.4rem 0.8rem !important;
                margin-bottom: 0.8rem !important;
            }

            .filter-section .filter-row .form-control,
            .filter-section .filter-row .form-select {
                border: 1px solid #d1d5db !important;
                background: #ffffff !important;
                padding: 0.15rem 0.4rem !important;
                font-size: 0.65rem !important;
                height: 28px !important;
                min-width: 80px !important;
            }

            .filter-section .filter-info {
                font-size: 0.6rem !important;
                padding-top: 0.3rem !important;
                margin-top: 0.3rem !important;
            }

            .filter-section .filter-info .result-stats .stat-item {
                font-size: 0.55rem !important;
            }

            .section-title {
                font-size: 0.9rem !important;
                margin: 0.8rem 0 0.5rem !important;
                padding-bottom: 0.3rem !important;
            }

            .section-title .badge {
                font-size: 0.6rem !important;
                padding: 0.1rem 0.4rem !important;
            }

            .nav-tabs {
                display: none !important;
            }

            .nav-tabs-label {
                display: block !important;
                font-size: 0.75rem !important;
                font-weight: 600 !important;
                color: #1a1a2e !important;
                margin-bottom: 0.5rem !important;
                padding: 0.3rem 0.8rem !important;
                background: #f3f4f6 !important;
                border-radius: 6px !important;
                border-left: 3px solid var(--accent-color) !important;
            }

            .table-wrapper {
                border: 1px solid #e5e7eb !important;
                box-shadow: none !important;
                border-radius: 8px !important;
                margin-bottom: 0.5rem !important;
            }

            .table-custom {
                font-size: 0.65rem !important;
            }

            .table-custom thead {
                background: #f3f4f6 !important;
            }

            .table-custom thead th {
                border-bottom: 1px solid #e5e7eb !important;
                padding: 0.25rem 0.5rem !important;
                font-size: 0.55rem !important;
                color: #374151 !important;
            }

            .table-custom tbody td {
                padding: 0.25rem 0.5rem !important;
                font-size: 0.6rem !important;
                border-bottom: 1px solid #f3f4f6 !important;
            }

            .table-custom tbody tr:hover {
                background: transparent !important;
            }

            .user-avatar-sm {
                width: 24px !important;
                height: 24px !important;
                font-size: 0.5rem !important;
            }

            .user-info-sm .user-name {
                font-size: 0.6rem !important;
            }

            .user-info-sm .user-email {
                font-size: 0.5rem !important;
            }

            .badge-status {
                font-size: 0.5rem !important;
                padding: 0.1rem 0.4rem !important;
            }

            .empty-state {
                padding: 1.5rem 1rem !important;
            }

            .empty-state .empty-icon {
                font-size: 2rem !important;
            }

            .empty-state h4 {
                font-size: 0.85rem !important;
            }

            .empty-state p {
                font-size: 0.7rem !important;
            }

            .dashboard-footer {
                margin-top: 0.8rem !important;
                padding-top: 0.5rem !important;
                border-top: 1px solid #e5e7eb !important;
                font-size: 0.55rem !important;
                color: #6b7280 !important;
            }

            .page-break {
                page-break-after: always;
            }

            thead {
                display: table-header-group;
            }

            tr {
                page-break-inside: avoid;
            }
        }

        .nav-tabs-label {
            display: none;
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

            .stat-card-item {
                flex: 1 1 calc(50% - 8px);
                min-width: 140px;
            }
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
            .stat-card .stat-number { font-size: 1.1rem; }
            .stat-card { padding: 0.5rem 0.7rem; }
            .stat-card .stat-icon { width: 28px; height: 28px; font-size: 0.75rem; }
            .stat-cards-wrapper {
                gap: 6px;
            }
            .stat-card-item {
                flex: 1 1 calc(50% - 6px);
                min-width: 120px;
            }
            .dashboard-header .welcome-text { font-size: 0.75rem; }
            .dashboard-header .header-actions .btn {
                font-size: 0.65rem;
                padding: 0.2rem 0.5rem;
            }
            .table-custom { font-size: 0.7rem; }
            .table-custom thead th,
            .table-custom tbody td { padding: 0.4rem 0.6rem; }
            .nav-tabs .nav-link { 
                padding: 0.3rem 0.6rem;
                font-size: 0.7rem;
            }
            .content-wrapper { padding: 0.8rem 0.8rem; }
            .user-avatar-sm { width: 28px; height: 28px; font-size: 0.6rem; }
            .btn-sm-action { font-size: 0.5rem; padding: 0.1rem 0.4rem; }
            .section-title { font-size: 0.95rem; }
            .filter-section .filter-info { flex-direction: column; align-items: stretch; }
        }

        @media (max-width: 576px) {
            .stat-card .stat-number { font-size: 0.95rem; }
            .stat-card .stat-icon {
                width: 24px;
                height: 24px;
                font-size: 0.65rem;
            }
            .stat-card .stat-label { font-size: 0.55rem; }
            .stat-card .stat-trend { font-size: 0.45rem; }
            .stat-card .stat-footer { font-size: 0.5rem; }
            .stat-cards-wrapper {
                gap: 4px;
            }
            .stat-card-item {
                flex: 1 1 calc(50% - 4px);
                min-width: 100px;
            }
            .dashboard-header {
                padding: 0.6rem 0.8rem;
            }
            .dashboard-header h2 { font-size: 0.9rem; }
            .dashboard-header .welcome-text { font-size: 0.65rem; }
            .btn-sm-action { font-size: 0.45rem; padding: 0.1rem 0.3rem; }
            .nav-tabs .nav-link { font-size: 0.6rem; padding: 0.2rem 0.4rem; }
            .empty-state { padding: 1.5rem 1rem; }
            .empty-state .empty-icon { font-size: 2rem; }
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
            <a href="users.php" class="nav-link">
                <i class="fas fa-users"></i> 
                <span class="nav-text">Users</span>
                <span class="badge bg-info"><?php echo number_format($total_users); ?></span>
            </a>
        </li>
        <li class="nav-item">
            <a href="verifikasi_seller.php" class="nav-link active">
                <i class="fas fa-user-check"></i> 
                <span class="nav-text">Verifikasi Seller</span>
                <span class="badge bg-warning"><?php echo number_format($total_pending); ?></span>
            </a>
        </li>

        <li class="menu-label">Content</li>
        <li class="nav-item">
            <a href="news.php" class="nav-link">
                <i class="fas fa-newspaper"></i> 
                <span class="nav-text">News</span>
            </a>
        </li>
        <li class="nav-item">
            <a href="events.php" class="nav-link">
                <i class="fas fa-calendar-alt"></i> 
                <span class="nav-text">Events</span>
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

        <li class="menu-label">Business</li>
        <li class="nav-item">
            <a href="business.php" class="nav-link">
                <i class="fas fa-building"></i> 
                <span class="nav-text">Business Directory</span>
            </a>
        </li>

        <li class="menu-label">Marketplace</li>
        <li class="nav-item">
            <a href="marketplace.php" class="nav-link">
                <i class="fas fa-store"></i> 
                <span class="nav-text">Marketplace</span>
                <span class="badge bg-warning">0</span>
            </a>
        </li>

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
            </a>
        </li>

        <li class="menu-label">Subscription</li>
        <li class="nav-item">
            <a href="subscriptions.php" class="nav-link">
                <i class="fas fa-crown"></i> 
                <span class="nav-text">Subscriptions</span>
            </a>
        </li>

        <li class="menu-label">Payments</li>
        <li class="nav-item">
            <a href="payments.php" class="nav-link">
                <i class="fas fa-credit-card"></i> 
                <span class="nav-text">Payments</span>
            </a>
        </li>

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

        <li class="menu-label">Reports</li>
        <li class="nav-item">
            <a href="reports.php" class="nav-link">
                <i class="fas fa-flag"></i> 
                <span class="nav-text">Reports</span>
            </a>
        </li>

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
                        <i class="fas fa-user-check"></i> 
                        Verifikasi Seller
                    </h2>
                    <p class="welcome-text">
                        <i class="fas fa-user-circle"></i> 
                        Selamat Datang, <strong><?php echo htmlspecialchars($_SESSION['nama'] ?? 'Admin'); ?></strong>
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
        <!-- STATISTICS CARDS - MENGGUNAKAN FLEXBOX -->
        <!-- ============================================ -->
        <div class="stat-cards-wrapper">
            <div class="stat-card-item">
                <div class="stat-card blue">
                    <div class="stat-top">
                        <div class="stat-icon blue"><i class="fas fa-users"></i></div>
                        <span class="stat-trend up"><i class="fas fa-arrow-up"></i> Terdaftar</span>
                    </div>
                    <div class="stat-number"><?php echo number_format($total_sellers); ?></div>
                    <div class="stat-label">Total Seller</div>
                    <div class="stat-footer">
                        <span class="stat-change up"><i class="fas fa-store"></i> Terdaftar</span>
                    </div>
                </div>
            </div>

            <div class="stat-card-item">
                <div class="stat-card orange">
                    <div class="stat-top">
                        <div class="stat-icon orange"><i class="fas fa-clock"></i></div>
                        <span class="stat-trend down"><i class="fas fa-hourglass"></i> Menunggu</span>
                    </div>
                    <div class="stat-number"><?php echo number_format($total_pending); ?></div>
                    <div class="stat-label">Pending Verifikasi</div>
                    <div class="stat-footer">
                        <span class="stat-change down"><i class="fas fa-clock"></i> Perlu Review</span>
                    </div>
                </div>
            </div>

            <div class="stat-card-item">
                <div class="stat-card green">
                    <div class="stat-top">
                        <div class="stat-icon green"><i class="fas fa-check-circle"></i></div>
                        <span class="stat-trend up"><i class="fas fa-check"></i> Diterima</span>
                    </div>
                    <div class="stat-number"><?php echo number_format($total_approved); ?></div>
                    <div class="stat-label">Terverifikasi</div>
                    <div class="stat-footer">
                        <span class="stat-change up"><i class="fas fa-check-circle"></i> Approved</span>
                    </div>
                </div>
            </div>

            <div class="stat-card-item">
                <div class="stat-card red">
                    <div class="stat-top">
                        <div class="stat-icon red"><i class="fas fa-times-circle"></i></div>
                        <span class="stat-trend down"><i class="fas fa-ban"></i> Ditolak</span>
                    </div>
                    <div class="stat-number"><?php echo number_format($total_rejected); ?></div>
                    <div class="stat-label">Ditolak</div>
                    <div class="stat-footer">
                        <span class="stat-change down"><i class="fas fa-times-circle"></i> Rejected</span>
                    </div>
                </div>
            </div>
        </div>

        <!-- ============================================ -->
        <!-- FILTER SECTION -->
        <!-- ============================================ -->
        <div class="filter-section">
            <form method="GET" action="" id="filterForm">
                <div class="filter-row">
                    <input type="text" 
                           name="search" 
                           class="form-control" 
                           placeholder="🔍 Cari nama, email, atau nama toko..."
                           value="<?php echo htmlspecialchars($search); ?>">

                    <select name="tab" class="form-select" onchange="this.form.submit()">
                        <option value="pending" <?php echo $filter_tab == 'pending' ? 'selected' : ''; ?>>⏳ Pending</option>
                        <option value="approved" <?php echo $filter_tab == 'approved' ? 'selected' : ''; ?>>✅ Approved</option>
                        <option value="rejected" <?php echo $filter_tab == 'rejected' ? 'selected' : ''; ?>>❌ Rejected</option>
                    </select>

                    <div class="btn-group-custom">
                        <button type="submit" class="btn btn-filter">
                            <i class="fas fa-search"></i> Cari
                        </button>
                        <a href="verifikasi_seller.php" class="btn btn-reset" title="Reset Filter">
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
                        Menampilkan data seller 
                        <?php if(!empty($search)): ?>
                            dari hasil pencarian "<span class="highlight"><?php echo htmlspecialchars($search); ?></span>"
                        <?php endif; ?>
                        pada tab <span class="highlight"><?php echo ucfirst($filter_tab); ?></span>
                    </div>
                    <div class="result-stats">
                        <span class="stat-item">
                            <span class="dot orange"></span> <?php echo $total_pending; ?> Pending
                        </span>
                        <span class="stat-item">
                            <span class="dot green"></span> <?php echo $total_approved; ?> Approved
                        </span>
                        <span class="stat-item">
                            <span class="dot red"></span> <?php echo $total_rejected; ?> Rejected
                        </span>
                    </div>
                </div>
            </form>
        </div>

        <!-- ============================================ -->
        <!-- TAB NAVIGATION -->
        <!-- ============================================ -->
        <div class="section-title">
            <i class="fas fa-list"></i> Daftar Seller
            <span class="badge bg-warning">Pending: <?php echo number_format($total_pending); ?></span>
            <span class="badge bg-success">Approved: <?php echo number_format($total_approved); ?></span>
            <span class="badge bg-danger">Rejected: <?php echo number_format($total_rejected); ?></span>
        </div>

        <!-- Label untuk print -->
        <div class="nav-tabs-label">
            <i class="fas fa-list"></i> Tab: <strong><?php echo ucfirst($filter_tab); ?></strong>
            <?php if(!empty($search)): ?> - Pencarian: "<?php echo htmlspecialchars($search); ?>"<?php endif; ?>
        </div>

        <ul class="nav nav-tabs mb-3" id="sellerTab" role="tablist">
            <li class="nav-item" role="presentation">
                <a href="?tab=pending<?php echo !empty($search) ? '&search='.urlencode($search) : ''; ?>" 
                   class="nav-link <?php echo $filter_tab == 'pending' ? 'active' : ''; ?>">
                    <i class="fas fa-clock"></i> Pending 
                    <span class="badge bg-warning text-white"><?php echo number_format($total_pending); ?></span>
                </a>
            </li>
            <li class="nav-item" role="presentation">
                <a href="?tab=approved<?php echo !empty($search) ? '&search='.urlencode($search) : ''; ?>" 
                   class="nav-link <?php echo $filter_tab == 'approved' ? 'active' : ''; ?>">
                    <i class="fas fa-check-circle"></i> Approved 
                    <span class="badge bg-success"><?php echo number_format($total_approved); ?></span>
                </a>
            </li>
            <li class="nav-item" role="presentation">
                <a href="?tab=rejected<?php echo !empty($search) ? '&search='.urlencode($search) : ''; ?>" 
                   class="nav-link <?php echo $filter_tab == 'rejected' ? 'active' : ''; ?>">
                    <i class="fas fa-times-circle"></i> Rejected 
                    <span class="badge bg-danger"><?php echo number_format($total_rejected); ?></span>
                </a>
            </li>
        </ul>

        <!-- ============================================ -->
        <!-- TAB CONTENT -->
        <!-- ============================================ -->
        <div class="tab-content" id="sellerTabContent">

            <!-- TAB: PENDING -->
            <div class="tab-pane fade <?php echo $filter_tab == 'pending' ? 'show active' : ''; ?>" id="pending" role="tabpanel">
                <?php if(mysqli_num_rows($pending_query) > 0): ?>
                <div class="table-wrapper">
                    <table class="table-custom">
                        <thead>
                            <tr>
                                <th>#</th>
                                <th>User</th>
                                <th>Nama Toko</th>
                                <th>Kategori</th>
                                <th>Tanggal Daftar</th>
                                <th class="text-center no-print">Aksi</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php $no = 1; while($seller = mysqli_fetch_assoc($pending_query)): ?>
                            <tr>
                                <td><?php echo $no++; ?></td>
                                <td>
                                    <div class="user-info-sm">
                                        <div class="user-avatar-sm">
                                            <?php if(!empty($seller['foto'])): ?>
                                                <img src="../uploads/profile/<?php echo $seller['foto']; ?>" 
                                                     alt="Avatar"
                                                     onerror="this.style.display='none'; this.parentElement.textContent='<?php echo strtoupper(substr($seller['nama_lengkap'] ?? 'U', 0, 2)); ?>'">
                                            <?php else: ?>
                                                <?php echo strtoupper(substr($seller['nama_lengkap'] ?? 'U', 0, 2)); ?>
                                            <?php endif; ?>
                                        </div>
                                        <div>
                                            <div class="user-name"><?php echo htmlspecialchars($seller['nama_lengkap']); ?></div>
                                            <div class="user-email"><?php echo htmlspecialchars($seller['email']); ?></div>
                                        </div>
                                    </div>
                                </td>
                                <td><strong><?php echo htmlspecialchars($seller['nama_toko']); ?></strong></td>
                                <td><?php echo htmlspecialchars($seller['kategori_usaha']); ?></td>
                                <td><?php echo date('d M Y H:i', strtotime($seller['created_at'])); ?></td>
                                <td class="text-center no-print">
                                    <div class="btn-group-action justify-content-center">
                                        <a href="?approve=1&id=<?php echo $seller['id']; ?>" class="btn-sm-action btn-approve" onclick="return confirm('✅ Setujui seller ini?')">
                                            <i class="fas fa-check"></i> Approve
                                        </a>
                                        <a href="?reject=1&id=<?php echo $seller['id']; ?>" class="btn-sm-action btn-reject" onclick="return confirm('❌ Tolak seller ini?')">
                                            <i class="fas fa-times"></i> Reject
                                        </a>
                                        <a href="detail_seller.php?id=<?php echo $seller['id']; ?>" class="btn-sm-action btn-view">
                                            <i class="fas fa-eye"></i> Detail
                                        </a>
                                    </div>
                                </td>
                            </tr>
                            <?php endwhile; ?>
                        </tbody>
                    </table>
                </div>
                <?php else: ?>
                <div class="empty-state">
                    <span class="empty-icon">✅</span>
                    <h4>Tidak Ada Pendaftaran Baru</h4>
                    <p>Semua pendaftaran seller sudah diverifikasi.</p>
                </div>
                <?php endif; ?>
            </div>

            <!-- TAB: APPROVED -->
            <div class="tab-pane fade <?php echo $filter_tab == 'approved' ? 'show active' : ''; ?>" id="approved" role="tabpanel">
                <?php if(mysqli_num_rows($approved_query) > 0): ?>
                <div class="table-wrapper">
                    <table class="table-custom">
                        <thead>
                            <tr>
                                <th>#</th>
                                <th>User</th>
                                <th>Nama Toko</th>
                                <th>Kategori</th>
                                <th>Status</th>
                                <th class="text-center no-print">Aksi</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php $no = 1; while($seller = mysqli_fetch_assoc($approved_query)): ?>
                            <tr>
                                <td><?php echo $no++; ?></td>
                                <td>
                                    <div class="user-info-sm">
                                        <div class="user-avatar-sm">
                                            <?php if(!empty($seller['foto'])): ?>
                                                <img src="../uploads/profile/<?php echo $seller['foto']; ?>" 
                                                     alt="Avatar"
                                                     onerror="this.style.display='none'; this.parentElement.textContent='<?php echo strtoupper(substr($seller['nama_lengkap'] ?? 'U', 0, 2)); ?>'">
                                            <?php else: ?>
                                                <?php echo strtoupper(substr($seller['nama_lengkap'] ?? 'U', 0, 2)); ?>
                                            <?php endif; ?>
                                        </div>
                                        <div>
                                            <div class="user-name"><?php echo htmlspecialchars($seller['nama_lengkap']); ?></div>
                                            <div class="user-email"><?php echo htmlspecialchars($seller['email']); ?></div>
                                        </div>
                                    </div>
                                </td>
                                <td><strong><?php echo htmlspecialchars($seller['nama_toko']); ?></strong></td>
                                <td><?php echo htmlspecialchars($seller['kategori_usaha']); ?></td>
                                <td><span class="badge-status badge-approved"><i class="fas fa-check-circle"></i> Approved</span></td>
                                <td class="text-center no-print">
                                    <a href="detail_seller.php?id=<?php echo $seller['id']; ?>" class="btn-sm-action btn-view">
                                        <i class="fas fa-eye"></i> Detail
                                    </a>
                                </td>
                            </tr>
                            <?php endwhile; ?>
                        </tbody>
                    </table>
                </div>
                <?php else: ?>
                <div class="empty-state">
                    <span class="empty-icon">📋</span>
                    <h4>Belum Ada Seller Terverifikasi</h4>
                    <p>Belum ada seller yang berhasil diverifikasi.</p>
                </div>
                <?php endif; ?>
            </div>

            <!-- TAB: REJECTED -->
            <div class="tab-pane fade <?php echo $filter_tab == 'rejected' ? 'show active' : ''; ?>" id="rejected" role="tabpanel">
                <?php if(mysqli_num_rows($rejected_query) > 0): ?>
                <div class="table-wrapper">
                    <table class="table-custom">
                        <thead>
                            <tr>
                                <th>#</th>
                                <th>User</th>
                                <th>Nama Toko</th>
                                <th>Kategori</th>
                                <th>Status</th>
                                <th class="text-center no-print">Aksi</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php $no = 1; while($seller = mysqli_fetch_assoc($rejected_query)): ?>
                            <tr>
                                <td><?php echo $no++; ?></td>
                                <td>
                                    <div class="user-info-sm">
                                        <div class="user-avatar-sm">
                                            <?php if(!empty($seller['foto'])): ?>
                                                <img src="../uploads/profile/<?php echo $seller['foto']; ?>" 
                                                     alt="Avatar"
                                                     onerror="this.style.display='none'; this.parentElement.textContent='<?php echo strtoupper(substr($seller['nama_lengkap'] ?? 'U', 0, 2)); ?>'">
                                            <?php else: ?>
                                                <?php echo strtoupper(substr($seller['nama_lengkap'] ?? 'U', 0, 2)); ?>
                                            <?php endif; ?>
                                        </div>
                                        <div>
                                            <div class="user-name"><?php echo htmlspecialchars($seller['nama_lengkap']); ?></div>
                                            <div class="user-email"><?php echo htmlspecialchars($seller['email']); ?></div>
                                        </div>
                                    </div>
                                </td>
                                <td><strong><?php echo htmlspecialchars($seller['nama_toko']); ?></strong></td>
                                <td><?php echo htmlspecialchars($seller['kategori_usaha']); ?></td>
                                <td><span class="badge-status badge-rejected"><i class="fas fa-times-circle"></i> Rejected</span></td>
                                <td class="text-center no-print">
                                    <div class="btn-group-action justify-content-center">
                                        <a href="?delete=1&id=<?php echo $seller['id']; ?>" class="btn-sm-action btn-delete" onclick="return confirm('🗑️ Hapus data seller ini?')">
                                            <i class="fas fa-trash"></i> Hapus
                                        </a>
                                        <a href="detail_seller.php?id=<?php echo $seller['id']; ?>" class="btn-sm-action btn-view">
                                            <i class="fas fa-eye"></i> Detail
                                        </a>
                                    </div>
                                </td>
                            </tr>
                            <?php endwhile; ?>
                        </tbody>
                    </table>
                </div>
                <?php else: ?>
                <div class="empty-state">
                    <span class="empty-icon">📭</span>
                    <h4>Tidak Ada Data Ditolak</h4>
                    <p>Belum ada seller yang ditolak.</p>
                </div>
                <?php endif; ?>
            </div>
        </div>

        <!-- ============================================ -->
        <!-- FOOTER -->
        <!-- ============================================ -->
        <div class="dashboard-footer">
            <p class="mb-0">
                <i class="fas fa-code"></i> Verifikasi Seller VISIT Batam 
                &copy; <?php echo date('Y'); ?> 
                <span class="mx-2">|</span> 
                <i class="fas fa-user-check"></i> Total Seller: 
                <strong><?php echo number_format($total_sellers); ?></strong>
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
// ============================================================ //
// SIDEBAR TOGGLE
// ============================================================ //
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

// ============================================================ //
// KEYBOARD SHORTCUT: Ctrl+F
// ============================================================ //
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

// ============================================================ //
// AUTO SUBMIT ON ENTER
// ============================================================ //
document.querySelector('input[name="search"]')?.addEventListener('keydown', function(e) {
    if (e.key === 'Enter') {
        e.preventDefault();
        this.closest('form').submit();
    }
});

console.log('🏪 Verifikasi Seller VISIT Batam');
console.log('📋 Total Seller: <?php echo number_format($total_sellers); ?>');
console.log('⏳ Pending: <?php echo number_format($total_pending); ?>');
console.log('✅ Approved: <?php echo number_format($total_approved); ?>');
console.log('❌ Rejected: <?php echo number_format($total_rejected); ?>');
console.log('🔍 Shortcut: Ctrl+F untuk fokus ke pencarian');
console.log('🖨️ Tekan Ctrl+P atau klik tombol Print');
</script>

</body>
</html>