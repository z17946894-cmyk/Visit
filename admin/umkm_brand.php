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
            mysqli_query($conn, "UPDATE umkm_brands SET is_featured = 0 WHERE id=$id");
        }
    }

    // Redirect dengan mempertahankan filter
    $redirect_url = 'umkm_brand.php';
    $params = [];
    if (!empty($_GET['search'])) $params[] = 'search='.urlencode($_GET['search']);
    if (!empty($_GET['kategori'])) $params[] = 'kategori='.urlencode($_GET['kategori']);
    if (!empty($_GET['status'])) $params[] = 'status='.urlencode($_GET['status']);
    
    if (!empty($params)) {
        $redirect_url .= '?' . implode('&', $params);
    }
    
    header("Location: $redirect_url");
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
    
    $slug = createSlug($nama_brand);
    
    $check_slug = mysqli_num_rows(
        mysqli_query($conn, "SELECT * FROM umkm_brands WHERE slug='$slug'")
    );
    
    if($check_slug > 0) {
        $slug = $slug . "-" . time();
    }
    
    $logo = $_FILES['logo']['name'];
    $tmp = $_FILES['logo']['tmp_name'];
    $folder = "../uploads/umkm/";
    
    if(!is_dir($folder)) {
        mkdir($folder, 0777, true);
    }
    
    $nama_file = time() . "_" . $logo;
    $target_file = $folder . $nama_file;
    
    if(move_uploaded_file($tmp, $target_file)) {
        $logo_db = $nama_file;
    } else {
        $logo_db = "default.jpg";
    }
    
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
    
    $get_image = mysqli_query($conn, "SELECT logo FROM umkm_brands WHERE id=$id");
    $data_image = mysqli_fetch_array($get_image);
    
    if($data_image['logo'] != 'default.jpg') {
        $file_path = "../uploads/umkm/" . $data_image['logo'];
        if(file_exists($file_path)) {
            unlink($file_path);
        }
    }
    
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
// FITUR FILTER & SEARCH
// ========================================== //

$search = isset($_GET['search']) ? trim($_GET['search']) : '';
$filter_kategori = isset($_GET['kategori']) ? $_GET['kategori'] : '';
$filter_status = isset($_GET['status']) ? $_GET['status'] : '';

// Query dengan filter dan search
$where_clause = "1=1";

if (!empty($search)) {
    $search_term = mysqli_real_escape_string($conn, $search);
    $where_clause .= " AND (nama_brand LIKE '%$search_term%' OR deskripsi LIKE '%$search_term%' OR alamat LIKE '%$search_term%' OR slug LIKE '%$search_term%' OR kontak LIKE '%$search_term%')";
}

if (!empty($filter_kategori)) {
    $kategori_clean = mysqli_real_escape_string($conn, $filter_kategori);
    $where_clause .= " AND kategori = '$kategori_clean'";
}

if (!empty($filter_status)) {
    $status_clean = mysqli_real_escape_string($conn, $filter_status);
    $where_clause .= " AND status = '$status_clean'";
}

// Ambil data dengan filter
$umkm_data = mysqli_query($conn, "SELECT * FROM umkm_brands WHERE $where_clause ORDER BY id DESC");
$total_umkm_data = mysqli_num_rows($umkm_data);

// ========================================== //
// HITUNG STATISTIK
// ========================================== //
$total_umkm_all = mysqli_num_rows(mysqli_query($conn, "SELECT * FROM umkm_brands"));
$total_aktif = mysqli_num_rows(mysqli_query($conn, "SELECT * FROM umkm_brands WHERE status='aktif'"));
$total_nonaktif = mysqli_num_rows(mysqli_query($conn, "SELECT * FROM umkm_brands WHERE status='nonaktif'"));
$total_pending = mysqli_num_rows(mysqli_query($conn, "SELECT * FROM umkm_brands WHERE status='pending'"));

$hitung_featured = mysqli_query($conn, "SELECT COUNT(*) as total FROM umkm_brands WHERE is_featured = 1 AND status = 'aktif'");
$total_featured_data = mysqli_fetch_array($hitung_featured)['total'];
$total_featured_all = $total_featured_data;
$total_not_featured_all = $total_aktif - $total_featured_data;

// Ambil daftar kategori unik untuk dropdown filter
$kategori_list = [];
$query_kategori = mysqli_query($conn, "SELECT DISTINCT kategori FROM umkm_brands ORDER BY kategori");
while($row = mysqli_fetch_array($query_kategori)) {
    $kategori_list[] = $row['kategori'];
}

