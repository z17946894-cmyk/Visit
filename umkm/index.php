<?php
include "../config/koneksi.php";
include "../includes/header.php";

// ============================================================
// CEK SESSION USER
// ============================================================
$is_admin = false;
if (isset($_SESSION['id'])) {
    $user_id = $_SESSION['id'];
    $check_user = mysqli_query($conn, "SELECT role FROM users WHERE id='$user_id'");
    $user_data = mysqli_fetch_assoc($check_user);
    if ($user_data && $user_data['role'] == 'admin') {
        $is_admin = true;
    }
}

// ============================================================
// AMBIL BRAND UMKM
// ============================================================
$brand_query = "SELECT * FROM umkm_brands ORDER BY nama_brand ASC";
$brand_data = mysqli_query($conn, $brand_query);

// ============================================================
// AMBIL PRODUK UMKM
// ============================================================
$product_query = "SELECT 
    p.*,
    b.nama_brand,
    b.logo as brand_logo
FROM umkm_products p
LEFT JOIN umkm_brands b ON p.brand_id = b.id
WHERE p.status = 'aktif'
ORDER BY p.id DESC
LIMIT 20";

$product_data = mysqli_query($conn, $product_query);

// ============================================================
// HITUNG STATISTIK
// ============================================================
$stat_total = mysqli_num_rows(mysqli_query($conn, "SELECT id FROM umkm_products WHERE status = 'aktif'"));
$stat_featured = mysqli_num_rows(mysqli_query($conn, "SELECT id FROM umkm_products WHERE status = 'aktif' AND featured = 1"));
$stat_brands = mysqli_num_rows(mysqli_query($conn, "SELECT id FROM umkm_brands"));
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>UMKM Center Batam</title>
    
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
           UMKM CONTAINER
           ============================================================ */
        .umkm-container {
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

        .page-header .umkm-label {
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

        .page-header .btn-tambah {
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
            margin-top: 1rem;
            border: none;
        }

        .page-header .btn-tambah:hover {
            background: var(--teal-deep);
            gap: 12px;
            text-decoration: none;
            color: #ffffff;
        }

        /* ============================================================
           STATISTICS CARDS
           ============================================================ */
        .stats-grid {
            display: grid;
            grid-template-columns: repeat(3, 1fr);
            gap: 1.2rem;
            margin-bottom: 2.5rem;
            max-width: 900px;
            margin-left: auto;
            margin-right: auto;
        }

        .stats-card {
            background: var(--white);
            padding: 1.5rem 1.8rem;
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
            font-size: 2.2rem;
            font-weight: 700;
            line-height: 1.2;
            display: block;
        }

        .stats-card .stats-label {
            font-family: var(--font-body);
            font-size: 0.8rem;
            color: #5B6C67;
            font-weight: 500;
            margin-top: 0.2rem;
        }

        .stats-card.card-total .stats-number { color: var(--ink); }
        .stats-card.card-featured .stats-number { color: #C1632F; }
        .stats-card.card-brands .stats-number { color: var(--teal-mid); }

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
           BRAND CARDS
           ============================================================ */
        .brand-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(200px, 1fr));
            gap: 1.5rem;
            margin-bottom: 2.5rem;
        }

        .brand-item {
            background: var(--white);
            border-radius: var(--radius-lg);
            border: 1px solid #e5e5e5;
            padding: 1.5rem 1rem;
            text-align: center;
            transition: all 0.4s cubic-bezier(0.22, 1, 0.36, 1);
            cursor: default;
            box-shadow: 0 4px 20px rgba(0,0,0,0.04);
        }

        .brand-item:hover {
            transform: translateY(-6px);
            border-color: var(--teal-mid);
            box-shadow: var(--shadow-soft);
        }

        .brand-item .brand-logo-wrapper {
            width: 80px;
            height: 80px;
            margin: 0 auto 1rem;
            border-radius: 50%;
            overflow: hidden;
            background: #f0f0f0;
            display: flex;
            align-items: center;
            justify-content: center;
            border: 2px solid #e5e5e5;
            transition: all 0.3s ease;
        }

        .brand-item:hover .brand-logo-wrapper {
            border-color: var(--teal-mid);
        }

        .brand-item .brand-logo-wrapper img {
            width: 100%;
            height: 100%;
            object-fit: cover;
        }

        .brand-item .brand-logo-wrapper .no-logo {
            font-size: 2.5rem;
            color: #b5b5b5;
        }

        .brand-item .brand-name {
            font-family: var(--font-display);
            font-size: 1rem;
            font-weight: 600;
            color: var(--ink);
            margin: 0 0 0.25rem 0;
        }

        .brand-item .brand-desc {
            font-family: var(--font-body);
            font-size: 0.78rem;
            color: #6B7A75;
            margin: 0;
            display: -webkit-box;
            -webkit-line-clamp: 2;
            -webkit-box-orient: vertical;
            overflow: hidden;
            line-height: 1.5;
        }

        /* ============================================================
           PRODUCT GRID CARDS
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
            margin: 0 0 0.4rem 0;
            line-height: 1.3;
            display: -webkit-box;
            -webkit-line-clamp: 2;
            -webkit-box-orient: vertical;
            overflow: hidden;
        }

        .card-item .card-body .card-meta {
            display: flex;
            flex-wrap: wrap;
            gap: 0.4rem;
            margin-bottom: 0.5rem;
        }

        .card-item .card-body .badge {
            display: inline-flex;
            align-items: center;
            gap: 0.3rem;
            font-family: var(--font-body);
            font-size: 0.68rem;
            font-weight: 600;
            color: #5B6C67;
            background: transparent;
            padding: 0.16rem 0.6rem;
            border: 1px solid #e5e5e5;
            border-radius: 100px;
        }

        .card-item .card-body .badge.badge-price {
            border: none;
            padding: 0.18rem 0.65rem;
            border-radius: 100px;
            font-weight: 600;
            font-size: 0.66rem;
            background: #d4edda !important;
            color: #1F5E52 !important;
        }

        .card-item .card-body .badge.badge-featured {
            border: none;
            padding: 0.18rem 0.65rem;
            border-radius: 100px;
            font-weight: 600;
            font-size: 0.66rem;
            background: #fff3cd !important;
            color: #856404 !important;
        }

        .card-item .card-body .badge.badge-brand {
            border: none;
            padding: 0.18rem 0.65rem;
            border-radius: 100px;
            font-weight: 600;
            font-size: 0.66rem;
            background: rgba(23,104,95,0.08) !important;
            color: var(--teal-mid) !important;
        }

        .card-item .card-body .card-desc {
            font-family: var(--font-body);
            font-size: 0.82rem;
            color: #6B7A75;
            line-height: 1.55;
            margin: 0 0 0.6rem 0;
            display: -webkit-box;
            -webkit-line-clamp: 2;
            -webkit-box-orient: vertical;
            overflow: hidden;
            flex: 1;
        }

        .card-item .card-body .card-footer {
            margin-top: auto;
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding-top: 0.7rem;
            border-top: 1px solid var(--line-soft);
        }

        .card-item .card-body .card-footer .item-info {
            font-family: var(--font-body);
            font-size: 0.78rem;
            font-weight: 600;
            color: #5B6C67;
        }

        .card-item .card-body .card-footer .item-info i {
            margin-right: 0.3rem;
            color: var(--teal-mid);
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

        /* ============================================================
           EMPTY STATE
           ============================================================ */
        .empty-state {
            text-align: center;
            padding: 4rem 2.5rem;
            background: var(--white);
            border-radius: var(--radius-lg);
            border: 1px solid #e5e5e5;
            max-width: 500px;
            margin: 2rem auto;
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

        /* ============================================================
           VIEW ALL
           ============================================================ */
        .view-all-umkm {
            text-align: center;
            margin-top: 1.5rem;
        }

        .view-all-umkm .view-all-link {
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

        .view-all-umkm .view-all-link:hover {
            background: var(--teal-mid);
            color: #ffffff;
            gap: 14px;
            text-decoration: none;
        }

        /* ============================================================
           RESPONSIVE
           ============================================================ */
        @media (max-width: 991.98px) {
            .card-grid {
                grid-template-columns: repeat(2, 1fr);
            }
            .stats-grid {
                grid-template-columns: repeat(3, 1fr);
            }
            .brand-grid {
                grid-template-columns: repeat(auto-fill, minmax(160px, 1fr));
            }
        }

        @media (max-width: 767.98px) {
            .umkm-container {
                padding: 1.5rem 1rem 3rem;
            }
            .page-header h1 {
                font-size: 1.8rem;
            }
            .stats-grid {
                grid-template-columns: repeat(3, 1fr);
                gap: 0.8rem;
            }
            .stats-card {
                padding: 1rem 1rem;
            }
            .stats-card .stats-number {
                font-size: 1.6rem;
            }
            .card-grid {
                grid-template-columns: repeat(2, 1fr);
                gap: 1rem;
            }
            .brand-grid {
                grid-template-columns: repeat(2, 1fr);
                gap: 0.8rem;
            }
        }

        @media (max-width: 575.98px) {
            .stats-grid {
                grid-template-columns: 1fr;
                gap: 0.6rem;
            }
            .stats-card {
                display: flex;
                justify-content: space-between;
                align-items: center;
                padding: 0.8rem 1.2rem;
            }
            .stats-card .stats-number {
                font-size: 1.4rem;
            }
            .stats-card .stats-label {
                margin-top: 0;
            }
            .card-grid {
                grid-template-columns: 1fr;
                gap: 1rem;
            }
            .brand-grid {
                grid-template-columns: 1fr;
                gap: 0.8rem;
                max-width: 300px;
                margin-left: auto;
                margin-right: auto;
            }
            .page-header h1 {
                font-size: 1.5rem;
            }
            .section-title h3 {
                font-size: 1.15rem;
            }
            .empty-state {
                padding: 2.5rem 1.5rem;
                margin: 1rem auto;
            }
        }
    </style>
</head>
<body>

<div class="umkm-container">

    <!-- ========================================== -->
    <!-- PAGE HEADER (style index.php) -->
    <!-- ========================================== -->
    <div class="page-header">
        <span class="umkm-label"><i class="fas fa-store"></i> UMKM Center</span>
        <h1>UMKM <span>Batam</span></h1>
        <p class="subtitle">Temukan berbagai produk UMKM unggulan dari Kota Batam</p>
        <div class="header-line"></div>
        
        <?php if ($is_admin): ?>
            <a href="tambah_produk.php" class="btn-tambah">
                <i class="fas fa-plus-circle"></i>
                Tambah Produk
            </a>
        <?php endif; ?>
    </div>

    <!-- ========================================== -->
    <!-- STATISTICS -->
    <!-- ========================================== -->
    <!-- <div class="stats-grid">
        <div class="stats-card card-total">
            <span class="stats-number"><?php echo number_format($stat_total); ?></span>
            <span class="stats-label">Total Produk</span>
        </div>
        <div class="stats-card card-featured">
            <span class="stats-number"><?php echo number_format($stat_featured); ?></span>
            <span class="stats-label">⭐ Produk Unggulan</span>
        </div>
        <div class="stats-card card-brands">
            <span class="stats-number"><?php echo number_format($stat_brands); ?></span>
            <span class="stats-label">Total Brand</span>
        </div>
    </div> -->

    <!-- ========================================== -->
    <!-- DAFTAR BRAND UMKM -->
    <!-- ========================================== -->
    <?php if (mysqli_num_rows($brand_data) > 0): ?>
    <div class="section-title">
        <h3>Brand UMKM</h3>
        <div class="line"></div>
    </div>

    <div class="brand-grid">
        <?php while($brand = mysqli_fetch_assoc($brand_data)):
            $logo_path = "../uploads/brands/" . $brand['logo'];
            $logo_exists = !empty($brand['logo']) && file_exists($logo_path);
        ?>
        <div class="brand-item">
            <div class="brand-logo-wrapper">
                <?php if ($logo_exists): ?>
                    <img 
                        src="../uploads/brands/<?php echo htmlspecialchars($brand['logo']); ?>" 
                        alt="<?php echo htmlspecialchars($brand['nama_brand']); ?>"
                        loading="lazy"
                        onerror="this.style.display='none';this.parentElement.innerHTML='<i class=\'fas fa-store no-logo\'></i>';">
                <?php else: ?>
                    <i class="fas fa-store no-logo"></i>
                <?php endif; ?>
            </div>
            <h4 class="brand-name"><?php echo htmlspecialchars($brand['nama_brand']); ?></h4>
            <?php if(!empty($brand['deskripsi'])): ?>
            <p class="brand-desc"><?php echo htmlspecialchars(substr(strip_tags($brand['deskripsi']), 0, 60)) . (strlen(strip_tags($brand['deskripsi'])) > 60 ? '...' : ''); ?></p>
            <?php endif; ?>
        </div>
        <?php endwhile; ?>
    </div>
    <?php else: ?>
    
    <!-- ========================================== -->
    <!-- EMPTY STATE BRAND -->
    <!-- ========================================== -->
    <div class="empty-state">
        <span class="empty-icon">🏷️</span>
        <h3>Belum Ada Brand UMKM</h3>
        <p>Belum ada brand UMKM yang terdaftar saat ini.</p>
    </div>
    <?php endif; ?>

    <!-- ========================================== -->
    <!-- DAFTAR PRODUK UMKM -->
    <!-- ========================================== -->
    <?php if (mysqli_num_rows($product_data) > 0): ?>
    <div class="section-title">
        <h3>Produk UMKM</h3>
        <div class="line"></div>
    </div>

    <div class="card-grid">
        <?php while($product = mysqli_fetch_assoc($product_data)):

            $gambar_list = !empty($product['gambar']) ? explode(",", $product['gambar']) : [];
            $gambar_utama = !empty($gambar_list[0]) ? trim($gambar_list[0]) : '';
            $image_path = "../uploads/products/" . $gambar_utama;
            $image_exists = !empty($gambar_utama) && file_exists($image_path);

            $harga = !empty($product['harga']) ? 'Rp ' . number_format($product['harga'], 0, ',', '.') : 'Gratis';
            $nama_brand = !empty($product['nama_brand']) ? $product['nama_brand'] : 'UMKM';
        ?>
        <div class="card-item">
            <div class="card-image-wrapper">
                <?php if ($image_exists): ?>
                    <img
                        src="../uploads/products/<?php echo htmlspecialchars($gambar_utama); ?>"
                        alt="<?php echo htmlspecialchars($product['nama_produk']); ?>"
                        loading="lazy"
                        onerror="this.style.display='none';this.parentElement.innerHTML='<div class=\'no-image-placeholder\'><i class=\'fas fa-box\'></i><span>Gambar tidak tersedia</span></div>';">
                <?php else: ?>
                    <div class="no-image-placeholder">
                        <i class="fas fa-box"></i>
                        <span>Tidak ada gambar</span>
                    </div>
                <?php endif; ?>
                <span class="card-badge">
                    <i class="fas fa-tag"></i> Produk
                </span>
            </div>
            <div class="card-body">
                <h5 class="card-title"><?php echo htmlspecialchars($product['nama_produk']); ?></h5>
                <div class="card-meta">
                    <span class="badge badge-price"><?php echo $harga; ?></span>
                    <?php if(!empty($product['featured']) && $product['featured'] == 1): ?>
                    <span class="badge badge-featured">⭐ Featured</span>
                    <?php endif; ?>
                    <span class="badge badge-brand">
                        <i class="fas fa-store"></i> <?php echo htmlspecialchars($nama_brand); ?>
                    </span>
                </div>
                <?php if(!empty($product['deskripsi'])): ?>
                <p class="card-desc">
                    <?php echo htmlspecialchars(substr(strip_tags($product['deskripsi']), 0, 100)) . (strlen(strip_tags($product['deskripsi'])) > 100 ? '...' : ''); ?>
                </p>
                <?php endif; ?>
                <div class="card-footer">
                    <span class="item-info">
                        <i class="fas fa-tag"></i>
                        <?php echo htmlspecialchars($nama_brand); ?>
                    </span>
                    <a href="product_detail.php?id=<?php echo (int)$product['id']; ?>" class="btn-detail">
                        Detail <i class="fas fa-arrow-right"></i>
                    </a>
                </div>
            </div>
        </div>
        <?php endwhile; ?>
    </div>

    <!-- Tombol Lihat Semua -->
    <div class="view-all-umkm">
        <a href="../umkm/index.php" class="view-all-link">
            Lihat Semua UMKM <i class="fas fa-arrow-right"></i>
        </a>
    </div>

    <?php else: ?>

    <!-- ========================================== -->
    <!-- EMPTY STATE PRODUK -->
    <!-- ========================================== -->
    <div class="empty-state">
        <span class="empty-icon">🛍️</span>
        <h3>Belum Ada Produk UMKM</h3>
        <p>Belum ada produk UMKM yang terdaftar saat ini.</p>
        <?php if ($is_admin): ?>
            <a href="tambah_produk.php" class="btn-back">
                <i class="fas fa-plus-circle"></i>
                Tambah Produk
            </a>
        <?php endif; ?>
    </div>
    <?php endif; ?>

</div>

<?php include "../includes/footer.php"; ?>
</body>
</html>