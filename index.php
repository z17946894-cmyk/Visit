<?php
session_start(); // <-- TAMBAHKAN INI! PENTING UNTUK SESSION

include "config/koneksi.php";
include "includes/header.php";

// ========================================== //
// CEK SESSION UNTUK POPUP SELAMAT DATANG
// ========================================== //
if (isset($_SESSION['new_login']) && $_SESSION['new_login'] === true) {
    $show_welcome = true;
    unset($_SESSION['new_login']);
} else {
    $show_welcome = false;
}

// ========================================== //
// AMBIL DATA FEATURED
// ========================================== //
$featured_news = [];
$query_featured_news = "SELECT * FROM news WHERE is_featured = 1 ORDER BY created_at DESC LIMIT 5";
$result_featured_news = mysqli_query($conn, $query_featured_news);
if ($result_featured_news) {
    while ($row = mysqli_fetch_array($result_featured_news)) {
        $featured_news[] = $row;
    }
}

$featured_events = [];
$q_featured_events = mysqli_query($conn, "SELECT * FROM events WHERE is_featured = 1 ORDER BY tanggal DESC LIMIT 6");
if ($q_featured_events) {
    while ($row = mysqli_fetch_array($q_featured_events)) {
        $featured_events[] = $row;
    }
}

$featured_guides = [];
$q_featured_guides = mysqli_query($conn, "SELECT * FROM guides WHERE is_featured = 1 ORDER BY created_at DESC LIMIT 5");
if ($q_featured_guides) {
    while ($row = mysqli_fetch_array($q_featured_guides)) {
        $featured_guides[] = $row;
    }
}

$featured_business = [];
$sql_business = "SELECT * FROM business_directory 
                  WHERE is_featured = 1 
                  AND LOWER(TRIM(status)) IN ('active', 'aktif') 
                  ORDER BY id DESC LIMIT 5";
$q_featured_business = mysqli_query($conn, $sql_business);
if ($q_featured_business) {
    while ($row = mysqli_fetch_array($q_featured_business)) {
        $featured_business[] = $row;
    }
}
if (count($featured_business) === 0) {
    $q_fallback = mysqli_query($conn, "SELECT * FROM business_directory WHERE LOWER(TRIM(status)) IN ('active', 'aktif') ORDER BY id DESC LIMIT 5");
    if ($q_fallback) {
        while ($row = mysqli_fetch_array($q_fallback)) {
            $featured_business[] = $row;
        }
    }
}

$featured_marketplace = [];
$q_featured_marketplace = mysqli_query($conn, "SELECT * FROM marketplace_posts WHERE is_featured = 1 AND status = 'approved' ORDER BY id DESC LIMIT 5");
if ($q_featured_marketplace) {
    while ($row = mysqli_fetch_array($q_featured_marketplace)) {
        $featured_marketplace[] = $row;
    }
}

$featured_lostfound = [];
$q_featured_lostfound = mysqli_query($conn, "SELECT * FROM lost_found WHERE is_featured = 1 AND status = 'approved' ORDER BY id DESC LIMIT 5");
if ($q_featured_lostfound) {
    while ($row = mysqli_fetch_array($q_featured_lostfound)) {
        $featured_lostfound[] = $row;
    }
}

$featured_umkm = [];
$q_featured_umkm = mysqli_query($conn, "SELECT * FROM umkm_brands WHERE is_featured = 1 AND status = 'aktif' ORDER BY id DESC LIMIT 5");
if ($q_featured_umkm) {
    while ($row = mysqli_fetch_array($q_featured_umkm)) {
        $featured_umkm[] = $row;
    }
}

// ========================================== //
// AMBIL DATA UNTUK REKOMENDASI POSTINGAN
// ========================================== //
$rekomendasi_items = [];

// Ambil berita
$q_rekomendasi_news = mysqli_query($conn, "SELECT id, judul, gambar, 'news' as type, 'Berita' as label, created_at FROM news WHERE is_featured = 1 ORDER BY created_at DESC LIMIT 4");
if ($q_rekomendasi_news) {
    while ($row = mysqli_fetch_assoc($q_rekomendasi_news)) {
        $row['url'] = 'discover/news_detail.php?id=' . $row['id'];
        $rekomendasi_items[] = $row;
    }
}

// Ambil event
$q_rekomendasi_events = mysqli_query($conn, "SELECT id, nama_event as judul, gambar, 'event' as type, 'Event' as label, tanggal as created_at FROM events WHERE is_featured = 1 ORDER BY tanggal DESC LIMIT 4");
if ($q_rekomendasi_events) {
    while ($row = mysqli_fetch_assoc($q_rekomendasi_events)) {
        $row['url'] = 'discover/event_detail.php?id=' . $row['id'];
        $rekomendasi_items[] = $row;
    }
}

// Ambil guide
$q_rekomendasi_guides = mysqli_query($conn, "SELECT id, judul, gambar, 'guide' as type, 'Guide' as label, created_at FROM guides WHERE is_featured = 1 ORDER BY created_at DESC LIMIT 4");
if ($q_rekomendasi_guides) {
    while ($row = mysqli_fetch_assoc($q_rekomendasi_guides)) {
        $row['url'] = 'discover/guide_detail.php?id=' . $row['id'];
        $rekomendasi_items[] = $row;
    }
}

// Ambil bisnis dari business_directory - cari yang featured dulu, jika tidak ada ambil yang aktif terbaru
// Catatan: gunakan NOW() sebagai created_at agar bisnis selalu tampil di urutan
// terbaru pada daftar rekomendasi meskipun tabel business_directory tidak
// memiliki kolom created_at, dan agar query tidak gagal.
$q_rekomendasi_business = mysqli_query($conn, "SELECT id, nama_bisnis as judul, gambar, 'business' as type, 'Bisnis' as label, NOW() as created_at FROM business_directory WHERE is_featured = 1 AND LOWER(TRIM(status)) IN ('active', 'aktif') ORDER BY id DESC LIMIT 4");
if ($q_rekomendasi_business && mysqli_num_rows($q_rekomendasi_business) > 0) {
    while ($row = mysqli_fetch_assoc($q_rekomendasi_business)) {
        $row['url'] = 'directory/detail.php?id=' . $row['id'];
        $rekomendasi_items[] = $row;
    }
} else {
    // Jika tidak ada bisnis featured, ambil bisnis aktif terbaru dari business_directory
    $q_fallback_business = mysqli_query($conn, "SELECT id, nama_bisnis as judul, gambar, 'business' as type, 'Bisnis' as label, NOW() as created_at FROM business_directory WHERE LOWER(TRIM(status)) IN ('active', 'aktif') ORDER BY id DESC LIMIT 4");
    if ($q_fallback_business) {
        while ($row = mysqli_fetch_assoc($q_fallback_business)) {
            $row['url'] = 'directory/detail.php?id=' . $row['id'];
            $rekomendasi_items[] = $row;
        }
    }
}

// Urutkan berdasarkan waktu terbaru
usort($rekomendasi_items, function($a, $b) {
    return strtotime($b['created_at']) - strtotime($a['created_at']);
});

// Batasi maksimal 8 item
$rekomendasi_items = array_slice($rekomendasi_items, 0, 8);

// ========================================== //
// STATISTIK
// ========================================== //
$total_news = 0;
$total_events = 0;
$total_guides = 0;
$total_business = 0;
$total_marketplace = 0;
$total_lostfound = 0;
$total_umkm = 0;

$result = mysqli_query($conn, "SELECT * FROM news");
if ($result) $total_news = mysqli_num_rows($result);
$result = mysqli_query($conn, "SELECT * FROM events");
if ($result) $total_events = mysqli_num_rows($result);
$result = mysqli_query($conn, "SELECT * FROM guides");
if ($result) $total_guides = mysqli_num_rows($result);
$result = mysqli_query($conn, "SELECT * FROM business_directory WHERE LOWER(TRIM(status)) IN ('active', 'aktif')");
if ($result) $total_business = mysqli_num_rows($result);
$result = mysqli_query($conn, "SELECT * FROM marketplace_posts WHERE status = 'approved'");
if ($result) $total_marketplace = mysqli_num_rows($result);
$result = mysqli_query($conn, "SELECT * FROM lost_found");
if ($result) $total_lostfound = mysqli_num_rows($result);
$result = mysqli_query($conn, "SELECT * FROM umkm_brands WHERE status = 'aktif'");
if ($result) $total_umkm = mysqli_num_rows($result);

// ========================================== //
// NAMA USER & BASE PATH
// ========================================== //
$user_name = isset($_SESSION['nama']) ? $_SESSION['nama'] : (isset($_SESSION['username']) ? $_SESSION['username'] : 'Pengunjung');
if (!defined('SITE_BASE')) {
    define('SITE_BASE', '/visit');
}

