<?php
include "../config/koneksi.php";
include "../includes/header.php";

// ============================================================
// FILTER HEALTH CLINIC (KATEGORI ID = 4 - sesuaikan dengan database)
// ============================================================
$kategori_id = 4; // ID untuk Health Clinic
$kategori_nama = 'Health Clinic';

$query = mysqli_query($conn,"
    SELECT business_directory.*, business_categories.nama_kategori
    FROM business_directory
    JOIN business_categories ON business_directory.kategori_id = business_categories.id
    WHERE business_categories.id = $kategori_id
    ORDER BY business_directory.nama_bisnis ASC
");

// ============================================================
// HITUNG STATISTIK
// ============================================================
$stat_total = mysqli_num_rows(mysqli_query($conn, "SELECT id FROM business_directory"));
$stat_kategori = mysqli_num_rows(mysqli_query($conn, "SELECT id FROM business_categories WHERE id = $kategori_id"));
$stat_bisnis = mysqli_num_rows($query);
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Health Clinic Directory Batam</title>
    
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
           DIRECTORY CONTAINER
           ============================================================ */
        .directory-container {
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

        .page-header .directory-label {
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
        .stats-card.card-kategori .stats-number { color: #2A7D6B; }
        .stats-card.card-bisnis .stats-number { color: var(--teal-mid); }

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

        .card-item .card-body .badge.badge-kategori {
            border: none;
            padding: 0.18rem 0.65rem;
            border-radius: 100px;
            font-weight: 600;
            font-size: 0.66rem;
            text-transform: uppercase;
            letter-spacing: 0.03em;
            background: #2A7D6B !important;
            color: #ffffff !important;
        }

        .card-item .card-body .badge.badge-lokasi {
            border: none;
            padding: 0.18rem 0.65rem;
            border-radius: 100px;
            font-weight: 600;
            font-size: 0.66rem;
            background: #f0f0ee !important;
            color: #5B6C67 !important;
        }

        .card-item .card-body .badge.badge-paket {
            border: none;
            padding: 0.18rem 0.65rem;
            border-radius: 100px;
            font-weight: 600;
            font-size: 0.6rem;
            text-transform: uppercase;
            letter-spacing: 0.03em;
            background: #fce4d6 !important;
            color: #C1632F !important;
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

        .card-item .card-body .card-footer .bisnis-info {
            font-family: var(--font-body);
            font-size: 0.78rem;
            font-weight: 600;
            color: #5B6C67;
        }

        .card-item .card-body .card-footer .bisnis-info i {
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
        .view-all-directory {
            text-align: center;
            margin-top: 1.5rem;
        }

        .view-all-directory .view-all-link {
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

        .view-all-directory .view-all-link:hover {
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
                grid-template-columns: repeat(3, 1fr);
            }
            .card-grid {
                grid-template-columns: repeat(2, 1fr);
            }
        }

        @media (max-width: 767.98px) {
            .directory-container {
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

<div class="directory-container">

    <!-- ========================================== -->
    <!-- PAGE HEADER (style index.php) -->
    <!-- ========================================== -->
    <div class="page-header">
        <span class="directory-label"><i class="fas fa-heartbeat"></i> Health Clinic</span>
        <h1>Klinik <span>Kesehatan</span></h1>
        <p class="subtitle">Direktori klinik dan layanan kesehatan terpercaya di Kota Batam</p>
        <div class="header-line"></div>
    </div>

    <!-- ========================================== -->
    <!-- STATISTICS -->
    <!-- ========================================== -->
    <!-- <div class="stats-grid">
        <div class="stats-card card-total">
            <span class="stats-number"><?php echo number_format($stat_total); ?></span>
            <span class="stats-label">Total Bisnis</span>
        </div>
        <div class="stats-card card-kategori">
            <span class="stats-number">Klinik</span>
            <span class="stats-label">Kategori</span>
        </div>
        <div class="stats-card card-bisnis">
            <span class="stats-number"><?php echo number_format($stat_bisnis); ?></span>
            <span class="stats-label">Jumlah Klinik</span>
        </div>
    </div> -->

    <!-- ========================================== -->
    <!-- DAFTAR HEALTH CLINIC -->
    <!-- ========================================== -->
    <?php if (mysqli_num_rows($query) > 0): ?>
    <div class="section-title">
        <h3>Daftar Klinik Kesehatan</h3>
        <div class="line"></div>
    </div>

    <div class="card-grid">
        <?php while ($bisnis = mysqli_fetch_assoc($query)):

            // --- Ambil Gambar ---
            $gambar = !empty($bisnis['gambar']) ? $bisnis['gambar'] : '';
            $image_path = "../uploads/business/" . $gambar;
            $image_exists = !empty($gambar) && file_exists($image_path);

            // --- Kategori ---
            $kategori_bisnis = !empty($bisnis['nama_kategori']) ? $bisnis['nama_kategori'] : 'Health Clinic';

            // --- Paket ---
            $paket = !empty($bisnis['paket']) ? $bisnis['paket'] : 'Free';
            $paket_class = strtolower($paket);

            // --- Lokasi ---
            $lokasi = !empty($bisnis['lokasi']) ? $bisnis['lokasi'] : '';

            // --- Status ---
            $status = !empty($bisnis['status']) ? strtolower($bisnis['status']) : '';

            // --- Deskripsi singkat ---
            $deskripsi = !empty($bisnis['deskripsi']) ? strip_tags($bisnis['deskripsi']) : '';
            $deskripsi = substr($deskripsi, 0, 100) . (strlen($deskripsi) > 100 ? '...' : '');
        ?>
        <div class="card-item">
            <div class="card-image-wrapper">
                <?php if ($image_exists): ?>
                    <img
                        src="../uploads/business/<?php echo htmlspecialchars($gambar); ?>"
                        alt="<?php echo htmlspecialchars($bisnis['nama_bisnis']); ?>"
                        loading="lazy"
                        onerror="this.style.display='none';this.parentElement.innerHTML='<div class=\'no-image-placeholder\'><i class=\'fas fa-heartbeat\'></i><span>Gambar tidak tersedia</span></div>';">
                <?php else: ?>
                    <div class="no-image-placeholder">
                        <i class="fas fa-heartbeat"></i>
                        <span>Tidak ada gambar</span>
                    </div>
                <?php endif; ?>
                <span class="card-badge">
                    <i class="fas fa-star"></i> Klinik
                </span>
            </div>
            <div class="card-body">
                <h5 class="card-title"><?php echo htmlspecialchars($bisnis['nama_bisnis']); ?></h5>
                <div class="card-meta">
                    <span class="badge badge-kategori">
                        <i class="fas fa-tag"></i> <?php echo htmlspecialchars($kategori_bisnis); ?>
                    </span>
                    <span class="badge badge-paket">
                        <i class="fas fa-<?php echo $paket_class == 'premium' ? 'crown' : ($paket_class == 'standar' ? 'star' : 'gift'); ?>"></i>
                        <?php echo htmlspecialchars($paket); ?>
                    </span>
                    <?php if(!empty($lokasi)): ?>
                    <span class="badge badge-lokasi">
                        <i class="fas fa-map-marker-alt"></i> <?php echo htmlspecialchars($lokasi); ?>
                    </span>
                    <?php endif; ?>
                </div>
                <?php if (!empty($deskripsi)): ?>
                <p class="card-desc">
                    <?php echo htmlspecialchars($deskripsi); ?>
                </p>
                <?php endif; ?>
                <div class="card-footer">
                    <span class="bisnis-info">
                        <i class="fas fa-<?php echo $status == 'active' || $status == 'aktif' ? 'check-circle' : 'clock'; ?>"></i>
                        <?php echo $status == 'active' || $status == 'aktif' ? 'Aktif' : 'Pending'; ?>
                    </span>
                    <a href="detail.php?id=<?php echo (int)$bisnis['id']; ?>" class="btn-detail">
                        Detail <i class="fas fa-arrow-right"></i>
                    </a>
                </div>
            </div>
        </div>
        <?php endwhile; ?>
    </div>

    <!-- Tombol Lihat Semua -->
    <div class="view-all-directory">
        <a href="../directory/index.php" class="view-all-link">
            Lihat Semua Bisnis <i class="fas fa-arrow-right"></i>
        </a>
    </div>

    <?php else: ?>

    <!-- ========================================== -->
    <!-- EMPTY STATE -->
    <!-- ========================================== -->
    <div class="empty-state">
        <span class="empty-icon">🏥</span>
        <h3>Belum ada klinik</h3>
        <p>Belum ada klinik yang terdaftar saat ini. Silakan cek kembali nanti.</p>
        <a href="../directory/index.php" class="btn-back">
            <i class="fas fa-home"></i>
            Kembali ke Beranda
        </a>
    </div>
    <?php endif; ?>

</div>

<?php include "../includes/footer.php"; ?>
</body>
</html>