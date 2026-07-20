<?php
include "../config/koneksi.php";
include "../includes/header.php";

// ============================================================
// CEK STATUS USER & SELLER
// ============================================================
$is_seller = false;
$is_pending = false;
$user_id = null;
$user_role = '';
$is_admin = false;

if (isset($_SESSION['id'])) {
    $user_id = $_SESSION['id'];
    
    // Cek role user
    $check_user = mysqli_query($conn, "
        SELECT role FROM users 
        WHERE id='$user_id'
    ");
    
    if ($user_data = mysqli_fetch_assoc($check_user)) {
        $user_role = $user_data['role'];
        
        // Cek apakah admin
        if ($user_role == 'admin') {
            $is_admin = true;
            $is_seller = true;
        }
        
        // Update session role jika berbeda
        if (!isset($_SESSION['role']) || $_SESSION['role'] != $user_role) {
            $_SESSION['role'] = $user_role;
        }
        
        // Cek status seller di tabel sellers
        $check_seller = mysqli_query($conn, "
            SELECT status FROM sellers 
            WHERE user_id='$user_id'
            ORDER BY id DESC LIMIT 1
        ");
        
        if ($seller_data = mysqli_fetch_assoc($check_seller)) {
            if ($seller_data['status'] == 'approved') {
                $is_seller = true;
            } elseif ($seller_data['status'] == 'pending') {
                $is_pending = true;
            }
        }
    }
}

// ============================================================
// AMBIL SEMUA DATA POSTINGAN - TANPA FILTER STATUS
// ============================================================
// Jika admin, tampilkan semua data. Jika user biasa, tampilkan hanya yang approved
if ($is_admin) {
    // Admin melihat SEMUA data
    $query = mysqli_query($conn, "
        SELECT 
            mp.*,
            u.nama_lengkap,
            u.email,
            u.no_hp
        FROM marketplace_posts mp
        LEFT JOIN users u ON mp.user_id = u.id
        ORDER BY 
            CASE WHEN mp.is_premium = 1 THEN 1 ELSE 0 END DESC,
            mp.id DESC
    ");
} else {
    // User biasa hanya melihat yang approved
    $query = mysqli_query($conn, "
        SELECT 
            mp.*,
            u.nama_lengkap,
            u.email,
            u.no_hp
        FROM marketplace_posts mp
        LEFT JOIN users u ON mp.user_id = u.id
        WHERE mp.status = 'approved'
        ORDER BY 
            CASE WHEN mp.is_premium = 1 THEN 1 ELSE 0 END DESC,
            mp.id DESC
    ");
}

// Cek jika query error
if (!$query) {
    echo "<div class='marketplace-page' style='max-width:1200px;margin:0 auto;padding:2rem 1.5rem;'>
            <div style='background:#fde8e8;border:1px solid #dc3545;border-radius:10px;padding:1.5rem;color:#721c24;'>
                <h4><i class='fas fa-exclamation-triangle'></i> Error Database</h4>
                <p>Terjadi kesalahan saat mengambil data: " . mysqli_error($conn) . "</p>
            </div>
          </div>";
    include "../includes/footer.php";
    exit;
}

// ============================================================
// HITUNG TOTAL DATA
// ============================================================
$total_data = mysqli_num_rows($query);

// Hitung statistik berdasarkan status
$total_approved = 0;
$total_pending = 0;
$total_rejected = 0;
$total_premium = 0;

// Reset pointer ke awal
mysqli_data_seek($query, 0);

while ($row = mysqli_fetch_assoc($query)) {
    if ($row['status'] == 'approved') $total_approved++;
    elseif ($row['status'] == 'pending') $total_pending++;
    elseif ($row['status'] == 'rejected') $total_rejected++;
    if ($row['is_premium'] == 1) $total_premium++;
}

// Reset pointer ke awal lagi
mysqli_data_seek($query, 0);
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Marketplace Batam</title>
    
    <!-- Font Awesome -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    
    <!-- Google Fonts (sama dengan index.php) -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link href="https://fonts.googleapis.com/css2?family=Fraunces:opsz,wght@9..144,300..900&family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    
    <style>
        /* ============================================================
           ROOT VARIABLES (SAMA DENGAN INDEX.PHP)
           ============================================================ */
        :root {
            --ink: #10302B;
            --teal-deep: #0E4B45;
            --teal-mid: #17685F;
            --sea-foam: #D9EEE8;
            --sand: #FBF6EC;
            --sand-dim: #F3ECDC;
            --coral: #FF6F4D;
            --coral-deep: #E2502F;
            --gold: #F2B705;
            --white: #FFFFFF;
            --line-soft: rgba(16,48,43,0.12);
            --font-display: 'Fraunces', Georgia, serif;
            --font-body: 'Plus Jakarta Sans', -apple-system, sans-serif;
            --radius-lg: 26px;
            --radius-md: 18px;
            --radius-sm: 10px;
            --shadow-soft: 0 18px 40px -18px rgba(16,48,43,0.35);
            --shadow-deep: 0 28px 60px -20px rgba(16,48,43,0.55);
            --ease: cubic-bezier(.22,.9,.32,1);
        }

        /* ============================================================
           RESET & BASE
           ============================================================ */
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            font-family: var(--font-body);
            background: #f8f9fa;
            color: var(--ink);
            line-height: 1.6;
        }

        a {
            text-decoration: none;
            color: inherit;
        }

        img {
            max-width: 100%;
            height: auto;
            display: block;
        }

        /* ============================================================
           MARKETPLACE CONTAINER
           ============================================================ */
        .marketplace-container {
            max-width: 1240px;
            margin: 0 auto;
            padding: 2rem 1.5rem 4rem;
        }

        /* ============================================================
           PAGE HEADER (style index.php)
           ============================================================ */
        .page-header {
            text-align: center;
            max-width: 720px;
            margin: 0 auto 3rem;
            padding: 0 20px;
        }

        .page-header .marketplace-label {
            display: inline-flex;
            align-items: center;
            gap: 8px;
            font-family: var(--font-body);
            font-weight: 700;
            font-size: .78rem;
            letter-spacing: .14em;
            text-transform: uppercase;
            color: var(--teal-mid);
            background: rgba(23,104,95,0.1);
            padding: 7px 16px;
            border-radius: 999px;
            margin-bottom: 18px;
        }

        .page-header h1 {
            font-family: var(--font-display);
            font-weight: 600;
            font-size: clamp(2.2rem, 4vw, 3.2rem);
            color: var(--ink);
            line-height: 1.12;
            margin: 0 0 10px;
        }

        .page-header h1 span {
            font-style: italic;
            color: var(--teal-mid);
            font-weight: 500;
        }

        .page-header .subtitle {
            font-family: var(--font-body);
            font-size: 1rem;
            color: #5B6C67;
            max-width: 520px;
            margin: 0 auto 22px;
        }

        .page-header .header-line {
            width: 64px;
            height: 3px;
            margin: 0 auto;
            border-radius: 3px;
            background: linear-gradient(90deg, var(--teal-mid), var(--teal-deep));
        }

        .page-header .header-actions {
            display: flex;
            justify-content: center;
            flex-wrap: wrap;
            gap: 0.8rem;
            margin-top: 1.5rem;
        }

        .page-header .btn-action {
            display: inline-flex;
            align-items: center;
            gap: 8px;
            padding: 0.7rem 1.8rem;
            background: var(--teal-mid);
            color: #ffffff;
            text-decoration: none;
            border-radius: 50px;
            font-family: var(--font-body);
            font-weight: 600;
            font-size: 0.85rem;
            transition: all 0.3s ease;
            border: none;
        }

        .page-header .btn-action:hover {
            background: var(--teal-deep);
            gap: 12px;
            text-decoration: none;
            color: #ffffff;
        }

        .page-header .btn-action-outline {
            background: transparent;
            color: var(--teal-mid);
            border: 1.5px solid var(--teal-mid);
        }

        .page-header .btn-action-outline:hover {
            background: var(--teal-mid);
            color: #ffffff;
        }

        .page-header .btn-action-warning {
            background: #fff3cd;
            color: #856404;
            border: 1px solid #ffc107;
        }

        .page-header .btn-action-warning:hover {
            background: #ffc107;
            color: #212529;
        }

        .page-header .badge-seller-status {
            display: inline-flex;
            align-items: center;
            gap: 8px;
            padding: 0.5rem 1.2rem;
            background: #d4edda;
            color: #155724;
            border-radius: 50px;
            font-weight: 600;
            font-size: 0.8rem;
            border: 1px solid #c3e6cb;
        }

        /* ============================================================
           MAP LINK
           ============================================================ */
        .map-link-wrapper {
            text-align: center;
            margin-bottom: 2rem;
        }

        .map-link-wrapper .btn-map {
            display: inline-flex;
            align-items: center;
            gap: 8px;
            font-family: var(--font-body);
            font-weight: 600;
            font-size: 0.85rem;
            color: var(--teal-mid);
            text-decoration: none;
            transition: all 0.3s ease;
            border-bottom: 2px solid transparent;
            padding-bottom: 4px;
        }

        .map-link-wrapper .btn-map:hover {
            border-bottom-color: var(--teal-mid);
            gap: 12px;
        }

        /* ============================================================
           STATISTICS CARDS
           ============================================================ */
        .stats-grid {
            display: grid;
            grid-template-columns: repeat(4, 1fr);
            gap: 1.2rem;
            margin-bottom: 2.5rem;
            max-width: 1000px;
            margin-left: auto;
            margin-right: auto;
        }

        .stats-card {
            background: var(--white);
            padding: 1.2rem 1.5rem;
            border-radius: var(--radius-md);
            border: 1px solid #e5e5e5;
            text-align: center;
            transition: all 0.3s ease;
        }

        .stats-card:hover {
            transform: translateY(-3px);
            box-shadow: var(--shadow-soft);
            border-color: var(--teal-mid);
        }

        .stats-card .stats-number {
            font-family: var(--font-display);
            font-size: 1.8rem;
            font-weight: 700;
            line-height: 1.2;
            display: block;
        }

        .stats-card .stats-label {
            font-family: var(--font-body);
            font-size: 0.75rem;
            color: #5B6C67;
            font-weight: 500;
            margin-top: 0.2rem;
        }

        .stats-card.card-approved .stats-number { color: #28a745; }
        .stats-card.card-pending .stats-number { color: #ffc107; }
        .stats-card.card-rejected .stats-number { color: #dc3545; }
        .stats-card.card-premium .stats-number { color: #9C7A2E; }

        /* ============================================================
           TOTAL INFO
           ============================================================ */
        .total-info {
            text-align: center;
            font-family: var(--font-body);
            font-size: 0.85rem;
            color: #5B6C67;
            margin-bottom: 1.5rem;
        }

        .total-info strong {
            color: var(--ink);
        }

        .total-info .admin-badge {
            display: inline-block;
            background: #d1ecf1;
            padding: 0.1rem 0.8rem;
            border-radius: 20px;
            font-size: 0.7rem;
            margin-left: 0.5rem;
            color: #0c5460;
        }

        /* ============================================================
           SECTION TITLE
           ============================================================ */
        .section-title {
            display: flex;
            align-items: center;
            gap: 1rem;
            margin-bottom: 1.5rem;
            padding: 0 4px;
        }

        .section-title h3 {
            font-family: var(--font-display);
            font-size: 1.4rem;
            font-weight: 600;
            color: var(--ink);
            margin: 0;
            white-space: nowrap;
        }

        .section-title .line {
            flex: 1;
            height: 2px;
            background: linear-gradient(90deg, var(--line-soft), transparent);
            border-radius: 2px;
        }

        /* ============================================================
           CARD GRID
           ============================================================ */
        .card-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(280px, 1fr));
            gap: 1.5rem;
            margin-bottom: 2rem;
        }

        .card-item {
            background: var(--white);
            border-radius: var(--radius-lg);
            border: 1px solid #e5e5e5;
            overflow: hidden;
            transition: all 0.4s cubic-bezier(0.22, 1, 0.36, 1);
            display: flex;
            flex-direction: column;
            box-shadow: 0 4px 20px rgba(0,0,0,0.04);
        }

        .card-item:hover {
            transform: translateY(-8px);
            box-shadow: var(--shadow-soft);
            border-color: var(--teal-mid);
        }

        .card-item.card-premium {
            border-color: #9C7A2E;
            box-shadow: 0 4px 20px rgba(156,122,46,0.08);
        }

        .card-item.card-premium:hover {
            border-color: #9C7A2E;
            box-shadow: 0 20px 50px rgba(156,122,46,0.12);
        }

        .card-item .card-image-wrapper {
            position: relative;
            width: 100%;
            aspect-ratio: 16 / 10;
            background: #f0f0f0;
            overflow: hidden;
            display: flex;
            align-items: center;
            justify-content: center;
        }

        .card-item .card-image-wrapper img {
            width: 100%;
            height: 100%;
            object-fit: cover;
            transition: transform 0.6s ease;
        }

        .card-item:hover .card-image-wrapper img {
            transform: scale(1.05);
        }

        .card-item .card-image-wrapper .no-image-placeholder {
            display: flex;
            flex-direction: column;
            align-items: center;
            justify-content: center;
            color: #b5b5b5;
            font-size: 0.85rem;
            gap: 0.5rem;
            font-family: var(--font-body);
        }

        .card-item .card-image-wrapper .no-image-placeholder i {
            font-size: 2.5rem;
            opacity: 0.5;
        }

        /* Badge di atas gambar */
        .card-item .card-image-wrapper .card-badge {
            position: absolute;
            top: 12px;
            left: 12px;
            font-family: var(--font-body);
            font-weight: 700;
            font-size: 0.6rem;
            letter-spacing: 0.07em;
            text-transform: uppercase;
            padding: 4px 12px;
            border-radius: 999px;
            color: var(--white);
            background: var(--teal-deep);
            display: flex;
            align-items: center;
            gap: 4px;
            backdrop-filter: blur(4px);
            z-index: 2;
        }

        .card-item .card-image-wrapper .card-badge.premium-badge {
            background: #9C7A2E;
        }

        .card-item .card-body {
            padding: 1rem 1.2rem 1.2rem;
            flex: 1;
            display: flex;
            flex-direction: column;
        }

        .card-item .card-body .card-title {
            font-family: var(--font-display);
            font-size: 1.05rem;
            font-weight: 600;
            color: var(--ink);
            margin: 0 0 0.3rem 0;
            line-height: 1.3;
            display: -webkit-box;
            -webkit-line-clamp: 2;
            -webkit-box-orient: vertical;
            overflow: hidden;
        }

        .card-item .card-body .price {
            font-family: var(--font-display);
            font-size: 1.1rem;
            font-weight: 700;
            color: var(--teal-mid);
            margin-bottom: 0.4rem;
        }

        .card-item .card-body .meta-row {
            display: flex;
            flex-wrap: wrap;
            gap: 0.4rem;
            margin-bottom: 0.5rem;
        }

        .card-item .card-body .badge-kondisi {
            display: inline-block;
            font-family: var(--font-body);
            font-size: 0.68rem;
            font-weight: 500;
            color: #5B6C67;
            padding: 0.16rem 0.55rem;
            border: 1px solid #e5e5e5;
            border-radius: 100px;
        }

        .card-item .card-body .badge-kondisi i {
            margin-right: 0.2rem;
        }

        .card-item .card-body .status-badge {
            display: inline-block;
            font-family: var(--font-body);
            font-size: 0.6rem;
            font-weight: 700;
            padding: 0.15rem 0.6rem;
            border-radius: 20px;
            text-transform: uppercase;
            letter-spacing: 0.3px;
        }

        .card-item .card-body .status-badge.approved {
            background: #d4edda;
            color: #155724;
        }

        .card-item .card-body .status-badge.pending {
            background: #fff3cd;
            color: #856404;
        }

        .card-item .card-body .status-badge.rejected {
            background: #f8d7da;
            color: #721c24;
        }

        .card-item .card-body .lokasi-detail {
            font-family: var(--font-body);
            font-size: 0.78rem;
            color: #6B7A75;
            margin-bottom: 0.6rem;
            line-height: 1.5;
            display: -webkit-box;
            -webkit-line-clamp: 2;
            -webkit-box-orient: vertical;
            overflow: hidden;
        }

        .card-item .card-body .lokasi-detail i {
            margin-right: 0.3rem;
            color: var(--teal-mid);
        }

        .card-item .card-body .card-footer {
            margin-top: auto;
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding-top: 0.7rem;
            border-top: 1px solid var(--line-soft);
            flex-wrap: wrap;
            gap: 0.4rem;
        }

        .card-item .card-body .card-footer .user-info {
            font-family: var(--font-body);
            font-size: 0.78rem;
            font-weight: 600;
            color: #5B6C67;
        }

        .card-item .card-body .card-footer .user-info i {
            margin-right: 0.3rem;
            color: var(--teal-mid);
        }

        .card-item .card-body .card-footer .right-actions {
            display: flex;
            align-items: center;
            gap: 0.5rem;
        }

        .card-item .card-body .btn-detail {
            display: inline-flex;
            align-items: center;
            gap: 6px;
            font-family: var(--font-body);
            font-weight: 700;
            font-size: 0.78rem;
            color: var(--teal-mid);
            transition: all 0.3s ease;
        }

        .card-item .card-body .btn-detail:hover {
            gap: 12px;
            color: var(--teal-deep);
        }

        .card-item .card-body .btn-verify {
            color: #28a745;
        }

        .card-item .card-body .btn-verify:hover {
            color: #1e7e34;
        }

        /* ============================================================
           EMPTY STATE
           ============================================================ */
        .empty-state-wrapper {
            display: flex;
            justify-content: center;
            align-items: center;
            min-height: 50vh;
            padding: 40px 20px;
        }

        .empty-state {
            text-align: center;
            padding: 4rem 2.5rem;
            background: var(--white);
            border-radius: var(--radius-lg);
            border: 1px solid #e5e5e5;
            max-width: 500px;
            width: 100%;
        }

        .empty-state .empty-icon {
            font-size: 3rem;
            margin-bottom: 1.25rem;
            display: block;
            opacity: 0.5;
        }

        .empty-state h3 {
            font-family: var(--font-display);
            font-size: 1.5rem;
            font-weight: 600;
            color: var(--ink);
            margin-bottom: 0.6rem;
        }

        .empty-state p {
            font-family: var(--font-body);
            color: #5B6C67;
            font-size: 0.95rem;
            max-width: 400px;
            margin: 0 auto 1.6rem;
            line-height: 1.6;
        }

        .empty-state .btn-back {
            display: inline-flex;
            align-items: center;
            gap: 8px;
            padding: 0.7rem 1.8rem;
            background: var(--teal-mid);
            color: #ffffff;
            text-decoration: none;
            border-radius: 50px;
            font-family: var(--font-body);
            font-weight: 600;
            font-size: 0.9rem;
            transition: all 0.3s ease;
            border: none;
        }

        .empty-state .btn-back:hover {
            background: var(--teal-deep);
            gap: 14px;
        }

        .empty-state .btn-back-outline {
            background: transparent;
            color: var(--teal-mid);
            border: 1.5px solid var(--teal-mid);
        }

        .empty-state .btn-back-outline:hover {
            background: var(--teal-mid);
            color: #ffffff;
        }

        .empty-state .text-pending {
            font-family: var(--font-body);
            color: #856404;
            font-weight: 600;
        }

        /* ============================================================
           VIEW ALL
           ============================================================ */
        .view-all-marketplace {
            text-align: center;
            margin-top: 1.5rem;
        }

        .view-all-marketplace .view-all-link {
            display: inline-flex;
            align-items: center;
            gap: 8px;
            padding: 12px 32px;
            border: 1.5px solid var(--teal-mid);
            border-radius: 50px;
            color: var(--teal-mid);
            text-decoration: none;
            font-family: var(--font-body);
            font-weight: 700;
            font-size: 0.85rem;
            letter-spacing: 0.5px;
            transition: all 0.3s ease;
            background: transparent;
        }

        .view-all-marketplace .view-all-link:hover {
            background: var(--teal-mid);
            color: #ffffff;
            gap: 14px;
            text-decoration: none;
        }

        /* ============================================================
           RESPONSIVE
           ============================================================ */
        @media (max-width: 991.98px) {
            .stats-grid {
                grid-template-columns: repeat(2, 1fr);
            }
            .card-grid {
                grid-template-columns: repeat(2, 1fr);
            }
        }

        @media (max-width: 767.98px) {
            .marketplace-container {
                padding: 1.5rem 1rem 3rem;
            }
            .page-header h1 {
                font-size: 1.8rem;
            }
            .stats-grid {
                grid-template-columns: repeat(2, 1fr);
                gap: 0.8rem;
            }
            .stats-card {
                padding: 1rem 1rem;
            }
            .stats-card .stats-number {
                font-size: 1.5rem;
            }
            .card-grid {
                grid-template-columns: repeat(2, 1fr);
                gap: 1rem;
            }
            .page-header .header-actions {
                flex-direction: column;
                align-items: center;
            }
            .page-header .btn-action {
                width: 100%;
                justify-content: center;
            }
        }

        @media (max-width: 575.98px) {
            .stats-grid {
                grid-template-columns: 1fr 1fr;
                gap: 0.6rem;
            }
            .stats-card {
                padding: 0.8rem 1rem;
            }
            .stats-card .stats-number {
                font-size: 1.3rem;
            }
            .card-grid {
                grid-template-columns: 1fr;
                gap: 1rem;
            }
            .page-header h1 {
                font-size: 1.5rem;
            }
            .section-title h3 {
                font-size: 1.15rem;
            }
            .empty-state {
                padding: 2.5rem 1.5rem;
            }
        }
    </style>
</head>
<body>

<div class="marketplace-container">

    <!-- ========================================== -->
    <!-- PAGE HEADER (style index.php) -->
    <!-- ========================================== -->
    <div class="page-header">
        <span class="marketplace-label"><i class="fas fa-shopping-bag"></i> Marketplace</span>
        <h1>Marketplace <span>Batam</span></h1>
        <p class="subtitle">Temukan berbagai produk dan jasa dari UMKM Batam</p>
        <div class="header-line"></div>
        
        <div class="header-actions">
            <?php if(isset($_SESSION['id'])): ?>
                <?php if($is_seller): ?>
                    <a href="tambah.php" class="btn-action">
                        <i class="fas fa-plus-circle"></i>
                        Pasang Iklan
                    </a>
                    <span class="badge-seller-status">
                        <i class="fas fa-store"></i> Seller
                    </span>
                <?php elseif($is_pending): ?>
                    <span class="btn-action btn-action-warning">
                        <i class="fas fa-clock"></i>
                        Menunggu Verifikasi Seller
                    </span>
                <?php else: ?>
                    <a href="daftar_seller.php" class="btn-action btn-action-outline">
                        <i class="fas fa-user-plus"></i>
                        Daftar sebagai Seller
                    </a>
                <?php endif; ?>
            <?php else: ?>
                <a href="../loginn.php" class="btn-action">
                    <i class="fas fa-sign-in-alt"></i>
                    Login untuk Pasang Iklan
                </a>
            <?php endif; ?>
        </div>
    </div>

    <!-- ========================================== -->
    <!-- MAP LINK -->
    <!-- ========================================== -->
    <div class="map-link-wrapper">
        <a href="map.php" class="btn-map">
            🗺️ Lihat Peta Marketplace <i class="fas fa-arrow-right"></i>
        </a>
    </div>

    <?php if($total_data > 0): ?>
    
    <!-- ========================================== -->
    <!-- STATISTICS -->
    <!-- ========================================== -->
    <div class="stats-grid">
        <div class="stats-card card-approved">
            <span class="stats-number"><?php echo $total_approved; ?></span>
            <span class="stats-label">✅ Disetujui</span>
        </div>
        <div class="stats-card card-pending">
            <span class="stats-number"><?php echo $total_pending; ?></span>
            <span class="stats-label">⏳ Menunggu</span>
        </div>
        <div class="stats-card card-rejected">
            <span class="stats-number"><?php echo $total_rejected; ?></span>
            <span class="stats-label">❌ Ditolak</span>
        </div>
        <div class="stats-card card-premium">
            <span class="stats-number"><?php echo $total_premium; ?></span>
            <span class="stats-label">⭐ Premium</span>
        </div>
    </div>

    <!-- ========================================== -->
    <!-- TOTAL INFO -->
    <!-- ========================================== -->
    <div class="total-info">
        Menampilkan <strong><?php echo $total_data; ?></strong> iklan
        <?php if($is_admin): ?>
            <span class="admin-badge">
                <i class="fas fa-eye"></i> Mode Admin - Semua data
            </span>
        <?php endif; ?>
    </div>

    <!-- ========================================== -->
    <!-- SECTION TITLE -->
    <!-- ========================================== -->
    <div class="section-title">
        <h3>Iklan Terbaru</h3>
        <div class="line"></div>
    </div>

    <div class="card-grid">
        <?php
        while($data = mysqli_fetch_array($query))
        {
            // Tentukan class card berdasarkan status premium
            $card_class = ($data['is_premium'] == 1) ? 'card-item card-premium' : 'card-item';

            // Kolom 'gambar' bisa berisi beberapa file dipisah koma
            $gambar_list = !empty($data['gambar']) ? explode(",", $data['gambar']) : [];
            $gambar_utama = trim($gambar_list[0] ?? '');
            $image_path = "../uploads/marketplace/" . $gambar_utama;
            $image_exists = !empty($gambar_utama) && file_exists($image_path);
            
            // Format harga
            $harga_formatted = number_format($data['harga'], 0, ',', '.');
            
            // Nama user (fallback jika NULL)
            $nama_user = !empty($data['nama_lengkap']) ? $data['nama_lengkap'] : 'Anonim';
            
            // Status badge class
            $status_class = 'default';
            if ($data['status'] == 'approved') $status_class = 'approved';
            elseif ($data['status'] == 'pending') $status_class = 'pending';
            elseif ($data['status'] == 'rejected') $status_class = 'rejected';
            
            // Status icon
            $status_icon = '';
            if ($data['status'] == 'approved') $status_icon = '✅';
            elseif ($data['status'] == 'pending') $status_icon = '⏳';
            elseif ($data['status'] == 'rejected') $status_icon = '❌';
        ?>
        <div class="<?php echo $card_class; ?>">
            <div class="card-image-wrapper">
                <?php if ($image_exists): ?>
                    <img 
                        src="../uploads/marketplace/<?php echo htmlspecialchars($gambar_utama); ?>" 
                        alt="<?php echo htmlspecialchars($data['judul']); ?>"
                        loading="lazy"
                        onerror="this.style.display='none';this.parentElement.innerHTML='<div class=\'no-image-placeholder\'><i class=\'fas fa-image\'></i><span>Gambar tidak tersedia</span></div>';">
                <?php else: ?>
                    <div class="no-image-placeholder">
                        <i class="fas fa-image"></i>
                        <span>Tidak ada gambar</span>
                    </div>
                <?php endif; ?>
                <?php if($data['is_premium'] == 1): ?>
                    <span class="card-badge premium-badge">
                        <i class="fas fa-star"></i> Premium
                    </span>
                <?php else: ?>
                    <span class="card-badge">
                        <i class="fas fa-tag"></i> Produk
                    </span>
                <?php endif; ?>
            </div>
            <div class="card-body">
                <h5 class="card-title"><?php echo htmlspecialchars($data['judul']); ?></h5>
                <div class="price">Rp <?php echo $harga_formatted; ?></div>

                <!-- Info kondisi produk -->
                <div class="meta-row">
                    <?php if(!empty($data['kondisi'])): ?>
                        <span class="badge-kondisi">
                            <i class="fas fa-<?php echo $data['kondisi'] == 'baru' ? 'box' : 'recycle'; ?>"></i>
                            <?php echo htmlspecialchars($data['kondisi']); ?>
                        </span>
                    <?php endif; ?>
                    <?php if(!empty($data['kota'])): ?>
                        <span class="badge-kondisi">
                            <i class="fas fa-map-marker-alt"></i> <?php echo htmlspecialchars($data['kota']); ?>
                        </span>
                    <?php endif; ?>
                    <span class="status-badge <?php echo $status_class; ?>">
                        <?php echo $status_icon; ?> <?php echo ucfirst($data['status']); ?>
                    </span>
                </div>

                <!-- Info lokasi detail -->
                <?php if(!empty($data['lokasi'])): ?>
                <div class="lokasi-detail">
                    <i class="fas fa-location-dot"></i>
                    <?php echo htmlspecialchars($data['lokasi']); ?>
                </div>
                <?php endif; ?>

                <div class="card-footer">
                    <span class="user-info">
                        <i class="fas fa-user"></i>
                        <?php echo htmlspecialchars($nama_user); ?>
                    </span>
                    <div class="right-actions">
                        <?php if($is_admin && $data['status'] == 'pending'): ?>
                            <a href="verifikasi.php?id=<?php echo $data['id']; ?>" class="btn-detail btn-verify" title="Verifikasi">
                                <i class="fas fa-check-circle"></i>
                            </a>
                        <?php endif; ?>
                        <a href="detail.php?id=<?php echo $data['id']; ?>" class="btn-detail">
                            Detail <i class="fas fa-arrow-right"></i>
                        </a>
                    </div>
                </div>
            </div>
        </div>
        <?php
        }
        ?>
    </div>

    <!-- Tombol Lihat Semua -->
    <div class="view-all-marketplace">
        <a href="../marketplace/index.php" class="view-all-link">
            Lihat Semua Produk <i class="fas fa-arrow-right"></i>
        </a>
    </div>
    
    <?php else: ?>
    
    <!-- ========================================== -->
    <!-- EMPTY STATE -->
    <!-- ========================================== -->
    <div class="empty-state-wrapper">
        <div class="empty-state">
            <span class="empty-icon">🛒</span>
            <h3>Belum ada iklan</h3>
            <p>Belum ada iklan yang tersedia saat ini. Pasang iklan Anda sekarang!</p>
            <?php if(isset($_SESSION['id'])): ?>
                <?php if($is_seller): ?>
                    <a href="tambah.php" class="btn-back">
                        <i class="fas fa-plus-circle"></i>
                        Pasang Iklan
                    </a>
                <?php elseif($is_pending): ?>
                    <span class="text-pending">
                        <i class="fas fa-clock"></i> Pendaftaran seller Anda sedang diverifikasi
                    </span>
                <?php else: ?>
                    <a href="daftar_seller.php" class="btn-back btn-back-outline">
                        <i class="fas fa-user-plus"></i>
                        Daftar sebagai Seller
                    </a>
                <?php endif; ?>
            <?php else: ?>
                <a href="../loginn.php" class="btn-back">
                    <i class="fas fa-sign-in-alt"></i>
                    Login untuk Pasang Iklan
                </a>
            <?php endif; ?>
        </div>
    </div>
    
    <?php endif; ?>

</div>

<?php
include "../includes/footer.php";
?>