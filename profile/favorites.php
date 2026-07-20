<?php
session_start();

include "../config/koneksi.php";

if(!isset($_SESSION['id']))
{
    header("Location: ../loginn.php");
    exit;
}

$user_id = $_SESSION['id'];

include "../includes/header.php";

// ============================================================
// AMBIL DATA FAVORIT DARI MARKETPLACE_FAVORITES
// ============================================================
$data = mysqli_query($conn,"
    SELECT mf.*, mp.*
    FROM marketplace_favorites mf
    JOIN marketplace_posts mp ON mf.post_id = mp.id
    WHERE mf.user_id='$user_id'
    ORDER BY mf.id DESC
");

// ============================================================
// HITUNG STATISTIK
// ============================================================
$stat_total = mysqli_num_rows($data);

// Reset pointer
mysqli_data_seek($data, 0);
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Favorit Saya - Batam</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link href="https://fonts.googleapis.com/css2?family=Fraunces:opsz,wght@9..144,300..900&family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <style>
        /* ============================================================
           ROOT VARIABLES (DISAMAKAN DENGAN MARKETPLACE INDEX)
           ============================================================ */
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            --ink: #10302B;
            --teal-deep: #0E4B45;
            --teal-mid: #17685F;
            --sea-foam: #D9EEE8;
            --sand: #FBF6EC;
            --sand-dim: #F3ECDC;
            --coral: #FF6F4D;
            --coral-deep: #E2502F;
            --coral-light: #FDE7DE;
            --gold: #F2B705;
            --white: #FFFFFF;
            --line-soft: rgba(16,48,43,0.12);
            --text-soft: #5B6C67;
            --font-display: 'Fraunces', Georgia, serif;
            --font-body: 'Plus Jakarta Sans', -apple-system, sans-serif;
            --radius-lg: 26px;
            --radius-md: 18px;
            --radius-sm: 10px;
            --shadow-soft: 0 18px 40px -18px rgba(16,48,43,0.35);
            --shadow-deep: 0 28px 60px -20px rgba(16,48,43,0.55);
            --ease: cubic-bezier(.22,.9,.32,1);

            font-family: var(--font-body);
            font-weight: 400;
            background: #f8f9fa;
            color: var(--ink);
            line-height: 1.6;
        }

        a { text-decoration: none; color: inherit; }

        .favorites-container {
            max-width: 1200px;
            margin: 0 auto;
            padding: 2rem 1.5rem 4rem;
        }

        /* ============================================================
           PAGE HEADER (style marketplace index.php)
           ============================================================ */
        .page-header {
            text-align: center;
            max-width: 720px;
            margin: 0 auto 2.5rem;
            padding: 0 20px;
        }

        .page-header .fav-label {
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
            font-size: clamp(2rem, 4vw, 2.6rem);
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
            color: var(--text-soft);
            max-width: 480px;
            margin: 0 auto 22px;
        }

        .page-header .header-line {
            width: 64px;
            height: 3px;
            margin: 0 auto;
            border-radius: 3px;
            background: linear-gradient(90deg, var(--teal-mid), var(--teal-deep));
        }

        /* ============================================================
           STATISTICS CARDS (style marketplace index.php)
           ============================================================ */
        .stats-grid {
            display: grid;
            grid-template-columns: repeat(3, 1fr);
            gap: 1.2rem;
            margin-bottom: 2.5rem;
            max-width: 800px;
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

        .stats-card .stats-label {
            font-family: var(--font-body);
            font-size: 0.72rem;
            color: var(--text-soft);
            font-weight: 700;
            text-transform: uppercase;
            letter-spacing: 0.06em;
            margin-bottom: 0.4rem;
        }

        .stats-card .stats-number {
            font-family: var(--font-display);
            font-size: 1.8rem;
            font-weight: 700;
            color: var(--ink);
            line-height: 1.2;
            display: block;
        }

        .stats-card.card-total .stats-number {
            color: var(--ink);
        }

        .stats-card.card-marketplace .stats-number {
            color: var(--teal-mid);
        }

        .stats-card.card-liked .stats-number {
            color: var(--coral-deep);
        }

        /* ============================================================
           GRID CARDS (style marketplace card-item)
           ============================================================ */
        .card-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(220px, 1fr));
            gap: 1.2rem;
            margin-bottom: 2rem;
        }

        .card-item {
            background: var(--white);
            border-radius: var(--radius-md);
            border: 1px solid #e5e5e5;
            overflow: hidden;
            transition: all 0.4s cubic-bezier(0.22, 1, 0.36, 1);
            display: flex;
            flex-direction: column;
            text-decoration: none;
            color: var(--ink);
            position: relative;
            box-shadow: 0 4px 20px rgba(0,0,0,0.04);
        }

        .card-item:hover {
            border-color: var(--teal-mid);
            box-shadow: var(--shadow-soft);
            transform: translateY(-6px);
        }

        .card-item .card-image-wrapper {
            position: relative;
            width: 100%;
            aspect-ratio: 5 / 4;
            background: var(--sand-dim);
            overflow: hidden;
            display: flex;
            align-items: center;
            justify-content: center;
        }

        .card-item .card-image-wrapper img {
            width: 100%;
            height: 100%;
            object-fit: cover;
            transition: transform 0.5s ease;
        }

        .card-item:hover .card-image-wrapper img {
            transform: scale(1.05);
        }

        .card-item .card-image-wrapper .no-image-placeholder {
            display: flex;
            flex-direction: column;
            align-items: center;
            justify-content: center;
            color: var(--text-soft);
            font-size: 0.78rem;
            gap: 0.4rem;
            font-family: var(--font-body);
        }

        .card-item .card-image-wrapper .no-image-placeholder i {
            font-size: 1.8rem;
            opacity: 0.5;
        }

        .card-item .card-body {
            padding: 0.9rem 1rem 1.05rem;
            flex: 1;
            display: flex;
            flex-direction: column;
        }

        .card-item .card-body .card-title {
            font-family: var(--font-display);
            font-size: 0.98rem;
            font-weight: 600;
            color: var(--ink);
            margin: 0 0 0.5rem 0;
            line-height: 1.32;
            display: -webkit-box;
            -webkit-line-clamp: 2;
            -webkit-box-orient: vertical;
            overflow: hidden;
        }

        .card-item .card-body .card-meta {
            display: flex;
            flex-wrap: wrap;
            gap: 0.35rem;
            margin-bottom: 0.6rem;
        }

        .card-item .card-body .badge {
            display: inline-flex;
            align-items: center;
            gap: 0.3rem;
            font-family: var(--font-body);
            font-size: 0.68rem;
            font-weight: 600;
            color: var(--text-soft) !important;
            background: transparent !important;
            padding: 0.16rem 0.6rem;
            border: 1px solid var(--line-soft);
            border-radius: 999px;
        }

        .card-item .card-body .badge.badge-price {
            border: none;
            padding: 0.18rem 0.7rem;
            border-radius: 999px;
            font-weight: 700;
            font-size: 0.68rem;
            background: var(--sea-foam) !important;
            color: var(--teal-deep) !important;
        }

        .card-item .card-body .badge.badge-type {
            border: none;
            padding: 0.18rem 0.7rem;
            border-radius: 999px;
            font-weight: 700;
            font-size: 0.6rem;
            background: var(--teal-mid) !important;
            color: #ffffff !important;
        }

        .card-item .card-body .card-footer {
            margin-top: auto;
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding-top: 0.6rem;
            border-top: 1px solid var(--line-soft);
        }

        .card-item .card-body .card-footer .item-info {
            font-family: var(--font-body);
            font-size: 0.74rem;
            font-weight: 600;
            color: var(--text-soft);
        }

        .card-item .card-body .card-footer .item-info i {
            margin-right: 0.3rem;
            color: var(--teal-mid);
        }

        .card-item .card-body .btn-detail {
            display: inline-flex;
            align-items: center;
            gap: 6px;
            color: var(--teal-mid);
            text-decoration: none;
            font-family: var(--font-body);
            font-size: 0.78rem;
            font-weight: 700;
            transition: all 0.3s ease;
        }

        .card-item:hover .btn-detail {
            gap: 10px;
            color: var(--teal-deep);
        }

        /* Remove favorite button */
        .card-item .btn-remove-fav {
            position: absolute;
            top: 10px;
            right: 10px;
            width: 34px;
            height: 34px;
            border-radius: 50%;
            border: none;
            background: rgba(255,255,255,0.92);
            color: var(--coral-deep);
            cursor: pointer;
            transition: all 0.3s ease;
            box-shadow: 0 2px 10px rgba(0,0,0,0.15);
            z-index: 2;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 14px;
            opacity: 0;
        }

        .card-item:hover .btn-remove-fav {
            opacity: 1;
        }

        .card-item .btn-remove-fav:hover {
            background: var(--coral);
            color: #ffffff;
            transform: scale(1.1);
        }

        /* ============================================================
           EMPTY STATE (style marketplace index.php)
           ============================================================ */
        .empty-state-wrapper {
            display: flex;
            justify-content: center;
            align-items: center;
            min-height: 40vh;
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
            color: var(--text-soft);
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
           RESPONSIVE
           ============================================================ */
        @media (max-width: 992px) {
            .card-grid {
                grid-template-columns: repeat(auto-fill, minmax(200px, 1fr));
            }
        }

        @media (max-width: 767.98px) {
            .favorites-container {
                padding: 1.5rem 1rem 3rem;
            }

            .page-header h1 {
                font-size: 1.8rem;
            }

            .stats-grid {
                grid-template-columns: repeat(2, 1fr);
                gap: 0.7rem;
            }

            .stats-card {
                padding: 1rem 0.9rem;
            }

            .stats-card .stats-number {
                font-size: 1.4rem;
            }

            .card-grid {
                grid-template-columns: repeat(2, 1fr);
                gap: 0.8rem;
            }

            .empty-state {
                padding: 2.5rem 1.5rem;
            }

            .empty-state .empty-icon {
                font-size: 2.5rem;
            }

            .empty-state h3 {
                font-size: 1.2rem;
            }
        }

        @media (max-width: 480px) {
            .stats-grid {
                grid-template-columns: 1fr 1fr 1fr;
                gap: 0.5rem;
            }

            .stats-card {
                padding: 0.8rem 0.6rem;
            }

            .stats-card .stats-label {
                font-size: 0.6rem;
            }

            .stats-card .stats-number {
                font-size: 1.15rem;
            }

            .card-grid {
                grid-template-columns: 1fr;
            }

            .page-header h1 {
                font-size: 1.5rem;
            }

            .empty-state {
                padding: 2rem 1.2rem;
            }

            .empty-state .empty-icon {
                font-size: 2rem;
            }

            .empty-state .btn-back {
                width: 100%;
                justify-content: center;
            }
        }
    </style>
</head>
<body>

<div class="favorites-container">

    <!-- ========================================== -->
    <!-- PAGE HEADER (style marketplace index.php) -->
    <!-- ========================================== -->
    <div class="page-header">
        <span class="fav-label"><i class="fas fa-heart"></i> Favorit</span>
        <h1>Favorit <span>Saya</span></h1>
        <p class="subtitle">Produk marketplace yang Anda tandai sebagai favorit</p>
        <div class="header-line"></div>
    </div>

    <!-- ========================================== -->
    <!-- STATISTICS -->
    <!-- ========================================== -->
    <div class="stats-grid">
        <div class="stats-card card-total">
            <div class="stats-label">Total Favorit</div>
            <div class="stats-number"><?php echo number_format($stat_total); ?></div>
        </div>
        <div class="stats-card card-marketplace">
            <div class="stats-label">🛒 Marketplace</div>
            <div class="stats-number"><?php echo number_format($stat_total); ?></div>
        </div>
        <div class="stats-card card-liked">
            <div class="stats-label">❤️ Disukai</div>
            <div class="stats-number"><?php echo number_format($stat_total); ?></div>
        </div>
    </div>

    <!-- ========================================== -->
    <!-- DAFTAR FAVORIT -->
    <!-- ========================================== -->
    <?php if(mysqli_num_rows($data) > 0): ?>
    <div class="card-grid">
        <?php 
        // Reset pointer
        mysqli_data_seek($data, 0);
        
        while($row = mysqli_fetch_assoc($data)):
            
            // Ambil gambar
            $gambar_list = !empty($row['gambar']) ? explode(",", $row['gambar']) : [];
            $gambar_utama = !empty($gambar_list[0]) ? trim($gambar_list[0]) : '';
            $image_path = "../uploads/marketplace/" . $gambar_utama;
            $image_exists = !empty($gambar_utama) && file_exists($image_path);
            
            // Harga
            $harga = !empty($row['harga']) ? 'Rp ' . number_format($row['harga'], 0, ',', '.') : 'Gratis';
            
            // Status
            $status_class = $row['status'] == 'approved' ? 'badge-approved' : ($row['status'] == 'pending' ? 'badge-pending' : 'badge-rejected');
            $status_text = ucfirst($row['status']);
        ?>
        <div class="card-item">
            <a href="remove_favorite.php?id=<?php echo $row['id']; ?>" 
               class="btn-remove-fav" 
               onclick="return confirm('Hapus dari favorit?')"
               title="Hapus dari favorit">
                <i class="fas fa-heart"></i>
            </a>
            
            <a href="../marketplace/detail.php?id=<?php echo $row['post_id']; ?>" style="text-decoration: none; color: inherit; display: contents;">
                
                <div class="card-image-wrapper">
                    <?php if ($image_exists): ?>
                        <img
                            src="<?php echo $image_path; ?>"
                            alt="<?php echo htmlspecialchars($row['judul']); ?>"
                            loading="lazy"
                            onerror="this.style.display='none';this.parentElement.innerHTML='<div class=\'no-image-placeholder\'><i class=\'fas fa-image\'></i><span>Gambar tidak tersedia</span></div>';">
                    <?php else: ?>
                        <div class="no-image-placeholder">
                            <i class="fas fa-shopping-bag"></i>
                            <span>Tidak ada gambar</span>
                        </div>
                    <?php endif; ?>
                </div>
                
                <div class="card-body">
                    <h5 class="card-title"><?php echo htmlspecialchars($row['judul']); ?></h5>
                    <div class="card-meta">
                        <span class="badge badge-type">🛒 Marketplace</span>
                        <span class="badge badge-price"><?php echo $harga; ?></span>
                    </div>
                    <div class="card-footer">
                        <span class="item-info">
                            <i class="fas fa-map-marker-alt"></i>
                            <?php echo htmlspecialchars($row['kota'] ?? 'Batam'); ?>
                        </span>
                        <span class="btn-detail">
                            Detail <i class="fas fa-arrow-right"></i>
                        </span>
                    </div>
                </div>
                
            </a>
        </div>
        <?php endwhile; ?>
    </div>
    <?php else: ?>
    <div class="empty-state-wrapper">
        <div class="empty-state">
            <span class="empty-icon">❤️</span>
            <h3>Belum Ada Favorit</h3>
            <p>Anda belum memiliki produk favorit di Marketplace. Mulai tandai produk yang Anda sukai!</p>
            <a href="../marketplace/index.php" class="btn-back">
                <i class="fas fa-store"></i>
                Lihat Marketplace
            </a>
        </div>
    </div>
    <?php endif; ?>

</div>

<?php include "../includes/footer.php"; ?>