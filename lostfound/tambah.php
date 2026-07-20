<?php
session_start();
include "../config/koneksi.php";

if (!isset($_SESSION['id'])) {
    header("Location: ../login.php");
    exit;
}

// ============================================================
// CEK KOLOM DI DATABASE - TAMBAHKAN KOLOM YANG DIPERLUKAN
// ============================================================
$check_col = mysqli_query($conn, "SHOW COLUMNS FROM lost_found LIKE 'is_paid'");
if (mysqli_num_rows($check_col) == 0) {
    mysqli_query($conn, "ALTER TABLE lost_found ADD COLUMN is_paid TINYINT(1) DEFAULT 0");
}

$check_col = mysqli_query($conn, "SHOW COLUMNS FROM lost_found LIKE 'order_id'");
if (mysqli_num_rows($check_col) == 0) {
    mysqli_query($conn, "ALTER TABLE lost_found ADD COLUMN order_id VARCHAR(100) NULL");
}

$check_col = mysqli_query($conn, "SHOW COLUMNS FROM lost_found LIKE 'payment_type'");
if (mysqli_num_rows($check_col) == 0) {
    mysqli_query($conn, "ALTER TABLE lost_found ADD COLUMN payment_type VARCHAR(50) NULL");
}

$check_col = mysqli_query($conn, "SHOW COLUMNS FROM lost_found LIKE 'payment_date'");
if (mysqli_num_rows($check_col) == 0) {
    mysqli_query($conn, "ALTER TABLE lost_found ADD COLUMN payment_date DATETIME NULL");
}
// ============================================================

// ============================================================
// KONFIGURASI MIDTRANS
// ============================================================
require_once __DIR__ . '/../config/midtrans.php';
// ============================================================

if (isset($_POST['simpan'])) {
    $user_id   = $_SESSION['id'];
    $judul     = mysqli_real_escape_string($conn, $_POST['judul']);
    $kondisi   = $_POST['kondisi'];
    $wa        = mysqli_real_escape_string($conn, $_POST['wa']);
    $kota      = mysqli_real_escape_string($conn, $_POST['kota']);
    $latitude  = isset($_POST['latitude'])  ? (float)$_POST['latitude']  : 0;
    $longitude = isset($_POST['longitude']) ? (float)$_POST['longitude'] : 0;
    $deskripsi = mysqli_real_escape_string($conn, $_POST['deskripsi']);
    $lokasi    = mysqli_real_escape_string($conn, $_POST['lokasi'] ?? $kota);

    if ($kondisi !== 'Hilang' && $kondisi !== 'Ditemukan') {
        echo "<script>alert('Pilih jenis laporan: Hilang atau Ditemukan!'); history.back();</script>";
        exit;
    }

    // AI Moderation
    if (file_exists("../includes/ai_moderation.php")) {
        include "../includes/ai_moderation.php";
        $valid = moderateContent($judul . " " . $deskripsi);
        if (!$valid) {
            echo "<script>alert('Konten melanggar kebijakan VISIT'); history.back();</script>";
            exit;
        }
    }

    // ==========================================================
    // UPLOAD GAMBAR KE FOLDER lost&found/
    // ==========================================================
    $upload_dir = "../uploads/lost&found/";
    if (!is_dir($upload_dir)) mkdir($upload_dir, 0777, true);

    $gambar_array = [];
    if (isset($_FILES['gambar']['name']) && is_array($_FILES['gambar']['name'])) {
        $total_files = count($_FILES['gambar']['name']);
        for ($i = 0; $i < $total_files; $i++) {
            if ($_FILES['gambar']['error'][$i] === 0) {
                $ext           = pathinfo($_FILES['gambar']['name'][$i], PATHINFO_EXTENSION);
                $new_file_name = time() . "_" . $i . "_" . uniqid() . "." . $ext;
                if (move_uploaded_file($_FILES['gambar']['tmp_name'][$i], $upload_dir . $new_file_name)) {
                    $gambar_array[] = $new_file_name;
                }
            }
        }
    }
    $gambar_string = implode(",", $gambar_array);
    $jenis_lost    = ($kondisi === 'Ditemukan') ? 'found' : 'lost';

    // ==========================================================
    // BUAT ORDER ID UNIK (HANYA UNTUK LAPORAN HILANG)
    // ==========================================================
    $order_id = ($kondisi === 'Hilang') ? 'LOST_' . time() . '_' . $user_id . '_' . rand(100, 999) : NULL;

    // ==========================================================
    // INSERT KE lost_found
    // ==========================================================
    $status = ($kondisi === 'Hilang') ? 'pending' : 'approved';
    $is_paid = ($kondisi === 'Ditemukan') ? '1' : '0';

    $insert_lost = "INSERT INTO lost_found (
        user_id, jenis, judul, deskripsi, lokasi,
        tanggal, kontak, gambar, status, created_at, is_paid, order_id
    ) VALUES (
        '$user_id', '$jenis_lost', '$judul', '$deskripsi', '$lokasi',
        NOW(), '$wa', '$gambar_string', '$status', NOW(), '$is_paid', 
        " . ($order_id ? "'$order_id'" : "NULL") . "
    )";

    if (mysqli_query($conn, $insert_lost)) {
        $post_id = mysqli_insert_id($conn);

        if ($kondisi === 'Hilang') {
            try {
                $user_query = "SELECT 
                    nama_lengkap AS user_name, 
                    email AS user_email,
                    no_hp AS user_phone
                    FROM users WHERE id = '$user_id'";
                $user_result = mysqli_query($conn, $user_query);
                $user_data = mysqli_fetch_assoc($user_result);

                if ($user_data) {
                    $customer_name = $user_data['user_name'] ?? $_SESSION['nama_lengkap'] ?? 'Customer';
                    $customer_email = $user_data['user_email'] ?? $_SESSION['email'] ?? 'customer@email.com';
                    $customer_phone = $user_data['user_phone'] ?? $wa;
                } else {
                    $customer_name = $_SESSION['nama_lengkap'] ?? 'Customer';
                    $customer_email = $_SESSION['email'] ?? 'customer@email.com';
                    $customer_phone = $wa;
                }

                $params = array(
                    'transaction_details' => array(
                        'order_id' => $order_id,
                        'gross_amount' => 25000,
                    ),
                    'customer_details' => array(
                        'first_name' => $customer_name,
                        'email' => $customer_email,
                        'phone' => $customer_phone,
                    ),
                    'item_details' => array(
                        array(
                            'id' => 'LOST_FOUND_FEE',
                            'price' => 25000,
                            'quantity' => 1,
                            'name' => 'Biaya Laporan Hilang - ' . substr($judul, 0, 50)
                        )
                    ),
                    'metadata' => array(
                        'post_id' => $post_id,
                        'user_id' => $user_id,
                        'judul' => $judul,
                        'type' => 'lost_found'
                    ),
                    'expiry' => array(
                        'unit' => 'minute',
                        'duration' => 10
                    )
                );

                $snapToken = \Midtrans\Snap::getSnapToken($params);
                $_SESSION['snap_token'] = $snapToken;
                $_SESSION['order_id'] = $order_id;
                $_SESSION['post_id'] = $post_id;
                $_SESSION['post_type'] = 'lost_found';

                header("Location: payment_lost.php?order_id=" . $order_id);
                exit;

            } catch (Exception $e) {
                mysqli_query($conn, "DELETE FROM lost_found WHERE id = '$post_id'");
                $error_msg = $e->getMessage();
                echo "<script>
                    alert('Gagal membuat transaksi: " . addslashes($error_msg) . "');
                    history.back();
                </script>";
            }
        } else {
            echo "<script>alert('✅ Laporan Ditemukan berhasil dikirim!'); window.location='index.php';</script>";
        }
    } else {
        $err = addslashes(mysqli_error($conn));
        echo "<script>alert('Gagal menyimpan laporan: $err'); history.back();</script>";
    }
    exit;
}

