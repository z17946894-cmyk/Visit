<?php
session_start();
include "../config/koneksi.php";

// ========================================== //
// CEK AKSES (opsional - bisa dihapus jika ingin public)
// ========================================== //
// if (!isset($_SESSION['id'])) {
//     header("Location: ../loginn.php");
//     exit;
// }

// ========================================== //
// AMBIL DATA GUIDE
// ========================================== //
if (!isset($_GET['id']) || empty($_GET['id'])) {
    header("Location: guide.php");
    exit;
}

$guide_id = (int)$_GET['id'];

// Ambil data guide
$query = mysqli_query($conn, "
    SELECT * FROM guides WHERE id = '$guide_id'
");

if (mysqli_num_rows($query) == 0) {
    echo "<script>alert('Guide tidak ditemukan!'); window.location='guide.php';</script>";
    exit;
}

$guide = mysqli_fetch_array($query);

// Update views
mysqli_query($conn, "UPDATE guides SET views = views + 1 WHERE id = '$guide_id'");

include "../includes/header.php";
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo htmlspecialchars($guide['judul']); ?> - VISIT Batam</title>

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
        .breadcrumb .current { color: var(--text-soft); }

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
            aspect-ratio: 16 / 10;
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

        .badge-wisata   { background: var(--sea-foam); color: var(--teal-deep); }
        .badge-kuliner  { background: #FDE7DE; color: var(--coral-deep); }
        .badge-budaya   { background: #E7E4F7; color: #4B3F9E; }
        .badge-activity { background: #FCE2EE; color: #9D174D; }
        .badge-sejarah  { background: #FDF1D3; color: #7A5A00; }
        .badge-default  { background: var(--sand-dim); color: var(--ink); }
        .badge-views    { background: var(--sand-dim); color: var(--text-soft); }
        .badge-location { background: var(--sand-dim); color: var(--ink); }

        .post-title {
            font-family: var(--font-display);
            font-size: clamp(1.7rem, 3vw, 2.3rem);
            font-weight: 600;
            line-height: 1.2;
            color: var(--ink);
            margin-bottom: 6px;
        }

        .post-location {
            font-size: 0.92rem;
            color: var(--text-soft);
            margin-bottom: 1.4rem;
        }

        .post-location i { color: var(--teal-mid); margin-right: 6px; }

        .post-desc {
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

        .btn-back { background: var(--sand); color: var(--text-soft); border-color: var(--line); }
        .btn-back:hover { color: var(--ink); background: var(--sand-dim); }

        .btn-edit { background: var(--gold); color: #3a2c00; }
        .btn-edit:hover { background: #d9a400; box-shadow: var(--shadow-card-lift); }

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

        .info-sidebar, .stats-card { padding: 1.5rem 1.6rem; }

        .info-sidebar h5,
        .stats-card h5 {
            font-family: var(--font-display);
            font-size: 1rem;
            font-weight: 600;
            margin: 0 0 12px 0;
            padding-bottom: 10px;
            border-bottom: 1px solid var(--line);
            display: flex;
            align-items: center;
            gap: 8px;
        }

        .info-sidebar h5 i,
        .stats-card h5 i { color: var(--teal-mid); }

        .info-sidebar .info-item {
            display: flex;
            align-items: center;
            gap: 12px;
            padding: 10px 0;
            border-bottom: 1px solid var(--line);
        }

        .info-sidebar .info-item:last-child { border-bottom: none; }

        .info-sidebar .info-item .icon {
            width: 34px;
            height: 34px;
            flex-shrink: 0;
            border-radius: 50%;
            background: var(--sand);
            display: flex;
            align-items: center;
            justify-content: center;
            color: var(--teal-mid);
            font-size: 0.82rem;
        }

        .info-sidebar .info-item .content { flex: 1; min-width: 0; }

        .info-sidebar .info-item .label {
            font-size: 0.63rem;
            color: var(--text-soft);
            text-transform: uppercase;
            font-weight: 700;
            letter-spacing: 0.4px;
            display: block;
            margin-bottom: 2px;
        }

        .info-sidebar .info-item .value {
            font-size: 0.85rem;
            color: var(--ink);
            font-weight: 700;
            word-break: break-word;
        }

        .info-sidebar .info-item .value small {
            font-weight: 400;
            color: var(--text-soft);
            font-size: 0.75rem;
        }

        .info-sidebar .info-item .value.mono {
            font-size: 0.74rem;
            font-weight: 500;
            word-break: break-all;
        }

        /* STATS CARD */
        .stats-grid-small {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 10px;
        }

        .stats-item {
            text-align: center;
            padding: 14px 8px;
            background: var(--sand);
            border-radius: var(--radius-sm);
        }

        .stats-item .number {
            font-family: var(--font-display);
            font-size: 1.5rem;
            font-weight: 700;
            color: var(--ink);
        }

        .stats-item .label { font-size: 0.72rem; color: var(--text-soft); display: block; margin-top: 3px; }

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
            .stats-grid-small { grid-template-columns: 1fr 1fr; }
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
        <a href="guide.php">Guide & Wisata</a>
        <span class="separator">›</span>
        <span class="current"><?php echo htmlspecialchars(substr($guide['judul'], 0, 40)) . (strlen($guide['judul']) > 40 ? '...' : ''); ?></span>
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
                    <?php if (!empty($guide['gambar']) && file_exists("../uploads/guides/" . $guide['gambar'])): ?>
                        <img src="../uploads/guides/<?php echo htmlspecialchars($guide['gambar']); ?>" 
                             alt="<?php echo htmlspecialchars($guide['judul']); ?>"
                             onerror="this.src='../uploads/guides/default.jpg'">
                    <?php else: ?>
                        <div class="no-image">
                            <i class="fas fa-image"></i>
                            <span>Tidak ada foto</span>
                        </div>
                    <?php endif; ?>
                </div>
            </div>

            <!-- INFO CARD -->
            <div class="card info-card reveal" style="animation-delay:.06s">
                <!-- Badges -->
                <div class="badge-top">
                    <?php 
                        $kategori_lower = strtolower($guide['kategori']);
                        $badge_class = 'badge-default';
                        $icon_class = 'tag';
                        
                        if($kategori_lower == 'wisata') {
                            $badge_class = 'badge-wisata';
                            $icon_class = 'umbrella-beach';
                        } elseif($kategori_lower == 'kuliner') {
                            $badge_class = 'badge-kuliner';
                            $icon_class = 'utensils';
                        } elseif($kategori_lower == 'budaya') {
                            $badge_class = 'badge-budaya';
                            $icon_class = 'landmark';
                        } elseif($kategori_lower == 'activity') {
                            $badge_class = 'badge-activity';
                            $icon_class = 'running';
                        } elseif($kategori_lower == 'sejarah') {
                            $badge_class = 'badge-sejarah';
                            $icon_class = 'monument';
                        }
                    ?>
                    <span class="badge-status <?php echo $badge_class; ?>">
                        <i class="fas fa-<?php echo $icon_class; ?>"></i>
                        <?php echo htmlspecialchars($guide['kategori']); ?>
                    </span>
                    
                    <span class="badge-status badge-views">
                        <i class="fas fa-eye"></i>
                        <?php echo number_format($guide['views'] ?? 0); ?> dilihat
                    </span>

                    <?php if (!empty($guide['lokasi'])): ?>
                        <span class="badge-status badge-location">
                            <i class="fas fa-map-marker-alt"></i>
                            <?php echo htmlspecialchars($guide['lokasi']); ?>
                        </span>
                    <?php endif; ?>
                </div>

                <!-- Title -->
                <h1 class="post-title"><?php echo htmlspecialchars($guide['judul']); ?></h1>
                
                <!-- Location -->
                <?php if (!empty($guide['lokasi'])): ?>
                    <div class="post-location">
                        <i class="fas fa-map-marker-alt"></i>
                        <?php echo htmlspecialchars($guide['lokasi']); ?>
                    </div>
                <?php endif; ?>

                <!-- Description -->
                <div class="post-desc">
                    <?php echo nl2br(htmlspecialchars($guide['isi'] ?? 'Tidak ada deskripsi')); ?>
                </div>

                <!-- Meta Info -->
                <div class="meta-grid">
                    <div class="meta-item">
                        <span class="icon">📅</span>
                        <div>
                            <div class="label">Diposting</div>
                            <div class="value"><?php echo date('d M Y', strtotime($guide['created_at'] ?? date('Y-m-d'))); ?></div>
                        </div>
                    </div>
                    
                    <div class="meta-item">
                        <span class="icon">🕐</span>
                        <div>
                            <div class="label">Waktu</div>
                            <div class="value"><?php echo date('H:i', strtotime($guide['created_at'] ?? date('Y-m-d H:i:s'))); ?></div>
                        </div>
                    </div>
                    
                    <div class="meta-item">
                        <span class="icon">👁️</span>
                        <div>
                            <div class="label">Dilihat</div>
                            <div class="value"><?php echo number_format($guide['views'] ?? 0); ?> kali</div>
                        </div>
                    </div>

                    <div class="meta-item">
                        <span class="icon">🔗</span>
                        <div>
                            <div class="label">Slug</div>
                            <div class="value"><?php echo htmlspecialchars($guide['slug'] ?? '-'); ?></div>
                        </div>
                    </div>
                </div>

                <!-- Action Buttons -->
                <div class="action-buttons">
                    <!-- Edit (untuk admin) -->
                    <?php if (isset($_SESSION['role']) && $_SESSION['role'] == 'admin'): ?>
                        <a href="guide_edit.php?id=<?php echo $guide['id']; ?>" class="btn btn-edit">
                            <i class="fas fa-edit"></i> Edit Guide
                        </a>
                    <?php endif; ?>

                    <!-- Share -->
                    <button onclick="shareGuide()" class="btn btn-share">
                        <i class="fas fa-share-alt"></i> Bagikan
                    </button>

                    <!-- Kembali -->
                    <a href="guide.php" class="btn btn-back">
                        <i class="fas fa-arrow-left"></i> Kembali
                    </a>
                </div>
            </div>

        </div>

        <!-- ========================================== -->
        <!-- RIGHT SIDEBAR -->
        <!-- ========================================== -->
        <div class="detail-right">

            <!-- INFO SIDEBAR -->
            <div class="card info-sidebar reveal" style="animation-delay:.1s">
                <h5><i class="fas fa-info-circle"></i> Informasi Guide</h5>
                
                <div class="info-item">
                    <div class="icon"><i class="fas fa-hashtag"></i></div>
                    <div class="content">
                        <span class="label">ID Guide</span>
                        <span class="value">#<?php echo $guide['id']; ?></span>
                    </div>
                </div>
                
                <div class="info-item">
                    <div class="icon"><i class="fas fa-tag"></i></div>
                    <div class="content">
                        <span class="label">Kategori</span>
                        <span class="value"><?php echo htmlspecialchars($guide['kategori']); ?></span>
                    </div>
                </div>
                
                <?php if (!empty($guide['lokasi'])): ?>
                <div class="info-item">
                    <div class="icon"><i class="fas fa-map-marker-alt"></i></div>
                    <div class="content">
                        <span class="label">Lokasi</span>
                        <span class="value"><?php echo htmlspecialchars($guide['lokasi']); ?></span>
                    </div>
                </div>
                <?php endif; ?>
                
                <div class="info-item">
                    <div class="icon"><i class="fas fa-calendar-alt"></i></div>
                    <div class="content">
                        <span class="label">Dibuat</span>
                        <span class="value">
                            <?php echo date('d F Y', strtotime($guide['created_at'] ?? date('Y-m-d'))); ?>
                            <small>pukul <?php echo date('H:i', strtotime($guide['created_at'] ?? date('Y-m-d H:i:s'))); ?></small>
                        </span>
                    </div>
                </div>
                
                <div class="info-item">
                    <div class="icon"><i class="fas fa-link"></i></div>
                    <div class="content">
                        <span class="label">URL Slug</span>
                        <span class="value mono">
                            <?php echo htmlspecialchars($guide['slug'] ?? '-'); ?>
                        </span>
                    </div>
                </div>
            </div>

            <!-- STATS CARD -->
            <div class="card stats-card reveal" style="animation-delay:.15s">
                <h5><i class="fas fa-chart-bar"></i> Statistik</h5>
                <div class="stats-grid-small">
                    <div class="stats-item">
                        <div class="number"><?php echo number_format($guide['views'] ?? 0); ?></div>
                        <span class="label">👁️ Dilihat</span>
                    </div>
                    <div class="stats-item">
                        <div class="number"><?php echo date('d', strtotime($guide['created_at'] ?? date('Y-m-d'))); ?></div>
                        <span class="label">📅 Tanggal</span>
                    </div>
                </div>
            </div>

        </div>

    </div>

</div>

<!-- ========================================== -->
<!-- SCRIPTS -->
<!-- ========================================== -->
<script>
    // ========================================== //
    // SHARE FUNCTION
    // ========================================== //
    function shareGuide() {
        if (navigator.share) {
            navigator.share({
                title: '<?php echo htmlspecialchars($guide['judul']); ?>',
                text: '<?php echo htmlspecialchars($guide['judul']); ?> - Guide Wisata VISIT Batam',
                url: window.location.href
            }).catch(() => {});
        } else {
            // Fallback - copy link
            const url = window.location.href;
            navigator.clipboard.writeText(url).then(() => {
                alert('Link guide telah disalin ke clipboard!');
            }).catch(() => {
                // Manual copy
                const textarea = document.createElement('textarea');
                textarea.value = url;
                document.body.appendChild(textarea);
                textarea.select();
                document.execCommand('copy');
                document.body.removeChild(textarea);
                alert('Link guide telah disalin ke clipboard!');
            });
        }
    }
</script>

<?php include "../includes/footer.php"; ?>
</body>
</html>