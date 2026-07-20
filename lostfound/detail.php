<?php
session_start();
include "../config/koneksi.php";
include "../includes/header.php";

// ============================================================
// HELPER: Normalisasi nilai jenis
// ============================================================
function normalizeJenis($jenis) {
    $j = strtolower(trim($jenis));
    if (in_array($j, ['hilang', 'lost'])) return 'hilang';
    if (in_array($j, ['ketemu', 'ditemukan', 'found'])) return 'ditemukan';
    return 'unknown';
}

// ============================================================
// AMBIL ID DARI URL
// ============================================================
$id = isset($_GET['id']) ? intval($_GET['id']) : 0;

if($id == 0) {
    echo "<div class='container mt-5'><div class='alert alert-danger'>ID tidak valid</div></div>";
    include "../includes/footer.php";
    exit;
}

// ============================================================
// QUERY UNTUK MENGAMBIL DATA DARI LOST_FOUND
// ============================================================
$query = "SELECT 
    lf.*,
    u.nama_lengkap,
    u.email,
    u.no_hp,
    u.foto as foto_profile
FROM lost_found lf
LEFT JOIN users u ON lf.user_id = u.id
WHERE lf.id = '$id' AND lf.status = 'approved'";

$result = mysqli_query($conn, $query);

if(mysqli_num_rows($result) == 0) {
    echo "<div class='container mt-5'>
            <div class='alert alert-warning'>
                <i class='fas fa-exclamation-triangle'></i> 
                Laporan tidak ditemukan atau belum disetujui
            </div>
            <a href='index.php' class='btn btn-primary'>Kembali ke Lost & Found</a>
          </div>";
    include "../includes/footer.php";
    exit;
}

$data = mysqli_fetch_array($result);

// ============================================================
// NORMALISASI JENIS
// ============================================================
$norm = normalizeJenis($data['jenis']);
if ($norm === 'hilang') {
    $jenis_text = 'Hilang';
    $jenis_label = 'HILANG';
    $badge_class = 'badge-hilang';
    $badge_icon = 'fa-circle-exclamation';
    $status_text = 'Laporan Hilang';
    $alert_class = 'alert-danger';
    $alert_icon = 'fa-exclamation-triangle';
    $alert_title = '⚠️ Barang Ini Hilang!';
    $alert_desc = 'Barang yang dilaporkan masih hilang. Jika Anda menemukan barang ini, silahkan hubungi pelapor.';
    $status_badge_text = '🔴 Masih Hilang';
    $color_primary = '#dc3545';
    $color_light = '#fde8e8';
} elseif ($norm === 'ditemukan') {
    $jenis_text = 'Ditemukan';
    $jenis_label = 'DITEMUKAN';
    $badge_class = 'badge-ditemukan';
    $badge_icon = 'fa-circle-check';
    $status_text = 'Laporan Ditemukan';
    $alert_class = 'alert-success';
    $alert_icon = 'fa-check-circle';
    $alert_title = '✅ Barang Ini Telah Ditemukan!';
    $alert_desc = 'Barang yang dilaporkan telah ditemukan. Jika Anda pemilik barang, silahkan hubungi pelapor.';
    $status_badge_text = '🟢 Sudah Ditemukan';
    $color_primary = '#28a745';
    $color_light = '#e8f5e9';
} else {
    $jenis_text = 'Unknown';
    $jenis_label = 'UNKNOWN';
    $badge_class = 'badge-unknown';
    $badge_icon = 'fa-question-circle';
    $status_text = 'Laporan Unknown';
    $alert_class = 'alert-secondary';
    $alert_icon = 'fa-question-circle';
    $alert_title = '❓ Status Tidak Diketahui';
    $alert_desc = 'Status laporan ini tidak diketahui. Silahkan hubungi admin.';
    $status_badge_text = '❓ Tidak Diketahui';
    $color_primary = '#6c757d';
    $color_light = '#e2e3e5';
}