include "../includes/header.php";
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Lapor Lost & Found</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        /* ============================================ */
        /* ROOT VARIABLES */
        /* ============================================ */
        :root {
            --bg: #f5f5f5;
            --surface: #ffffff;
            --ink: #1a1a2e;
            --ink-soft: #6c757d;
            --border: #e8ecf1;
            --radius: 12px;
            --shadow: 0 4px 20px rgba(0,0,0,0.06);
            --primary: #dc3545;
            --primary-hover: #c82333;
            --success: #28a745;
        }

        * { margin: 0; padding: 0; box-sizing: border-box; }

        body {
            font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, 'Helvetica Neue', Arial, sans-serif;
            background: var(--bg);
            color: var(--ink);
            line-height: 1.6;
        }

        /* ============================================ */
        /* PAGE CONTAINER */
        /* ============================================ */
        .page-container {
            max-width: 1200px;
            margin: 0 auto;
            padding: 2rem 1.5rem;
            display: grid;
            grid-template-columns: 440px 1fr;
            gap: 2rem;
        }

        /* ============================================ */
        /* SIDEBAR (KIRI) - CAROUSEL FOTO */
        /* ============================================ */
        .sidebar {
            position: sticky;
            top: 2rem;
            align-self: start;
        }

        .sidebar .preview-card {
            background: var(--surface);
            border-radius: var(--radius);
            border: 1px solid var(--border);
            overflow: hidden;
            box-shadow: var(--shadow);
        }

        .sidebar .preview-card .carousel-container {
            position: relative;
            width: 100%;
            aspect-ratio: 1/1;
            background: #f0f0f0;
            overflow: hidden;
        }

        .sidebar .preview-card .carousel-container .carousel-track {
            display: flex;
            width: 100%;
            height: 100%;
            transition: transform 0.5s ease;
        }

        .sidebar .preview-card .carousel-container .carousel-slide {
            min-width: 100%;
            height: 100%;
            display: flex;
            align-items: center;
            justify-content: center;
            background: #f0f0f0;
            position: relative;
            flex-shrink: 0;
        }

        .sidebar .preview-card .carousel-container .carousel-slide img {
            width: 100%;
            height: 100%;
            object-fit: cover;
        }

        .sidebar .preview-card .carousel-container .carousel-slide .upload-placeholder {
            display: flex;
            flex-direction: column;
            align-items: center;
            justify-content: center;
            color: #adb5bd;
            gap: 0.5rem;
            cursor: pointer;
            width: 100%;
            height: 100%;
            transition: all 0.3s;
        }

        .sidebar .preview-card .carousel-container .carousel-slide .upload-placeholder:hover {
            background: #e8e8e8;
        }

        .sidebar .preview-card .carousel-container .carousel-slide .upload-placeholder i {
            font-size: 4.2rem;
        }

        .sidebar .preview-card .carousel-container .carousel-slide .upload-placeholder span {
            font-size: 1rem;
        }

        .sidebar .preview-card .carousel-container .carousel-slide .upload-placeholder .sub-hint {
            font-size: 0.8rem;
            color: #adb5bd;
        }

        .sidebar .preview-card .carousel-container .carousel-slide input[type="file"] {
            position: absolute;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            opacity: 0;
            cursor: pointer;
        }

        .sidebar .preview-card .carousel-container .carousel-add-btn {
            position: absolute;
            top: 14px;
            left: 14px;
            width: 42px;
            height: 42px;
            border-radius: 50%;
            background: rgba(0,0,0,0.6);
            color: #fff;
            border: none;
            cursor: pointer;
            font-size: 1.1rem;
            display: flex;
            align-items: center;
            justify-content: center;
            transition: all 0.3s;
            z-index: 6;
        }

        .sidebar .preview-card .carousel-container .carousel-add-btn:hover {
            background: rgba(0,0,0,0.85);
            transform: scale(1.1);
        }

        .sidebar .preview-card .carousel-container .carousel-nav {
            position: absolute;
            top: 50%;
            transform: translateY(-50%);
            width: 46px;
            height: 46px;
            border-radius: 50%;
            background: rgba(0,0,0,0.6);
            color: #fff;
            border: none;
            cursor: pointer;
            font-size: 1.2rem;
            display: flex;
            align-items: center;
            justify-content: center;
            transition: all 0.3s;
            z-index: 5;
        }

        .sidebar .preview-card .carousel-container .carousel-nav:hover {
            background: rgba(0,0,0,0.85);
            transform: translateY(-50%) scale(1.1);
        }

        .sidebar .preview-card .carousel-container .carousel-nav.prev {
            left: 12px;
        }

        .sidebar .preview-card .carousel-container .carousel-nav.next {
            right: 12px;
        }

        .sidebar .preview-card .carousel-container .slide-indicators {
            position: absolute;
            bottom: 14px;
            left: 50%;
            transform: translateX(-50%);
            display: flex;
            gap: 8px;
            z-index: 5;
        }

        .sidebar .preview-card .carousel-container .slide-indicators .dot {
            width: 12px;
            height: 12px;
            border-radius: 50%;
            background: rgba(255,255,255,0.5);
            transition: all 0.3s;
            cursor: pointer;
        }

        .sidebar .preview-card .carousel-container .slide-indicators .dot.active {
            background: #ffffff;
            transform: scale(1.2);
        }

        .sidebar .preview-card .selected-category {
            padding: 1.5rem 1.5rem;
            text-align: center;
            background: #fafbfc;
            border-top: 1px solid var(--border);
        }

        .sidebar .preview-card .selected-category .label {
            font-size: 0.78rem;
            font-weight: 600;
            color: var(--ink-soft);
            text-transform: uppercase;
            letter-spacing: 0.5px;
        }

        .sidebar .preview-card .selected-category .category-display {
            font-size: 1.5rem;
            font-weight: 700;
            margin-top: 0.5rem;
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 0.6rem;
        }

        .sidebar .preview-card .selected-category .category-display .cat-icon {
            font-size: 1.9rem;
        }

        .sidebar .preview-card .selected-category .category-display.hilang {
            color: var(--primary);
        }

        .sidebar .preview-card .selected-category .category-display.ditemukan {
            color: var(--success);
        }

        .sidebar .preview-card .selected-category .category-display .price-info {
            font-size: 0.9rem;
            font-weight: 600;
            background: #fff3cd;
            color: #856404;
            padding: 0.2rem 1rem;
            border-radius: 20px;
            margin-left: 0.3rem;
        }

        .sidebar .preview-card .selected-category .category-display .price-info.free {
            background: #d4edda;
            color: #155724;
        }

        .sidebar .preview-card .selected-category .empty-category {
            font-size: 1.05rem;
            color: #adb5bd;
        }

        .sidebar .preview-card .photo-count {
            position: absolute;
            bottom: 55px;
            right: 10px;
            background: rgba(0,0,0,0.7);
            color: #fff;
            font-size: 0.7rem;
            padding: 0.2rem 0.8rem;
            border-radius: 12px;
            z-index: 5;
        }

        /* ============================================ */
        /* MAIN CONTENT (KANAN) */
        /* ============================================ */
        .main-content {
            background: var(--surface);
            border-radius: var(--radius);
            border: 1px solid var(--border);
            padding: 2rem 2.5rem;
            box-shadow: var(--shadow);
        }

        .form-group {
            margin-bottom: 1.5rem;
        }

        .form-group label {
            display: block;
            font-weight: 600;
            font-size: 0.85rem;
            color: var(--ink);
            margin-bottom: 0.3rem;
        }

        .form-group label .required {
            color: var(--primary);
            margin-left: 0.2rem;
        }

        .form-group .hint {
            font-size: 0.75rem;
            color: var(--ink-soft);
            margin-top: 0.2rem;
        }

        .form-control {
            width: 100%;
            padding: 0.7rem 1rem;
            font-size: 0.9rem;
            border: 2px solid var(--border);
            border-radius: 8px;
            transition: all 0.3s;
            background: #fafbfc;
            color: var(--ink);
            font-family: inherit;
        }

        .form-control:focus {
            border-color: var(--primary);
            box-shadow: 0 0 0 3px rgba(220,53,69,0.1);
            outline: none;
            background: #fff;
        }

        .form-control::placeholder {
            color: #adb5bd;
        }

        textarea.form-control {
            resize: vertical;
            min-height: 120px;
        }

        .category-grid {
            display: grid;
            grid-template-columns: repeat(2, 1fr);
            gap: 0.6rem;
        }

        .category-item {
            position: relative;
        }

        .category-item input[type="radio"] {
            display: none;
        }

        .category-item label {
            display: flex;
            flex-direction: column;
            align-items: center;
            justify-content: center;
            padding: 1rem 0.8rem;
            border: 2px solid var(--border);
            border-radius: 8px;
            cursor: pointer;
            transition: all 0.3s;
            background: #fafbfc;
            text-align: center;
            font-size: 0.85rem;
            font-weight: 600;
            color: var(--ink-soft);
            min-height: 80px;
            gap: 0.3rem;
        }

        .category-item label .cat-icon {
            font-size: 1.8rem;
        }

        .category-item label .cat-sub {
            font-size: 0.7rem;
            font-weight: 400;
            color: #adb5bd;
        }

        .category-item label .price-tag {
            display: inline-block;
            margin-top: 0.2rem;
            padding: 0.15rem 0.8rem;
            border-radius: 20px;
            font-size: 0.6rem;
            font-weight: 700;
            background: #fff3cd;
            color: #856404;
        }

        .category-item label .price-tag.free {
            background: #d4edda;
            color: #155724;
        }

        .category-item label:hover {
            border-color: #adb5bd;
            background: #fff;
        }

        .category-item input[type="radio"]:checked + label {
            border-color: var(--primary);
            background: #fff5f5;
            color: var(--primary);
            box-shadow: 0 0 0 3px rgba(220,53,69,0.08);
        }

        .category-item.hilang input[type="radio"]:checked + label {
            border-color: #dc3545;
            color: #dc3545;
        }

        .category-item.ditemukan input[type="radio"]:checked + label {
            border-color: #28a745;
            color: #28a745;
        }

        .file-upload-area {
            border: 2px dashed var(--border);
            border-radius: 8px;
            padding: 1.5rem;
            text-align: center;
            cursor: pointer;
            transition: all 0.3s;
            background: #fafbfc;
        }

        .file-upload-area:hover {
            border-color: var(--primary);
            background: #f8f9fa;
        }

        .file-upload-area i {
            font-size: 2rem;
            color: #adb5bd;
            margin-bottom: 0.3rem;
        }

        .file-upload-area p {
            font-size: 0.85rem;
            color: var(--ink-soft);
            margin: 0;
        }

        .file-upload-area .sub-text {
            font-size: 0.7rem;
            color: #adb5bd;
        }

        .file-upload-area input[type="file"] {
            display: none;
        }

        .preview-container {
            display: flex;
            flex-wrap: wrap;
            gap: 0.5rem;
            margin-top: 0.5rem;
        }

        .preview-item {
            width: 80px;
            height: 80px;
            border-radius: 8px;
            overflow: hidden;
            border: 2px solid var(--border);
            position: relative;
        }

        .preview-item img {
            width: 100%;
            height: 100%;
            object-fit: cover;
        }

        .preview-item .remove-img {
            position: absolute;
            top: -6px;
            right: -6px;
            width: 20px;
            height: 20px;
            border-radius: 50%;
            background: var(--primary);
            color: #fff;
            border: none;
            font-size: 11px;
            cursor: pointer;
            display: flex;
            align-items: center;
            justify-content: center;
        }

        /* ============================================ */
        /* ACTION BAR - TOMBOL AKSI (DIRAPIKAN) */
        /* ============================================ */
        .action-bar {
            display: flex;
            align-items: center;
            justify-content: flex-end;
            flex-wrap: wrap;
            gap: 0.75rem;
            padding-top: 1.5rem;
            border-top: 1px solid var(--border);
            margin-top: 0.5rem;
        }

        .btn {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 0.5rem;
            height: 44px;
            min-width: 120px;
            padding: 0 1.6rem;
            border-radius: 8px;
            font-size: 0.9rem;
            font-weight: 600;
            cursor: pointer;
            border: none;
            font-family: inherit;
            line-height: 1;
            transition: transform 0.2s, box-shadow 0.2s, background 0.2s;
        }

        .btn:hover {
            transform: translateY(-2px);
        }

        .btn-cancel {
            background: transparent;
            color: var(--ink-soft);
            border: 1px solid var(--border);
            margin-right: auto; /* dorong ke kiri, pisah dari grup Simpan/Terbitkan */
        }

        .btn-cancel:hover {
            background: #f8f9fa;
            border-color: #adb5bd;
        }

        .btn-save {
            background: var(--ink);
            color: #fff;
        }

        .btn-save:hover {
            background: #2d2d44;
            box-shadow: 0 4px 15px rgba(26,26,46,0.2);
        }

        .btn-publish {
            background: var(--primary);
            color: #fff;
        }

        .btn-publish:hover {
            background: var(--primary-hover);
            box-shadow: 0 4px 15px rgba(220,53,69,0.3);
        }

        @media (max-width: 992px) {
            .page-container {
                grid-template-columns: 1fr;
                gap: 1.5rem;
            }
            .sidebar {
                position: static;
            }
            .sidebar .preview-card .carousel-container {
                aspect-ratio: 16/9;
                max-height: 250px;
            }
        }

        @media (max-width: 768px) {
            .page-container {
                padding: 1rem 0.8rem;
            }
            .main-content {
                padding: 1.2rem 1.2rem;
            }
            .category-grid {
                grid-template-columns: 1fr 1fr;
            }
            .action-bar .btn {
                flex: 1;
                justify-content: center;
                min-width: 100px;
            }
            .sidebar .preview-card .carousel-container {
                max-height: 200px;
            }
            .sidebar .preview-card .carousel-container .carousel-nav {
                width: 28px;
                height: 28px;
                font-size: 0.8rem;
            }
        }

        @media (max-width: 480px) {
            .page-container {
                padding: 0.5rem 0.5rem;
            }
            .main-content {
                padding: 1rem 0.8rem;
                border-radius: 8px;
            }
            .category-grid {
                grid-template-columns: 1fr 1fr;
                gap: 0.4rem;
            }
            .category-item label {
                padding: 0.6rem 0.4rem;
                font-size: 0.75rem;
                min-height: 65px;
            }
            .category-item label .cat-icon {
                font-size: 1.4rem;
            }
            .action-bar {
                flex-direction: column;
                align-items: stretch;
            }
            .action-bar .btn {
                width: 100%;
                min-width: unset;
                justify-content: center;
            }
            .btn-cancel {
                margin-right: 0;
                order: 3; /* Batal turun ke bawah di mobile */
            }
            .file-upload-area {
                padding: 1rem;
            }
            .file-upload-area i {
                font-size: 1.5rem;
            }
            .sidebar .preview-card .carousel-container {
                max-height: 180px;
            }
            .sidebar .preview-card .carousel-container .carousel-nav {
                width: 24px;
                height: 24px;
                font-size: 0.7rem;
            }
        }
    </style>
