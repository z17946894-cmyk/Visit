<?php
session_start();
include "../config/koneksi.php";

// Cek login
if (!isset($_SESSION['id'])) {
    header("Location: ../loginn.php");
    exit;
}

// Cek role admin
if($_SESSION['role'] != 'admin') {
    header("Location: ../index.php");
    exit;
}

// ========================================== //
// FUNGSI UNTUK MENGAMBIL JUMLAH DATA
// ========================================== //
function getCount($conn, $query) {
    $result = mysqli_query($conn, $query);
    if (!$result) {
        return 0;
    }
    return mysqli_num_rows($result);
}

// ========================================== //
// STATISTIK DARI DATABASE
// ========================================== //

// Total Users
$total_users = getCount($conn, "SELECT * FROM users");

// Total Users by Role
$total_admin = getCount($conn, "SELECT * FROM users WHERE role = 'admin'");
$total_user = getCount($conn, "SELECT * FROM users WHERE role = 'user'");

// ========================================== //
// MARKETPLACE POSTS - SEMUA STATUS TERBACA
// ========================================== //

// TOTAL SEMUA MARKETPLACE POSTS (apapun statusnya)
$total_marketplace_all = getCount($conn, "SELECT * FROM marketplace_posts");

// Marketplace Posts berdasarkan status
$total_marketplace_approved = getCount($conn, "SELECT * FROM marketplace_posts WHERE status = 'approved'");
$total_marketplace_pending = getCount($conn, "SELECT * FROM marketplace_posts WHERE status = 'pending'");
$total_marketplace_rejected = getCount($conn, "SELECT * FROM marketplace_posts WHERE status = 'rejected'");
$total_marketplace_draft = getCount($conn, "SELECT * FROM marketplace_posts WHERE status = 'draft'");
$total_marketplace_archived = getCount($conn, "SELECT * FROM marketplace_posts WHERE status = 'archived'");

// Marketplace Posts berdasarkan fitur
$total_marketplace_premium = getCount($conn, "SELECT * FROM marketplace_posts WHERE is_premium = 1");
$total_marketplace_paid = getCount($conn, "SELECT * FROM marketplace_posts WHERE is_paid = 1");

// ========================================== //
// STATISTIK LOST & FOUND - SEMUA STATUS
// ========================================== //

// TOTAL SEMUA LOST & FOUND (apapun statusnya)
$total_lostfound_all = getCount($conn, "SELECT * FROM lost_found");

// Lost & Found berdasarkan status
$total_lostfound_approved = getCount($conn, "SELECT * FROM lost_found WHERE status = 'approved'");
$total_lostfound_pending = getCount($conn, "SELECT * FROM lost_found WHERE status = 'pending'");
$total_lostfound_rejected = getCount($conn, "SELECT * FROM lost_found WHERE status = 'rejected'");
$total_lostfound_completed = getCount($conn, "SELECT * FROM lost_found WHERE status = 'completed'");

// Lost & Found - Hilang (SEMUA STATUS)
$total_hilang = getCount($conn, "SELECT * FROM lost_found WHERE jenis = 'Hilang'");

// Lost & Found - Ditemukan (SEMUA STATUS)
$total_ditemukan = getCount($conn, "SELECT * FROM lost_found WHERE jenis = 'Ditemukan'");

// Lost & Found - Hilang berdasarkan status (untuk detail)
$total_hilang_approved = getCount($conn, "SELECT * FROM lost_found WHERE jenis = 'Hilang' AND status = 'approved'");
$total_hilang_pending = getCount($conn, "SELECT * FROM lost_found WHERE jenis = 'Hilang' AND status = 'pending'");
$total_ditemukan_approved = getCount($conn, "SELECT * FROM lost_found WHERE jenis = 'Ditemukan' AND status = 'approved'");
$total_ditemukan_pending = getCount($conn, "SELECT * FROM lost_found WHERE jenis = 'Ditemukan' AND status = 'pending'");

// ========================================== //
// STATISTIK MARKETPLACE BERDASARKAN KATEGORI
// ========================================== //

// Marketplace - Hilang (kategori_id = 1) - SEMUA STATUS
$total_marketplace_hilang = getCount($conn, "SELECT * FROM marketplace_posts WHERE kategori_id = 1");

// Marketplace - Ditemukan (kategori_id = 2) - SEMUA STATUS
$total_marketplace_ditemukan = getCount($conn, "SELECT * FROM marketplace_posts WHERE kategori_id = 2");

// Marketplace - UMKM (kategori_id = 3) - SEMUA STATUS
$total_marketplace_umkm = getCount($conn, "SELECT * FROM marketplace_posts WHERE kategori_id = 3");

// Total Postingan berdasarkan kategori (semua status)
$total_posts = getCount($conn, "SELECT * FROM marketplace_posts");

// Total Pending (khusus pending)
$total_pending = getCount($conn, "SELECT * FROM marketplace_posts WHERE status = 'pending'");

// Total Business Directory
$total_business = getCount($conn, "SELECT * FROM business_directory WHERE status = 'aktif'");

// Total UMKM Brands
$total_umkm = getCount($conn, "SELECT * FROM umkm_brands WHERE status = 'aktif'");

// Total UMKM Products
$total_umkm_products = getCount($conn, "SELECT * FROM umkm_products WHERE status = 'aktif'");
$total_featured_products = getCount($conn, "SELECT * FROM umkm_products WHERE featured = 1 AND status = 'aktif'");

// ========================================== //
// STATISTIK LAINNYA
// ========================================== //

// Total Events
$total_events = getCount($conn, "SELECT * FROM events");

// Total News
$total_news = getCount($conn, "SELECT * FROM news");

// Total Bazaars
$total_bazaars = getCount($conn, "SELECT * FROM bazaars");

// Total Bazaar Registrations
$total_bazaar_registrations = getCount($conn, "SELECT * FROM bazaar_registrations");

// Total Investment
$total_investment = getCount($conn, "SELECT * FROM investment_requests");

