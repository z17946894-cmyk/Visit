<?php
session_start();
include "../config/koneksi.php";

if(!isset($_SESSION['id'])) {
    header("Location: ../login.php");
    exit;
}

$id = $_SESSION['id'];

// ============================================================
// AUTO-CLEANUP: HAPUS POSTINGAN PENDING YANG SUDAH LEWAT 10 MENIT
// ============================================================
function cleanupExpiredPending($conn) {
    // Marketplace - batas waktu bayar 10 menit sejak dibuat
    $expired_mp = mysqli_query($conn, "SELECT id, gambar FROM marketplace_posts WHERE status='pending' AND is_paid='0' AND created_at < (NOW() - INTERVAL 10 MINUTE)");
    if ($expired_mp) {
        while ($row = mysqli_fetch_assoc($expired_mp)) {
            if (!empty($row['gambar'])) {
                foreach (explode(",", $row['gambar']) as $g) {
                    $g = trim($g);
                    $path = "../uploads/marketplace/" . $g;
                    if (!empty($g) && file_exists($path)) unlink($path);
                }
            }
            mysqli_query($conn, "DELETE FROM marketplace_posts WHERE id='" . (int)$row['id'] . "'");
        }
    }

    // Lost & Found - batas waktu bayar 10 menit sejak dibuat
    $expired_lf = mysqli_query($conn, "SELECT id, gambar FROM lost_found WHERE status='pending' AND is_paid='0' AND jenis='lost' AND created_at < (NOW() - INTERVAL 10 MINUTE)");
    if ($expired_lf) {
        while ($row = mysqli_fetch_assoc($expired_lf)) {
            if (!empty($row['gambar'])) {
                foreach (explode(",", $row['gambar']) as $g) {
                    $g = trim($g);
                    $path = "../uploads/lost&found/" . $g;
                    if (!empty($g) && file_exists($path)) unlink($path);
                }
            }
            mysqli_query($conn, "DELETE FROM lost_found WHERE id='" . (int)$row['id'] . "'");
        }
    }
}
cleanupExpiredPending($conn);

// Ambil data user
$user = mysqli_query($conn, "SELECT * FROM users WHERE id='$id'");
$data_user = mysqli_fetch_array($user);

// ============================================================
// FUNGSI HELPER UNTUK FOTO PROFIL
// ============================================================
function getProfilePhoto($foto) {
    // Cek apakah foto ada dan file exists di folder uploads/profile/
    if(!empty($foto) && file_exists("../uploads/profile/" . $foto)) {
        return "../uploads/profile/" . $foto;
    }
    
    // Jika foto tidak ada, cek default avatar di assets/img/
    $default_paths = [
        "../assets/img/default-profile.jpg",
        "../assets/img/default-profile.png",
        "../assets/img/avatar-default.png",
        "../assets/img/user.png",
        "../assets/images/default-profile.jpg",
        "../assets/images/avatar.png"
    ];
    
    foreach($default_paths as $path) {
        if(file_exists($path)) {
            return $path;
        }
    }
    
    // Jika semua tidak ada, buat default avatar via PHP
    createDefaultAvatarIfNeeded();
    
    // Cek lagi setelah membuat
    if(file_exists("../assets/img/default-profile.jpg")) {
        return "../assets/img/default-profile.jpg";
    }
    
    // Fallback terakhir: placeholder SVG
    return "data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' width='150' height='150' viewBox='0 0 150 150'%3E%3Crect width='150' height='150' fill='%23e0e0e0'/%3E%3Ctext x='75' y='85' font-family='Arial' font-size='60' text-anchor='middle' fill='%23999'%3E👤%3C/text%3E%3C/svg%3E";
}

function createDefaultAvatarIfNeeded() {
    $path = "../assets/img/default-profile.jpg";
    
    // Cek apakah folder assets/img ada
    if(!is_dir("../assets/img/")) {
        mkdir("../assets/img/", 0777, true);
    }
    
    // Jika file sudah ada, return
    if(file_exists($path)) {
        return;
    }
    
    // Buat gambar default menggunakan GD
    if(function_exists('imagecreatetruecolor')) {
        $width = 200;
        $height = 200;
        $image = imagecreatetruecolor($width, $height);
        
        // Warna latar belakang (abu-abu terang)
        $bg = imagecolorallocate($image, 224, 224, 224);
        imagefill($image, 0, 0, $bg);
        
        // Warna untuk teks/icon
        $textColor = imagecolorallocate($image, 153, 153, 153);
        
        // Gambar icon user (sederhana)
        // Lingkaran kepala
        imagefilledellipse($image, 100, 70, 60, 60, $textColor);
        // Badan
        imagefilledellipse($image, 100, 180, 80, 60, $textColor);
        
        // Simpan sebagai JPEG
        imagejpeg($image, $path, 90);
        imagedestroy($image);
    } else {
        // Jika GD tidak tersedia, buat file kosong
        file_put_contents($path, '');
    }
}

// ============================================================
// PROSES UPDATE PROFIL
// ============================================================
if(isset($_POST['update'])) {
    $nama = mysqli_real_escape_string($conn, $_POST['nama']);
    $email = mysqli_real_escape_string($conn, $_POST['email']);
    $hp = mysqli_real_escape_string($conn, $_POST['hp']);
    
    // Variabel untuk query update
    $update_fields = "nama_lengkap='$nama', email='$email', no_hp='$hp'";
    
    // CEK APAKAH ADA FILE YANG DIUPLOAD
    if(isset($_FILES['foto']) && $_FILES['foto']['error'] === UPLOAD_ERR_OK && $_FILES['foto']['name'] != "") {
        
        // Validasi tipe file
        $allowed_types = ['image/jpeg', 'image/png', 'image/gif', 'image/webp'];
        $finfo = finfo_open(FILEINFO_MIME_TYPE);
        $file_type = finfo_file($finfo, $_FILES['foto']['tmp_name']);
        finfo_close($finfo);
        
        // Validasi ukuran file (max 2MB)
        $max_size = 2 * 1024 * 1024; // 2MB
        
        if(in_array($file_type, $allowed_types) && $_FILES['foto']['size'] <= $max_size) {
            
            // Generate nama file unik
            $foto = time() . "_" . preg_replace('/[^a-zA-Z0-9._-]/', '', $_FILES['foto']['name']);
            
            // Pastikan folder ada
            $upload_dir = "../uploads/profile/";
            if(!is_dir($upload_dir)) {
                mkdir($upload_dir, 0777, true);
            }
            
            // Hapus foto lama jika ada - DENGAN PENGECEKAN
            if(!empty($data_user['foto']) && file_exists($upload_dir . $data_user['foto'])) {
                unlink($upload_dir . $data_user['foto']);
            }
            
            // Upload file
            if(move_uploaded_file($_FILES['foto']['tmp_name'], $upload_dir . $foto)) {
                $update_fields .= ", foto='$foto'";
            }
        } else {
            echo "<script>alert('File foto tidak valid! Gunakan format JPG, PNG, GIF, atau WEBP dengan ukuran maksimal 2MB.');</script>";
        }
    }
    
    // Eksekusi query update
    if(mysqli_query($conn, "UPDATE users SET $update_fields WHERE id='$id'")) {
        // Update session
        $_SESSION['nama'] = $nama;
        
        // Refresh data user
        $user = mysqli_query($conn, "SELECT * FROM users WHERE id='$id'");
        $data_user = mysqli_fetch_array($user);
        
        echo "<script>alert('Profil berhasil diperbarui'); window.location='profile.php';</script>";
    } else {
        echo "<script>alert('Gagal memperbarui profil: " . mysqli_error($conn) . "');</script>";
    }
    exit;
}