// Hitung total data untuk sidebar
$total_user = mysqli_num_rows(mysqli_query($conn, "SELECT * FROM users"));
$total_news = mysqli_num_rows(mysqli_query($conn, "SELECT * FROM news"));
$total_events = mysqli_num_rows(mysqli_query($conn, "SELECT * FROM events"));
$total_marketplace = mysqli_num_rows(mysqli_query($conn, "SELECT * FROM marketplace_posts"));
$total_pending_marketplace = mysqli_num_rows(mysqli_query($conn, "SELECT * FROM marketplace_posts WHERE status='pending'"));
$total_umkm_products = mysqli_num_rows(mysqli_query($conn, "SELECT * FROM umkm_products"));
$total_sellers = mysqli_num_rows(mysqli_query($conn, "SELECT * FROM sellers WHERE status='aktif'"));
$total_business = mysqli_num_rows(mysqli_query($conn, "SELECT * FROM business_directory WHERE status='aktif'"));
$total_guides = mysqli_num_rows(mysqli_query($conn, "SELECT * FROM guides"));
$total_banners = mysqli_num_rows(mysqli_query($conn, "SELECT * FROM banners"));
$total_bazaars = mysqli_num_rows(mysqli_query($conn, "SELECT * FROM bazaars"));
$total_bazaar_registrations = mysqli_num_rows(mysqli_query($conn, "SELECT * FROM bazaar_registrations"));
$total_investment = mysqli_num_rows(mysqli_query($conn, "SELECT * FROM investment_requests"));
$total_subscriptions = mysqli_num_rows(mysqli_query($conn, "SELECT * FROM subscription_packages"));
$total_payments = mysqli_num_rows(mysqli_query($conn, "SELECT * FROM payments"));
$total_lostfound_all = mysqli_num_rows(mysqli_query($conn, "SELECT * FROM lost_found"));
$total_reviews = mysqli_num_rows(mysqli_query($conn, "SELECT * FROM reviews"));
$total_reports = mysqli_num_rows(mysqli_query($conn, "SELECT * FROM reports_listing"));
$total_activity_logs = mysqli_num_rows(mysqli_query($conn, "SELECT * FROM activity_logs"));
$total_notifications = mysqli_num_rows(mysqli_query($conn, "SELECT * FROM notifications WHERE is_read=0"));
$total_unread_messages = mysqli_num_rows(mysqli_query($conn, "SELECT * FROM marketplace_messages WHERE is_read=0 AND receiver_id=" . $_SESSION['id'] . " AND deleted_at IS NULL"));
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>UMKM Brand Management - Admin VISIT Batam</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800;900&display=swap" rel="stylesheet">
    
    <style>
        /* ============================================ */
        /* ROOT VARIABLES */
        /* ============================================ */
        :root {
            --primary-gradient: linear-gradient(135deg, #1a1a2e 0%, #16213e 100%);
            --accent-color: #f7971e;
            --accent-hover: #e8890a;
            --bg-body: #f4f6f9;
            --card-shadow: 0 2px 12px rgba(0,0,0,0.04);
            --card-hover-shadow: 0 8px 32px rgba(0,0,0,0.10);
            --border-radius: 12px;
            --transition: all 0.3s cubic-bezier(0.4, 0, 0.2, 1);
            --text-primary: #1a1a2e;
            --text-secondary: #4a4a6a;
            --text-muted: #8a8aaa;
        }

        /* ============================================ */
        /* GLOBAL STYLE */
        /* ============================================ */
        * { margin: 0; padding: 0; box-sizing: border-box; }

        body {
            background: var(--bg-body) !important;
            color: var(--text-primary) !important;
            font-family: 'Inter', -apple-system, BlinkMacSystemFont, 'Segoe UI', sans-serif;
            display: flex;
            min-height: 100vh;
            line-height: 1.6;
        }

        /* ============================================ */
        /* SIDEBAR STYLES - PERTAHANKAN */
        /* ============================================ */
        .sidebar {
            width: 260px;
            background: var(--primary-gradient);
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
            color: var(--accent-color);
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
            border-left-color: var(--accent-color);
        }

        .sidebar-menu .nav-link.active {
            background: rgba(247, 151, 30, 0.12);
            color: var(--accent-color);
            border-left-color: var(--accent-color);
        }

        .sidebar-menu .nav-link.active::after {
            content: '';
            position: absolute;
            right: 0;
            top: 50%;
            transform: translateY(-50%);
            width: 3px;
            height: 20px;
            background: var(--accent-color);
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
            color: var(--accent-color);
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

        .badge.bg-warning { background: var(--accent-color) !important; color: #fff; }
        .badge.bg-danger { background: #ef4444 !important; }
        .badge.bg-success { background: #22c55e !important; }
        .badge.bg-info { background: #3b82f6 !important; }
        .badge.bg-purple { background: #8b5cf6 !important; }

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
            padding: 1rem 2rem;
            border-bottom: 1px solid #e8e8e8;
            position: sticky;
            top: 0;
            z-index: 999;
            box-shadow: 0 1px 4px rgba(0,0,0,0.04);
        }

        .dashboard-header h2 {
            font-weight: 800;
            color: var(--text-primary);
            font-size: 1.3rem;
            letter-spacing: -0.5px;
            margin: 0;
        }

        .dashboard-header h2 i { color: var(--accent-color); }

        .dashboard-header .welcome-text {
            color: #666;
            font-size: 0.85rem;
            margin: 0;
        }

        .dashboard-header .welcome-text strong { color: var(--text-primary); }

        .sidebar-toggle {
            display: none;
            background: none;
            border: none;
            font-size: 1.2rem;
            color: var(--text-primary);
            padding: 0.3rem 0.5rem;
            margin-right: 0.6rem;
            border-radius: 8px;
            transition: all 0.3s ease;
            cursor: pointer;
        }

        .sidebar-toggle:hover {
            background: rgba(0,0,0,0.05);
        }

        .header-actions .btn {
            border-radius: 8px;
            font-size: 0.75rem;
            padding: 0.25rem 0.8rem;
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
            padding: 1.2rem 2rem 2rem;
        }

        /* ============================================ */
        /* STATISTICS CARDS */
        /* ============================================ */
        .stat-card {
            background: #ffffff !important;
            border: 1px solid #e8e8e8 !important;
            border-radius: 12px !important;
            padding: 1rem 1.2rem;
            transition: all 0.3s ease;
            box-shadow: var(--card-shadow);
            height: 100%;
        }

        .stat-card:hover {
            transform: translateY(-3px);
            box-shadow: var(--card-hover-shadow);
            border-color: var(--accent-color) !important;
        }

        .stat-card .stat-icon {
            width: 38px;
            height: 38px;
            border-radius: 10px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 1.1rem;
            margin-bottom: 0.4rem;
        }

        .stat-card .stat-icon.blue { background: #eff6ff; color: #2563eb; }
        .stat-card .stat-icon.green { background: #f0fdf4; color: #16a34a; }
        .stat-card .stat-icon.orange { background: #fffbeb; color: #f7971e; }
        .stat-card .stat-icon.purple { background: #f0ebff; color: #7c3aed; }
        .stat-card .stat-icon.red { background: #fef2f2; color: #dc2626; }

        .stat-card .stat-number {
            font-size: 1.6rem;
            font-weight: 800;
            color: var(--text-primary);
            line-height: 1.2;
            margin-bottom: 0.1rem;
        }

        .stat-card .stat-label {
            font-size: 0.78rem;
            color: #6b7280;
            font-weight: 500;
            margin: 0;
        }

        .stat-card .stat-change {
            font-size: 0.65rem;
            font-weight: 600;
            margin-top: 0.3rem;
        }

        .stat-card .stat-change.up { color: #16a34a; }
        .stat-card .stat-change.down { color: #dc2626; }

        /* ============================================ */
        /* FILTER SECTION - SAMA DENGAN EVENT.PHP */
        /* ============================================ */
        .filter-section {
            background: #ffffff;
            border-radius: 12px;
            padding: 0.8rem 1.2rem;
            margin-bottom: 1.2rem;
            border: 1px solid rgba(0,0,0,0.04);
            box-shadow: var(--card-shadow);
            transition: all 0.3s ease;
        }

        .filter-section:hover {
            box-shadow: var(--card-hover-shadow);
            border-color: var(--accent-color);
        }

        .filter-section .filter-row {
            display: flex;
            align-items: center;
            justify-content: flex-end;
            gap: 0.6rem;
            flex-wrap: wrap;
        }

        .filter-section .filter-row .form-control,
        .filter-section .filter-row .form-select {
            border-radius: 8px;
            border: 1.5px solid #e5e7eb;
            font-size: 0.78rem;
            padding: 0.3rem 0.7rem;
            background: #fafafa;
            transition: all 0.3s ease;
            height: 34px;
        }

        .filter-section .filter-row .form-control:focus,
        .filter-section .filter-row .form-select:focus {
            border-color: var(--accent-color);
            box-shadow: 0 0 0 3px rgba(247, 151, 30, 0.08);
            background: #fff;
        }

        .filter-section .filter-row .form-control {
            min-width: 150px;
            flex: 0 1 auto;
        }

        .filter-section .filter-row .form-select {
            min-width: 130px;
            flex: 0 1 auto;
        }

        .filter-section .filter-row .btn-group-custom {
            display: flex;
            gap: 4px;
            flex-shrink: 0;
        }

        .filter-section .filter-row .btn {
            border-radius: 8px;
            font-size: 0.72rem;
            font-weight: 600;
            padding: 0.3rem 0.8rem;
            transition: all 0.3s ease;
            border: none;
            height: 34px;
            display: inline-flex;
            align-items: center;
            gap: 4px;
        }

        .filter-section .filter-row .btn-filter {
            background: #1a1a2e;
            color: #fff;
        }

        .filter-section .filter-row .btn-filter:hover {
            background: #2d2d4a;
            transform: translateY(-1px);
            box-shadow: 0 4px 12px rgba(26, 26, 46, 0.2);
        }

        .filter-section .filter-row .btn-reset {
            background: #f3f4f6;
            color: #4b5563;
        }

        .filter-section .filter-row .btn-reset:hover {
            background: #e5e7eb;
            transform: translateY(-1px);
        }

        .filter-section .filter-row .btn-print {
            background: #22c55e;
            color: #fff;
        }

        .filter-section .filter-row .btn-print:hover {
            background: #16a34a;
            transform: translateY(-1px);
            box-shadow: 0 4px 12px rgba(34, 197, 94, 0.25);
        }

        .filter-section .filter-info {
            margin-top: 0.5rem;
            padding-top: 0.5rem;
            border-top: 1px solid #f3f4f6;
            font-size: 0.72rem;
            color: #6b7280;
            display: flex;
            align-items: center;
            justify-content: space-between;
            flex-wrap: wrap;
            gap: 0.3rem;
        }

        .filter-section .filter-info .result-info strong {
            color: var(--text-primary);
        }

        .filter-section .filter-info .result-info .highlight {
            color: var(--accent-color);
            font-weight: 600;
        }

        .filter-section .filter-info .result-stats {
            display: flex;
            gap: 6px;
            flex-wrap: wrap;
        }

        .filter-section .filter-info .result-stats .stat-item {
            display: flex;
            align-items: center;
            gap: 3px;
            font-size: 0.65rem;
            font-weight: 500;
            color: #4b5563;
        }

        .filter-section .filter-info .result-stats .stat-item .dot {
            width: 6px;
            height: 6px;
            border-radius: 50%;
            display: inline-block;
        }

        .filter-section .filter-info .result-stats .stat-item .dot.gold { background: #f7971e; }
        .filter-section .filter-info .result-stats .stat-item .dot.green { background: #22c55e; }
        .filter-section .filter-info .result-stats .stat-item .dot.blue { background: #3b82f6; }
        .filter-section .filter-info .result-stats .stat-item .dot.gray { background: #9ca3af; }
        .filter-section .filter-info .result-stats .stat-item .dot.red { background: #ef4444; }
        .filter-section .filter-info .result-stats .stat-item .dot.orange { background: #f7971e; }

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
        /* SECTION TITLE */
        /* ============================================ */
        .section-title {
            font-size: 1.1rem;
            font-weight: 700;
            color: var(--text-primary);
            margin: 0 0 1rem;
            padding-bottom: 0.4rem;
            border-bottom: 2px solid #f0f0f0;
            display: flex;
            align-items: center;
            gap: 8px;
            flex-wrap: wrap;
        }

        .section-title i { color: var(--accent-color); }

        .section-title .badge {
            font-size: 0.7rem;
            font-weight: 600;
            padding: 0.15rem 0.6rem;
        }

        /* ============================================ */
        /* FORM STYLES */
        /* ============================================ */
        .form-card {
            background: #ffffff;
            border: 1px solid #e8e8e8;
            border-radius: 12px;
            padding: 1.5rem 2rem;
            box-shadow: var(--card-shadow);
            margin-bottom: 2rem;
        }

        .form-group {
            margin-bottom: 1.2rem;
        }

        .form-group label {
            display: block;
            font-weight: 600;
            color: var(--text-primary);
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
            border: 1.5px solid #e5e7eb;
            border-radius: 8px;
            transition: all 0.15s ease;
            background-color: #fafafa;
            color: var(--text-primary);
        }

        .form-control:focus {
            border-color: var(--accent-color);
            box-shadow: 0 0 0 3px rgba(247, 151, 30, 0.12);
            background-color: #ffffff;
            outline: none;
        }

        .form-control:hover {
            border-color: var(--accent-color);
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
            color: var(--accent-color);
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

        /* ============================================ */
        /* TABLE STYLES */
        /* ============================================ */
        .table-wrapper {
            background: #ffffff;
            border-radius: 12px;
            border: 1px solid rgba(0,0,0,0.04);
            overflow: hidden;
            box-shadow: var(--card-shadow);
            transition: all 0.3s ease;
        }

        .table-wrapper:hover {
            box-shadow: var(--card-hover-shadow);
            border-color: var(--accent-color);
        }

        .table-custom {
            width: 100%;
            border-collapse: collapse;
            margin: 0;
        }

        .table-custom thead {
            background: #f8fafc;
        }

        .table-custom thead th {
            font-weight: 600;
            font-size: 0.7rem;
            text-transform: uppercase;
            letter-spacing: 0.4px;
            padding: 0.6rem 1rem;
            color: #4b5563;
            border-bottom: 2px solid #f1f5f9;
            white-space: nowrap;
        }

        .table-custom tbody td {
            padding: 0.6rem 1rem;
            vertical-align: middle;
            font-size: 0.82rem;
            border-bottom: 1px solid #f1f5f9;
            color: var(--text-primary);
        }

        .table-custom tbody tr {
            transition: all 0.2s ease;
        }

        .table-custom tbody tr:hover {
            background: #f8fafc;
        }

        .table-custom tbody tr:last-child td {
            border-bottom: none;
        }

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
            padding: 0.2rem 0.6rem;
            border-radius: 12px;
            font-size: 0.65rem;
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

        .category-badge {
            padding: 0.2rem 0.6rem;
            border-radius: 12px;
            font-size: 0.65rem;
            font-weight: 600;
            display: inline-block;
            background: #e6f7f7;
            color: #0d5e5e;
        }

        .btn-action {
            border-radius: 6px;
            font-size: 0.65rem;
            padding: 0.2rem 0.6rem;
            margin: 0 2px;
            display: inline-flex;
            align-items: center;
            border: none;
            text-decoration: none;
            transition: all 0.3s ease;
            font-weight: 600;
        }

        .btn-action:hover {
            transform: translateY(-2px);
            text-decoration: none;
            box-shadow: 0 4px 12px rgba(0,0,0,0.15);
        }

        .btn-action.btn-info {
            background: #dbeafe;
            color: #1e40af;
        }

        .btn-action.btn-info:hover {
            background: #bfdbfe;
            color: #1e3a8a;
        }

        .btn-action.btn-success {
            background: #d1fae5;
            color: #065f46;
        }

        .btn-action.btn-success:hover {
            background: #a7f3d0;
            color: #064e3b;
        }

        .btn-action.btn-danger {
            background: #fee2e2;
            color: #991b1b;
        }

        .btn-action.btn-danger:hover {
            background: #fecaca;
            color: #7f1d1d;
        }

        .btn-action.btn-warning {
            background: #fef3c7;
            color: #92400e;
        }

        .btn-action.btn-warning:hover {
            background: #fde68a;
            color: #78350f;
        }

        .btn-action.btn-featured-on {
            background: #f7971e;
            color: #ffffff;
        }

        .btn-action.btn-featured-on:hover {
            background: #e2860f;
            color: #ffffff;
        }

        .btn-action.btn-featured-off {
            background: #f3f4f6;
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
        /* EMPTY STATE */
        /* ============================================ */
        .empty-state {
            text-align: center;
            padding: 3rem 2rem;
            color: #6b7280;
        }

        .empty-state .empty-icon {
            font-size: 3rem;
            margin-bottom: 1rem;
            display: block;
            opacity: 0.3;
        }

        .empty-state h4 {
            font-size: 1.1rem;
            color: var(--text-primary);
            margin-bottom: 0.2rem;
            font-weight: 600;
        }

        .empty-state p {
            margin: 0;
            color: var(--text-muted);
            font-size: 0.85rem;
        }

        /* ============================================ */
        /* FOOTER */
        /* ============================================ */
        .dashboard-footer {
            text-align: center;
            padding: 1rem 0 0.3rem;
            border-top: 1px solid #f0f0f0;
            color: #9ca3af;
            font-size: 0.7rem;
            margin-top: 1.5rem;
        }

        /* ============================================ */
        /* PRINT - SAMA DENGAN EVENT.PHP */
        /* ============================================ */
        @media print {
            * {
                -webkit-print-color-adjust: exact !important;
                print-color-adjust: exact !important;
            }

            body {
                background: #ffffff !important;
                font-size: 11px !important;
                padding: 0 !important;
                margin: 0 !important;
            }

            .sidebar,
            .sidebar-overlay,
            .sidebar-toggle,
            .dashboard-header .header-actions,
            .filter-section .filter-row .btn,
            .filter-section .filter-row .btn-group-custom,
            .btn-action,
            .btn-toggle-form,
            .no-print {
                display: none !important;
            }

            .main-content {
                margin-left: 0 !important;
                padding: 0 !important;
                width: 100% !important;
            }

            .dashboard-header {
                border-bottom: 2px solid #e5e7eb !important;
                padding: 0.5rem 1rem !important;
                box-shadow: none !important;
                position: static !important;
                background: #ffffff !important;
            }

            .dashboard-header h2 {
                font-size: 1.2rem !important;
            }

            .dashboard-header .welcome-text {
                font-size: 0.75rem !important;
            }

            .content-wrapper {
                padding: 0.8rem 1rem 0.5rem !important;
            }

            .stat-card {
                border: 1px solid #e5e7eb !important;
                box-shadow: none !important;
                padding: 0.5rem 0.8rem !important;
            }

            .stat-card .stat-number {
                font-size: 1.2rem !important;
            }

            .stat-card .stat-icon {
                width: 30px !important;
                height: 30px !important;
                font-size: 0.9rem !important;
            }

            .filter-section {
                border: 1px solid #e5e7eb !important;
                background: #f9fafb !important;
                box-shadow: none !important;
                padding: 0.4rem 0.8rem !important;
                margin-bottom: 0.8rem !important;
            }

            .filter-section .filter-row .form-control,
            .filter-section .filter-row .form-select {
                border: 1px solid #d1d5db !important;
                background: #ffffff !important;
                padding: 0.15rem 0.4rem !important;
                font-size: 0.65rem !important;
                height: 28px !important;
                min-width: 80px !important;
            }

            .filter-section .filter-info {
                font-size: 0.6rem !important;
                padding-top: 0.3rem !important;
                margin-top: 0.3rem !important;
            }

            .filter-section .filter-info .result-stats .stat-item {
                font-size: 0.55rem !important;
            }

            .featured-info {
                display: none !important;
            }

            .section-title {
                font-size: 0.9rem !important;
                margin: 0.8rem 0 0.5rem !important;
                padding-bottom: 0.3rem !important;
            }

            .section-title .badge {
                font-size: 0.6rem !important;
                padding: 0.1rem 0.4rem !important;
            }

            .table-wrapper {
                border: 1px solid #e5e7eb !important;
                box-shadow: none !important;
                border-radius: 8px !important;
                margin-bottom: 0.5rem !important;
            }

            .table-custom {
                font-size: 0.65rem !important;
            }

            .table-custom thead {
                background: #f3f4f6 !important;
            }

            .table-custom thead th {
                border-bottom: 1px solid #e5e7eb !important;
                padding: 0.25rem 0.5rem !important;
                font-size: 0.55rem !important;
                color: #374151 !important;
            }

            .table-custom tbody td {
                padding: 0.25rem 0.5rem !important;
                font-size: 0.6rem !important;
                border-bottom: 1px solid #f3f4f6 !important;
            }

            .table-custom tbody tr:hover {
                background: transparent !important;
            }

            .table-custom .umkm-logo,
            .table-custom .umkm-logo-empty {
                width: 40px !important;
                height: 40px !important;
            }

            .empty-state {
                padding: 1.5rem 1rem !important;
            }

            .empty-state .empty-icon {
                font-size: 2rem !important;
            }

            .empty-state h4 {
                font-size: 0.85rem !important;
            }

            .empty-state p {
                font-size: 0.7rem !important;
            }

            .form-card {
                display: none !important;
            }

            .dashboard-footer {
                margin-top: 0.8rem !important;
                padding-top: 0.5rem !important;
                border-top: 1px solid #e5e7eb !important;
                font-size: 0.55rem !important;
                color: #6b7280 !important;
            }

            .page-break {
                page-break-after: always;
            }

            thead {
                display: table-header-group;
            }

            tr {
                page-break-inside: avoid;
            }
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
                padding: 0.8rem 1.2rem;
            }

            .dashboard-header h2 { font-size: 1.1rem; }
            .content-wrapper { padding: 1rem 1.2rem; }
            
            .filter-section .filter-row {
                flex-direction: column;
                align-items: stretch;
            }
            
            .filter-section .filter-row .form-control { min-width: 100%; flex: 1; }
            .filter-section .filter-row .form-select { min-width: 100%; flex: 1; }
            .filter-section .filter-row .btn-group-custom { justify-content: stretch; }
            .filter-section .filter-row .btn-group-custom .btn { flex: 1; }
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
            .dashboard-header .welcome-text { font-size: 0.75rem; }
            .dashboard-header .header-actions .btn {
                font-size: 0.65rem;
                padding: 0.2rem 0.5rem;
            }
            
            .table-custom { font-size: 0.7rem; }
            .table-custom thead th,
            .table-custom tbody td { padding: 0.4rem 0.6rem; }
            .content-wrapper { padding: 0.8rem 0.8rem; }
            
            .table-custom .umkm-logo,
            .table-custom .umkm-logo-empty {
                width: 50px;
                height: 50px;
            }

            .btn-action {
                font-size: 0.55rem;
                padding: 0.15rem 0.4rem;
            }

            .form-card {
                padding: 1rem;
            }

            .btn-submit {
                width: 100%;
                justify-content: center;
            }

            .filter-section .filter-info {
                flex-direction: column;
                align-items: stretch;
            }

            .stat-card .stat-number { font-size: 1.3rem; }
            .stat-card { padding: 0.8rem 1rem; }
        }

        @media (max-width: 576px) {
            .content-wrapper { padding: 0.6rem 0.6rem 1.5rem; }
            .dashboard-header {
                padding: 0.6rem 0.8rem;
            }
            .dashboard-header h2 { font-size: 0.9rem; }
            .dashboard-header .welcome-text { font-size: 0.65rem; }
            
            .btn-action {
                font-size: 0.5rem;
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

            .stat-card .stat-number { font-size: 1.1rem; }
            .stat-card .stat-icon {
                width: 30px;
                height: 30px;
                font-size: 0.8rem;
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
<!-- SIDEBAR - PERTAHANKAN SEPERTI ASLINYA -->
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
        <!-- ===== MAIN ===== -->
        <li class="menu-label">Main</li>
        <li class="nav-item">
            <a href="dashboard.php" class="nav-link">
                <i class="fas fa-th-large"></i> 
                <span class="nav-text">Dashboard</span>
            </a>
        </li>

        <!-- ===== USER MANAGEMENT ===== -->
        <li class="menu-label">User Management</li>
        <li class="nav-item">
            <a href="users.php" class="nav-link">
                <i class="fas fa-users"></i> 
                <span class="nav-text">Users</span>
                <span class="badge bg-info"><?php echo number_format($total_user); ?></span>
            </a>
        </li>
        <li class="nav-item">
            <a href="verifikasi_seller.php" class="nav-link">
                <i class="fas fa-user-check"></i> 
                <span class="nav-text">Verifikasi Seller</span>
                <span class="badge bg-warning"><?php echo number_format($total_sellers); ?></span>
            </a>
        </li>

        <!-- ===== CONTENT MANAGEMENT ===== -->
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
                <span class="badge bg-info"><?php echo number_format($total_guides); ?></span>
            </a>
        </li>
        <li class="nav-item">
            <a href="banner.php" class="nav-link">
                <i class="fas fa-image"></i> 
                <span class="nav-text">Banner</span>
                <span class="badge bg-info"><?php echo number_format($total_banners); ?></span>
            </a>
        </li>

        <!-- ===== BUSINESS DIRECTORY ===== -->
        <li class="menu-label">Business</li>
        <li class="nav-item">
            <a href="business.php" class="nav-link">
                <i class="fas fa-building"></i> 
                <span class="nav-text">Business Directory</span>
                <span class="badge bg-info"><?php echo number_format($total_business); ?></span>
            </a>
        </li>

        <!-- ===== MARKETPLACE ===== -->
        <li class="menu-label">Marketplace</li>
        <li class="nav-item">
            <a href="marketplace.php" class="nav-link">
                <i class="fas fa-store"></i> 
                <span class="nav-text">Marketplace</span>
                <span class="badge bg-warning"><?php echo number_format($total_pending_marketplace); ?></span>
            </a>
        </li>

        <!-- ===== UMKM ===== -->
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

        <!-- ===== BAZAAR ===== -->
        <li class="menu-label">Bazaar</li>
        <li class="nav-item">
            <a href="bazaar.php" class="nav-link">
                <i class="fas fa-store-alt"></i> 
                <span class="nav-text">Bazaars</span>
                <span class="badge bg-info"><?php echo number_format($total_bazaars); ?></span>
            </a>
        </li>
        <li class="nav-item">
            <a href="bazaar_registrations.php" class="nav-link">
                <i class="fas fa-user-plus"></i> 
                <span class="nav-text">Registrations</span>
                <span class="badge bg-info"><?php echo number_format($total_bazaar_registrations); ?></span>
            </a>
        </li>

        <!-- ===== CHAT ADMIN ===== -->
        <li class="menu-label">Communication</li>
        <li class="nav-item">
            <a href="chat_admin.php" class="nav-link">
                <i class="fas fa-comment-dots"></i> 
                <span class="nav-text">Chat Admin</span>
                <span class="badge bg-danger"><?php echo number_format($total_unread_messages); ?></span>
            </a>
        </li>

        <!-- ===== INVESTMENT ===== -->
        <li class="menu-label">Investment</li>
        <li class="nav-item">
            <a href="investment.php" class="nav-link">
                <i class="fas fa-chart-line"></i> 
                <span class="nav-text">Requests</span>
                <span class="badge bg-info"><?php echo number_format($total_investment); ?></span>
            </a>
        </li>

        <!-- ===== SUBSCRIPTION ===== -->
        <li class="menu-label">Subscription</li>
        <li class="nav-item">
            <a href="subscriptions.php" class="nav-link">
                <i class="fas fa-crown"></i> 
                <span class="nav-text">Subscriptions</span>
                <span class="badge bg-info"><?php echo number_format($total_subscriptions); ?></span>
            </a>
        </li>

        <!-- ===== PAYMENTS ===== -->
        <li class="menu-label">Payments</li>
        <li class="nav-item">
            <a href="payments.php" class="nav-link">
                <i class="fas fa-credit-card"></i> 
                <span class="nav-text">Payments</span>
                <span class="badge bg-info"><?php echo number_format($total_payments); ?></span>
            </a>
        </li>

        <!-- ===== SERVICES ===== -->
        <li class="menu-label">Services</li>
        <li class="nav-item">
            <a href="lost_found.php" class="nav-link">
                <i class="fas fa-search"></i> 
                <span class="nav-text">Lost & Found</span>
                <span class="badge bg-info"><?php echo number_format($total_lostfound_all); ?></span>
            </a>
        </li>
        <li class="nav-item">
            <a href="reviews.php" class="nav-link">
                <i class="fas fa-star"></i> 
                <span class="nav-text">Reviews</span>
                <span class="badge bg-info"><?php echo number_format($total_reviews); ?></span>
            </a>
        </li>

        <!-- ===== REPORTS ===== -->
        <li class="menu-label">Reports</li>
        <li class="nav-item">
            <a href="reports.php" class="nav-link">
                <i class="fas fa-flag"></i> 
                <span class="nav-text">Reports</span>
                <span class="badge bg-info"><?php echo number_format($total_reports); ?></span>
            </a>
        </li>

        <!-- ===== SYSTEM ===== -->
        <li class="menu-label">System</li>
        <li class="nav-item">
            <a href="activity_logs.php" class="nav-link">
                <i class="fas fa-history"></i> 
                <span class="nav-text">Activity Logs</span>
                <span class="badge bg-info"><?php echo number_format($total_activity_logs); ?></span>
            </a>
        </li>
        <li class="nav-item">
            <a href="notifications.php" class="nav-link">
                <i class="fas fa-bell"></i> 
                <span class="nav-text">Notifications</span>
                <span class="badge bg-danger"><?php echo number_format($total_notifications); ?></span>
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

        <!-- ===== ACCOUNT ===== -->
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
                <a href="../index.php" class="btn btn-outline-dark btn-sm me-1">
                    <i class="fas fa-globe"></i> Website
                </a>
                <button onclick="location.reload()" class="btn btn-dark btn-sm me-1">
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
            <div class="col-xl-3 col-lg-6 col-md-6 col-6">
                <div class="stat-card">
                    <div class="stat-icon blue"><i class="fas fa-handshake"></i></div>
                    <div class="stat-number"><?php echo number_format($total_umkm_all); ?></div>
                    <p class="stat-label">Total Brand</p>
                    <div class="stat-change up"><i class="fas fa-arrow-up"></i> Semua Brand</div>
                </div>
            </div>

            <div class="col-xl-3 col-lg-6 col-md-6 col-6">
                <div class="stat-card">
                    <div class="stat-icon green"><i class="fas fa-check-circle"></i></div>
                    <div class="stat-number"><?php echo number_format($total_aktif); ?></div>
                    <p class="stat-label">Aktif</p>
                    <div class="stat-change up"><i class="fas fa-arrow-up"></i> Brand Aktif</div>
                </div>
            </div>

            <div class="col-xl-3 col-lg-6 col-md-6 col-6">
                <div class="stat-card">
                    <div class="stat-icon orange"><i class="fas fa-clock"></i></div>
                    <div class="stat-number"><?php echo number_format($total_pending); ?></div>
                    <p class="stat-label">Pending</p>
                    <div class="stat-change down"><i class="fas fa-arrow-down"></i> Menunggu</div>
                </div>
            </div>

            <div class="col-xl-3 col-lg-6 col-md-6 col-6">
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
        <!-- FILTER SECTION - SAMA DENGAN EVENT.PHP -->
        <!-- ============================================ -->
        <div class="filter-section">
            <form method="GET" action="" id="filterForm">
                <div class="filter-row">
                    <!-- Search -->
                    <input type="text" 
                           name="search" 
                           class="form-control" 
                           placeholder="🔍 Cari nama, deskripsi, atau alamat..."
                           value="<?php echo htmlspecialchars($search); ?>">

                    <!-- Filter Kategori -->
                    <select name="kategori" class="form-select" onchange="this.form.submit()">
                        <option value="">📂 Semua Kategori</option>
                        <?php foreach($kategori_list as $kat): ?>
                            <option value="<?php echo htmlspecialchars($kat); ?>" 
                                <?php echo ($filter_kategori == $kat) ? 'selected' : ''; ?>>
                                <?php echo ucfirst(htmlspecialchars($kat)); ?>
                            </option>
                        <?php endforeach; ?>
                    </select>

                    <!-- Filter Status -->
                    <select name="status" class="form-select" onchange="this.form.submit()">
                        <option value="">📋 Semua Status</option>
                        <option value="aktif" <?php echo $filter_status == 'aktif' ? 'selected' : ''; ?>>🟢 Aktif</option>
                        <option value="pending" <?php echo $filter_status == 'pending' ? 'selected' : ''; ?>>🟡 Pending</option>
                        <option value="nonaktif" <?php echo $filter_status == 'nonaktif' ? 'selected' : ''; ?>>🔴 Nonaktif</option>
                    </select>

                    <!-- Tombol Aksi -->
                    <div class="btn-group-custom">
                        <button type="submit" class="btn btn-filter">
                            <i class="fas fa-search"></i> Cari
                        </button>
                        <a href="umkm_brand.php" class="btn btn-reset" title="Reset Filter">
                            <i class="fas fa-undo"></i>
                        </a>
                        <button type="button" class="btn btn-print" onclick="window.print()" title="Cetak">
                            <i class="fas fa-print"></i>
                        </button>
                    </div>
                </div>

                <div class="filter-info">
                    <div class="result-info">
                        <i class="fas fa-database me-1"></i>
                        Menampilkan data UMKM 
                        <?php if(!empty($search)): ?>
                            dari hasil pencarian "<span class="highlight"><?php echo htmlspecialchars($search); ?></span>"
                        <?php endif; ?>
                        <?php if(!empty($filter_kategori)): ?>
                            dengan kategori <span class="highlight"><?php echo ucfirst(htmlspecialchars($filter_kategori)); ?></span>
                        <?php endif; ?>
                        <?php if(!empty($filter_status)): ?>
                            dengan status <span class="highlight"><?php echo ucfirst($filter_status); ?></span>
                        <?php endif; ?>
                    </div>
                    <div class="result-stats">
                        <span class="stat-item">
                            <span class="dot gold"></span> <?php echo $total_featured_all; ?> Featured
                        </span>
                        <span class="stat-item">
                            <span class="dot gray"></span> <?php echo $total_not_featured_all; ?> Non-Featured
                        </span>
                        <span class="stat-item">
                            <span class="dot green"></span> <?php echo $total_aktif; ?> Aktif
                        </span>
                        <span class="stat-item">
                            <span class="dot orange"></span> <?php echo $total_pending; ?> Pending
                        </span>
                        <span class="stat-item">
                            <span class="dot red"></span> <?php echo $total_nonaktif; ?> Nonaktif
                        </span>
                        <?php if($total_umkm_data > 0): ?>
                        <span class="stat-item">
                            <span class="dot blue"></span> <?php echo $total_umkm_data; ?> Ditemukan
                        </span>
                        <?php endif; ?>
                    </div>
                </div>
            </form>
        </div>

        <!-- ============================================ -->
        <!-- TOGGLE FORM BUTTON -->
        <!-- ============================================ -->
        <div class="d-flex flex-wrap align-items-center justify-content-between mb-3">
            <div class="section-title" style="margin-bottom:0; border-bottom:none; padding-bottom:0;">
                <i class="fas fa-list"></i> Daftar UMKM Brand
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
            <div class="form-card no-print">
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

                    <div class="d-flex flex-wrap gap-2">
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
        <div class="table-wrapper">
            <table class="table-custom">
                <thead>
                    <tr>
                        <th>ID</th>
                        <th>Logo</th>
                        <th>Nama Brand</th>
                        <th>Kategori</th>
                        <th>Kontak</th>
                        <th>Status</th>
                        <th class="text-center">Featured</th>
                        <th class="text-center no-print">Aksi</th>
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
                                <span class="category-badge">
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
                                    <a href="?toggle_featured=<?php echo $umkm['id']; ?><?php 
                                        $params = [];
                                        if (!empty($search)) $params[] = 'search='.urlencode($search);
                                        if (!empty($filter_kategori)) $params[] = 'kategori='.urlencode($filter_kategori);
                                        if (!empty($filter_status)) $params[] = 'status='.urlencode($filter_status);
                                        echo !empty($params) ? '&'.implode('&', $params) : '';
                                    ?>"
                                       class="btn btn-action <?php echo $umkm['is_featured'] ? 'btn-featured-on' : 'btn-featured-off'; ?>"
                                       title="<?php echo $umkm['is_featured'] ? 'Klik untuk hapus dari homepage' : 'Klik untuk tampilkan di homepage'; ?>">
                                        <i class="fas fa-star"></i>
                                        <?php echo $umkm['is_featured'] ? 'Featured' : 'Set Featured'; ?>
                                    </a>
                                <?php else: ?>
                                    <span class="text-muted" style="font-size:0.65rem;">
                                        <i class="fas fa-lock"></i> Need Active
                                    </span>
                                <?php endif; ?>
                            </td>
                            <td class="text-center no-print">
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
                            <td colspan="8">
                                <div class="empty-state">
                                    <span class="empty-icon">🤝</span>
                                    <h4>Tidak Ada UMKM</h4>
                                    <p>
                                        <?php if(!empty($search) || !empty($filter_kategori) || !empty($filter_status)): ?>
                                            Tidak ada UMKM yang sesuai dengan filter yang dipilih.
                                        <?php else: ?>
                                            Klik tombol "Tambah UMKM" untuk membuat UMKM pertama.
                                        <?php endif; ?>
                                    </p>
                                </div>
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
                <i class="fas fa-clock"></i>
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

    // ============================================ //
    // AUTO SUBMIT FILTER
    // ============================================ //
    document.querySelectorAll('.filter-row .form-select').forEach(function(select) {
        select.addEventListener('change', function() {
            document.getElementById('filterForm').submit();
        });
    });

    // ============================================ //
    // KEYBOARD SHORTCUT: Ctrl+F
    // ============================================ //
    document.addEventListener('keydown', function(e) {
        if ((e.ctrlKey || e.metaKey) && e.key === 'f') {
            e.preventDefault();
            const searchInput = document.querySelector('input[name="search"]');
            if (searchInput) {
                searchInput.focus();
                searchInput.select();
            }
        }
    });

    // ============================================ //
    // AUTO SUBMIT ON ENTER
    // ============================================ //
    document.querySelector('input[name="search"]')?.addEventListener('keydown', function(e) {
        if (e.key === 'Enter') {
            e.preventDefault();
            this.closest('form').submit();
        }
    });

    console.log('🤝 UMKM Brand Management VISIT Batam');
    console.log('📋 Total Brand: <?php echo number_format($total_umkm_data); ?>');
    console.log('⭐ Featured: <?php echo number_format($total_featured_data); ?>');
    console.log('🟢 Aktif: <?php echo number_format($total_aktif); ?>');
    console.log('🟡 Pending: <?php echo number_format($total_pending); ?>');
    console.log('🔴 Nonaktif: <?php echo number_format($total_nonaktif); ?>');
    console.log('🔍 Shortcut: Ctrl+F untuk fokus ke pencarian');
    console.log('🖨️ Tekan Ctrl+P atau klik tombol Print');
</script>

</body>
</html>