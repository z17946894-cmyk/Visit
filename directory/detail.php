<?php
session_start();
include "../config/koneksi.php";



// ========================================== //
// AMBIL ID BISNIS
// ========================================== //
if (!isset($_GET['id']) || empty($_GET['id'])) {
    header("Location: index.php");
    exit;
}

$id = (int)$_GET['id'];
$user_id = $_SESSION['id'];

// ========================================== //
// AMBIL DATA BISNIS
// ========================================== //
$stmt = $conn->prepare("SELECT * FROM business_directory WHERE id = ?");
$stmt->bind_param("i", $id);
$stmt->execute();
$result = $stmt->get_result();
$data = $result->fetch_assoc();

if (!$data) {
    echo "<script>alert('Bisnis tidak ditemukan!'); window.location='index.php';</script>";
    exit;
}

// ========================================== //
// UPDATE VIEWS (jika ada kolom views)
// ========================================== //
$check_column = mysqli_query($conn, "SHOW COLUMNS FROM business_directory LIKE 'views'");
if (mysqli_num_rows($check_column) > 0) {
    mysqli_query($conn, "UPDATE business_directory SET views = views + 1 WHERE id = '$id'");
}

// ========================================== //
// AMBIL RATING & REVIEW
// ========================================== //
$rating = mysqli_fetch_array(mysqli_query($conn, "
    SELECT
        AVG(rating) as rating,
        COUNT(id) as total_review
    FROM reviews
    WHERE module_type='business'
    AND item_id='$id'
"));

$avg_rating = $rating['rating'] ? round($rating['rating'], 1) : 0;
$total_review = $rating['total_review'] ?? 0;

// ========================================== //
// CEK FAVORIT
// ========================================== //
$is_favorite = false;
$check_table = mysqli_query($conn, "SHOW TABLES LIKE 'favorites'");
if (mysqli_num_rows($check_table) > 0) {
    $columns = mysqli_query($conn, "SHOW COLUMNS FROM favorites");
    $column_names = [];
    while ($col = mysqli_fetch_array($columns)) {
        $column_names[] = $col['Field'];
    }
    
    if (in_array('type', $column_names)) {
        $fav_check = mysqli_query($conn, "
            SELECT * FROM favorites 
            WHERE item_id = '$id' AND user_id = '$user_id' AND type = 'business'
        ");
    } else {
        $fav_check = mysqli_query($conn, "
            SELECT * FROM favorites 
            WHERE item_id = '$id' AND user_id = '$user_id'
        ");
    }
    
    if (mysqli_num_rows($fav_check) > 0) {
        $is_favorite = true;
    }
}

// ========================================== //
// PROSES FAVORIT
// ========================================== //
if (isset($_GET['action']) && $_GET['action'] == 'favorite') {
    if ($is_favorite) {
        if (in_array('type', $column_names ?? [])) {
            mysqli_query($conn, "
                DELETE FROM favorites 
                WHERE item_id = '$id' AND user_id = '$user_id' AND type = 'business'
            ");
        } else {
            mysqli_query($conn, "
                DELETE FROM favorites 
                WHERE item_id = '$id' AND user_id = '$user_id'
            ");
        }
    } else {
        if (in_array('type', $column_names ?? [])) {
            mysqli_query($conn, "
                INSERT INTO favorites (item_id, user_id, type) 
                VALUES ('$id', '$user_id', 'business')
            ");
        } else {
            mysqli_query($conn, "
                INSERT INTO favorites (item_id, user_id) 
                VALUES ('$id', '$user_id')
            ");
        }
    }
    header("Location: detail.php?id=$id");
    exit;
}

// ========================================== //
// INCLUDE HEADER
// ========================================== //
include "../includes/header.php";
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Detail Bisnis - <?php echo htmlspecialchars($data['nama_bisnis']); ?></title>

    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link href="https://fonts.googleapis.com/css2?family=Fraunces:opsz,wght@9..144,300..900&family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">

    <style>
        /* ============================================================
           ROOT VARIABLES
           ============================================================ */
        :root {
            --ink: #10302B;
            --teal-deep: #0E4B45;
            --teal-mid: #17685F;
            --sea-foam: #D9EEE8;
            --sand: #FAF7F0;
            --sand-dim: #F3ECDC;
            --coral: #FF6F4D;
            --coral-deep: #E2502F;
            --gold: #F2B705;
            --white: #FFFFFF;
            --whatsapp: #25D366;
            --whatsapp-deep: #1DA851;
            --text-soft: #6B7A75;
            --line: rgba(16,48,43,0.08);
            --font-display: 'Fraunces', Georgia, serif;
            --font-body: 'Plus Jakarta Sans', -apple-system, sans-serif;
            --radius-lg: 22px;
            --radius-md: 16px;
            --radius-sm: 12px;
            --shadow-card: 0 2px 4px rgba(16,48,43,0.03), 0 12px 28px -14px rgba(16,48,43,0.14);
            --shadow-card-lift: 0 8px 20px -10px rgba(16,48,43,0.18), 0 24px 48px -24px rgba(16,48,43,0.24);
            --ease: cubic-bezier(.22,.9,.32,1);
        }

        * { margin: 0; padding: 0; box-sizing: border-box; }

        body {
            font-family: var(--font-body);
            background: var(--sand);
            color: var(--ink);
            line-height: 1.6;
        }

        a { text-decoration: none; color: inherit; }
        img { max-width: 100%; height: auto; display: block; }

        @media (prefers-reduced-motion: reduce) {
            *, *::before, *::after { animation-duration: 0.001ms !important; transition-duration: 0.001ms !important; }
        }

        .reveal { opacity: 0; transform: translateY(10px); animation: reveal-up .6s var(--ease) forwards; }
        @keyframes reveal-up { to { opacity: 1; transform: translateY(0); } }

        /* ============================================================
           CONTAINER
           ============================================================ */
        .detail-container {
            max-width: 1140px;
            margin: 0 auto;
            padding: 2.4rem 1.5rem 5rem;
        }

        /* ============================================================
           BREADCRUMB
           ============================================================ */
        .breadcrumb {
            display: flex;
            align-items: center;
            gap: 8px;
            font-size: 0.82rem;
            color: var(--text-soft);
            margin-bottom: 1.6rem;
            flex-wrap: wrap;
        }

        .breadcrumb a { color: var(--teal-mid); font-weight: 600; }
        .breadcrumb a:hover { text-decoration: underline; }
        .breadcrumb .separator { color: #d4dcd9; }

        /* ============================================================
           GRID
           ============================================================ */
        .detail-grid {
            display: grid;
            grid-template-columns: 1fr 340px;
            gap: 1.8rem;
            align-items: start;
        }

        .detail-left { display: flex; flex-direction: column; gap: 1.8rem; }

        /* ============================================================
           CARD BASE
           ============================================================ */
        .card {
            background: var(--white);
            border-radius: var(--radius-lg);
            box-shadow: var(--shadow-card);
            border: 1px solid var(--line);
        }

        /* ============================================================
           GALLERY CARD
           ============================================================ */
        .gallery-card { padding: 0.9rem; }

        .gallery-main {
            width: 100%;
            aspect-ratio: 16 / 9;
            border-radius: var(--radius-md);
            overflow: hidden;
            background: var(--sand-dim);
            position: relative;
        }

        .gallery-main img { width: 100%; height: 100%; object-fit: cover; transition: transform .5s var(--ease); }
        .gallery-main img:hover { transform: scale(1.015); }

        .gallery-main .no-image {
            width: 100%; height: 100%;
            display: flex; flex-direction: column; align-items: center; justify-content: center;
            gap: 10px; color: #C9D3CF; font-size: 0.85rem;
        }
        .gallery-main .no-image i { font-size: 3rem; }

        /* ============================================================
           INFO CARD
           ============================================================ */
        .info-card { padding: 2rem; }

        .badge-top { display: flex; gap: 10px; flex-wrap: wrap; margin-bottom: 1rem; }

        .badge-status {
            padding: 5px 14px;
            border-radius: 20px;
            font-size: 0.72rem;
            font-weight: 700;
            display: inline-flex;
            align-items: center;
            gap: 6px;
        }

        .badge-open    { background: #E5F5EA; color: #276749; }
        .badge-closed  { background: #FBE7E7; color: #9b2c2c; }
        .badge-premium { background: #FDF1D3; color: #7A5A00; }

        .business-title {
            font-family: var(--font-display);
            font-size: clamp(1.7rem, 3vw, 2.3rem);
            font-weight: 600;
            line-height: 1.2;
            color: var(--ink);
            margin-bottom: 8px;
        }

        .business-rating {
            font-size: 0.95rem;
            font-weight: 700;
            color: var(--gold);
            margin-bottom: 1.2rem;
        }

        .business-rating small {
            font-size: 0.8rem;
            font-weight: 500;
            color: var(--text-soft);
        }

        .business-desc {
            color: #3f4d49;
            font-size: 0.95rem;
            line-height: 1.85;
            white-space: pre-wrap;
            padding-bottom: 1.6rem;
            margin-bottom: 1.6rem;
            border-bottom: 1px solid var(--line);
        }

        /* META GRID */
        .meta-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(150px, 1fr));
            gap: 12px;
            margin-bottom: 1.8rem;
        }

        .meta-item {
            display: flex;
            align-items: center;
            gap: 12px;
            padding: 12px 14px;
            background: var(--sand);
            border-radius: var(--radius-sm);
        }

        .meta-item .icon {
            width: 34px; height: 34px; flex-shrink: 0;
            border-radius: 9px;
            background: var(--white);
            display: flex; align-items: center; justify-content: center;
            font-size: 0.95rem;
        }

        .meta-item .label { font-size: 0.64rem; color: var(--text-soft); font-weight: 700; text-transform: uppercase; letter-spacing: 0.4px; }
        .meta-item .value { font-size: 0.86rem; color: var(--ink); font-weight: 700; word-break: break-word; }
        .meta-item .value a { color: var(--teal-mid); font-weight: 700; }
        .meta-item .value a:hover { text-decoration: underline; }

        /* ACTION BUTTONS */
        .action-buttons { display: flex; gap: 10px; flex-wrap: wrap; }

        .btn {
            padding: 11px 22px;
            border-radius: 999px;
            font-weight: 600;
            font-size: 0.84rem;
            border: 1px solid transparent;
            cursor: pointer;
            text-decoration: none;
            display: inline-flex;
            align-items: center;
            gap: 8px;
            transition: transform 0.2s var(--ease), background 0.2s ease, border-color .2s ease, color .2s ease, box-shadow .2s ease;
            font-family: var(--font-body);
        }

        .btn:hover { transform: translateY(-2px); }
        .btn:focus-visible { outline: 2px solid var(--teal-mid); outline-offset: 2px; }

        .btn-favorite { background: var(--sand); color: var(--ink); border-color: var(--line); }
        .btn-favorite:hover { border-color: var(--coral); color: var(--coral-deep); }
        .btn-favorite.active { background: var(--coral); border-color: var(--coral); color: #fff; }

        .btn-review { background: #FDF1D3; color: #7A5A00; }
        .btn-review:hover { background: #FBE4A8; box-shadow: var(--shadow-card-lift); }

        .btn-whatsapp { background: var(--whatsapp); color: #fff; }
        .btn-whatsapp:hover { background: var(--whatsapp-deep); box-shadow: var(--shadow-card-lift); }

        .btn-back { background: var(--sand); color: var(--text-soft); border-color: var(--line); }
        .btn-back:hover { color: var(--ink); background: var(--sand-dim); }

        .btn-share { background: var(--ink); color: #fff; }
        .btn-share:hover { background: var(--teal-deep); box-shadow: var(--shadow-card-lift); }

        /* ============================================================
           SIDEBAR
           ============================================================ */
        .detail-right {
            display: flex;
            flex-direction: column;
            gap: 1.5rem;
            position: sticky;
            top: 1.5rem;
        }

        .details-card { padding: 1.5rem 1.6rem; }

        .details-card h5 {
            font-family: var(--font-display);
            font-size: 1rem;
            font-weight: 600;
            margin: 0 0 14px 0;
            padding-bottom: 10px;
            border-bottom: 1px solid var(--line);
        }

        .detail-list { display: flex; flex-direction: column; gap: 8px; }

        .detail-list .item {
            display: flex;
            align-items: center;
            gap: 10px;
            padding: 9px 12px;
            background: var(--sand);
            border-radius: var(--radius-sm);
        }

        .detail-list .item i { width: 16px; color: var(--teal-mid); font-size: 0.85rem; }
        .detail-list .item .detail-label { font-size: 0.78rem; color: var(--text-soft); flex: 1; }
        .detail-list .item .detail-value { font-size: 0.82rem; font-weight: 700; color: var(--ink); text-align: right; }
        .detail-list .item .detail-value a { color: var(--teal-mid); font-weight: 700; }
        .detail-list .item .detail-value a:hover { text-decoration: underline; }

        .tips-card {
            background: linear-gradient(135deg, var(--ink) 0%, var(--teal-deep) 60%, var(--teal-mid) 100%);
            border: none;
        }
        .tips-card h5 { color: #fff; border-bottom-color: rgba(255,255,255,0.15); }
        .tips-card .item { background: rgba(255,255,255,0.08); }
        .tips-card .item i { color: var(--gold); }
        .tips-card .item .detail-label { color: rgba(255,255,255,0.72); }
        .tips-card .item .detail-value { color: #fff; }

        /* ============================================================
           REVIEWS SECTION
           ============================================================ */
        .reviews-section { margin-top: 2.6rem; }

        .reviews-section h3 {
            font-family: var(--font-display);
            font-size: 1.4rem;
            font-weight: 600;
            color: var(--ink);
            margin-bottom: 1.2rem;
        }

        .review-card {
            padding: 1.4rem 1.6rem;
            margin-bottom: 12px;
            transition: transform .25s var(--ease), box-shadow .25s var(--ease);
        }

        .review-card:hover { transform: translateY(-2px); box-shadow: var(--shadow-card-lift); }

        .review-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            gap: 10px;
            margin-bottom: 8px;
            flex-wrap: wrap;
        }

        .review-user { font-weight: 700; color: var(--ink); font-size: 0.92rem; display: flex; align-items: center; gap: 8px; }
        .review-user i { color: var(--teal-mid); font-size: 1.1rem; }

        .review-rating {
            font-size: 0.78rem;
            font-weight: 700;
            color: #7A5A00;
            background: #FDF1D3;
            padding: 4px 12px;
            border-radius: 20px;
        }

        .review-text { color: #3f4d49; font-size: 0.9rem; line-height: 1.75; margin: 4px 0 10px 0; }
        .review-date { font-size: 0.75rem; color: var(--text-soft); }

        .review-empty {
            padding: 3rem 2rem;
            text-align: center;
            color: var(--text-soft);
        }

        .review-empty i { font-size: 2.8rem; color: #D6DFDB; display: block; margin-bottom: 12px; }
        .review-empty p { font-size: 0.95rem; margin-bottom: 1.2rem; }

        /* ============================================================
           RESPONSIVE
           ============================================================ */
        @media (max-width: 1024px) {
            .detail-grid { grid-template-columns: 1fr 300px; }
        }

        @media (max-width: 900px) {
            .detail-grid { grid-template-columns: 1fr; gap: 1.6rem; }
            .detail-right { position: static; }
        }

        @media (max-width: 640px) {
            .detail-container { padding: 1.6rem 1rem 3.5rem; }
            .info-card { padding: 1.4rem; }
            .meta-grid { grid-template-columns: 1fr 1fr; }
            .action-buttons .btn { flex: 1; justify-content: center; }
        }

        @media (max-width: 480px) {
            .meta-grid { grid-template-columns: 1fr; }
            .action-buttons { flex-direction: column; }
            .action-buttons .btn { width: 100%; }
            .review-card { padding: 1.1rem 1.2rem; }
        }
    </style>
</head>
<body>

<div class="detail-container">

    <!-- ========================================== -->
    <!-- BREADCRUMB -->
    <!-- ========================================== -->
    <div class="breadcrumb">
        <a href="../index.php"><i class="fas fa-home"></i> Home</a>
        <span class="separator">›</span>
        <a href="index.php">Direktori</a>
        <span class="separator">›</span>
        <span><?php echo htmlspecialchars(substr($data['nama_bisnis'], 0, 40)) . (strlen($data['nama_bisnis']) > 40 ? '...' : ''); ?></span>
    </div>

    <!-- ========================================== -->
    <!-- DETAIL GRID -->
    <!-- ========================================== -->
    <div class="detail-grid">

        <!-- ========================================== -->
        <!-- LEFT CONTENT -->
        <!-- ========================================== -->
        <div class="detail-left">

            <!-- GALLERY -->
            <div class="card gallery-card reveal">
                <div class="gallery-main">
                    <?php if (!empty($data['gambar'])): ?>
                        <img src="../uploads/business/<?php echo htmlspecialchars($data['gambar']); ?>" 
                             alt="<?php echo htmlspecialchars($data['nama_bisnis']); ?>" 
                             onerror="this.src='../uploads/business/default.jpg'">
                    <?php else: ?>
                        <div class="no-image">
                            <i class="fas fa-store"></i>
                            <span>Tidak ada gambar</span>
                        </div>
                    <?php endif; ?>
                </div>
            </div>

            <!-- INFO CARD -->
            <div class="card info-card reveal" style="animation-delay:.06s">
                <!-- Badges -->
                <div class="badge-top">
                    <span class="badge-status badge-open">
                        🟢 Buka
                    </span>
                </div>

                <!-- Title -->
                <h1 class="business-title"><?php echo htmlspecialchars($data['nama_bisnis']); ?></h1>
                
                <!-- Rating -->
                <div class="business-rating">
                    ⭐ Rating: <?php echo $avg_rating; ?>/5
                    <small>(<?php echo $total_review; ?> Review)</small>
                </div>

                <!-- Description -->
                <div class="business-desc">
                    <?php echo nl2br(htmlspecialchars($data['deskripsi'] ?? 'Tidak ada deskripsi')); ?>
                </div>

                <!-- Meta Info -->
                <div class="meta-grid">
                    <div class="meta-item">
                        <span class="icon">📍</span>
                        <div>
                            <div class="label">Alamat</div>
                            <div class="value"><?php echo htmlspecialchars($data['alamat'] ?? '-'); ?></div>
                        </div>
                    </div>
                    
                    <div class="meta-item">
                        <span class="icon">🕐</span>
                        <div>
                            <div class="label">Jam Operasional</div>
                            <div class="value"><?php echo htmlspecialchars($data['jam_buka'] ?? '-'); ?></div>
                        </div>
                    </div>
                    
                    <div class="meta-item">
                        <span class="icon">📧</span>
                        <div>
                            <div class="label">Email</div>
                            <div class="value"><?php echo htmlspecialchars($data['email'] ?? '-'); ?></div>
                        </div>
                    </div>

                    <div class="meta-item">
                        <span class="icon">🌐</span>
                        <div>
                            <div class="label">Website</div>
                            <div class="value">
                                <?php if (!empty($data['website'])): ?>
                                    <a href="<?php echo htmlspecialchars($data['website']); ?>" target="_blank">Kunjungi</a>
                                <?php else: ?>
                                    -
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Action Buttons -->
                <div class="action-buttons">
                    <?php if (isset($_SESSION['id'])): ?>
                        <!-- Favorite -->
                        <a href="?id=<?php echo $id; ?>&action=favorite" 
                           class="btn btn-favorite <?php echo $is_favorite ? 'active' : ''; ?>">
                            <?php echo $is_favorite ? '❤️' : '🤍'; ?> 
                            <?php echo $is_favorite ? 'Favorit' : 'Tambah Favorit'; ?>
                        </a>

                        <!-- Review -->
                        <a href="review_add.php?id=<?php echo $id; ?>" class="btn btn-review">
                            ⭐ Beri Review
                        </a>
                    <?php endif; ?>

                    <!-- WhatsApp -->
                    <?php if (!empty($data['whatsapp'])): ?>
                        <a href="https://wa.me/<?php echo preg_replace('/[^0-9]/', '', $data['whatsapp']); ?>" 
                           target="_blank" 
                           class="btn btn-whatsapp">
                            <i class="fab fa-whatsapp"></i> WhatsApp
                        </a>
                    <?php endif; ?>

                    <!-- Share -->
                    <button onclick="shareBusiness()" class="btn btn-share">
                        <i class="fas fa-share-alt"></i> Bagikan
                    </button>

                    <!-- Kembali -->
                    <a href="index.php" class="btn btn-back">
                        ← Kembali
                    </a>
                </div>
            </div>

        </div>

        <!-- ========================================== -->
        <!-- RIGHT SIDEBAR -->
        <!-- ========================================== -->
        <div class="detail-right">

            <!-- BUSINESS DETAILS CARD -->
            <div class="card details-card reveal" style="animation-delay:.1s">
                <h5>📋 Informasi Bisnis</h5>
                <div class="detail-list">
                    <div class="item">
                        <i class="fas fa-map-marker-alt"></i>
                        <span class="detail-label">Alamat</span>
                        <span class="detail-value"><?php echo htmlspecialchars($data['alamat'] ?? '-'); ?></span>
                    </div>
                    <div class="item">
                        <i class="fas fa-clock"></i>
                        <span class="detail-label">Jam Buka</span>
                        <span class="detail-value"><?php echo htmlspecialchars($data['jam_buka'] ?? '-'); ?></span>
                    </div>
                    <div class="item">
                        <i class="fas fa-phone"></i>
                        <span class="detail-label">WhatsApp</span>
                        <span class="detail-value"><?php echo htmlspecialchars($data['whatsapp'] ?? '-'); ?></span>
                    </div>
                    <div class="item">
                        <i class="fas fa-envelope"></i>
                        <span class="detail-label">Email</span>
                        <span class="detail-value"><?php echo htmlspecialchars($data['email'] ?? '-'); ?></span>
                    </div>
                    <div class="item">
                        <i class="fas fa-globe"></i>
                        <span class="detail-label">Website</span>
                        <span class="detail-value">
                            <?php if (!empty($data['website'])): ?>
                                <a href="<?php echo htmlspecialchars($data['website']); ?>" target="_blank">
                                    <i class="fas fa-external-link-alt" style="font-size: 11px;"></i> Link
                                </a>
                            <?php else: ?>
                                -
                            <?php endif; ?>
                        </span>
                    </div>
                </div>
            </div>

            <!-- TIPS CARD -->
            <div class="card tips-card reveal" style="animation-delay:.15s">
                <h5>💡 Tips Mengunjungi</h5>
                <div class="detail-list">
                    <div class="item">
                        <i class="fas fa-clock"></i>
                        <span class="detail-label">Cek Jam Operasional</span>
                        <span class="detail-value">🕐</span>
                    </div>
                    <div class="item">
                        <i class="fas fa-phone"></i>
                        <span class="detail-label">Hubungi via WA</span>
                        <span class="detail-value">📱</span>
                    </div>
                    <div class="item">
                        <i class="fas fa-star"></i>
                        <span class="detail-label">Beri Rating & Review</span>
                        <span class="detail-value">⭐</span>
                    </div>
                </div>
            </div>

        </div>

    </div>

    <!-- ========================================== -->
    <!-- REVIEWS SECTION -->
    <!-- ========================================== -->
    <div class="reviews-section reveal" style="animation-delay:.2s">
        <h3>📝 Review Pengunjung</h3>

        <?php
        $review = mysqli_query($conn, "
            SELECT
                reviews.*,
                users.nama_lengkap
            FROM reviews
            JOIN users ON reviews.user_id = users.id    
            WHERE reviews.module_type='business'
            AND reviews.item_id='$id'
            ORDER BY reviews.id DESC
        ");

        if (mysqli_num_rows($review) == 0): ?>
            <div class="card review-empty">
                <i class="fas fa-comment-slash"></i>
                <p>Belum ada review untuk bisnis ini.</p>
                <?php if (isset($_SESSION['id'])): ?>
                    <a href="review_add.php?id=<?php echo $id; ?>" class="btn btn-review">
                        ⭐ Beri Review Pertama
                    </a>
                <?php endif; ?>
            </div>
        <?php else: ?>
            <?php while ($r = mysqli_fetch_array($review)): ?>
                <div class="card review-card">
                    <div class="review-header">
                        <span class="review-user">
                            <i class="fas fa-user-circle"></i>
                            <?php echo htmlspecialchars($r['Username']); ?>
                        </span>
                        <span class="review-rating">
                            ⭐ <?php echo $r['rating']; ?>/5
                        </span>
                    </div>
                    <div class="review-text">
                        <?php echo nl2br(htmlspecialchars($r['review'])); ?>
                    </div>
                    <div class="review-date">
                        <i class="far fa-clock"></i> <?php echo date('d M Y, H:i', strtotime($r['created_at'])); ?>
                    </div>
                </div>
            <?php endwhile; ?>
        <?php endif; ?>
    </div>

</div>

<script>
// ========================================== //
// SHARE FUNCTION
// ========================================== //
function shareBusiness() {
    if (navigator.share) {
        navigator.share({
            title: '<?php echo htmlspecialchars($data['nama_bisnis']); ?>',
            text: 'Kunjungi bisnis ini!',
            url: window.location.href
        }).catch(() => {});
    } else {
        // Fallback - copy link
        const dummy = document.createElement('input');
        dummy.value = window.location.href;
        document.body.appendChild(dummy);
        dummy.select();
        document.execCommand('copy');
        document.body.removeChild(dummy);
        alert('Link bisnis berhasil disalin!');
    }
}
</script>

<?php include "../includes/footer.php"; ?>
</body>
</html>