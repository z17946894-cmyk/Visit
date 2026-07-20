<?php
session_start();
include "../config/koneksi.php";

// ========================================== //
// CEK AKSES
// ========================================== //
if (!isset($_SESSION['id'])) {
    header("Location: ../loginn.php");
    exit;
}

if ($_SESSION['role'] != 'admin') {
    header("Location: ../index.php");
    exit;
}

// ========================================== //
// FUNGSI UNTUK MENGAMBIL JUMLAH DATA
// ========================================== //
function getCount($conn, $query) {
    $result = mysqli_query($conn, $query);
    if (!$result) {
        return 0;
    }
    return mysqli_num_rows($result);
}

// ========================================== //
// STATISTIK DARI DATABASE
// ========================================== //
$total_users = getCount($conn, "SELECT * FROM users");
$total_marketplace_pending = getCount($conn, "SELECT * FROM marketplace_posts WHERE status = 'pending'");
$total_sellers = getCount($conn, "SELECT * FROM sellers WHERE status = 'aktif'");
$total_news = getCount($conn, "SELECT * FROM news");
$total_events = getCount($conn, "SELECT * FROM events");
$total_guides = getCount($conn, "SELECT * FROM guides");
$total_banners = getCount($conn, "SELECT * FROM banners");
$total_business = getCount($conn, "SELECT * FROM business_directory WHERE status = 'aktif'");
$total_umkm = getCount($conn, "SELECT * FROM umkm_brands WHERE status = 'aktif'");
$total_umkm_products = getCount($conn, "SELECT * FROM umkm_products WHERE status = 'aktif'");
$total_bazaars = getCount($conn, "SELECT * FROM bazaars");
$total_bazaar_registrations = getCount($conn, "SELECT * FROM bazaar_registrations");
$total_investment = getCount($conn, "SELECT * FROM investment_requests");
$total_subscriptions = getCount($conn, "SELECT * FROM subscription_packages");
$total_payments = getCount($conn, "SELECT * FROM payments");
$total_lostfound_all = getCount($conn, "SELECT * FROM lost_found");
$total_reviews = getCount($conn, "SELECT * FROM reviews");
$total_reports = getCount($conn, "SELECT * FROM reports_listing");
$total_activity_logs = getCount($conn, "SELECT * FROM activity_logs");
$total_notifications = getCount($conn, "SELECT * FROM notifications WHERE is_read = 0");
$total_marketplace_all = getCount($conn, "SELECT * FROM marketplace_posts");

