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

// ========================================== //
// BATAS MAKSIMAL LOST & FOUND FEATURED
// ========================================== //
define('MAX_FEATURED_LOSTFOUND', 5);

// ========================================== //
// PROSES TOGGLE FEATURED
// ========================================== //
if(isset($_GET['toggle_featured'])) {
    $id = (int)$_GET['toggle_featured'];

    $cek = mysqli_query($conn, "SELECT is_featured FROM lost_found WHERE id=$id");
    $data_cek = mysqli_fetch_array($cek);

    if($data_cek) {
        if($data_cek['is_featured'] == 0) {
            // Mau diaktifkan -> cek dulu apakah sudah mencapai batas maksimal
            $hitung = mysqli_query($conn, "SELECT COUNT(*) as total FROM lost_found WHERE is_featured = 1 AND status = 'approved'");
            $total_featured_now = mysqli_fetch_array($hitung)['total'];

            if($total_featured_now >= MAX_FEATURED_LOSTFOUND) {
                echo "
                <script>
                alert('Maksimal ".MAX_FEATURED_LOSTFOUND." laporan Lost & Found featured di homepage. Hapus salah satu featured lain terlebih dahulu.');
                window.location='lost_found.php';
                </script>
                ";
                exit;
            }

            mysqli_query($conn, "UPDATE lost_found SET is_featured = 1 WHERE id=$id");
        } else {
            // Mau dinonaktifkan
            mysqli_query($conn, "UPDATE lost_found SET is_featured = 0 WHERE id=$id");
        }
    }

    header("Location: lost_found.php");
    exit;
}

// ========================================== //
// STATISTIK LOST & FOUND
// ========================================== //

// Query untuk mendapatkan semua lost_found
$data = mysqli_query($conn, "SELECT * FROM lost_found ORDER BY id DESC");

// Total semua data
$total_lost_found = mysqli_num_rows($data);

// Hitung berdasarkan jenis (gunakan 'lost' dan 'found' sesuai database)
$total_lost = mysqli_num_rows(mysqli_query($conn, "SELECT * FROM lost_found WHERE jenis = 'lost'"));
$total_found = mysqli_num_rows(mysqli_query($conn, "SELECT * FROM lost_found WHERE jenis = 'found'"));

// Hitung total featured saat ini (untuk ditampilkan di badge)
$hitung_featured = mysqli_query($conn, "SELECT COUNT(*) as total FROM lost_found WHERE is_featured = 1 AND status = 'approved'");
$total_featured_data = mysqli_fetch_array($hitung_featured)['total'];