// Total Subscriptions (paket subscription)
$total_subscriptions = getCount($conn, "SELECT * FROM subscription_packages");

// Total User Subscriptions (aktif)
$total_active_subscriptions = getCount($conn, "SELECT * FROM user_subscriptions WHERE status = 'active'");

// Total Reports
$total_reports = getCount($conn, "SELECT * FROM reports_listing");

// Total Reviews
$total_reviews = getCount($conn, "SELECT * FROM reviews");

// Total Activity Logs
$total_activity_logs = getCount($conn, "SELECT * FROM activity_logs");

// Total Notifications (unread)
$total_notifications = getCount($conn, "SELECT * FROM notifications WHERE is_read = 0");

// Total Payments
$total_payments = getCount($conn, "SELECT * FROM payments");
$total_paid_payments = getCount($conn, "SELECT * FROM payments WHERE status = 'paid'");

// Total Guides
$total_guides = getCount($conn, "SELECT * FROM guides");

// Total Banners
$total_banners = getCount($conn, "SELECT * FROM banners");

// Total Sellers
$total_sellers = getCount($conn, "SELECT * FROM sellers WHERE status = 'aktif'");

// Total Favorites
$total_favorites = getCount($conn, "SELECT * FROM favorites");

// Total Chat Messages (unread)
$total_unread_messages = getCount($conn, "SELECT * FROM marketplace_messages WHERE is_read = 0 AND receiver_id = " . $_SESSION['id'] . " AND deleted_at IS NULL");