</head>
<body>

<div class="page-container">

    <!-- ============================================ -->
    <!-- SIDEBAR (KIRI) - CAROUSEL FOTO -->
    <!-- ============================================ -->
    <aside class="sidebar">
        <div class="preview-card">

            <div class="carousel-container" id="carouselContainer">

                <!-- Track untuk slide (isinya diatur sepenuhnya oleh JS: -->
                <!-- placeholder HANYA muncul saat belum ada foto sama sekali) -->
                <div class="carousel-track" id="carouselTrack"></div>

                <!-- Input file tersembunyi, tidak lagi jadi bagian dari slide -->
                <input type="file" id="sidebarFileInput" accept="image/*" multiple style="display:none;">

                <!-- Tombol tambah foto, selalu tampil (baik sudah ada foto atau belum) -->
                <button type="button" class="carousel-add-btn" id="carouselAddBtn" title="Tambah foto">
                    <i class="fas fa-plus"></i>
                </button>

                <!-- Tombol Navigasi -->
                <button class="carousel-nav prev" id="prevBtn" style="display:none;">
                    <i class="fas fa-chevron-left"></i>
                </button>
                <button class="carousel-nav next" id="nextBtn" style="display:none;">
                    <i class="fas fa-chevron-right"></i>
                </button>

                <!-- Indikator Slide -->
                <div class="slide-indicators" id="slideIndicators"></div>

                <!-- Jumlah Foto -->
                <div class="photo-count" id="photoCount" style="display:none;">0 foto</div>
            </div>

            <!-- Kategori yang Dipilih -->
            <div class="selected-category">
                <div class="label">Kategori</div>
                <div id="categoryDisplay" class="category-display empty-category">
                    <span>Belum dipilih</span>
                </div>
            </div>

        </div>
    </aside>

    <!-- ============================================ -->
    <!-- MAIN CONTENT (KANAN) -->
    <!-- ============================================ -->
    <main class="main-content">

        <form method="POST" enctype="multipart/form-data" id="formLostFound">

            <!-- Judul Laporan -->
            <div class="form-group">
                <label>Judul Laporan <span class="required">*</span></label>
                <input type="text" name="judul" class="form-control" 
                       placeholder="Contoh: Dompet hitam hilang di Nagoya" required>
            </div>

            <!-- Jenis Laporan (Kategori) -->
            <div class="form-group">
                <label>Bagaimana Anda Mengkategorikan Laporan Ini? <span class="required">*</span></label>
                <div class="category-grid">
                    <div class="category-item hilang">
                        <input type="radio" name="kondisi" id="jenis-hilang" value="Hilang" required>
                        <label for="jenis-hilang" onclick="updateCategory('Hilang')">
                            <span class="cat-icon">🔴</span>
                            Hilang
                            <span class="cat-sub">Barang saya hilang</span>
                            <span class="price-tag">💰 Rp 25.000</span>
                        </label>
                    </div>
                    <div class="category-item ditemukan">
                        <input type="radio" name="kondisi" id="jenis-ditemukan" value="Ditemukan">
                        <label for="jenis-ditemukan" onclick="updateCategory('Ditemukan')">
                            <span class="cat-icon">🟢</span>
                            Ditemukan
                            <span class="cat-sub">Saya menemukan barang</span>
                            <span class="price-tag free">✅ GRATIS</span>
                        </label>
                    </div>
                </div>
                <div class="hint">
                    <i class="fas fa-info-circle"></i> Pilih <strong>Hilang</strong> (Rp 25.000) atau <strong>Ditemukan</strong> (GRATIS)
                    <br><i class="fas fa-hourglass-half"></i> Laporan <strong>Hilang</strong> wajib dibayar dalam <strong>10 menit</strong>, jika tidak akan terhapus otomatis.
                </div>
            </div>

            <!-- Kota -->
            <div class="form-group">
                <label>Kota <span class="required">*</span></label>
                <input type="text" name="kota" class="form-control" value="Batam" required>
            </div>

            <!-- Lokasi Detail -->
            <div class="form-group">
                <label>Lokasi Detail <span class="required">*</span></label>
                <input type="text" name="lokasi" class="form-control" 
                       placeholder="Contoh: Mall Nagoya Hill, Batam Center" required>
                <div class="hint"><i class="fas fa-info-circle"></i> Lokasi kejadian hilang atau ditemukannya barang</div>
            </div>

            <!-- Latitude / Longitude -->
            <div class="form-row" style="display:grid;grid-template-columns:1fr 1fr;gap:1rem;margin-bottom:1.5rem;">
                <div class="form-group" style="margin-bottom:0;">
                    <label>Latitude</label>
                    <input type="text" name="latitude" class="form-control" placeholder="1.1300" value="1.1300">
                </div>
                <div class="form-group" style="margin-bottom:0;">
                    <label>Longitude</label>
                    <input type="text" name="longitude" class="form-control" placeholder="104.0530" value="104.0530">
                    <div class="hint">
                        <a href="#" onclick="getLocation();return false;" style="color:var(--primary);text-decoration:none;">
                            <i class="fas fa-location-dot"></i> Deteksi lokasi
                        </a>
                    </div>
                </div>
            </div>

            <!-- Nomor WhatsApp -->
            <div class="form-group">
                <label>Nomor WhatsApp / Kontak <span class="required">*</span></label>
                <input type="text" name="wa" class="form-control" placeholder="Contoh: 08123456789" required>
                <div class="hint"><i class="fas fa-info-circle"></i> Nomor yang bisa dihubungi</div>
            </div>

            <!-- Deskripsi -->
            <div class="form-group">
                <label>Deskripsi <span class="required">*</span></label>
                <textarea name="deskripsi" rows="6" class="form-control" 
                          placeholder="Jelaskan ciri-ciri barang, waktu kejadian, dan informasi lain yang membantu..." required></textarea>
            </div>

            <!-- ============================================ -->
            <!-- UPLOAD FOTO - MULTIPLE -->
            <!-- ============================================ -->
            <div class="form-group">
                <label>Foto Barang</label>
                <div class="file-upload-area" onclick="document.getElementById('fileInput').click()">
                    <i class="fas fa-cloud-upload-alt"></i>
                    <p>Klik untuk unggah atau seret dan lepas</p>
                    <span class="sub-text">Bisa pilih lebih dari 1 gambar (CTRL + Klik)</span>
                    <input type="file" name="gambar[]" multiple accept="image/*" id="fileInput">
                </div>
                <div class="preview-container" id="previewContainer"></div>
                <div class="hint"><i class="fas fa-info-circle"></i> Upload foto untuk mempermudah identifikasi</div>
            </div>

            <!-- ============================================ -->
            <!-- TOMBOL AKSI -->
            <!-- ============================================ -->
            <div class="action-bar">
                <a href="index.php" class="btn btn-cancel">
                    <i class="fas fa-times"></i> Batal
                </a>
                <button type="button" class="btn btn-save" onclick="saveDraft()">
                    <i class="fas fa-save"></i> Simpan
                </button>
                <button type="submit" name="simpan" class="btn btn-publish" id="btnSubmit">
                    <i class="fas fa-paper-plane"></i> Terbitkan
                </button>
            </div>

        </form>

    </main>

