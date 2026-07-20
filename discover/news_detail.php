<?php

include "../config/koneksi.php";
include "../includes/header.php";

// ========================================== //
// MENGGUNAKAN SLUG ATAU ID
// ========================================== //
if(isset($_GET['slug'])) {
    $slug = mysqli_real_escape_string($conn, $_GET['slug']);
    
    // Update views berdasarkan slug
    mysqli_query($conn,"
    UPDATE news
    SET views = views + 1
    WHERE slug='$slug'
    ");
    
    // Ambil data berdasarkan slug
    $data = mysqli_query($conn,"
    SELECT *
    FROM news
    WHERE slug='$slug'
    ");
    
    $d = mysqli_fetch_array($data);
    
} elseif(isset($_GET['id'])) {
    // Fallback: jika menggunakan ID (untuk kompatibilitas)
    $id = (int)$_GET['id'];
    
    mysqli_query($conn,"
    UPDATE news
    SET views = views + 1
    WHERE id='$id'
    ");
    
    $data = mysqli_query($conn,"
    SELECT *
    FROM news
    WHERE id='$id'
    ");
    
    $d = mysqli_fetch_array($data);
    
} else {
    // Jika tidak ada parameter
    echo "
    <div class='container mt-5'>
        <div class='alert alert-danger'>
            <h4>Error</h4>
            <p>Parameter tidak ditemukan.</p>
            <a href='news.php' class='btn btn-primary'>Kembali ke News</a>
        </div>
    </div>
    ";
    include "../includes/footer.php";
    exit;
}

// Jika data tidak ditemukan
if(!$d) {
    echo "
    <div class='container mt-5'>
        <div class='alert alert-warning'>
            <h4>Berita Tidak Ditemukan</h4>
            <p>Maaf, berita yang Anda cari tidak tersedia.</p>
            <a href='news.php' class='btn btn-primary'>Kembali ke News</a>
        </div>
    </div>
    ";
    include "../includes/footer.php";
    exit;
}

?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo htmlspecialchars($d['judul']); ?> - News Batam</title>
    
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
           NEWS DETAIL CONTAINER
           ============================================================ */
        .news-detail-container {
            max-width: 900px;
            margin: 0 auto;
            padding: 2rem 1.5rem 4rem;
        }

        /* ============================================================
           BREADCRUMB
           ============================================================ */
        .breadcrumb-wrapper {
            margin-bottom: 2rem;
            padding-bottom: 1rem;
            border-bottom: 1px solid var(--line-soft);
        }

        .breadcrumb-wrapper .breadcrumb {
            display: flex;
            flex-wrap: wrap;
            list-style: none;
            padding: 0;
            margin: 0;
            gap: 0.5rem;
            font-size: 0.85rem;
            font-weight: 500;
            color: #5B6C67;
            font-family: var(--font-body);
        }

        .breadcrumb-wrapper .breadcrumb li {
            display: flex;
            align-items: center;
        }

        .breadcrumb-wrapper .breadcrumb li:not(:last-child)::after {
            content: '/';
            margin-left: 0.5rem;
            color: #5B6C67;
            opacity: 0.5;
        }

        .breadcrumb-wrapper .breadcrumb a {
            color: var(--ink);
            text-decoration: none;
            transition: opacity 0.2s ease;
        }

        .breadcrumb-wrapper .breadcrumb a:hover {
            opacity: 0.6;
            color: var(--teal-mid);
        }

        .breadcrumb-wrapper .breadcrumb .active {
            color: #5B6C67;
        }

        /* ============================================================
           NEWS TITLE
           ============================================================ */
        .news-detail-container .news-title {
            font-family: var(--font-display);
            font-size: clamp(2rem, 4vw, 2.8rem);
            font-weight: 700;
            color: var(--ink);
            margin-bottom: 1.25rem;
            line-height: 1.2;
            letter-spacing: -0.5px;
        }

        /* ============================================================
           META INFO
           ============================================================ */
        .news-detail-container .news-meta {
            display: flex;
            flex-wrap: wrap;
            gap: 1.5rem;
            color: #5B6C67;
            font-size: 0.9rem;
            margin-bottom: 1.5rem;
            padding-bottom: 1.25rem;
            border-bottom: 1px solid var(--line-soft);
            font-family: var(--font-body);
        }

        .news-detail-container .news-meta .meta-item {
            display: flex;
            align-items: center;
            gap: 0.5rem;
        }

        .news-detail-container .news-meta .meta-item i {
            color: var(--teal-mid);
            font-size: 0.85rem;
            opacity: 0.7;
        }

        .news-detail-container .news-meta .meta-item .badge-admin {
            display: inline-block;
            padding: 0.15rem 0.6rem;
            background: var(--teal-mid);
            color: #ffffff;
            border-radius: 100px;
            font-size: 0.6rem;
            font-weight: 700;
            text-transform: uppercase;
            letter-spacing: 0.03em;
        }

        .news-detail-container .news-meta .meta-item .btn-edit {
            display: inline-flex;
            align-items: center;
            gap: 0.3rem;
            padding: 0.2rem 0.8rem;
            background: #f0f0ee;
            color: var(--ink);
            text-decoration: none;
            border-radius: 100px;
            font-size: 0.75rem;
            font-weight: 600;
            transition: all 0.2s ease;
            font-family: var(--font-body);
        }

        .news-detail-container .news-meta .meta-item .btn-edit:hover {
            background: var(--teal-mid);
            color: #ffffff;
        }

        /* ============================================================
           NEWS IMAGE
           ============================================================ */
        .news-detail-container .news-image-wrapper {
            width: 100%;
            aspect-ratio: 16 / 9;
            background: #f0f0f0;
            border-radius: var(--radius-lg);
            overflow: hidden;
            margin-bottom: 2rem;
            border: 1px solid #e5e5e5;
            box-shadow: var(--shadow-soft);
        }

        .news-detail-container .news-image-wrapper img {
            width: 100%;
            height: 100%;
            object-fit: cover;
            display: block;
            transition: transform 0.6s ease;
        }

        .news-detail-container .news-image-wrapper img:hover {
            transform: scale(1.02);
        }

        .news-detail-container .news-image-wrapper .no-image-placeholder {
            display: flex;
            flex-direction: column;
            align-items: center;
            justify-content: center;
            width: 100%;
            height: 100%;
            color: #b5b5b5;
            font-size: 0.9rem;
            gap: 0.6rem;
            font-family: var(--font-body);
        }

        .news-detail-container .news-image-wrapper .no-image-placeholder i {
            font-size: 3rem;
            opacity: 0.4;
        }

        /* ============================================================
           NEWS CONTENT
           ============================================================ */
        .news-detail-container .news-content {
            font-family: var(--font-body);
            font-size: 1.05rem;
            line-height: 1.9;
            color: var(--ink);
            margin-bottom: 2.5rem;
            padding: 1.8rem 2rem;
            background: var(--white);
            border-radius: var(--radius-md);
            border: 1px solid #e5e5e5;
            box-shadow: 0 4px 20px rgba(0,0,0,0.03);
        }

        .news-detail-container .news-content p {
            margin-bottom: 1.2rem;
        }

        .news-detail-container .news-content p:last-child {
            margin-bottom: 0;
        }

        .news-detail-container .news-content img {
            max-width: 100%;
            height: auto;
            border-radius: var(--radius-sm);
            margin: 1.2rem 0;
        }

        .news-detail-container .news-content h2,
        .news-detail-container .news-content h3,
        .news-detail-container .news-content h4 {
            font-family: var(--font-display);
            margin: 1.5rem 0 0.8rem;
        }

        .news-detail-container .news-content ul,
        .news-detail-container .news-content ol {
            padding-left: 1.5rem;
            margin-bottom: 1rem;
        }

        .news-detail-container .news-content blockquote {
            border-left: 4px solid var(--teal-mid);
            padding: 0.8rem 1.2rem;
            margin: 1rem 0;
            background: rgba(23,104,95,0.04);
            border-radius: 0 var(--radius-sm) var(--radius-sm) 0;
            color: #5B6C67;
        }

        /* ============================================================
           BACK BUTTON
           ============================================================ */
        .news-detail-container .btn-back {
            display: inline-flex;
            align-items: center;
            gap: 0.5rem;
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

        .news-detail-container .btn-back:hover {
            background: var(--teal-deep);
            transform: translateX(-3px);
            gap: 0.7rem;
            color: #ffffff;
        }

        /* ============================================================
           RESPONSIVE
           ============================================================ */
        @media (max-width: 767.98px) {
            .news-detail-container {
                padding: 1.5rem 1rem 3rem;
            }

            .news-detail-container .news-title {
                font-size: 1.8rem;
            }

            .news-detail-container .news-meta {
                font-size: 0.8rem;
                gap: 0.8rem;
            }

            .news-detail-container .news-content {
                font-size: 0.95rem;
                padding: 1.2rem 1.2rem;
            }

            .news-detail-container .news-image-wrapper {
                aspect-ratio: 4 / 3;
                border-radius: var(--radius-md);
            }
        }

        @media (max-width: 575.98px) {
            .news-detail-container .news-title {
                font-size: 1.5rem;
            }

            .news-detail-container .news-meta {
                flex-direction: column;
                gap: 0.5rem;
            }

            .news-detail-container .news-content {
                font-size: 0.9rem;
                padding: 1rem;
                line-height: 1.7;
                border-radius: var(--radius-sm);
            }

            .news-detail-container .btn-back {
                width: 100%;
                justify-content: center;
                padding: 0.7rem 1.2rem;
            }

            .breadcrumb-wrapper .breadcrumb {
                font-size: 0.75rem;
            }
        }
    </style>
</head>
<body>

<div class="news-detail-container">

    <!-- ========================================== -->
    <!-- BREADCRUMB -->
    <!-- ========================================== -->
    <div class="breadcrumb-wrapper">
        <ul class="breadcrumb">
            <li>
                <a href="/visit/index.php">
                    <i class="fas fa-home"></i> Home
                </a>
            </li>
            <li>
                <a href="news.php">News</a>
            </li>
            <li class="active">
                <?php echo htmlspecialchars(substr($d['judul'], 0, 50)); ?>
                <?php echo (strlen($d['judul']) > 50) ? '...' : ''; ?>
            </li>
        </ul>
    </div>

    <!-- ========================================== -->
    <!-- NEWS TITLE -->
    <!-- ========================================== -->
    <h1 class="news-title"><?php echo htmlspecialchars($d['judul']); ?></h1>

    <!-- ========================================== -->
    <!-- META INFO -->
    <!-- ========================================== -->
    <div class="news-meta">
        <span class="meta-item">
            <i class="fas fa-calendar-alt"></i>
            <?php echo date('d F Y', strtotime($d['created_at'])); ?>
        </span>
        <span class="meta-item">
            <i class="fas fa-clock"></i>
            <?php echo date('H:i', strtotime($d['created_at'])); ?>
        </span>
        <span class="meta-item">
            <i class="fas fa-eye"></i>
            <?php echo number_format($d['views'] ?? 0); ?> dilihat
        </span>
        <span class="meta-item">
            <i class="fas fa-user"></i>
            Admin
            <span class="badge-admin">Author</span>
        </span>
        <?php if(isset($_SESSION['id']) && $_SESSION['role'] == 'admin'): ?>
        <span class="meta-item">
            <a href="news_edit.php?id=<?php echo $d['id']; ?>" class="btn-edit">
                <i class="fas fa-edit"></i> Edit
            </a>
        </span>
        <?php endif; ?>
    </div>

    <!-- ========================================== -->
    <!-- NEWS IMAGE -->
    <!-- ========================================== -->
    <div class="news-image-wrapper">
        <?php if(!empty($d['gambar']) && file_exists("../uploads/news/" . $d['gambar'])): ?>
            <img 
                src="../uploads/news/<?php echo htmlspecialchars($d['gambar']); ?>" 
                alt="<?php echo htmlspecialchars($d['judul']); ?>"
                loading="lazy"
                onerror="this.style.display='none';this.parentElement.innerHTML='<div class=\'no-image-placeholder\'><i class=\'fas fa-image\'></i><span>Gambar tidak tersedia</span></div>';">
        <?php else: ?>
            <div class="no-image-placeholder">
                <i class="fas fa-newspaper"></i>
                <span>Tidak ada gambar</span>
            </div>
        <?php endif; ?>
    </div>

    <!-- ========================================== -->
    <!-- NEWS CONTENT -->
    <!-- ========================================== -->
    <div class="news-content">
        <?php 
        // Gunakan isi atau konten, dengan fallback
        $content = $d['isi'] ?? $d['konten'] ?? '';
        echo nl2br(htmlspecialchars($content));
        ?>
    </div>

    <!-- ========================================== -->
    <!-- BACK BUTTON -->
    <!-- ========================================== -->
    <a href="news.php" class="btn-back">
        <i class="fas fa-arrow-left"></i> Kembali ke Daftar News
    </a>

</div>

<?php
include "../includes/footer.php";
?>
</body>
</html>