// Total seluruh data
$total_all_data = $total_users + $total_marketplace_all + $total_business + $total_umkm + 
                  $total_umkm_products + $total_lostfound_all + $total_events + $total_news + 
                  $total_bazaars + $total_investment + $total_subscriptions + $total_reports + 
                  $total_reviews + $total_bazaar_registrations + $total_activity_logs + 
                  $total_notifications + $total_payments + $total_guides + $total_banners + 
                  $total_sellers + $total_favorites;
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard - VISIT Batam</title>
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
            --bg-body: #f0f2f5;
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
        /* HEADER - SAMA DENGAN USERS.PHP */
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
        /* STATISTICS CARDS - MODERN */
        /* ============================================ */
        .stat-card {
            background: #ffffff;
            border-radius: 12px;
            padding: 0.8rem 1.2rem;
            transition: all 0.4s cubic-bezier(0.4, 0, 0.2, 1);
            box-shadow: var(--card-shadow);
            border: 1px solid rgba(0,0,0,0.04);
            height: 100%;
            position: relative;
            overflow: hidden;
            cursor: pointer;
        }

        .stat-card::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            height: 3px;
            border-radius: 12px 12px 0 0;
            transition: all 0.4s ease;
        }

        .stat-card:hover {
            transform: translateY(-3px);
            box-shadow: var(--card-hover-shadow);
            border-color: transparent;
        }

        .stat-card:hover::before {
            height: 4px;
        }

        .stat-card.blue::before { background: linear-gradient(90deg, #3b82f6, #60a5fa); }
        .stat-card.green::before { background: linear-gradient(90deg, #22c55e, #4ade80); }
        .stat-card.orange::before { background: linear-gradient(90deg, #f7971e, #fbbf24); }
        .stat-card.red::before { background: linear-gradient(90deg, #ef4444, #f87171); }
        .stat-card.purple::before { background: linear-gradient(90deg, #8b5cf6, #a78bfa); }
        .stat-card.teal::before { background: linear-gradient(90deg, #0d9488, #2dd4bf); }
        .stat-card.pink::before { background: linear-gradient(90deg, #db2777, #f472b6); }
        .stat-card.amber::before { background: linear-gradient(90deg, #d97706, #fbbf24); }
        .stat-card.indigo::before { background: linear-gradient(90deg, #4f46e5, #818cf8); }
        .stat-card.cyan::before { background: linear-gradient(90deg, #0891b2, #22d3ee); }
        .stat-card.emerald::before { background: linear-gradient(90deg, #059669, #34d399); }
        .stat-card.rose::before { background: linear-gradient(90deg, #e11d48, #fb7185); }
        .stat-card.slate::before { background: linear-gradient(90deg, #475569, #94a3b8); }

        .stat-card .stat-top {
            display: flex;
            align-items: center;
            justify-content: space-between;
            margin-bottom: 0.3rem;
        }

        .stat-card .stat-icon {
            width: 38px;
            height: 38px;
            border-radius: 10px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 1rem;
            flex-shrink: 0;
            transition: all 0.4s ease;
        }

        .stat-card:hover .stat-icon {
            transform: scale(1.05);
        }

        .stat-card .stat-icon.blue { background: #eff6ff; color: #2563eb; }
        .stat-card .stat-icon.green { background: #f0fdf4; color: #16a34a; }
        .stat-card .stat-icon.orange { background: #fffbeb; color: #f7971e; }
        .stat-card .stat-icon.red { background: #fef2f2; color: #dc2626; }
        .stat-card .stat-icon.purple { background: #f5f3ff; color: #7c3aed; }
        .stat-card .stat-icon.teal { background: #f0fdfa; color: #0d9488; }
        .stat-card .stat-icon.pink { background: #fce7f3; color: #db2777; }
        .stat-card .stat-icon.amber { background: #fef3c7; color: #d97706; }
        .stat-card .stat-icon.indigo { background: #e0e7ff; color: #4f46e5; }
        .stat-card .stat-icon.cyan { background: #e0f7fa; color: #0891b2; }
        .stat-card .stat-icon.emerald { background: #d1fae5; color: #059669; }
        .stat-card .stat-icon.rose { background: #ffe4e6; color: #e11d48; }
        .stat-card .stat-icon.slate { background: #f1f5f9; color: #475569; }

        .stat-card .stat-trend {
            font-size: 0.55rem;
            font-weight: 700;
            padding: 0.1rem 0.5rem;
            border-radius: 12px;
            display: inline-flex;
            align-items: center;
            gap: 3px;
        }

        .stat-card .stat-trend.up {
            background: #f0fdf4;
            color: #16a34a;
        }

        .stat-card .stat-trend.down {
            background: #fef2f2;
            color: #dc2626;
        }

        .stat-card .stat-number {
            font-size: 1.5rem;
            font-weight: 800;
            color: var(--text-primary);
            line-height: 1.1;
            margin-bottom: 0.05rem;
            letter-spacing: -0.3px;
        }

        .stat-card .stat-label {
            font-size: 0.7rem;
            color: #6b7280;
            font-weight: 500;
            margin: 0;
        }

        .stat-card .stat-footer {
            margin-top: 0.4rem;
            padding-top: 0.4rem;
            border-top: 1px solid #f3f4f6;
            display: flex;
            align-items: center;
            justify-content: space-between;
            font-size: 0.6rem;
            color: #6b7280;
        }

        .stat-card .stat-footer .stat-change {
            display: flex;
            align-items: center;
            gap: 3px;
            font-weight: 600;
        }

        .stat-card .stat-footer .stat-change.up { color: #16a34a; }
        .stat-card .stat-footer .stat-change.down { color: #dc2626; }

        /* ============================================ */
        /* SECTION TITLE */
        /* ============================================ */
        .section-title {
            font-size: 1.1rem;
            font-weight: 700;
            color: var(--text-primary);
            margin: 1.5rem 0 1rem;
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
        /* DETAIL CARDS - LOST & FOUND */
        /* ============================================ */
        .detail-card {
            background: #ffffff;
            border-radius: 12px;
            padding: 1rem 1.2rem;
            transition: all 0.4s cubic-bezier(0.4, 0, 0.2, 1);
            box-shadow: var(--card-shadow);
            border: 1px solid rgba(0,0,0,0.04);
            height: 100%;
            position: relative;
            overflow: hidden;
        }

        .detail-card:hover {
            transform: translateY(-3px);
            box-shadow: var(--card-hover-shadow);
            border-color: transparent;
        }

        .detail-card.detail-hilang::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            height: 3px;
            border-radius: 12px 12px 0 0;
            background: linear-gradient(90deg, #ef4444, #f87171);
            transition: all 0.4s ease;
        }

        .detail-card.detail-ditemukan::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            height: 3px;
            border-radius: 12px 12px 0 0;
            background: linear-gradient(90deg, #22c55e, #4ade80);
            transition: all 0.4s ease;
        }

        .detail-card:hover::before {
            height: 4px;
        }

        .detail-card .detail-header {
            display: flex;
            align-items: center;
            gap: 0.6rem;
            margin-bottom: 0.6rem;
        }

        .detail-card .detail-header .detail-icon {
            font-size: 1.4rem;
        }

        .detail-card .detail-header .detail-title {
            font-size: 0.95rem;
            font-weight: 600;
            color: var(--text-primary);
            margin: 0;
        }

        .detail-card .detail-header .detail-badge {
            margin-left: auto;
            padding: 0.1rem 0.6rem;
            border-radius: 12px;
            font-size: 0.6rem;
            font-weight: 600;
            text-transform: uppercase;
        }

        .detail-card .detail-header .detail-badge.badge-hilang {
            background: #fee2e2;
            color: #991b1b;
        }

        .detail-card .detail-header .detail-badge.badge-ditemukan {
            background: #d1fae5;
            color: #065f46;
        }

        .detail-card .detail-body {
            display: flex;
            justify-content: space-between;
            align-items: center;
        }

        .detail-card .detail-body .detail-number {
            font-size: 1.8rem;
            font-weight: 800;
        }

        .detail-card .detail-body .detail-number.text-danger {
            color: #dc2626;
        }

        .detail-card .detail-body .detail-number.text-success {
            color: #16a34a;
        }

        .detail-card .detail-body .detail-percent {
            font-size: 0.8rem;
            color: #6b7280;
        }

        .detail-card .detail-status-badge {
            margin-top: 0.6rem;
            font-size: 0.7rem;
            color: #6b7280;
            border-top: 1px solid #f3f4f6;
            padding-top: 0.6rem;
            display: flex;
            gap: 6px;
            flex-wrap: wrap;
        }

        .detail-card .detail-status-badge .badge {
            font-size: 0.6rem;
            font-weight: 600;
            padding: 0.1rem 0.5rem;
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
            .stat-card .stat-number { font-size: 1.2rem; }
            .stat-card { padding: 0.6rem 0.8rem; }
            .stat-card .stat-icon { width: 32px; height: 32px; font-size: 0.85rem; }
            .dashboard-header .welcome-text { font-size: 0.75rem; }
            .dashboard-header .header-actions .btn {
                font-size: 0.65rem;
                padding: 0.2rem 0.5rem;
            }
            .detail-card .detail-body .detail-number { font-size: 1.4rem; }
            .detail-card { padding: 0.8rem 1rem; }
            .content-wrapper { padding: 0.8rem 0.8rem; }
            .section-title { font-size: 0.95rem; }
        }

        @media (max-width: 576px) {
            .stat-card .stat-number { font-size: 1rem; }
            .stat-card .stat-icon {
                width: 28px;
                height: 28px;
                font-size: 0.75rem;
            }
            .dashboard-header {
                padding: 0.6rem 0.8rem;
            }
            .dashboard-header h2 { font-size: 0.9rem; }
            .dashboard-header .welcome-text { font-size: 0.65rem; }
            .detail-card .detail-body .detail-number { font-size: 1.2rem; }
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
            <a href="dashboard.php" class="nav-link active">
                <i class="fas fa-th-large"></i> 
                <span class="nav-text">Dashboard</span>
            </a>
        </li>

        <li class="menu-label">User Management</li>
        <li class="nav-item">
            <a href="users.php" class="nav-link">
                <i class="fas fa-users"></i> 
                <span class="nav-text">Users</span>
                <span class="badge bg-info"><?php echo number_format($total_users); ?></span>
            </a>
        </li>
        <li class="nav-item">
            <a href="verifikasi_seller.php" class="nav-link">
                <i class="fas fa-user-check"></i> 
                <span class="nav-text">Verifikasi Seller</span>
                <span class="badge bg-warning"><?php echo number_format($total_sellers); ?></span>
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

        <li class="menu-label">Business</li>
        <li class="nav-item">
            <a href="business.php" class="nav-link">
                <i class="fas fa-building"></i> 
                <span class="nav-text">Business Directory</span>
                <span class="badge bg-info"><?php echo number_format($total_business); ?></span>
            </a>
        </li>

        <li class="menu-label">Marketplace</li>
        <li class="nav-item">
            <a href="marketplace.php" class="nav-link">
                <i class="fas fa-store"></i> 
                <span class="nav-text">Marketplace</span>
                <span class="badge bg-warning"><?php echo number_format($total_marketplace_pending); ?></span>
            </a>
        </li>

        <li class="menu-label">UMKM</li>
        <li class="nav-item">
            <a href="umkm_brand.php" class="nav-link">
                <i class="fas fa-handshake"></i> 
                <span class="nav-text">Brands</span>
                <span class="badge bg-info"><?php echo number_format($total_umkm); ?></span>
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
                <span class="badge bg-info"><?php echo number_format($total_investment); ?></span>
            </a>
        </li>

        <li class="menu-label">Subscription</li>
        <li class="nav-item">
            <a href="subscriptions.php" class="nav-link">
                <i class="fas fa-crown"></i> 
                <span class="nav-text">Subscriptions</span>
                <span class="badge bg-info"><?php echo number_format($total_subscriptions); ?></span>
            </a>
        </li>

        <li class="menu-label">Payments</li>
        <li class="nav-item">
            <a href="payments.php" class="nav-link">
                <i class="fas fa-credit-card"></i> 
                <span class="nav-text">Payments</span>
                <span class="badge bg-info"><?php echo number_format($total_payments); ?></span>
            </a>
        </li>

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

        <li class="menu-label">Reports</li>
        <li class="nav-item">
            <a href="reports.php" class="nav-link">
                <i class="fas fa-flag"></i> 
                <span class="nav-text">Reports</span>
                <span class="badge bg-info"><?php echo number_format($total_reports); ?></span>
            </a>
        </li>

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
                        <i class="fas fa-chart-pie"></i> 
                        Dashboard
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
        <!-- STATISTICS GRID - ROW 1 (UTAMA) -->
        <!-- ============================================ -->
        <div class="row g-3">

            <div class="col-xl-3 col-lg-6 col-md-6">
                <div class="stat-card blue">
                    <div class="stat-top">
                        <div class="stat-icon blue"><i class="fas fa-users"></i></div>
                        <span class="stat-trend up"><i class="fas fa-arrow-up"></i> Terdaftar</span>
                    </div>
                    <div class="stat-number"><?php echo number_format($total_users); ?></div>
                    <div class="stat-label">Total Users</div>
                    <div class="stat-footer">
                        <span class="stat-change up"><i class="fas fa-users"></i> Terdaftar</span>
                    </div>
                </div>
            </div>

            <div class="col-xl-3 col-lg-6 col-md-6">
                <div class="stat-card green">
                    <div class="stat-top">
                        <div class="stat-icon green"><i class="fas fa-store"></i></div>
                        <span class="stat-trend up"><i class="fas fa-arrow-up"></i> Semua Status</span>
                    </div>
                    <div class="stat-number"><?php echo number_format($total_marketplace_all); ?></div>
                    <div class="stat-label">Total Marketplace Posts</div>
                    <div class="stat-footer">
                        <span class="stat-change up"><i class="fas fa-database"></i> Semua Status</span>
                    </div>
                </div>
            </div>

            <div class="col-xl-3 col-lg-6 col-md-6">
                <div class="stat-card orange">
                    <div class="stat-top">
                        <div class="stat-icon orange"><i class="fas fa-handshake"></i></div>
                        <span class="stat-trend up"><i class="fas fa-arrow-up"></i> Terdaftar</span>
                    </div>
                    <div class="stat-number"><?php echo number_format($total_umkm); ?></div>
                    <div class="stat-label">UMKM Brands</div>
                    <div class="stat-footer">
                        <span class="stat-change up"><i class="fas fa-handshake"></i> Terdaftar</span>
                    </div>
                </div>
            </div>

            <div class="col-xl-3 col-lg-6 col-md-6">
                <div class="stat-card red">
                    <div class="stat-top">
                        <div class="stat-icon red"><i class="fas fa-search"></i></div>
                        <span class="stat-trend <?php echo $total_lostfound_all > 0 ? 'up' : 'down'; ?>">
                            <i class="fas fa-<?php echo $total_lostfound_all > 0 ? 'arrow-up' : 'info-circle'; ?>"></i>
                            <?php echo $total_lostfound_all > 0 ? 'Ada Laporan' : 'Tidak Ada'; ?>
                        </span>
                    </div>
                    <div class="stat-number"><?php echo number_format($total_lostfound_all); ?></div>
                    <div class="stat-label">Lost & Found</div>
                    <div class="stat-footer">
                        <span class="stat-change <?php echo $total_lostfound_all > 0 ? 'up' : 'down'; ?>">
                            <i class="fas fa-<?php echo $total_lostfound_all > 0 ? 'check-circle' : 'info-circle'; ?>"></i>
                            <?php echo $total_lostfound_all > 0 ? 'Semua Laporan' : 'Belum ada laporan'; ?>
                        </span>
                    </div>
                </div>
            </div>

        </div>

        <!-- ============================================ -->
        <!-- STATISTICS GRID - ROW 2 (TAMBAHAN) -->
        <!-- ============================================ -->
        <div class="row g-3 mt-1">

            <div class="col-xl-3 col-lg-6 col-md-6">
                <div class="stat-card purple">
                    <div class="stat-top">
                        <div class="stat-icon purple"><i class="fas fa-building"></i></div>
                        <span class="stat-trend up"><i class="fas fa-arrow-up"></i> Aktif</span>
                    </div>
                    <div class="stat-number"><?php echo number_format($total_business); ?></div>
                    <div class="stat-label">Business Directory</div>
                    <div class="stat-footer">
                        <span class="stat-change up"><i class="fas fa-building"></i> Aktif</span>
                    </div>
                </div>
            </div>

            <div class="col-xl-3 col-lg-6 col-md-6">
                <div class="stat-card teal">
                    <div class="stat-top">
                        <div class="stat-icon teal"><i class="fas fa-calendar-check"></i></div>
                        <span class="stat-trend up"><i class="fas fa-arrow-up"></i> Terdaftar</span>
                    </div>
                    <div class="stat-number"><?php echo number_format($total_events); ?></div>
                    <div class="stat-label">Events</div>
                    <div class="stat-footer">
                        <span class="stat-change up"><i class="fas fa-calendar"></i> Terdaftar</span>
                    </div>
                </div>
            </div>

            <div class="col-xl-3 col-lg-6 col-md-6">
                <div class="stat-card pink">
                    <div class="stat-top">
                        <div class="stat-icon pink"><i class="fas fa-boxes"></i></div>
                        <span class="stat-trend up"><i class="fas fa-arrow-up"></i> Aktif</span>
                    </div>
                    <div class="stat-number"><?php echo number_format($total_umkm_products); ?></div>
                    <div class="stat-label">UMKM Products</div>
                    <div class="stat-footer">
                        <span class="stat-change up"><i class="fas fa-boxes"></i> Aktif</span>
                    </div>
                </div>
            </div>

            <div class="col-xl-3 col-lg-6 col-md-6">
                <div class="stat-card amber">
                    <div class="stat-top">
                        <div class="stat-icon amber"><i class="fas fa-chart-line"></i></div>
                        <span class="stat-trend up"><i class="fas fa-arrow-up"></i> Terdaftar</span>
                    </div>
                    <div class="stat-number"><?php echo number_format($total_investment); ?></div>
                    <div class="stat-label">Investments</div>
                    <div class="stat-footer">
                        <span class="stat-change up"><i class="fas fa-chart-line"></i> Terdaftar</span>
                    </div>
                </div>
            </div>

        </div>

        <!-- ============================================ -->
        <!-- STATISTICS GRID - ROW 3 (USER & SUBSCRIPTION) -->
        <!-- ============================================ -->
        <div class="row g-3 mt-1">

            <div class="col-xl-3 col-lg-6 col-md-6">
                <div class="stat-card indigo">
                    <div class="stat-top">
                        <div class="stat-icon indigo"><i class="fas fa-user-tag"></i></div>
                        <span class="stat-trend up"><i class="fas fa-arrow-up"></i> Admin</span>
                    </div>
                    <div class="stat-number"><?php echo number_format($total_admin); ?></div>
                    <div class="stat-label">Administrators</div>
                    <div class="stat-footer">
                        <span class="stat-change up"><i class="fas fa-crown"></i> Admin</span>
                    </div>
                </div>
            </div>

            <div class="col-xl-3 col-lg-6 col-md-6">
                <div class="stat-card cyan">
                    <div class="stat-top">
                        <div class="stat-icon cyan"><i class="fas fa-user"></i></div>
                        <span class="stat-trend up"><i class="fas fa-arrow-up"></i> User</span>
                    </div>
                    <div class="stat-number"><?php echo number_format($total_user); ?></div>
                    <div class="stat-label">Regular Users</div>
                    <div class="stat-footer">
                        <span class="stat-change up"><i class="fas fa-users"></i> Member</span>
                    </div>
                </div>
            </div>

            <div class="col-xl-3 col-lg-6 col-md-6">
                <div class="stat-card emerald">
                    <div class="stat-top">
                        <div class="stat-icon emerald"><i class="fas fa-crown"></i></div>
                        <span class="stat-trend up"><i class="fas fa-arrow-up"></i> Aktif</span>
                    </div>
                    <div class="stat-number"><?php echo number_format($total_active_subscriptions); ?></div>
                    <div class="stat-label">Active Subscriptions</div>
                    <div class="stat-footer">
                        <span class="stat-change up"><i class="fas fa-crown"></i> Aktif</span>
                    </div>
                </div>
            </div>

            <div class="col-xl-3 col-lg-6 col-md-6">
                <div class="stat-card rose">
                    <div class="stat-top">
                        <div class="stat-icon rose"><i class="fas fa-credit-card"></i></div>
                        <span class="stat-trend up"><i class="fas fa-arrow-up"></i> Berhasil</span>
                    </div>
                    <div class="stat-number"><?php echo number_format($total_paid_payments); ?></div>
                    <div class="stat-label">Payments Success</div>
                    <div class="stat-footer">
                        <span class="stat-change up"><i class="fas fa-check-circle"></i> Berhasil</span>
                    </div>
                </div>
            </div>

        </div>

        <!-- ============================================ -->
        <!-- LOST & FOUND DETAIL SECTION -->
        <!-- ============================================ -->
        <div class="section-title">
            <i class="fas fa-search"></i> Detail Lost & Found
            <span class="badge bg-light text-dark">Semua Status</span>
        </div>

        <div class="row g-3">
            <div class="col-md-6">
                <div class="detail-card detail-hilang">
                    <div class="detail-header">
                        <span class="detail-icon">🔴</span>
                        <h4 class="detail-title">Laporan Hilang</h4>
                        <span class="detail-badge badge-hilang">Hilang</span>
                    </div>
                    <div class="detail-body">
                        <div>
                            <div class="detail-number text-danger"><?php echo number_format($total_hilang); ?></div>
                            <div style="font-size:0.75rem; color:#6b7280;">Total laporan hilang</div>
                        </div>
                        <div class="detail-percent">
                            <?php 
                            if($total_lostfound_all > 0) {
                                $persen_hilang = round(($total_hilang / $total_lostfound_all) * 100, 1);
                                echo '<i class="fas fa-percentage"></i> ' . $persen_hilang . '%';
                            } else {
                                echo '<i class="fas fa-percentage"></i> 0%';
                            }
                            ?>
                        </div>
                    </div>
                    <div class="detail-status-badge">
                        <span class="badge bg-success">✓ Approved: <?php echo number_format($total_hilang_approved); ?></span>
                        <span class="badge bg-warning">⏳ Pending: <?php echo number_format($total_hilang_pending); ?></span>
                    </div>
                </div>
            </div>

            <div class="col-md-6">
                <div class="detail-card detail-ditemukan">
                    <div class="detail-header">
                        <span class="detail-icon">🟢</span>
                        <h4 class="detail-title">Laporan Ditemukan</h4>
                        <span class="detail-badge badge-ditemukan">Ditemukan</span>
                    </div>
                    <div class="detail-body">
                        <div>
                            <div class="detail-number text-success"><?php echo number_format($total_ditemukan); ?></div>
                            <div style="font-size:0.75rem; color:#6b7280;">Total laporan ditemukan</div>
                        </div>
                        <div class="detail-percent">
                            <?php 
                            if($total_lostfound_all > 0) {
                                $persen_ditemukan = round(($total_ditemukan / $total_lostfound_all) * 100, 1);
                                echo '<i class="fas fa-percentage"></i> ' . $persen_ditemukan . '%';
                            } else {
                                echo '<i class="fas fa-percentage"></i> 0%';
                            }
                            ?>
                        </div>
                    </div>
                    <div class="detail-status-badge">
                        <span class="badge bg-success">✓ Approved: <?php echo number_format($total_ditemukan_approved); ?></span>
                        <span class="badge bg-warning">⏳ Pending: <?php echo number_format($total_ditemukan_pending); ?></span>
                    </div>
                </div>
            </div>
        </div>

        <!-- ============================================ -->
        <!-- LOST & FOUND STATUS DETAIL -->
        <!-- ============================================ -->
        <div class="section-title">
            <i class="fas fa-clipboard-list"></i> Lost & Found Status
            <span class="badge bg-light text-dark">Detail Status</span>
        </div>

        <div class="row g-3">
            <div class="col-xl-3 col-lg-6 col-md-6">
                <div class="stat-card green">
                    <div class="stat-top">
                        <div class="stat-icon green"><i class="fas fa-check-circle"></i></div>
                        <span class="stat-trend up"><i class="fas fa-arrow-up"></i> Diterima</span>
                    </div>
                    <div class="stat-number"><?php echo number_format($total_lostfound_approved); ?></div>
                    <div class="stat-label">Approved</div>
                    <div class="stat-footer">
                        <span class="stat-change up"><i class="fas fa-check"></i> Diterima</span>
                    </div>
                </div>
            </div>

            <div class="col-xl-3 col-lg-6 col-md-6">
                <div class="stat-card amber">
                    <div class="stat-top">
                        <div class="stat-icon amber"><i class="fas fa-clock"></i></div>
                        <span class="stat-trend down"><i class="fas fa-arrow-down"></i> Menunggu</span>
                    </div>
                    <div class="stat-number"><?php echo number_format($total_lostfound_pending); ?></div>
                    <div class="stat-label">Pending</div>
                    <div class="stat-footer">
                        <span class="stat-change down"><i class="fas fa-hourglass"></i> Menunggu</span>
                    </div>
                </div>
            </div>

            <div class="col-xl-3 col-lg-6 col-md-6">
                <div class="stat-card red">
                    <div class="stat-top">
                        <div class="stat-icon red"><i class="fas fa-times-circle"></i></div>
                        <span class="stat-trend down"><i class="fas fa-arrow-down"></i> Ditolak</span>
                    </div>
                    <div class="stat-number"><?php echo number_format($total_lostfound_rejected); ?></div>
                    <div class="stat-label">Rejected</div>
                    <div class="stat-footer">
                        <span class="stat-change down"><i class="fas fa-ban"></i> Ditolak</span>
                    </div>
                </div>
            </div>

            <div class="col-xl-3 col-lg-6 col-md-6">
                <div class="stat-card purple">
                    <div class="stat-top">
                        <div class="stat-icon purple"><i class="fas fa-check-double"></i></div>
                        <span class="stat-trend up"><i class="fas fa-arrow-up"></i> Selesai</span>
                    </div>
                    <div class="stat-number"><?php echo number_format($total_lostfound_completed); ?></div>
                    <div class="stat-label">Completed</div>
                    <div class="stat-footer">
                        <span class="stat-change up"><i class="fas fa-check-double"></i> Selesai</span>
                    </div>
                </div>
            </div>
        </div>

        <!-- ============================================ -->
        <!-- MARKETPLACE CATEGORY STATISTICS -->
        <!-- ============================================ -->
        <div class="section-title">
            <i class="fas fa-tags"></i> Marketplace by Category
            <span class="badge bg-light text-dark">Semua Status</span>
        </div>

        <div class="row g-3">
            <div class="col-xl-4 col-lg-6 col-md-6">
                <div class="stat-card red">
                    <div class="stat-top">
                        <div class="stat-icon red"><i class="fas fa-exclamation-triangle"></i></div>
                        <span class="stat-trend down"><i class="fas fa-tag"></i> ID: 1</span>
                    </div>
                    <div class="stat-number"><?php echo number_format($total_marketplace_hilang); ?></div>
                    <div class="stat-label">Kategori 1 - Hilang</div>
                    <div class="stat-footer">
                        <span class="stat-change down"><i class="fas fa-tag"></i> ID: 1</span>
                    </div>
                </div>
            </div>

            <div class="col-xl-4 col-lg-6 col-md-6">
                <div class="stat-card green">
                    <div class="stat-top">
                        <div class="stat-icon green"><i class="fas fa-check-circle"></i></div>
                        <span class="stat-trend up"><i class="fas fa-tag"></i> ID: 2</span>
                    </div>
                    <div class="stat-number"><?php echo number_format($total_marketplace_ditemukan); ?></div>
                    <div class="stat-label">Kategori 2 - Ditemukan</div>
                    <div class="stat-footer">
                        <span class="stat-change up"><i class="fas fa-tag"></i> ID: 2</span>
                    </div>
                </div>
            </div>

            <div class="col-xl-4 col-lg-6 col-md-6">
                <div class="stat-card orange">
                    <div class="stat-top">
                        <div class="stat-icon orange"><i class="fas fa-store"></i></div>
                        <span class="stat-trend up"><i class="fas fa-tag"></i> ID: 3</span>
                    </div>
                    <div class="stat-number"><?php echo number_format($total_marketplace_umkm); ?></div>
                    <div class="stat-label">Kategori 3 - UMKM</div>
                    <div class="stat-footer">
                        <span class="stat-change up"><i class="fas fa-tag"></i> ID: 3</span>
                    </div>
                </div>
            </div>
        </div>

        <!-- ============================================ -->
        <!-- MARKETPLACE STATUS DETAIL -->
        <!-- ============================================ -->
        <div class="section-title">
            <i class="fas fa-clipboard-list"></i> Marketplace Status
            <span class="badge bg-light text-dark">Detail Status</span>
        </div>

        <div class="row g-3">
            <div class="col-xl-3 col-lg-6 col-md-6">
                <div class="stat-card green">
                    <div class="stat-top">
                        <div class="stat-icon green"><i class="fas fa-check-circle"></i></div>
                        <span class="stat-trend up"><i class="fas fa-arrow-up"></i> Diterima</span>
                    </div>
                    <div class="stat-number"><?php echo number_format($total_marketplace_approved); ?></div>
                    <div class="stat-label">Approved</div>
                    <div class="stat-footer">
                        <span class="stat-change up"><i class="fas fa-check"></i> Diterima</span>
                    </div>
                </div>
            </div>

            <div class="col-xl-3 col-lg-6 col-md-6">
                <div class="stat-card amber">
                    <div class="stat-top">
                        <div class="stat-icon amber"><i class="fas fa-clock"></i></div>
                        <span class="stat-trend down"><i class="fas fa-arrow-down"></i> Menunggu</span>
                    </div>
                    <div class="stat-number"><?php echo number_format($total_marketplace_pending); ?></div>
                    <div class="stat-label">Pending</div>
                    <div class="stat-footer">
                        <span class="stat-change down"><i class="fas fa-hourglass"></i> Menunggu</span>
                    </div>
                </div>
            </div>

            <div class="col-xl-3 col-lg-6 col-md-6">
                <div class="stat-card red">
                    <div class="stat-top">
                        <div class="stat-icon red"><i class="fas fa-times-circle"></i></div>
                        <span class="stat-trend down"><i class="fas fa-arrow-down"></i> Ditolak</span>
                    </div>
                    <div class="stat-number"><?php echo number_format($total_marketplace_rejected); ?></div>
                    <div class="stat-label">Rejected</div>
                    <div class="stat-footer">
                        <span class="stat-change down"><i class="fas fa-ban"></i> Ditolak</span>
                    </div>
                </div>
            </div>

            <div class="col-xl-3 col-lg-6 col-md-6">
                <div class="stat-card purple">
                    <div class="stat-top">
                        <div class="stat-icon purple"><i class="fas fa-file"></i></div>
                        <span class="stat-trend down"><i class="fas fa-arrow-down"></i> Lainnya</span>
                    </div>
                    <div class="stat-number"><?php echo number_format($total_marketplace_draft + $total_marketplace_archived); ?></div>
                    <div class="stat-label">Draft & Archived</div>
                    <div class="stat-footer">
                        <span class="stat-change down"><i class="fas fa-archive"></i> Lainnya</span>
                    </div>
                </div>
            </div>
        </div>

        <!-- ============================================ -->
        <!-- MARKETPLACE PREMIUM & PAID -->
        <!-- ============================================ -->
        <div class="section-title">
            <i class="fas fa-crown"></i> Marketplace Premium & Paid
        </div>

        <div class="row g-3">
            <div class="col-xl-6 col-lg-6 col-md-6">
                <div class="stat-card purple">
                    <div class="stat-top">
                        <div class="stat-icon purple"><i class="fas fa-crown"></i></div>
                        <span class="stat-trend up"><i class="fas fa-star"></i> Premium</span>
                    </div>
                    <div class="stat-number"><?php echo number_format($total_marketplace_premium); ?></div>
                    <div class="stat-label">Premium Posts</div>
                    <div class="stat-footer">
                        <span class="stat-change up"><i class="fas fa-star"></i> is_premium = 1</span>
                    </div>
                </div>
            </div>

            <div class="col-xl-6 col-lg-6 col-md-6">
                <div class="stat-card emerald">
                    <div class="stat-top">
                        <div class="stat-icon emerald"><i class="fas fa-credit-card"></i></div>
                        <span class="stat-trend up"><i class="fas fa-money-bill"></i> Berbayar</span>
                    </div>
                    <div class="stat-number"><?php echo number_format($total_marketplace_paid); ?></div>
                    <div class="stat-label">Paid Posts</div>
                    <div class="stat-footer">
                        <span class="stat-change up"><i class="fas fa-money-bill"></i> is_paid = 1</span>
                    </div>
                </div>
            </div>
        </div>

        <!-- ============================================ -->
        <!-- BAZAAR REGISTRATIONS -->
        <!-- ============================================ -->
        <div class="section-title">
            <i class="fas fa-store-alt"></i> Bazaar & Registrations
        </div>

        <div class="row g-3">
            <div class="col-xl-6 col-lg-6 col-md-6">
                <div class="stat-card purple">
                    <div class="stat-top">
                        <div class="stat-icon purple"><i class="fas fa-store-alt"></i></div>
                        <span class="stat-trend up"><i class="fas fa-calendar"></i> Event</span>
                    </div>
                    <div class="stat-number"><?php echo number_format($total_bazaars); ?></div>
                    <div class="stat-label">Total Bazaars</div>
                    <div class="stat-footer">
                        <span class="stat-change up"><i class="fas fa-calendar"></i> Event</span>
                    </div>
                </div>
            </div>

            <div class="col-xl-6 col-lg-6 col-md-6">
                <div class="stat-card orange">
                    <div class="stat-top">
                        <div class="stat-icon orange"><i class="fas fa-user-plus"></i></div>
                        <span class="stat-trend up"><i class="fas fa-users"></i> Pendaftar</span>
                    </div>
                    <div class="stat-number"><?php echo number_format($total_bazaar_registrations); ?></div>
                    <div class="stat-label">Total Registrations</div>
                    <div class="stat-footer">
                        <span class="stat-change up"><i class="fas fa-users"></i> Pendaftar</span>
                    </div>
                </div>
            </div>
        </div>

        <!-- ============================================ -->
        <!-- NOTIFICATIONS & ACTIVITY -->
        <!-- ============================================ -->
        <div class="section-title">
            <i class="fas fa-bell"></i> Notifications & Activity
        </div>

        <div class="row g-3">
            <div class="col-xl-6 col-lg-6 col-md-6">
                <div class="stat-card pink">
                    <div class="stat-top">
                        <div class="stat-icon pink"><i class="fas fa-bell"></i></div>
                        <span class="stat-trend <?php echo $total_notifications > 0 ? 'down' : 'up'; ?>">
                            <i class="fas fa-<?php echo $total_notifications > 0 ? 'exclamation-circle' : 'check-circle'; ?>"></i>
                            <?php echo $total_notifications > 0 ? 'Perlu perhatian' : 'Semua terbaca'; ?>
                        </span>
                    </div>
                    <div class="stat-number"><?php echo number_format($total_notifications); ?></div>
                    <div class="stat-label">Unread Notifications</div>
                    <div class="stat-footer">
                        <span class="stat-change <?php echo $total_notifications > 0 ? 'down' : 'up'; ?>">
                            <i class="fas fa-<?php echo $total_notifications > 0 ? 'exclamation-circle' : 'check-circle'; ?>"></i>
                            <?php echo $total_notifications > 0 ? 'Perlu diperhatikan' : 'Semua telah dibaca'; ?>
                        </span>
                    </div>
                </div>
            </div>

            <div class="col-xl-6 col-lg-6 col-md-6">
                <div class="stat-card slate">
                    <div class="stat-top">
                        <div class="stat-icon slate"><i class="fas fa-history"></i></div>
                        <span class="stat-trend up"><i class="fas fa-chart-line"></i> Riwayat</span>
                    </div>
                    <div class="stat-number"><?php echo number_format($total_activity_logs); ?></div>
                    <div class="stat-label">Total Activity Logs</div>
                    <div class="stat-footer">
                        <span class="stat-change up"><i class="fas fa-chart-line"></i> Riwayat aktivitas</span>
                    </div>
                </div>
            </div>
        </div>

        <!-- ============================================ -->
        <!-- SUMMARY CARD -->
        <!-- ============================================ -->
        <div class="row g-3 mt-1">
            <div class="col-xl-6 col-lg-6 col-md-6">
                <div class="stat-card indigo">
                    <div class="stat-top">
                        <div class="stat-icon indigo"><i class="fas fa-file-alt"></i></div>
                        <span class="stat-trend up"><i class="fas fa-database"></i> Semua status</span>
                    </div>
                    <div class="stat-number"><?php echo number_format($total_posts); ?></div>
                    <div class="stat-label">Total Postingan Marketplace</div>
                    <div class="stat-footer">
                        <span class="stat-change up"><i class="fas fa-database"></i> Semua status</span>
                    </div>
                </div>
            </div>

            <div class="col-xl-6 col-lg-6 col-md-6">
                <div class="stat-card amber">
                    <div class="stat-top">
                        <div class="stat-icon amber"><i class="fas fa-clock"></i></div>
                        <span class="stat-trend <?php echo $total_pending > 0 ? 'down' : 'up'; ?>">
                            <i class="fas fa-<?php echo $total_pending > 0 ? 'exclamation-triangle' : 'check-circle'; ?>"></i>
                            <?php echo $total_pending > 0 ? 'Perlu review' : 'Semua terverifikasi'; ?>
                        </span>
                    </div>
                    <div class="stat-number"><?php echo number_format($total_pending); ?></div>
                    <div class="stat-label">Pending Approval</div>
                    <div class="stat-footer">
                        <span class="stat-change <?php echo $total_pending > 0 ? 'down' : 'up'; ?>">
                            <i class="fas fa-<?php echo $total_pending > 0 ? 'exclamation-triangle' : 'check-circle'; ?>"></i>
                            <?php echo $total_pending > 0 ? 'Perlu review admin' : 'Semua terverifikasi'; ?>
                        </span>
                    </div>
                </div>
            </div>
        </div>

        <!-- ============================================ -->
        <!-- FOOTER -->
        <!-- ============================================ -->
        <div class="dashboard-footer">
            <p class="mb-0">
                <i class="fas fa-code"></i> Dashboard VISIT Batam 
                &copy; <?php echo date('Y'); ?> 
                <span class="mx-2">|</span> 
                <i class="fas fa-database"></i> Total Data: 
                <strong><?php echo number_format($total_all_data); ?></strong> records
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
    // SIDEBAR TOGGLE - SAMA DENGAN USERS.PHP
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

    console.log('📊 Dashboard VISIT Batam');
    console.log('👥 Total Users: <?php echo number_format($total_users); ?>');
    console.log('📦 Total Marketplace: <?php echo number_format($total_marketplace_all); ?>');
    console.log('🏪 Total UMKM: <?php echo number_format($total_umkm); ?>');
    console.log('🔍 Total Lost & Found: <?php echo number_format($total_lostfound_all); ?>');
    console.log('📋 Total Data: <?php echo number_format($total_all_data); ?> records');
</script>

</body>
</html>