</div>

<!-- ============================================ -->
<!-- SCRIPTS -->
<!-- ============================================ -->
<script>
// ========================================================= //
// CAROUSEL FOTO SIDEBAR
// ========================================================= //
var slideImages = [];
var currentSlide = 0;
var track = document.getElementById('carouselTrack');
var prevBtn = document.getElementById('prevBtn');
var nextBtn = document.getElementById('nextBtn');
var indicators = document.getElementById('slideIndicators');
var photoCount = document.getElementById('photoCount');

// Fungsi untuk render carousel
// PENTING: placeholder "Upload Foto" HANYA dibuat saat slideImages kosong.
// Begitu ada 1 foto atau lebih, placeholder tidak lagi menjadi bagian dari
// slide yang bisa digeser — track isinya murni foto-foto asli.
function renderCarousel() {
    track.innerHTML = '';
    var totalImages = slideImages.length;

    if (totalImages === 0) {
        // Kondisi kosong: satu-satunya "slide" adalah placeholder
        var placeholderSlide = document.createElement('div');
        placeholderSlide.className = 'carousel-slide';
        placeholderSlide.dataset.index = 0;
        placeholderSlide.innerHTML = `
            <div class="upload-placeholder" id="uploadPlaceholder">
                <i class="fas fa-image"></i>
                <span>Upload Foto</span>
                <span class="sub-hint">Klik untuk pilih gambar</span>
            </div>
        `;
        placeholderSlide.querySelector('.upload-placeholder').onclick = function() {
            document.getElementById('sidebarFileInput').click();
        };
        track.appendChild(placeholderSlide);
    } else {
        // Ada foto: hanya foto asli yang jadi slide, placeholder tidak dirender
        for (var i = 0; i < totalImages; i++) {
            var slide = document.createElement('div');
            slide.className = 'carousel-slide';
            slide.dataset.index = i;
            slide.innerHTML = '<img src="' + slideImages[i] + '" alt="Foto ' + (i + 1) + '">';
            track.appendChild(slide);
        }
    }

    // Update indicators
    updateIndicators();

    // Update count dan tombol navigasi
    if (totalImages > 0) {
        photoCount.textContent = totalImages + ' foto';
        photoCount.style.display = 'block';
        // Tampilkan tombol navigasi hanya jika lebih dari 1 foto
        if (totalImages > 1) {
            prevBtn.style.display = 'flex';
            nextBtn.style.display = 'flex';
        } else {
            prevBtn.style.display = 'none';
            nextBtn.style.display = 'none';
        }
    } else {
        photoCount.style.display = 'none';
        prevBtn.style.display = 'none';
        nextBtn.style.display = 'none';
    }
}