// ============================================================
// PROSES DELETE POSTINGAN
// ============================================================
if(isset($_GET['delete']) && isset($_GET['id']) && isset($_GET['type'])) {
    $post_id = (int)$_GET['id'];
    $type = $_GET['type'];
    
    if($type == 'marketplace') {
        $check = mysqli_query($conn, "SELECT * FROM marketplace_posts WHERE id='$post_id' AND user_id='$id'");
        if(mysqli_num_rows($check) > 0) {
            $post = mysqli_fetch_assoc($check);
            
            if(!empty($post['gambar'])) {
                $gambar_list = explode(",", $post['gambar']);
                foreach($gambar_list as $gambar) {
                    $gambar = trim($gambar);
                    if(!empty($gambar) && file_exists("../uploads/marketplace/" . $gambar)) {
                        unlink("../uploads/marketplace/" . $gambar);
                    }
                }
            }
            
            mysqli_query($conn, "DELETE FROM marketplace_posts WHERE id='$post_id' AND user_id='$id'");
            echo "<script>alert('Postingan marketplace berhasil dihapus!'); window.location='profile.php';</script>";
        }
    } elseif($type == 'lostfound') {
        $check = mysqli_query($conn, "SELECT * FROM lost_found WHERE id='$post_id' AND user_id='$id'");
        if(mysqli_num_rows($check) > 0) {
            $post = mysqli_fetch_assoc($check);
            
            if(!empty($post['gambar'])) {
                $gambar_list = explode(",", $post['gambar']);
                foreach($gambar_list as $gambar) {
                    $gambar = trim($gambar);
                    if(!empty($gambar) && file_exists("../uploads/lost&found/" . $gambar)) {
                        unlink("../uploads/lost&found/" . $gambar);
                    }
                }
            }
            
            mysqli_query($conn, "DELETE FROM lost_found WHERE id='$post_id' AND user_id='$id'");
            echo "<script>alert('Postingan lost & found berhasil dihapus!'); window.location='profile.php';</script>";
        }
    }
}

include "../includes/header.php";

// ============================================================
// FUNGSI UNTUK MENAMPILKAN ROLE
// ============================================================
function getRoleBadge($role) {
    $role_map = [
        'admin' => ['label' => 'Admin', 'class' => 'badge-role-admin', 'icon' => '👑'],
        'seller' => ['label' => 'Seller', 'class' => 'badge-role-seller', 'icon' => '🏪'],
        'user' => ['label' => 'Member', 'class' => 'badge-role-user', 'icon' => '👤'],
        'premium' => ['label' => 'Premium', 'class' => 'badge-role-premium', 'icon' => '⭐']
    ];
    
    $role_lower = strtolower($role);
    if (isset($role_map[$role_lower])) {
        return $role_map[$role_lower];
    }
    
    return ['label' => ucfirst($role), 'class' => 'badge-role-user', 'icon' => '👤'];
}

$role_info = getRoleBadge($data_user['role']);

// ============================================================
// KUMPULKAN FOTO UNTUK COVER COLLAGE (diambil dari postingan user)
// ============================================================
$cover_images = [];

$mp_cover = mysqli_query($conn, "SELECT gambar FROM marketplace_posts WHERE user_id='$id' AND gambar IS NOT NULL AND gambar != '' ORDER BY id DESC LIMIT 6");
while($row = mysqli_fetch_assoc($mp_cover)) {
    $first = trim(explode(",", $row['gambar'])[0]);
    if(!empty($first) && file_exists("../uploads/marketplace/" . $first)) {
        $cover_images[] = "../uploads/marketplace/" . $first;
    }
}

$lf_cover = mysqli_query($conn, "SELECT gambar FROM lost_found WHERE user_id='$id' AND gambar IS NOT NULL AND gambar != '' ORDER BY id DESC LIMIT 6");
while($row = mysqli_fetch_assoc($lf_cover)) {
    $first = trim(explode(",", $row['gambar'])[0]);
    if(!empty($first) && file_exists("../uploads/lost&found/" . $first)) {
        $cover_images[] = "../uploads/lost&found/" . $first;
    }
}

// Batasi maksimal 8 foto untuk mosaic, acak sedikit supaya variatif tiap load tetap stabil per request
$cover_images = array_slice($cover_images, 0, 8);

// ============================================================
// TOTAL POSTINGAN
// ============================================================
$total_marketplace_all = mysqli_num_rows(mysqli_query($conn, "SELECT id FROM marketplace_posts WHERE user_id='$id'"));
$total_lostfound_all   = mysqli_num_rows(mysqli_query($conn, "SELECT id FROM lost_found WHERE user_id='$id'"));
$total_posts = $total_marketplace_all + $total_lostfound_all;

// Total khusus untuk badge tab Marketplace & Lost & Found (tidak menghitung yang masih pending & belum dibayar)
$total_marketplace = mysqli_num_rows(mysqli_query($conn, "SELECT id FROM marketplace_posts WHERE user_id='$id' AND NOT (status='pending' AND is_paid='0')"));
$total_lostfound   = mysqli_num_rows(mysqli_query($conn, "SELECT id FROM lost_found WHERE user_id='$id' AND NOT (status='pending' AND is_paid='0')"));

// ============================================================
// DATA PENDING (BELUM DIBAYAR) - GABUNGAN MARKETPLACE & LOST&FOUND
// ============================================================
$marketplace_pending_result = mysqli_query($conn, "SELECT *, 'marketplace' as type FROM marketplace_posts WHERE user_id='$id' AND status='pending' AND is_paid='0' ORDER BY created_at DESC");
$lostfound_pending_result   = mysqli_query($conn, "SELECT *, 'lostfound' as type FROM lost_found WHERE user_id='$id' AND status='pending' AND is_paid='0' AND jenis='lost' ORDER BY created_at DESC");

$pending_posts = [];
while($row = mysqli_fetch_assoc($marketplace_pending_result)) { $pending_posts[] = $row; }
while($row = mysqli_fetch_assoc($lostfound_pending_result))   { $pending_posts[] = $row; }

usort($pending_posts, function($a, $b) {
    return strtotime($b['created_at']) - strtotime($a['created_at']);
});

$total_pending = count($pending_posts);
?>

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

.profile-container {
    max-width: 1200px;
    margin: 0 auto;
    padding: 0 0 4rem;
}

/* ============================================================
   PINTEREST-STYLE COVER / BANNER
   ============================================================ */
.cover-banner {
    width: 100%;
    height: 260px;
    border-radius: 0 0 var(--radius-lg) var(--radius-lg);
    overflow: hidden;
    position: relative;
    background: var(--sand-dim);
    display: flex;
    align-items: center;
    justify-content: center;
}

.cover-banner .cover-empty-state {
    display: flex;
    flex-direction: column;
    align-items: center;
    gap: 8px;
    color: var(--text-soft);
}

.cover-banner .cover-empty-state i {
    font-size: 2rem;
    opacity: 0.4;
}

.cover-banner .cover-empty-state span {
    font-family: var(--font-body);
    font-size: 14px;
    font-weight: 600;
    opacity: 0.6;
}

.cover-banner.has-collage {
    display: grid;
    grid-template-columns: repeat(4, 1fr);
    grid-auto-rows: 130px;
    gap: 3px;
    background: var(--sand-dim);
}

.cover-banner.has-collage img {
    width: 100%;
    height: 100%;
    object-fit: cover;
    display: block;
    filter: saturate(1.02);
}

.cover-banner .cover-fade {
    position: absolute;
    inset: 0;
    background: linear-gradient(180deg, rgba(16,48,43,0) 40%, rgba(16,48,43,0.25) 100%);
    pointer-events: none;
}

