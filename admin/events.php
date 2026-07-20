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
// HITUNG TOTAL DATA UNTUK SIDEBAR
// ========================================== //
$total_user = mysqli_num_rows(mysqli_query($conn, "SELECT * FROM users"));
$total_news = mysqli_num_rows(mysqli_query($conn, "SELECT * FROM news"));
$total_events = mysqli_num_rows(mysqli_query($conn, "SELECT * FROM events"));
$total_marketplace = mysqli_num_rows(mysqli_query($conn, "SELECT * FROM marketplace_posts"));
$total_pending = mysqli_num_rows(mysqli_query($conn, "SELECT * FROM marketplace_posts WHERE status = 'pending'"));
$total_sellers = mysqli_num_rows(mysqli_query($conn, "SELECT * FROM sellers"));

// Total Chat Messages (unread) - Menggunakan marketplace_messages
$total_unread_messages = mysqli_num_rows(
    mysqli_query($conn, "SELECT * FROM marketplace_messages WHERE is_read = 0 AND receiver_id = " . $_SESSION['id'] . " AND deleted_at IS NULL")
);

// ========================================== //
// BATAS MAKSIMAL EVENT FEATURED
// ========================================== //
define('MAX_FEATURED_EVENTS', 5);

// ========================================== //
// FITUR FILTER & SEARCH
// ========================================== //
$search = isset($_GET['search']) ? trim($_GET['search']) : '';
$filter_featured = isset($_GET['filter']) ? $_GET['filter'] : 'all';
$filter_status = isset($_GET['status']) ? $_GET['status'] : 'all';
$tanggal_dari = isset($_GET['tanggal_dari']) ? $_GET['tanggal_dari'] : '';
$tanggal_sampai = isset($_GET['tanggal_sampai']) ? $_GET['tanggal_sampai'] : '';
$tanggal_spesifik = isset($_GET['tanggal_spesifik']) ? $_GET['tanggal_spesifik'] : '';
$filter_tanggal = isset($_GET['filter_tanggal']) ? $_GET['filter_tanggal'] : '';

// Query dengan filter dan search
$where_clause = "1=1";

if (!empty($search)) {
    $search_term = mysqli_real_escape_string($conn, $search);
    $where_clause .= " AND (nama_event LIKE '%$search_term%' OR deskripsi LIKE '%$search_term%' OR lokasi LIKE '%$search_term%' OR slug LIKE '%$search_term%')";
}

if ($filter_featured == 'featured') {
    $where_clause .= " AND is_featured = 1";
} elseif ($filter_featured == 'not_featured') {
    $where_clause .= " AND is_featured = 0";
}

// Filter status event (upcoming / past / today)
$today = date('Y-m-d');
if ($filter_status == 'upcoming') {
    $where_clause .= " AND DATE(tanggal) > '$today'";
} elseif ($filter_status == 'past') {
    $where_clause .= " AND DATE(tanggal) < '$today'";
} elseif ($filter_status == 'today') {
    $where_clause .= " AND DATE(tanggal) = '$today'";
}

// Filter tanggal
if ($filter_tanggal == 'range' && !empty($tanggal_dari) && !empty($tanggal_sampai)) {
    $tanggal_dari_clean = mysqli_real_escape_string($conn, $tanggal_dari);
    $tanggal_sampai_clean = mysqli_real_escape_string($conn, $tanggal_sampai);
    $where_clause .= " AND DATE(tanggal) BETWEEN '$tanggal_dari_clean' AND '$tanggal_sampai_clean'";
} elseif ($filter_tanggal == 'spesifik' && !empty($tanggal_spesifik)) {
    $tanggal_spesifik_clean = mysqli_real_escape_string($conn, $tanggal_spesifik);
    $where_clause .= " AND DATE(tanggal) = '$tanggal_spesifik_clean'";
}

$events_query = mysqli_query($conn, "SELECT * FROM events WHERE $where_clause ORDER BY tanggal DESC, id DESC");
$total_events_data = mysqli_num_rows($events_query);

// ========================================== //
// PROSES TOGGLE FEATURED
// ========================================== //
if(isset($_GET['toggle_featured'])) {
    $id = (int)$_GET['toggle_featured'];

    $cek = mysqli_query($conn, "SELECT is_featured FROM events WHERE id=$id");
    $data_cek = mysqli_fetch_array($cek);

    if($data_cek) {
        if($data_cek['is_featured'] == 0) {
            // Mau diaktifkan -> cek dulu apakah sudah mencapai batas maksimal
            $hitung = mysqli_query($conn, "SELECT COUNT(*) as total FROM events WHERE is_featured = 1");
            $total_featured_now = mysqli_fetch_array($hitung)['total'];

            if($total_featured_now >= MAX_FEATURED_EVENTS) {
                echo "
                <script>
                alert('Maksimal ".MAX_FEATURED_EVENTS." event featured di homepage. Hapus salah satu featured lain terlebih dahulu.');
                window.location='events.php".(!empty($search) ? '?search='.urlencode($search).'&filter='.$filter_featured : '?filter='.$filter_featured)."';
                </script>
                ";
                exit;
            }

            mysqli_query($conn, "UPDATE events SET is_featured = 1 WHERE id=$id");
        } else {
            // Mau dinonaktifkan
            mysqli_query($conn, "UPDATE events SET is_featured = 0 WHERE id=$id");
        }
    }

    // Redirect dengan mempertahankan filter
    $redirect_url = 'events.php';
    $params = [];
    if (!empty($search)) $params[] = 'search='.urlencode($search);
    if ($filter_featured != 'all') $params[] = 'filter='.$filter_featured;
    if ($filter_status != 'all') $params[] = 'status='.$filter_status;
    if (!empty($tanggal_dari)) $params[] = 'tanggal_dari='.$tanggal_dari;
    if (!empty($tanggal_sampai)) $params[] = 'tanggal_sampai='.$tanggal_sampai;
    if (!empty($tanggal_spesifik)) $params[] = 'tanggal_spesifik='.$tanggal_spesifik;
    if (!empty($filter_tanggal)) $params[] = 'filter_tanggal='.$filter_tanggal;
    
    if (!empty($params)) {
        $redirect_url .= '?' . implode('&', $params);
    }
    
    header("Location: $redirect_url");
    exit;
}