// ========================================== //
// PROSES TAMBAH GUIDE
// ========================================== //
if (isset($_POST['simpan'])) {
    // Escape semua input untuk keamanan
    $judul = mysqli_real_escape_string($conn, $_POST['judul']);
    $isi = mysqli_real_escape_string($conn, $_POST['isi']);
    $kategori = mysqli_real_escape_string($conn, $_POST['kategori']);
    $lokasi = mysqli_real_escape_string($conn, $_POST['lokasi']);
    
    // Set views default 0
    $views = 0;

    // Upload gambar
    $gambar = "";
    if ($_FILES['gambar']['name'] != "") {
        $target_dir = "../uploads/guides/";
        if (!file_exists($target_dir)) {
            mkdir($target_dir, 0777, true);
        }
        
        // Generate nama file unik
        $extension = pathinfo($_FILES['gambar']['name'], PATHINFO_EXTENSION);
        $gambar = time() . '_' . uniqid() . '.' . $extension;
        $target_file = $target_dir . $gambar;
        
        // Validasi file gambar
        $allowed_types = ['image/jpeg', 'image/jpg', 'image/png', 'image/gif', 'image/webp'];
        $max_size = 5 * 1024 * 1024; // 5MB
        
        if (in_array($_FILES['gambar']['type'], $allowed_types) && $_FILES['gambar']['size'] <= $max_size) {
            if (move_uploaded_file($_FILES['gambar']['tmp_name'], $target_file)) {
                // Berhasil upload
            } else {
                $gambar = "";
                echo "<script>alert('Gagal upload gambar!');</script>";
            }
        } else {
            echo "<script>alert('Format gambar tidak valid atau ukuran terlalu besar (maks 5MB)!');</script>";
            $gambar = "";
        }
    }

    // Generate slug dari judul (unik)
    $base_slug = strtolower(trim(preg_replace('/[^A-Za-z0-9-]+/', '-', $judul)));
    $slug = $base_slug;
    
    // Cek apakah slug sudah ada, jika ya tambahkan angka
    $check_slug = mysqli_query($conn, "SELECT slug FROM guides WHERE slug = '$slug'");
    $counter = 1;
    while (mysqli_num_rows($check_slug) > 0) {
        $slug = $base_slug . '-' . $counter;
        $check_slug = mysqli_query($conn, "SELECT slug FROM guides WHERE slug = '$slug'");
        $counter++;
    }

    // Query INSERT dengan semua field yang diperlukan
    $query = "INSERT INTO guides (
        judul,
        isi,
        kategori,
        lokasi,
        gambar,
        slug,
        views,
        created_at
    ) VALUES (
        '$judul',
        '$isi',
        '$kategori',
        '$lokasi',
        '$gambar',
        '$slug',
        '$views',
        NOW()
    )";

    if (mysqli_query($conn, $query)) {
        // Ambil ID guide yang baru ditambahkan
        $guide_id = mysqli_insert_id($conn);
        
        // Kirim notifikasi ke semua user (opsional)
        $user = mysqli_query($conn, "SELECT * FROM users");
        while ($u = mysqli_fetch_array($user)) {
            mysqli_query($conn, "
            INSERT INTO notifications (
                user_id,
                title,
                message,
                url,
                created_at
            ) VALUES (
                '{$u['id']}',
                'Guide Wisata Baru',
                'Guide wisata baru: $judul',
                '/visit/discover/guide_detail.php?id=$guide_id',
                NOW()
            )");
        }
        
        echo "<script>
            alert('Guide wisata berhasil ditambahkan!');
            window.location='guide.php';
        </script>";
        exit;
    } else {
        // Hapus gambar jika ada error
        if (!empty($gambar) && file_exists($target_file)) {
            unlink($target_file);
        }
        
        echo "<script>
            alert('Gagal menambahkan guide: " . mysqli_error($conn) . "');
            window.history.back();
        </script>";
        exit;
    }
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Tambah Guide Wisata - VISIT Batam</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
    
    <style>
        /* ============================================ */
        /* GLOBAL STYLE - SAMA DENGAN DASHBOARD */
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
        /* SIDEBAR STYLES - SAMA DENGAN DASHBOARD */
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
        /* HEADER - SAMA DENGAN DASHBOARD */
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
        /* TAMBAH GUIDE PAGE STYLES */
        /* ============================================ */
        .tambah-guide-page {
            max-width: 800px;
            margin: 0 auto;
        }

        .page-header {
            margin-bottom: 2rem;
            padding-bottom: 1rem;
            border-bottom: 2px solid #e8e8e8;
            position: relative;
        }

        .page-header::after {
            content: '';
            position: absolute;
            bottom: -2px;
            left: 0;
            width: 60px;
            height: 2px;
            background: #f7971e;
        }

        .page-header h2 {
            font-size: 2rem;
            font-weight: 700;
            color: #1a1a1a;
            margin: 0;
        }

        .page-header h2 i {
            color: #f7971e;
        }

        .page-header .subtitle {
            color: #666;
            font-size: 1rem;
            margin-top: 0.5rem;
            margin-bottom: 0;
        }

        .form-wrapper {
            background: #ffffff;
            border-radius: 14px;
            padding: 2rem;
            border: 1px solid #e8e8e8;
            box-shadow: 0 2px 8px rgba(0,0,0,0.04);
        }

        .form-group {
            margin-bottom: 1.5rem;
        }

        .form-group label {
            display: block;
            font-weight: 600;
            color: #333;
            margin-bottom: 0.4rem;
            font-size: 0.95rem;
        }

        .form-group label .required {
            color: #dc3545;
            margin-left: 0.2rem;
        }

        .form-group label i {
            color: #f7971e;
            margin-right: 6px;
        }

        .form-control {
            width: 100%;
            padding: 0.6rem 0.9rem;
            font-size: 1rem;
            border: 2px solid #e8e8e8;
            border-radius: 10px;
            transition: all 0.3s ease;
            background: #fafafa;
        }

        .form-control:focus {
            border-color: #f7971e;
            box-shadow: 0 0 0 4px rgba(247, 151, 30, 0.1);
            background: #ffffff;
            outline: none;
        }

        .form-control:hover {
            border-color: #f7971e;
        }

        textarea.form-control {
            resize: vertical;
            min-height: 150px;
        }

        .form-control[type="file"] {
            padding: 0.6rem 0.9rem;
            background: #fafafa;
            cursor: pointer;
        }

        .form-control[type="file"]:hover {
            background: #f0f0f0;
        }

        .help-text {
            display: block;
            font-size: 0.8rem;
            color: #6c757d;
            margin-top: 0.3rem;
        }

        .help-text i {
            margin-right: 0.25rem;
            color: #f7971e;
        }

        .btn-submit {
            display: inline-flex;
            align-items: center;
            gap: 10px;
            padding: 0.7rem 2.5rem;
            background: linear-gradient(135deg, #1a1a2e 0%, #2d2d4a 100%);
            color: #ffffff;
            border: none;
            border-radius: 10px;
            font-size: 1rem;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.3s ease;
            box-shadow: 0 4px 15px rgba(26, 26, 46, 0.3);
        }

        .btn-submit:hover {
            transform: translateY(-2px);
            box-shadow: 0 8px 25px rgba(26, 26, 46, 0.4);
        }

        .btn-back {
            display: inline-flex;
            align-items: center;
            gap: 8px;
            padding: 0.7rem 1.5rem;
            background: #f8f9fa;
            color: #1a1a1a;
            border: 2px solid #e8e8e8;
            border-radius: 10px;
            font-size: 1rem;
            font-weight: 500;
            text-decoration: none;
            transition: all 0.3s ease;
            margin-left: 0.5rem;
        }

        .btn-back:hover {
            background: #e8e8e8;
            border-color: #d0d0d0;
            color: #1a1a1a;
            transform: translateY(-2px);
        }

        /* ============================================ */
        /* DASHBOARD FOOTER */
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
            .tambah-guide-page .form-wrapper {
                padding: 1.25rem;
            }

            .page-header h2 {
                font-size: 1.5rem;
            }

            .btn-submit {
                width: 100%;
                justify-content: center;
                margin-bottom: 0.5rem;
            }

            .btn-back {
                width: 100%;
                justify-content: center;
                margin-left: 0;
            }

            .dashboard-header .welcome-text { font-size: 0.8rem; }
            .dashboard-header .header-actions .btn {
                font-size: 0.7rem;
                padding: 0.25rem 0.6rem;
            }
        }

        @media (max-width: 576px) {
            .content-wrapper { padding: 0.8rem 0.8rem 1.5rem; }
            .dashboard-header {
                padding: 0.8rem 1rem;
            }
            .dashboard-header h2 { font-size: 1rem; }
            .dashboard-header .welcome-text { font-size: 0.7rem; }
            .form-wrapper {
                padding: 1rem;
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
            <a href="users.php" class="nav-link">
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
            <a href="guide.php" class="nav-link active">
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
                <span class="badge bg-warning"><?php echo number_format($total_marketplace_pending); ?></span>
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

    <!-- HEADER -->
    <div class="dashboard-header">
        <div class="d-flex align-items-center justify-content-between">
            <div class="d-flex align-items-center">
                <button class="sidebar-toggle" id="sidebarToggle">
                    <i class="fas fa-bars"></i>
                </button>
                <div>
                    <h2>
                        <i class="fas fa-map-marked-alt"></i>
                        Tambah Guide Wisata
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
                <a href="guide.php" class="btn btn-dark btn-sm me-2">
                    <i class="fas fa-arrow-left"></i> Kembali
                </a>
                <a href="logout.php" class="btn btn-dark btn-sm">
                    <i class="fas fa-sign-out-alt"></i> Logout
                </a>
            </div>
        </div>
    </div>

    <!-- CONTENT WRAPPER -->
    <div class="content-wrapper">

        <div class="tambah-guide-page">

            <div class="page-header">
                <h2>
                    <i class="fas fa-map-marked-alt"></i>
                    Tambah Guide Wisata
                </h2>
                <p class="subtitle">
                    <i class="fas fa-info-circle"></i>
                    Tambahkan guide wisata baru ke website VISIT Batam
                </p>
            </div>

            <div class="form-wrapper">

                <form method="POST" enctype="multipart/form-data">

                    <!-- Judul -->
                    <div class="form-group">
                        <label>
                            <i class="fas fa-tag"></i>
                            Judul <span class="required">*</span>
                        </label>
                        <input
                            type="text"
                            name="judul"
                            class="form-control"
                            placeholder="Masukkan judul guide wisata"
                            required>
                    </div>

                    <!-- Kategori -->
                    <div class="form-group">
                        <label>
                            <i class="fas fa-tags"></i>
                            Kategori <span class="required">*</span>
                        </label>
                        <select
                            name="kategori"
                            class="form-control"
                            required>
                            <option value="Wisata">🌴 Wisata</option>
                            <option value="Kuliner">🍽️ Kuliner</option>
                            <option value="Activity">🏄 Activity</option>
                            <option value="Budaya">🎭 Budaya</option>
                            <option value="Sejarah">🏛️ Sejarah</option>
                        </select>
                    </div>

                    <!-- Lokasi -->
                    <div class="form-group">
                        <label>
                            <i class="fas fa-map-marker-alt"></i>
                            Lokasi <span class="required">*</span>
                        </label>
                        <input
                            type="text"
                            name="lokasi"
                            class="form-control"
                            placeholder="Masukkan lokasi wisata (contoh: Batam, Kepulauan Riau)"
                            required>
                        <small class="help-text">
                            <i class="fas fa-info-circle"></i>
                            Masukkan alamat atau lokasi wisata dengan lengkap
                        </small>
                    </div>

                    <!-- Isi Guide -->
                    <div class="form-group">
                        <label>
                            <i class="fas fa-align-left"></i>
                            Isi Guide <span class="required">*</span>
                        </label>
                        <textarea
                            name="isi"
                            rows="12"
                            class="form-control"
                            placeholder="Tulis isi guide wisata di sini..."
                            required></textarea>
                        <small class="help-text">
                            <i class="fas fa-info-circle"></i>
                            Gunakan format teks biasa, akan otomatis dirapikan
                        </small>
                    </div>

                    <!-- Gambar -->
                    <div class="form-group">
                        <label>
                            <i class="fas fa-image"></i>
                            Foto
                        </label>
                        <input
                            type="file"
                            name="gambar"
                            class="form-control"
                            accept="image/*">
                        <small class="help-text">
                            <i class="fas fa-info-circle"></i>
                            Format: JPG, PNG, GIF, WEBP. Ukuran maksimal: 5MB
                        </small>
                    </div>

                    <!-- Preview Gambar -->
                    <div class="form-group" id="previewContainer" style="display:none;">
                        <label>Preview Foto</label>
                        <div style="border: 2px dashed #e8e8e8; border-radius: 10px; padding: 10px; text-align: center;">
                            <img id="imagePreview" src="#" alt="Preview" style="max-width: 100%; max-height: 250px; border-radius: 8px;">
                            <br>
                            <small class="help-text">
                                <i class="fas fa-info-circle"></i>
                                Klik "Pilih File" untuk mengganti gambar
                            </small>
                        </div>
                    </div>

                    <!-- Tombol -->
                    <div class="d-flex flex-wrap" style="margin-top: 2rem;">
                        <button
                            type="submit"
                            name="simpan"
                            class="btn-submit">
                            <i class="fas fa-save"></i> Simpan Guide
                        </button>
                        <a href="guide.php" class="btn-back">
                            <i class="fas fa-arrow-left"></i> Kembali
                        </a>
                    </div>

                </form>

            </div>

        </div>

        <!-- FOOTER -->
        <div class="dashboard-footer">
            <p class="mb-0">
                <i class="fas fa-code"></i> Guide Management VISIT Batam
                &copy; <?php echo date('Y'); ?>
                <span class="mx-2">|</span>
                <i class="fas fa-map-marked-alt"></i> Total Guide: <?php echo number_format($total_guides); ?>
                <span class="mx-2">|</span>
                <i class="fas fa-clock"></i>
                <?php echo date('d F Y H:i:s'); ?> WIB
            </p>
        </div>

    </div>

</div>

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
    // PREVIEW GAMBAR SEBELUM UPLOAD
    // ============================================ //
    document.querySelector('input[name="gambar"]').addEventListener('change', function(e) {
        const file = e.target.files[0];
        const previewContainer = document.getElementById('previewContainer');
        const imagePreview = document.getElementById('imagePreview');
        
        if (file) {
            const reader = new FileReader();
            reader.onload = function(event) {
                imagePreview.src = event.target.result;
                previewContainer.style.display = 'block';
            };
            reader.readAsDataURL(file);
        } else {
            previewContainer.style.display = 'none';
            imagePreview.src = '#';
        }
    });

    // ============================================ //
    // VALIDASI FORM
    // ============================================ //
    document.querySelector('form').addEventListener('submit', function(e) {
        const judul = document.querySelector('input[name="judul"]').value.trim();
        const isi = document.querySelector('textarea[name="isi"]').value.trim();
        const kategori = document.querySelector('select[name="kategori"]').value;
        const lokasi = document.querySelector('input[name="lokasi"]').value.trim();
        
        if (!judul) {
            e.preventDefault();
            alert('Mohon isi judul guide wisata!');
            return false;
        }
        
        if (!isi) {
            e.preventDefault();
            alert('Mohon isi konten guide wisata!');
            return false;
        }
        
        if (!kategori) {
            e.preventDefault();
            alert('Mohon pilih kategori!');
            return false;
        }
        
        if (!lokasi) {
            e.preventDefault();
            alert('Mohon isi lokasi wisata!');
            return false;
        }
        
        // Validasi file gambar
        const gambar = document.querySelector('input[name="gambar"]');
        if (gambar.files.length > 0) {
            const fileSize = gambar.files[0].size / 1024 / 1024; // dalam MB
            if (fileSize > 5) {
                e.preventDefault();
                alert('Ukuran gambar tidak boleh lebih dari 5MB!');
                return false;
            }
            
            const validTypes = ['image/jpeg', 'image/jpg', 'image/png', 'image/gif', 'image/webp'];
            if (!validTypes.includes(gambar.files[0].type)) {
                e.preventDefault();
                alert('Format gambar harus JPG, PNG, GIF, atau WEBP!');
                return false;
            }
        }
    });
</script>

</body>
</html>