/* Header row: avatar overlaps bottom of cover */
.profile-header-row {
    max-width: 1200px;
    margin: 0 auto;
    padding: 0 1.5rem;
    display: flex;
    align-items: flex-end;
    justify-content: space-between;
    gap: 1.5rem;
    margin-top: -64px;
    position: relative;
    z-index: 3;
    flex-wrap: wrap;
}

.profile-header-left {
    display: flex;
    align-items: flex-end;
    gap: 1.2rem;
}

.profile-avatar-wrap {
    flex-shrink: 0;
}

.profile-avatar {
    width: 128px;
    height: 128px;
    border-radius: 50%;
    object-fit: cover;
    border: 5px solid var(--white);
    background: #e0e0e0;
    box-shadow: 0 10px 24px rgba(16,48,43,0.25);
    display: block;
}

.profile-identity {
    padding-bottom: 6px;
}

.profile-name {
    font-family: var(--font-display);
    font-size: 28px;
    font-weight: 700;
    color: var(--ink);
    margin-bottom: 4px;
    display: flex;
    align-items: center;
    gap: 10px;
    flex-wrap: wrap;
}

.profile-role-badge {
    display: inline-flex;
    align-items: center;
    gap: 6px;
    padding: 4px 14px;
    border-radius: 999px;
    font-family: var(--font-body);
    font-size: 11.5px;
    font-weight: 700;
    letter-spacing: 0.03em;
    vertical-align: middle;
}

