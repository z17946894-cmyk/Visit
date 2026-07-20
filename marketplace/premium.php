<?php
session_start();
include "../config/koneksi.php";
include "../includes/header.php";

// ============================================================
// CEK KOLOM DI DATABASE - TAMBAHKAN KOLOM YANG DIPERLUKAN
// ============================================================
// Cek apakah kolom order_id ada di marketplace_boosts
$check_col = mysqli_query($conn, "SHOW COLUMNS FROM marketplace_boosts LIKE 'order_id'");
if (mysqli_num_rows($check_col) == 0) {
    mysqli_query($conn, "ALTER TABLE marketplace_boosts ADD COLUMN order_id VARCHAR(100) NULL");
}

// Cek apakah kolom payment_status ada
$check_col = mysqli_query($conn, "SHOW COLUMNS FROM marketplace_boosts LIKE 'payment_status'");
if (mysqli_num_rows($check_col) == 0) {
    mysqli_query($conn, "ALTER TABLE marketplace_boosts ADD COLUMN payment_status VARCHAR(20) DEFAULT 'pending'");
}

// Cek apakah kolom payment_type ada
$check_col = mysqli_query($conn, "SHOW COLUMNS FROM marketplace_boosts LIKE 'payment_type'");
if (mysqli_num_rows($check_col) == 0) {
    mysqli_query($conn, "ALTER TABLE marketplace_boosts ADD COLUMN payment_type VARCHAR(50) NULL");
}

// Cek apakah kolom payment_date ada
$check_col = mysqli_query($conn, "SHOW COLUMNS FROM marketplace_boosts LIKE 'payment_date'");
if (mysqli_num_rows($check_col) == 0) {
    mysqli_query($conn, "ALTER TABLE marketplace_boosts ADD COLUMN payment_date DATETIME NULL");
}
// ============================================================

// ============================================================
// KONFIGURASI MIDTRANS
// ============================================================
require_once __DIR__ . '/../config/midtrans.php';
// ============================================================