// ============================================================
// PROSES GAMBAR
// ============================================================
$gambar_list = !empty($data['gambar']) ? explode(",", $data['gambar']) : [];
$gambar_list = array_map('trim', $gambar_list);
$gambar_utama = !empty($gambar_list[0]) ? $gambar_list[0] : '';

// ============================================================
// FORMAT TANGGAL
// ============================================================
$tanggal_dibuat = date('d F Y H:i', strtotime($data['created_at']));
$tanggal_kejadian = !empty($data['tanggal']) ? date('d F Y', strtotime($data['tanggal'])) : '-';

// ============================================================
// KONTAK
// ============================================================
$kontak = !empty($data['kontak']) ? $data['kontak'] : ($data['no_hp'] ?? '');
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo htmlspecialchars($data['judul']); ?> - Lost & Found Batam</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        /* ============================================ */
        /* ROOT VARIABLES */
        /* ============================================ */
        :root {
            --primary: #f7971e;
            --primary-dark: #d4850a;
            --primary-light: #fbbf59;
            --success: #00b894;
            --danger: #e17055;
            --warning: #fdcb6e;
            --shadow: 0 4px 20px rgba(0,0,0,0.08);
            --radius: 16px;
            --transition: all 0.3s cubic-bezier(0.4, 0, 0.2, 1);
            --bg: #f4f6f9;
            --ink: #1a1a1a;
            --ink-soft: #6b6b63;
            --line: #e8e8e8;
            --surface: #ffffff;
        }

        /* ============================================ */
        /* DETAIL PAGE */
        /* ============================================ */
        .detail-container {
            max-width: 1200px;
            margin: 30px auto;
            padding: 0 20px;
        }

        /* ============================================ */
        /* BREADCRUMB */
        /* ============================================ */
        .breadcrumb {
            display: flex;
            align-items: center;
            gap: 8px;
            font-size: 14px;
            color: #718096;
            margin-bottom: 25px;
            flex-wrap: wrap;
        }

        .breadcrumb a {
            color: var(--primary);
            text-decoration: none;
            font-weight: 500;
        }

        .breadcrumb a:hover {
            text-decoration: underline;
        }

        .breadcrumb .separator {
            color: #cbd5e0;
        }

        .breadcrumb .current {
            color: #2d3748;
        }

        /* ============================================ */
        /* GRID */
        /* ============================================ */
        .detail-grid {
            display: grid;
            grid-template-columns: 1fr 380px;
            gap: 30px;
        }

        /* ============================================ */
        /* LEFT CONTENT */
        /* ============================================ */
        .detail-left {
            display: flex;
            flex-direction: column;
            gap: 25px;
        }

        /* ============================================ */
        /* STATUS ALERT */
        /* ============================================ */
        .status-alert {
            padding: 1.2rem 1.8rem;
            border-radius: var(--radius);
            display: flex;
            align-items: center;
            gap: 1.2rem;
            box-shadow: var(--shadow);
            animation: slideDown 0.5s ease;
        }

        @keyframes slideDown {
            from {
                opacity: 0;
                transform: translateY(-16px);
            }
            to {
                opacity: 1;
                transform: translateY(0);
            }
        }

        .status-alert.alert-success {
            background: #e8f5e9;
            border-left: 5px solid #28a745;
        }

        .status-alert.alert-danger {
            background: #fde8e8;
            border-left: 5px solid #dc3545;
        }

        .status-alert.alert-secondary {
            background: #f0f0f0;
            border-left: 5px solid #6c757d;
        }

        .status-alert .alert-icon {
            font-size: 2.2rem;
            flex-shrink: 0;
            width: 48px;
            text-align: center;
        }

        .status-alert .alert-content {
            flex: 1;
        }

        .status-alert .alert-content .alert-title {
            font-size: 1.1rem;
            font-weight: 700;
            margin: 0 0 0.15rem 0;
            color: var(--ink);
        }

        .status-alert .alert-content .alert-desc {
            font-size: 0.9rem;
            margin: 0;
            color: var(--ink-soft);
            line-height: 1.5;
        }

        .status-alert .alert-badge {
            display: inline-block;
            padding: 0.35rem 1.2rem;
            border-radius: 30px;
            font-weight: 700;
            font-size: 0.8rem;
            text-transform: uppercase;
            letter-spacing: 0.5px;
            flex-shrink: 0;
            background: var(--surface);
            color: var(--ink);
            box-shadow: 0 2px 8px rgba(0,0,0,0.06);
        }

        .status-alert .alert-badge.badge-hilang {
            color: #dc3545;
        }

        .status-alert .alert-badge.badge-ditemukan {
            color: #28a745;
        }

        .status-alert .alert-badge.badge-unknown {
            color: #6c757d;
        }

        /* ============================================ */
        /* IMAGE GALLERY */
        /* ============================================ */
        .gallery-container {
            background: #fff;
            border-radius: var(--radius);
            box-shadow: var(--shadow);
            overflow: hidden;
            padding: 20px;
        }

        .gallery-main {
            width: 100%;
            height: 420px;
            background: #f7fafc;
            border-radius: 12px;
            overflow: hidden;
            display: flex;
            align-items: center;
            justify-content: center;
            position: relative;
        }

        .gallery-main img {
            width: 100%;
            height: 100%;
            object-fit: cover;
        }

        .gallery-main .no-image {
            color: #a0aec0;
            font-size: 16px;
            text-align: center;
        }

        .gallery-main .no-image i {
            font-size: 60px;
            display: block;
            margin-bottom: 10px;
            color: #cbd5e0;
        }

        .gallery-thumbs {
            display: flex;
            gap: 10px;
            margin-top: 12px;
            flex-wrap: wrap;
        }

        .gallery-thumbs img {
            width: 70px;
            height: 70px;
            object-fit: cover;
            border-radius: 8px;
            cursor: pointer;
            border: 2px solid transparent;
            transition: var(--transition);
        }

        .gallery-thumbs img:hover,
        .gallery-thumbs img.active-thumb {
            border-color: var(--primary);
        }

        /* ============================================ */
        /* POST INFO CARD */
        /* ============================================ */
        .info-card {
            background: #fff;
            border-radius: var(--radius);
            box-shadow: var(--shadow);
            padding: 28px 30px;
        }

        .info-card .badge-top {
            display: flex;
            align-items: center;
            gap: 10px;
            flex-wrap: wrap;
            margin-bottom: 12px;
        }

        .info-card .badge-status {
            padding: 4px 16px;
            border-radius: 20px;
            font-size: 12px;
            font-weight: 600;
            display: inline-block;
        }

        .badge-hilang {
            background: #fde8e8;
            color: #dc3545;
        }

        .badge-ditemukan {
            background: #e8f5e9;
            color: #28a745;
        }

        .badge-unknown {
            background: #f0f0f0;
            color: #6c757d;
        }

        .badge-premium {
            background: linear-gradient(135deg, #f7971e, #ffd200);
            color: #2d3436;
        }

        .info-card .post-title {
            font-size: 28px;
            font-weight: 800;
            color: #2d3748;
            margin: 0 0 8px 0;
            line-height: 1.2;
        }

        .info-card .post-desc {
            color: #4a5568;
            font-size: 15px;
            line-height: 1.8;
            margin: 15px 0 20px 0;
            padding: 15px 0;
            border-top: 1px solid #f0f0f0;
            border-bottom: 1px solid #f0f0f0;
            white-space: pre-wrap;
        }

        /* ============================================ */
        /* META INFO */
        /* ============================================ */
        .meta-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(150px, 1fr));
            gap: 12px;
            margin-bottom: 20px;
        }

        .meta-item {
            display: flex;
            align-items: center;
            gap: 10px;
            padding: 10px 14px;
            background: #f7fafc;
            border-radius: 10px;
        }

        .meta-item .icon {
            font-size: 18px;
            color: var(--primary);
        }

        .meta-item .label {
            font-size: 12px;
            color: #718096;
            font-weight: 500;
        }

        .meta-item .value {
            font-size: 14px;
            color: #2d3748;
            font-weight: 600;
        }

        /* ============================================ */
        /* ACTION BUTTONS */
        /* ============================================ */
        .action-buttons {
            display: flex;
            gap: 12px;
            flex-wrap: wrap;
            margin-top: 5px;
        }

        .action-buttons .btn {
            padding: 10px 24px;
            border-radius: 10px;
            font-weight: 600;
            font-size: 14px;
            border: none;
            cursor: pointer;
            text-decoration: none;
            display: inline-flex;
            align-items: center;
            gap: 8px;
            transition: var(--transition);
        }

        .action-buttons .btn:hover {
            transform: translateY(-3px);
        }

        .btn-back {
            background: #e2e8f0;
            color: #4a5568;
        }

        .btn-back:hover {
            background: #cbd5e0;
            box-shadow: 0 4px 15px rgba(0,0,0,0.1);
        }

        .btn-whatsapp {
            background: #25d366;
            color: #fff;
        }

        .btn-whatsapp:hover {
            background: #128C7E;
            box-shadow: 0 4px 15px rgba(37, 211, 102, 0.3);
        }

        .btn-share {
            background: #4a5568;
            color: #fff;
        }

        .btn-share:hover {
            background: #2d3748;
            box-shadow: 0 4px 15px rgba(0,0,0,0.2);
        }

        /* ============================================ */
        /* RIGHT SIDEBAR */
        /* ============================================ */
        .detail-right {
            display: flex;
            flex-direction: column;
            gap: 25px;
        }

        /* ============================================ */
        /* INFO SIDEBAR */
        /* ============================================ */
        .info-sidebar {
            background: #fff;
            border-radius: var(--radius);
            box-shadow: var(--shadow);
            padding: 25px;
        }

        .info-sidebar h5 {
            font-size: 15px;
            font-weight: 700;
            color: #2d3748;
            margin: 0 0 15px 0;
            padding-bottom: 10px;
            border-bottom: 2px solid #f0f0f0;
        }

        .info-sidebar h5 i {
            color: var(--primary);
            margin-right: 8px;
        }

        .info-sidebar .info-item {
            display: flex;
            align-items: center;
            gap: 12px;
            padding: 10px 0;
            border-bottom: 1px solid #f7fafc;
        }

        .info-sidebar .info-item:last-child {
            border-bottom: none;
        }

        .info-sidebar .info-item .icon {
            width: 36px;
            height: 36px;
            border-radius: 50%;
            background: #f7fafc;
            display: flex;
            align-items: center;
            justify-content: center;
            color: var(--primary);
            font-size: 14px;
            flex-shrink: 0;
        }

        .info-sidebar .info-item .content {
            flex: 1;
        }

        .info-sidebar .info-item .label {
            font-size: 11px;
            color: #a0aec0;
            text-transform: uppercase;
            font-weight: 600;
            letter-spacing: 0.5px;
            display: block;
        }

        .info-sidebar .info-item .value {
            font-size: 14px;
            color: #2d3748;
            font-weight: 600;
        }

        .info-sidebar .info-item .value small {
            font-weight: 400;
            color: #718096;
            font-size: 12px;
        }

        /* ============================================ */
        /* USER CARD */
        /* ============================================ */
        .user-card {
            background: #fff;
            border-radius: var(--radius);
            box-shadow: var(--shadow);
            padding: 25px;
            text-align: center;
        }

        .user-card .avatar {
            width: 80px;
            height: 80px;
            border-radius: 50%;
            object-fit: cover;
            border: 3px solid var(--primary-light);
            margin-bottom: 12px;
        }

        .user-card .name {
            font-size: 18px;
            font-weight: 700;
            color: #2d3748;
            margin-bottom: 4px;
        }

        .user-card .role {
            font-size: 13px;
            color: #718096;
            margin-bottom: 15px;
        }

        .user-card .contact-info {
            text-align: left;
            margin-top: 10px;
            padding-top: 15px;
            border-top: 1px solid #f0f0f0;
        }

        .user-card .contact-info .item {
            display: flex;
            align-items: center;
            gap: 10px;
            padding: 6px 0;
            font-size: 14px;
            color: #4a5568;
        }

        .user-card .contact-info .item i {
            width: 20px;
            color: var(--primary);
        }

        .user-card .btn-contact {
            display: block;
            padding: 10px;
            border-radius: 10px;
            background: #25d366;
            color: #fff;
            text-decoration: none;
            font-weight: 600;
            margin-top: 15px;
            transition: var(--transition);
        }

        .user-card .btn-contact:hover {
            background: #128C7E;
            transform: translateY(-2px);
            box-shadow: 0 4px 15px rgba(37, 211, 102, 0.3);
        }

        /* ============================================ */
        /* MAP */
        /* ============================================ */
        .map-card {
            background: #fff;
            border-radius: var(--radius);
            box-shadow: var(--shadow);
            padding: 20px 25px;
        }

        .map-card h5 {
            font-size: 15px;
            font-weight: 600;
            color: #2d3748;
            margin: 0 0 15px 0;
            padding-bottom: 10px;
            border-bottom: 1px solid #f0f0f0;
        }

        .map-card h5 i {
            color: var(--primary);
            margin-right: 8px;
        }

        .map-container {
            width: 100%;
            height: 260px;
            border-radius: 10px;
            overflow: hidden;
            border: 1px solid #e8e8e8;
            background: #f7fafc;
            position: relative;
        }

        .map-container iframe {
            width: 100%;
            height: 100%;
            border: none;
        }

        .map-container .map-placeholder {
            display: flex;
            flex-direction: column;
            align-items: center;
            justify-content: center;
            height: 100%;
            color: #a0aec0;
        }

        .map-container .map-placeholder i {
            font-size: 2.5rem;
            margin-bottom: 0.5rem;
            opacity: 0.3;
        }

        .map-container .map-placeholder p {
            font-size: 0.9rem;
            margin: 0;
        }

        /* ============================================ */
        /* RESPONSIVE */
        /* ============================================ */
        @media (max-width: 1024px) {
            .detail-grid {
                grid-template-columns: 1fr 320px;
            }
        }

        @media (max-width: 768px) {
            .detail-grid {
                grid-template-columns: 1fr;
            }

            .detail-container {
                padding: 0 15px;
                margin: 15px auto;
            }

            .gallery-main {
                height: 280px;
            }

            .info-card {
                padding: 20px;
            }

            .info-card .post-title {
                font-size: 22px;
            }

            .meta-grid {
                grid-template-columns: 1fr 1fr;
            }

            .action-buttons .btn {
                padding: 8px 16px;
                font-size: 13px;
                flex: 1;
                justify-content: center;
            }

            .detail-right {
                gap: 20px;
            }

            .status-alert {
                flex-direction: column;
                text-align: center;
                padding: 1.2rem;
                gap: 0.8rem;
            }

            .status-alert .alert-icon {
                font-size: 1.8rem;
                width: auto;
            }

            .status-alert .alert-content .alert-title {
                font-size: 1rem;
            }

            .status-alert .alert-content .alert-desc {
                font-size: 0.85rem;
            }

            .status-alert .alert-badge {
                font-size: 0.7rem;
                padding: 0.25rem 1rem;
            }
        }

        @media (max-width: 480px) {
            .gallery-main {
                height: 200px;
            }

            .info-card .post-title {
                font-size: 18px;
            }

            .meta-grid {
                grid-template-columns: 1fr;
            }

            .action-buttons {
                flex-direction: column;
            }

            .action-buttons .btn {
                width: 100%;
                justify-content: center;
            }

            .user-card .avatar {
                width: 60px;
                height: 60px;
            }

            .map-container {
                height: 200px;
            }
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
        <a href="index.php">Lost & Found</a>
        <span class="separator">›</span>
        <span class="current"><?php echo htmlspecialchars(substr($data['judul'], 0, 40)) . (strlen($data['judul']) > 40 ? '...' : ''); ?></span>
    </div>

    <!-- ========================================== -->
    <!-- DETAIL GRID -->
    <!-- ========================================== -->
    <div class="detail-grid">

        <!-- ========================================== -->
        <!-- LEFT CONTENT -->
        <!-- ========================================== -->
        <div class="detail-left">

            <!-- STATUS ALERT -->
            <div class="status-alert <?php echo $alert_class; ?>">
                <div class="alert-icon">
                    <i class="fas <?php echo $alert_icon; ?>"></i>
                </div>
                <div class="alert-content">
                    <h3 class="alert-title"><?php echo $alert_title; ?></h3>
                    <p class="alert-desc"><?php echo $alert_desc; ?></p>
                </div>
                <div class="alert-badge <?php echo $badge_class; ?>">
                    <?php echo $jenis_label; ?>
                </div>
            </div>

            <!-- GALLERY -->
            <div class="gallery-container">
                <div class="gallery-main" id="galleryMain">
                    <?php if (!empty($gambar_utama) && file_exists("../uploads/lost&found/" . $gambar_utama)): ?>
                        <img id="mainImage" src="../uploads/lost&found/<?php echo htmlspecialchars($gambar_utama); ?>" 
                             alt="<?php echo htmlspecialchars($data['judul']); ?>"
                             onerror="this.src='../uploads/lost&found/default.jpg'">
                    <?php else: ?>
                        <div class="no-image">
                            <i class="fas fa-image"></i>
                            <span>Tidak ada foto</span>
                        </div>
                    <?php endif; ?>
                </div>

                <!-- Thumbnail strip -->
                <?php if (count($gambar_list) > 1): ?>
                <div class="gallery-thumbs">
                    <?php foreach ($gambar_list as $idx => $file_gambar): ?>
                        <?php if (!empty($file_gambar) && file_exists("../uploads/lost&found/" . $file_gambar)): ?>
                        <img 
                            src="../uploads/lost&found/<?php echo htmlspecialchars($file_gambar); ?>" 
                            class="<?php echo $idx === 0 ? 'active-thumb' : ''; ?>"
                            onclick="document.getElementById('mainImage').src=this.src; document.querySelectorAll('.gallery-thumbs img').forEach(function(t){t.classList.remove('active-thumb');}); this.classList.add('active-thumb');"
                            onerror="this.style.display='none'">
                        <?php endif; ?>
                    <?php endforeach; ?>
                </div>
                <?php endif; ?>
            </div>

            <!-- INFO CARD -->
            <div class="info-card">
                <!-- Badges -->
                <div class="badge-top">
                    <span class="badge-status <?php echo $badge_class; ?>">
                        <i class="fas <?php echo $badge_icon; ?>"></i>
                        <?php echo $status_text; ?>
                    </span>
                    
                    <?php if (!empty($data['lokasi'])): ?>
                        <span class="badge-status" style="background: #ebf5ff; color: #0066cc;">
                            <i class="fas fa-map-marker-alt"></i>
                            <?php echo htmlspecialchars($data['lokasi']); ?>
                        </span>
                    <?php endif; ?>
                </div>

                <!-- Title -->
                <h1 class="post-title"><?php echo htmlspecialchars($data['judul']); ?></h1>

                <!-- Description -->
                <div class="post-desc">
                    <?php echo nl2br(htmlspecialchars($data['deskripsi'] ?? 'Tidak ada deskripsi')); ?>
                </div>

                <!-- Meta Info -->
                <div class="meta-grid">
                    <div class="meta-item">
                        <span class="icon">📅</span>
                        <div>
                            <div class="label">Kejadian</div>
                            <div class="value"><?php echo $tanggal_kejadian; ?></div>
                        </div>
                    </div>
                    
                    <div class="meta-item">
                        <span class="icon">📋</span>
                        <div>
                            <div class="label">Dilaporkan</div>
                            <div class="value"><?php echo $tanggal_dibuat; ?></div>
                        </div>
                    </div>
                    
                    <div class="meta-item">
                        <span class="icon">📍</span>
                        <div>
                            <div class="label">Lokasi</div>
                            <div class="value"><?php echo htmlspecialchars($data['lokasi'] ?? 'Tidak diketahui'); ?></div>
                        </div>
                    </div>

                    <div class="meta-item">
                        <span class="icon">📱</span>
                        <div>
                            <div class="label">Kontak</div>
                            <div class="value">
                                <?php if (!empty($kontak)): ?>
                                    <a href="https://wa.me/<?php echo htmlspecialchars($kontak); ?>" target="_blank" style="color: #25d366; text-decoration: none;">
                                        <i class="fab fa-whatsapp"></i> <?php echo htmlspecialchars($kontak); ?>
                                    </a>
                                <?php else: ?>
                                    -
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Action Buttons -->
                <div class="action-buttons">
                    <?php if (!empty($kontak)): ?>
                        <a href="https://wa.me/<?php echo htmlspecialchars($kontak); ?>?text=Halo%20saya%20melihat%20laporan%20Anda%20di%20Lost%20%26%20Found%20Batam%3A%20<?php echo urlencode($data['judul']); ?>" 
                           target="_blank" class="btn btn-whatsapp">
                            <i class="fab fa-whatsapp"></i> Hubungi Pelapor
                        </a>
                    <?php endif; ?>

                    <button onclick="shareReport()" class="btn btn-share">
                        <i class="fas fa-share-alt"></i> Bagikan
                    </button>

                    <a href="index.php" class="btn btn-back">
                        <i class="fas fa-arrow-left"></i> Kembali
                    </a>
                </div>
            </div>

        </div>

        <!-- ========================================== -->
        <!-- RIGHT SIDEBAR -->
        <!-- ========================================== -->
        <div class="detail-right">

            <!-- USER CARD -->
            <div class="user-card">
                <?php if (!empty($data['foto_profile']) && file_exists("../uploads/profile/" . $data['foto_profile'])): ?>
                    <img src="../uploads/profile/<?php echo htmlspecialchars($data['foto_profile']); ?>" class="avatar" 
                         onerror="this.src='../uploads/profile/default.jpg'">
                <?php else: ?>
                    <img src="../uploads/profile/default.jpg" class="avatar">
                <?php endif; ?>
                
                <div class="name"><?php echo htmlspecialchars($data['nama_lengkap'] ?? 'Anonim'); ?></div>
                <div class="role">👤 Pelapor</div>
                
                <div class="contact-info">
                    <?php if (!empty($data['email'])): ?>
                    <div class="item">
                        <i class="fas fa-envelope"></i>
                        <span><?php echo htmlspecialchars($data['email']); ?></span>
                    </div>
                    <?php endif; ?>
                    
                    <?php if (!empty($data['no_hp'])): ?>
                    <div class="item">
                        <i class="fas fa-phone"></i>
                        <span><?php echo htmlspecialchars($data['no_hp']); ?></span>
                    </div>
                    <?php endif; ?>
                    
                    <div class="item">
                        <i class="fas fa-calendar-alt"></i>
                        <span>Melapor <?php echo date('d M Y', strtotime($data['created_at'])); ?></span>
                    </div>
                </div>
                
                <?php if (!empty($kontak)): ?>
                    <a href="https://wa.me/<?php echo htmlspecialchars($kontak); ?>?text=Halo%20saya%20melihat%20laporan%20Anda%20di%20Lost%20%26%20Found%20Batam%3A%20<?php echo urlencode($data['judul']); ?>" 
                       target="_blank" class="btn-contact">
                        <i class="fab fa-whatsapp"></i> Hubungi Pelapor
                    </a>
                <?php endif; ?>
            </div>

            <!-- MAP CARD -->
            <?php if (!empty($data['latitude']) && !empty($data['longitude'])): ?>
            <div class="map-card">
                <h5><i class="fas fa-map"></i> Lokasi Peta</h5>
                <div class="map-container">
                    <iframe 
                        src="https://www.openstreetmap.org/export/embed.html?bbox=<?php echo $data['longitude']-0.01; ?>,<?php echo $data['latitude']-0.01; ?>,<?php echo $data['longitude']+0.01; ?>,<?php echo $data['latitude']+0.01; ?>&layer=mapnik&marker=<?php echo $data['latitude']; ?>,<?php echo $data['longitude']; ?>"
                        loading="lazy"
                        title="Lokasi <?php echo htmlspecialchars($data['judul']); ?>">
                    </iframe>
                </div>
            </div>
            <?php endif; ?>

        </div>

    </div>

</div>

<!-- ========================================== -->
<!-- LIGHTBOX -->
<!-- ========================================== -->
<div id="lightbox" onclick="closeLightbox()" style="display:none; position:fixed; top:0; left:0; width:100%; height:100%; background:rgba(0,0,0,0.92); z-index:9999; cursor:pointer; justify-content:center; align-items:center; backdrop-filter:blur(4px);">
    <img id="lightbox-img" style="max-width:90%; max-height:90%; object-fit:contain; border-radius:8px; animation:zoomIn 0.3s ease;">
</div>

<style>
    @keyframes zoomIn {
        from {
            transform: scale(0.9);
            opacity: 0;
        }
        to {
            transform: scale(1);
            opacity: 1;
        }
    }
</style>

<!-- ========================================== -->
<!-- SCRIPTS -->
<!-- ========================================== -->
<script>
    // ========================================== //
    // LIGHTBOX
    // ========================================== //
    function openLightbox(img) {
        const lightbox = document.getElementById('lightbox');
        const lightboxImg = document.getElementById('lightbox-img');
        lightbox.style.display = 'flex';
        lightboxImg.src = img.src;
        document.body.style.overflow = 'hidden';
    }

    function closeLightbox() {
        document.getElementById('lightbox').style.display = 'none';
        document.body.style.overflow = 'auto';
    }

    // Close with Escape key
    document.addEventListener('keydown', function(e) {
        if(e.key === 'Escape') {
            closeLightbox();
        }
    });

    // ========================================== //
    // SHARE FUNCTION
    // ========================================== //
    function shareReport() {
        if (navigator.share) {
            navigator.share({
                title: '<?php echo htmlspecialchars($data['judul']); ?>',
                text: '<?php echo htmlspecialchars($data['judul']); ?> - Lost & Found Batam',
                url: window.location.href
            }).catch(() => {});
        } else {
            const url = window.location.href;
            if (navigator.clipboard) {
                navigator.clipboard.writeText(url).then(() => {
                    alert('✅ Link berhasil disalin!');
                }).catch(() => {
                    prompt('Salin link ini:', url);
                });
            } else {
                prompt('Salin link ini:', url);
            }
        }
    }

    // ========================================== //
    // GALLERY THUMBNAILS
    // ========================================== //
    document.querySelectorAll('.gallery-thumbs img').forEach(function(thumb) {
        thumb.addEventListener('click', function() {
            const mainImage = document.getElementById('mainImage');
            mainImage.src = this.src;
            document.querySelectorAll('.gallery-thumbs img').forEach(function(t) {
                t.classList.remove('active-thumb');
            });
            this.classList.add('active-thumb');
        });
    });
</script>

<?php include "../includes/footer.php"; ?>
</body>
</html>