.badge-role-admin { background: var(--coral-deep); color: #fff; }
.badge-role-seller { background: var(--teal-mid); color: #fff; }
.badge-role-user { background: var(--sand-dim); color: var(--text-soft); }
.badge-role-premium { background: linear-gradient(135deg, var(--gold), #f7c948); color: #3a2c00; }

.profile-stats-line {
    color: var(--text-soft);
    font-size: 14.5px;
    font-weight: 600;
}

.profile-stats-line .dot {
    margin: 0 6px;
    opacity: 0.5;
}

.profile-stats-line .pending-flag {
    display: inline-flex;
    align-items: center;
    gap: 5px;
    color: var(--coral-deep);
    font-weight: 700;
}

.profile-header-actions {
    display: flex;
    align-items: center;
    gap: 10px;
    padding-bottom: 10px;
}

.btn-edit-profil {
    display: inline-flex;
    align-items: center;
    gap: 8px;
    padding: 12px 26px;
    background: var(--ink);
    color: #fff;
    border: none;
    border-radius: 999px;
    font-family: var(--font-body);
    font-weight: 700;
    font-size: 14.5px;
    cursor: pointer;
    transition: all 0.25s ease;
    white-space: nowrap;
}

.btn-edit-profil:hover {
    background: var(--teal-deep);
    transform: translateY(-1px);
}

.btn-favorite-pill {
    display: inline-flex;
    align-items: center;
    gap: 8px;
    padding: 12px 22px;
    background: var(--coral-light);
    color: var(--coral-deep);
    border: none;
    border-radius: 999px;
    font-family: var(--font-body);
    font-weight: 700;
    font-size: 14.5px;
    cursor: pointer;
    transition: all 0.25s ease;
    white-space: nowrap;
}

.btn-favorite-pill:hover {
    background: var(--coral);
    color: #fff;
}

/* Meta row: email / phone under name */
.profile-meta-row {
    max-width: 1200px;
    margin: 14px auto 0;
    padding: 0 1.5rem;
    display: flex;
    gap: 22px;
    flex-wrap: wrap;
    color: var(--text-soft);
    font-size: 14px;
}

.profile-meta-row .meta-item {
    display: flex;
    align-items: center;
    gap: 7px;
}

.profile-meta-row .meta-item i {
    color: var(--teal-mid);
}

/* ============================================================
   PENDING PAYMENT BANNER
   ============================================================ */
.pending-banner {
    max-width: 1200px;
    margin: 18px auto 0;
    padding: 0 1.5rem;
}

.pending-banner .pending-banner-inner {
    display: flex;
    align-items: center;
    gap: 14px;
    background: var(--coral-light);
    border: 1px solid rgba(226,80,47,0.25);
    border-radius: var(--radius-md);
    padding: 14px 20px;
    flex-wrap: wrap;
}

.pending-banner .pending-banner-inner i.icon-clock {
    font-size: 1.4rem;
    color: var(--coral-deep);
    flex-shrink: 0;
}

.pending-banner .pending-banner-inner .pending-text {
    flex: 1;
    min-width: 200px;
    font-size: 14px;
    color: #7a2e1a;
    font-weight: 600;
}

.pending-banner .pending-banner-inner .pending-text strong {
    color: var(--coral-deep);
}

.pending-banner .pending-banner-inner .btn-view-pending {
    display: inline-flex;
    align-items: center;
    gap: 7px;
    padding: 9px 20px;
    background: var(--coral-deep);
    color: #fff;
    border: none;
    border-radius: 999px;
    font-family: var(--font-body);
    font-weight: 700;
    font-size: 13.5px;
    cursor: pointer;
    text-decoration: none;
    transition: all 0.25s ease;
    white-space: nowrap;
}

.pending-banner .pending-banner-inner .btn-view-pending:hover {
    background: var(--coral);
    transform: translateY(-1px);
}

/* ============================================================
   PINTEREST-STYLE UNDERLINE TABS
   ============================================================ */
.pin-tabs {
    max-width: 1200px;
    margin: 26px auto 0;
    padding: 0 1.5rem;
    display: flex;
    gap: 2rem;
    border-bottom: 1px solid var(--line-soft);
    flex-wrap: wrap;
}

.pin-tabs .pin-tab-btn {
    background: none;
    border: none;
    padding: 12px 2px 14px;
    font-family: var(--font-body);
    font-weight: 700;
    font-size: 15px;
    color: var(--text-soft);
    cursor: pointer;
    position: relative;
    transition: color 0.2s ease;
    display: inline-flex;
    align-items: center;
    gap: 6px;
}

.pin-tabs .pin-tab-btn:hover {
    color: var(--ink);
}

.pin-tabs .pin-tab-btn.active {
    color: var(--ink);
}

.pin-tabs .pin-tab-btn.active::after {
    content: "";
    position: absolute;
    left: 0;
    right: 0;
    bottom: -1px;
    height: 3px;
    border-radius: 3px 3px 0 0;
    background: var(--ink);
}

.pin-tabs .pin-tab-btn .count {
    color: var(--text-soft);
    font-weight: 600;
    margin-left: 3px;
}

.pin-tabs .pin-tab-btn .count.count-pending {
    color: var(--coral-deep);
}

/* ============================================================
   CONTENT AREA
   ============================================================ */
.profile-content {
    max-width: 1200px;
    margin: 1.8rem auto 0;
    padding: 0 1.5rem;
}

.tab-content { display: none; }
.tab-content.active { display: block; }

/* ============================================================
   GRID CARDS (style marketplace card-item)
   ============================================================ */
.card-grid {
    display: grid;
    grid-template-columns: repeat(auto-fill, minmax(220px, 1fr));
    gap: 1.2rem;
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
    cursor: pointer;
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

.card-item .card-actions-overlay {
    position: absolute;
    top: 10px;
    right: 10px;
    display: flex;
    gap: 6px;
    opacity: 0;
    transition: opacity 0.3s ease;
    z-index: 2;
}

.card-item:hover .card-actions-overlay {
    opacity: 1;
}

.card-item .card-actions-overlay .btn-action-icon {
    display: inline-flex;
    align-items: center;
    justify-content: center;
    width: 36px;
    height: 36px;
    border-radius: 50%;
    border: none;
    cursor: pointer;
    font-size: 14px;
    transition: all 0.2s ease;
    text-decoration: none;
    background: #FFFFFF;
    color: var(--ink);
    box-shadow: 0 2px 10px rgba(0,0,0,0.15);
}

.card-item .card-actions-overlay .btn-action-icon i { color: var(--ink); }

.card-item .card-actions-overlay .btn-action-icon:hover {
    transform: scale(1.1);
    box-shadow: 0 4px 15px rgba(0,0,0,0.25);
}

.card-item .card-actions-overlay .btn-edit-icon:hover { background: var(--sea-foam); }
.card-item .card-actions-overlay .btn-edit-icon:hover i { color: var(--teal-deep); }
.card-item .card-actions-overlay .btn-delete-icon:hover { background: var(--coral-light); }
.card-item .card-actions-overlay .btn-delete-icon:hover i { color: var(--coral-deep); }

.card-item .card-body {
    padding: 0.9rem 1rem 1.05rem;
    flex: 1;
    display: flex;
    flex-direction: column;
    cursor: pointer;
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

.card-item .card-body .badge.badge-status {
    border: none;
    padding: 0.18rem 0.7rem;
    border-radius: 999px;
    font-weight: 700;
    font-size: 0.62rem;
    text-transform: uppercase;
    letter-spacing: 0.03em;
}

.card-item .card-body .badge.badge-approved { background: #d4edda !important; color: #155724 !important; }
.card-item .card-body .badge.badge-pending { background: #fff3cd !important; color: #856404 !important; }
.card-item .card-body .badge.badge-rejected { background: #f8d7da !important; color: #721c24 !important; }
.card-item .card-body .badge.badge-hilang { background: #f8d7da !important; color: #721c24 !important; }
.card-item .card-body .badge.badge-ditemukan { background: #d4edda !important; color: #155724 !important; }

.card-item .card-body .badge.badge-views {
    border: none;
    padding: 0.18rem 0.7rem;
    border-radius: 999px;
    font-weight: 600;
    font-size: 0.66rem;
    background: var(--sand-dim) !important;
    color: var(--text-soft) !important;
}

.card-item .card-body .badge.badge-type {
    border: none;
    padding: 0.18rem 0.7rem;
    border-radius: 999px;
    font-weight: 700;
    font-size: 0.6rem;
    background: var(--ink) !important;
    color: #ffffff !important;
}

.card-item .card-body .card-footer {
    margin-top: auto;
    display: flex;
    justify-content: space-between;
    align-items: center;
    padding-top: 0.6rem;
    border-top: 1px solid var(--line-soft);
    flex-wrap: wrap;
    gap: 0.3rem;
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

/* ============================================================
   COUNTDOWN TIMER PADA CARD PENDING
   ============================================================ */
.card-item .card-body .countdown-row {
    display: inline-flex;
    align-items: center;
    gap: 6px;
    font-size: 0.72rem;
    font-weight: 700;
    color: var(--coral-deep);
    background: var(--coral-light);
    padding: 4px 11px;
    border-radius: 999px;
    width: fit-content;
    margin-bottom: 0.6rem;
    transition: all 0.3s ease;
}

.card-item .card-body .countdown-row.expired {
    color: #721c24;
    background: #f8d7da;
}

/* ============================================================
   PENDING CARD ACTIONS (Lanjutkan Bayar / Hapus)
   ============================================================ */
.card-item .card-body .pending-actions {
    margin-top: auto;
    display: flex;
    gap: 0.5rem;
    padding-top: 0.6rem;
    border-top: 1px solid var(--line-soft);
}

.card-item .card-body .pending-actions .btn-continue-pay {
    flex: 1;
    display: inline-flex;
    align-items: center;
    justify-content: center;
    gap: 6px;
    padding: 9px 10px;
    background: var(--coral);
    color: #fff;
    border: none;
    border-radius: 999px;
    font-family: var(--font-body);
    font-weight: 700;
    font-size: 0.75rem;
    text-decoration: none;
    transition: all 0.25s ease;
}

.card-item .card-body .pending-actions .btn-continue-pay:hover {
    background: var(--coral-deep);
    transform: translateY(-1px);
}

.card-item .card-body .pending-actions .btn-cancel-pending {
    display: inline-flex;
    align-items: center;
    justify-content: center;
    padding: 9px 13px;
    background: var(--sand-dim);
    color: var(--text-soft);
    border: none;
    border-radius: 999px;
    font-size: 0.75rem;
    font-weight: 700;
    text-decoration: none;
    transition: all 0.25s ease;
}

.card-item .card-body .pending-actions .btn-cancel-pending:hover {
    background: #f8d7da;
    color: #721c24;
}

/* ============================================================
   EMPTY STATE
   ============================================================ */
.empty-state {
    text-align: center;
    padding: 3.5rem 2.5rem;
    background: var(--white);
    border-radius: var(--radius-md);
    border: 1px solid #e5e5e5;
    max-width: 460px;
    margin: 0 auto;
}

.empty-state .empty-icon {
    font-size: 2.6rem;
    margin-bottom: 1.25rem;
    display: block;
    opacity: 0.5;
}

.empty-state h3 {
    font-family: var(--font-display);
    font-size: 1.4rem;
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

.empty-state .btn-create {
    display: inline-flex;
    align-items: center;
    gap: 8px;
    padding: 0.7rem 1.7rem;
    background: var(--teal-mid);
    color: #ffffff;
    text-decoration: none;
    border-radius: 999px;
    font-family: var(--font-body);
    font-weight: 600;
    font-size: 0.9rem;
    transition: all 0.3s ease;
}

.empty-state .btn-create:hover {
    background: var(--teal-deep);
    gap: 12px;
    color: #ffffff;
}

/* ============================================================
   EDIT PROFILE MODAL (Pinterest opens edit as an overlay panel)
   ============================================================ */
.modal-overlay {
    display: none;
    position: fixed;
    inset: 0;
    background: rgba(16,48,43,0.45);
    z-index: 100;
    align-items: center;
    justify-content: center;
    padding: 20px;
}

.modal-overlay.open {
    display: flex;
}

.modal-box {
    background: var(--white);
    border-radius: var(--radius-lg);
    max-width: 480px;
    width: 100%;
    max-height: 90vh;
    overflow-y: auto;
    padding: 1.8rem;
    box-shadow: var(--shadow-deep);
    position: relative;
}

.modal-box .modal-close {
    position: absolute;
    top: 18px;
    right: 18px;
    width: 34px;
    height: 34px;
    border-radius: 50%;
    border: none;
    background: var(--sand-dim);
    color: var(--ink);
    font-size: 15px;
    cursor: pointer;
    display: flex;
    align-items: center;
    justify-content: center;
    transition: all 0.2s ease;
}

.modal-box .modal-close:hover {
    background: var(--coral-light);
    color: var(--coral-deep);
}

.modal-box h5 {
    font-family: var(--font-display);
    font-size: 20px;
    font-weight: 700;
    color: var(--ink);
    margin-bottom: 22px;
    padding-right: 30px;
}

.form-group { margin-bottom: 18px; }

.form-group label {
    display: block;
    font-family: var(--font-body);
    font-weight: 700;
    color: var(--text-soft);
    margin-bottom: 6px;
    font-size: 13px;
}

.form-group input {
    width: 100%;
    padding: 10px 14px;
    border: 1.5px solid var(--line-soft);
    border-radius: var(--radius-sm);
    font-size: 14px;
    font-family: var(--font-body);
    transition: 0.3s;
    background: #f8f9fa;
}

.form-group input:focus {
    outline: none;
    border-color: var(--teal-mid);
    background: var(--white);
    box-shadow: 0 0 0 3px rgba(23, 104, 95, 0.1);
}

.form-group input[type="file"] {
    padding: 8px;
    background: #f8f9fa;
}

.current-foto-preview {
    margin-top: 10px;
    display: flex;
    align-items: center;
    gap: 10px;
}

.current-foto-preview img {
    width: 56px;
    height: 56px;
    border-radius: 50%;
    object-fit: cover;
    border: 2px solid var(--line-soft);
}

.current-foto-preview small { color: var(--text-soft); }

.btn-save {
    background: var(--ink);
    color: #fff;
    border: none;
    padding: 13px 35px;
    border-radius: 999px;
    font-family: var(--font-body);
    font-size: 15px;
    font-weight: 700;
    cursor: pointer;
    transition: all 0.3s ease;
    width: 100%;
    margin-top: 6px;
}

.btn-save:hover {
    background: var(--teal-deep);
    transform: translateY(-2px);
}

/* ============================================================
   RESPONSIVE
   ============================================================ */
@media (max-width: 768px) {
    .cover-banner { height: 180px; border-radius: 0 0 var(--radius-md) var(--radius-md); }
    .cover-banner.has-collage { grid-auto-rows: 90px; }
    .profile-header-row { margin-top: -48px; }
    .profile-avatar { width: 96px; height: 96px; border-width: 4px; }
    .profile-name { font-size: 22px; }
    .profile-header-actions { padding-bottom: 4px; }
    .btn-edit-profil, .btn-favorite-pill { padding: 10px 18px; font-size: 13.5px; }
    .pin-tabs { gap: 1.2rem; }
    .pin-tabs .pin-tab-btn { font-size: 14px; }
    .card-grid { grid-template-columns: repeat(2, 1fr); gap: 0.8rem; }
    .pending-banner .pending-banner-inner { flex-direction: column; align-items: flex-start; }
    .pending-banner .pending-banner-inner .btn-view-pending { width: 100%; justify-content: center; }
}

@media (max-width: 480px) {
    .profile-header-row { flex-direction: column; align-items: flex-start; }
    .profile-header-actions { padding-bottom: 0; margin-top: 10px; width: 100%; }
    .btn-edit-profil, .btn-favorite-pill { flex: 1; justify-content: center; }
    .card-grid { grid-template-columns: 1fr; }
}
</style>

<div class="profile-container">

    <!-- ========================================== -->
    <!-- COVER BANNER (collage foto postingan / netral saat kosong) -->
    <!-- ========================================== -->
    <div class="cover-banner <?php echo count($cover_images) > 0 ? 'has-collage' : ''; ?>">
        <?php if(count($cover_images) > 0): ?>
            <?php foreach($cover_images as $img): ?>
                <img src="<?php echo $img; ?>" alt="" loading="lazy">
            <?php endforeach; ?>
            <div class="cover-fade"></div>
        <?php else: ?>
            <div class="cover-empty-state">
                <i class="fas fa-image"></i>
                <span>Belum ada foto postingan</span>
            </div>
        <?php endif; ?>
    </div>

    <!-- ========================================== -->
    <!-- HEADER: AVATAR + NAMA + AKSI (overlap banner, style Pinterest) -->
    <!-- ========================================== -->
    <?php 
    $foto_db = isset($data_user['foto']) ? $data_user['foto'] : '';
    if(!empty($foto_db) && file_exists("../uploads/profile/" . $foto_db)) {
        $foto_url = "../uploads/profile/" . $foto_db;
    } else {
        $foto_url = getProfilePhoto('');
    }
    ?>
    <div class="profile-header-row">
        <div class="profile-header-left">
            <div class="profile-avatar-wrap">
                <img src="<?php echo $foto_url; ?>"
                     class="profile-avatar"
                     alt="Foto Profil"
                     onerror="this.onerror=null; this.src='data:image/svg+xml,%3Csvg xmlns=\'http://www.w3.org/2000/svg\' width=\'150\' height=\'150\' viewBox=\'0 0 150 150\'%3E%3Crect width=\'150\' height=\'150\' fill=\'%23e0e0e0\'/%3E%3Ctext x=\'75\' y=\'85\' font-family=\'Arial\' font-size=\'60\' text-anchor=\'middle\' fill=\'%23999\'%3E👤%3C/text%3E%3C/svg%3E';">
            </div>
            <div class="profile-identity">
                <div class="profile-name">
                    <?php echo htmlspecialchars($data_user['nama_lengkap']); ?>
                    <span class="profile-role-badge <?php echo $role_info['class']; ?>">
                        <?php echo $role_info['icon']; ?> <?php echo $role_info['label']; ?>
                    </span>
                </div>
                <div class="profile-stats-line">
                    <?php echo $total_posts; ?> postingan
                    <span class="dot">•</span>
                    <?php echo $total_marketplace; ?> marketplace
                    <span class="dot">•</span>
                    <?php echo $total_lostfound; ?> lost&amp;found
                    <?php if($total_pending > 0): ?>
                    <span class="dot">•</span>
                    <span class="pending-flag"><i class="fas fa-clock"></i> <?php echo $total_pending; ?> menunggu bayar</span>
                    <?php endif; ?>
                </div>
            </div>
        </div>

        <div class="profile-header-actions">
            <a href="favorites.php" class="btn-favorite-pill">
                <i class="fas fa-heart"></i> Favorit
            </a>
            <?php if($data_user['role'] == 'seller' || $data_user['role'] == 'admin'): ?>
            <a href="../marketplace/seller_dashboard.php" class="btn-favorite-pill" style="background: var(--sea-foam); color: var(--teal-deep);">
                <i class="fas fa-chart-line"></i> Dashboard
            </a>
            <?php endif; ?>
            <button type="button" class="btn-edit-profil" onclick="openEditModal()">
                <i class="fas fa-pen"></i> Edit Profil
            </button>
        </div>
    </div>

    <!-- Meta info: email & no hp, mirip bio singkat Pinterest -->
    <div class="profile-meta-row">
        <span class="meta-item"><i class="fas fa-envelope"></i> <?php echo htmlspecialchars($data_user['email']); ?></span>
        <span class="meta-item"><i class="fas fa-phone"></i> <?php echo htmlspecialchars($data_user['no_hp'] ?: '-'); ?></span>
    </div>

    <!-- ========================================== -->
    <!-- BANNER PENGINGAT PEMBAYARAN PENDING -->
    <!-- ========================================== -->
    <?php if($total_pending > 0): ?>
    <div class="pending-banner">
        <div class="pending-banner-inner">
            <i class="fas fa-clock icon-clock"></i>
            <span class="pending-text">
                Anda punya <strong><?php echo $total_pending; ?> postingan</strong> yang belum dibayar. Batas waktu <strong>10 menit</strong> sejak dibuat, lewat dari itu otomatis terhapus.
            </span>
            <a href="#" class="btn-view-pending" onclick="showTab('pending', document.querySelector('[data-tab=\'pending\']')); return false;">
                <i class="fas fa-credit-card"></i> Lihat & Bayar
            </a>
        </div>
    </div>
    <?php endif; ?>

    <!-- ========================================== -->
    <!-- TABS (Pinterest underline style) -->
    <!-- ========================================== -->
    <div class="pin-tabs">
        <button class="pin-tab-btn active" data-tab="all" onclick="showTab('all', this)">
            Semua <span class="count"><?php echo $total_posts; ?></span>
        </button>
        <button class="pin-tab-btn" data-tab="marketplace" onclick="showTab('marketplace', this)">
            Marketplace <span class="count"><?php echo $total_marketplace; ?></span>
        </button>
        <button class="pin-tab-btn" data-tab="lostfound" onclick="showTab('lostfound', this)">
            Lost &amp; Found <span class="count"><?php echo $total_lostfound; ?></span>
        </button>
        <button class="pin-tab-btn" data-tab="pending" onclick="showTab('pending', this)">
            <i class="fas fa-clock" style="color:var(--gold);"></i> Menunggu Pembayaran <span class="count count-pending"><?php echo $total_pending; ?></span>
        </button>
    </div>

    <!-- ========================================== -->
    <!-- CONTENT -->
    <!-- ========================================== -->
    <div class="profile-content">

        <!-- TAB ALL -->
        <div id="tab-all" class="tab-content active">
            <?php 
            $all_posts = [];

            $marketplace_query = mysqli_query($conn, "SELECT *, 'marketplace' as type FROM marketplace_posts WHERE user_id='$id'");
            while($row = mysqli_fetch_assoc($marketplace_query)) {
                $all_posts[] = $row;
            }

            $lostfound_query = mysqli_query($conn, "SELECT *, 'lostfound' as type FROM lost_found WHERE user_id='$id'");
            while($row = mysqli_fetch_assoc($lostfound_query)) {
                $all_posts[] = $row;
            }

            usort($all_posts, function($a, $b) {
                return $b['id'] - $a['id'];
            });

            if(count($all_posts) > 0): 
            ?>
            <div class="card-grid">
                <?php foreach($all_posts as $post): 
                    if($post['type'] == 'marketplace'):
                        $gambar_list = !empty($post['gambar']) ? explode(",", $post['gambar']) : [];
                        $gambar_utama = !empty($gambar_list[0]) ? trim($gambar_list[0]) : '';
                        $image_path = "../uploads/marketplace/" . $gambar_utama;
                        $image_exists = !empty($gambar_utama) && file_exists($image_path);
                        $harga = !empty($post['harga']) ? 'Rp ' . number_format($post['harga'], 0, ',', '.') : 'Gratis';
                        $status_class = $post['status'] == 'approved' ? 'badge-approved' : ($post['status'] == 'pending' ? 'badge-pending' : 'badge-rejected');
                        $status_text = ucfirst($post['status']);
                        $type_label = 'Marketplace';
                        $type_icon = '🛒';
                        $detail_link = "../marketplace/detail.php?id=" . $post['id'];
                        $delete_link = "?delete=1&id=" . $post['id'] . "&type=marketplace";
                        $edit_link = "../marketplace/edit.php?id=" . $post['id'];
                    else: // lostfound
                        $gambar_list = !empty($post['gambar']) ? explode(",", $post['gambar']) : [];
                        $gambar_utama = !empty($gambar_list[0]) ? trim($gambar_list[0]) : '';
                        $image_path = "../uploads/lost&found/" . $gambar_utama;
                        $image_exists = !empty($gambar_utama) && file_exists($image_path);
                        $harga = '';
                        $jenis = strtolower($post['jenis'] ?? '');
                        if(strpos($jenis, 'hilang') !== false || strpos($jenis, 'lost') !== false) {
                            $status_class = 'badge-hilang';
                            $status_text = 'Hilang';
                        } elseif(strpos($jenis, 'ketemu') !== false || strpos($jenis, 'ditemukan') !== false || strpos($jenis, 'found') !== false) {
                            $status_class = 'badge-ditemukan';
                            $status_text = 'Ditemukan';
                        } else {
                            $status_class = 'badge-pending';
                            $status_text = ucfirst($post['jenis'] ?? 'Unknown');
                        }
                        $type_label = 'Lost & Found';
                        $type_icon = '🔍';
                        $detail_link = "detail.php?id=" . $post['id'];
                        $delete_link = "?delete=1&id=" . $post['id'] . "&type=lostfound";
                        $edit_link = "edit_lostfound.php?id=" . $post['id'];
                    endif;
                ?>
                <div class="card-item">
                    <div class="card-actions-overlay">
                        <a href="<?php echo $edit_link; ?>" class="btn-action-icon btn-edit-icon" title="Edit">
                            <i class="fas fa-pen"></i>
                        </a>
                        <a href="<?php echo $delete_link; ?>" class="btn-action-icon btn-delete-icon" onclick="return confirm('Yakin ingin menghapus postingan ini?')" title="Hapus">
                            <i class="fas fa-trash"></i>
                        </a>
                    </div>

                    <a href="<?php echo $detail_link; ?>" style="text-decoration: none; color: inherit; display: contents;">

                        <div class="card-image-wrapper">
                            <?php if ($image_exists): ?>
                                <img
                                    src="<?php echo $image_path; ?>"
                                    alt="<?php echo htmlspecialchars($post['judul'] ?? $post['nama_produk'] ?? ''); ?>"
                                    loading="lazy"
                                    onerror="this.style.display='none';this.parentElement.innerHTML='<div class=\'no-image-placeholder\'><i class=\'fas fa-image\'></i><span>Gambar tidak tersedia</span></div>';">
                            <?php else: ?>
                                <div class="no-image-placeholder">
                                    <i class="fas fa-image"></i>
                                    <span>Tidak ada gambar</span>
                                </div>
                            <?php endif; ?>
                        </div>

                        <div class="card-body">
                            <h5 class="card-title"><?php echo htmlspecialchars($post['judul'] ?? $post['nama_produk'] ?? 'Tanpa Judul'); ?></h5>
                            <div class="card-meta">
                                <span class="badge badge-type"><?php echo $type_icon . ' ' . $type_label; ?></span>
                                <?php if($post['type'] == 'marketplace'): ?>
                                    <span class="badge badge-price"><?php echo $harga; ?></span>
                                <?php endif; ?>
                                <span class="badge badge-status <?php echo $status_class; ?>">
                                    <?php echo $status_text; ?>
                                </span>
                            </div>
                            <div class="card-footer">
                                <span class="item-info">
                                    <i class="fas fa-clock"></i>
                                    <?php echo date('d M Y', strtotime($post['created_at'] ?? $post['tanggal'] ?? 'now')); ?>
                                </span>
                                <?php if($post['type'] == 'marketplace'): ?>
                                <span class="item-info">
                                    <i class="fas fa-map-marker-alt"></i>
                                    <?php echo htmlspecialchars($post['kota'] ?? 'Batam'); ?>
                                </span>
                                <?php else: ?>
                                <span class="item-info">
                                    <i class="fas fa-map-marker-alt"></i>
                                    <?php echo htmlspecialchars($post['lokasi'] ?? 'Tidak diketahui'); ?>
                                </span>
                                <?php endif; ?>
                            </div>
                        </div>

                    </a>
                </div>
                <?php endforeach; ?>
            </div>
            <?php else: ?>
            <div class="empty-state">
                <span class="empty-icon">📭</span>
                <h3>Belum Ada Postingan</h3>
                <p>Anda belum memiliki postingan.</p>
            </div>
            <?php endif; ?>
        </div>

        <!-- TAB MARKETPLACE -->
        <div id="tab-marketplace" class="tab-content">
            <?php 
            $marketplace_posts = mysqli_query($conn, "SELECT *, 'marketplace' as type FROM marketplace_posts WHERE user_id='$id' AND NOT (status='pending' AND is_paid='0') ORDER BY id DESC");
            if(mysqli_num_rows($marketplace_posts) > 0): 
            ?>
            <div class="card-grid">
                <?php while($post = mysqli_fetch_assoc($marketplace_posts)): 
                    $gambar_list = !empty($post['gambar']) ? explode(",", $post['gambar']) : [];
                    $gambar_utama = !empty($gambar_list[0]) ? trim($gambar_list[0]) : '';
                    $image_path = "../uploads/marketplace/" . $gambar_utama;
                    $image_exists = !empty($gambar_utama) && file_exists($image_path);
                    $harga = !empty($post['harga']) ? 'Rp ' . number_format($post['harga'], 0, ',', '.') : 'Gratis';
                    $status_class = $post['status'] == 'approved' ? 'badge-approved' : ($post['status'] == 'pending' ? 'badge-pending' : 'badge-rejected');
                    $status_text = ucfirst($post['status']);
                ?>
                <div class="card-item">
                    <div class="card-actions-overlay">
                        <a href="../marketplace/edit.php?id=<?php echo $post['id']; ?>" class="btn-action-icon btn-edit-icon" title="Edit">
                            <i class="fas fa-pen"></i>
                        </a>
                        <a href="?delete=1&id=<?php echo $post['id']; ?>&type=marketplace" class="btn-action-icon btn-delete-icon" onclick="return confirm('Yakin ingin menghapus postingan ini?')" title="Hapus">
                            <i class="fas fa-trash"></i>
                        </a>
                    </div>

                    <a href="../marketplace/detail.php?id=<?php echo $post['id']; ?>" style="text-decoration: none; color: inherit; display: contents;">

                        <div class="card-image-wrapper">
                            <?php if ($image_exists): ?>
                                <img src="<?php echo $image_path; ?>" alt="<?php echo htmlspecialchars($post['judul']); ?>" loading="lazy" onerror="this.style.display='none';this.parentElement.innerHTML='<div class=\'no-image-placeholder\'><i class=\'fas fa-image\'></i><span>Gambar tidak tersedia</span></div>';">
                            <?php else: ?>
                                <div class="no-image-placeholder">
                                    <i class="fas fa-image"></i>
                                    <span>Tidak ada gambar</span>
                                </div>
                            <?php endif; ?>
                        </div>

                        <div class="card-body">
                            <h5 class="card-title"><?php echo htmlspecialchars($post['judul']); ?></h5>
                            <div class="card-meta">
                                <span class="badge badge-price"><?php echo $harga; ?></span>
                                <span class="badge badge-status <?php echo $status_class; ?>"><?php echo $status_text; ?></span>
                            </div>
                            <div class="card-footer">
                                <span class="item-info"><i class="fas fa-clock"></i> <?php echo date('d M Y', strtotime($post['created_at'])); ?></span>
                                <span class="item-info"><i class="fas fa-map-marker-alt"></i> <?php echo htmlspecialchars($post['kota'] ?? 'Batam'); ?></span>
                            </div>
                        </div>

                    </a>
                </div>
                <?php endwhile; ?>
            </div>
            <?php else: ?>
            <div class="empty-state">
                <span class="empty-icon">🛒</span>
                <h3>Belum Ada Postingan Marketplace</h3>
                <p>Mulai jualan di marketplace sekarang!</p>
                <a href="../marketplace/tambah.php" class="btn-create">
                    <i class="fas fa-plus-circle"></i> Tambah Produk
                </a>
            </div>
            <?php endif; ?>
        </div>

        <!-- TAB LOST & FOUND -->
        <div id="tab-lostfound" class="tab-content">
            <?php 
            $lostfound_posts = mysqli_query($conn, "SELECT *, 'lostfound' as type FROM lost_found WHERE user_id='$id' AND NOT (status='pending' AND is_paid='0') ORDER BY id DESC");
            if(mysqli_num_rows($lostfound_posts) > 0): 
            ?>
            <div class="card-grid">
                <?php while($post = mysqli_fetch_assoc($lostfound_posts)): 
                    $gambar_list = !empty($post['gambar']) ? explode(",", $post['gambar']) : [];
                    $gambar_utama = !empty($gambar_list[0]) ? trim($gambar_list[0]) : '';
                    $image_path = "../uploads/lost&found/" . $gambar_utama;
                    $image_exists = !empty($gambar_utama) && file_exists($image_path);

                    $jenis = strtolower($post['jenis'] ?? '');
                    if(strpos($jenis, 'hilang') !== false || strpos($jenis, 'lost') !== false) {
                        $status_class = 'badge-hilang';
                        $status_text = 'Hilang';
                    } elseif(strpos($jenis, 'ketemu') !== false || strpos($jenis, 'ditemukan') !== false || strpos($jenis, 'found') !== false) {
                        $status_class = 'badge-ditemukan';
                        $status_text = 'Ditemukan';
                    } else {
                        $status_class = 'badge-pending';
                        $status_text = ucfirst($post['jenis'] ?? 'Unknown');
                    }
                ?>
                <div class="card-item">
                    <div class="card-actions-overlay">
                        <a href="edit_lostfound.php?id=<?php echo $post['id']; ?>" class="btn-action-icon btn-edit-icon" title="Edit">
                            <i class="fas fa-pen"></i>
                        </a>
                        <a href="?delete=1&id=<?php echo $post['id']; ?>&type=lostfound" class="btn-action-icon btn-delete-icon" onclick="return confirm('Yakin ingin menghapus postingan ini?')" title="Hapus">
                            <i class="fas fa-trash"></i>
                        </a>
                    </div>

                    <a href="detail.php?id=<?php echo $post['id']; ?>" style="text-decoration: none; color: inherit; display: contents;">

                        <div class="card-image-wrapper">
                            <?php if ($image_exists): ?>
                                <img src="<?php echo $image_path; ?>" alt="<?php echo htmlspecialchars($post['judul']); ?>" loading="lazy" onerror="this.style.display='none';this.parentElement.innerHTML='<div class=\'no-image-placeholder\'><i class=\'fas fa-image\'></i><span>Gambar tidak tersedia</span></div>';">
                            <?php else: ?>
                                <div class="no-image-placeholder">
                                    <i class="fas fa-image"></i>
                                    <span>Tidak ada gambar</span>
                                </div>
                            <?php endif; ?>
                        </div>

                        <div class="card-body">
                            <h5 class="card-title"><?php echo htmlspecialchars($post['judul']); ?></h5>
                            <div class="card-meta">
                                <span class="badge badge-status <?php echo $status_class; ?>"><?php echo $status_text; ?></span>
                            </div>
                            <div class="card-footer">
                                <span class="item-info"><i class="fas fa-clock"></i> <?php echo date('d M Y', strtotime($post['created_at'] ?? $post['tanggal'] ?? 'now')); ?></span>
                                <span class="item-info"><i class="fas fa-map-marker-alt"></i> <?php echo htmlspecialchars($post['lokasi'] ?? 'Tidak diketahui'); ?></span>
                            </div>
                        </div>

                    </a>
                </div>
                <?php endwhile; ?>
            </div>
            <?php else: ?>
            <div class="empty-state">
                <span class="empty-icon">🔍</span>
                <h3>Belum Ada Postingan Lost & Found</h3>
                <p>Laporkan barang hilang atau temuan Anda!</p>
                <a href="tambah_lostfound.php" class="btn-create">
                    <i class="fas fa-plus-circle"></i> Buat Laporan
                </a>
            </div>
            <?php endif; ?>
        </div>

        <!-- TAB MENUNGGU PEMBAYARAN (marketplace/pending.php + lost&found/pending_lost.php) -->
        <div id="tab-pending" class="tab-content">
            <?php if($total_pending > 0): ?>
            <div class="card-grid">
                <?php foreach($pending_posts as $post):
                    if($post['type'] == 'marketplace'):
                        $gambar_list = !empty($post['gambar']) ? explode(",", $post['gambar']) : [];
                        $gambar_utama = !empty($gambar_list[0]) ? trim($gambar_list[0]) : '';
                        $image_path = "../uploads/marketplace/" . $gambar_utama;
                        $image_exists = !empty($gambar_utama) && file_exists($image_path);
                        $harga = !empty($post['harga']) ? 'Rp ' . number_format($post['harga'], 0, ',', '.') : 'Gratis';
                        $type_label = 'Marketplace';
                        $type_icon = '🛒';
                        $lokasi_text = $post['kota'] ?? 'Batam';
                        // Halaman pending.php marketplace menangani session + redirect ke payment.php
                        $pay_link = "../marketplace/pending.php?action=pay&id=" . $post['id'];
                        $delete_link = "?delete=1&id=" . $post['id'] . "&type=marketplace";
                    else: // lostfound
                        $gambar_list = !empty($post['gambar']) ? explode(",", $post['gambar']) : [];
                        $gambar_utama = !empty($gambar_list[0]) ? trim($gambar_list[0]) : '';
                        $image_path = "../uploads/lost&found/" . $gambar_utama;
                        $image_exists = !empty($gambar_utama) && file_exists($image_path);
                        $harga = '';
                        $type_label = 'Lost & Found';
                        $type_icon = '🔍';
                        $lokasi_text = $post['lokasi'] ?? 'Tidak diketahui';
                        // Halaman pending_lost.php menangani session + redirect ke payment_lost.php
                        $pay_link = "pending_lost.php?action=pay&id=" . $post['id'];
                        $delete_link = "?delete=1&id=" . $post['id'] . "&type=lostfound";
                    endif;
                ?>
                <div class="card-item">
                    <div class="card-image-wrapper" style="cursor:default;">
                        <?php if ($image_exists): ?>
                            <img
                                src="<?php echo $image_path; ?>"
                                alt="<?php echo htmlspecialchars($post['judul'] ?? ''); ?>"
                                loading="lazy"
                                onerror="this.style.display='none';this.parentElement.innerHTML='<div class=\'no-image-placeholder\'><i class=\'fas fa-image\'></i><span>Gambar tidak tersedia</span></div>';">
                        <?php else: ?>
                            <div class="no-image-placeholder">
                                <i class="fas fa-image"></i>
                                <span>Tidak ada gambar</span>
                            </div>
                        <?php endif; ?>
                    </div>

                    <div class="card-body" style="cursor:default;">
                        <h5 class="card-title"><?php echo htmlspecialchars($post['judul'] ?? 'Tanpa Judul'); ?></h5>
                        <div class="card-meta">
                            <span class="badge badge-type"><?php echo $type_icon . ' ' . $type_label; ?></span>
                            <?php if($post['type'] == 'marketplace'): ?>
                                <span class="badge badge-price"><?php echo $harga; ?></span>
                            <?php endif; ?>
                            <span class="badge badge-status badge-pending">
                                <i class="fas fa-clock"></i> Menunggu Bayar
                            </span>
                        </div>
                        <div class="countdown-row" data-expiry="<?php echo (strtotime($post['created_at']) + 600) * 1000; ?>">
                            <i class="fas fa-hourglass-half"></i>
                            <span class="pending-countdown">Sisa 10:00</span>
                        </div>
                        <div class="card-footer">
                            <span class="item-info">
                                <i class="fas fa-clock"></i>
                                <?php echo date('d M Y', strtotime($post['created_at'] ?? 'now')); ?>
                            </span>
                            <span class="item-info">
                                <i class="fas fa-map-marker-alt"></i>
                                <?php echo htmlspecialchars($lokasi_text); ?>
                            </span>
                        </div>
                        <div class="pending-actions">
                            <a href="<?php echo $pay_link; ?>" class="btn-continue-pay">
                                <i class="fas fa-credit-card"></i> Lanjutkan Bayar
                            </a>
                            <a href="<?php echo $delete_link; ?>" class="btn-cancel-pending" onclick="return confirm('Batalkan dan hapus postingan pending ini?')" title="Hapus">
                                <i class="fas fa-trash"></i>
                            </a>
                        </div>
                    </div>
                </div>
                <?php endforeach; ?>
            </div>
            <?php else: ?>
            <div class="empty-state">
                <span class="empty-icon">✅</span>
                <h3>Tidak Ada yang Menunggu Pembayaran</h3>
                <p>Semua postingan Anda sudah lunas atau memang tidak berbayar.</p>
            </div>
            <?php endif; ?>
        </div>

    </div>

</div>

<!-- ========================================== -->
<!-- MODAL EDIT PROFIL (gaya Pinterest: edit dibuka sebagai overlay) -->
<!-- ========================================== -->
<div class="modal-overlay" id="editModal" onclick="if(event.target === this) closeEditModal()">
    <div class="modal-box">
        <button type="button" class="modal-close" onclick="closeEditModal()">
            <i class="fas fa-times"></i>
        </button>
        <h5>✏️ Edit Profil</h5>

        <form method="POST" enctype="multipart/form-data">

            <div class="form-group">
                <label>Nama Lengkap</label>
                <input type="text" name="nama" value="<?php echo htmlspecialchars($data_user['nama_lengkap']); ?>" required>
            </div>

            <div class="form-group">
                <label>Email</label>
                <input type="email" name="email" value="<?php echo htmlspecialchars($data_user['email']); ?>" required>
            </div>

            <div class="form-group">
                <label>No HP</label>
                <input type="text" name="hp" value="<?php echo htmlspecialchars($data_user['no_hp']); ?>">
            </div>

            <div class="form-group">
                <label>Foto Profil</label>
                <input type="file" name="foto" accept="image/*">
                <small style="color: var(--text-soft); font-size: 12px; display: block; margin-top: 5px;">
                    Format: JPG, PNG, GIF, WEBP | Max: 2MB
                </small>

                <?php 
                $current_foto = isset($data_user['foto']) ? $data_user['foto'] : '';
                if(!empty($current_foto) && file_exists("../uploads/profile/" . $current_foto)): 
                ?>
                <div class="current-foto-preview">
                    <img src="../uploads/profile/<?php echo $current_foto; ?>" alt="">
                    <small>Foto saat ini: <?php echo $current_foto; ?></small>
                </div>
                <?php endif; ?>
            </div>

            <button type="submit" name="update" class="btn-save">
                💾 Simpan Perubahan
            </button>

        </form>
    </div>
</div>

<script>
// ============================================
// TAB FUNCTIONS
// ============================================
function showTab(tab, btnEl) {
    document.querySelectorAll('.tab-content').forEach(el => {
        el.classList.remove('active');
    });

    document.querySelectorAll('.pin-tab-btn').forEach(el => {
        el.classList.remove('active');
    });

    document.getElementById('tab-' + tab).classList.add('active');
    if (btnEl) btnEl.classList.add('active');
}

// ============================================
// EDIT PROFILE MODAL
// ============================================
function openEditModal() {
    document.getElementById('editModal').classList.add('open');
    document.body.style.overflow = 'hidden';
}

function closeEditModal() {
    document.getElementById('editModal').classList.remove('open');
    document.body.style.overflow = '';
}

// ============================================
// COUNTDOWN TIMER - BATAS BAYAR 10 MENIT
// ============================================
function initPendingCountdowns() {
    var rows = document.querySelectorAll('.countdown-row');
    if (rows.length === 0) return;

    var reloadScheduled = false;

    function tick() {
        rows.forEach(function(row) {
            var expiry = parseInt(row.dataset.expiry, 10);
            var diff = Math.floor((expiry - Date.now()) / 1000);
            var label = row.querySelector('.pending-countdown');

            if (diff <= 0) {
                label.textContent = 'Kadaluarsa, menghapus otomatis...';
                row.classList.add('expired');
                if (!reloadScheduled) {
                    reloadScheduled = true;
                    setTimeout(function() { window.location.reload(); }, 1500);
                }
            } else {
                var m = Math.floor(diff / 60);
                var s = diff % 60;
                label.textContent = 'Sisa ' + (m < 10 ? '0' + m : m) + ':' + (s < 10 ? '0' + s : s);
            }
        });
    }

    tick();
    setInterval(tick, 1000);
}
initPendingCountdowns();

<?php if(isset($_GET['edit_error'])): ?>
openEditModal();
<?php endif; ?>
</script>

<?php include "../includes/footer.php"; ?>