// ========================================== //
// PROSES AKTIVASI PREMIUM (LEGACY - TANPA PAYMENT)
// ========================================== //
if (isset($_GET['action']) && $_GET['action'] == 'activate' && isset($_GET['post_id'])) {
    $post_id = (int)$_GET['post_id'];
    $user_id = $_SESSION['id'];
    
    mysqli_query($conn, "
        UPDATE marketplace_posts 
        SET is_premium = '1' 
        WHERE id = '$post_id' AND user_id = '$user_id'
    ");
    
    echo "<script>
        alert('Iklan berhasil diupgrade ke Premium!');
        window.location='my_boosts.php';
    </script>";
    exit;
}

// ========================================== //
// PROSES UPDATE FEATURED BUSINESS (LEGACY)
// ========================================== //
if (isset($_GET['action']) && $_GET['action'] == 'featured' && isset($_GET['business_id'])) {
    $business_id = (int)$_GET['business_id'];
    $user_id = $_SESSION['id'];
    
    mysqli_query($conn, "
        UPDATE business_directory 
        SET featured = '1' 
        WHERE id = '$business_id' AND user_id = '$user_id'
    ");
    
    echo "<script>
        alert('Business berhasil dijadikan Featured!');
        window.location='my_boosts.php';
    </script>";
    exit;
}

// ========================================== //
// PROSES PEMBELIAN PAKET - DENGAN MIDTRANS
// ========================================== //
if (isset($_GET['paket']) && isset($_GET['post_id'])) {
    $paket = $_GET['paket'];
    $post_id = (int)$_GET['post_id'];
    $user_id = $_SESSION['id'];
    
    $packages = [
        'Bronze' => ['harga' => 25000, 'durasi' => 7, 'name' => 'Bronze'],
        'Silver' => ['harga' => 50000, 'durasi' => 14, 'name' => 'Silver'],
        'Gold' => ['harga' => 100000, 'durasi' => 30, 'name' => 'Gold'],
        'Premium Listing' => ['harga' => 50000, 'durasi' => 30, 'name' => 'Premium Listing'],
        'Featured Business' => ['harga' => 75000, 'durasi' => 30, 'name' => 'Featured Business']
    ];
    
    if (!isset($packages[$paket])) {
        echo "<script>
            alert('Paket tidak tersedia!');
            window.location='premium.php';
        </script>";
        exit;
    }
    
    // Cek apakah sudah ada paket aktif
    $check = mysqli_num_rows(mysqli_query($conn, "
        SELECT * FROM marketplace_boosts 
        WHERE post_id = '$post_id' AND user_id = '$user_id' AND status = 'aktif'
    "));
    
    if ($check > 0) {
        echo "<script>
            alert('Iklan ini sudah memiliki paket premium aktif!');
            window.location='my_boosts.php';
        </script>";
        exit;
    }
    
    $harga = $packages[$paket]['harga'];
    $durasi = $packages[$paket]['durasi'];
    $paket_name = $packages[$paket]['name'];
    
    $tanggal_mulai = date('Y-m-d H:i:s');
    $tanggal_berakhir = date('Y-m-d H:i:s', strtotime("+$durasi days"));
    
    // Buat Order ID Unik
    $order_id = 'BOOST_' . time() . '_' . $user_id . '_' . rand(100, 999);
    
    // Insert ke marketplace_boosts dengan status pending
    mysqli_query($conn, "
        INSERT INTO marketplace_boosts 
        (user_id, post_id, paket, harga, durasi, tanggal_mulai, tanggal_berakhir, status, order_id, payment_status) 
        VALUES 
        ('$user_id', '$post_id', '$paket_name', '$harga', '$durasi', '$tanggal_mulai', '$tanggal_berakhir', 'pending', '$order_id', 'pending')
    ");
    
    $boost_id = mysqli_insert_id($conn);
    
    // ==========================================================
    // BUAT TRANSAKSI DI MIDTRANS
    // ==========================================================
    try {
        // Ambil data user
        $user_query = "SELECT 
            nama_lengkap AS user_name, 
            email AS user_email,
            no_hp AS user_phone
            FROM users WHERE id = '$user_id'";
        $user_result = mysqli_query($conn, $user_query);
        $user_data = mysqli_fetch_assoc($user_result);
        
        // Ambil judul post
        $post_query = mysqli_query($conn, "SELECT judul FROM marketplace_posts WHERE id = '$post_id'");
        $post_data = mysqli_fetch_assoc($post_query);
        $judul = $post_data['judul'] ?? 'Iklan Marketplace';
        
        if ($user_data) {
            $customer_name = $user_data['user_name'] ?? $_SESSION['nama_lengkap'] ?? 'Customer';
            $customer_email = $user_data['user_email'] ?? $_SESSION['email'] ?? 'customer@email.com';
            $customer_phone = $user_data['user_phone'] ?? '';
        } else {
            $customer_name = $_SESSION['nama_lengkap'] ?? 'Customer';
            $customer_email = $_SESSION['email'] ?? 'customer@email.com';
            $customer_phone = '';
        }
        
        $params = array(
            'transaction_details' => array(
                'order_id' => $order_id,
                'gross_amount' => $harga,
            ),
            'customer_details' => array(
                'first_name' => $customer_name,
                'email' => $customer_email,
                'phone' => $customer_phone,
            ),
            'item_details' => array(
                array(
                    'id' => 'PREMIUM_' . strtoupper($paket),
                    'price' => $harga,
                    'quantity' => 1,
                    'name' => 'Paket Premium ' . $paket_name . ' - ' . substr($judul, 0, 30)
                )
            ),
            'metadata' => array(
                'boost_id' => $boost_id,
                'post_id' => $post_id,
                'user_id' => $user_id,
                'paket' => $paket_name,
                'type' => 'premium_boost'
            )
        );
        
        // Dapatkan Snap Token
        $snapToken = \Midtrans\Snap::getSnapToken($params);
        
        // Simpan snap_token ke session
        $_SESSION['snap_token'] = $snapToken;
        $_SESSION['order_id'] = $order_id;
        $_SESSION['boost_id'] = $boost_id;
        $_SESSION['post_id'] = $post_id;
        $_SESSION['paket'] = $paket_name;
        $_SESSION['payment_type'] = 'premium_boost';
        
        // Redirect ke halaman pembayaran
        header("Location: payment_premium.php?order_id=" . $order_id);
        exit;
        
    } catch (Exception $e) {
        // Jika gagal, hapus data boost yang pending
        mysqli_query($conn, "DELETE FROM marketplace_boosts WHERE id = '$boost_id'");
        $error_msg = $e->getMessage();
        echo "<script>
            alert('Gagal membuat transaksi: " . addslashes($error_msg) . "');
            console.log('Error Detail: " . addslashes($error_msg) . "');
            history.back();
        </script>";
    }
    exit;
}

// Ambil data postingan user
$user_id = $_SESSION['id'];
$posts = mysqli_query($conn, "
    SELECT id, judul, is_premium 
    FROM marketplace_posts 
    WHERE user_id = '$user_id' 
    ORDER BY created_at DESC
");

$selected_post_id = isset($_GET['post_id']) ? (int)$_GET['post_id'] : 0;
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Premium Marketplace - Visit Batam</title>
    
    <!-- Font Awesome -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    
    <!-- Google Fonts (sama dengan index.php) -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link href="https://fonts.googleapis.com/css2?family=Fraunces:opsz,wght@9..144,300..900&family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    
    <style>
        /* ============================================================
           ROOT VARIABLES (SAMA DENGAN INDEX.PHP)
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
            --gold: #F2B705;
            --white: #FFFFFF;
            --line-soft: rgba(16,48,43,0.12);
            --font-display: 'Fraunces', Georgia, serif;
            --font-body: 'Plus Jakarta Sans', -apple-system, sans-serif;
            --radius-lg: 26px;
            --radius-md: 18px;
            --radius-sm: 10px;
            --shadow-soft: 0 18px 40px -18px rgba(16,48,43,0.35);
            --shadow-deep: 0 28px 60px -20px rgba(16,48,43,0.55);
            --ease: cubic-bezier(.22,.9,.32,1);
        }

        /* ============================================================
           RESET & BASE
           ============================================================ */
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            font-family: var(--font-body);
            background: #f8f9fa;
            color: var(--ink);
            line-height: 1.6;
        }

        a {
            text-decoration: none;
            color: inherit;
        }

        img {
            max-width: 100%;
            height: auto;
            display: block;
        }

        /* ============================================================
           PREMIUM CONTAINER
           ============================================================ */
        .premium-container {
            max-width: 1240px;
            margin: 0 auto;
            padding: 2rem 1.5rem 4rem;
        }

        /* ============================================================
           PAGE HEADER (style index.php)
           ============================================================ */
        .page-header {
            text-align: center;
            max-width: 720px;
            margin: 0 auto 3rem;
            padding: 0 20px;
        }

        .page-header .premium-label {
            display: inline-flex;
            align-items: center;
            gap: 8px;
            font-family: var(--font-body);
            font-weight: 700;
            font-size: .78rem;
            letter-spacing: .14em;
            text-transform: uppercase;
            color: #6c5ce7;
            background: rgba(108,92,231,0.1);
            padding: 7px 16px;
            border-radius: 999px;
            margin-bottom: 18px;
        }

        .page-header h1 {
            font-family: var(--font-display);
            font-weight: 600;
            font-size: clamp(2.2rem, 4vw, 3.2rem);
            color: var(--ink);
            line-height: 1.12;
            margin: 0 0 10px;
        }

        .page-header h1 span {
            font-style: italic;
            color: #6c5ce7;
            font-weight: 500;
        }

        .page-header .subtitle {
            font-family: var(--font-body);
            font-size: 1rem;
            color: #5B6C67;
            max-width: 520px;
            margin: 0 auto 22px;
        }

        .page-header .header-line {
            width: 64px;
            height: 3px;
            margin: 0 auto;
            border-radius: 3px;
            background: linear-gradient(90deg, #6c5ce7, #a29bfe);
        }

        .page-header .badge-top {
            display: inline-block;
            background: linear-gradient(135deg, #6c5ce7, #a29bfe);
            color: #ffffff;
            font-size: 0.7rem;
            font-weight: 700;
            padding: 0.4rem 1.2rem;
            border-radius: 100px;
            letter-spacing: 1.5px;
            text-transform: uppercase;
            margin-top: 1rem;
        }

        /* ============================================================
           PAYMENT INFO
           ============================================================ */
        .payment-info {
            background: #f0edff;
            border-left: 4px solid #6c5ce7;
            padding: 0.8rem 1.2rem;
            border-radius: var(--radius-sm);
            margin-bottom: 1.5rem;
            font-size: 0.85rem;
            color: #4a3a8a;
            font-family: var(--font-body);
            text-align: center;
            max-width: 800px;
            margin-left: auto;
            margin-right: auto;
        }

        .payment-info i { 
            margin-right: 0.5rem; 
            color: #6c5ce7;
        }
        .payment-info .highlight-pay { 
            font-weight: 700; 
            color: #dc3545; 
        }

        /* ============================================================
           POST SELECTOR
           ============================================================ */
        .post-selector {
            background: var(--white);
            border-radius: var(--radius-md);
            padding: 1rem 1.5rem;
            margin-bottom: 2rem;
            border: 1px solid #e5e5e5;
            display: flex;
            align-items: center;
            flex-wrap: wrap;
            gap: 0.75rem 1.25rem;
            max-width: 1000px;
            margin-left: auto;
            margin-right: auto;
        }

        .post-selector .label {
            font-family: var(--font-body);
            font-weight: 700;
            color: var(--ink);
            font-size: 0.9rem;
            display: flex;
            align-items: center;
            gap: 0.5rem;
        }

        .post-selector .label i {
            color: #6c5ce7;
        }

        .post-selector .post-list {
            display: flex;
            flex-wrap: wrap;
            gap: 0.5rem;
            flex: 1;
        }

        .post-selector .post-item {
            padding: 0.4rem 1rem;
            border-radius: 100px;
            border: 2px solid #e5e5e5;
            background: #f8f9fa;
            color: #5B6C67;
            text-decoration: none;
            font-size: 0.82rem;
            font-weight: 600;
            transition: all 0.3s ease;
            display: inline-flex;
            align-items: center;
            gap: 0.4rem;
            font-family: var(--font-body);
        }

        .post-selector .post-item:hover {
            border-color: #6c5ce7;
            background: #f8f6ff;
            color: #6c5ce7;
            transform: translateY(-2px);
        }

        .post-selector .post-item.active {
            border-color: #6c5ce7;
            background: #6c5ce7;
            color: #fff;
        }

        .post-selector .post-item .badge-premium {
            background: #fdcb6e;
            color: #2d3436;
            font-size: 0.5rem;
            padding: 0.1rem 0.6rem;
            border-radius: 12px;
            font-weight: 700;
            text-transform: uppercase;
        }

        .post-selector .post-item.active .badge-premium {
            background: rgba(255,255,255,0.3);
            color: #fff;
        }

        .post-selector .empty-posts {
            color: #5B6C67;
            font-size: 0.9rem;
            font-family: var(--font-body);
        }

        .post-selector .empty-posts a {
            color: #6c5ce7;
            font-weight: 600;
            text-decoration: none;
        }

        .post-selector .empty-posts a:hover {
            text-decoration: underline;
        }

        /* ============================================================
           ALERT SELECTED POST
           ============================================================ */
        .premium-alert {
            background: #f8f6ff;
            border-left: 5px solid #6c5ce7;
            border-radius: var(--radius-md);
            padding: 0.9rem 1.25rem;
            margin-bottom: 2rem;
            display: flex;
            align-items: center;
            flex-wrap: wrap;
            gap: 0.6rem 1rem;
            border: 1px solid #e5e5e5;
            max-width: 1000px;
            margin-left: auto;
            margin-right: auto;
        }

        .premium-alert .icon {
            font-size: 1.2rem;
        }

        .premium-alert .text {
            flex: 1;
            color: var(--ink);
            font-size: 0.9rem;
            font-family: var(--font-body);
        }

        .premium-alert .text strong {
            color: #6c5ce7;
        }

        .premium-alert .btn-change {
            background: var(--ink);
            color: #fff;
            border: none;
            padding: 0.4rem 1.2rem;
            border-radius: var(--radius-sm);
            font-size: 0.82rem;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.3s ease;
            text-decoration: none;
            display: inline-flex;
            align-items: center;
            gap: 0.4rem;
            font-family: var(--font-body);
        }

        .premium-alert .btn-change:hover {
            opacity: 0.8;
            transform: translateY(-2px);
        }

        /* ============================================================
           SECTION TITLE
           ============================================================ */
        .section-title {
            display: flex;
            align-items: center;
            gap: 1rem;
            margin-bottom: 1.5rem;
            padding: 0 4px;
            max-width: 1000px;
            margin-left: auto;
            margin-right: auto;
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
           PACKAGES GRID
           ============================================================ */
        .packages-grid {
            display: grid;
            grid-template-columns: repeat(3, 1fr);
            gap: 1.5rem;
            margin-bottom: 2.5rem;
            max-width: 1000px;
            margin-left: auto;
            margin-right: auto;
        }

        /* ============================================================
           PACKAGE CARD
           ============================================================ */
        .package-card {
            background: var(--white);
            border-radius: var(--radius-lg);
            border: 1px solid #e5e5e5;
            padding: 1.75rem 1.5rem 1.5rem;
            text-align: center;
            transition: all 0.4s cubic-bezier(0.22, 1, 0.36, 1);
            position: relative;
            display: flex;
            flex-direction: column;
            box-shadow: 0 4px 20px rgba(0,0,0,0.04);
        }

        .package-card:hover {
            transform: translateY(-8px);
            box-shadow: var(--shadow-soft);
            border-color: #6c5ce7;
        }

        .package-card .icon {
            font-size: 2.8rem;
            margin-bottom: 0.25rem;
        }

        .package-card .name {
            font-family: var(--font-display);
            font-size: 1.25rem;
            font-weight: 700;
            color: var(--ink);
            margin-bottom: 0.1rem;
        }

        .package-card .price {
            font-family: var(--font-display);
            font-size: 1.75rem;
            font-weight: 700;
            color: var(--ink);
            margin-bottom: 0.25rem;
        }

        .package-card .price small {
            font-size: 0.8rem;
            font-weight: 400;
            color: #5B6C67;
        }

        .package-card .divider {
            width: 40px;
            height: 3px;
            background: linear-gradient(135deg, #6c5ce7, #a29bfe);
            border-radius: 3px;
            margin: 0.6rem auto 0.9rem;
        }

        .package-card .features {
            list-style: none;
            padding: 0;
            margin: 0 0 1.5rem;
            flex: 1;
            text-align: left;
        }

        .package-card .features li {
            padding: 0.4rem 0;
            color: #5B6C67;
            font-size: 0.85rem;
            border-bottom: 1px solid var(--line-soft);
            display: flex;
            align-items: center;
            font-family: var(--font-body);
        }

        .package-card .features li:last-child {
            border-bottom: none;
        }

        .package-card .features li .check {
            color: #00b894;
            margin-right: 0.6rem;
            font-weight: 700;
            font-size: 1rem;
        }

        .package-card .btn-select {
            padding: 0.7rem 1.5rem;
            border: none;
            border-radius: 50px;
            font-weight: 700;
            font-size: 0.85rem;
            cursor: pointer;
            transition: all 0.3s ease;
            text-decoration: none;
            display: inline-block;
            width: 100%;
            text-align: center;
            font-family: var(--font-body);
        }

        .package-card .btn-select:hover {
            transform: translateY(-3px);
            opacity: 0.9;
        }

        .package-card .btn-select:disabled {
            opacity: 0.5;
            cursor: not-allowed;
            transform: none !important;
        }

        /* Bronze Theme */
        .package-card.bronze {
            border-top: 4px solid #cd7f32;
        }
        .package-card.bronze .btn-select {
            background: #cd7f32;
            color: #fff;
        }
        .package-card.bronze .btn-select:hover {
            background: #b06d2a;
            box-shadow: 0 6px 25px rgba(205, 127, 50, 0.35);
        }

        /* Silver Theme */
        .package-card.silver {
            border-top: 4px solid #bdbdbd;
        }
        .package-card.silver .btn-select {
            background: linear-gradient(135deg, #e8e8e8, #c0c0c0);
            color: var(--ink);
        }
        .package-card.silver .btn-select:hover {
            background: linear-gradient(135deg, #d8d8d8, #a8a8a8);
            box-shadow: 0 6px 25px rgba(192, 192, 192, 0.4);
        }

        /* Gold Theme */
        .package-card.gold {
            border-top: 4px solid #f9a825;
            border-color: #f9a825;
            transform: scale(1.02);
        }
        .package-card.gold:hover {
            transform: scale(1.02) translateY(-8px);
        }
        .package-card.gold .btn-select {
            background: linear-gradient(135deg, #f7971e, #ffd200);
            color: var(--ink);
        }
        .package-card.gold .btn-select:hover {
            background: linear-gradient(135deg, #e0880a, #e8c000);
            box-shadow: 0 6px 25px rgba(247, 151, 30, 0.4);
        }

        /* Popular Badge */
        .package-card .popular-badge {
            position: absolute;
            top: -10px;
            right: -8px;
            background: linear-gradient(135deg, #fd79a8, #e17055);
            color: #fff;
            font-size: 0.6rem;
            font-weight: 700;
            padding: 0.25rem 0.9rem;
            border-radius: 20px;
            letter-spacing: 0.5px;
            box-shadow: 0 4px 15px rgba(225, 112, 85, 0.3);
            font-family: var(--font-body);
        }

        /* ============================================================
           FOOTER ACTIONS
           ============================================================ */
        .footer-actions {
            display: flex;
            justify-content: center;
            gap: 1rem;
            flex-wrap: wrap;
            padding-top: 1.5rem;
            border-top: 2px solid var(--line-soft);
            max-width: 1000px;
            margin-left: auto;
            margin-right: auto;
        }

        .footer-actions .btn-action {
            padding: 0.6rem 1.8rem;
            border-radius: 50px;
            font-weight: 600;
            font-size: 0.85rem;
            text-decoration: none;
            transition: all 0.3s ease;
            display: inline-flex;
            align-items: center;
            gap: 0.5rem;
            font-family: var(--font-body);
        }

        .footer-actions .btn-action:hover {
            transform: translateY(-3px);
        }

        .footer-actions .btn-history {
            background: var(--white);
            color: #5B6C67;
            border: 1px solid #e5e5e5;
        }

        .footer-actions .btn-history:hover {
            background: #f8f9fa;
            box-shadow: var(--shadow-soft);
        }

        .footer-actions .btn-back {
            background: var(--teal-mid);
            color: #fff;
            border: 1px solid var(--teal-mid);
        }

        .footer-actions .btn-back:hover {
            background: var(--teal-deep);
            opacity: 0.9;
            box-shadow: 0 4px 20px rgba(23,104,95,0.2);
        }

        /* ============================================================
           RESPONSIVE
           ============================================================ */
        @media (max-width: 991.98px) {
            .packages-grid {
                grid-template-columns: repeat(2, 1fr);
                gap: 1.25rem;
            }
        }

        @media (max-width: 767.98px) {
            .premium-container {
                padding: 1.5rem 1rem 3rem;
            }
            .page-header h1 {
                font-size: 1.8rem;
            }
            .packages-grid {
                grid-template-columns: 1fr;
                gap: 1rem;
                max-width: 400px;
            }
            .package-card.gold {
                transform: scale(1);
            }
            .package-card.gold:hover {
                transform: translateY(-8px);
            }
            .package-card .price {
                font-size: 1.5rem;
            }
            .post-selector {
                flex-direction: column;
                align-items: stretch;
                padding: 1rem;
            }
            .post-selector .post-list {
                flex-direction: column;
            }
            .post-selector .post-item {
                justify-content: center;
                text-align: center;
            }
            .premium-alert {
                flex-direction: column;
                text-align: center;
            }
            .footer-actions {
                flex-direction: column;
                align-items: stretch;
            }
            .footer-actions .btn-action {
                justify-content: center;
            }
            .section-title h3 {
                font-size: 1.15rem;
            }
        }

        @media (max-width: 575.98px) {
            .page-header h1 {
                font-size: 1.5rem;
            }
            .page-header .badge-top {
                font-size: 0.6rem;
                padding: 0.3rem 0.9rem;
            }
            .package-card {
                padding: 1.25rem 1rem 1.25rem;
            }
            .package-card .icon {
                font-size: 2.2rem;
            }
            .package-card .name {
                font-size: 1.1rem;
            }
            .package-card .price {
                font-size: 1.3rem;
            }
            .post-selector .label {
                font-size: 0.8rem;
            }
            .payment-info {
                font-size: 0.78rem;
                padding: 0.6rem 1rem;
            }
        }
    </style>
</head>
<body>

<div class="premium-container">

    <!-- ========================================== -->
    <!-- PAGE HEADER (style index.php) -->
    <!-- ========================================== -->
    <div class="page-header">
        <span class="premium-label"><i class="fas fa-crown"></i> Premium</span>
        <h1>Boost Iklan <span>Anda</span></h1>
        <p class="subtitle">Tingkatkan visibilitas dan jangkauan iklan Anda dengan paket premium eksklusif</p>
        <div class="header-line"></div>
        <span class="badge-top">⭐ Premium Marketplace</span>
    </div>

    <!-- ========================================== -->
    <!-- PAYMENT INFO -->
    <!-- ========================================== -->
    <div class="payment-info">
        <i class="fas fa-credit-card"></i>
        <strong>Pembayaran via Midtrans:</strong> QRIS, Bank Transfer, E-Wallet (GoPay, OVO, DANA), Kartu Kredit.
        <span class="highlight-pay">Pembayaran aman dan terpercaya!</span>
    </div>

    <!-- ========================================== -->
    <!-- POST SELECTOR -->
    <!-- ========================================== -->
    <div class="post-selector">
        <span class="label"><i class="fas fa-bullhorn"></i> Pilih Iklan:</span>
        <div class="post-list">
            <?php if (mysqli_num_rows($posts) > 0): ?>
                <?php while ($row = mysqli_fetch_assoc($posts)): 
                    $is_active = ($selected_post_id == $row['id']);
                ?>
                    <a href="?post_id=<?php echo $row['id']; ?>" 
                       class="post-item <?php echo $is_active ? 'active' : ''; ?>">
                        <?php echo htmlspecialchars(substr($row['judul'], 0, 25)) . (strlen($row['judul']) > 25 ? '...' : ''); ?>
                        <?php if ($row['is_premium'] == '1'): ?>
                            <span class="badge-premium">Premium</span>
                        <?php endif; ?>
                    </a>
                <?php endwhile; ?>
            <?php else: ?>
                <span class="empty-posts">
                    <i class="fas fa-info-circle"></i> 
                    Anda belum memiliki iklan. 
                    <a href="tambah_iklan.php">Buat iklan sekarang</a>
                </span>
            <?php endif; ?>
        </div>
    </div>

    <!-- ========================================== -->
    <!-- ALERT SELECTED POST -->
    <!-- ========================================== -->
    <?php if ($selected_post_id > 0): ?>
        <div class="premium-alert">
            <span class="icon">📌</span>
            <span class="text">
                <strong>Iklan dipilih:</strong> ID #<?php echo $selected_post_id; ?> 
                — Pilih paket di bawah untuk mengaktifkan premium.
            </span>
            <a href="premium.php" class="btn-change">
                <i class="fas fa-sync-alt"></i> Ganti Iklan
            </a>
        </div>
    <?php endif; ?>

    <!-- ========================================== -->
    <!-- SECTION TITLE -->
    <!-- ========================================== -->
    <div class="section-title">
        <h3>Pilih Paket Premium</h3>
        <div class="line"></div>
    </div>

    <!-- ========================================== -->
    <!-- PACKAGES -->
    <!-- ========================================== -->
    <div class="packages-grid">

        <!-- BRONZE -->
        <div class="package-card bronze">
            <div class="icon">🥉</div>
            <div class="name">Bronze</div>
            <div class="price">Rp 25.000 <small>/ 7 hari</small></div>
            <div class="divider"></div>
            <ul class="features">
                <li><span class="check">✓</span> Label Premium</li>
                <li><span class="check">✓</span> Muncul di Atas</li>
                <li><span class="check">✓</span> Prioritas Standar</li>
            </ul>
            <?php if ($selected_post_id > 0): ?>
                <a href="?paket=Bronze&post_id=<?php echo $selected_post_id; ?>" 
                   class="btn-select"
                   onclick="return confirm('Lanjutkan pembayaran paket Bronze sebesar Rp 25.000?')">
                    🥉 Beli Bronze - Rp 25.000
                </a>
            <?php else: ?>
                <a href="#" class="btn-select" style="opacity:0.5;cursor:not-allowed;pointer-events:none;">
                    🥉 Pilih Iklan Dulu
                </a>
            <?php endif; ?>
        </div>

        <!-- SILVER -->
        <div class="package-card silver">
            <div class="popular-badge">⭐ POPULER</div>
            <div class="icon">🥈</div>
            <div class="name">Silver</div>
            <div class="price">Rp 50.000 <small>/ 14 hari</small></div>
            <div class="divider"></div>
            <ul class="features">
                <li><span class="check">✓</span> Label Premium</li>
                <li><span class="check">✓</span> Prioritas Pencarian</li>
                <li><span class="check">✓</span> Durasi 14 Hari</li>
            </ul>
            <?php if ($selected_post_id > 0): ?>
                <a href="?paket=Silver&post_id=<?php echo $selected_post_id; ?>" 
                   class="btn-select"
                   onclick="return confirm('Lanjutkan pembayaran paket Silver sebesar Rp 50.000?')">
                    🥈 Beli Silver - Rp 50.000
                </a>
            <?php else: ?>
                <a href="#" class="btn-select" style="opacity:0.5;cursor:not-allowed;pointer-events:none;">
                    🥈 Pilih Iklan Dulu
                </a>
            <?php endif; ?>
        </div>

        <!-- GOLD -->
        <div class="package-card gold">
            <div class="icon">🥇</div>
            <div class="name">Gold</div>
            <div class="price">Rp 100.000 <small>/ 30 hari</small></div>
            <div class="divider"></div>
            <ul class="features">
                <li><span class="check">✓</span> Top Listing</li>
                <li><span class="check">✓</span> Prioritas Utama</li>
                <li><span class="check">✓</span> Durasi 30 Hari</li>
            </ul>
            <?php if ($selected_post_id > 0): ?>
                <a href="?paket=Gold&post_id=<?php echo $selected_post_id; ?>" 
                   class="btn-select"
                   onclick="return confirm('Lanjutkan pembayaran paket Gold sebesar Rp 100.000?')">
                    🥇 Beli Gold - Rp 100.000
                </a>
            <?php else: ?>
                <a href="#" class="btn-select" style="opacity:0.5;cursor:not-allowed;pointer-events:none;">
                    🥇 Pilih Iklan Dulu
                </a>
            <?php endif; ?>
        </div>

    </div>

    <!-- ========================================== -->
    <!-- FOOTER ACTIONS -->
    <!-- ========================================== -->
    <div class="footer-actions">
        <a href="my_boosts.php" class="btn-action btn-history">
            <i class="fas fa-history"></i> Lihat Riwayat Premium
        </a>
        <a href="index.php" class="btn-action btn-back">
            <i class="fas fa-arrow-left"></i> Kembali ke Marketplace
        </a>
    </div>

</div>

<?php include "../includes/footer.php"; ?>
</body>
</html>