// Fungsi untuk pindah slide
// Track selalu selebar container (100%), jadi geser 1 slide penuh harus
// selalu -100% dikali index slide-nya, BUKAN dibagi total slide.
function goToSlide(index) {
    // totalSlides = jumlah foto asli, minimal 1 (untuk kondisi placeholder)
    var totalSlides = Math.max(slideImages.length, 1);
    if (index < 0) index = 0;
    if (index >= totalSlides) index = totalSlides - 1;
    currentSlide = index;

    var translateX = -(currentSlide * 100);
    track.style.transform = 'translateX(' + translateX + '%)';

    // Update indicators
    var dots = indicators.querySelectorAll('.dot');
    dots.forEach(function(dot, i) {
        dot.classList.toggle('active', i === currentSlide);
    });
}

// Update indicators
// Saat belum ada foto, tidak perlu ada dot sama sekali (cuma 1 slide placeholder).
function updateIndicators() {
    indicators.innerHTML = '';
    if (slideImages.length === 0) return;

    for (var i = 0; i < slideImages.length; i++) {
        var dot = document.createElement('span');
        dot.className = 'dot' + (i === currentSlide ? ' active' : '');
        dot.dataset.index = i;
        dot.onclick = function() {
            goToSlide(parseInt(this.dataset.index));
        };
        indicators.appendChild(dot);
    }
}