// Hitung total data untuk sidebar
$total_user = mysqli_num_rows(mysqli_query($conn, "SELECT * FROM users"));
$total_news = mysqli_num_rows(mysqli_query($conn, "SELECT * FROM news"));
$total_events = mysqli_num_rows(mysqli_query($conn, "SELECT * FROM events"));
$total_marketplace = mysqli_num_rows(mysqli_query($conn, "SELECT * FROM marketplace_posts"));
$total_pending_marketplace = mysqli_num_rows(mysqli_query($conn, "SELECT * FROM marketplace_posts WHERE status='pending'"));
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Lost & Found - Admin VISIT Batam</title>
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
        /* FEATURED INFO BANNER */
        /* ============================================ */
        .featured-info {
            background: #fff8ec;
            border: 1px solid #fbdca0;
            border-radius: 10px;
            padding: 0.8rem 1.2rem;
            margin-bottom: 1.2rem;
            display: flex;
            align-items: center;
            gap: 10px;
            font-size: 0.85rem;
            color: #92620a;
        }

        .featured-info i {
            color: #f7971e;
            font-size: 1rem;
        }

        .featured-info .featured-count-badge {
            margin-left: auto;
            background: #f7971e;
            color: #fff;
            padding: 0.2rem 0.7rem;
            border-radius: 20px;
            font-weight: 700;
            font-size: 0.8rem;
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
        .stat-card .stat-icon.red { background: #fde8e8; color: #dc2626; }
        .stat-card .stat-icon.green { background: #e6f9ed; color: #00a854; }
        .stat-card .stat-icon.orange { background: #fff3e6; color: #f7971e; }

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

        .table-custom tbody tr.is-featured-row {
            background: #fffaf0;
        }

        /* Jenis Badge */
        .jenis-badge {
            padding: 0.25rem 0.75rem;
            border-radius: 20px;
            font-size: 0.75rem;
            font-weight: 600;
            display: inline-block;
        }

        .jenis-badge.lost {
            background: #fee2e2;
            color: #991b1b;
        }

        .jenis-badge.found {
            background: #d1fae5;
            color: #065f46;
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

        .status-badge.completed {
            background: #dbeafe;
            color: #1e40af;
        }

        /* Button Action */
        .btn-action {
            border-radius: 8px;
            font-size: 0.75rem;
            padding: 0.25rem 0.75rem;
            margin: 0 2px;
            display: inline-flex;
            align-items: center;
            border: 1px solid transparent;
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

        .btn-action.btn-danger {
            background: #fee2e2;
            border-color: #fee2e2;
            color: #991b1b;
        }

        .btn-action.btn-danger:hover {
            background: #fecaca;
            border-color: #fecaca;
        }

        .btn-action.btn-featured-on {
            background: #f7971e;
            border-color: #f7971e;
            color: #ffffff;
        }

        .btn-action.btn-featured-on:hover {
            background: #e2860f;
            border-color: #e2860f;
            color: #ffffff;
        }

        .btn-action.btn-featured-off {
            background: #f3f4f6;
            border-color: #e5e7eb;
            color: #6b7280;
        }

        .btn-action.btn-featured-off:hover {
            background: #e5e7eb;
            color: #374151;
        }

        .btn-action i {
            margin-right: 4px;
        }

        /* ============================================ */
        /* MODAL DETAIL STYLES */
        /* ============================================ */
        .modal-detail .modal-content {
            border-radius: 16px;
            border: none;
            box-shadow: 0 20px 60px rgba(0,0,0,0.2);
        }

        .modal-detail .modal-header {
            border-bottom: 2px solid #f0f0f0;
            padding: 1.2rem 1.5rem;
            background: #f8f9fa;
            border-radius: 16px 16px 0 0;
        }

        .modal-detail .modal-header .modal-title {
            font-weight: 700;
            color: #1a1a1a;
        }

        .modal-detail .modal-body {
            padding: 1.5rem;
        }

        .modal-detail .detail-item {
            padding: 0.8rem 0;
            border-bottom: 1px solid #f0f0f0;
        }

        .modal-detail .detail-item:last-child {
            border-bottom: none;
        }

        .modal-detail .detail-label {
            font-size: 0.8rem;
            font-weight: 600;
            text-transform: uppercase;
            color: #6c757d;
            letter-spacing: 0.5px;
            margin-bottom: 0.2rem;
        }

        .modal-detail .detail-value {
            font-size: 1rem;
            color: #1a1a1a;
        }

        .modal-detail .detail-value .text-muted {
            font-style: italic;
        }

        .modal-detail .detail-gambar {
            max-width: 100%;
            max-height: 300px;
            border-radius: 8px;
            border: 1px solid #e8e8e8;
            object-fit: cover;
        }

        .modal-detail .detail-gambar-placeholder {
            padding: 2rem;
            background: #f8f9fa;
            border-radius: 8px;
            border: 2px dashed #dee2e6;
        }

        .modal-detail .detail-badge-lg {
            padding: 0.4rem 1rem;
            border-radius: 20px;
            font-size: 0.85rem;
            font-weight: 600;
            display: inline-block;
        }

        .modal-detail .detail-badge-lg.lost {
            background: #fee2e2;
            color: #991b1b;
        }

        .modal-detail .detail-badge-lg.found {
            background: #d1fae5;
            color: #065f46;
        }

        .modal-detail .detail-badge-lg.pending {
            background: #fef3c7;
            color: #92400e;
        }

        .modal-detail .detail-badge-lg.approved {
            background: #d1fae5;
            color: #065f46;
        }

        .modal-detail .detail-badge-lg.rejected {
            background: #fee2e2;
            color: #991b1b;
        }

        .modal-detail .detail-badge-lg.completed {
            background: #dbeafe;
            color: #1e40af;
        }

        .modal-detail .payment-badge {
            padding: 0.2rem 0.6rem;
            border-radius: 12px;
            font-size: 0.7rem;
            font-weight: 600;
        }

        .modal-detail .payment-badge.paid {
            background: #d1fae5;
            color: #065f46;
        }

        .modal-detail .payment-badge.unpaid {
            background: #fee2e2;
            color: #991b1b;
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

            .btn-action {
                font-size: 0.65rem;
                padding: 0.15rem 0.4rem;
                margin: 0 1px;
            }

            .jenis-badge,
            .status-badge {
                font-size: 0.65rem;
                padding: 0.15rem 0.5rem;
            }

            .modal-detail .modal-body {
                padding: 1rem;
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

            .jenis-badge,
            .status-badge {
                font-size: 0.55rem;
                padding: 0.1rem 0.4rem;
            }

            .modal-detail .detail-value {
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
                <span class="badge bg-info"><?php echo number_format($total_marketplace); ?></span>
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
            <a href="lost_found.php" class="nav-link active">
                <i class="fas fa-search"></i> 
                <span class="nav-text">Lost & Found</span>
                <span class="badge bg-info"><?php echo number_format($total_lost_found); ?></span>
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
                        <i class="fas fa-search"></i> 
                        Lost & Found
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
                    <div class="stat-icon blue"><i class="fas fa-search"></i></div>
                    <div class="stat-number"><?php echo number_format($total_lost_found); ?></div>
                    <p class="stat-label">Total Laporan</p>
                    <div class="stat-change up"><i class="fas fa-arrow-up"></i> Semua</div>
                </div>
            </div>

            <div class="col-lg-3 col-md-6">
                <div class="stat-card">
                    <div class="stat-icon red"><i class="fas fa-frown"></i></div>
                    <div class="stat-number"><?php echo number_format($total_lost); ?></div>
                    <p class="stat-label">Lost / Hilang</p>
                    <div class="stat-change down"><i class="fas fa-arrow-down"></i> Barang Hilang</div>
                </div>
            </div>

            <div class="col-lg-3 col-md-6">
                <div class="stat-card">
                    <div class="stat-icon green"><i class="fas fa-smile"></i></div>
                    <div class="stat-number"><?php echo number_format($total_found); ?></div>
                    <p class="stat-label">Found / Ditemukan</p>
                    <div class="stat-change up"><i class="fas fa-arrow-up"></i> Barang Ditemukan</div>
                </div>
            </div>

            <div class="col-lg-3 col-md-6">
                <div class="stat-card">
                    <div class="stat-icon orange"><i class="fas fa-star"></i></div>
                    <div class="stat-number"><?php echo number_format($total_featured_data); ?></div>
                    <p class="stat-label">Featured</p>
                    <div class="stat-change up"><i class="fas fa-arrow-up"></i> Di Homepage</div>
                </div>
            </div>

        </div>

        <!-- ============================================ -->
        <!-- INFO FEATURED -->
        <!-- ============================================ -->
        <div class="featured-info">
            <i class="fas fa-star"></i>
            <span>
                Laporan Lost & Found "Featured" akan tampil di carousel halaman utama (index.php). 
                Maksimal <?php echo MAX_FEATURED_LOSTFOUND; ?> laporan bisa ditampilkan sekaligus.
                <strong>Hanya laporan dengan status "Approved" yang bisa di-featured.</strong>
            </span>
            <span class="featured-count-badge">
                <?php echo $total_featured_data; ?> / <?php echo MAX_FEATURED_LOSTFOUND; ?>
            </span>
        </div>

        <!-- ============================================ -->
        <!-- LOST & FOUND TABLE -->
        <!-- ============================================ -->
        <div class="section-title">
            <i class="fas fa-list"></i> Daftar Laporan Lost & Found
            <span class="badge bg-light text-dark ms-2"><?php echo $total_lost_found; ?> laporan</span>
            <div class="float-end">
                <span class="badge bg-danger me-1"><i class="fas fa-frown"></i> Lost: <?php echo $total_lost; ?></span>
                <span class="badge bg-success me-1"><i class="fas fa-smile"></i> Found: <?php echo $total_found; ?></span>
            </div>
        </div>

        <div class="table-responsive">
            <table class="table table-custom">
                <thead>
                    <tr>
                        <th>ID</th>
                        <th>Jenis</th>
                        <th>Judul</th>
                        <th>Lokasi</th>
                        <th>Status</th>
                        <th>Tanggal</th>
                        <th class="text-center">Featured</th>
                        <th class="text-center">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if(mysqli_num_rows($data) > 0): ?>
                        <?php while($item = mysqli_fetch_array($data)): ?>
                        <tr class="<?php echo $item['is_featured'] ? 'is-featured-row' : ''; ?>">
                            <td>
                                <span class="fw-bold">#<?php echo $item['id']; ?></span>
                            </td>
                            <td>
                                <span class="jenis-badge <?php echo $item['jenis']; ?>">
                                    <i class="fas fa-<?php echo $item['jenis'] == 'lost' ? 'frown' : 'smile'; ?> me-1"></i>
                                    <?php 
                                        if($item['jenis'] == 'lost') {
                                            echo 'Hilang';
                                        } elseif($item['jenis'] == 'found') {
                                            echo 'Ditemukan';
                                        } else {
                                            echo $item['jenis'];
                                        }
                                    ?>
                                </span>
                            </td>
                            <td>
                                <strong><?php echo htmlspecialchars($item['judul']); ?></strong>
                            </td>
                            <td>
                                <i class="fas fa-map-marker-alt text-muted me-1"></i>
                                <?php echo htmlspecialchars($item['lokasi']); ?>
                            </td>
                            <td>
                                <span class="status-badge <?php echo $item['status']; ?>">
                                    <i class="fas fa-<?php echo $item['status'] == 'pending' ? 'clock' : ($item['status'] == 'approved' ? 'check-circle' : ($item['status'] == 'completed' ? 'check-double' : 'times-circle')); ?> me-1"></i>
                                    <?php echo ucfirst($item['status']); ?>
                                </span>
                            </td>
                            <td>
                                <i class="far fa-calendar-alt me-1 text-muted"></i>
                                <?php echo date('d M Y', strtotime($item['created_at'])); ?>
                            </td>
                            <td class="text-center">
                                <?php if($item['status'] == 'approved'): ?>
                                    <a href="?toggle_featured=<?php echo $item['id']; ?>"
                                       class="btn btn-action <?php echo $item['is_featured'] ? 'btn-featured-on' : 'btn-featured-off'; ?>"
                                       title="<?php echo $item['is_featured'] ? 'Klik untuk hapus dari homepage' : 'Klik untuk tampilkan di homepage'; ?>">
                                        <i class="fas fa-star"></i>
                                        <?php echo $item['is_featured'] ? 'Featured' : 'Set Featured'; ?>
                                    </a>
                                <?php else: ?>
                                    <span class="text-muted" style="font-size:0.7rem;">
                                        <i class="fas fa-lock"></i> Need Approve
                                    </span>
                                <?php endif; ?>
                            </td>
                            <td class="text-center">
                                <!-- Tombol Detail dengan Modal -->
                                <button type="button" class="btn btn-action btn-info" data-bs-toggle="modal" data-bs-target="#detailModal<?php echo $item['id']; ?>">
                                    <i class="fas fa-eye"></i> Detail
                                </button>
                                <a href="lost_found_delete.php?id=<?php echo $item['id']; ?>" 
                                   class="btn btn-action btn-danger"
                                   onclick="return confirm('Apakah Anda yakin ingin menghapus laporan ini?')">
                                    <i class="fas fa-trash"></i> Hapus
                                </a>
                            </td>
                        </tr>

                        <!-- ============================================ -->
                        <!-- MODAL DETAIL UNTUK SETIAP ITEM -->
                        <!-- ============================================ -->
                        <div class="modal fade modal-detail" id="detailModal<?php echo $item['id']; ?>" tabindex="-1" aria-hidden="true">
                            <div class="modal-dialog modal-lg modal-dialog-centered modal-dialog-scrollable">
                                <div class="modal-content">
                                    <div class="modal-header">
                                        <h5 class="modal-title">
                                            <i class="fas fa-search text-primary me-2"></i>
                                            Detail Laporan #<?php echo $item['id']; ?>
                                        </h5>
                                        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                                    </div>
                                    <div class="modal-body">
                                        <div class="row">
                                            <!-- Kolom Kiri -->
                                            <div class="col-md-6">
                                                <!-- ID -->
                                                <div class="detail-item">
                                                    <div class="detail-label"><i class="fas fa-hashtag me-1"></i> ID Laporan</div>
                                                    <div class="detail-value fw-bold">#<?php echo $item['id']; ?></div>
                                                </div>

                                                <!-- User ID -->
                                                <div class="detail-item">
                                                    <div class="detail-label"><i class="fas fa-user me-1"></i> User ID</div>
                                                    <div class="detail-value">
                                                        <?php 
                                                            $user_id = $item['user_id'];
                                                            $user_query = mysqli_query($conn, "SELECT nama_lengkap FROM users WHERE id = '$user_id'");
                                                            $user_data = mysqli_fetch_array($user_query);
                                                            if($user_data) {
                                                                echo htmlspecialchars($user_data['nama_lengkap']) . ' <span class="text-muted">(ID: ' . $user_id . ')</span>';
                                                            } else {
                                                                echo 'User ID: ' . $user_id . ' <span class="text-muted">(User tidak ditemukan)</span>';
                                                            }
                                                        ?>
                                                    </div>
                                                </div>

                                                <!-- Jenis -->
                                                <div class="detail-item">
                                                    <div class="detail-label"><i class="fas fa-tag me-1"></i> Jenis Laporan</div>
                                                    <div class="detail-value">
                                                        <span class="detail-badge-lg <?php echo $item['jenis']; ?>">
                                                            <i class="fas fa-<?php echo $item['jenis'] == 'lost' ? 'frown' : 'smile'; ?> me-1"></i>
                                                            <?php 
                                                                if($item['jenis'] == 'lost') {
                                                                    echo 'Hilang';
                                                                } elseif($item['jenis'] == 'found') {
                                                                    echo 'Ditemukan';
                                                                } else {
                                                                    echo $item['jenis'];
                                                                }
                                                            ?>
                                                        </span>
                                                    </div>
                                                </div>

                                                <!-- Status -->
                                                <div class="detail-item">
                                                    <div class="detail-label"><i class="fas fa-circle me-1"></i> Status</div>
                                                    <div class="detail-value">
                                                        <span class="detail-badge-lg <?php echo $item['status']; ?>">
                                                            <i class="fas fa-<?php echo $item['status'] == 'pending' ? 'clock' : ($item['status'] == 'approved' ? 'check-circle' : ($item['status'] == 'completed' ? 'check-double' : 'times-circle')); ?> me-1"></i>
                                                            <?php echo ucfirst($item['status']); ?>
                                                        </span>
                                                    </div>
                                                </div>

                                                <!-- Judul -->
                                                <div class="detail-item">
                                                    <div class="detail-label"><i class="fas fa-heading me-1"></i> Judul</div>
                                                    <div class="detail-value fw-bold"><?php echo htmlspecialchars($item['judul']); ?></div>
                                                </div>

                                                <!-- Lokasi -->
                                                <div class="detail-item">
                                                    <div class="detail-label"><i class="fas fa-map-marker-alt me-1"></i> Lokasi</div>
                                                    <div class="detail-value"><?php echo htmlspecialchars($item['lokasi']); ?></div>
                                                </div>
                                            </div>

                                            <!-- Kolom Kanan -->
                                            <div class="col-md-6">
                                                <!-- Tanggal -->
                                                <div class="detail-item">
                                                    <div class="detail-label"><i class="fas fa-calendar me-1"></i> Tanggal Kejadian</div>
                                                    <div class="detail-value">
                                                        <?php echo date('d F Y', strtotime($item['tanggal'])); ?>
                                                    </div>
                                                </div>

                                                <!-- Kontak -->
                                                <div class="detail-item">
                                                    <div class="detail-label"><i class="fas fa-phone me-1"></i> Kontak</div>
                                                    <div class="detail-value">
                                                        <a href="tel:<?php echo $item['kontak']; ?>" class="text-decoration-none">
                                                            <?php echo htmlspecialchars($item['kontak']); ?>
                                                        </a>
                                                    </div>
                                                </div>

                                                <!-- Created At -->
                                                <div class="detail-item">
                                                    <div class="detail-label"><i class="fas fa-clock me-1"></i> Dibuat Pada</div>
                                                    <div class="detail-value">
                                                        <?php echo date('d F Y H:i:s', strtotime($item['created_at'])); ?>
                                                    </div>
                                                </div>

                                                <!-- Featured Status -->
                                                <div class="detail-item">
                                                    <div class="detail-label"><i class="fas fa-star me-1"></i> Featured</div>
                                                    <div class="detail-value">
                                                        <?php if($item['is_featured'] == 1): ?>
                                                            <span class="badge bg-warning text-dark">
                                                                <i class="fas fa-star"></i> Featured
                                                            </span>
                                                        <?php else: ?>
                                                            <span class="badge bg-secondary">
                                                                <i class="fas fa-star"></i> Not Featured
                                                            </span>
                                                        <?php endif; ?>
                                                    </div>
                                                </div>

                                                <!-- Payment Info -->
                                                <div class="detail-item">
                                                    <div class="detail-label"><i class="fas fa-credit-card me-1"></i> Informasi Pembayaran</div>
                                                    <div class="detail-value">
                                                        <?php if($item['is_paid'] == 1): ?>
                                                            <span class="payment-badge paid">
                                                                <i class="fas fa-check-circle"></i> Paid
                                                            </span>
                                                            <br>
                                                            <small class="text-muted">
                                                                Order ID: <?php echo htmlspecialchars($item['order_id']); ?>
                                                            </small>
                                                            <br>
                                                            <small class="text-muted">
                                                                Tipe: <?php echo htmlspecialchars($item['payment_type']); ?>
                                                            </small>
                                                            <br>
                                                            <small class="text-muted">
                                                                Tanggal: <?php echo date('d F Y H:i:s', strtotime($item['payment_date'])); ?>
                                                            </small>
                                                        <?php else: ?>
                                                            <span class="payment-badge unpaid">
                                                                <i class="fas fa-times-circle"></i> Unpaid
                                                            </span>
                                                            <br>
                                                            <small class="text-muted">Belum dibayar</small>
                                                        <?php endif; ?>
                                                    </div>
                                                </div>
                                            </div>
                                        </div>

                                        <!-- Deskripsi (Full Width) -->
                                        <div class="detail-item mt-2">
                                            <div class="detail-label"><i class="fas fa-align-left me-1"></i> Deskripsi Lengkap</div>
                                            <div class="detail-value">
                                                <div class="p-3 bg-light rounded" style="white-space: pre-wrap; word-wrap: break-word;">
                                                    <?php echo nl2br(htmlspecialchars($item['deskripsi'])); ?>
                                                </div>
                                            </div>
                                        </div>

                                        <!-- Gambar (Jika Ada) -->
                                        <?php if($item['gambar'] && $item['gambar'] != ''): ?>
                                        <div class="detail-item">
                                            <div class="detail-label"><i class="fas fa-image me-1"></i> Gambar</div>
                                            <div class="detail-value text-center">
                                                <?php 
                                                    $image_path = "../uploads/lost&found/" . $item['gambar'];
                                                    if(file_exists($image_path)) {
                                                        echo '<img src="' . $image_path . '" 
                                                                 alt="Gambar Laporan" 
                                                                 class="detail-gambar img-fluid"
                                                                 style="max-width: 100%; max-height: 300px; border-radius: 8px; border: 1px solid #e8e8e8;">';
                                                    } else {
                                                        echo '<div class="text-muted py-3">
                                                                <i class="fas fa-image fa-3x d-block mb-2"></i>
                                                                <span>Gambar tidak ditemukan</span>
                                                              </div>';
                                                    }
                                                ?>
                                                <br>
                                                <small class="text-muted"><?php echo htmlspecialchars($item['gambar']); ?></small>
                                            </div>
                                        </div>
                                        <?php endif; ?>

                                        <!-- Tombol Aksi di Modal -->
                                        <div class="text-end mt-3">
                                            <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">
                                                <i class="fas fa-times"></i> Tutup
                                            </button>
                                            <a href="lost_found_delete.php?id=<?php echo $item['id']; ?>" 
                                               class="btn btn-danger"
                                               onclick="return confirm('Apakah Anda yakin ingin menghapus laporan ini?')">
                                                <i class="fas fa-trash"></i> Hapus Laporan
                                            </a>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                        <!-- END MODAL -->

                        <?php endwhile; ?>
                    <?php else: ?>
                        <tr>
                            <td colspan="8" class="text-center py-4 text-muted">
                                <i class="fas fa-search fa-3x d-block mb-3"></i>
                                <h5>Belum ada laporan</h5>
                                <p class="mb-0">Belum ada laporan Lost & Found yang masuk</p>
                            </td>
                        </tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>

        <!-- ============================================ -->
        <!-- FOOTER -->
        <!-- ============================================ -->
        <div class="dashboard-footer">
            <p class="mb-0">
                <i class="fas fa-code"></i> Lost & Found Management VISIT Batam 
                &copy; <?php echo date('Y'); ?> 
                <span class="mx-2">|</span> 
                <i class="fas fa-search"></i> Total Laporan: <?php echo number_format($total_lost_found); ?>
                <span class="mx-2">|</span>
                <i class="fas fa-frown text-danger"></i> Lost: <?php echo number_format($total_lost); ?>
                <span class="mx-2">|</span>
                <i class="fas fa-smile text-success"></i> Found: <?php echo number_format($total_found); ?>
                <span class="mx-2">|</span>
                <i class="fas fa-star text-warning"></i> Featured: <?php echo number_format($total_featured_data); ?>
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
</script>

</body>
</html>