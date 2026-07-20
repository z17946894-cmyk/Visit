<?php
session_start();
include "../config/koneksi.php";

// Cek login
if (!isset($_SESSION['id'])) {
    header("Location: ../loginn.php");
    exit;
}

// Ambil ID postingan
if (!isset($_GET['id']) || empty($_GET['id'])) {
    header("Location: ../marketplace/index.php");
    exit;
}

$post_id = (int)$_GET['id'];
$user_id = $_SESSION['id'];

// ========================================== //
// AMBIL DATA POSTINGAN
// ========================================== //
$query = mysqli_query($conn, "
    SELECT p.*, u.nama_lengkap, u.email, u.no_hp, u.foto as user_foto,
           (SELECT COUNT(*) FROM marketplace_boosts WHERE post_id = p.id AND status = 'aktif') as is_boosted
    FROM marketplace_posts p
    LEFT JOIN users u ON p.user_id = u.id
    WHERE p.id = '$post_id'
");

if (mysqli_num_rows($query) == 0) {
    echo "<script>alert('Postingan tidak ditemukan!'); window.location='../marketplace/index.php';</script>";
    exit;
}

$post = mysqli_fetch_array($query);
$is_owner = ($post['user_id'] == $user_id);

// Pecah kolom 'gambar' (bisa berisi beberapa file dipisah koma) jadi array
$gambar_list = !empty($post['gambar']) ? explode(",", $post['gambar']) : [];
$gambar_list = array_map('trim', $gambar_list);
$gambar_utama = !empty($gambar_list[0]) ? $gambar_list[0] : '';

// Update views
mysqli_query($conn, "UPDATE marketplace_posts SET views = views + 1 WHERE id = '$post_id'");

// ========================================== //
// CEK FAVORIT
// ========================================== //
$is_favorite = false;
$fav_check = mysqli_query($conn, "
    SELECT * FROM marketplace_favorites 
    WHERE post_id = '$post_id' AND user_id = '$user_id'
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
            DELETE FROM marketplace_favorites 
            WHERE post_id = '$post_id' AND user_id = '$user_id'
        ");
    } else {
        mysqli_query($conn, "
            INSERT INTO marketplace_favorites (post_id, user_id) 
            VALUES ('$post_id', '$user_id')
        ");
    }
    header("Location: detail.php?id=$post_id");
    exit;
}

include "../includes/header.php";
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Detail Postingan - <?php echo htmlspecialchars($post['judul']); ?></title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        /* ============================================ */
        /* ROOT VARIABLES */
        /* ============================================ */
        :root {
            --primary: #6c5ce7;
            --primary-dark: #5a4bd1;
            --primary-light: #a29bfe;
            --success: #00b894;
            --danger: #e17055;
            --warning: #fdcb6e;
            --shadow: 0 4px 20px rgba(0,0,0,0.08);
            --radius: 16px;
            --transition: all 0.3s cubic-bezier(0.4, 0, 0.2, 1);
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

        /* ============================================ */
        /* THUMBNAIL STRIP (multi gambar) */
        /* ============================================ */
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

        .badge-approved {
            background: #c6f6d5;
            color: #276749;
        }

        .badge-pending {
            background: #fefcbf;
            color: #975a16;
        }

        .badge-rejected {
            background: #fed7d7;
            color: #9b2c2c;
        }

        .badge-premium {
            background: linear-gradient(135deg, #f7971e, #ffd200);
            color: #2d3436;
        }

        .badge-featured {
            background: linear-gradient(135deg, #6c5ce7, #a29bfe);
            color: #fff;
        }

        .info-card .post-title {
            font-size: 28px;
            font-weight: 800;
            color: #2d3748;
            margin: 0 0 8px 0;
            line-height: 1.2;
        }

        .info-card .post-price {
            font-size: 32px;
            font-weight: 800;
            color: var(--success);
            margin: 5px 0 15px 0;
        }

        .info-card .post-price small {
            font-size: 16px;
            font-weight: 400;
            color: #718096;
        }

        .info-card .post-desc {
            color: #4a5568;
            font-size: 15px;
            line-height: 1.7;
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

        .btn-favorite {
            background: #fed7d7;
            color: #e53e3e;
        }

        .btn-favorite:hover {
            background: #feb2b2;
            box-shadow: 0 4px 15px rgba(229, 62, 62, 0.2);
        }

        .btn-favorite.active {
            background: #e53e3e;
            color: #fff;
        }

        .btn-favorite.active:hover {
            background: #c53030;
        }

        .btn-back {
            background: #e2e8f0;
            color: #4a5568;
        }

        .btn-back:hover {
            background: #cbd5e0;
        }

        .btn-whatsapp {
            background: #25d366;
            color: #fff;
        }

        .btn-whatsapp:hover {
            background: #128C7E;
            box-shadow: 0 4px 15px rgba(37, 211, 102, 0.3);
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
        /* SELLER CARD */
        /* ============================================ */
        .seller-card {
            background: #fff;
            border-radius: var(--radius);
            box-shadow: var(--shadow);
            padding: 25px;
            text-align: center;
        }

        .seller-card .avatar {
            width: 80px;
            height: 80px;
            border-radius: 50%;
            object-fit: cover;
            border: 3px solid var(--primary-light);
            margin-bottom: 12px;
        }

        .seller-card .name {
            font-size: 18px;
            font-weight: 700;
            color: #2d3748;
            margin-bottom: 4px;
        }

        .seller-card .role {
            font-size: 13px;
            color: #718096;
            margin-bottom: 15px;
        }

        .seller-card .contact-info {
            text-align: left;
            margin-top: 10px;
            padding-top: 15px;
            border-top: 1px solid #f0f0f0;
        }

        .seller-card .contact-info .item {
            display: flex;
            align-items: center;
            gap: 10px;
            padding: 6px 0;
            font-size: 14px;
            color: #4a5568;
        }

        .seller-card .contact-info .item i {
            width: 20px;
            color: var(--primary);
        }

        .seller-card .btn-contact {
            display: block;
            padding: 10px;
            border-radius: 10px;
            background: var(--primary);
            color: #fff;
            text-decoration: none;
            font-weight: 600;
            margin-top: 15px;
            transition: var(--transition);
        }

        .seller-card .btn-contact:hover {
            background: var(--primary-dark);
            transform: translateY(-2px);
            box-shadow: 0 4px 15px rgba(108, 92, 231, 0.3);
        }

        /* ============================================ */
        /* STATS CARD */
        /* ============================================ */
        .stats-card {
            background: #fff;
            border-radius: var(--radius);
            box-shadow: var(--shadow);
            padding: 20px 25px;
        }

        .stats-card h5 {
            font-size: 15px;
            font-weight: 600;
            color: #2d3748;
            margin: 0 0 15px 0;
            padding-bottom: 10px;
            border-bottom: 1px solid #f0f0f0;
        }

        .stats-grid-small {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 10px;
        }

        .stats-item {
            text-align: center;
            padding: 12px 8px;
            background: #f7fafc;
            border-radius: 10px;
        }

        .stats-item .number {
            font-size: 22px;
            font-weight: 700;
            color: #2d3748;
        }

        .stats-item .label {
            font-size: 12px;
            color: #718096;
            display: block;
            margin-top: 2px;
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

            .info-card .post-price {
                font-size: 26px;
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
        }

        @media (max-width: 480px) {
            .gallery-main {
                height: 200px;
            }

            .info-card .post-title {
                font-size: 18px;
            }

            .info-card .post-price {
                font-size: 22px;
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

            .stats-grid-small {
                grid-template-columns: 1fr 1fr;
            }

            .seller-card .avatar {
                width: 60px;
                height: 60px;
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
        <a href="../marketplace/index.php">Marketplace</a>
        <span class="separator">›</span>
        <span><?php echo htmlspecialchars(substr($post['judul'], 0, 40)) . (strlen($post['judul']) > 40 ? '...' : ''); ?></span>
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
            <div class="gallery-container">
                <div class="gallery-main" id="galleryMain">
                    <?php if (!empty($gambar_utama)): ?>
                        <img id="mainImage" src="../uploads/marketplace/<?php echo htmlspecialchars($gambar_utama); ?>" alt="<?php echo htmlspecialchars($post['judul']); ?>" onerror="this.src='../uploads/marketplace/default.jpg'">
                    <?php else: ?>
                        <div class="no-image">
                            <i class="fas fa-image"></i>
                            <span>Tidak ada foto</span>
                        </div>
                    <?php endif; ?>
                </div>

                <!-- Thumbnail strip, hanya tampil jika ada lebih dari 1 gambar -->
                <?php if (count($gambar_list) > 1): ?>
                <div class="gallery-thumbs">
                    <?php foreach ($gambar_list as $idx => $file_gambar): ?>
                        <?php if (!empty($file_gambar)): ?>
                        <img 
                            src="../uploads/marketplace/<?php echo htmlspecialchars($file_gambar); ?>" 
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
                    <span class="badge-status <?php 
                        echo $post['status'] == 'approved' ? 'badge-approved' : ($post['status'] == 'pending' ? 'badge-pending' : 'badge-rejected'); 
                    ?>">
                        <?php echo ucfirst($post['status']); ?>
                    </span>
                    
                    <?php if ($post['is_premium'] == '1'): ?>
                        <span class="badge-status badge-premium">⭐ Premium</span>
                    <?php endif; ?>
                    
                    <?php if ($post['is_boosted'] > 0): ?>
                        <span class="badge-status badge-featured">🚀 Boosted</span>
                    <?php endif; ?>

                    <?php if (!empty($post['kondisi'])): ?>
                        <span class="badge-status badge-pending"><?php echo htmlspecialchars($post['kondisi']); ?></span>
                    <?php endif; ?>
                </div>

                <!-- Title -->
                <h1 class="post-title"><?php echo htmlspecialchars($post['judul']); ?></h1>
                
                <!-- Price -->
                <div class="post-price">
                    Rp <?php echo number_format($post['harga'], 0, ',', '.'); ?>
                </div>

                <!-- Description -->
                <div class="post-desc">
                    <?php echo nl2br(htmlspecialchars($post['deskripsi'] ?? 'Tidak ada deskripsi')); ?>
                </div>

                <!-- Meta Info -->
                <div class="meta-grid">
                    <div class="meta-item">
                        <span class="icon">📅</span>
                        <div>
                            <div class="label">Diposting</div>
                            <div class="value"><?php echo date('d M Y', strtotime($post['created_at'])); ?></div>
                        </div>
                    </div>
                    
                    <div class="meta-item">
                        <span class="icon">👁️</span>
                        <div>
                            <div class="label">Dilihat</div>
                            <div class="value"><?php echo number_format($post['views']); ?> kali</div>
                        </div>
                    </div>
                    
                    <div class="meta-item">
                        <span class="icon">📍</span>
                        <div>
                            <div class="label">Kota</div>
                            <div class="value"><?php echo htmlspecialchars($post['kota'] ?? 'Batam'); ?></div>
                        </div>
                    </div>

                    <div class="meta-item">
                        <span class="icon">🗺️</span>
                        <div>
                            <div class="label">Lokasi Detail</div>
                            <div class="value"><?php echo htmlspecialchars($post['lokasi'] ?? '-'); ?></div>
                        </div>
                    </div>
                </div>

                <!-- Action Buttons - HANYA FAVORIT, WHATSAPP, DAN KEMBALI -->
                <div class="action-buttons">
                    <!-- Favorite -->
                    <a href="?id=<?php echo $post_id; ?>&action=favorite" 
                       class="btn btn-favorite <?php echo $is_favorite ? 'active' : ''; ?>">
                        <?php echo $is_favorite ? '❤️' : '🤍'; ?> 
                        <?php echo $is_favorite ? 'Favorit' : 'Tambah Favorit'; ?>
                    </a>

                    <!-- WhatsApp -->
                    <?php if (!empty($post['nomor_wa']) && !$is_owner): ?>
                        <a href="https://wa.me/62<?php echo preg_replace('/[^0-9]/', '', ltrim($post['nomor_wa'], '0')); ?>?text=Halo%20saya%20tertarik%20dengan%20produk%20Anda%3A%20<?php echo urlencode($post['judul']); ?>" 
                           target="_blank" class="btn btn-whatsapp">
                            <i class="fab fa-whatsapp"></i> Chat via WA
                        </a>
                    <?php endif; ?>

                    <!-- Kembali -->
                    <a href="../marketplace/index.php" class="btn btn-back">
                        ← Kembali
                    </a>
                </div>
            </div>

        </div>

        <!-- ========================================== -->
        <!-- RIGHT SIDEBAR -->
        <!-- ========================================== -->
        <div class="detail-right">

            <!-- SELLER CARD -->
            <div class="seller-card">
                <?php if (!empty($post['user_foto'])): ?>
                    <img src="../uploads/profile/<?php echo htmlspecialchars($post['user_foto']); ?>" class="avatar">
                <?php else: ?>
                    <img src="../assets/img/default-profile.jpg" class="avatar">
                <?php endif; ?>
                
                <div class="name"><?php echo htmlspecialchars($post['nama_lengkap']); ?></div>
                <div class="role"><?php echo $is_owner ? '👤 Pemilik' : '👨‍💼 Penjual'; ?></div>
                
                <div class="contact-info">
                    <div class="item">
                        <i class="fas fa-envelope"></i>
                        <span><?php echo htmlspecialchars($post['email']); ?></span>
                    </div>
                    <div class="item">
                        <i class="fas fa-phone"></i>
                        <span><?php echo htmlspecialchars($post['nomor_wa'] ?: 'Tidak tersedia'); ?></span>
                    </div>
                    <div class="item">
                        <i class="fas fa-store"></i>
                        <span>Diposting <?php echo date('d M Y', strtotime($post['created_at'])); ?></span>
                    </div>
                </div>
                
                <?php if (!$is_owner && !empty($post['nomor_wa'])): ?>
                    <a href="https://wa.me/62<?php echo preg_replace('/[^0-9]/', '', ltrim($post['nomor_wa'], '0')); ?>?text=Halo%20saya%20tertarik%20dengan%20produk%20Anda%3A%20<?php echo urlencode($post['judul']); ?>" 
                       target="_blank" class="btn-contact">
                        <i class="fab fa-whatsapp"></i> Hubungi Penjual
                    </a>
                <?php endif; ?>
            </div>

            <!-- STATS CARD -->
            <div class="stats-card">
                <h5>📊 Statistik Postingan</h5>
                <div class="stats-grid-small">
                    <div class="stats-item">
                        <div class="number"><?php echo number_format($post['views']); ?></div>
                        <span class="label">👁️ Dilihat</span>
                    </div>
                    <div class="stats-item">
                        <div class="number"><?php echo $is_favorite ? '❤️' : '0'; ?></div>
                        <span class="label">⭐ Disukai</span>
                    </div>
                </div>
            </div>

        </div>

    </div>

</div>

<?php include "../includes/footer.php"; ?>
</body>
</html>