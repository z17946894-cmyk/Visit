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
// STATISTIK UNTUK SIDEBAR
// ========================================== //
$total_user = mysqli_num_rows(mysqli_query($conn, "SELECT * FROM users"));
$total_news = mysqli_num_rows(mysqli_query($conn, "SELECT * FROM news"));
$total_events = mysqli_num_rows(mysqli_query($conn, "SELECT * FROM events"));
$total_marketplace = mysqli_num_rows(mysqli_query($conn, "SELECT * FROM marketplace_posts"));
$total_pending_marketplace = mysqli_num_rows(mysqli_query($conn, "SELECT * FROM marketplace_posts WHERE status = 'pending'"));
$total_business = mysqli_num_rows(mysqli_query($conn, "SELECT * FROM business_directory"));

// ========================================== //
// PROSES SIMPAN DATA
// ========================================== //
if(isset($_POST['simpan'])) {
    $nama_bisnis = mysqli_real_escape_string($conn, $_POST['nama_bisnis']);
    $kategori_id = (int)$_POST['kategori_id'];
    $alamat = mysqli_real_escape_string($conn, $_POST['alamat']);
    $telepon = mysqli_real_escape_string($conn, $_POST['telepon']);
    $whatsapp = mysqli_real_escape_string($conn, $_POST['whatsapp']);
    $email = mysqli_real_escape_string($conn, $_POST['email']);
    $website = mysqli_real_escape_string($conn, $_POST['website']);
    $jam_buka = mysqli_real_escape_string($conn, $_POST['jam_buka']);
    $jam_tutup = mysqli_real_escape_string($conn, $_POST['jam_tutup']);
    $deskripsi = mysqli_real_escape_string($conn, $_POST['deskripsi']);
    $paket = mysqli_real_escape_string($conn, $_POST['paket']);
    $status = 'pending'; // Default status pending
    $maps_link = mysqli_real_escape_string($conn, $_POST['maps_link']);
    $harga_range = mysqli_real_escape_string($conn, $_POST['harga_range']);
    $latitude = mysqli_real_escape_string($conn, $_POST['latitude']);
    $longitude = mysqli_real_escape_string($conn, $_POST['longitude']);

    $gambar = "";
    if($_FILES['gambar']['name'] != "") {
        $gambar = time().'_'.$_FILES['gambar']['name'];
        move_uploaded_file(
            $_FILES['gambar']['tmp_name'],
            "../uploads/business/".$gambar
        );
    }

    mysqli_query($conn,"
    INSERT INTO business_directory
    (
        nama_bisnis,
        kategori_id,
        alamat,
        telepon,
        whatsapp,
        email,
        website,
        jam_buka,
        jam_tutup,
        deskripsi,
        gambar,
        paket,
        status,
        maps_link,
        harga_range,
        latitude,
        longitude
    )
    VALUES
    (
        '$nama_bisnis',
        '$kategori_id',
        '$alamat',
        '$telepon',
        '$whatsapp',
        '$email',
        '$website',
        '$jam_buka',
        '$jam_tutup',
        '$deskripsi',
        '$gambar',
        '$paket',
        '$status',
        '$maps_link',
        '$harga_range',
        '$latitude',
        '$longitude'
    )
    ");

    header("Location: business.php");
    exit();
}

// Ambil daftar kategori
$kategori_list = mysqli_query($conn, "SELECT * FROM business_categories ORDER BY nama_kategori ASC");
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Tambah Business - VISIT Batam</title>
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

        .sidebar-menu .nav-link .badge.bg-purple {
            background: #8b5cf6 !important;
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
        /* FORM STYLES */
        /* ============================================ */
        .form-container {
            background: #ffffff;
            border-radius: 14px;
            padding: 2rem;
            border: 1px solid #e8e8e8;
            box-shadow: 0 2px 8px rgba(0,0,0,0.04);
            max-width: 900px;
            margin: 0 auto;
        }

        .form-container .form-title {
            font-size: 1.1rem;
            font-weight: 700;
            color: #1a1a1a;
            margin-bottom: 1.5rem;
            padding-bottom: 0.8rem;
            border-bottom: 2px solid #f0f0f0;
        }

        .form-container .form-title i {
            color: #f7971e;
            margin-right: 8px;
        }

        .form-group {
            margin-bottom: 1.2rem;
        }

        .form-group label {
            font-weight: 600;
            font-size: 0.9rem;
            color: #333;
            margin-bottom: 0.4rem;
        }

        .form-group label .required {
            color: #dc3545;
            margin-left: 2px;
        }

        .form-group .form-control,
        .form-group .form-select {
            border-radius: 10px;
            border: 1px solid #e0e0e0;
            padding: 0.6rem 1rem;
            font-size: 0.9rem;
            transition: all 0.3s ease;
        }

        .form-group .form-control:focus,
        .form-group .form-select:focus {
            border-color: #f7971e;
            box-shadow: 0 0 0 3px rgba(247, 151, 30, 0.12);
        }

        .form-group textarea.form-control {
            min-height: 120px;
            resize: vertical;
        }

        .form-group .form-text {
            font-size: 0.75rem;
            color: #6c757d;
        }

        .image-preview {
            margin-top: 0.8rem;
            max-width: 200px;
        }

        .image-preview img {
            width: 100%;
            border-radius: 10px;
            border: 1px solid #e0e0e0;
            padding: 4px;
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
            .form-container { padding: 1.2rem; }
        }

        @media (max-width: 576px) {
            .content-wrapper { padding: 0.8rem 0.8rem 1.5rem; }
            .dashboard-header {
                padding: 0.8rem 1rem;
            }
            .dashboard-header h2 { font-size: 1rem; }
            .dashboard-header .welcome-text { font-size: 0.7rem; }
            .form-container { padding: 0.8rem; }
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
            <a href="business.php" class="nav-link active">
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
                        <i class="fas fa-plus-circle"></i> 
                        Tambah Business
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
                <a href="business.php" class="btn btn-dark btn-sm me-2">
                    <i class="fas fa-list"></i> Daftar Bisnis
                </a>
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
        <!-- FORM TAMBAH BISNIS -->
        <!-- ============================================ -->
        <div class="form-container">
            <div class="form-title">
                <i class="fas fa-plus-circle"></i> Form Tambah Business Baru
            </div>

            <form method="POST" enctype="multipart/form-data">
                <div class="row">
                    <!-- Nama Bisnis -->
                    <div class="col-md-6">
                        <div class="form-group">
                            <label>Nama Bisnis <span class="required">*</span></label>
                            <input type="text" name="nama_bisnis" class="form-control" required>
                        </div>
                    </div>

                    <!-- Kategori -->
                    <div class="col-md-6">
                        <div class="form-group">
                            <label>Kategori <span class="required">*</span></label>
                            <select name="kategori_id" class="form-select" required>
                                <option value="">Pilih Kategori</option>
                                <?php while($kat = mysqli_fetch_assoc($kategori_list)): ?>
                                <option value="<?php echo $kat['id']; ?>">
                                    <?php echo htmlspecialchars($kat['nama_kategori']); ?>
                                </option>
                                <?php endwhile; ?>
                            </select>
                        </div>
                    </div>

                    <!-- Alamat -->
                    <div class="col-12">
                        <div class="form-group">
                            <label>Alamat <span class="required">*</span></label>
                            <textarea name="alamat" class="form-control" rows="3" required></textarea>
                        </div>
                    </div>

                    <!-- Telepon & WhatsApp -->
                    <div class="col-md-6">
                        <div class="form-group">
                            <label>Telepon</label>
                            <input type="text" name="telepon" class="form-control" placeholder="Contoh: 08123456789">
                        </div>
                    </div>

                    <div class="col-md-6">
                        <div class="form-group">
                            <label>WhatsApp</label>
                            <input type="text" name="whatsapp" class="form-control" placeholder="Contoh: 08123456789">
                        </div>
                    </div>

                    <!-- Email & Website -->
                    <div class="col-md-6">
                        <div class="form-group">
                            <label>Email</label>
                            <input type="email" name="email" class="form-control" placeholder="email@bisnis.com">
                        </div>
                    </div>

                    <div class="col-md-6">
                        <div class="form-group">
                            <label>Website</label>
                            <input type="text" name="website" class="form-control" placeholder="https://example.com">
                        </div>
                    </div>

                    <!-- Jam Operasional -->
                    <div class="col-md-6">
                        <div class="form-group">
                            <label>Jam Buka</label>
                            <input type="text" name="jam_buka" class="form-control" placeholder="Contoh: 08:00">
                        </div>
                    </div>

                    <div class="col-md-6">
                        <div class="form-group">
                            <label>Jam Tutup</label>
                            <input type="text" name="jam_tutup" class="form-control" placeholder="Contoh: 17:00">
                        </div>
                    </div>

                    <!-- Paket -->
                    <div class="col-md-6">
                        <div class="form-group">
                            <label>Paket Listing <span class="required">*</span></label>
                            <select name="paket" class="form-select" required>
                                <option value="free">Free</option>
                                <option value="standar">Standar</option>
                                <option value="premium">Premium</option>
                            </select>
                        </div>
                    </div>

                    <!-- Harga Range -->
                    <div class="col-md-6">
                        <div class="form-group">
                            <label>Harga Range</label>
                            <input type="text" name="harga_range" class="form-control" placeholder="Contoh: Rp 50.000 - Rp 100.000">
                        </div>
                    </div>

                    <!-- Maps Link -->
                    <div class="col-md-6">
                        <div class="form-group">
                            <label>Google Maps Link</label>
                            <input type="text" name="maps_link" class="form-control" placeholder="https://maps.google.com/...">
                        </div>
                    </div>

                    <!-- Koordinat -->
                    <div class="col-md-6">
                        <div class="form-group">
                            <label>Koordinat (Latitude, Longitude)</label>
                            <div class="row">
                                <div class="col-6">
                                    <input type="text" name="latitude" class="form-control" placeholder="Latitude">
                                </div>
                                <div class="col-6">
                                    <input type="text" name="longitude" class="form-control" placeholder="Longitude">
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Deskripsi -->
                    <div class="col-12">
                        <div class="form-group">
                            <label>Deskripsi</label>
                            <textarea name="deskripsi" class="form-control" rows="5" placeholder="Deskripsi lengkap tentang bisnis Anda..."></textarea>
                        </div>
                    </div>

                    <!-- Gambar -->
                    <div class="col-12">
                        <div class="form-group">
                            <label>Logo / Foto</label>
                            <input type="file" name="gambar" class="form-control" accept="image/*" onchange="previewImage(this)">
                            <small class="form-text">
                                <i class="fas fa-info-circle"></i> Format: JPG, PNG, GIF. Maksimal 2MB
                            </small>
                            <div class="image-preview" id="imagePreview"></div>
                        </div>
                    </div>
                </div>

                <!-- Submit Buttons -->
                <div class="d-flex gap-2 mt-3">
                    <button type="submit" name="simpan" class="btn btn-dark px-4 py-2">
                        <i class="fas fa-save"></i> Simpan Bisnis
                    </button>
                    <a href="business.php" class="btn btn-outline-dark px-4 py-2">
                        <i class="fas fa-arrow-left"></i> Kembali
                    </a>
                    <button type="reset" class="btn btn-outline-secondary px-4 py-2">
                        <i class="fas fa-undo"></i> Reset
                    </button>
                </div>
            </form>
        </div>

        <!-- ============================================ -->
        <!-- FOOTER -->
        <!-- ============================================ -->
        <div class="dashboard-footer">
            <p class="mb-0">
                <i class="fas fa-code"></i> Tambah Business - VISIT Batam 
                &copy; <?php echo date('Y'); ?> 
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
    // PREVIEW IMAGE
    // ============================================ //
    function previewImage(input) {
        var preview = document.getElementById('imagePreview');
        preview.innerHTML = '';
        
        if (input.files && input.files[0]) {
            var reader = new FileReader();
            reader.onload = function(e) {
                var img = document.createElement('img');
                img.src = e.target.result;
                preview.appendChild(img);
            }
            reader.readAsDataURL(input.files[0]);
        }
    }
</script>

</body>
</html>