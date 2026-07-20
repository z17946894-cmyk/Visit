<?php
session_start();
include "../config/koneksi.php";

if(!isset($_SESSION['id'])) {
    header("Location: ../loginn.php");
    exit();
}

if($_SESSION['role'] != 'admin') {
    header("Location: ../index.php");
    exit();
}

// ========================================== //
// FUNGSI UNTUK MEMBUAT SLUG
// ========================================== //
function createSlug($string) {
    $string = strtolower($string);
    $string = preg_replace('/[^a-z0-9\s-]/', '', $string);
    $string = preg_replace('/\s+/', '-', $string);
    $string = preg_replace('/-+/', '-', $string);
    return trim($string, '-');
}

// ========================================== //
// BATAS MAKSIMAL UMKM FEATURED
// ========================================== //
define('MAX_FEATURED_UMKM', 5);

// ========================================== //
// PROSES TOGGLE FEATURED
// ========================================== //
if(isset($_GET['toggle_featured'])) {
    $id = (int)$_GET['toggle_featured'];

    $cek = mysqli_query($conn, "SELECT is_featured FROM umkm_brands WHERE id=$id");
    $data_cek = mysqli_fetch_array($cek);

    if($data_cek) {
        if($data_cek['is_featured'] == 0) {
            // Mau diaktifkan -> cek dulu apakah sudah mencapai batas maksimal
            $hitung = mysqli_query($conn, "SELECT COUNT(*) as total FROM umkm_brands WHERE is_featured = 1 AND status = 'aktif'");
            $total_featured_now = mysqli_fetch_array($hitung)['total'];

            if($total_featured_now >= MAX_FEATURED_UMKM) {
                echo "
                <script>
                alert('Maksimal ".MAX_FEATURED_UMKM." UMKM featured di homepage. Hapus salah satu featured lain terlebih dahulu.');
                window.location='umkm_brand.php';
                </script>
                ";
                exit;
            }

            mysqli_query($conn, "UPDATE umkm_brands SET is_featured = 1 WHERE id=$id");
        } else {
            // Mau dinonaktifkan
            mysqli_query($conn, "UPDATE umkm_brands SET is_featured = 0 WHERE id=$id");
        }
    }

    header("Location: umkm_brand.php");
    exit;
}