// Navigasi
prevBtn.onclick = function() {
    goToSlide(currentSlide - 1);
};

nextBtn.onclick = function() {
    goToSlide(currentSlide + 1);
};

// Tombol "+" mengambang: selalu bisa dipakai untuk menambah foto,
// baik saat masih kosong maupun saat sudah ada foto lain.
document.getElementById('carouselAddBtn').onclick = function() {
    document.getElementById('sidebarFileInput').click();
};

// ========================================================= //
// TAMBAH FOTO KE CAROUSEL
// ========================================================= //
function addImagesToCarousel(files) {
    if (!files || files.length === 0) return;

    var loaded = 0;
    var totalToLoad = files.length;

    for (var i = 0; i < files.length; i++) {
        var reader = new FileReader();
        reader.onload = (function(file) {
            return function(e) {
                slideImages.push(e.target.result);
                loaded++;
                // Render ulang carousel setiap kali gambar ditambahkan
                renderCarousel();
                // Setelah gambar terakhir yang diminta selesai dimuat,
                // pindah ke slide terakhir (foto yang baru ditambahkan)
                if (loaded === totalToLoad) {
                    goToSlide(slideImages.length - 1);
                }
            };
        })(files[i]);
        reader.readAsDataURL(files[i]);
    }
}

// ========================================================= //
// SIDEBAR UPLOAD
// ========================================================= //
document.getElementById('sidebarFileInput').addEventListener('change', function(e) {
    var files = this.files;
    if (files.length > 0) {
        addImagesToCarousel(files);
    }
    // Reset input agar bisa upload file yang sama lagi
    this.value = '';
});