// ========================================== //
// PROSES TAMBAH EVENT
// ========================================== //
if(isset($_POST['simpan'])) {
    $nama_event = mysqli_real_escape_string($conn, $_POST['nama_event']);
    $deskripsi = mysqli_real_escape_string($conn, $_POST['deskripsi']);
    $lokasi = mysqli_real_escape_string($conn, $_POST['lokasi']);
    $tanggal = mysqli_real_escape_string($conn, $_POST['tanggal']);
    $harga = (int)$_POST['harga'];
    
    // Buat slug dari nama event
    $slug = createSlug($nama_event);
    
    // Cek apakah slug sudah ada
    $check_slug = mysqli_num_rows(
        mysqli_query($conn, "SELECT * FROM events WHERE slug='$slug'")
    );
    
    if($check_slug > 0) {
        $slug = $slug . "-" . time();
    }
    
    // Proses upload gambar
    $gambar = $_FILES['gambar']['name'];
    $tmp = $_FILES['gambar']['tmp_name'];
    $folder = "../uploads/events/";
    
    // Pastikan folder ada
    if(!is_dir($folder)) {
        mkdir($folder, 0777, true);
    }
    
    // Generate nama file unik
    $nama_file = time() . "_" . $gambar;
    $target_file = $folder . $nama_file;
    
    // Upload gambar
    if(move_uploaded_file($tmp, $target_file)) {
        $gambar_db = $nama_file;
    } else {
        $gambar_db = "default.jpg";
    }
    
    // Insert ke database
    mysqli_query($conn, "
        INSERT INTO events (nama_event, slug, deskripsi, lokasi, tanggal, harga, gambar, created_at) 
        VALUES ('$nama_event', '$slug', '$deskripsi', '$lokasi', '$tanggal', '$harga', '$gambar_db', NOW())
    ");
    
    echo "
    <script>
    alert('Event berhasil ditambahkan!');
    window.location='events.php';
    </script>
    ";
}

// ========================================== //
// PROSES HAPUS EVENT
// ========================================== //
if(isset($_GET['hapus'])) {
    $id = (int)$_GET['hapus'];
    
    // Ambil nama gambar untuk dihapus
    $get_image = mysqli_query($conn, "SELECT gambar FROM events WHERE id=$id");
    $data_image = mysqli_fetch_array($get_image);
    
    // Hapus file gambar
    if($data_image['gambar'] != 'default.jpg') {
        $file_path = "../uploads/events/" . $data_image['gambar'];
        if(file_exists($file_path)) {
            unlink($file_path);
        }
    }
    
    // Hapus data dari database
    mysqli_query($conn, "DELETE FROM events WHERE id=$id");
    
    echo "
    <script>
    alert('Event berhasil dihapus!');
    window.location='events.php';
    </script>
    ";
}

// Hitung total featured saat ini (untuk ditampilkan di badge)
$hitung_featured = mysqli_query($conn, "SELECT COUNT(*) as total FROM events WHERE is_featured = 1");
$total_featured_data = mysqli_fetch_array($hitung_featured)['total'];

// Hitung event berdasarkan status untuk statistik
$total_upcoming = mysqli_num_rows(mysqli_query($conn, "SELECT * FROM events WHERE tanggal >= CURDATE()"));
$total_past = mysqli_num_rows(mysqli_query($conn, "SELECT * FROM events WHERE tanggal < CURDATE()"));
$total_this_month = mysqli_num_rows(mysqli_query($conn, "SELECT * FROM events WHERE MONTH(tanggal) = MONTH(CURDATE()) AND YEAR(tanggal) = YEAR(CURDATE())"));
$total_today = mysqli_num_rows(mysqli_query($conn, "SELECT * FROM events WHERE DATE(tanggal) = CURDATE()"));
$total_all_events = mysqli_num_rows(mysqli_query($conn, "SELECT * FROM events"));
$total_featured_all = mysqli_num_rows(mysqli_query($conn, "SELECT * FROM events WHERE is_featured = 1"));
$total_not_featured_all = mysqli_num_rows(mysqli_query($conn, "SELECT * FROM events WHERE is_featured = 0"));
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Event Management - Admin VISIT Batam</title>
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
        /* SIDEBAR STYLES */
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
        .stat-card .stat-icon.red { background: #fef2f2; color: #dc2626; }
        .stat-card .stat-icon.purple { background: #f0ebff; color: #7c3aed; }
        .stat-card .stat-icon.orange { background: #fffbeb; color: #f7971e; }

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
        /* FILTER SECTION */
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

        .filter-section .filter-row .form-control.date-input {
            min-width: 130px;
            max-width: 150px;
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

        .filter-section .filter-row .btn-clear-date {
            background: #ef4444;
            color: #fff;
            font-size: 0.6rem;
            padding: 0.15rem 0.5rem;
            height: 28px;
            align-self: center;
        }

        .filter-section .filter-row .btn-clear-date:hover {
            background: #dc2626;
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
        .filter-section .filter-info .result-stats .stat-item .dot.red { background: #ef4444; }
        .filter-section .filter-info .result-stats .stat-item .dot.blue { background: #3b82f6; }
        .filter-section .filter-info .result-stats .stat-item .dot.gray { background: #9ca3af; }
        .filter-section .filter-info .result-stats .stat-item .dot.purple { background: #7c3aed; }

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
            min-height: 150px;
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

        .btn-toggle-form.collapsed {
            background: #6b7280;
        }

        .btn-toggle-form.collapsed:hover {
            background: #4b5563;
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

        .table-custom .event-image {
            width: 80px;
            height: 60px;
            object-fit: cover;
            border-radius: 8px;
            border: 1px solid #e8e8e8;
        }

        .table-custom .event-title {
            font-weight: 600;
            color: var(--text-primary);
            display: -webkit-box;
            -webkit-line-clamp: 2;
            -webkit-box-orient: vertical;
            overflow: hidden;
        }

        .table-custom .event-content {
            color: #666;
            font-size: 0.8rem;
            display: -webkit-box;
            -webkit-line-clamp: 2;
            -webkit-box-orient: vertical;
            overflow: hidden;
            max-width: 250px;
        }

        .table-custom .event-slug {
            font-size: 0.7rem;
            color: #6b7280;
            background: #f3f4f6;
            padding: 0.15rem 0.6rem;
            border-radius: 4px;
            display: inline-block;
        }

        .table-custom .event-status {
            padding: 0.2rem 0.6rem;
            border-radius: 12px;
            font-size: 0.6rem;
            font-weight: 600;
            display: inline-block;
            margin-top: 0.2rem;
        }

        .table-custom .event-status.upcoming {
            background: #d1fae5;
            color: #065f46;
        }

        .table-custom .event-status.past {
            background: #fee2e2;
            color: #991b1b;
        }

        .table-custom .event-status.today {
            background: #fef3c7;
            color: #92400e;
        }

        .table-custom .event-price {
            font-weight: 600;
        }

        .table-custom .event-price.free {
            color: #16a34a;
        }

        .table-custom .event-price.paid {
            color: #f7971e;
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

        .btn-action.btn-danger {
            background: #fee2e2;
            color: #991b1b;
        }

        .btn-action.btn-danger:hover {
            background: #fecaca;
            color: #7f1d1d;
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
        /* PRINT */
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

            .table-custom .event-image {
                width: 50px !important;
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

            .form-card {
                display: none !important;
            }

            .featured-info {
                display: none !important;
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
            .filter-section .filter-row .form-control.date-input { max-width: 100%; min-width: 100%; }
            .filter-section .filter-row .form-select { min-width: 100%; flex: 1; }
            .filter-section .filter-row .btn-group-custom { justify-content: stretch; }
            .filter-section .filter-row .btn-group-custom .btn { flex: 1; }
            .filter-section .filter-row .btn-clear-date { 
                width: 100%; 
                justify-content: center;
                height: 34px;
            }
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
            
            .table-custom .event-image {
                width: 60px;
                height: 45px;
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

            .table-custom .event-image {
                width: 45px;
                height: 35px;
            }

            .table-custom .event-content {
                max-width: 120px;
                font-size: 0.7rem;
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
                <span class="badge bg-warning"><?php echo number_format($total_pending); ?></span>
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
            <a href="events.php" class="nav-link active">
                <i class="fas fa-calendar-alt"></i> 
                <span class="nav-text">Events</span>
                <span class="badge bg-info"><?php echo number_format($total_events); ?></span>
            </a>
        </li>
        <li class="nav-item">
            <a href="guide.php" class="nav-link">
                <i class="fas fa-map-marked-alt"></i> 
                <span class="nav-text">Guide & Wisata</span>
                <span class="badge bg-info">0</span>
            </a>
        </li>
        <li class="nav-item">
            <a href="banner.php" class="nav-link">
                <i class="fas fa-image"></i> 
                <span class="nav-text">Banner</span>
                <span class="badge bg-info">0</span>
            </a>
        </li>

        <li class="menu-label">Business</li>
        <li class="nav-item">
            <a href="business.php" class="nav-link">
                <i class="fas fa-building"></i> 
                <span class="nav-text">Business Directory</span>
                <span class="badge bg-info">0</span>
            </a>
        </li>

        <li class="menu-label">Marketplace</li>
        <li class="nav-item">
            <a href="marketplace.php" class="nav-link">
                <i class="fas fa-store"></i> 
                <span class="nav-text">Marketplace</span>
                <span class="badge bg-warning"><?php echo number_format($total_pending); ?></span>
            </a>
        </li>

        <li class="menu-label">UMKM</li>
        <li class="nav-item">
            <a href="umkm_brand.php" class="nav-link">
                <i class="fas fa-handshake"></i> 
                <span class="nav-text">Brands</span>
                <span class="badge bg-info">0</span>
            </a>
        </li>
        <li class="nav-item">
            <a href="umkm_product.php" class="nav-link">
                <i class="fas fa-boxes"></i> 
                <span class="nav-text">Products</span>
                <span class="badge bg-info">0</span>
            </a>
        </li>

        <li class="menu-label">Bazaar</li>
        <li class="nav-item">
            <a href="bazaar.php" class="nav-link">
                <i class="fas fa-store-alt"></i> 
                <span class="nav-text">Bazaars</span>
                <span class="badge bg-info">0</span>
            </a>
        </li>
        <li class="nav-item">
            <a href="bazaar_registrations.php" class="nav-link">
                <i class="fas fa-user-plus"></i> 
                <span class="nav-text">Registrations</span>
                <span class="badge bg-info">0</span>
            </a>
        </li>

        <li class="menu-label">Communication</li>
        <li class="nav-item">
            <a href="chat_admin.php" class="nav-link">
                <i class="fas fa-comment-dots"></i> 
                <span class="nav-text">Chat Admin</span>
                <span class="badge bg-danger"><?php echo number_format($total_unread_messages); ?></span>
            </a>
        </li>

        <li class="menu-label">Investment</li>
        <li class="nav-item">
            <a href="investment.php" class="nav-link">
                <i class="fas fa-chart-line"></i> 
                <span class="nav-text">Requests</span>
                <span class="badge bg-info">0</span>
            </a>
        </li>

        <li class="menu-label">Subscription</li>
        <li class="nav-item">
            <a href="subscriptions.php" class="nav-link">
                <i class="fas fa-crown"></i> 
                <span class="nav-text">Subscriptions</span>
                <span class="badge bg-info">0</span>
            </a>
        </li>

        <li class="menu-label">Payments</li>
        <li class="nav-item">
            <a href="payments.php" class="nav-link">
                <i class="fas fa-credit-card"></i> 
                <span class="nav-text">Payments</span>
                <span class="badge bg-info">0</span>
            </a>
        </li>

        <li class="menu-label">Services</li>
        <li class="nav-item">
            <a href="lost_found.php" class="nav-link">
                <i class="fas fa-search"></i> 
                <span class="nav-text">Lost & Found</span>
                <span class="badge bg-info">0</span>
            </a>
        </li>
        <li class="nav-item">
            <a href="reviews.php" class="nav-link">
                <i class="fas fa-star"></i> 
                <span class="nav-text">Reviews</span>
                <span class="badge bg-info">0</span>
            </a>
        </li>

        <li class="menu-label">Reports</li>
        <li class="nav-item">
            <a href="reports.php" class="nav-link">
                <i class="fas fa-flag"></i> 
                <span class="nav-text">Reports</span>
                <span class="badge bg-info">0</span>
            </a>
        </li>

        <li class="menu-label">System</li>
        <li class="nav-item">
            <a href="activity_logs.php" class="nav-link">
                <i class="fas fa-history"></i> 
                <span class="nav-text">Activity Logs</span>
                <span class="badge bg-info">0</span>
            </a>
        </li>
        <li class="nav-item">
            <a href="notifications.php" class="nav-link">
                <i class="fas fa-bell"></i> 
                <span class="nav-text">Notifications</span>
                <span class="badge bg-danger">0</span>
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
                        <i class="fas fa-calendar-alt"></i> 
                        Event Management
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
                    <div class="stat-icon blue"><i class="fas fa-calendar-alt"></i></div>
                    <div class="stat-number"><?php echo number_format($total_all_events); ?></div>
                    <p class="stat-label">Total Events</p>
                    <div class="stat-change up"><i class="fas fa-arrow-up"></i> Semua Event</div>
                </div>
            </div>

            <div class="col-xl-3 col-lg-6 col-md-6 col-6">
                <div class="stat-card">
                    <div class="stat-icon green"><i class="fas fa-calendar-plus"></i></div>
                    <div class="stat-number"><?php echo number_format($total_upcoming); ?></div>
                    <p class="stat-label">Upcoming</p>
                    <div class="stat-change up"><i class="fas fa-arrow-up"></i> Akan Datang</div>
                </div>
            </div>

            <div class="col-xl-3 col-lg-6 col-md-6 col-6">
                <div class="stat-card">
                    <div class="stat-icon purple"><i class="fas fa-calendar-week"></i></div>
                    <div class="stat-number"><?php echo number_format($total_this_month); ?></div>
                    <p class="stat-label">Event Bulan Ini</p>
                    <div class="stat-change up"><i class="fas fa-arrow-up"></i> <?php echo date('F Y'); ?></div>
                </div>
            </div>

            <div class="col-xl-3 col-lg-6 col-md-6 col-6">
                <div class="stat-card">
                    <div class="stat-icon orange"><i class="fas fa-star"></i></div>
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
                Event "Featured" akan tampil di carousel halaman utama (index.php). 
                Maksimal <?php echo MAX_FEATURED_EVENTS; ?> event bisa ditampilkan sekaligus.
            </span>
            <span class="featured-count-badge">
                <?php echo $total_featured_data; ?> / <?php echo MAX_FEATURED_EVENTS; ?>
            </span>
        </div>

        <!-- ============================================ -->
        <!-- FILTER SECTION -->
        <!-- ============================================ -->
        <div class="filter-section">
            <form method="GET" action="" id="filterForm">
                <div class="filter-row">
                    <!-- Search -->
                    <input type="text" 
                           name="search" 
                           class="form-control" 
                           placeholder="🔍 Cari nama, lokasi, atau deskripsi..."
                           value="<?php echo htmlspecialchars($search); ?>">

                    <!-- Filter Featured -->
                    <select name="filter" class="form-select" onchange="this.form.submit()">
                        <option value="all" <?php echo $filter_featured == 'all' ? 'selected' : ''; ?>>📰 Semua Event</option>
                        <option value="featured" <?php echo $filter_featured == 'featured' ? 'selected' : ''; ?>>⭐ Featured</option>
                        <option value="not_featured" <?php echo $filter_featured == 'not_featured' ? 'selected' : ''; ?>>📄 Non-Featured</option>
                    </select>

                    <!-- Filter Status -->
                    <select name="status" class="form-select" onchange="this.form.submit()">
                        <option value="all" <?php echo $filter_status == 'all' ? 'selected' : ''; ?>>📅 Semua Status</option>
                        <option value="upcoming" <?php echo $filter_status == 'upcoming' ? 'selected' : ''; ?>>🟢 Akan Datang</option>
                        <option value="today" <?php echo $filter_status == 'today' ? 'selected' : ''; ?>>🟡 Hari Ini</option>
                        <option value="past" <?php echo $filter_status == 'past' ? 'selected' : ''; ?>>🔴 Telah Berlalu</option>
                    </select>

                    <!-- Filter Tanggal -->
                    <select name="filter_tanggal" class="form-select" onchange="toggleDateFilter(this.value)">
                        <option value="" <?php echo $filter_tanggal == '' ? 'selected' : ''; ?>>📅 Semua Tanggal</option>
                        <option value="range" <?php echo $filter_tanggal == 'range' ? 'selected' : ''; ?>>📅 Rentang Tanggal</option>
                        <option value="spesifik" <?php echo $filter_tanggal == 'spesifik' ? 'selected' : ''; ?>>📅 Tanggal Spesifik</option>
                    </select>

                    <!-- Input Tanggal Dari -->
                    <input type="date" 
                           name="tanggal_dari" 
                           id="tanggal_dari"
                           class="form-control date-input <?php echo $filter_tanggal != 'range' ? 'd-none' : ''; ?>"
                           value="<?php echo htmlspecialchars($tanggal_dari); ?>"
                           placeholder="Dari">

                    <!-- Input Tanggal Sampai -->
                    <input type="date" 
                           name="tanggal_sampai" 
                           id="tanggal_sampai"
                           class="form-control date-input <?php echo $filter_tanggal != 'range' ? 'd-none' : ''; ?>"
                           value="<?php echo htmlspecialchars($tanggal_sampai); ?>"
                           placeholder="Sampai">

                    <!-- Input Tanggal Spesifik -->
                    <input type="date" 
                           name="tanggal_spesifik" 
                           id="tanggal_spesifik"
                           class="form-control date-input <?php echo $filter_tanggal != 'spesifik' ? 'd-none' : ''; ?>"
                           value="<?php echo htmlspecialchars($tanggal_spesifik); ?>"
                           placeholder="Pilih Tanggal">

                    <!-- Tombol Hapus Filter Tanggal -->
                    <?php if(!empty($tanggal_dari) || !empty($tanggal_sampai) || !empty($tanggal_spesifik)): ?>
                    <a href="?<?php 
                        $clear_params = [];
                        if (!empty($search)) $clear_params[] = 'search='.urlencode($search);
                        if ($filter_featured != 'all') $clear_params[] = 'filter='.$filter_featured;
                        if ($filter_status != 'all') $clear_params[] = 'status='.$filter_status;
                        echo implode('&', $clear_params);
                    ?>" class="btn btn-clear-date no-print" title="Hapus filter tanggal">
                        <i class="fas fa-times"></i> Hapus Tanggal
                    </a>
                    <?php endif; ?>

                    <!-- Tombol Aksi -->
                    <div class="btn-group-custom">
                        <button type="submit" class="btn btn-filter">
                            <i class="fas fa-search"></i> Cari
                        </button>
                        <a href="events.php" class="btn btn-reset" title="Reset Filter">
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
                        Menampilkan data event 
                        <?php if(!empty($search)): ?>
                            dari hasil pencarian "<span class="highlight"><?php echo htmlspecialchars($search); ?></span>"
                        <?php endif; ?>
                        <?php if($filter_featured == 'featured'): ?>
                            dengan status <span class="highlight">⭐ Featured</span>
                        <?php elseif($filter_featured == 'not_featured'): ?>
                            dengan status <span class="highlight">📄 Non-Featured</span>
                        <?php endif; ?>
                        <?php if($filter_status == 'upcoming'): ?>
                            dengan status <span class="highlight">🟢 Akan Datang</span>
                        <?php elseif($filter_status == 'today'): ?>
                            dengan status <span class="highlight">🟡 Hari Ini</span>
                        <?php elseif($filter_status == 'past'): ?>
                            dengan status <span class="highlight">🔴 Telah Berlalu</span>
                        <?php endif; ?>
                        <?php if($filter_tanggal == 'range' && !empty($tanggal_dari) && !empty($tanggal_sampai)): ?>
                            dengan rentang tanggal <span class="highlight"><?php echo date('d M Y', strtotime($tanggal_dari)); ?></span> - <span class="highlight"><?php echo date('d M Y', strtotime($tanggal_sampai)); ?></span>
                        <?php elseif($filter_tanggal == 'spesifik' && !empty($tanggal_spesifik)): ?>
                            dengan tanggal <span class="highlight"><?php echo date('d M Y', strtotime($tanggal_spesifik)); ?></span>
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
                            <span class="dot green"></span> <?php echo $total_upcoming; ?> Upcoming
                        </span>
                        <span class="stat-item">
                            <span class="dot red"></span> <?php echo $total_past; ?> Past
                        </span>
                        <?php if($total_events_data > 0): ?>
                        <span class="stat-item">
                            <span class="dot blue"></span> <?php echo $total_events_data; ?> Ditemukan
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
                <i class="fas fa-list"></i> Daftar Event
                <span class="badge bg-light text-dark ms-2"><?php echo $total_events_data; ?> event</span>
            </div>
            <div class="mt-2 mt-sm-0">
                <button class="btn-toggle-form" id="toggleFormBtn" onclick="toggleForm()">
                    <i class="fas fa-plus-circle"></i> <span id="toggleFormText">Tambah Event</span>
                </button>
            </div>
        </div>

        <!-- ============================================ -->
        <!-- FORM TAMBAH EVENT (Collapsible) -->
        <!-- ============================================ -->
        <div id="formContainer" style="display: none;">
            <div class="form-card">
                <h5 class="mb-3">
                    <i class="fas fa-plus-circle text-warning"></i> 
                    Form Tambah Event Baru
                </h5>
                <form method="POST" enctype="multipart/form-data">

                    <div class="form-group">
                        <label>
                            <i class="fas fa-heading me-1"></i> Nama Event 
                            <span class="required">*</span>
                        </label>
                        <input 
                            type="text" 
                            name="nama_event" 
                            id="nama_event"
                            class="form-control" 
                            placeholder="Masukkan nama event" 
                            required
                            onkeyup="generateSlug()">
                    </div>

                    <div class="form-group">
                        <label>
                            <i class="fas fa-link me-1"></i> Slug (URL Friendly)
                        </label>
                        <div id="slugPreview" class="slug-preview">
                            <span class="slug-domain"><?php echo $_SERVER['HTTP_HOST']; ?>/event/</span>
                            <span id="slugText">nama-event</span>
                        </div>
                        <small class="help-text">
                            <i class="fas fa-info-circle"></i> 
                            Slug akan dibuat otomatis dari nama event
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
                            rows="6" 
                            class="form-control" 
                            placeholder="Tulis deskripsi event di sini..."
                            required></textarea>
                    </div>

                    <div class="form-group">
                        <label>
                            <i class="fas fa-map-marker-alt me-1"></i> Lokasi 
                            <span class="required">*</span>
                        </label>
                        <input 
                            type="text" 
                            name="lokasi" 
                            class="form-control" 
                            placeholder="Masukkan lokasi event" 
                            required>
                    </div>

                    <div class="row">
                        <div class="col-md-6">
                            <div class="form-group">
                                <label>
                                    <i class="fas fa-calendar-day me-1"></i> Tanggal & Waktu 
                                    <span class="required">*</span>
                                </label>
                                <input 
                                    type="datetime-local" 
                                    name="tanggal" 
                                    class="form-control" 
                                    required>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="form-group">
                                <label>
                                    <i class="fas fa-ticket-alt me-1"></i> Harga (Rp)
                                </label>
                                <input 
                                    type="number" 
                                    name="harga" 
                                    class="form-control" 
                                    placeholder="0 untuk gratis"
                                    value="0"
                                    min="0">
                                <small class="help-text">
                                    <i class="fas fa-info-circle"></i> 
                                    Isi 0 jika event gratis
                                </small>
                            </div>
                        </div>
                    </div>

                    <div class="form-group">
                        <label>
                            <i class="fas fa-image me-1"></i> Gambar Poster 
                            <span class="required">*</span>
                        </label>
                        <input 
                            type="file" 
                            name="gambar" 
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
                            <i class="fas fa-save"></i> Simpan Event
                        </button>
                        <button type="button" class="btn btn-secondary" onclick="toggleForm()">
                            <i class="fas fa-times"></i> Batal
                        </button>
                    </div>

                </form>
            </div>
        </div>

        <!-- ============================================ -->
        <!-- EVENT TABLE -->
        <!-- ============================================ -->
        <div class="table-wrapper">
            <table class="table-custom">
                <thead>
                    <tr>
                        <th>ID</th>
                        <th>Poster</th>
                        <th>Nama Event</th>
                        <th>Slug</th>
                        <th>Deskripsi</th>
                        <th>Tanggal</th>
                        <th>Lokasi</th>
                        <th>Harga</th>
                        <th class="text-center">Featured</th>
                        <th class="text-center no-print">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if($total_events_data > 0): ?>
                        <?php while($event = mysqli_fetch_array($events_query)): 
                            $tanggal_event = strtotime($event['tanggal']);
                            $tanggal_sekarang = strtotime(date('Y-m-d'));
                            $selisih = $tanggal_event - $tanggal_sekarang;
                            $hari = floor($selisih / (60 * 60 * 24));
                            
                            if($hari < 0) {
                                $status = 'past';
                                $status_label = 'Telah Berlalu';
                            } elseif($hari == 0) {
                                $status = 'today';
                                $status_label = 'Hari Ini!';
                            } else {
                                $status = 'upcoming';
                                $status_label = 'Akan Datang';
                            }
                            
                            $harga = (int)$event['harga'];
                            $price_class = $harga == 0 ? 'free' : 'paid';
                            $price_label = $harga == 0 ? 'Gratis' : 'Rp ' . number_format($harga, 0, ',', '.');
                        ?>
                        <tr class="<?php echo $event['is_featured'] ? 'is-featured-row' : ''; ?>">
                            <td>
                                <span class="fw-bold">#<?php echo $event['id']; ?></span>
                            </td>
                            <td>
                                <?php if(!empty($event['gambar']) && $event['gambar'] != 'default.jpg'): ?>
                                    <img src="../uploads/events/<?php echo $event['gambar']; ?>" 
                                         alt="<?php echo htmlspecialchars($event['nama_event']); ?>"
                                         class="event-image"
                                         onerror="this.src='data:image/svg+xml,%3Csvg xmlns=\'http://www.w3.org/2000/svg\' width=\'80\' height=\'60\'%3E%3Crect width=\'80\' height=\'60\' fill=\'%23f3f4f6\'/%3E%3Ctext x=\'40\' y=\'35\' text-anchor=\'middle\' fill=\'%239ca3af\' font-size=\'10\' font-family=\'sans-serif\'%3ENo Image%3C/text%3E%3C/svg%3E'">
                                <?php else: ?>
                                    <div class="event-image" style="background:#f3f4f6; display:flex; align-items:center; justify-content:center; color:#9ca3af; border-radius:8px;">
                                        <i class="fas fa-image fa-2x"></i>
                                    </div>
                                <?php endif; ?>
                            </td>
                            <td>
                                <div class="event-title"><?php echo htmlspecialchars($event['nama_event']); ?></div>
                                <span class="event-status <?php echo $status; ?>">
                                    <?php echo $status_label; ?>
                                </span>
                            </td>
                            <td>
                                <span class="event-slug"><?php echo htmlspecialchars($event['slug']); ?></span>
                            </td>
                            <td>
                                <div class="event-content">
                                    <?php 
                                    $deskripsi_clean = strip_tags($event['deskripsi']);
                                    echo htmlspecialchars(substr($deskripsi_clean, 0, 100)) . (strlen($deskripsi_clean) > 100 ? '...' : '');
                                    ?>
                                </div>
                            </td>
                            <td>
                                <small>
                                    <i class="far fa-calendar-alt"></i>
                                    <?php echo date('d/m/Y H:i', strtotime($event['tanggal'])); ?>
                                </small>
                            </td>
                            <td>
                                <i class="fas fa-map-marker-alt text-muted"></i>
                                <?php echo htmlspecialchars($event['lokasi']); ?>
                            </td>
                            <td>
                                <span class="event-price <?php echo $price_class; ?>">
                                    <?php echo $price_label; ?>
                                </span>
                            </td>
                            <td class="text-center">
                                <a href="?toggle_featured=<?php echo $event['id']; ?><?php 
                                    $params = [];
                                    if (!empty($search)) $params[] = 'search='.urlencode($search);
                                    if ($filter_featured != 'all') $params[] = 'filter='.$filter_featured;
                                    if ($filter_status != 'all') $params[] = 'status='.$filter_status;
                                    if (!empty($tanggal_dari)) $params[] = 'tanggal_dari='.$tanggal_dari;
                                    if (!empty($tanggal_sampai)) $params[] = 'tanggal_sampai='.$tanggal_sampai;
                                    if (!empty($tanggal_spesifik)) $params[] = 'tanggal_spesifik='.$tanggal_spesifik;
                                    if (!empty($filter_tanggal)) $params[] = 'filter_tanggal='.$filter_tanggal;
                                    echo !empty($params) ? '&'.implode('&', $params) : '';
                                ?>"
                                   class="btn btn-action <?php echo $event['is_featured'] ? 'btn-featured-on' : 'btn-featured-off'; ?>"
                                   title="<?php echo $event['is_featured'] ? 'Klik untuk hapus dari homepage' : 'Klik untuk tampilkan di homepage'; ?>">
                                    <i class="fas fa-star"></i>
                                    <?php echo $event['is_featured'] ? 'Featured' : 'Set Featured'; ?>
                                </a>
                            </td>
                            <td class="text-center no-print">
                                <a href="event_edit.php?id=<?php echo $event['id']; ?>" 
                                   class="btn btn-action btn-info">
                                    <i class="fas fa-edit"></i> Edit
                                </a>
                                <a href="?hapus=<?php echo $event['id']; ?>" 
                                   class="btn btn-action btn-danger"
                                   onclick="return confirm('Apakah Anda yakin ingin menghapus event ini?')">
                                    <i class="fas fa-trash"></i> Hapus
                                </a>
                            </td>
                        </tr>
                        <?php endwhile; ?>
                    <?php else: ?>
                        <tr>
                            <td colspan="10">
                                <div class="empty-state">
                                    <span class="empty-icon">📭</span>
                                    <h4>Tidak Ada Event</h4>
                                    <p>
                                        <?php if(!empty($search) || $filter_featured != 'all' || $filter_status != 'all' || !empty($tanggal_dari) || !empty($tanggal_sampai) || !empty($tanggal_spesifik)): ?>
                                            Tidak ada event yang sesuai dengan filter yang dipilih.
                                        <?php else: ?>
                                            Klik tombol "Tambah Event" untuk membuat event pertama.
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
                <i class="fas fa-code"></i> Event Management VISIT Batam 
                &copy; <?php echo date('Y'); ?> 
                <span class="mx-2">|</span> 
                <i class="fas fa-calendar-alt"></i> Total Event: <?php echo number_format($total_events_data); ?>
                <span class="mx-2">|</span>
                <i class="fas fa-calendar-check"></i> Upcoming: <?php echo number_format($total_upcoming); ?>
                <span class="mx-2">|</span>
                <i class="fas fa-calendar-times"></i> Past: <?php echo number_format($total_past); ?>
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
            // Scroll ke form
            formContainer.scrollIntoView({ behavior: 'smooth', block: 'start' });
        } else {
            formContainer.style.display = 'none';
            toggleText.innerHTML = 'Tambah Event';
            toggleBtn.innerHTML = '<i class="fas fa-plus-circle"></i> <span id="toggleFormText">Tambah Event</span>';
        }
    }

    // ============================================ //
    // GENERATE SLUG
    // ============================================ //
    function generateSlug() {
        var nama_event = document.getElementById('nama_event').value;
        var slug = nama_event.toLowerCase()
            .replace(/[^a-z0-9\s-]/g, '')
            .replace(/\s+/g, '-')
            .replace(/-+/g, '-');
        
        document.getElementById('slugText').textContent = slug || 'nama-event';
        document.getElementById('slugInput').value = slug;
    }

    // Generate slug saat halaman dimuat
    document.addEventListener('DOMContentLoaded', function() {
        generateSlug();
    });

    // ============================================ //
    // TOGGLE DATE FILTER
    // ============================================ //
    function toggleDateFilter(value) {
        var tanggalDari = document.getElementById('tanggal_dari');
        var tanggalSampai = document.getElementById('tanggal_sampai');
        var tanggalSpesifik = document.getElementById('tanggal_spesifik');
        
        if (value === 'range') {
            tanggalDari.classList.remove('d-none');
            tanggalSampai.classList.remove('d-none');
            tanggalSpesifik.classList.add('d-none');
            tanggalDari.required = true;
            tanggalSampai.required = true;
            tanggalSpesifik.required = false;
        } else if (value === 'spesifik') {
            tanggalDari.classList.add('d-none');
            tanggalSampai.classList.add('d-none');
            tanggalSpesifik.classList.remove('d-none');
            tanggalDari.required = false;
            tanggalSampai.required = false;
            tanggalSpesifik.required = true;
        } else {
            tanggalDari.classList.add('d-none');
            tanggalSampai.classList.add('d-none');
            tanggalSpesifik.classList.add('d-none');
            tanggalDari.required = false;
            tanggalSampai.required = false;
            tanggalSpesifik.required = false;
        }
    }

    // Inisialisasi saat halaman dimuat
    document.addEventListener('DOMContentLoaded', function() {
        var filterTanggal = document.querySelector('select[name="filter_tanggal"]');
        if (filterTanggal) {
            toggleDateFilter(filterTanggal.value);
        }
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

    console.log('📅 Event Management VISIT Batam');
    console.log('📋 Total Event: <?php echo number_format($total_events_data); ?>');
    console.log('🟢 Upcoming: <?php echo number_format($total_upcoming); ?>');
    console.log('🔴 Past: <?php echo number_format($total_past); ?>');
    console.log('⭐ Featured: <?php echo number_format($total_featured_data); ?>');
    console.log('🔍 Shortcut: Ctrl+F untuk fokus ke pencarian');
    console.log('🖨️ Tekan Ctrl+P atau klik tombol Print');
</script>

</body>
</html>