// ========================================== //
// PROSES TAMBAH UMKM
// ========================================== //
if(isset($_POST['simpan'])) {
    $nama_brand = mysqli_real_escape_string($conn, $_POST['nama_brand']);
    $deskripsi = mysqli_real_escape_string($conn, $_POST['deskripsi']);
    $kategori = mysqli_real_escape_string($conn, $_POST['kategori']);
    $alamat = mysqli_real_escape_string($conn, $_POST['alamat']);
    $kontak = mysqli_real_escape_string($conn, $_POST['kontak']);
    $website = mysqli_real_escape_string($conn, $_POST['website']);
    
    // Buat slug dari nama brand
    $slug = createSlug($nama_brand);
    
    // Cek apakah slug sudah ada
    $check_slug = mysqli_num_rows(
        mysqli_query($conn, "SELECT * FROM umkm_brands WHERE slug='$slug'")
    );
    
    if($check_slug > 0) {
        $slug = $slug . "-" . time();
    }
    
    // Proses upload logo
    $logo = $_FILES['logo']['name'];
    $tmp = $_FILES['logo']['tmp_name'];
    $folder = "../uploads/umkm/";
    
    // Pastikan folder ada
    if(!is_dir($folder)) {
        mkdir($folder, 0777, true);
    }
    
    // Generate nama file unik
    $nama_file = time() . "_" . $logo;
    $target_file = $folder . $nama_file;
    
    // Upload logo
    if(move_uploaded_file($tmp, $target_file)) {
        $logo_db = $nama_file;
    } else {
        $logo_db = "default.jpg";
    }
    
    // Insert ke database
    mysqli_query($conn, "
        INSERT INTO umkm_brands (nama_brand, slug, deskripsi, kategori, alamat, kontak, website, logo, status, created_at) 
        VALUES ('$nama_brand', '$slug', '$deskripsi', '$kategori', '$alamat', '$kontak', '$website', '$logo_db', 'aktif', NOW())
    ");
    
    echo "
    <script>
    alert('UMKM Brand berhasil ditambahkan!');
    window.location='umkm_brand.php';
    </script>
    ";
}

// ========================================== //
// PROSES HAPUS UMKM
// ========================================== //
if(isset($_GET['hapus'])) {
    $id = (int)$_GET['hapus'];
    
    // Ambil nama logo untuk dihapus
    $get_image = mysqli_query($conn, "SELECT logo FROM umkm_brands WHERE id=$id");
    $data_image = mysqli_fetch_array($get_image);
    
    // Hapus file logo
    if($data_image['logo'] != 'default.jpg') {
        $file_path = "../uploads/umkm/" . $data_image['logo'];
        if(file_exists($file_path)) {
            unlink($file_path);
        }
    }
    
    // Hapus data dari database
    mysqli_query($conn, "DELETE FROM umkm_brands WHERE id=$id");
    
    echo "
    <script>
    alert('UMKM Brand berhasil dihapus!');
    window.location='umkm_brand.php';
    </script>
    ";
}

// ========================================== //
// PROSES UPDATE STATUS
// ========================================== //
if(isset($_GET['status'])) {
    $id = (int)$_GET['id'];
    $status = mysqli_real_escape_string($conn, $_GET['status']);
    
    mysqli_query($conn, "UPDATE umkm_brands SET status='$status' WHERE id=$id");
    
    echo "
    <script>
    alert('Status UMKM berhasil diupdate!');
    window.location='umkm_brand.php';
    </script>
    ";
}

// ========================================== //
// AMBIL SEMUA DATA UMKM
// ========================================== //
$umkm_data = mysqli_query($conn, "SELECT * FROM umkm_brands ORDER BY id DESC");
$total_umkm_data = mysqli_num_rows($umkm_data);

// Hitung total featured saat ini (untuk ditampilkan di badge)
$hitung_featured = mysqli_query($conn, "SELECT COUNT(*) as total FROM umkm_brands WHERE is_featured = 1 AND status = 'aktif'");
$total_featured_data = mysqli_fetch_array($hitung_featured)['total'];

// Hitung statistik
$total_aktif = mysqli_num_rows(mysqli_query($conn, "SELECT * FROM umkm_brands WHERE status='aktif'"));
$total_nonaktif = mysqli_num_rows(mysqli_query($conn, "SELECT * FROM umkm_brands WHERE status='nonaktif'"));
$total_pending = mysqli_num_rows(mysqli_query($conn, "SELECT * FROM umkm_brands WHERE status='pending'"));

// Hitung total data untuk sidebar
$total_user = mysqli_num_rows(mysqli_query($conn, "SELECT * FROM users"));
$total_news = mysqli_num_rows(mysqli_query($conn, "SELECT * FROM news"));
$total_events = mysqli_num_rows(mysqli_query($conn, "SELECT * FROM events"));
$total_marketplace = mysqli_num_rows(mysqli_query($conn, "SELECT * FROM marketplace_posts"));
$total_pending_marketplace = mysqli_num_rows(mysqli_query($conn, "SELECT * FROM marketplace_posts WHERE status='pending'"));
$total_umkm_products = mysqli_num_rows(mysqli_query($conn, "SELECT * FROM umkm_products"));
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>UMKM Brand Management - Admin VISIT Batam</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
    
    <style>
        /* ============================================ */
        /* GLOBAL STYLE */
        /* ============================================ */
        * { margin: 0; padding: 0; box-sizing: border-box; }

        body {
            background: #f4f6f9 !important;
            color: #1a1a1a !important;
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            display: flex;
            min-height: 100vh;
        }

        /* ============================================ */
        /* SIDEBAR STYLES */
        /* ============================================ */
        .sidebar {
            width: 260px;
            background: linear-gradient(180deg, #1a1a2e 0%, #16213e 100%);
            color: #fff;
            position: fixed;
            top: 0;
            left: 0;
            height: 100vh;
            overflow-y: auto;
            z-index: 1000;
            transition: all 0.3s cubic-bezier(0.4, 0, 0.2, 1);
            padding: 0;
            box-shadow: 2px 0 10px rgba(0,0,0,0.2);
        }

        .sidebar-close {
            display: none;
            position: absolute;
            top: 12px;
            right: 12px;
            background: rgba(255,255,255,0.1);
            border: none;
            color: #fff;
            width: 32px;
            height: 32px;
            border-radius: 50%;
            cursor: pointer;
            transition: all 0.3s ease;
            z-index: 10;
        }

        .sidebar-close:hover {
            background: rgba(255,255,255,0.2);
            transform: rotate(90deg);
        }

        .sidebar-close i {
            font-size: 1rem;
        }

        .sidebar-brand {
            padding: 1.5rem 1.2rem 1rem;
            border-bottom: 1px solid rgba(255,255,255,0.06);
            display: flex;
            align-items: center;
            gap: 12px;
            position: sticky;
            top: 0;
            background: inherit;
            z-index: 5;
        }

        .sidebar-brand i {
            font-size: 1.8rem;
            color: #f7971e;
            filter: drop-shadow(0 2px 4px rgba(247, 151, 30, 0.3));
        }

        .sidebar-brand h5 {
            color: #fff;
            font-weight: 700;
            margin: 0;
            font-size: 1rem;
            letter-spacing: 0.5px;
        }

        .sidebar-brand small {
            color: rgba(255,255,255,0.4);
            font-size: 0.65rem;
            display: block;
            margin-top: -2px;
        }

        .sidebar-menu {
            padding: 0.5rem 0 2rem;
            list-style: none;
            margin: 0;
        }

        .sidebar-menu .menu-label {
            font-size: 0.6rem;
            text-transform: uppercase;
            letter-spacing: 1.5px;
            color: rgba(255,255,255,0.25);
            padding: 0.8rem 1.2rem 0.3rem;
            font-weight: 700;
        }

        .sidebar-menu .nav-item {
            list-style: none;
        }

        .sidebar-menu .nav-link {
            display: flex;
            align-items: center;
            padding: 0.5rem 1.2rem;
            color: rgba(255,255,255,0.6);
            text-decoration: none;
            transition: all 0.25s ease;
            border-left: 3px solid transparent;
            gap: 12px;
            font-size: 0.82rem;
            position: relative;
        }

        .sidebar-menu .nav-link:hover {
            background: rgba(255,255,255,0.05);
            color: #fff;
            border-left-color: #f7971e;
        }

        .sidebar-menu .nav-link.active {
            background: rgba(247, 151, 30, 0.12);
            color: #f7971e;
            border-left-color: #f7971e;
        }

        .sidebar-menu .nav-link.active::after {
            content: '';
            position: absolute;
            right: 0;
            top: 50%;
            transform: translateY(-50%);
            width: 3px;
            height: 20px;
            background: #f7971e;
            border-radius: 3px 0 0 3px;
        }

        .sidebar-menu .nav-link i {
            width: 20px;
            font-size: 0.9rem;
            text-align: center;
            color: rgba(255,255,255,0.35);
            flex-shrink: 0;
            transition: all 0.3s ease;
        }

        .sidebar-menu .nav-link:hover i,
        .sidebar-menu .nav-link.active i {
            color: #f7971e;
        }

        .sidebar-menu .nav-link .nav-text {
            flex: 1;
        }

        .sidebar-menu .nav-link .badge {
            margin-left: auto;
            font-size: 0.6rem;
            padding: 0.15rem 0.5rem;
            border-radius: 20px;
            font-weight: 600;
            flex-shrink: 0;
        }

        .sidebar-menu .nav-link .badge.bg-warning {
            background: #f7971e !important;
            color: #fff;
        }

        .sidebar-menu .nav-link .badge.bg-danger {
            background: #ef4444 !important;
        }

        .sidebar-menu .nav-link .badge.bg-success {
            background: #22c55e !important;
        }

        .sidebar-menu .nav-link .badge.bg-info {
            background: #3b82f6 !important;
        }

        .sidebar-menu .nav-link .badge.bg-purple {
            background: #8b5cf6 !important;
        }

        .sidebar-footer {
            padding: 1rem 1.2rem;
            border-top: 1px solid rgba(255,255,255,0.06);
            text-align: center;
            color: rgba(255,255,255,0.2);
            font-size: 0.65rem;
            position: sticky;
            bottom: 0;
            background: inherit;
        }

        .sidebar::-webkit-scrollbar {
            width: 4px;
        }

        .sidebar::-webkit-scrollbar-thumb {
            background: rgba(255,255,255,0.15);
            border-radius: 10px;
        }

        .sidebar::-webkit-scrollbar-thumb:hover {
            background: rgba(255,255,255,0.25);
        }

        .sidebar::-webkit-scrollbar-track {
            background: transparent;
        }

        /* ============================================ */
        /* SIDEBAR OVERLAY */
        /* ============================================ */
        .sidebar-overlay {
            display: none;
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background: rgba(0,0,0,0.5);
            z-index: 999;
            backdrop-filter: blur(2px);
            transition: all 0.3s ease;
        }

        .sidebar-overlay.show {
            display: block;
            animation: fadeIn 0.3s ease;
        }

        @keyframes fadeIn {
            from { opacity: 0; }
            to { opacity: 1; }
        }

        /* ============================================ */
        /* MAIN CONTENT */
        /* ============================================ */
        .main-content {
            margin-left: 260px;
            flex: 1;
            min-height: 100vh;
            transition: margin-left 0.3s cubic-bezier(0.4, 0, 0.2, 1);
        }

        /* ============================================ */
        /* HEADER */
        /* ============================================ */
        .dashboard-header {
            background: #ffffff;
            padding: 1.2rem 2rem;
            border-bottom: 1px solid #e8e8e8;
            position: sticky;
            top: 0;
            z-index: 999;
            box-shadow: 0 1px 4px rgba(0,0,0,0.04);
        }

        .dashboard-header h2 {
            font-weight: 800;
            color: #1a1a1a;
            font-size: 1.4rem;
            letter-spacing: -0.5px;
            margin: 0;
        }

        .dashboard-header h2 i { color: #f7971e; }

        .dashboard-header .welcome-text {
            color: #666;
            font-size: 0.9rem;
            margin: 0;
        }

        .dashboard-header .welcome-text strong { color: #1a1a1a; }

        .sidebar-toggle {
            display: none;
            background: none;
            border: none;
            font-size: 1.3rem;
            color: #1a1a1a;
            padding: 0.4rem 0.6rem;
            margin-right: 0.8rem;
            border-radius: 8px;
            transition: all 0.3s ease;
            cursor: pointer;
        }

        .sidebar-toggle:hover {
            background: rgba(0,0,0,0.05);
        }

        .header-actions .btn {
            border-radius: 10px;
            font-size: 0.8rem;
            padding: 0.35rem 0.9rem;
        }

        .header-actions .btn-outline-dark {
            border-color: #e0e0e0;
            color: #333;
        }

        .header-actions .btn-outline-dark:hover {
            background: #f5f5f5;
            border-color: #ccc;
        }

        .header-actions .btn-dark {
            background: #1a1a2e;
            border-color: #1a1a2e;
        }

        .header-actions .btn-dark:hover {
            background: #2d2d4a;
            border-color: #2d2d4a;
        }

        /* ============================================ */
        /* CONTENT WRAPPER */
        /* ============================================ */
        .content-wrapper {
            padding: 1.8rem 2rem 2rem;
        }

        /* ============================================ */
        /* FEATURED INFO BANNER */
        /* ============================================ */
        .featured-info {
            background: #fff8ec;
            border: 1px solid #fbdca0;
            border-radius: 10px;
            padding: 0.8rem 1.2rem;
            margin-bottom: 1.2rem;
            display: flex;
            align-items: center;
            gap: 10px;
            font-size: 0.85rem;
            color: #92620a;
        }

        .featured-info i {
            color: #f7971e;
            font-size: 1rem;
        }

        .featured-info .featured-count-badge {
            margin-left: auto;
            background: #f7971e;
            color: #fff;
            padding: 0.2rem 0.7rem;
            border-radius: 20px;
            font-weight: 700;
            font-size: 0.8rem;
        }

        /* ============================================ */
        /* STATISTICS CARDS */
        /* ============================================ */
        .stat-card {
            background: #ffffff !important;
            border: 1px solid #e8e8e8 !important;
            border-radius: 14px !important;
            padding: 1.3rem 1.5rem;
            transition: all 0.3s ease;
            box-shadow: 0 2px 8px rgba(0,0,0,0.04);
            height: 100%;
        }

        .stat-card:hover {
            transform: translateY(-4px);
            box-shadow: 0 8px 30px rgba(0,0,0,0.08);
            border-color: #f7971e !important;
        }

        .stat-card .stat-icon {
            width: 44px;
            height: 44px;
            border-radius: 12px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 1.3rem;
            margin-bottom: 0.6rem;
        }

        .stat-card .stat-icon.blue { background: #ebf5ff; color: #0066cc; }
        .stat-card .stat-icon.green { background: #e6f9ed; color: #00a854; }
        .stat-card .stat-icon.orange { background: #fff3e6; color: #f7971e; }
        .stat-card .stat-icon.purple { background: #f0ebff; color: #7c3aed; }
        .stat-card .stat-icon.red { background: #fde8e8; color: #dc2626; }
        .stat-card .stat-icon.teal { background: #e6f7f7; color: #0d9488; }

        .stat-card .stat-number {
            font-size: 2rem;
            font-weight: 800;
            color: #1a1a1a;
            line-height: 1.2;
            margin-bottom: 0.15rem;
        }

        .stat-card .stat-label {
            font-size: 0.85rem;
            color: #666;
            font-weight: 500;
            margin: 0;
        }

        .stat-card .stat-change {
            font-size: 0.75rem;
            font-weight: 600;
            margin-top: 0.4rem;
        }

        .stat-card .stat-change.up { color: #00a854; }
        .stat-card .stat-change.down { color: #dc2626; }

        /* ============================================ */
        /* FORM STYLES */
        /* ============================================ */
        .form-card {
            background: #ffffff;
            border: 1px solid #e8e8e8;
            border-radius: 12px;
            padding: 1.5rem 2rem;
            box-shadow: 0 2px 8px rgba(0,0,0,0.04);
            margin-bottom: 2rem;
        }

        .form-group {
            margin-bottom: 1.2rem;
        }

        .form-group label {
            display: block;
            font-weight: 600;
            color: #1a1a1a;
            margin-bottom: 0.4rem;
            font-size: 0.85rem;
        }

        .form-group label .required {
            color: #dc2626;
            margin-left: 0.2rem;
        }

        .form-control {
            width: 100%;
            padding: 0.6rem 0.9rem;
            font-size: 0.9rem;
            border: 1px solid #d1d5db;
            border-radius: 8px;
            transition: all 0.15s ease;
            background-color: #fafafa;
            color: #1a1a1a;
        }

        .form-control:focus {
            border-color: #f7971e;
            box-shadow: 0 0 0 3px rgba(247, 151, 30, 0.12);
            background-color: #ffffff;
            outline: none;
        }

        .form-control:hover {
            border-color: #f7971e;
        }

        .form-control::placeholder {
            color: #9ca3af;
            font-size: 0.85rem;
        }

        textarea.form-control {
            resize: vertical;
            min-height: 100px;
        }

        .form-control.file-input {
            padding: 0.4rem 0.6rem;
            background-color: #ffffff;
            font-size: 0.85rem;
        }

        .help-text {
            display: block;
            font-size: 0.75rem;
            color: #6b7280;
            margin-top: 0.2rem;
        }

        .help-text i {
            margin-right: 0.2rem;
            color: #9ca3af;
            font-size: 0.7rem;
        }

        .slug-preview {
            display: inline-block;
            padding: 0.3rem 0.8rem;
            background-color: #f3f4f6;
            border: 1px solid #e5e7eb;
            border-radius: 6px;
            font-size: 0.85rem;
            color: #f7971e;
            font-weight: 500;
            word-break: break-all;
        }

        .slug-preview .slug-domain {
            color: #6b7280;
            font-weight: 400;
            font-size: 0.8rem;
        }

        .btn-submit {
            display: inline-flex;
            align-items: center;
            gap: 0.4rem;
            padding: 0.5rem 1.5rem;
            background: linear-gradient(135deg, #f7971e 0%, #f5a623 100%);
            color: #ffffff;
            border: none;
            border-radius: 8px;
            font-size: 0.85rem;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.3s ease;
            text-decoration: none;
        }

        .btn-submit:hover {
            transform: translateY(-2px);
            box-shadow: 0 4px 15px rgba(247, 151, 30, 0.3);
            color: #ffffff;
        }

        .btn-submit i {
            font-size: 0.85rem;
        }

        .btn-toggle-form {
            display: inline-flex;
            align-items: center;
            gap: 8px;
            padding: 0.6rem 1.5rem;
            background: linear-gradient(135deg, #f7971e 0%, #f5a623 100%);
            color: #ffffff;
            border: none;
            border-radius: 10px;
            font-size: 0.85rem;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.3s ease;
            text-decoration: none;
        }

        .btn-toggle-form:hover {
            transform: translateY(-2px);
            box-shadow: 0 4px 15px rgba(247, 151, 30, 0.3);
            color: #ffffff;
        }

        .btn-toggle-form i {
            font-size: 0.9rem;
        }

        .btn-toggle-form.collapsed {
            background: #6b7280;
        }

        .btn-toggle-form.collapsed:hover {
            background: #4b5563;
        }

        /* ============================================ */
        /* TABLE STYLES */
        /* ============================================ */
        .section-title {
            font-size: 1.2rem;
            font-weight: 700;
            color: #1a1a1a;
            margin: 0 0 1.2rem;
            padding-bottom: 0.5rem;
            border-bottom: 2px solid #f0f0f0;
        }

        .section-title i { color: #f7971e; margin-right: 8px; }

        .table-custom {
            border-radius: 12px;
            overflow: hidden;
            border: 1px solid #e8e8e8;
            background: #fff;
        }

        .table-custom thead {
            background: #f8f9fa;
        }

        .table-custom thead th {
            font-weight: 600;
            font-size: 0.8rem;
            text-transform: uppercase;
            letter-spacing: 0.5px;
            border-bottom: 2px solid #e8e8e8;
            padding: 0.8rem 1rem;
            color: #1a1a1a;
        }

        .table-custom tbody td {
            padding: 0.8rem 1rem;
            border-bottom: 1px solid #f0f0f0;
            color: #1a1a1a;
            font-size: 0.9rem;
            vertical-align: middle;
        }

        .table-custom tbody tr:hover { background: #fafafa; }

        .table-custom tbody tr.is-featured-row {
            background: #fffaf0;
        }

        .table-custom .umkm-logo {
            width: 60px;
            height: 60px;
            object-fit: cover;
            border-radius: 8px;
            border: 1px solid #e8e8e8;
        }

        .table-custom .umkm-logo-empty {
            width: 60px;
            height: 60px;
            display: flex;
            align-items: center;
            justify-content: center;
            background: #f3f4f6;
            border-radius: 8px;
            color: #9ca3af;
            font-size: 1.5rem;
            border: 1px dashed #d1d5db;
        }

        /* Status Badge */
        .status-badge {
            padding: 0.25rem 0.75rem;
            border-radius: 20px;
            font-size: 0.75rem;
            font-weight: 600;
            display: inline-block;
        }

        .status-badge.aktif {
            background: #d1fae5;
            color: #065f46;
        }

        .status-badge.nonaktif {
            background: #fee2e2;
            color: #991b1b;
        }

        .status-badge.pending {
            background: #fef3c7;
            color: #92400e;
        }

        /* Button Action */
        .btn-action {
            border-radius: 8px;
            font-size: 0.75rem;
            padding: 0.25rem 0.75rem;
            margin: 0 2px;
            display: inline-flex;
            align-items: center;
            border: 1px solid transparent;
        }

        .btn-action.btn-info {
            background: #e0e7ff;
            border-color: #e0e7ff;
            color: #3730a3;
        }

        .btn-action.btn-info:hover {
            background: #c7d2fe;
            border-color: #c7d2fe;
        }

        .btn-action.btn-danger {
            background: #fee2e2;
            border-color: #fee2e2;
            color: #991b1b;
        }

        .btn-action.btn-danger:hover {
            background: #fecaca;
            border-color: #fecaca;
        }

        .btn-action.btn-warning {
            background: #fef3c7;
            border-color: #fef3c7;
            color: #92400e;
        }

        .btn-action.btn-warning:hover {
            background: #fde68a;
            border-color: #fde68a;
        }

        .btn-action.btn-success {
            background: #d1fae5;
            border-color: #d1fae5;
            color: #065f46;
        }

        .btn-action.btn-success:hover {
            background: #a7f3d0;
            border-color: #a7f3d0;
        }

        .btn-action.btn-featured-on {
            background: #f7971e;
            border-color: #f7971e;
            color: #ffffff;
        }

        .btn-action.btn-featured-on:hover {
            background: #e2860f;
            border-color: #e2860f;
            color: #ffffff;
        }

        .btn-action.btn-featured-off {
            background: #f3f4f6;
            border-color: #e5e7eb;
            color: #6b7280;
        }

        .btn-action.btn-featured-off:hover {
            background: #e5e7eb;
            color: #374151;
        }

        .btn-action i {
            margin-right: 4px;
        }

        /* ============================================ */
        /* FOOTER */
        /* ============================================ */
        .dashboard-footer {
            text-align: center;
            padding: 1.5rem 0 0.5rem;
            border-top: 1px solid #e8e8e8;
            color: #999;
            font-size: 0.8rem;
            margin-top: 2rem;
        }

        /* ============================================ */
        /* RESPONSIVE */
        /* ============================================ */
        @media (max-width: 992px) {
            .sidebar {
                transform: translateX(-100%);
                width: 280px;
                border-radius: 0 16px 16px 0;
            }

            .sidebar.show {
                transform: translateX(0);
                animation: slideIn 0.3s cubic-bezier(0.4, 0, 0.2, 1);
            }

            .sidebar-close {
                display: block;
            }

            @keyframes slideIn {
                from {
                    transform: translateX(-100%);
                    opacity: 0;
                }
                to {
                    transform: translateX(0);
                    opacity: 1;
                }
            }

            .main-content {
                margin-left: 0 !important;
            }

            .sidebar-toggle {
                display: block !important;
            }

            .dashboard-header {
                padding: 1rem 1.5rem;
            }

            .dashboard-header h2 { font-size: 1.2rem; }
            .content-wrapper { padding: 1.2rem 1.5rem; }
        }

        @media (min-width: 993px) {
            .sidebar {
                transform: translateX(0) !important;
            }
            
            .sidebar-close {
                display: none !important;
            }
        }

        @media (max-width: 768px) {
            .dashboard-header .welcome-text { font-size: 0.8rem; }
            .dashboard-header .header-actions .btn {
                font-size: 0.7rem;
                padding: 0.25rem 0.6rem;
            }
            
            .table-responsive {
                font-size: 0.8rem;
            }
            
            .table-custom thead th,
            .table-custom tbody td {
                padding: 0.5rem 0.6rem;
            }

            .table-custom .umkm-logo,
            .table-custom .umkm-logo-empty {
                width: 50px;
                height: 50px;
            }

            .btn-action {
                font-size: 0.65rem;
                padding: 0.15rem 0.4rem;
            }

            .form-card {
                padding: 1rem;
            }

            .btn-submit {
                width: 100%;
                justify-content: center;
            }

            .stat-card .stat-number { font-size: 1.6rem; }
        }

        @media (max-width: 576px) {
            .content-wrapper { padding: 0.8rem 0.8rem 1.5rem; }
            .stat-card { padding: 0.8rem 1rem; }
            .stat-card .stat-number { font-size: 1.3rem; }
            .stat-card .stat-icon {
                width: 36px;
                height: 36px;
                font-size: 1rem;
            }
            .dashboard-header {
                padding: 0.8rem 1rem;
            }
            .dashboard-header h2 { font-size: 1rem; }
            .dashboard-header .welcome-text { font-size: 0.7rem; }
            
            .btn-action {
                font-size: 0.6rem;
                padding: 0.1rem 0.3rem;
                margin: 0 1px;
            }

            .btn-toggle-form {
                font-size: 0.75rem;
                padding: 0.4rem 1rem;
            }

            .form-card {
                padding: 0.75rem;
            }

            .slug-preview {
                font-size: 0.75rem;
                padding: 0.25rem 0.6rem;
            }

            .table-custom .umkm-logo,
            .table-custom .umkm-logo-empty {
                width: 40px;
                height: 40px;
            }
        }
    </style>
</head>

<body>

<!-- ============================================ -->
<!-- SIDEBAR OVERLAY (Mobile) -->
<!-- ============================================ -->
<div class="sidebar-overlay" id="sidebarOverlay"></div>

<!-- ============================================ -->
<!-- SIDEBAR -->
<!-- ============================================ -->
<div class="sidebar" id="sidebar">
    <button class="sidebar-close" id="sidebarClose">
        <i class="fas fa-times"></i>
    </button>

    <div class="sidebar-brand">
        <i class="fas fa-map-marked-alt"></i>
        <div>
            <h5>VISIT Batam</h5>
            <small>Administrator Panel</small>
        </div>
    </div>

    <ul class="sidebar-menu">
        <li class="menu-label">Main</li>
        <li class="nav-item">
            <a href="dashboard.php" class="nav-link">
                <i class="fas fa-th-large"></i> 
                <span class="nav-text">Dashboard</span>
            </a>
        </li>

        <li class="menu-label">User Management</li>
        <li class="nav-item">
            <a href="verifikasi_seller.php" class="nav-link">
                <i class="fas fa-user-check"></i> 
                <span class="nav-text">Verifikasi Seller</span>
                <span class="badge bg-warning"><?php echo number_format($total_pending_marketplace); ?></span>
            </a>
        </li>
        <li class="nav-item">
            <a href="users.php" class="nav-link">
                <i class="fas fa-users"></i> 
                <span class="nav-text">Users</span>
                <span class="badge bg-info"><?php echo number_format($total_user); ?></span>
            </a>
        </li>

        <li class="menu-label">Content</li>
        <li class="nav-item">
            <a href="news.php" class="nav-link">
                <i class="fas fa-newspaper"></i> 
                <span class="nav-text">News</span>
                <span class="badge bg-info"><?php echo number_format($total_news); ?></span>
            </a>
        </li>
        <li class="nav-item">
            <a href="events.php" class="nav-link">
                <i class="fas fa-calendar-alt"></i> 
                <span class="nav-text">Events</span>
                <span class="badge bg-info"><?php echo number_format($total_events); ?></span>
            </a>
        </li>
        <li class="nav-item">
            <a href="guide.php" class="nav-link">
                <i class="fas fa-map-marked-alt"></i> 
                <span class="nav-text">Guide & Wisata</span>
            </a>
        </li>
        <li class="nav-item">
            <a href="banner.php" class="nav-link">
                <i class="fas fa-image"></i> 
                <span class="nav-text">Banner</span>
            </a>
        </li>

        <li class="menu-label">Business</li>
        <li class="nav-item">
            <a href="business.php" class="nav-link">
                <i class="fas fa-building"></i> 
                <span class="nav-text">Business Directory</span>
            </a>
        </li>

        <li class="menu-label">Marketplace</li>
        <li class="nav-item">
            <a href="marketplace.php" class="nav-link">
                <i class="fas fa-store"></i> 
                <span class="nav-text">Marketplace</span>
                <span class="badge bg-info"><?php echo number_format($total_marketplace); ?></span>
            </a>
        </li>

        <li class="menu-label">UMKM</li>
        <li class="nav-item">
            <a href="umkm_brand.php" class="nav-link active">
                <i class="fas fa-handshake"></i> 
                <span class="nav-text">Brands</span>
                <span class="badge bg-info"><?php echo number_format($total_umkm_data); ?></span>
            </a>
        </li>
        <li class="nav-item">
            <a href="umkm_product.php" class="nav-link">
                <i class="fas fa-boxes"></i> 
                <span class="nav-text">Products</span>
                <span class="badge bg-info"><?php echo number_format($total_umkm_products); ?></span>
            </a>
        </li>

        <li class="menu-label">Bazaar</li>
        <li class="nav-item">
            <a href="bazaar.php" class="nav-link">
                <i class="fas fa-store-alt"></i> 
                <span class="nav-text">Bazaars</span>
            </a>
        </li>
        <li class="nav-item">
            <a href="bazaar_registrations.php" class="nav-link">
                <i class="fas fa-user-plus"></i> 
                <span class="nav-text">Registrations</span>
            </a>
        </li>

        <li class="menu-label">Investment</li>
        <li class="nav-item">
            <a href="investment.php" class="nav-link">
                <i class="fas fa-chart-line"></i> 
                <span class="nav-text">Requests</span>
            </a>
        </li>

        <li class="menu-label">Subscription</li>
        <li class="nav-item">
            <a href="subscriptions.php" class="nav-link">
                <i class="fas fa-crown"></i> 
                <span class="nav-text">Subscriptions</span>
            </a>
        </li>

        <li class="menu-label">Payments</li>
        <li class="nav-item">
            <a href="payments.php" class="nav-link">
                <i class="fas fa-credit-card"></i> 
                <span class="nav-text">Payments</span>
            </a>
        </li>

        <li class="menu-label">Services</li>
        <li class="nav-item">
            <a href="lost_found.php" class="nav-link">
                <i class="fas fa-search"></i> 
                <span class="nav-text">Lost & Found</span>
            </a>
        </li>
        <li class="nav-item">
            <a href="reviews.php" class="nav-link">
                <i class="fas fa-star"></i> 
                <span class="nav-text">Reviews</span>
            </a>
        </li>

        <li class="menu-label">Reports</li>
        <li class="nav-item">
            <a href="reports.php" class="nav-link">
                <i class="fas fa-flag"></i> 
                <span class="nav-text">Reports</span>
            </a>
        </li>

        <li class="menu-label">System</li>
        <li class="nav-item">
            <a href="activity_logs.php" class="nav-link">
                <i class="fas fa-history"></i> 
                <span class="nav-text">Activity Logs</span>
            </a>
        </li>
        <li class="nav-item">
            <a href="notifications.php" class="nav-link">
                <i class="fas fa-bell"></i> 
                <span class="nav-text">Notifications</span>
            </a>
        </li>
        <li class="nav-item">
            <a href="map.php" class="nav-link">
                <i class="fas fa-map"></i> 
                <span class="nav-text">Map Management</span>
            </a>
        </li>
        <li class="nav-item">
            <a href="roles.php" class="nav-link">
                <i class="fas fa-user-shield"></i> 
                <span class="nav-text">Roles</span>
            </a>
        </li>

        <li class="menu-label">Account</li>
        <li class="nav-item">
            <a href="logout.php" class="nav-link" style="color: #ef4444;">
                <i class="fas fa-sign-out-alt" style="color: #ef4444;"></i> 
                <span class="nav-text">Logout</span>
            </a>
        </li>
    </ul>

    <div class="sidebar-footer">
        <small>VISIT Batam v2.0</small>
    </div>
</div>

<!-- ============================================ -->
<!-- MAIN CONTENT -->
<!-- ============================================ -->
<div class="main-content">

    <!-- ============================================ -->
    <!-- HEADER -->
    <!-- ============================================ -->
    <div class="dashboard-header">
        <div class="d-flex align-items-center justify-content-between">
            <div class="d-flex align-items-center">
                <button class="sidebar-toggle" id="sidebarToggle">
                    <i class="fas fa-bars"></i>
                </button>
                <div>
                    <h2>
                        <i class="fas fa-handshake"></i> 
                        UMKM Brand Management
                    </h2>
                    <p class="welcome-text">
                        <i class="fas fa-user-circle"></i> 
                        Selamat Datang, <strong><?php echo htmlspecialchars($_SESSION['nama']); ?></strong>
                        <span class="badge bg-light text-dark ms-2">
                            <i class="fas fa-shield-alt"></i> Administrator
                        </span>
                    </p>
                </div>
            </div>
            <div class="header-actions d-none d-sm-block">
                <a href="../index.php" class="btn btn-outline-dark btn-sm me-2">
                    <i class="fas fa-globe"></i> Website
                </a>
                <button onclick="location.reload()" class="btn btn-dark btn-sm me-2">
                    <i class="fas fa-sync-alt"></i> Refresh
                </button>
                <a href="logout.php" class="btn btn-dark btn-sm">
                    <i class="fas fa-sign-out-alt"></i> Logout
                </a>
            </div>
        </div>
    </div>

    <!-- ============================================ -->
    <!-- CONTENT WRAPPER -->
    <!-- ============================================ -->
    <div class="content-wrapper">

        <!-- ============================================ -->
        <!-- STATISTICS CARDS -->
        <!-- ============================================ -->
        <div class="row g-3 g-md-4 mb-4">
            <div class="col-lg-3 col-md-6">
                <div class="stat-card">
                    <div class="stat-icon blue"><i class="fas fa-handshake"></i></div>
                    <div class="stat-number"><?php echo number_format($total_umkm_data); ?></div>
                    <p class="stat-label">Total Brand</p>
                    <div class="stat-change up"><i class="fas fa-arrow-up"></i> Semua Brand</div>
                </div>
            </div>

            <div class="col-lg-3 col-md-6">
                <div class="stat-card">
                    <div class="stat-icon green"><i class="fas fa-check-circle"></i></div>
                    <div class="stat-number"><?php echo number_format($total_aktif); ?></div>
                    <p class="stat-label">Aktif</p>
                    <div class="stat-change up"><i class="fas fa-arrow-up"></i> Brand Aktif</div>
                </div>
            </div>

            <div class="col-lg-3 col-md-6">
                <div class="stat-card">
                    <div class="stat-icon orange"><i class="fas fa-clock"></i></div>
                    <div class="stat-number"><?php echo number_format($total_pending); ?></div>
                    <p class="stat-label">Pending</p>
                    <div class="stat-change down"><i class="fas fa-arrow-down"></i> Menunggu</div>
                </div>
            </div>

            <div class="col-lg-3 col-md-6">
                <div class="stat-card">
                    <div class="stat-icon purple"><i class="fas fa-star"></i></div>
                    <div class="stat-number"><?php echo number_format($total_featured_data); ?></div>
                    <p class="stat-label">Featured</p>
                    <div class="stat-change up"><i class="fas fa-arrow-up"></i> Di Homepage</div>
                </div>
            </div>
        </div>

        <!-- ============================================ -->
        <!-- INFO FEATURED -->
        <!-- ============================================ -->
        <div class="featured-info">
            <i class="fas fa-star"></i>
            <span>
                UMKM Brand "Featured" akan tampil di carousel halaman utama (index.php). 
                Maksimal <?php echo MAX_FEATURED_UMKM; ?> brand bisa ditampilkan sekaligus.
                <strong>Hanya brand dengan status "Aktif" yang bisa di-featured.</strong>
            </span>
            <span class="featured-count-badge">
                <?php echo $total_featured_data; ?> / <?php echo MAX_FEATURED_UMKM; ?>
            </span>
        </div>

        <!-- ============================================ -->
        <!-- TOGGLE FORM BUTTON -->
        <!-- ============================================ -->
        <div class="d-flex flex-wrap align-items-center justify-content-between mb-3">
            <div class="section-title" style="margin-bottom:0; border-bottom:none; padding-bottom:0;">
                <i class="fas fa-list"></i> Daftar Semua UMKM Brand
                <span class="badge bg-light text-dark ms-2"><?php echo $total_umkm_data; ?> brand</span>
            </div>
            <div class="mt-2 mt-sm-0">
                <button class="btn-toggle-form" id="toggleFormBtn" onclick="toggleForm()">
                    <i class="fas fa-plus-circle"></i> <span id="toggleFormText">Tambah UMKM</span>
                </button>
            </div>
        </div>

        <!-- ============================================ -->
        <!-- FORM TAMBAH UMKM (Collapsible) -->
        <!-- ============================================ -->
        <div id="formContainer" style="display: none;">
            <div class="form-card">
                <h5 class="mb-3">
                    <i class="fas fa-plus-circle text-warning"></i> 
                    Form Tambah UMKM Brand Baru
                </h5>
                <form method="POST" enctype="multipart/form-data">

                    <div class="form-group">
                        <label>
                            <i class="fas fa-heading me-1"></i> Nama Brand 
                            <span class="required">*</span>
                        </label>
                        <input 
                            type="text" 
                            name="nama_brand" 
                            id="nama_brand"
                            class="form-control" 
                            placeholder="Masukkan nama UMKM brand" 
                            required
                            onkeyup="generateSlug()">
                    </div>

                    <div class="form-group">
                        <label>
                            <i class="fas fa-link me-1"></i> Slug (URL Friendly)
                        </label>
                        <div id="slugPreview" class="slug-preview">
                            <span class="slug-domain"><?php echo $_SERVER['HTTP_HOST']; ?>/umkm/</span>
                            <span id="slugText">nama-brand</span>
                        </div>
                        <small class="help-text">
                            <i class="fas fa-info-circle"></i> 
                            Slug akan dibuat otomatis dari nama brand
                        </small>
                        <input type="hidden" name="slug" id="slugInput">
                    </div>

                    <div class="form-group">
                        <label>
                            <i class="fas fa-align-left me-1"></i> Deskripsi 
                            <span class="required">*</span>
                        </label>
                        <textarea 
                            name="deskripsi" 
                            rows="4" 
                            class="form-control" 
                            placeholder="Tulis deskripsi UMKM brand di sini..."
                            required></textarea>
                    </div>

                    <div class="form-group">
                        <label>
                            <i class="fas fa-tags me-1"></i> Kategori 
                            <span class="required">*</span>
                        </label>
                        <select name="kategori" class="form-control" required>
                            <option value="">Pilih Kategori</option>
                            <option value="kuliner">🍽️ Kuliner</option>
                            <option value="fashion">👗 Fashion</option>
                            <option value="kerajinan">🎨 Kerajinan</option>
                            <option value="elektronik">📱 Elektronik</option>
                            <option value="pertanian">🌾 Pertanian</option>
                            <option value="jasa">💼 Jasa</option>
                            <option value="lainnya">📌 Lainnya</option>
                        </select>
                    </div>

                    <div class="form-group">
                        <label>
                            <i class="fas fa-map-marker-alt me-1"></i> Alamat
                        </label>
                        <input 
                            type="text" 
                            name="alamat" 
                            class="form-control" 
                            placeholder="Masukkan alamat UMKM">
                    </div>

                    <div class="row">
                        <div class="col-md-6">
                            <div class="form-group">
                                <label>
                                    <i class="fas fa-phone me-1"></i> Kontak
                                </label>
                                <input 
                                    type="text" 
                                    name="kontak" 
                                    class="form-control" 
                                    placeholder="Masukkan nomor kontak">
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="form-group">
                                <label>
                                    <i class="fas fa-globe me-1"></i> Website
                                </label>
                                <input 
                                    type="url" 
                                    name="website" 
                                    class="form-control" 
                                    placeholder="https://example.com">
                            </div>
                        </div>
                    </div>

                    <div class="form-group">
                        <label>
                            <i class="fas fa-image me-1"></i> Logo Brand 
                            <span class="required">*</span>
                        </label>
                        <input 
                            type="file" 
                            name="logo" 
                            class="form-control file-input" 
                            accept="image/*"
                            required>
                        <small class="help-text">
                            <i class="fas fa-info-circle"></i> 
                            Format: JPG, PNG, GIF. Ukuran maksimal: 5MB
                        </small>
                    </div>

                    <div class="d-flex gap-2">
                        <button type="submit" name="simpan" class="btn-submit">
                            <i class="fas fa-save"></i> Simpan UMKM
                        </button>
                        <button type="button" class="btn btn-secondary" onclick="toggleForm()">
                            <i class="fas fa-times"></i> Batal
                        </button>
                    </div>

                </form>
            </div>
        </div>

        <!-- ============================================ -->
        <!-- UMKM TABLE -->
        <!-- ============================================ -->
        <div class="table-responsive">
            <table class="table table-custom">
                <thead>
                    <tr>
                        <th>ID</th>
                        <th>Logo</th>
                        <th>Nama Brand</th>
                        <th>Kategori</th>
                        <th>Kontak</th>
                        <th>Status</th>
                        <th class="text-center">Featured</th>
                        <th class="text-center">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if($total_umkm_data > 0): ?>
                        <?php while($umkm = mysqli_fetch_array($umkm_data)): ?>
                        <tr class="<?php echo $umkm['is_featured'] ? 'is-featured-row' : ''; ?>">
                            <td>
                                <span class="fw-bold">#<?php echo $umkm['id']; ?></span>
                            </td>
                            <td>
                                <?php if(!empty($umkm['logo']) && $umkm['logo'] != 'default.jpg'): ?>
                                    <img src="../uploads/umkm/<?php echo $umkm['logo']; ?>" 
                                         alt="<?php echo htmlspecialchars($umkm['nama_brand']); ?>"
                                         class="umkm-logo"
                                         onerror="this.src='data:image/svg+xml,%3Csvg xmlns=\'http://www.w3.org/2000/svg\' width=\'60\' height=\'60\'%3E%3Crect width=\'60\' height=\'60\' fill=\'%23f3f4f6\'/%3E%3Ctext x=\'30\' y=\'35\' text-anchor=\'middle\' fill=\'%239ca3af\' font-size=\'10\' font-family=\'sans-serif\'%3ENo Logo%3C/text%3E%3C/svg%3E'">
                                <?php else: ?>
                                    <div class="umkm-logo-empty">
                                        <i class="fas fa-store fa-2x"></i>
                                    </div>
                                <?php endif; ?>
                            </td>
                            <td>
                                <div class="umkm-title">
                                    <strong><?php echo htmlspecialchars($umkm['nama_brand']); ?></strong>
                                    <?php if(!empty($umkm['slug'])): ?>
                                        <br><small class="text-muted">slug: <?php echo htmlspecialchars($umkm['slug']); ?></small>
                                    <?php endif; ?>
                                </div>
                            </td>
                            <td>
                                <span class="category-badge" style="background:#e6f7f7; color:#0d5e5e; padding:0.25rem 0.75rem; border-radius:20px; font-size:0.75rem; font-weight:600; display:inline-block;">
                                    <i class="fas fa-tag me-1"></i>
                                    <?php echo htmlspecialchars($umkm['kategori']); ?>
                                </span>
                            </td>
                            <td>
                                <?php if(!empty($umkm['kontak'])): ?>
                                    <i class="fas fa-phone me-1 text-muted"></i>
                                    <?php echo htmlspecialchars($umkm['kontak']); ?>
                                <?php else: ?>
                                    <span class="text-muted">-</span>
                                <?php endif; ?>
                            </td>
                            <td>
                                <span class="status-badge <?php echo $umkm['status']; ?>">
                                    <i class="fas fa-<?php echo $umkm['status'] == 'aktif' ? 'check-circle' : ($umkm['status'] == 'pending' ? 'clock' : 'times-circle'); ?> me-1"></i>
                                    <?php echo ucfirst($umkm['status']); ?>
                                </span>
                            </td>
                            <td class="text-center">
                                <?php if($umkm['status'] == 'aktif'): ?>
                                    <a href="?toggle_featured=<?php echo $umkm['id']; ?>"
                                       class="btn btn-action <?php echo $umkm['is_featured'] ? 'btn-featured-on' : 'btn-featured-off'; ?>"
                                       title="<?php echo $umkm['is_featured'] ? 'Klik untuk hapus dari homepage' : 'Klik untuk tampilkan di homepage'; ?>">
                                        <i class="fas fa-star"></i>
                                        <?php echo $umkm['is_featured'] ? 'Featured' : 'Set Featured'; ?>
                                    </a>
                                <?php else: ?>
                                    <span class="text-muted" style="font-size:0.7rem;">
                                        <i class="fas fa-lock"></i> Need Active
                                    </span>
                                <?php endif; ?>
                            </td>
                            <td class="text-center">
                                <?php if($umkm['status'] == 'pending'): ?>
                                    <a href="?status=aktif&id=<?php echo $umkm['id']; ?>" 
                                       class="btn btn-action btn-success"
                                       onclick="return confirm('Aktifkan UMKM ini?')">
                                        <i class="fas fa-check"></i> Approve
                                    </a>
                                    <a href="?status=nonaktif&id=<?php echo $umkm['id']; ?>" 
                                       class="btn btn-action btn-danger"
                                       onclick="return confirm('Nonaktifkan UMKM ini?')">
                                        <i class="fas fa-times"></i> Reject
                                    </a>
                                <?php else: ?>
                                    <a href="umkm_edit.php?id=<?php echo $umkm['id']; ?>" 
                                       class="btn btn-action btn-warning">
                                        <i class="fas fa-edit"></i> Edit
                                    </a>
                                    <a href="?hapus=<?php echo $umkm['id']; ?>" 
                                       class="btn btn-action btn-danger"
                                       onclick="return confirm('Apakah Anda yakin ingin menghapus UMKM ini?')">
                                        <i class="fas fa-trash"></i> Hapus
                                    </a>
                                <?php endif; ?>
                            </td>
                        </tr>
                        <?php endwhile; ?>
                    <?php else: ?>
                        <tr>
                            <td colspan="8" class="text-center py-4 text-muted">
                                <i class="fas fa-handshake fa-3x d-block mb-3"></i>
                                <h5>Belum ada UMKM</h5>
                                <p class="mb-0">Klik tombol "Tambah UMKM" untuk membuat UMKM pertama</p>
                            </td>
                        </tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>

        <!-- ============================================ -->
        <!-- FOOTER -->
        <!-- ============================================ -->
        <div class="dashboard-footer">
            <p class="mb-0">
                <i class="fas fa-code"></i> UMKM Brand Management VISIT Batam 
                &copy; <?php echo date('Y'); ?> 
                <span class="mx-2">|</span> 
                <i class="fas fa-handshake"></i> Total Brand: <?php echo number_format($total_umkm_data); ?>
                <span class="mx-2">|</span>
                <i class="fas fa-check-circle text-success"></i> Aktif: <?php echo number_format($total_aktif); ?>
                <span class="mx-2">|</span>
                <i class="fas fa-clock text-warning"></i> Pending: <?php echo number_format($total_pending); ?>
                <span class="mx-2">|</span>
                <i class="fas fa-star text-warning"></i> Featured: <?php echo number_format($total_featured_data); ?>
                <span class="mx-2">|</span>
                <i class="fas fa-calendar-alt"></i>
                <?php echo date('d F Y H:i:s'); ?> WIB
            </p>
        </div>

    </div>
    <!-- END content-wrapper -->

</div>
<!-- END main-content -->

<!-- ============================================ -->
<!-- SCRIPTS -->
<!-- ============================================ -->
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>

<script>
    // ============================================ //
    // TOGGLE FORM
    // ============================================ //
    function toggleForm() {
        var formContainer = document.getElementById('formContainer');
        var toggleBtn = document.getElementById('toggleFormBtn');
        var toggleText = document.getElementById('toggleFormText');
        
        if (formContainer.style.display === 'none') {
            formContainer.style.display = 'block';
            toggleText.innerHTML = 'Tutup Form';
            toggleBtn.innerHTML = '<i class="fas fa-times"></i> <span id="toggleFormText">Tutup Form</span>';
            // Scroll ke form
            formContainer.scrollIntoView({ behavior: 'smooth', block: 'start' });
        } else {
            formContainer.style.display = 'none';
            toggleText.innerHTML = 'Tambah UMKM';
            toggleBtn.innerHTML = '<i class="fas fa-plus-circle"></i> <span id="toggleFormText">Tambah UMKM</span>';
        }
    }

    // ============================================ //
    // GENERATE SLUG
    // ============================================ //
    function generateSlug() {
        var nama_brand = document.getElementById('nama_brand').value;
        var slug = nama_brand.toLowerCase()
            .replace(/[^a-z0-9\s-]/g, '')
            .replace(/\s+/g, '-')
            .replace(/-+/g, '-');
        
        document.getElementById('slugText').textContent = slug || 'nama-brand';
        document.getElementById('slugInput').value = slug;
    }

    // Generate slug saat halaman dimuat
    document.addEventListener('DOMContentLoaded', function() {
        generateSlug();
    });

    // ============================================ //
    // SIDEBAR TOGGLE
    // ============================================ //
    const sidebarToggle = document.getElementById('sidebarToggle');
    const sidebar = document.getElementById('sidebar');
    const sidebarOverlay = document.getElementById('sidebarOverlay');
    const sidebarClose = document.getElementById('sidebarClose');

    if (sidebarToggle) {
        sidebarToggle.addEventListener('click', function(e) {
            e.stopPropagation();
            sidebar.classList.toggle('show');
            sidebarOverlay.classList.toggle('show');
            document.body.style.overflow = sidebar.classList.contains('show') ? 'hidden' : '';
        });
    }

    if (sidebarOverlay) {
        sidebarOverlay.addEventListener('click', function() {
            sidebar.classList.remove('show');
            sidebarOverlay.classList.remove('show');
            document.body.style.overflow = '';
        });
    }

    if (sidebarClose) {
        sidebarClose.addEventListener('click', function() {
            sidebar.classList.remove('show');
            sidebarOverlay.classList.remove('show');
            document.body.style.overflow = '';
        });
    }

    window.addEventListener('resize', function() {
        if (window.innerWidth > 992) {
            sidebar.classList.remove('show');
            sidebarOverlay.classList.remove('show');
            document.body.style.overflow = '';
        }
    });

    document.addEventListener('keydown', function(e) {
        if (e.key === 'Escape' && sidebar.classList.contains('show')) {
            sidebar.classList.remove('show');
            sidebarOverlay.classList.remove('show');
            document.body.style.overflow = '';
        }
    });

    document.querySelectorAll('.sidebar-menu .nav-link').forEach(function(link) {
        link.addEventListener('click', function() {
            if (window.innerWidth <= 992) {
                sidebar.classList.remove('show');
                sidebarOverlay.classList.remove('show');
                document.body.style.overflow = '';
            }
        });
    });
</script>

</body>
</html>