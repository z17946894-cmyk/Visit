<?php
session_start();
include "../config/koneksi.php";

// ========================================== //
// CEK AKSES - HARUS SEBELUM INCLUDE HEADER
// ========================================== //
if (!isset($_SESSION['id'])) {
    header("Location: ../loginn.php");
    exit;
}

// ========================================== //
// AMBIL ID EVENT
// ========================================== //
if (!isset($_GET['id']) || empty($_GET['id'])) {
    header("Location: index.php");
    exit;
}

$event_id = (int)$_GET['id'];
$user_id = $_SESSION['id'];

// ========================================== //
// AMBIL DATA EVENT
// ========================================== //
$query = mysqli_query($conn, "
    SELECT e.* 
    FROM events e
    WHERE e.id = '$event_id'
");

if (mysqli_num_rows($query) == 0) {
    echo "<script>alert('Event tidak ditemukan!'); window.location='index.php';</script>";
    exit;
}

$event = mysqli_fetch_array($query);

// ========================================== //
// UPDATE VIEWS
// ========================================== //
mysqli_query($conn, "UPDATE events SET views = views + 1 WHERE id = '$event_id'");

// ========================================== //
// CEK FAVORIT
// ========================================== //
$is_favorite = false;
$fav_check = mysqli_query($conn, "
    SELECT * FROM event_favorites 
    WHERE event_id = '$event_id' AND user_id = '$user_id'
");
if (mysqli_num_rows($fav_check) > 0) {
    $is_favorite = true;
}

// ========================================== //
// PROSES FAVORIT
// ========================================== //
if (isset($_GET['action']) && $_GET['action'] == 'favorite') {
    if ($is_favorite) {
        mysqli_query($conn, "
            DELETE FROM event_favorites 
            WHERE event_id = '$event_id' AND user_id = '$user_id'
        ");
    } else {
        mysqli_query($conn, "
            INSERT INTO event_favorites (event_id, user_id) 
            VALUES ('$event_id', '$user_id')
        ");
    }
    header("Location: event_detail.php?id=$event_id");
    exit;
}

// ========================================== //
// INCLUDE HEADER SETELAH SEMUA REDIRECT
// ========================================== //
include "../includes/header.php";
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Detail Event - <?php echo htmlspecialchars($event['nama_event']); ?></title>

    <!-- Font Awesome -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">

    <!-- Google Fonts -->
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

        .badge-row { display: flex; gap: 10px; flex-wrap: wrap; margin-bottom: 1rem; }

        .badge-status {
            padding: 5px 14px;
            border-radius: 20px;
            font-size: 0.66rem;
            font-weight: 700;
            letter-spacing: 0.4px;
            text-transform: uppercase;
        }

        .badge-upcoming { background: #E5F5EA; color: #276749; }
        .badge-ongoing  { background: #FDF6DA; color: #975a16; }
        .badge-finished { background: #FBE7E7; color: #9b2c2c; }
        .badge-premium  { background: #FDF1D3; color: #7a5a00; }
        .badge-free     { background: var(--sea-foam); color: var(--teal-deep); }

        .event-title {
            font-family: var(--font-display);
            font-size: clamp(1.7rem, 3vw, 2.3rem);
            font-weight: 600;
            line-height: 1.2;
            color: var(--ink);
            margin-bottom: 1.4rem;
        }

        .section-eyebrow {
            font-size: 0.7rem;
            font-weight: 700;
            letter-spacing: 1px;
            text-transform: uppercase;
            color: var(--teal-mid);
            margin-bottom: 10px;
        }

        .event-desc {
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
        .meta-item .value { font-size: 0.86rem; color: var(--ink); font-weight: 700; }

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

        .price-card {
            padding: 1.8rem;
            text-align: left;
        }

        .price-card .label {
            font-size: 0.68rem;
            font-weight: 700;
            letter-spacing: 0.5px;
            text-transform: uppercase;
            color: var(--text-soft);
            margin-bottom: 8px;
        }

        .price-card .event-price {
            font-family: var(--font-display);
            font-size: 2rem;
            font-weight: 600;
            color: var(--ink);
            margin-bottom: 1.3rem;
        }

        .price-card .btn-share { width: 100%; justify-content: center; padding: 12px 22px; margin-bottom: 10px; }
        .price-card .btn-favorite { width: 100%; justify-content: center; }

        .details-card,
        .tips-card { padding: 1.5rem 1.6rem; }

        .details-card h5,
        .tips-card h5 {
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
           RESPONSIVE
           ============================================================ */
        @media (max-width: 991.98px) {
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
        }
    </style>
</head>
<body>

<?php
    $today = date('Y-m-d');
    if ($event['tanggal'] > $today) {
        $status_class = 'badge-upcoming';
        $status_text = '📅 Akan Datang';
    } elseif ($event['tanggal'] == $today) {
        $status_class = 'badge-ongoing';
        $status_text = '🟢 Berlangsung';
    } else {
        $status_class = 'badge-finished';
        $status_text = '✅ Selesai';
    }
?>

<div class="detail-container">

    <!-- BREADCRUMB -->
    <div class="breadcrumb">
        <a href="../index.php"><i class="fas fa-home"></i> Home</a>
        <span class="separator">›</span>
        <a href="index.php">Events</a>
        <span class="separator">›</span>
        <span class="current"><?php echo htmlspecialchars(substr($event['nama_event'], 0, 40)) . (strlen($event['nama_event']) > 40 ? '...' : ''); ?></span>
    </div>

    <div class="detail-grid">

        <!-- LEFT -->
        <div class="detail-left">

            <!-- GALLERY CARD -->
            <div class="card gallery-card reveal">
                <div class="gallery-main">
                    <?php if (!empty($event['gambar']) && file_exists("../uploads/events/" . $event['gambar'])): ?>
                        <img src="../uploads/events/<?php echo htmlspecialchars($event['gambar']); ?>"
                             alt="<?php echo htmlspecialchars($event['nama_event']); ?>"
                             loading="lazy"
                             onerror="this.src='../uploads/events/default.jpg'; this.parentElement.innerHTML='<div class=\'no-image\'><i class=\'fas fa-calendar-alt\'></i><span>Tidak ada gambar</span></div>';">
                    <?php else: ?>
                        <div class="no-image">
                            <i class="fas fa-calendar-alt"></i>
                            <span>Tidak ada gambar</span>
                        </div>
                    <?php endif; ?>
                </div>
            </div>

            <!-- INFO CARD -->
            <div class="card info-card reveal" style="animation-delay:.06s">
                <div class="badge-row">
                    <span class="badge-status <?php echo $status_class; ?>"><?php echo $status_text; ?></span>
                    <?php if ($event['harga'] == 0): ?>
                        <span class="badge-status badge-free">🎉 Gratis</span>
                    <?php else: ?>
                        <span class="badge-status badge-premium">⭐ Berbayar</span>
                    <?php endif; ?>
                </div>

                <h1 class="event-title"><?php echo htmlspecialchars($event['nama_event']); ?></h1>

                <div class="section-eyebrow">Tentang Event</div>
                <div class="event-desc"><?php echo nl2br(htmlspecialchars($event['deskripsi'] ?? 'Tidak ada deskripsi')); ?></div>

                <div class="meta-grid">
                    <div class="meta-item">
                        <span class="icon">📅</span>
                        <div>
                            <div class="label">Tanggal</div>
                            <div class="value"><?php echo date('d M Y', strtotime($event['tanggal'])); ?></div>
                        </div>
                    </div>
                    <div class="meta-item">
                        <span class="icon">🕐</span>
                        <div>
                            <div class="label">Waktu</div>
                            <div class="value"><?php echo date('H:i', strtotime($event['tanggal'])); ?> WIB</div>
                        </div>
                    </div>
                    <div class="meta-item">
                        <span class="icon">📍</span>
                        <div>
                            <div class="label">Lokasi</div>
                            <div class="value"><?php echo htmlspecialchars($event['lokasi'] ?? 'Online'); ?></div>
                        </div>
                    </div>
                    <div class="meta-item">
                        <span class="icon">👁️</span>
                        <div>
                            <div class="label">Dilihat</div>
                            <div class="value"><?php echo number_format($event['views'] ?? 0); ?> kali</div>
                        </div>
                    </div>
                </div>

                <div class="action-buttons">
                    <a href="?id=<?php echo $event_id; ?>&action=favorite"
                       class="btn btn-favorite <?php echo $is_favorite ? 'active' : ''; ?>">
                        <?php echo $is_favorite ? '❤️' : '🤍'; ?>
                        <?php echo $is_favorite ? 'Favorit' : 'Tambah Favorit'; ?>
                    </a>
                    <button onclick="shareEvent()" class="btn btn-share">
                        <i class="fas fa-share-alt"></i> Bagikan
                    </button>
                    <a href="index.php" class="btn btn-back">← Kembali</a>
                </div>
            </div>

        </div>

        <!-- RIGHT -->
        <div class="detail-right">

            <!-- PRICE CARD -->
            <div class="card price-card reveal" style="animation-delay:.1s">
                <div class="label">Harga Tiket</div>
                <div class="event-price">
                    <?php if ($event['harga'] == 0): ?>
                        Gratis
                    <?php else: ?>
                        Rp <?php echo number_format($event['harga'], 0, ',', '.'); ?>
                    <?php endif; ?>
                </div>
                <button onclick="shareEvent()" class="btn btn-share">
                    <i class="fas fa-share-alt"></i> Bagikan Event
                </button>
                <a href="?id=<?php echo $event_id; ?>&action=favorite"
                   class="btn btn-favorite <?php echo $is_favorite ? 'active' : ''; ?>">
                    <?php echo $is_favorite ? '❤️' : '🤍'; ?>
                    <?php echo $is_favorite ? 'Favorit' : 'Tambah Favorit'; ?>
                </a>
            </div>

            <!-- DETAILS CARD -->
            <div class="card details-card reveal" style="animation-delay:.15s">
                <h5>📋 Informasi Event</h5>
                <div class="detail-list">
                    <div class="item">
                        <i class="fas fa-calendar-day"></i>
                        <span class="detail-label">Tanggal Event</span>
                        <span class="detail-value"><?php echo date('d M Y', strtotime($event['tanggal'])); ?></span>
                    </div>
                    <div class="item">
                        <i class="fas fa-clock"></i>
                        <span class="detail-label">Waktu</span>
                        <span class="detail-value"><?php echo date('H:i', strtotime($event['tanggal'])); ?> WIB</span>
                    </div>
                    <div class="item">
                        <i class="fas fa-map-marker-alt"></i>
                        <span class="detail-label">Lokasi</span>
                        <span class="detail-value"><?php echo htmlspecialchars($event['lokasi'] ?? 'Online'); ?></span>
                    </div>
                    <div class="item">
                        <i class="fas fa-ticket-alt"></i>
                        <span class="detail-label">Harga Tiket</span>
                        <span class="detail-value">
                            <?php echo $event['harga'] == 0 ? '🎫 Gratis' : 'Rp ' . number_format($event['harga'], 0, ',', '.'); ?>
                        </span>
                    </div>
                    <div class="item">
                        <i class="fas fa-calendar-plus"></i>
                        <span class="detail-label">Dibuat Pada</span>
                        <span class="detail-value"><?php echo date('d M Y', strtotime($event['created_at'] ?? date('Y-m-d'))); ?></span>
                    </div>
                    <div class="item">
                        <i class="fas fa-user-shield"></i>
                        <span class="detail-label">Diselenggarakan Oleh</span>
                        <span class="detail-value">Admin</span>
                    </div>
                </div>
            </div>

            <!-- TIPS CARD -->
            <div class="card tips-card reveal" style="animation-delay:.2s">
                <h5>💡 Tips Mengikuti Event</h5>
                <div class="detail-list">
                    <div class="item">
                        <i class="fas fa-clock"></i>
                        <span class="detail-label">Datang Tepat Waktu</span>
                        <span class="detail-value">⏰</span>
                    </div>
                    <div class="item">
                        <i class="fas fa-users"></i>
                        <span class="detail-label">Bawa Teman</span>
                        <span class="detail-value">👥</span>
                    </div>
                    <div class="item">
                        <i class="fas fa-share-alt"></i>
                        <span class="detail-label">Bagikan Ke Teman</span>
                        <span class="detail-value">📤</span>
                    </div>
                </div>
            </div>

        </div>

    </div>

</div>

<script>
function shareEvent() {
    if (navigator.share) {
        navigator.share({
            title: '<?php echo htmlspecialchars($event['nama_event']); ?>',
            text: 'Bergabunglah di event ini!',
            url: window.location.href
        }).catch(() => {});
    } else {
        const dummy = document.createElement('input');
        dummy.value = window.location.href;
        document.body.appendChild(dummy);
        dummy.select();
        document.execCommand('copy');
        document.body.removeChild(dummy);
        alert('Link event berhasil disalin!');
    }
}
</script>

<?php include "../includes/footer.php"; ?>
</body>
</html>