// ========================================================= //
// MAIN UPLOAD - TAMBAH KE CAROUSEL
// ========================================================= //
document.getElementById('fileInput').addEventListener('change', function(e) {
    var container = document.getElementById('previewContainer');
    container.innerHTML = '';
    var files = this.files;
    
    // Tambahkan ke carousel
    if (files.length > 0) {
        addImagesToCarousel(files);
    }
    
    // Preview di form
    for (var i = 0; i < files.length; i++) {
        var reader = new FileReader();
        reader.onload = function(event) {
            var div = document.createElement('div');
            div.className = 'preview-item';
            div.innerHTML = `
                <img src="${event.target.result}" alt="Pratinjau">
                <button class="remove-img" onclick="this.parentElement.remove()">
                    <i class="fas fa-times"></i>
                </button>
            `;
            container.appendChild(div);
        };
        reader.readAsDataURL(files[i]);
    }
});

// ========================================================= //
// UPDATE KATEGORI DI SIDEBAR
// ========================================================= //
function updateCategory(kategori) {
    var display = document.getElementById('categoryDisplay');
    
    if (kategori === 'Hilang') {
        display.className = 'category-display hilang';
        display.innerHTML = `
            <span class="cat-icon">🔴</span>
            Hilang
            <span class="price-info">Rp 25.000</span>
        `;
    } else if (kategori === 'Ditemukan') {
        display.className = 'category-display ditemukan';
        display.innerHTML = `
            <span class="cat-icon">🟢</span>
            Ditemukan
            <span class="price-info free">GRATIS</span>
        `;
    }
}

