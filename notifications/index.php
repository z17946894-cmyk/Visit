<?php
session_start();

include "../config/koneksi.php";
include "../includes/header.php";

if(!isset($_SESSION['id']))
{
    header("Location: ../loginn.php");
    exit;
}

$user_id = $_SESSION['id'];

// ============================================================
// AKSI: TANDAI SEMUA DIBACA / HAPUS SEMUA
// ============================================================
if (isset($_GET['action'])) {
    if ($_GET['action'] == 'mark_all_read') {
        mysqli_query($conn, "UPDATE notifications SET is_read = 1 WHERE user_id='$user_id'");
        $_SESSION['success_message'] = 'Semua notifikasi telah ditandai sebagai dibaca.';
        header("Location: notifikasi.php");
        exit;
    }

    if ($_GET['action'] == 'delete_all') {
        mysqli_query($conn, "DELETE FROM notifications WHERE user_id='$user_id'");
        $_SESSION['success_message'] = 'Semua notifikasi telah dihapus.';
        header("Location: notifikasi.php");
        exit;
    }
}

// ============================================================
// AMBIL DATA NOTIFIKASI
// ============================================================
$data = mysqli_query($conn,"
SELECT *
FROM notifications
WHERE user_id='$user_id'
ORDER BY id DESC
");

// ============================================================
// HITUNG STATISTIK
// ============================================================
$stat_total = mysqli_num_rows($data);
$stat_unread = mysqli_num_rows(mysqli_query($conn,"
    SELECT id FROM notifications 
    WHERE user_id='$user_id' AND is_read = 0
"));

// Reset pointer query untuk digunakan lagi
mysqli_data_seek($data, 0);

// Tampilkan pesan sukses/error dari mark_all_read
$show_alert = false;
$alert_type = '';
$alert_message = '';

if(isset($_SESSION['success_message'])) {
    $show_alert = true;
    $alert_type = 'success';
    $alert_message = $_SESSION['success_message'];
    unset($_SESSION['success_message']);
}

if(isset($_SESSION['error_message'])) {
    $show_alert = true;
    $alert_type = 'error';
    $alert_message = $_SESSION['error_message'];
    unset($_SESSION['error_message']);
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Notifikasi - VISIT Batam</title>

    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link href="https://fonts.googleapis.com/css2?family=Fraunces:opsz,wght@9..144,300..900&family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">

    <style>
        /* ============================================================
           ROOT VARIABLES (DISAMAKAN DENGAN MARKETPLACE INDEX)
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
            --coral-light: #FDE7DE;
            --gold: #F2B705;
            --gold-light: #FDF1D3;
            --green: #1F8A5F;
            --green-light: #E1F3E9;
            --white: #FFFFFF;
            --line-soft: rgba(16,48,43,0.12);
            --text-soft: #5B6C67;
            --text-light: #9AA6A2;
            --font-display: 'Fraunces', Georgia, serif;
            --font-body: 'Plus Jakarta Sans', -apple-system, sans-serif;
            --radius-lg: 26px;
            --radius-md: 18px;
            --radius-sm: 10px;
            --shadow-soft: 0 18px 40px -18px rgba(16,48,43,0.35);
            --shadow-deep: 0 28px 60px -20px rgba(16,48,43,0.55);
            --ease: cubic-bezier(.22,.9,.32,1);
        }

        * { margin: 0; padding: 0; box-sizing: border-box; }

        body {
            font-family: var(--font-body);
            background: #f8f9fa;
            color: var(--ink);
            line-height: 1.6;
            min-height: 100vh;
        }

        a { text-decoration: none; color: inherit; }

        @media (prefers-reduced-motion: reduce) {
            *, *::before, *::after { animation-duration: 0.001ms !important; transition-duration: 0.001ms !important; }
        }

        .reveal { opacity: 0; transform: translateY(10px); animation: reveal-up .6s var(--ease) forwards; }
        @keyframes reveal-up { to { opacity: 1; transform: translateY(0); } }

        /* ============================================================
           CONTAINER
           ============================================================ */
        .notification-container {
            max-width: 900px;
            margin: 0 auto;
            padding: 2rem 1.5rem 4rem;
        }

        /* ============================================================
           ALERT BANNER
           ============================================================ */
        .alert-banner {
            padding: 0.95rem 1.3rem;
            border-radius: var(--radius-sm);
            margin-bottom: 1.5rem;
            display: flex;
            align-items: center;
            gap: 0.8rem;
            font-weight: 600;
            font-size: 0.88rem;
            animation: slideDown 0.4s var(--ease);
        }

        @keyframes slideDown {
            from { opacity: 0; transform: translateY(-12px); }
            to { opacity: 1; transform: translateY(0); }
        }

        .alert-banner.success { background: var(--green-light); color: #14532d; border-left: 4px solid var(--green); }
        .alert-banner.error { background: var(--coral-light); color: var(--coral-deep); border-left: 4px solid var(--coral); }

        .alert-banner i { font-size: 1.05rem; }

        .alert-banner .alert-close {
            margin-left: auto;
            background: none;
            border: none;
            font-size: 1rem;
            color: inherit;
            opacity: 0.6;
            cursor: pointer;
            padding: 0.2rem 0.4rem;
            transition: opacity 0.2s;
        }

        .alert-banner .alert-close:hover { opacity: 1; }

        /* ============================================================
           PAGE HEADER (style marketplace index.php)
           ============================================================ */
        .page-header {
            text-align: center;
            max-width: 720px;
            margin: 0 auto 2.4rem;
            padding: 0 20px;
        }

        .page-header .notif-label {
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
            font-size: clamp(2rem, 4vw, 2.6rem);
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
            color: var(--text-soft);
            max-width: 480px;
            margin: 0 auto 22px;
        }

        .page-header .header-line {
            width: 64px;
            height: 3px;
            margin: 0 auto 22px;
            border-radius: 3px;
            background: linear-gradient(90deg, var(--teal-mid), var(--teal-deep));
        }

        .page-header .header-actions {
            display: flex;
            justify-content: center;
            flex-wrap: wrap;
            gap: 0.8rem;
        }

        .btn-pill {
            display: inline-flex;
            align-items: center;
            gap: 8px;
            padding: 0.7rem 1.6rem;
            border-radius: 999px;
            font-weight: 600;
            font-size: 0.82rem;
            border: 1.5px solid transparent;
            cursor: pointer;
            transition: all 0.3s ease;
            white-space: nowrap;
            font-family: var(--font-body);
        }

        .btn-mark-read { background: var(--teal-mid); color: #ffffff; }
        .btn-mark-read:hover { background: var(--teal-deep); gap: 12px; }

        .btn-delete-all { background: transparent; color: var(--coral-deep); border-color: var(--coral); }
        .btn-delete-all:hover { background: var(--coral); color: #ffffff; gap: 12px; }

        /* ============================================================
           STATISTICS CARDS (style marketplace index.php)
           ============================================================ */
        .stats-grid {
            display: grid;
            grid-template-columns: repeat(4, 1fr);
            gap: 1.2rem;
            margin-bottom: 2.5rem;
            max-width: 1000px;
            margin-left: auto;
            margin-right: auto;
        }

        .stats-card {
            background: var(--white);
            padding: 1.2rem 1.5rem;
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

        .stats-card .stats-top {
            display: flex;
            justify-content: center;
            align-items: center;
            gap: 0.5rem;
            margin-bottom: 0.4rem;
        }

        .stats-card .stats-label {
            font-family: var(--font-body);
            font-size: 0.72rem;
            color: var(--text-soft);
            font-weight: 600;
            text-transform: uppercase;
            letter-spacing: 0.04em;
        }

        .stats-card .stats-icon {
            width: 26px;
            height: 26px;
            border-radius: 8px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 0.72rem;
        }

        .stats-card .stats-icon.blue { background: var(--sea-foam); color: var(--teal-deep); }
        .stats-card .stats-icon.orange { background: var(--gold-light); color: #7A5A00; }
        .stats-card .stats-icon.green { background: var(--green-light); color: var(--green); }
        .stats-card .stats-icon.purple { background: var(--coral-light); color: var(--coral-deep); }

        .stats-card .stats-number {
            font-family: var(--font-display);
            font-size: 1.8rem;
            font-weight: 700;
            color: var(--ink);
            line-height: 1.2;
            display: block;
        }

        .stats-card.card-total .stats-number { color: var(--ink); }
        .stats-card.card-unread .stats-number { color: var(--gold); }
        .stats-card.card-read .stats-number { color: var(--green); }

        /* ============================================================
           SECTION TITLE (style marketplace index.php)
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
           FILTER TABS
           ============================================================ */
        .notification-tabs { display: flex; gap: 0.6rem; margin-bottom: 1.5rem; flex-wrap: wrap; justify-content: center; }

        .notification-tabs .tab-btn {
            padding: 0.55rem 1.3rem;
            border-radius: 999px;
            border: 1.5px solid var(--line-soft);
            background: var(--white);
            color: var(--text-soft);
            font-size: 0.82rem;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.3s ease;
            font-family: var(--font-body);
        }

        .notification-tabs .tab-btn:hover { border-color: var(--teal-mid); color: var(--teal-deep); }

        .notification-tabs .tab-btn.active { background: var(--teal-mid); color: #ffffff; border-color: var(--teal-mid); }

        .notification-tabs .tab-btn .tab-count {
            display: inline-block;
            background: var(--sand-dim);
            color: var(--text-soft);
            font-size: 0.65rem;
            font-weight: 700;
            padding: 0.05rem 0.5rem;
            border-radius: 30px;
            margin-left: 0.3rem;
        }

        .notification-tabs .tab-btn.active .tab-count { background: rgba(255,255,255,0.25); color: #ffffff; }

        /* ============================================================
           NOTIFICATION LIST
           ============================================================ */
        .notification-list { display: flex; flex-direction: column; gap: 1rem; margin-bottom: 2rem; }

        .notification-item {
            background: var(--white);
            border-radius: var(--radius-lg);
            border: 1px solid #e5e5e5;
            box-shadow: 0 4px 20px rgba(0,0,0,0.04);
            padding: 1.1rem 1.4rem;
            display: flex;
            align-items: flex-start;
            gap: 1rem;
            transition: all 0.4s cubic-bezier(0.22, 1, 0.36, 1);
            color: var(--ink);
            position: relative;
        }

        .notification-item:hover {
            transform: translateY(-4px);
            box-shadow: var(--shadow-soft);
            border-color: var(--teal-mid);
        }

        .notification-item.unread { border-left: 4px solid var(--gold); background: #FFFDF5; }

        .notification-item .notification-icon {
            width: 42px;
            height: 42px;
            border-radius: 50%;
            background: var(--sand);
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 1.1rem;
            color: var(--text-soft);
            flex-shrink: 0;
        }

        .notification-item.unread .notification-icon { background: var(--gold-light); color: #7A5A00; }
        .notification-item .notification-icon.unread-icon { background: var(--gold); color: #3a2c00; }

        .notification-item .notification-content { flex: 1; min-width: 0; }

        .notification-item .notification-header {
            display: flex;
            justify-content: space-between;
            align-items: baseline;
            flex-wrap: wrap;
            gap: 0.3rem 0.8rem;
            margin-bottom: 0.3rem;
        }

        .notification-item .notification-title {
            font-family: var(--font-display);
            font-size: 1rem;
            font-weight: 600;
            color: var(--ink);
            display: flex;
            align-items: center;
            gap: 0.45rem;
        }

        .notification-item .notification-title .unread-dot {
            display: inline-block;
            width: 7px;
            height: 7px;
            background: var(--gold);
            border-radius: 50%;
            flex-shrink: 0;
            animation: pulse 2s infinite;
        }

        @keyframes pulse { 0%, 100% { opacity: 1; } 50% { opacity: 0.4; } }

        .notification-item .notification-time { font-family: var(--font-body); font-size: 0.7rem; font-weight: 500; color: var(--text-light); white-space: nowrap; }
        .notification-item .notification-time i { margin-right: 0.2rem; }

        .notification-item .notification-message {
            font-family: var(--font-body);
            font-size: 0.86rem;
            color: var(--text-soft);
            line-height: 1.6;
            display: -webkit-box;
            -webkit-line-clamp: 2;
            -webkit-box-orient: vertical;
            overflow: hidden;
        }

        .notification-item .notification-action { flex-shrink: 0; margin-top: 0.2rem; }

        .notification-item .btn-detail {
            display: inline-flex;
            align-items: center;
            gap: 6px;
            padding: 0.5rem 1.1rem;
            background: var(--teal-mid);
            color: #ffffff;
            border-radius: 999px;
            font-family: var(--font-body);
            font-weight: 600;
            font-size: 0.72rem;
            border: none;
            transition: all 0.3s ease;
        }

        .notification-item .btn-detail:hover { background: var(--teal-deep); gap: 10px; }

        .notification-item .btn-detail.btn-read { background: var(--sand-dim); color: var(--text-soft); cursor: default; }
        .notification-item .btn-detail.btn-read:hover { gap: 6px; background: var(--sand-dim); }

        /* ============================================================
           EMPTY STATE (style marketplace index.php)
           ============================================================ */
        .empty-state-wrapper {
            display: flex;
            justify-content: center;
            align-items: center;
            min-height: 40vh;
            padding: 40px 20px;
        }

        .empty-state {
            text-align: center;
            padding: 4rem 2.5rem;
            background: var(--white);
            border-radius: var(--radius-lg);
            border: 1px solid #e5e5e5;
            max-width: 500px;
            width: 100%;
        }

        .empty-state .empty-icon { font-size: 3rem; margin-bottom: 1.25rem; display: block; opacity: 0.5; }

        .empty-state h3 { font-family: var(--font-display); font-size: 1.5rem; font-weight: 600; color: var(--ink); margin-bottom: 0.6rem; }

        .empty-state p { font-family: var(--font-body); color: var(--text-soft); font-size: 0.95rem; max-width: 400px; margin: 0 auto 1.6rem; line-height: 1.6; }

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

        .empty-state .btn-back:hover { background: var(--teal-deep); gap: 14px; }

        /* ============================================================
           RESPONSIVE
           ============================================================ */
        @media (max-width: 991.98px) {
            .stats-grid { grid-template-columns: repeat(2, 1fr); }
        }

        @media (max-width: 767.98px) {
            .notification-container { padding: 1.5rem 1rem 3rem; }
            .page-header h1 { font-size: 1.8rem; }
            .page-header .header-actions { flex-direction: column; align-items: stretch; }
            .page-header .header-actions .btn-pill { justify-content: center; }

            .stats-grid { grid-template-columns: repeat(2, 1fr); gap: 0.7rem; }
            .stats-card { padding: 1rem 0.9rem; }
            .stats-card .stats-number { font-size: 1.4rem; }

            .notification-tabs { gap: 0.4rem; }
            .notification-tabs .tab-btn { font-size: 0.72rem; padding: 0.4rem 1rem; }

            .notification-item { padding: 0.9rem 1.1rem; flex-wrap: wrap; border-radius: var(--radius-md); }
            .notification-item .notification-icon { width: 38px; height: 38px; font-size: 1rem; }
            .notification-item .notification-title { font-size: 0.88rem; }
            .notification-item .notification-time { font-size: 0.6rem; }
            .notification-item .notification-message { font-size: 0.8rem; }
            .notification-item .notification-action { width: 100%; margin-top: 0.3rem; }
            .notification-item .btn-detail { width: 100%; justify-content: center; padding: 0.55rem; }

            .section-title h3 { font-size: 1.15rem; }

            .empty-state { padding: 2.5rem 1.5rem; }
            .empty-state .empty-icon { font-size: 2.6rem; }
            .empty-state h3 { font-size: 1.2rem; }
        }

        @media (max-width: 480px) {
            .stats-grid { grid-template-columns: 1fr 1fr; gap: 0.5rem; }
            .stats-card .stats-top { flex-direction: column; gap: 0.3rem; }
            .stats-card .stats-icon { width: 24px; height: 24px; font-size: 0.65rem; }
            .stats-card .stats-number { font-size: 1.2rem; }

            .notification-item { flex-direction: column; gap: 0.6rem; }
            .notification-item .notification-icon { width: 34px; height: 34px; font-size: 0.85rem; }
            .notification-item .notification-header { flex-direction: column; align-items: flex-start; gap: 0.2rem; }
            .notification-item .notification-time { font-size: 0.55rem; }
        }
    </style>
</head>
<body>

<div class="notification-container">

    <!-- ========================================== -->
    <!-- ALERT BANNER -->
    <!-- ========================================== -->
    <?php if($show_alert): ?>
    <div class="alert-banner <?php echo $alert_type; ?>" id="alertBanner">
        <i class="fas fa-<?php echo $alert_type == 'success' ? 'check-circle' : 'exclamation-circle'; ?>"></i>
        <span><?php echo $alert_message; ?></span>
        <button class="alert-close" onclick="document.getElementById('alertBanner').style.display='none'">
            <i class="fas fa-times"></i>
        </button>
    </div>
    <?php endif; ?>

    <!-- ========================================== -->
    <!-- PAGE HEADER (style marketplace index.php) -->
    <!-- ========================================== -->
    <div class="page-header reveal">
        <span class="notif-label"><i class="fas fa-bell"></i> Notifikasi</span>
        <h1>Semua <span>Notifikasi</span></h1>
        <p class="subtitle">Semua pemberitahuan terbaru untuk Anda</p>
        <div class="header-line"></div>

        <?php if($stat_total > 0): ?>
        <div class="header-actions">
            <?php if($stat_unread > 0): ?>
            <a href="?action=mark_all_read" class="btn-pill btn-mark-read">
                <i class="fas fa-check-double"></i>
                Tandai Semua Dibaca
            </a>
            <?php endif; ?>
            <a href="?action=delete_all" class="btn-pill btn-delete-all"
               onclick="return confirm('Hapus semua notifikasi? Tindakan ini tidak bisa dibatalkan.');">
                <i class="fas fa-trash-alt"></i>
                Hapus Semua
            </a>
        </div>
        <?php endif; ?>
    </div>

    <!-- ========================================== -->
    <!-- STATISTICS CARDS -->
    <!-- ========================================== -->
    <!-- <div class="stats-grid">
        <div class="stats-card card-total">
            <div class="stats-top">
                <span class="stats-icon blue"><i class="fas fa-bell"></i></span>
                <span class="stats-label">Total Notifikasi</span>
            </div>
            <span class="stats-number"><?php echo number_format($stat_total); ?></span>
        </div>
        <div class="stats-card card-unread">
            <div class="stats-top">
                <span class="stats-icon orange"><i class="fas fa-circle"></i></span>
                <span class="stats-label">Belum Dibaca</span>
            </div>
            <span class="stats-number"><?php echo number_format($stat_unread); ?></span>
        </div>
        <div class="stats-card card-read">
            <div class="stats-top">
                <span class="stats-icon green"><i class="fas fa-check-circle"></i></span>
                <span class="stats-label">Sudah Dibaca</span>
            </div>
            <span class="stats-number"><?php echo number_format($stat_total - $stat_unread); ?></span>
        </div>
        <div class="stats-card">
            <div class="stats-top">
                <span class="stats-icon purple"><i class="fas fa-clock"></i></span>
                <span class="stats-label">Terakhir</span>
            </div>
            <span class="stats-number" style="font-size:1rem; font-weight:600;">
                <?php 
                    $last_notif = mysqli_fetch_array(mysqli_query($conn, "SELECT created_at FROM notifications WHERE user_id='$user_id' ORDER BY id DESC LIMIT 1"));
                    if($last_notif) {
                        echo date('d M Y', strtotime($last_notif['created_at']));
                    } else {
                        echo '-';
                    }
                ?>
            </span>
        </div>
    </div> -->

    <!-- ========================================== -->
    <!-- FILTER TABS -->
    <!-- ========================================== -->
    <?php if ($stat_total > 0): ?>
    <div class="notification-tabs reveal" style="animation-delay:.05s">
        <button class="tab-btn active" data-filter="all">
            <i class="fas fa-list"></i> Semua
            <span class="tab-count"><?php echo $stat_total; ?></span>
        </button>
        <button class="tab-btn" data-filter="unread">
            <i class="fas fa-circle" style="color:var(--gold); font-size:0.5rem;"></i> Belum Dibaca
            <span class="tab-count"><?php echo $stat_unread; ?></span>
        </button>
        <button class="tab-btn" data-filter="read">
            <i class="fas fa-check-circle" style="color:var(--green); font-size:0.5rem;"></i> Sudah Dibaca
            <span class="tab-count"><?php echo $stat_total - $stat_unread; ?></span>
        </button>
    </div>
    <?php endif; ?>

    <!-- ========================================== -->
    <!-- DAFTAR NOTIFIKASI -->
    <!-- ========================================== -->
    <?php if (mysqli_num_rows($data) > 0): ?>

    <div class="section-title reveal" style="animation-delay:.08s">
        <h3>Riwayat Notifikasi</h3>
        <div class="line"></div>
    </div>

    <div class="notification-list reveal" style="animation-delay:.1s">
        <?php 
        // Reset pointer data
        mysqli_data_seek($data, 0);
        
        while($row = mysqli_fetch_array($data)):

            $is_unread = empty($row['is_read']) || $row['is_read'] == 0;
            $icon = '📌';
            
            // Tentukan ikon berdasarkan jenis notifikasi
            $title_lower = strtolower($row['title']);
            $message_lower = strtolower($row['message']);
            
            if(strpos($title_lower, 'produk') !== false || strpos($message_lower, 'produk') !== false) {
                $icon = '🛍️';
            } elseif(strpos($title_lower, 'pesan') !== false || strpos($message_lower, 'chat') !== false || strpos($title_lower, 'chat') !== false) {
                $icon = '💬';
            } elseif(strpos($title_lower, 'order') !== false || strpos($message_lower, 'order') !== false || strpos($title_lower, 'pesanan') !== false) {
                $icon = '📦';
            } elseif(strpos($title_lower, 'umkm') !== false || strpos($message_lower, 'umkm') !== false) {
                $icon = '🏪';
            } elseif(strpos($title_lower, 'event') !== false || strpos($message_lower, 'event') !== false) {
                $icon = '🎪';
            } elseif(strpos($title_lower, 'pembayaran') !== false || strpos($message_lower, 'bayar') !== false) {
                $icon = '💳';
            } elseif(strpos($title_lower, 'selamat') !== false || strpos($message_lower, 'selamat') !== false) {
                $icon = '🎉';
            } elseif(strpos($title_lower, 'warning') !== false || strpos($message_lower, 'peringatan') !== false) {
                $icon = '⚠️';
            }
        ?>
        <div class="notification-item <?php echo $is_unread ? 'unread' : ''; ?>" data-status="<?php echo $is_unread ? 'unread' : 'read'; ?>">
            <div class="notification-icon <?php echo $is_unread ? 'unread-icon' : ''; ?>">
                <?php echo $icon; ?>
            </div>
            <div class="notification-content">
                <div class="notification-header">
                    <span class="notification-title">
                        <?php if($is_unread): ?>
                        <span class="unread-dot"></span>
                        <?php endif; ?>
                        <?php echo htmlspecialchars($row['title']); ?>
                    </span>
                    <span class="notification-time">
                        <i class="far fa-clock"></i> 
                        <?php 
                            $time_diff = time() - strtotime($row['created_at']);
                            if($time_diff < 60) {
                                echo 'Baru saja';
                            } elseif($time_diff < 3600) {
                                echo floor($time_diff / 60) . ' menit lalu';
                            } elseif($time_diff < 86400) {
                                echo floor($time_diff / 3600) . ' jam lalu';
                            } else {
                                echo date('d M Y, H:i', strtotime($row['created_at']));
                            }
                        ?>
                    </span>
                </div>
                <div class="notification-message">
                    <?php echo htmlspecialchars($row['message']); ?>
                </div>
            </div>
            <div class="notification-action">
                <?php if(!empty($row['url'])): ?>
                    <a href="<?php echo htmlspecialchars($row['url']); ?>" class="btn-detail <?php echo !$is_unread ? 'btn-read' : ''; ?>">
                        <?php if($is_unread): ?>
                            <i class="fas fa-arrow-right"></i> Buka
                        <?php else: ?>
                            <i class="fas fa-check"></i> Dibaca
                        <?php endif; ?>
                    </a>
                <?php else: ?>
                    <a href="read.php?id=<?php echo $row['id']; ?>" class="btn-detail <?php echo !$is_unread ? 'btn-read' : ''; ?>">
                        <?php if($is_unread): ?>
                            <i class="fas fa-check"></i> Tandai Dibaca
                        <?php else: ?>
                            <i class="fas fa-check"></i> Dibaca
                        <?php endif; ?>
                    </a>
                <?php endif; ?>
            </div>
        </div>
        <?php endwhile; ?>
    </div>

    <?php else: ?>

    <!-- ========================================== -->
    <!-- EMPTY STATE (style marketplace index.php) -->
    <!-- ========================================== -->
    <div class="empty-state-wrapper reveal">
        <div class="empty-state">
            <span class="empty-icon">🔔</span>
            <h3>Tenang, Semua Tenang</h3>
            <p>Belum ada notifikasi yang masuk saat ini. Kami akan memberitahu Anda jika ada informasi terbaru.</p>
            <a href="../index.php" class="btn-back">
                <i class="fas fa-home"></i>
                Kembali ke Beranda
            </a>
        </div>
    </div>

    <?php endif; ?>

</div>

<!-- ============================================ -->
<!-- SCRIPTS -->
<!-- ============================================ -->
<script>
// ============================================ //
// FILTER TABS
// ============================================ //
document.querySelectorAll('.tab-btn').forEach(function(btn) {
    btn.addEventListener('click', function() {
        // Remove active class from all tabs
        document.querySelectorAll('.tab-btn').forEach(function(t) {
            t.classList.remove('active');
        });
        // Add active class to clicked tab
        this.classList.add('active');
        
        var filter = this.getAttribute('data-filter');
        
        // Filter notifications
        document.querySelectorAll('.notification-item').forEach(function(item) {
            if(filter === 'all') {
                item.style.display = 'flex';
            } else {
                var status = item.getAttribute('data-status');
                if(status === filter) {
                    item.style.display = 'flex';
                } else {
                    item.style.display = 'none';
                }
            }
        });
    });
});

// ============================================ //
// AUTO CLOSE ALERT AFTER 5 SECONDS
// ============================================ //
setTimeout(function() {
    var alertBanner = document.getElementById('alertBanner');
    if(alertBanner) {
        alertBanner.style.transition = 'opacity 0.5s ease';
        alertBanner.style.opacity = '0';
        setTimeout(function() {
            alertBanner.style.display = 'none';
        }, 500);
    }
}, 5000);
</script>

<?php include "../includes/footer.php"; ?>
</body>
</html>