// ========================================== //
// HELPER: PATH GAMBAR UNTUK REKOMENDASI
// ========================================== //
function rekomendasi_image_path($item, $folder_map) {
    if (!empty($item['gambar']) && $item['gambar'] != 'default.jpg') {
        $folder = $folder_map[$item['type']] ?? 'uploads';
        $path = 'uploads/' . $folder . '/' . htmlspecialchars($item['gambar']);
        if (file_exists($path)) return $path;
    }
    return SITE_BASE . '/images/foto_1.jpg';
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>VISIT Batam</title>
    
    <!-- Font Awesome -->
    <link rel="stylesheet"
          href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css"
          integrity="sha512-DTOQO9RWCH3ppGqcWaEA1BIZOC6xxalwEsw9c2QQeAIftl+Vegovlnee1c9QX4TctnWMn13TZye+giMm8e2LwA=="
          crossorigin="anonymous" referrerpolicy="no-referrer" />

    <!-- Google Fonts -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link href="https://fonts.googleapis.com/css2?family=Fraunces:opsz,wght@9..144,300..900&family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    
    <!-- Google Fonts untuk Rekomendasi -->
    <link href="https://fonts.googleapis.com/css2?family=Cormorant+Garamond:wght@500;600;700&family=Inter:wght@400;500;600&display=swap" rel="stylesheet">

    <style>
    /* ============================================================
       ROOT VARIABLES — Palet resor tropis, terinspirasi Ayada Maldives
       ============================================================ */
    :root{
        --ink: #1E2A24;
        --ink-soft: #445048;
        --moss: #3F5D4E;
        --moss-deep: #2C4438;
        --moss-light: #7C9B8A;
        --sand: #F7F3EA;
        --sand-deep: #EDE4CE;
        --gold: #B08D57;
        --gold-light: #D9C29B;
        --white: #FFFFFF;
        --line-soft: rgba(30,42,36,0.12);
        --font-display: 'Fraunces', Georgia, serif;
        --font-body: 'Plus Jakarta Sans', -apple-system, sans-serif;
        --radius-lg: 14px;
        --radius-md: 10px;
        --radius-sm: 6px;
        --shadow-soft: 0 18px 40px -22px rgba(30,42,36,0.30);
        --shadow-deep: 0 24px 55px -24px rgba(30,42,36,0.45);
        --ease: cubic-bezier(.22,.9,.32,1);
        /* alias lama supaya kompatibel dengan kode lain */
        --teal-deep: var(--moss-deep);
        --teal-mid: var(--moss);
        --sea-foam: var(--sand-deep);
        --sand-dim: var(--sand-deep);
        --coral: var(--gold);
        --coral-deep: var(--gold);
        --dark-green: var(--moss-deep);
        --dark-green-hover: var(--ink);
    }

    @media (prefers-reduced-motion: reduce){
        *{ animation-duration: .001ms !important; transition-duration: .001ms !important; }
    }

    /* ============================================================
       WELCOME POPUP
       ============================================================ */
    .welcome-popup-overlay {
        position: fixed;
        top: 0;
        left: 0;
        width: 100%;
        height: 100%;
        background: rgba(20, 28, 24, 0.92);
        z-index: 99999;
        display: none;
        align-items: center;
        justify-content: center;
        pointer-events: none;
    }

    .welcome-popup-overlay.active {
        display: flex;
        pointer-events: auto;
    }

    .welcome-popup-overlay.fade-out {
        animation: fadeOutPopup 0.8s ease forwards;
    }

    @keyframes fadeOutPopup {
        0% { opacity: 1; }
        100% { opacity: 0; }
    }

    .welcome-popup {
        background: transparent;
        max-width: 720px;
        width: 90%;
        padding: 30px 40px 35px;
        position: relative;
        text-align: center;
        pointer-events: auto;
        animation: slideUp 0.6s var(--ease);
        border-radius: 0;
        box-shadow: none;
        border: none;
    }

    @keyframes slideUp {
        from { transform: translateY(40px); opacity: 0; }
        to { transform: translateY(0); opacity: 1; }
    }

    .welcome-popup .popup-close-btn {
        position: absolute;
        top: 20px;
        right: 30px;
        background: transparent;
        border: none;
        color: rgba(255, 255, 255, 0.4);
        font-size: 1.4rem;
        cursor: pointer;
        width: 40px;
        height: 40px;
        border-radius: 50%;
        display: flex;
        align-items: center;
        justify-content: center;
        transition: all 0.3s ease;
        z-index: 5;
    }

    .welcome-popup .popup-close-btn:hover {
        color: #ffffff;
        transform: rotate(90deg);
    }

    .welcome-popup .welcome-title {
        font-family: var(--font-display);
        font-weight: 400;
        font-size: 2.6rem;
        color: #ffffff;
        margin: 0 0 12px;
        line-height: 1.2;
        letter-spacing: 0.5px;
    }

    .welcome-popup .welcome-title .highlight-name {
        color: var(--gold-light);
        font-style: italic;
        font-weight: 500;
    }

    .welcome-popup .welcome-subtitle {
        font-family: var(--font-body);
        font-size: 1rem;
        font-weight: 300;
        color: rgba(255, 255, 255, 0.85);
        margin: 0 0 8px;
        line-height: 1.7;
        letter-spacing: 0.2px;
    }

    .welcome-popup .welcome-divider {
        width: 46px;
        height: 1px;
        background: var(--gold-light);
        margin: 18px auto 20px;
    }

    .welcome-popup .welcome-message {
        font-family: var(--font-body);
        font-weight: 300;
        font-size: 0.95rem;
        color: rgba(255, 255, 255, 0.75);
        line-height: 1.8;
        margin-bottom: 20px;
        letter-spacing: 0.2px;
    }

    .welcome-popup .welcome-message .highlight-text {
        color: var(--gold-light);
        font-weight: 500;
    }

    .welcome-popup .welcome-message i {
        color: var(--gold-light);
        margin-right: 8px;
    }

    .welcome-popup .cookie-notice {
        background: rgba(255, 255, 255, 0.04);
        border-radius: var(--radius-sm);
        padding: 12px 18px;
        margin-bottom: 22px;
        font-size: 0.72rem;
        color: rgba(255, 255, 255, 0.4);
        line-height: 1.7;
        border: 1px solid rgba(255, 255, 255, 0.08);
        text-align: center;
    }

    .welcome-popup .cookie-notice i { color: rgba(255, 255, 255, 0.2); margin-right: 6px; }
    .welcome-popup .cookie-notice a { color: var(--gold-light); font-weight: 600; text-decoration: underline; }
    .welcome-popup .cookie-notice a:hover { color: #ffffff; }

    .welcome-popup .btn-welcome {
        display: inline-flex;
        align-items: center;
        gap: 10px;
        padding: 13px 44px;
        background: transparent;
        color: #ffffff;
        border: 1px solid rgba(255, 255, 255, 0.35);
        border-radius: 2px;
        font-family: var(--font-body);
        font-weight: 600;
        font-size: 0.78rem;
        letter-spacing: 0.14em;
        text-transform: uppercase;
        cursor: pointer;
        transition: all 0.3s ease;
        justify-content: center;
    }

    .welcome-popup .btn-welcome:hover {
        background: rgba(255, 255, 255, 0.08);
        border-color: var(--gold-light);
        color: var(--gold-light);
        gap: 14px;
    }

    .welcome-popup .brand-footer {
        margin-top: 20px;
        font-family: var(--font-body);
        font-size: 0.72rem;
        letter-spacing: 0.14em;
        text-transform: uppercase;
        color: rgba(255, 255, 255, 0.25);
    }
    .welcome-popup .brand-footer span { font-weight: 700; color: rgba(255, 255, 255, 0.4); }
    .welcome-popup .brand-footer i { color: var(--gold-light); }

    @media (max-width: 575.98px) {
        .welcome-popup { padding: 20px 18px 25px; max-width: 95%; }
        .welcome-popup .welcome-title { font-size: 1.7rem; }
        .welcome-popup .welcome-subtitle { font-size: 0.88rem; }
        .welcome-popup .welcome-message { font-size: 0.82rem; }
        .welcome-popup .btn-welcome { padding: 11px 30px; font-size: 0.7rem; }
        .welcome-popup .cookie-notice { font-size: 0.6rem; padding: 8px 12px; }
        .welcome-popup .popup-close-btn { top: 12px; right: 16px; font-size: 1.2rem; }
    }

    /* ============================================================
       HERO SECTION — foto penuh, judul serif tipis, gaya resor
       ============================================================ */
    .hero-home {
        background-color: #0d1712;
        background-repeat: no-repeat;
        background-position: center center;
        background-size: cover;
        padding: 0;
        position: relative;
        text-align: center;
        overflow: hidden;
        min-height: 640px;
        display: flex;
        align-items: center;
    }

    .hero-home .hero-bg-overlay {
        position: absolute;
        inset: 0;
        background: linear-gradient(180deg, rgba(10,16,13,0.72) 0%, rgba(10,16,13,0.45) 45%, rgba(10,16,13,0.82) 100%);
        z-index: 0;
        pointer-events: none;
    }

    .hero-home .hero-inner {
        max-width: 860px;
        margin: 0 auto;
        padding: 0 40px;
        position: relative;
        z-index: 1;
        width: 100%;
    }

    .hero-home h1 {
        font-family: var(--font-display);
        font-size: 3.6rem;
        font-weight: 600;
        color: #ffffff;
        letter-spacing: 0.5px;
        line-height: 1.2;
        margin: 0 0 1.1rem 0;
        text-align: center;
        text-shadow: 0 2px 6px rgba(0,0,0,0.35), 0 12px 34px rgba(0,0,0,0.45);
    }

    .hero-home h1 .highlight {
        font-style: italic;
        font-weight: 700;
        color: var(--gold-light);
        -webkit-text-fill-color: var(--gold-light);
        background: none;
    }

    .hero-home .lead {
        font-family: var(--font-body);
        font-size: 0.85rem;
        font-weight: 700;
        letter-spacing: 0.22em;
        text-transform: uppercase;
        color: #ffffff;
        max-width: 620px;
        line-height: 1.6;
        margin: 0 auto 2.4rem auto;
        text-align: center;
        text-shadow: 0 1px 4px rgba(0,0,0,0.4), 0 6px 18px rgba(0,0,0,0.4);
    }

    .hero-home .search-form { display: block; width: 100%; margin: 0 0 2.6rem 0; }

    .hero-home .search-row {
        display: flex;
        flex-direction: row;
        gap: 0;
        align-items: stretch;
        max-width: 560px;
        margin: 0 auto;
        border: 1px solid rgba(255,255,255,0.4);
    }

    .hero-home .search-input {
        flex: 1;
        padding: 0.95rem 1.4rem;
        font-size: 0.85rem;
        font-family: var(--font-body);
        border: none;
        border-radius: 0;
        outline: none;
        background-color: transparent;
        color: #ffffff;
        transition: all 0.3s ease;
        min-width: 0;
    }

    .hero-home .search-input::placeholder { color: rgba(255,255,255,0.7); }
    .hero-home .search-input:focus { background-color: rgba(255, 255, 255, 0.08); }

    .hero-home .search-btn {
        flex-shrink: 0;
        padding: 0.95rem 2rem;
        font-size: 0.75rem;
        font-family: var(--font-body);
        letter-spacing: 0.12em;
        text-transform: uppercase;
        background: var(--gold);
        color: #ffffff;
        border: none;
        border-radius: 0;
        cursor: pointer;
        font-weight: 700;
        transition: all 0.3s ease;
        white-space: nowrap;
    }

    .hero-home .search-btn:hover { background: var(--moss); }

    .hero-home .stats {
        display: flex;
        flex-direction: row;
        justify-content: center;
        gap: 3.5rem;
        padding-top: 1.8rem;
        border-top: 1px solid rgba(255,255,255,0.22);
        width: 100%;
        margin: 0;
    }

    .hero-home .stat-number {
        font-family: var(--font-display);
        font-size: 1.7rem;
        font-weight: 700;
        color: #ffffff;
        line-height: 1;
        margin-bottom: 5px;
        display: block;
        text-shadow: 0 2px 8px rgba(0,0,0,0.4);
    }

    .hero-home .stat-label {
        font-family: var(--font-body);
        font-size: 0.68rem;
        letter-spacing: 0.12em;
        text-transform: uppercase;
        color: rgba(255,255,255,0.9);
        font-weight: 700;
        display: block;
        text-shadow: 0 1px 4px rgba(0,0,0,0.4);
    }

    .hero-home .stat-label i { margin-right: 4px; color: var(--gold-light); }

    @media (max-width: 767.98px) {
        .hero-home { min-height: 480px !important; }
        .hero-home .hero-inner { padding: 0 20px !important; }
        .hero-home h1 { font-size: 2.1rem !important; }
        .hero-home .lead { font-size: 0.7rem !important; }
        .hero-home .search-row { flex-direction: column !important; max-width: 100% !important; border: none !important; gap: 8px !important; }
        .hero-home .search-input { border: 1px solid rgba(255,255,255,0.4) !important; width: 100% !important; }
        .hero-home .search-btn { width: 100% !important; }
        .hero-home .stats { gap: 1.6rem !important; flex-wrap: wrap !important; justify-content: center !important; }
        .hero-home .stat-number { font-size: 1.3rem !important; }
        .hero-home .stat-label { font-size: 0.62rem !important; }
    }

    @media (max-width: 575.98px) {
        .hero-home { min-height: 420px !important; }
        .hero-home h1 { font-size: 1.7rem !important; }
        .hero-home .lead { font-size: 0.65rem !important; }
        .hero-home .stat-number { font-size: 1.1rem !important; }
        .hero-home .search-input { font-size: 0.8rem !important; padding: 0.75rem 1.1rem !important; }
        .hero-home .search-btn { font-size: 0.7rem !important; padding: 0.75rem 1.4rem !important; }
    }

    /* ============================================================
       EYEBROW/HEADER umum untuk semua section (gaya "Welcome" Ayada)
       ============================================================ */
    .rekomendasi-label,
    .market-label,
    .estudo-umkm-eyebrow,
    .quick-access-label,
    .investment-promo-badge,
    .cursos-lf-eyebrow{
        display: inline-flex;
        align-items: center;
        gap: 8px;
        font-family: var(--font-body);
        font-weight: 700;
        font-size: 0.7rem;
        letter-spacing: 0.22em;
        text-transform: uppercase;
        color: var(--gold);
        background: none;
        padding: 0;
        border-radius: 0;
        margin-bottom: 14px;
    }

    /* ============================================================
       REKOMENDASI POSTINGAN
       ============================================================ */
    .rekomendasi-section {
        padding: 90px 0 80px;
        background: var(--sand);
        position: relative;
        overflow: hidden;
        border-bottom: 1px solid var(--line-soft);
    }

    .rekomendasi-section::before { content: none; }

    .rekomendasi-container {
        max-width: 1180px;
        margin: 0 auto;
        padding: 0 24px;
        position: relative;
        z-index: 1;
    }

    .rekomendasi-header {
        text-align: center;
        max-width: 640px;
        margin: 0 auto 44px;
        padding: 0 20px;
    }

    .rekomendasi-header h2 {
        font-family: var(--font-display);
        font-weight: 300;
        font-size: clamp(2rem, 3.5vw, 2.7rem);
        letter-spacing: 0.2px;
        text-transform: none;
        color: var(--ink);
        margin-bottom: 10px;
    }

    .rekomendasi-header h2 span {
        color: var(--moss);
        font-style: italic;
        font-weight: 400;
    }

    .rekomendasi-header p {
        color: var(--ink-soft);
        font-size: 15px;
        font-weight: 400;
        font-family: var(--font-body);
        margin-bottom: 22px;
    }

    .rekomendasi-header .rekomendasi-line {
        width: 40px;
        height: 1px;
        margin: 0 auto;
        border-radius: 0;
        background: var(--gold);
    }

    .rekomendasi-tabs {
        display: flex;
        gap: 30px;
        border-bottom: 1px solid var(--line-soft);
        padding-bottom: 14px;
        flex-wrap: wrap;
        justify-content: center;
        margin-top: 26px;
    }

    .rekomendasi-tabs button {
        background: none;
        border: none;
        color: var(--ink-soft);
        font-size: 11.5px;
        font-weight: 600;
        letter-spacing: 0.14em;
        text-transform: uppercase;
        cursor: pointer;
        padding: 0 0 8px;
        position: relative;
        transition: color 0.25s ease;
        font-family: var(--font-body);
    }

    .rekomendasi-tabs button::after {
        content: '';
        position: absolute;
        left: 0; bottom: -15px;
        width: 100%; height: 1px;
        background: var(--gold);
        transform: scaleX(0);
        transition: transform 0.25s ease;
    }

    .rekomendasi-tabs button.active { color: var(--ink); }
    .rekomendasi-tabs button.active::after { transform: scaleX(1); }
    .rekomendasi-tabs button:hover { color: var(--moss); }

    /* ------------------------------------------------------------
       GRID GALERI — sekarang berupa STRIP GESER OTOMATIS.
       Kartu berjajar horizontal (flex, overflow-x auto) dan
       digeser otomatis lewat JS (auto-scroll loop, pause on hover).
       ------------------------------------------------------------ */
    .rekomendasi-editorial-wrapper { margin-top: 36px; }

    .rekomendasi-masonry {
        display: flex;
        flex-wrap: nowrap;
        gap: 18px;
        overflow-x: auto;
        scroll-behavior: auto;
        padding-bottom: 4px;
        scrollbar-width: none;
        -ms-overflow-style: none;
        cursor: grab;
    }
    .rekomendasi-masonry::-webkit-scrollbar { display: none; }
    .rekomendasi-masonry.is-dragging { cursor: grabbing; scroll-behavior: auto; }

    .rekomendasi-card {
        position: relative;
        display: block;
        flex: 0 0 240px;
        width: 240px;
        aspect-ratio: 3 / 4;
        margin: 0;
        border-radius: var(--radius-sm);
        overflow: hidden;
        cursor: pointer;
        background: var(--sand-deep);
        border: 1px solid var(--line-soft);
        text-decoration: none !important;
        box-shadow: none;
        transition: transform 0.5s var(--ease), box-shadow 0.5s var(--ease),
                    opacity 0.8s var(--ease), filter 0.8s var(--ease);
    }
    .rekomendasi-card:hover { transform: translateY(-5px); box-shadow: var(--shadow-soft); }

    .rekomendasi-card img {
        width: 100%; height: 100%; display: block;
        object-fit: cover;
        transition: transform 0.7s var(--ease);
        filter: saturate(0.9);
    }
    .rekomendasi-card:hover img { transform: scale(1.05); }

    .rekomendasi-card::after {
        content: '';
        position: absolute; inset: 0;
        background: linear-gradient(180deg, rgba(20,28,24,0) 45%, rgba(20,28,24,0.88) 100%);
    }

    .rekomendasi-card-category {
        position: absolute; top: 14px; left: 16px; z-index: 1;
        color: var(--gold-light); font-family: var(--font-body); font-weight: 700;
        font-size: 9.5px; letter-spacing: 0.16em; text-transform: uppercase;
        text-shadow: 0 1px 6px rgba(0,0,0,0.5);
    }

    .rekomendasi-card-label {
        position: absolute; left: 18px; right: 18px; bottom: 16px; z-index: 1;
        color: #ffffff; font-family: var(--font-display); font-style: italic; font-weight: 400;
        font-size: 17px; line-height: 1.3;
        display: -webkit-box; -webkit-line-clamp: 3; -webkit-box-orient: vertical; overflow: hidden;
    }

    .rekomendasi-controls { display: flex; justify-content: center; margin-top: 40px; }

    .rekomendasi-btn-ver-tudo {
        background: transparent;
        color: var(--ink);
        border: 1px solid var(--ink);
        border-radius: 2px;
        padding: 11px 30px;
        font-size: 11.5px;
        font-weight: 700;
        letter-spacing: 0.14em;
        text-transform: uppercase;
        cursor: pointer;
        transition: all 0.25s ease;
        font-family: var(--font-body);
        text-decoration: none;
        display: inline-flex;
        align-items: center;
        gap: 8px;
    }
    .rekomendasi-btn-ver-tudo:hover { background: var(--ink); color: #fff; gap: 12px; text-decoration: none; }

    /* ============================================================
       MARKETPLACE FEATURED
       ============================================================ */
    .market-featured-section {
        padding: 90px 0 80px;
        background: var(--white);
        position: relative;
        overflow: hidden;
        border-bottom: 1px solid var(--line-soft);
    }
    .market-featured-section::before { content: none; }

    .market-featured-header { text-align: center; max-width: 640px; margin: 0 auto 48px; padding: 0 20px; }

    .market-title {
        font-family: var(--font-display);
        font-weight: 300;
        font-size: clamp(1.9rem, 3.6vw, 2.6rem);
        color: var(--ink);
        line-height: 1.15;
        margin: 0 0 10px;
    }
    .market-title span { font-style: italic; font-weight: 400; color: var(--moss); }

    .market-sub { font-family: var(--font-body); font-size: 0.95rem; color: var(--ink-soft); max-width: 480px; margin: 0 auto 22px; }
    .market-line { width: 40px; height: 1px; margin: 0 auto; background: var(--gold); border-radius: 0; }

    .market-showcase-wrapper { position: relative; max-width: 1200px; margin: 0 auto; padding: 0 50px; }
    .market-showcase-stage { overflow: hidden; padding: 20px 0 30px; }
    .market-showcase-track { display: flex; gap: 24px; transition: transform 0.6s var(--ease); will-change: transform; }

    .market-card {
        flex: 0 0 260px;
        background: var(--white);
        border-radius: var(--radius-sm);
        overflow: hidden;
        text-decoration: none;
        color: inherit;
        border: 1px solid var(--line-soft);
        box-shadow: none;
        transition: all 0.5s var(--ease);
    }
    .market-card:hover { transform: translateY(-6px); box-shadow: var(--shadow-soft); border-color: var(--gold); }

    .market-card-image { position: relative; width: 100%; height: 200px; overflow: hidden; background: var(--sand); }
    .market-card-image img { width: 100%; height: 100%; object-fit: cover; transition: transform 0.7s var(--ease); filter: saturate(0.9); }
    .market-card:hover .market-card-image img { transform: scale(1.06); }
    .market-card-placeholder {
        width: 100%; height: 100%; display: flex; align-items: center; justify-content: center;
        background: var(--sand); font-size: 2.6rem; color: var(--gold-light);
    }
    .market-card-badge {
        position: absolute; top: 14px; left: 14px;
        background: none; color: #ffffff;
        font-size: 9px; font-weight: 700; text-transform: uppercase; letter-spacing: 0.14em;
        padding: 0; border-radius: 0;
        display: flex; align-items: center; gap: 5px;
        text-shadow: 0 1px 6px rgba(0,0,0,0.5);
    }
    .market-card-badge i { color: var(--gold-light); }
    .market-card-price-tag {
        position: absolute; bottom: 14px; right: 14px;
        background: rgba(255,255,255,0.94); color: var(--ink);
        font-weight: 700; font-size: 13px; padding: 6px 14px; border-radius: 2px;
        font-family: var(--font-body);
    }
    .market-card-body { padding: 20px 20px 22px; }
    .market-card-title {
        font-family: var(--font-display); font-size: 17px; font-weight: 400; font-style: italic; color: var(--ink);
        margin: 0 0 12px; line-height: 1.3;
        display: -webkit-box; -webkit-line-clamp: 2; -webkit-box-orient: vertical; overflow: hidden;
    }
    .market-card-seller { display: flex; align-items: center; gap: 8px; font-size: 11.5px; letter-spacing: 0.02em; color: var(--ink-soft); margin-bottom: 16px; }
    .market-seller-avatar {
        width: 22px; height: 22px; border-radius: 50%; background: var(--sand-deep);
        display: flex; align-items: center; justify-content: center; font-weight: 700; font-size: 10px; color: var(--ink);
    }
    .market-card-footer { display: flex; align-items: center; justify-content: space-between; border-top: 1px solid var(--line-soft); padding-top: 14px; }
    .market-card-cta { font-family: var(--font-body); font-weight: 700; font-size: 10.5px; letter-spacing: 0.14em; text-transform: uppercase; color: var(--gold); }
    .market-card-arrow { color: var(--gold); transition: transform 0.3s ease; }
    .market-card:hover .market-card-arrow { transform: translateX(6px); }

    .market-nav-btn {
        position: absolute; top: 50%; transform: translateY(-50%);
        width: 40px; height: 40px; border-radius: 50%;
        background: #ffffff; border: 1px solid var(--line-soft); color: var(--ink);
        font-size: 0.9rem; cursor: pointer;
        transition: all 0.3s ease; z-index: 5;
        display: flex; align-items: center; justify-content: center;
    }
    .market-nav-btn:hover { background: var(--moss); color: #ffffff; border-color: var(--moss); }
    .market-nav-btn.prev { left: 6px; }
    .market-nav-btn.next { right: 6px; }
    .market-nav-btn:disabled { opacity: 0.3; cursor: not-allowed; transform: translateY(-50%) scale(0.95); }

    .market-view-all { text-align: center; margin-top: 48px; }
    .market-view-all-link {
        display: inline-flex; align-items: center; gap: 8px;
        padding: 12px 32px; border: 1px solid var(--ink); border-radius: 2px;
        color: var(--ink); text-decoration: none; font-weight: 700; font-size: 11.5px;
        letter-spacing: 0.14em; text-transform: uppercase; transition: all 0.3s ease; background: transparent;
    }
    .market-view-all-link:hover { background: var(--ink); color: #ffffff; gap: 14px; }

    /* ============================================================
       LOST & FOUND — gaya "Apologia Católica": panel gelap, tab
       kategori, strip foto geser dengan overlay gelap & label
       besar bold di pojok kiri-bawah, panah navigasi bulat kecil,
       tombol emas solid di bawahnya.
       ============================================================ */
    .cursos-lf-section{ padding: 50px 0 54px; background: var(--ink); position: relative; overflow: hidden; }
    .cursos-lf-section::before, .cursos-lf-section::after{ content: none; }

    .cursos-lf-container{ max-width: 1300px; margin: 0 auto; padding: 0 24px; position: relative; z-index: 1; }

    .cursos-lf-header { max-width: 640px; margin: 0 0 18px; padding: 0; text-align: left; }
    .cursos-lf-header-text { max-width: 620px; }
    .cursos-lf-eyebrow{ display:none; }
    .cursos-lf-header-title {
        font-family: var(--font-body); font-weight: 800; font-size: clamp(1.5rem, 2.6vw, 1.9rem);
        color: #ffffff; line-height: 1.2; margin: 0 0 8px; text-transform: uppercase; letter-spacing: 0.02em;
    }
    .cursos-lf-header-title span { color: #ffffff; font-style: normal; font-weight: 800; }
    .cursos-lf-header-sub { font-family: var(--font-body); font-size: 0.85rem; color: rgba(255,255,255,0.5); max-width: 480px; margin: 0; }
    .cursos-lf-header-line{ display:none; }
    .cursos-lf-header-cta{ display:none; }

    /* Tabs filter status */
    .cursos-lf-tabs{
        display:flex; gap: 26px; margin: 14px 0 20px; flex-wrap: wrap;
    }
    .cursos-lf-tabs button{
        background:none; border:none; cursor:pointer; padding: 0 0 6px;
        font-family: var(--font-body); font-weight:700; font-size: 11px; letter-spacing:.1em; text-transform:uppercase;
        color: rgba(255,255,255,0.45); border-bottom: 2px solid transparent; transition: all .25s ease;
    }
    .cursos-lf-tabs button.active, .cursos-lf-tabs button:hover{ color: var(--gold-light); border-bottom-color: var(--gold-light); }

    /* Strip kartu geser horizontal (auto-scroll via JS) */
    .cursos-lf-wall{
        display: flex; gap: 18px; overflow-x: auto; scroll-behavior: auto;
        padding-bottom: 6px; scrollbar-width: none; cursor: grab;
    }
    .cursos-lf-wall::-webkit-scrollbar{ display:none; }
    .cursos-lf-wall.is-dragging { cursor: grabbing; }

    .cursos-lf-card {
        position: relative; flex: 0 0 auto; width: 210px; aspect-ratio: 3/2.5;
        display: block; border-radius: 4px; overflow: hidden;
        text-decoration: none !important; color: inherit; background: #12180f;
        transition: transform .4s var(--ease), opacity 0.8s var(--ease), filter 0.8s var(--ease);
    }
    .cursos-lf-card:hover { transform: translateY(-4px); }

    .cursos-lf-card-punch{ display: none; }

    .cursos-lf-card-media{ position: absolute; inset: 0; width: 100%; height: 100%; overflow: hidden; background: #1a2118; }
    .cursos-lf-card-media img{ width:100%; height:100%; object-fit:cover; filter: grayscale(0.55) contrast(1.05); transition: transform .7s var(--ease); }
    .cursos-lf-card:hover .cursos-lf-card-media img{ transform: scale(1.06); }
    .cursos-lf-photo-placeholder{
        position:absolute; inset:0; display:flex; align-items:center; justify-content:center;
        font-size:1.8rem; color: rgba(255,255,255,0.25); background: #1a2118;
    }
    .cursos-lf-card::after{
        content:''; position:absolute; inset:0;
        background: linear-gradient(180deg, rgba(10,14,10,0) 40%, rgba(10,14,10,0.92) 100%);
    }

    .cursos-lf-status-chip{
        position:absolute; top:12px; right:12px; z-index: 3; font-family: var(--font-body); font-weight:700;
        font-size:8.5px; text-transform:uppercase; letter-spacing:.1em; padding:5px 10px; border-radius:2px;
        color:#ffffff; background: rgba(184,92,74,0.9);
    }
    .cursos-lf-status-chip.found{ background: rgba(63,93,78,0.92); }

    .cursos-lf-body{ position:absolute; left:16px; right:16px; bottom:16px; z-index: 2; }
    .cursos-lf-kicker{ display:none; }
    .cursos-lf-title{
        font-family: var(--font-body); font-weight: 800; font-style: normal; font-size: 0.95rem;
        letter-spacing: 0.03em; text-transform: uppercase; line-height: 1.3; margin: 0 0 6px; color: var(--gold-light);
        display: -webkit-box; -webkit-line-clamp: 2; -webkit-box-orient: vertical; overflow: hidden;
    }
    .cursos-lf-meta{ list-style:none; margin: 0; padding: 0; font-family: var(--font-body); font-size: .7rem; color: rgba(255,255,255,0.55); }
    .cursos-lf-meta li{ display:flex; align-items:center; gap:6px; margin-bottom: 3px; }
    .cursos-lf-meta li i{ color: rgba(255,255,255,0.4); width:11px; font-size: .68rem; }

    /* Panah navigasi bulat kecil, di kiri bawah seperti foto */
    .cursos-lf-controls { display: flex; align-items: center; gap: 18px; margin-top: 18px; }
    .cursos-lf-nav-btn{
        width: 36px; height: 36px; border-radius: 50%; background: rgba(255,255,255,0.06);
        border: 1px solid rgba(255,255,255,0.15); color: rgba(255,255,255,0.7);
        display:flex; align-items:center; justify-content:center; cursor:pointer; font-size: .78rem;
        transition: all .25s ease;
    }
    .cursos-lf-nav-btn:hover{ background: var(--gold); border-color: var(--gold); color: #fff; }
    .cursos-lf-controls .rekomendasi-btn-ver-tudo{
        background: var(--gold); border-color: var(--gold); color: #ffffff; border-radius: 30px; padding: 10px 26px;
    }
    .cursos-lf-controls .rekomendasi-btn-ver-tudo:hover{ background: var(--gold-light); border-color: var(--gold-light); color: var(--ink); }

    @media (max-width: 767.98px){
        .cursos-lf-section { padding: 36px 0 40px; }
        .cursos-lf-card{ width: 160px; aspect-ratio: 3/2.3; }
        .cursos-lf-title { font-size: .82rem; }
    }

    /* ============================================================
       UMKM — sekarang berupa STRIP GESER OTOMATIS (bukan grid statis)
       agar kartu bisa berjalan menyamping sendiri seperti carousel.
       ============================================================ */
    .estudo-umkm-section{ padding: 80px 0 84px; background: var(--white); }
    .estudo-umkm-container{ max-width: 1300px; margin: 0 auto; padding: 0 24px; }
    .estudo-umkm-header-row{ display:flex; align-items:flex-end; justify-content:space-between; gap: 20px; margin-bottom: 26px; flex-wrap: wrap; }

    .estudo-umkm-title{
        font-family: var(--font-body); font-weight:800; font-size: clamp(1.5rem, 2.6vw, 1.9rem);
        color: var(--ink); margin:0 0 8px; line-height:1.2; text-transform: uppercase; letter-spacing: 0.02em;
    }
    .estudo-umkm-title span{ font-style: normal; font-weight:800; color: var(--ink); }
    .estudo-umkm-sub{ font-family: var(--font-body); color: var(--ink-soft); font-size:.85rem; margin:0; max-width: 440px; }
    .estudo-umkm-viewall{
        flex-shrink:0; font-family: var(--font-body); font-weight:700; font-size:.72rem; letter-spacing: .1em; text-transform: uppercase;
        color: var(--gold); text-decoration:none !important; display:inline-flex; align-items:center; gap:6px;
        padding-bottom: 2px; border-bottom: none; transition: gap .3s ease;
    }
    .estudo-umkm-viewall:hover{ gap:12px; color: var(--moss); text-decoration:none !important; }

    /* strip geser, kartu ukuran tetap */
    .estudo-umkm-grid{
        display: flex;
        flex-wrap: nowrap;
        overflow-x: auto;
        scroll-behavior: auto;
        gap: 18px;
        padding-bottom: 4px;
        scrollbar-width: none;
        -ms-overflow-style: none;
        cursor: grab;
    }
    .estudo-umkm-grid::-webkit-scrollbar { display: none; }
    .estudo-umkm-grid.is-dragging { cursor: grabbing; }

    .estudo-umkm-card{
        position:relative; display:block; overflow:hidden;
        flex: 0 0 230px; width: 230px; aspect-ratio: 1/1;
        text-decoration:none !important; background: var(--sand-deep);
        border-radius: 4px;
        box-shadow: none;
        transition: transform .4s var(--ease), opacity 0.8s var(--ease), filter 0.8s var(--ease);
    }
    .estudo-umkm-card:hover{ transform: translateY(-5px); }

    .estudo-umkm-card-media{ position: absolute; inset: 0; width: 100%; height: 100%; background: var(--sand-deep); overflow: hidden; }
    .estudo-umkm-card-media img{ width:100%; height:100%; object-fit:cover; transition: transform .8s var(--ease); }
    .estudo-umkm-card:hover .estudo-umkm-card-media img{ transform: scale(1.08); }
    .estudo-umkm-card-placeholder{
        position:absolute; inset:0; display:flex; align-items:center; justify-content:center;
        font-size:1.8rem; color: var(--gold); background: var(--sand-deep);
    }
    .estudo-umkm-card::after{
        content: ''; position: absolute; inset: 0;
        background: linear-gradient(180deg, rgba(20,28,24,0) 45%, rgba(20,28,24,0.85) 100%);
    }

    /* lencana kategori kecil pojok kanan-atas */
    .estudo-umkm-card-badge{
        position:absolute; top: 12px; right: 12px; z-index:2;
        width: 30px; height: 30px; border-radius: 50%;
        background: rgba(255,255,255,0.9); color: var(--gold);
        display:flex; align-items:center; justify-content:center; font-size: .8rem;
    }

    .estudo-umkm-card-content{ position: absolute; left: 16px; right: 16px; bottom: 14px; z-index: 2; }
    .estudo-umkm-card-kategori{ display:none; }
    .estudo-umkm-card-title{
        font-family: var(--font-body); font-weight:800; font-style: normal; font-size: 0.92rem; color: #ffffff;
        text-transform: uppercase; letter-spacing: 0.02em;
        margin:0 0 4px; line-height:1.25;
        display:-webkit-box; -webkit-line-clamp:1; -webkit-box-orient:vertical; overflow:hidden;
    }
    .estudo-umkm-card-desc{
        font-family: var(--font-body); font-size: 10.5px; color: rgba(255,255,255,0.75); line-height:1.4; margin: 0;
        display:-webkit-box; -webkit-line-clamp:2; -webkit-box-orient:vertical; overflow:hidden;
    }
    .estudo-umkm-card-link{ display:none; }

    @media (max-width: 575.98px){
        .estudo-umkm-header-row{ flex-direction:column; align-items:flex-start; }
        .estudo-umkm-card{ flex-basis: 170px; width: 170px; }
        .estudo-umkm-card-title{ font-size: .76rem; }
    }

    /* ============================================================
       ANIMASI SCROLL-REVEAL — muncul dari bawah / kiri / kanan
       dengan efek blur, satu per satu (staggered via JS)
       ============================================================ */
    .reveal-up, .reveal-left, .reveal-right {
        opacity: 0;
        filter: blur(10px);
        transition-property: opacity, transform, filter;
        transition-duration: 0.9s;
        transition-timing-function: var(--ease);
    }
    .reveal-up { transform: translateY(46px); }
    .reveal-left { transform: translateX(-56px); }
    .reveal-right { transform: translateX(56px); }

    .reveal-up.in-view,
    .reveal-left.in-view,
    .reveal-right.in-view {
        opacity: 1;
        filter: blur(0);
        transform: translate(0, 0);
    }

    @media (prefers-reduced-motion: reduce){
        .reveal-up, .reveal-left, .reveal-right { opacity: 1; filter: none; transform: none; transition: none; }
    }

    /* ============================================================
       MENU CARDS - QUICK ACCESS (gaya editorial resor: gambar penuh,
       judul serif miring, garis emas tipis — samakan dengan card
       lain terinspirasi Ayada Maldives)
       ============================================================ */
    .quick-access-section { padding: 90px 0 70px; background: var(--sand); position: relative; }
    .quick-access-header { text-align: center; max-width: 640px; margin: 0 auto 50px; padding: 0 20px; }

    .quick-access-title {
        font-family: var(--font-display); font-weight: 300; font-size: clamp(1.9rem, 3.6vw, 2.6rem);
        color: var(--ink); line-height: 1.15; margin: 0 0 10px;
    }
    .quick-access-title span { font-style: italic; font-weight: 400; color: var(--moss); }
    .quick-access-sub { font-family: var(--font-body); font-size: 0.95rem; color: var(--ink-soft); max-width: 480px; margin: 0 auto 22px; }
    .quick-access-line { width: 40px; height: 1px; margin: 0 auto; background: var(--gold); border-radius: 0; }

    /* Bento mosaic ala galeri Ayada: satu kartu besar (News) jadi
       sorotan, kartu lain mengisi ruang di sekelilingnya dalam grid rapat. */
    .menu-grid-container { max-width: 1200px; margin: 0 auto; padding: 0 24px; }
    .menu-bento-grid {
        display: grid;
        grid-template-columns: repeat(4, 1fr);
        grid-auto-rows: 155px;
        grid-auto-flow: dense;
        gap: 18px;
    }
    .menu-bento-grid .menu-card:nth-child(1) { grid-column: span 2; grid-row: span 2; }
    .menu-bento-grid .menu-card:nth-child(5) { grid-row: span 2; }
    .menu-bento-grid .menu-card:nth-child(7) { grid-column: span 2; }

    .menu-card {
        display: flex !important; flex-direction: column !important; justify-content: flex-end;
        position: relative;
        width: 100%; height: 100%;
        background: var(--moss-deep) !important;
        border-radius: var(--radius-sm);
        border: 1px solid var(--line-soft) !important;
        overflow: hidden;
        transition: transform 0.5s var(--ease), box-shadow 0.5s var(--ease);
        text-decoration: none !important; color: inherit !important; cursor: pointer;
        box-shadow: none;
        padding: 0;
    }

    /* lapisan warna/gradasi pengganti foto, senada dengan palet resor */
    .menu-card::before {
        content: '';
        position: absolute; inset: 0;
        background:
            radial-gradient(120% 90% at 20% 15%, rgba(176,141,87,0.35) 0%, rgba(176,141,87,0) 55%),
            linear-gradient(165deg, var(--moss) 0%, var(--moss-deep) 55%, var(--ink) 100%);
        z-index: 0;
        transition: transform 0.7s var(--ease);
    }
    .menu-card::after {
        content: '';
        position: absolute; inset: 0;
        background: linear-gradient(180deg, rgba(20,28,24,0) 35%, rgba(20,28,24,0.78) 100%);
        z-index: 1;
    }

    .menu-card:hover {
        transform: translateY(-6px);
        border-color: var(--gold) !important;
        box-shadow: var(--shadow-soft);
        text-decoration: none !important;
    }
    .menu-card:hover::before { transform: scale(1.06); }

    .menu-card .menu-icon {
        position: absolute; top: 20px; left: 20px; z-index: 2;
        width: auto; padding: 0; display: flex; justify-content: flex-start; align-items: center;
        background: none; border: none; min-height: 0;
        transition: none;
    }
    .menu-card .menu-icon i { font-size: 1.3rem; color: var(--gold-light); transition: all 0.4s ease; }
    .menu-card:hover .menu-icon i { transform: scale(1.08); color: #ffffff; }
    .menu-card .menu-icon .icon-bg { display: none; }

    .menu-card .menu-body {
        padding: 1.2rem 1.3rem 1.5rem !important; z-index: 2; position: relative;
        flex: none; display: flex !important; flex-direction: column !important;
        align-items: flex-start; text-align: left; width: 100%;
    }
    .menu-card .menu-body h5 {
        font-family: var(--font-display) !important; font-size: 1.25rem !important; font-weight: 400 !important;
        font-style: italic; margin: 0 0 0.3rem 0 !important; color: #ffffff !important; line-height: 1.25 !important;
    }
    .menu-card .menu-body p { color: rgba(255,255,255,0.68) !important; margin: 0 0 0.85rem 0 !important; font-size: 0.78rem !important; line-height: 1.35 !important; }
    .menu-card .menu-body .menu-count {
        display: inline-flex; align-items: center; gap: 6px; background: transparent;
        color: var(--gold-light); font-size: 0.66rem; font-weight: 700; letter-spacing: 0.1em; text-transform: uppercase;
        padding: 0 0 4px; border-radius: 0; transition: all 0.3s ease; margin-top: 0;
        border-bottom: 1px solid rgba(217,194,155,0.4);
    }
    .menu-card:hover .menu-body .menu-count { color: #ffffff; border-bottom-color: #ffffff; gap: 10px; }

    .menu-bento-grid .menu-card:nth-child(1) .menu-body { padding: 1.6rem 1.8rem 2rem !important; }
    .menu-bento-grid .menu-card:nth-child(1) .menu-body h5 { font-size: 1.9rem !important; }
    .menu-bento-grid .menu-card:nth-child(1) .menu-body p { font-size: 0.88rem !important; }
    .menu-bento-grid .menu-card:nth-child(1) .menu-icon { top: 28px; left: 28px; }
    .menu-bento-grid .menu-card:nth-child(1) .menu-icon i { font-size: 1.8rem; }

    /* ============================================================
       INVESTMENT PROMO
       ============================================================ */
    .investment-promo-section {
        padding: 100px 0 100px;
        background: var(--ink);
        position: relative; overflow: hidden;
    }
    .investment-promo-section::before { content: none; }
    .investment-promo-section::after { content: none; }

    .investment-promo-inner { max-width: 820px; margin: 0 auto; padding: 0 24px; text-align: center; position: relative; z-index: 1; }

    .investment-promo-title {
        font-family: var(--font-display); font-weight: 300; font-size: clamp(2.1rem, 4vw, 3rem);
        color: #ffffff; line-height: 1.2; margin: 0 0 18px;
    }
    .investment-promo-title span { color: var(--gold-light); font-style: italic; font-weight: 400; }

    .investment-promo-desc {
        font-family: var(--font-body); font-weight: 300; font-size: 1.02rem; color: rgba(255, 255, 255, 0.65);
        max-width: 560px; margin: 0 auto 34px; line-height: 1.8;
    }

    .investment-promo-stats { display: flex; justify-content: center; gap: 3.2rem; margin-bottom: 40px; }
    .investment-promo-stats .stat-item { text-align: center; }
    .investment-promo-stats .stat-number {
        display: block; font-family: var(--font-display); font-size: 1.8rem; font-weight: 400; color: var(--gold-light); line-height: 1.2;
    }
    .investment-promo-stats .stat-label {
        font-family: var(--font-body); font-size: 0.68rem; letter-spacing: 0.1em; text-transform: uppercase; color: rgba(255, 255, 255, 0.4);
    }

    .investment-promo-btn {
        display: inline-flex; align-items: center; gap: 10px; padding: 15px 42px;
        background: transparent; color: #ffffff !important; text-decoration: none !important;
        border: 1px solid rgba(255,255,255,0.5); border-radius: 2px;
        font-weight: 700; font-size: 0.78rem; letter-spacing: 0.14em; text-transform: uppercase;
        transition: all 0.3s ease; box-shadow: none; cursor: pointer;
    }
    .investment-promo-btn:hover {
        background: var(--gold); border-color: var(--gold); gap: 16px; text-decoration: none !important; color: #ffffff !important;
    }
    .investment-promo-btn i { font-size: 1rem; transition: transform 0.3s ease; }
    .investment-promo-btn:hover i { transform: translateX(4px); }

    /* ============================================ */
    /* RESET & BASE */
    /* ============================================ */
    * { margin: 0; padding: 0; box-sizing: border-box; }

    body {
        font-family: var(--font-body);
        background: var(--white);
        color: var(--ink);
        line-height: 1.6;
    }

    a { text-decoration: none; color: inherit; }
    img { max-width: 100%; height: auto; display: block; }

    /* ============================================ */
    /* RESPONSIVE */
    /* ============================================ */
    @media (max-width: 991.98px) {
        .investment-promo-stats { gap: 1.5rem; }
        .investment-promo-stats .stat-number { font-size: 1.5rem; }
        .rekomendasi-tabs { gap: 18px; overflow-x: auto; white-space: nowrap; flex-wrap: nowrap; }
        .rekomendasi-section { padding: 60px 0 50px; }
        .menu-bento-grid { grid-auto-rows: 130px !important; }
    }

    @media (max-width: 767.98px) {
        .market-showcase-wrapper { padding: 0 14px; }
        .market-card { flex: 0 0 200px; }
        .market-card-image { height: 160px; }
        .market-nav-btn { width: 34px; height: 34px; font-size: 0.8rem; }
        .investment-promo-title { font-size: 1.8rem !important; }
        .investment-promo-desc { font-size: 0.92rem !important; }
        .investment-promo-stats { flex-wrap: wrap; gap: 1rem; }
        .investment-promo-stats .stat-number { font-size: 1.3rem; }
        .investment-promo-btn { padding: 13px 28px; font-size: 0.72rem; }
        .rekomendasi-featured { grid-template-columns: 1fr; }
        .rekomendasi-featured-media { min-height: 220px; }
        .rekomendasi-featured-content { padding: 30px 26px; }
        .rekomendasi-card { flex-basis: 190px; width: 190px; }
        .rekomendasi-section { padding: 50px 0 40px; }
        .menu-bento-grid { grid-template-columns: repeat(2, 1fr) !important; grid-auto-rows: 150px !important; }
        .menu-bento-grid .menu-card:nth-child(1) { grid-column: span 2 !important; grid-row: span 1 !important; }
    }

    @media (max-width: 575.98px) {
        .investment-promo-title { font-size: 1.5rem !important; }
        .investment-promo-desc { font-size: 0.85rem !important; }
        .investment-promo-stats .stat-number { font-size: 1.15rem; }
        .investment-promo-btn { padding: 12px 24px; font-size: 0.68rem; width: 100%; justify-content: center; }
        .quick-access-title { font-size: 1.5rem !important; }
        .rekomendasi-tabs button { font-size: 10px; letter-spacing: 0.08em; }
        .rekomendasi-section { padding: 40px 0 30px; }
        .rekomendasi-card { flex-basis: 165px; width: 165px; }
        .menu-bento-grid { grid-template-columns: 1fr !important; grid-auto-rows: 190px !important; }
        .menu-bento-grid .menu-card:nth-child(1) { grid-column: span 1 !important; }
    }

    </style>
</head>
<body>

<!-- ============================================ -->
<!-- WELCOME POPUP - BACKGROUND HITAM 95% -->
<!-- ============================================ -->
<?php if ($show_welcome): ?>
<div class="welcome-popup-overlay active" id="welcomePopupOverlay">
    <div class="welcome-popup" id="welcomePopup">
        <button class="popup-close-btn" id="welcomeCloseBtn" aria-label="Tutup">
            <i class="fas fa-times"></i>
        </button>
        
        <div class="welcome-title">
            JELAJAH INDONESIA BERSAMA <span class="highlight-name"><?php echo htmlspecialchars($user_name); ?></span>
        </div>
        
        <div class="welcome-subtitle">
            Selamat datang di Indonesia, jelajahi dengan leluasa dan nikmati perjalanan yang nyaman dan berkesan.
        </div>
        
        <div class="welcome-divider"></div>
        
        <p class="welcome-message">
            <i class="fas fa-map-pin"></i> 
            Jelajahi Batam dengan leluasa dan nikmati perjalanan yang nyaman dan berkesan bersama 
            <span class="highlight-text">VISIT Batam</span>.
        </p>

        <div class="cookie-notice">
            <i class="fas fa-cookie"></i>
            Situs web ini menggunakan cookie untuk meningkatkan pengalaman browsing Anda. Dengan terus menggunakan situs ini, Anda menyetujui penggunaan cookie oleh kami.
            <a href="https://www.maiainternational.com/terms-and-conditions" target="_blank">Pelajari lebih lanjut di sini</a>
        </div>

        <button class="btn-welcome" id="welcomeUnderstandBtn">
            Saya mengerti <i class="fas fa-arrow-right"></i>
        </button>

        <div class="brand-footer">
            <i class="fas fa-heart"></i> <span>MaiA</span>
        </div>
    </div>
</div>
<?php endif; ?>

<!-- ============================================ -->
<!-- HERO SECTION -->
<!-- ============================================ -->
<section class="hero-home" style="background-image: url('<?php echo SITE_BASE; ?>/images/foto_1.jpg');">
    <div class="hero-bg-overlay"></div>
    <div class="hero-inner">
        <h1>Discover Batam<br>With <span class="highlight">VISIT</span></h1>
        <p class="lead">Portal Informasi, Bisnis, Marketplace dan UMKM Kota Batam</p>

        <form action="search.php" method="GET" class="search-form">
            <div class="search-row">
                <input type="text" name="keyword" class="search-input" placeholder="Cari berita, event, kuliner, bisnis...">
                <button type="submit" class="search-btn">
                    <i class="fas fa-search"></i> Cari
                </button>
            </div>
        </form>

        <div class="stats">
            <div class="stat-item">
                <span class="stat-number"><?php echo number_format($total_news + $total_events + $total_guides); ?>+</span>
                <span class="stat-label"><i class="fas fa-file-alt"></i> Konten & Event</span>
            </div>
            <div class="stat-item">
                <span class="stat-number"><?php echo number_format($total_business + $total_marketplace); ?>+</span>
                <span class="stat-label"><i class="fas fa-building"></i> Bisnis & Marketplace</span>
            </div>
            <div class="stat-item">
                <span class="stat-number"><?php echo number_format($total_umkm); ?>+</span>
                <span class="stat-label"><i class="fas fa-store"></i> UMKM Brand</span>
            </div>
        </div>
    </div>
</section>

<!-- ============================================ -->
<!-- UMKM -> STRIP GESER OTOMATIS -->
<!-- ============================================ -->
<?php if (count($featured_umkm) > 0): ?>
<section class="estudo-umkm-section">
    <div class="estudo-umkm-container">
        <div class="estudo-umkm-header-row">
            <div>
                <span class="estudo-umkm-eyebrow"><i class="fas fa-hand-holding-heart"></i> UMKM Center</span>
                <h2 class="estudo-umkm-title">UMKM <span>Pilihan</span></h2>
                <p class="estudo-umkm-sub">Dukung produk lokal dan brand unggulan Batam</p>
            </div>
            <a href="umkm/index.php" class="estudo-umkm-viewall">
                Lihat Semua <i class="fas fa-arrow-right"></i>
            </a>
        </div>

        <div class="estudo-umkm-grid" id="umkmAutoStrip">
            <?php foreach ($featured_umkm as $u):
                $kategori_lower = strtolower($u['kategori']);
                $category_icon = 'store';
                if ($kategori_lower == 'kuliner') $category_icon = 'utensils';
                elseif ($kategori_lower == 'fashion') $category_icon = 'tshirt';
                elseif ($kategori_lower == 'kerajinan') $category_icon = 'paint-brush';
                elseif ($kategori_lower == 'elektronik') $category_icon = 'microchip';
                elseif ($kategori_lower == 'pertanian') $category_icon = 'seedling';
                elseif ($kategori_lower == 'jasa') $category_icon = 'briefcase';
            ?>
            <a href="umkm/detail.php?slug=<?php echo urlencode($u['slug'] ?? $u['id']); ?>" class="estudo-umkm-card">
                <div class="estudo-umkm-card-media">
                    <?php if (!empty($u['logo']) && $u['logo'] != 'default.jpg'): ?>
                        <img src="uploads/umkm/<?php echo htmlspecialchars($u['logo']); ?>"
                             alt="<?php echo htmlspecialchars($u['nama_brand']); ?>" loading="lazy">
                    <?php else: ?>
                        <div class="estudo-umkm-card-placeholder"><i class="fas fa-<?php echo $category_icon; ?>"></i></div>
                    <?php endif; ?>
                </div>
                <span class="estudo-umkm-card-badge"><i class="fas fa-<?php echo $category_icon; ?>"></i></span>
                <div class="estudo-umkm-card-content">
                    <h4 class="estudo-umkm-card-title"><?php echo htmlspecialchars($u['nama_brand']); ?></h4>
                    <p class="estudo-umkm-card-desc"><?php echo htmlspecialchars($u['kategori']); ?></p>
                </div>
            </a>
            <?php endforeach; ?>
        </div>
    </div>
</section>
<?php endif; ?>

<!-- ================================================================ -->
<!-- REKOMENDASI POSTINGAN SECTION -->
<!-- Strip geser otomatis, kartu ukuran seragam (aspect-ratio 3/4)   -->
<!-- ================================================================ -->
<section class="rekomendasi-section">
    <div class="rekomendasi-container">
        <div class="rekomendasi-header">
            <span class="rekomendasi-label"><i class="fas fa-star"></i> Rekomendasi Postingan</span>
            <h2>Postingan <span>Pilihan</span></h2>
            <p>Kumpulan konten terbaik dan direkomendasikan untuk Anda</p>
            <div class="rekomendasi-line"></div>

            <div class="rekomendasi-tabs">
                <button class="active" data-filter="all">Semua</button>
                <button data-filter="news">Berita</button>
                <button data-filter="event">Event</button>
                <button data-filter="guide">Guide</button>
                <button data-filter="business">Bisnis</button>
            </div>
        </div>

        <div class="rekomendasi-editorial-wrapper" id="rekomendasiEditorial">
            <?php if (count($rekomendasi_items) > 0):
                $label_map = [
                    'news' => 'Berita',
                    'event' => 'Event',
                    'guide' => 'Guide',
                    'business' => 'Bisnis'
                ];
                $folder_map = [
                    'news' => 'news',
                    'event' => 'events',
                    'guide' => 'guides',
                    'business' => 'business'
                ];
            ?>
            <div class="rekomendasi-masonry" id="rekomendasiAutoStrip">
                <?php foreach ($rekomendasi_items as $item): ?>
                    <a href="<?php echo $item['url']; ?>" class="rekomendasi-card" data-type="<?php echo $item['type']; ?>">
                        <img src="<?php echo rekomendasi_image_path($item, $folder_map); ?>"
                             alt="<?php echo htmlspecialchars($item['judul']); ?>" loading="lazy">
                        <span class="rekomendasi-card-category"><?php echo htmlspecialchars($label_map[$item['type']] ?? $item['label']); ?></span>
                        <span class="rekomendasi-card-label"><?php echo htmlspecialchars($item['judul']); ?></span>
                    </a>
                <?php endforeach; ?>
            </div>
            <?php else: ?>
                <div class="rekomendasi-masonry" id="rekomendasiAutoStrip">
                    <a href="#" class="rekomendasi-card" data-type="news">
                        <img src="<?php echo SITE_BASE; ?>/images/foto_1.jpg" alt="Konten">
                        <span class="rekomendasi-card-category">Berita</span>
                        <span class="rekomendasi-card-label">Berita Terbaru Seputar Batam</span>
                    </a>
                    <a href="#" class="rekomendasi-card" data-type="event">
                        <img src="<?php echo SITE_BASE; ?>/images/foto_1.jpg" alt="Konten">
                        <span class="rekomendasi-card-category">Event</span>
                        <span class="rekomendasi-card-label">Event Menarik</span>
                    </a>
                    <a href="#" class="rekomendasi-card" data-type="guide">
                        <img src="<?php echo SITE_BASE; ?>/images/foto_1.jpg" alt="Konten">
                        <span class="rekomendasi-card-category">Guide</span>
                        <span class="rekomendasi-card-label">Panduan Wisata</span>
                    </a>
                    <a href="#" class="rekomendasi-card" data-type="business">
                        <img src="<?php echo SITE_BASE; ?>/images/foto_1.jpg" alt="Konten">
                        <span class="rekomendasi-card-category">Bisnis</span>
                        <span class="rekomendasi-card-label">Bisnis Unggulan</span>
                    </a>
                </div>
            <?php endif; ?>
        </div>

        <div class="rekomendasi-controls">
            <a href="discover/news.php" class="rekomendasi-btn-ver-tudo">
                Lihat Semua <i class="fas fa-arrow-right"></i>
            </a>
        </div>
    </div>
</section>

<!-- ============================================ -->
<!-- REST OF THE CONTENT -->
<!-- ============================================ -->
<div class="visit-home">

    <!-- ============================================ -->
    <!-- LOST & FOUND -> KARTU TAG TERANG (grid, bukan galeri gelap) -->
    <!-- ============================================ -->
    <?php if (count($featured_lostfound) > 0): ?>
    <section class="cursos-lf-section">
        <div class="cursos-lf-container">
            <div class="cursos-lf-header">
                <div class="cursos-lf-header-text">
                    <h2 class="cursos-lf-header-title">Lost &amp; Found</h2>
                    <p class="cursos-lf-header-sub">Bantu temukan kembali barang yang hilang, atau laporkan barang yang Anda temukan</p>
                </div>
            </div>

            <div class="cursos-lf-tabs" id="lfTabs">
                <button class="active" data-filter="all">Semua</button>
                <button data-filter="lost">Hilang</button>
                <button data-filter="found">Ditemukan</button>
            </div>

            <div class="cursos-lf-wall" id="lfWall">
                <?php foreach ($featured_lostfound as $lf):
                    $jenis_icon  = ($lf['jenis'] == 'lost') ? 'frown' : 'smile';
                    $jenis_label = ($lf['jenis'] == 'lost') ? 'Hilang' : 'Ditemukan';
                    $jenis_class = ($lf['jenis'] == 'lost') ? 'lost' : 'found';
                ?>
                <a href="lostfound/detail.php?id=<?php echo (int) $lf['id']; ?>" class="cursos-lf-card" data-status="<?php echo $jenis_class; ?>">
                    <div class="cursos-lf-card-media">
                        <span class="cursos-lf-status-chip <?php echo $jenis_class; ?>">
                            <i class="fas fa-<?php echo $jenis_icon; ?>"></i> <?php echo $jenis_label; ?>
                        </span>
                        <?php if (!empty($lf['gambar'])): ?>
                            <img src="uploads/lost&found/<?php echo htmlspecialchars($lf['gambar']); ?>"
                                 alt="<?php echo htmlspecialchars($lf['judul']); ?>" loading="lazy">
                        <?php else: ?>
                            <div class="cursos-lf-photo-placeholder"><i class="fas fa-search"></i></div>
                        <?php endif; ?>
                    </div>
                    <div class="cursos-lf-body">
                        <h3 class="cursos-lf-title"><?php echo htmlspecialchars($lf['judul']); ?></h3>
                        <ul class="cursos-lf-meta">
                            <li><i class="fas fa-map-marker-alt"></i> <?php echo htmlspecialchars($lf['lokasi']); ?></li>
                        </ul>
                    </div>
                </a>
                <?php endforeach; ?>
            </div>

            <div class="cursos-lf-controls">
                <button class="cursos-lf-nav-btn" id="lfPrevBtn" aria-label="Sebelumnya"><i class="fas fa-chevron-left"></i></button>
                <button class="cursos-lf-nav-btn" id="lfNextBtn" aria-label="Berikutnya"><i class="fas fa-chevron-right"></i></button>
                <a href="lostfound/index.php" class="rekomendasi-btn-ver-tudo">Lihat Semua</a>
            </div>
        </div>
    </section>
    <?php endif; ?>

    <!-- ============================================ -->
    <!-- MARKETPLACE FEATURED -->
    <!-- ============================================ -->
    <?php if (count($featured_marketplace) > 0): ?>
    <section class="market-featured-section">
        <div class="market-featured-header">
            <span class="market-label"><i class="fas fa-store-alt"></i> Marketplace</span>
            <h2 class="market-title">Produk <span>Unggulan</span></h2>
            <p class="market-sub">Temukan produk lokal terbaik dari Batam</p>
            <div class="market-line"></div>
        </div>

        <div class="market-showcase-wrapper">
            <button class="market-nav-btn prev" id="marketPrevBtn">
                <i class="fas fa-chevron-left"></i>
            </button>
            
            <div class="market-showcase-stage" id="marketShowcaseStage">
                <div class="market-showcase-track" id="marketShowcaseTrack">
                    <?php foreach ($featured_marketplace as $m): ?>
                        <a href="marketplace/detail.php?id=<?php echo (int) $m['id']; ?>" class="market-card">
                            <div class="market-card-image">
                                <?php if (!empty($m['gambar']) && $m['gambar'] != 'default.jpg'): ?>
                                    <img src="uploads/marketplace/<?php echo htmlspecialchars($m['gambar']); ?>"
                                         alt="<?php echo htmlspecialchars($m['judul']); ?>"
                                         loading="lazy">
                                <?php else: ?>
                                    <div class="market-card-placeholder">
                                        <i class="fas fa-shopping-bag"></i>
                                    </div>
                                <?php endif; ?>
                                <span class="market-card-badge"><i class="fas fa-star"></i> Featured</span>
                                <div class="market-card-price-tag">Rp <?php echo number_format($m['harga'], 0, ',', '.'); ?></div>
                            </div>
                            <div class="market-card-body">
                                <h6 class="market-card-title"><?php echo htmlspecialchars($m['judul']); ?></h6>
                                <div class="market-card-seller">
                                    <span class="market-seller-avatar">
                                        <?php echo strtoupper(substr($m['nama_penjual'] ?? 'S', 0, 1)); ?>
                                    </span>
                                    <?php echo htmlspecialchars($m['nama_penjual'] ?? 'Seller'); ?>
                                </div>
                                <div class="market-card-footer">
                                    <span class="market-card-cta">Lihat Produk</span>
                                    <span class="market-card-arrow"><i class="fas fa-arrow-right"></i></span>
                                </div>
                            </div>
                        </a>
                    <?php endforeach; ?>
                </div>
            </div>

            <button class="market-nav-btn next" id="marketNextBtn">
                <i class="fas fa-chevron-right"></i>
            </button>
        </div>

        <div class="market-view-all">
            <a href="marketplace/index.php" class="market-view-all-link">
                Lihat Semua Produk <i class="fas fa-arrow-right"></i>
            </a>
        </div>
    </section>
    <?php endif; ?>

    <!-- ============================================ -->
    <!-- MENU CARDS - QUICK ACCESS -->
    <!-- ============================================ -->
    <section class="quick-access-section">
        <div class="quick-access-header">
            <span class="quick-access-label"><i class="fas fa-compass"></i> Navigasi Cepat</span>
            <h2 class="quick-access-title">Jelajahi <span>Fitur</span></h2>
            <p class="quick-access-sub">Temukan berbagai informasi dan layanan yang tersedia di VISIT Batam</p>
            <div class="quick-access-line"></div>
        </div>

        <div class="menu-grid-container">
            <!-- BENTO GRID: 1 kartu sorotan besar + 6 kartu pendukung -->
            <div class="menu-bento-grid">
                <a href="discover/news.php" class="menu-card">
                    <div class="menu-icon">
                        <span class="icon-bg"></span>
                        <i class="fas fa-newspaper"></i>
                    </div>
                    <div class="menu-body">
                        <h5>News & Update</h5>
                        <p>Berita terbaru seputar Batam</p>
                        <span class="menu-count"><?php echo number_format($total_news); ?> Berita →</span>
                    </div>
                </a>
                <a href="discover/event.php" class="menu-card">
                    <div class="menu-icon">
                        <span class="icon-bg"></span>
                        <i class="fas fa-calendar-alt"></i>
                    </div>
                    <div class="menu-body">
                        <h5>Events</h5>
                        <p>Event & acara di Batam</p>
                        <span class="menu-count"><?php echo number_format($total_events); ?> Event →</span>
                    </div>
                </a>
                <a href="discover/guide.php" class="menu-card">
                    <div class="menu-icon">
                        <span class="icon-bg"></span>
                        <i class="fas fa-map-marked-alt"></i>
                    </div>
                    <div class="menu-body">
                        <h5>Batam Guide</h5>
                        <p>Panduan wisata Batam</p>
                        <span class="menu-count"><?php echo number_format($total_guides); ?> Guide →</span>
                    </div>
                </a>
                <a href="directory/index.php" class="menu-card">
                    <div class="menu-icon">
                        <span class="icon-bg"></span>
                        <i class="fas fa-building"></i>
                    </div>
                    <div class="menu-body">
                        <h5>Business Directory</h5>
                        <p>Direktori bisnis Batam</p>
                        <span class="menu-count"><?php echo number_format($total_business); ?> Bisnis →</span>
                    </div>
                </a>
                <a href="marketplace/index.php" class="menu-card">
                    <div class="menu-icon">
                        <span class="icon-bg"></span>
                        <i class="fas fa-shopping-bag"></i>
                    </div>
                    <div class="menu-body">
                        <h5>Marketplace</h5>
                        <p>Belanja produk lokal Batam</p>
                        <span class="menu-count"><?php echo number_format($total_marketplace); ?> Produk →</span>
                    </div>
                </a>
                <a href="umkm/index.php" class="menu-card">
                    <div class="menu-icon">
                        <span class="icon-bg"></span>
                        <i class="fas fa-store"></i>
                    </div>
                    <div class="menu-body">
                        <h5>UMKM Center</h5>
                        <p>Pusat UMKM Batam</p>
                        <span class="menu-count"><?php echo number_format($total_umkm); ?> Brand →</span>
                    </div>
                </a>
                <a href="lostfound/index.php" class="menu-card">
                    <div class="menu-icon">
                        <span class="icon-bg"></span>
                        <i class="fas fa-search-plus"></i>
                    </div>
                    <div class="menu-body">
                        <h5>Lost & Found</h5>
                        <p>Informasi barang hilang</p>
                        <span class="menu-count"><?php echo number_format($total_lostfound); ?> Laporan →</span>
                    </div>
                </a>
            </div>
        </div>
    </section>

    <!-- ============================================ -->
    <!-- INVESTMENT PROMO -->
    <!-- ============================================ -->
    <section class="investment-promo-section">
        <div class="investment-promo-inner">
            <span class="investment-promo-badge"><i class="fas fa-rocket"></i> Program Unggulan</span>
            <h2 class="investment-promo-title">UMKM <span>Investment</span> Funding</h2>
            <p class="investment-promo-desc">
                Dukung pertumbuhan UMKM Batam melalui program pendanaan dan investasi. 
                Bergabunglah sekarang dan jadilah bagian dari kemajuan ekonomi lokal.
            </p>
            <div class="investment-promo-stats">
                <div class="stat-item">
                    <span class="stat-number">Rp 5M+</span>
                    <span class="stat-label">Total Pendanaan</span>
                </div>
                <div class="stat-item">
                    <span class="stat-number">100+</span>
                    <span class="stat-label">UMKM Terbantu</span>
                </div>
                <div class="stat-item">
                    <span class="stat-number">95%</span>
                    <span class="stat-label">Tingkat Keberhasilan</span>
                </div>
            </div>
            <a href="investment.php" class="investment-promo-btn">
                Ajukan Pendanaan <i class="fas fa-arrow-right"></i>
            </a>
        </div>
    </section>
</div>

<!-- ============================================ -->
<!-- SCRIPTS -->
<!-- ============================================ -->
<script>
// ============================================ //
// WELCOME POPUP - OTOMATIS HILANG 4 DETIK
// ============================================ //
document.addEventListener('DOMContentLoaded', function() {
    var overlay = document.getElementById('welcomePopupOverlay');
    var closeBtn = document.getElementById('welcomeCloseBtn');
    var understandBtn = document.getElementById('welcomeUnderstandBtn');

    function closePopup() {
        if (overlay) {
            overlay.classList.add('fade-out');
            setTimeout(function() {
                overlay.classList.remove('active', 'fade-out');
                overlay.style.display = 'none';
            }, 800);
        }
    }

    if (closeBtn) {
        closeBtn.addEventListener('click', function(e) {
            e.preventDefault();
            closePopup();
        });
    }

    if (understandBtn) {
        understandBtn.addEventListener('click', function(e) {
            e.preventDefault();
            closePopup();
        });
    }

    if (overlay) {
        overlay.addEventListener('click', function(e) {
            if (e.target === overlay) {
                closePopup();
            }
        });
    }

    document.addEventListener('keydown', function(e) {
        if (e.key === 'Escape' && overlay && overlay.classList.contains('active')) {
            closePopup();
        }
    });

    <?php if ($show_welcome): ?>
    setTimeout(function() {
        if (overlay && overlay.classList.contains('active')) {
            closePopup();
        }
    }, 4000);
    <?php endif; ?>
});

// ============================================================ //
// MARKETPLACE SHOWCASE
// ============================================================ //
document.addEventListener('DOMContentLoaded', function() {
    var track = document.getElementById('marketShowcaseTrack');
    var prevBtn = document.getElementById('marketPrevBtn');
    var nextBtn = document.getElementById('marketNextBtn');
    
    if (!track || !prevBtn || !nextBtn) return;
    
    var cards = track.querySelectorAll('.market-card');
    if (!cards.length) return;
    
    var cardWidth = cards[0]?.offsetWidth + 24 || 284;
    var visibleCards = Math.floor(track.parentElement.offsetWidth / cardWidth);
    var maxIndex = Math.max(0, cards.length - visibleCards);
    var currentIndex = 0;
    
    function updateCarousel() {
        var offset = currentIndex * cardWidth;
        track.style.transform = 'translateX(-' + offset + 'px)';
        prevBtn.disabled = currentIndex <= 0;
        nextBtn.disabled = currentIndex >= maxIndex;
    }
    
    function next() {
        if (currentIndex < maxIndex) {
            currentIndex = Math.min(currentIndex + 1, maxIndex);
            updateCarousel();
        }
    }
    
    function prev() {
        if (currentIndex > 0) {
            currentIndex = Math.max(currentIndex - 1, 0);
            updateCarousel();
        }
    }
    
    prevBtn.addEventListener('click', prev);
    nextBtn.addEventListener('click', next);
    
    var resizeTimeout;
    window.addEventListener('resize', function() {
        clearTimeout(resizeTimeout);
        resizeTimeout = setTimeout(function() {
            var newVisible = Math.floor(track.parentElement.offsetWidth / (cards[0]?.offsetWidth + 24 || 284));
            var newMax = Math.max(0, cards.length - newVisible);
            if (currentIndex > newMax) { currentIndex = newMax; }
            maxIndex = newMax;
            updateCarousel();
        }, 200);
    });
    
    updateCarousel();
});

// ============================================================ //
// REKOMENDASI — FILTER TAB (strip geser)
// ============================================================ //
document.addEventListener('DOMContentLoaded', function() {
    var wrapper = document.getElementById('rekomendasiEditorial');
    if (!wrapper) return;

    document.querySelectorAll('.rekomendasi-tabs button').forEach(function(btn) {
        btn.addEventListener('click', function() {
            document.querySelectorAll('.rekomendasi-tabs button').forEach(function(b) {
                b.classList.remove('active');
            });
            this.classList.add('active');

            var filter = this.dataset.filter;
            var items = wrapper.querySelectorAll('.rekomendasi-card');

            items.forEach(function(item) {
                item.style.display = (filter === 'all' || item.dataset.type === filter) ? '' : 'none';
            });
        });
    });
});

// ============================================================ //
// LOST & FOUND — TAB FILTER + PANAH GESER
// ============================================================ //
document.addEventListener('DOMContentLoaded', function() {
    var wall = document.getElementById('lfWall');
    var tabs = document.getElementById('lfTabs');
    var prevBtn = document.getElementById('lfPrevBtn');
    var nextBtn = document.getElementById('lfNextBtn');
    if (!wall) return;

    if (tabs) {
        tabs.querySelectorAll('button').forEach(function(btn) {
            btn.addEventListener('click', function() {
                tabs.querySelectorAll('button').forEach(function(b) { b.classList.remove('active'); });
                this.classList.add('active');
                var filter = this.dataset.filter;
                wall.querySelectorAll('.cursos-lf-card').forEach(function(card) {
                    card.style.display = (filter === 'all' || card.dataset.status === filter) ? '' : 'none';
                });
            });
        });
    }

    if (prevBtn && nextBtn) {
        var scrollAmount = 230;
        prevBtn.addEventListener('click', function() { wall.scrollBy({ left: -scrollAmount, behavior: 'smooth' }); });
        nextBtn.addEventListener('click', function() { wall.scrollBy({ left: scrollAmount, behavior: 'smooth' }); });
    }
});

// ============================================ //
// PARALLAX EFFECT ON HERO
// ============================================ //
document.addEventListener('DOMContentLoaded', function() {
    var hero = document.querySelector('.hero-home');
    if (hero) {
        window.addEventListener('scroll', function() {
            var scrolled = window.pageYOffset;
            var rate = scrolled * 0.3;
            hero.style.backgroundPositionY = 'calc(50% + ' + rate + 'px)';
        });
    }
});

// ============================================================ //
// SCROLL-REVEAL ANIMATION — kartu muncul satu-satu dengan blur
// UMKM & Lost&Found: dari bawah ke atas
// Rekomendasi Postingan: selang-seling dari kiri & kanan
// ============================================================ //
document.addEventListener('DOMContentLoaded', function() {
    function prepareReveal(selector, className, stagger) {
        var els = document.querySelectorAll(selector);
        els.forEach(function(el, i) {
            el.classList.add(className);
            el.style.transitionDelay = (i % 8) * stagger + 'ms';
        });
        return els;
    }

    function prepareRevealAlternating(selector, stagger) {
        var els = document.querySelectorAll(selector);
        els.forEach(function(el, i) {
            el.classList.add(i % 2 === 0 ? 'reveal-left' : 'reveal-right');
            el.style.transitionDelay = (i % 8) * stagger + 'ms';
        });
        return els;
    }

    var umkmEls   = prepareReveal('#umkmAutoStrip .estudo-umkm-card', 'reveal-up', 90);
    var lfEls     = prepareReveal('#lfWall .cursos-lf-card', 'reveal-up', 80);
    var rekomEls  = prepareRevealAlternating('#rekomendasiAutoStrip .rekomendasi-card', 80);

    var allReveal = [].concat(
        Array.prototype.slice.call(umkmEls),
        Array.prototype.slice.call(lfEls),
        Array.prototype.slice.call(rekomEls)
    );

    if (!('IntersectionObserver' in window)) {
        allReveal.forEach(function(el){ el.classList.add('in-view'); });
        return;
    }

    var observer = new IntersectionObserver(function(entries) {
        entries.forEach(function(entry) {
            if (entry.isIntersecting) {
                entry.target.classList.add('in-view');
                observer.unobserve(entry.target);
            }
        });
    }, { threshold: 0.15, rootMargin: '0px 0px -30px 0px' });

    allReveal.forEach(function(el) { observer.observe(el); });
});

// ============================================================ //
// AUTO-SCROLL STRIP SAMPING (UMKM, Rekomendasi, Lost & Found)
// Bergerak otomatis, jeda saat disentuh/hover, bisa digeser manual
// ============================================================ //
document.addEventListener('DOMContentLoaded', function() {
    function initAutoStrip(container, speed) {
        if (!container) return;

        var paused = false;
        var isDown = false;
        var startX = 0;
        var startScroll = 0;
        var resumeTimeout = null;

        function step() {
            if (!paused && !isDown) {
                var maxScroll = container.scrollWidth - container.clientWidth;
                if (maxScroll > 0) {
                    container.scrollLeft += speed;
                    if (container.scrollLeft >= maxScroll - 1) {
                        container.scrollLeft = 0;
                    }
                }
            }
            requestAnimationFrame(step);
        }

        function pauseTemporarily() {
            paused = true;
            clearTimeout(resumeTimeout);
            resumeTimeout = setTimeout(function() { paused = false; }, 2200);
        }

        container.addEventListener('mouseenter', function() { paused = true; });
        container.addEventListener('mouseleave', function() { if (!isDown) paused = false; });

        // Geser manual dengan mouse (drag)
        container.addEventListener('mousedown', function(e) {
            isDown = true;
            paused = true;
            container.classList.add('is-dragging');
            startX = e.pageX;
            startScroll = container.scrollLeft;
        });
        window.addEventListener('mouseup', function() {
            if (isDown) {
                isDown = false;
                container.classList.remove('is-dragging');
                pauseTemporarily();
            }
        });
        window.addEventListener('mousemove', function(e) {
            if (!isDown) return;
            e.preventDefault();
            var dx = e.pageX - startX;
            container.scrollLeft = startScroll - dx;
        });

        // Sentuhan di layar (mobile)
        container.addEventListener('touchstart', function() { pauseTemporarily(); }, { passive: true });

        requestAnimationFrame(step);
    }

    initAutoStrip(document.getElementById('umkmAutoStrip'), 0.5);
    initAutoStrip(document.getElementById('rekomendasiAutoStrip'), 0.55);
    initAutoStrip(document.getElementById('lfWall'), 0.5);
});
</script>

<?php
include "includes/footer.php";
?>
</body>
</html>