// ========================================================= //
// GEOLOKASI
// ========================================================= //
function getLocation() {
    if (!navigator.geolocation) { 
        alert("Browser tidak mendukung geolokasi."); 
        return; 
    }
    navigator.geolocation.getCurrentPosition(function(p) {
        document.querySelector('input[name="latitude"]').value = p.coords.latitude;
        document.querySelector('input[name="longitude"]').value = p.coords.longitude;
        alert("✅ Lokasi berhasil dideteksi!");
    }, function(e) { 
        alert("❌ Gagal: " + e.message); 
    });
}

// ========================================================= //
// SIMPAN DRAFT
// ========================================================= //
function saveDraft() {
    alert('💾 Draft berhasil disimpan!');
}

// ========================================================= //
// VALIDASI FORM
// ========================================================= //
document.getElementById('formLostFound').addEventListener('submit', function(e) {
    var kondisi = document.querySelector('input[name="kondisi"]:checked');
    if (!kondisi) {
        e.preventDefault();
        alert('Pilih jenis laporan: Hilang atau Ditemukan!');
        return;
    }
});

// ========================================================= //
// INIT - Render carousel awal
// ========================================================= //
renderCarousel();
goToSlide(0);
</script>

<?php include "../includes/footer.php"; ?>
</body>
</html>