<?php
if(session_status() == PHP_SESSION_NONE)
{
    session_start();
}

// Gunakan path absolut dari root
include $_SERVER['DOCUMENT_ROOT'] . "/visit/config/koneksi.php";

/*
|--------------------------------------------------------------------------
| Hitung pesan chat yang belum dibaca
|--------------------------------------------------------------------------
*/

$unread_chat = 0;

if(isset($_SESSION['id']))
{
    if(isset($conn) && $conn) {
        $result = mysqli_fetch_array(
        mysqli_query($conn,"
        SELECT COUNT(*) AS total
        FROM marketplace_messages
        WHERE is_read='0'
        AND sender_id!='".$_SESSION['id']."'
        ")
        );

        $unread_chat = $result['total'];
    }
}

/*
|--------------------------------------------------------------------------
| Hitung notifikasi yang belum dibaca
|--------------------------------------------------------------------------
*/

$notif_count = 0;

if(isset($_SESSION['id']))
{
    if(isset($conn) && $conn) {
        $notif = mysqli_fetch_array(
        mysqli_query($conn,"
        SELECT COUNT(*) AS total
        FROM notifications
        WHERE user_id='".$_SESSION['id']."'
        AND is_read='0'
        ")
        );

        $notif_count = $notif['total'];
    }
}

// ========================================== //
// AMBIL DATA USER TERMASUK FOTO PROFILE
// ========================================== //
$user_data = null;
$userName = 'User';
$userPhoto = '';
$displayName = 'User';

if(isset($_SESSION['id']))
{
    if(isset($conn) && $conn) {
        $user_id = (int)$_SESSION['id'];
        // HANYA ambil kolom yang ADA di tabel users
        $query_user = mysqli_query($conn, "SELECT id, nama_lengkap, email, foto FROM users WHERE id = $user_id");
        if($query_user && mysqli_num_rows($query_user) > 0) {
            $user_data = mysqli_fetch_assoc($query_user);
            // Menggunakan nama_lengkap (tanpa username)
            $userName = isset($user_data['nama_lengkap']) ? htmlspecialchars($user_data['nama_lengkap']) : 'User';
            
            // Ambil foto profile
            if(!empty($user_data['foto']) && $user_data['foto'] != '') {
                // Cek apakah file foto ada di folder uploads/profile
                $foto_path = $_SERVER['DOCUMENT_ROOT'] . "/visit/uploads/profile/" . $user_data['foto'];
                if(file_exists($foto_path)) {
                    $userPhoto = "/visit/uploads/profile/" . $user_data['foto'];
                } else {
                    $userPhoto = "";
                }
            }
        }
    }
}

// Jika tidak ada foto profile, gunakan default
if(empty($userPhoto)) {
    $userPhoto = "/visit/images/default-avatar.png";
}

// Potong nama jika terlalu panjang untuk tampilan di navbar
$displayName = strlen($userName) > 15 ? substr($userName, 0, 13) . '…' : $userName;

// ========================================== //
// CEK STATUS LOGIN UNTUK CHAT ADMIN
// ========================================== //
$isLoggedIn = isset($_SESSION['id']);

// ========================================== //
// SEMBUNYIKAN TOMBOL FLOATING "CHAT ADMIN"
// KETIKA SEDANG BERADA DI HALAMAN chat/admin.php
// (supaya tidak menimpa tombol kirim di halaman chat)
// ========================================== //
$current_dir  = basename(dirname($_SERVER['SCRIPT_NAME']));   // contoh: "chat"
$current_file = basename($_SERVER['SCRIPT_NAME']);            // contoh: "admin.php"
$hide_chat_float = ($current_dir === 'chat' && $current_file === 'admin.php');
?>

<!DOCTYPE html>
<html>
<head>

<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">

<link rel="manifest" href="/visit/manifest.json">
<meta name="theme-color" content="#17685F">

<meta name="description" content="VISIT Portal Digital Kota Batam">
<meta name="keywords" content="Batam, Wisata Batam, Kuliner Batam, Marketplace Batam, UMKM Batam, Business Directory Batam">

<meta property="og:title" content="VISIT Batam">
<meta property="og:type" content="website">
<meta property="og:description" content="Portal Digital Kota Batam">
<meta property="og:url" content="https://visitbatam.com">
<meta property="og:image" content="https://visitbatam.com/assets/images/logo-visit.png">

<meta name="twitter:card" content="summary_large_image">
<meta name="twitter:title" content="VISIT Batam">
<meta name="twitter:description" content="Portal Digital Kota Batam">

<link rel="canonical" href="<?php echo 'https://' . $_SERVER['HTTP_HOST'] . $_SERVER['REQUEST_URI']; ?>">

<title>VISIT BATAM</title>

<!-- Google Fonts (sama dengan index.php) -->
<link rel="preconnect" href="https://fonts.googleapis.com">
<link href="https://fonts.googleapis.com/css2?family=Fraunces:opsz,wght@9..144,300..900&family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">

<!-- Font Awesome -->
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">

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
   RESET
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
    padding-top: 0;
}

a {
    text-decoration: none;
    color: inherit;
}

/* ============================================================
   NAVBAR - DESAIN BARU SESUAI INDEX.PHP
   ============================================================ */
.navbar {
    background: var(--white);
    padding: 0 1.5rem;
    position: sticky !important;
    top: 0 !important;
    z-index: 1000 !important;
    box-shadow: 0 2px 20px rgba(16,48,43,0.06);
    border-bottom: 1px solid rgba(16,48,43,0.04);
    max-height: 70px;
    overflow: visible;
}

.container {
    max-width: 1240px;
    margin: 0 auto;
    padding: 0 10px;
    display: flex;
    justify-content: space-between;
    align-items: center;
    flex-wrap: nowrap;
}

/* ============================================================
   BRAND / LOGO
   ============================================================ */
.navbar-brand {
    color: var(--ink);
    text-decoration: none;
    font-weight: 700;
    font-size: 1.2rem;
    padding: 0.3rem 0;
    flex-shrink: 0;
    margin-right: 15px;
    display: flex;
    align-items: center;
    gap: 8px;
    font-family: var(--font-display);
}

.navbar-brand:hover {
    color: var(--teal-mid);
}

.navbar-brand img {
    height: 45px;
    width: auto;
    object-fit: contain;
    max-height: 55px;
}

.navbar-brand .brand-text {
    font-family: var(--font-display);
    font-weight: 700;
    font-size: 1.1rem;
    color: var(--ink);
    letter-spacing: -0.5px;
}

.navbar-brand .brand-text span {
    color: var(--teal-mid);
    font-style: italic;
}

/* ============================================================
   TOGGLE BUTTON
   ============================================================ */
.navbar-toggler {
    display: none;
    background: transparent;
    border: 1px solid var(--line-soft);
    border-radius: 8px;
    padding: 0.4rem 0.7rem;
    cursor: pointer;
    transition: all 0.3s ease;
}

.navbar-toggler:hover {
    border-color: var(--teal-mid);
}

.navbar-toggler-icon {
    display: inline-block;
    width: 1.5em;
    height: 1.5em;
    vertical-align: middle;
    background-image: url("data:image/svg+xml,%3csvg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 30 30'%3e%3cpath stroke='rgba(16,48,43,0.6)' stroke-linecap='round' stroke-miterlimit='10' stroke-width='2' d='M4 7h22M4 15h22M4 23h22'/%3e%3c/svg%3e");
    background-repeat: no-repeat;
    background-position: center;
    background-size: 100%;
}

/* ============================================================
   NAVBAR COLLAPSE
   ============================================================ */
.navbar-collapse {
    display: flex;
    flex-grow: 1;
    justify-content: flex-end;
    align-items: center;
}

.navbar-nav {
    display: flex;
    list-style: none;
    margin: 0;
    padding: 0;
    align-items: center;
    gap: 0.3rem;
    flex-wrap: nowrap;
}

.nav-item {
    position: relative;
    flex-shrink: 0;
}

.nav-link {
    display: block;
    padding: 0.4rem 0.6rem;
    color: var(--ink);
    text-decoration: none;
    font-weight: 600;
    border-radius: 8px;
    font-size: 0.85rem;
    white-space: nowrap;
    transition: all 0.25s ease;
    font-family: var(--font-body);
    letter-spacing: 0.3px;
}

.nav-link:hover,
.nav-link:focus {
    color: var(--teal-mid);
    background-color: rgba(23,104,95,0.06);
}

.nav-link.active {
    color: var(--teal-mid);
    background-color: rgba(23,104,95,0.08);
}

/* ============================================================
   USER AVATAR / FOTO PROFILE DI NAVBAR
   ============================================================ */
.nav-avatar {
    width: 32px;
    height: 32px;
    border-radius: 50%;
    object-fit: cover;
    border: 2px solid rgba(23,104,95,0.15);
    transition: all 0.3s ease;
    display: inline-block;
    vertical-align: middle;
    margin-right: 6px;
}

.nav-avatar:hover {
    border-color: var(--teal-mid);
    transform: scale(1.05);
}

.nav-avatar-placeholder {
    width: 32px;
    height: 32px;
    border-radius: 50%;
    display: inline-flex;
    align-items: center;
    justify-content: center;
    background: rgba(23,104,95,0.08);
    color: var(--teal-mid);
    font-size: 1rem;
    font-weight: 700;
    vertical-align: middle;
    margin-right: 6px;
}

/* ============================================================
   DROPDOWN UTAMA
   ============================================================ */
.dropdown {
    position: relative;
    flex-shrink: 0;
}

.dropdown-toggle {
    cursor: pointer;
    display: inline-flex;
    align-items: center;
    gap: 4px;
    max-width: 120px;
    overflow: hidden;
    text-overflow: ellipsis;
    white-space: nowrap;
    vertical-align: middle;
}

.dropdown-toggle::after {
    display: inline-block;
    margin-left: 4px;
    vertical-align: 0.15em;
    content: "";
    border-top: 0.3em solid var(--ink);
    border-right: 0.3em solid transparent;
    border-bottom: 0;
    border-left: 0.3em solid transparent;
    font-size: 0.6rem;
    transition: transform 0.3s ease;
}

.dropdown:hover .dropdown-toggle::after {
    transform: rotate(180deg);
}

.dropdown-menu {
    display: none;
    position: absolute;
    top: 100%;
    z-index: 1000;
    min-width: 200px;
    padding: 0.5rem 0;
    margin: 0.3rem 0 0;
    background: var(--white);
    border: 1px solid rgba(16,48,43,0.08);
    border-radius: var(--radius-md);
    list-style: none;
    box-shadow: var(--shadow-soft);
    animation: dropdownFade 0.25s ease;
}

@keyframes dropdownFade {
    from { opacity: 0; transform: translateY(-8px); }
    to { opacity: 1; transform: translateY(0); }
}

@media (min-width: 992px) {
    .dropdown:hover .dropdown-menu {
        display: block !important;
    }
}

.dropdown-item {
    display: flex;
    align-items: center;
    gap: 8px;
    padding: 0.5rem 1.2rem;
    color: var(--ink);
    text-decoration: none;
    font-weight: 500;
    white-space: nowrap;
    background-color: transparent;
    border: 0;
    font-size: 0.85rem;
    font-family: var(--font-body);
    transition: all 0.2s ease;
}

.dropdown-item:hover,
.dropdown-item:focus {
    color: var(--teal-mid);
    background-color: rgba(23,104,95,0.06);
}

.dropdown-item i {
    width: 18px;
    text-align: center;
    opacity: 0.5;
    font-size: 0.8rem;
}

.dropdown-item:hover i {
    opacity: 1;
    color: var(--teal-mid);
}

/* ============================================================
   DROPDOWN DIRECTORY - KHUSUS
   ============================================================ */
.dropdown-directory .dropdown-menu {
    min-width: 220px;
    left: 0;
    right: auto;
}

.dropdown-directory .dropdown-item {
    padding: 0.5rem 1.2rem;
    font-size: 0.82rem;
}

.dropdown-directory .dropdown-item i {
    margin-right: 8px;
    width: 18px;
    text-align: center;
    opacity: 0.5;
}

/* ============================================================
   DROPDOWN USER
   ============================================================ */
.dropdown-user .dropdown-menu {
    right: 0;
    left: auto;
    min-width: 160px;
}

.dropdown-user .dropdown-toggle {
    max-width: 130px;
}

.dropdown-user .dropdown-item i {
    width: 20px;
    text-align: center;
    font-size: 0.9rem;
}

/* ============================================================
   BUTTON LOGIN/REGISTER
   ============================================================ */
.btn-nav {
    display: inline-flex;
    align-items: center;
    gap: 6px;
    padding: 0.4rem 1rem;
    margin-left: 0.2rem;
    color: #fff;
    background: var(--teal-mid);
    border: none;
    border-radius: 50px;
    text-decoration: none;
    font-weight: 600;
    transition: all 0.3s ease;
    font-size: 0.82rem;
    font-family: var(--font-body);
    letter-spacing: 0.3px;
}

.btn-nav:hover {
    background: var(--teal-deep);
    color: #fff;
    text-decoration: none;
    transform: translateY(-1px);
    box-shadow: 0 4px 15px rgba(23,104,95,0.25);
}

.btn-nav-outline {
    background: transparent;
    color: var(--teal-mid);
    border: 1.5px solid var(--teal-mid);
}

.btn-nav-outline:hover {
    background: var(--teal-mid);
    color: #fff;
    box-shadow: 0 4px 15px rgba(23,104,95,0.2);
}

/* ============================================================
   BADGE NOTIFIKASI
   ============================================================ */
.badge-notif {
    display: inline-flex;
    align-items: center;
    justify-content: center;
    padding: 0.1rem 0.45rem;
    font-size: 0.6rem;
    font-weight: 700;
    line-height: 1.4;
    text-align: center;
    white-space: nowrap;
    vertical-align: middle;
    border-radius: 50%;
    background: var(--coral);
    color: #fff;
    min-width: 18px;
    min-height: 18px;
    position: relative;
    top: -4px;
    margin-left: 2px;
    animation: pulse 2s infinite;
    font-family: var(--font-body);
}

@keyframes pulse {
    0% { transform: scale(1); }
    50% { transform: scale(1.1); }
    100% { transform: scale(1); }
}

/* ============================================================
   CHAT ADMIN FLOATING BUTTON - DESAIN BARU
   ============================================================ */
.chat-admin-float {
    position: fixed;
    bottom: 30px;
    right: 30px;
    z-index: 9998;
    display: flex;
    flex-direction: column;
    align-items: center;
    gap: 8px;
}

.chat-admin-btn {
    width: 60px;
    height: 60px;
    border-radius: 50%;
    background: var(--teal-mid);
    color: #ffffff;
    border: none;
    box-shadow: 0 4px 25px rgba(23,104,95,0.3);
    cursor: pointer;
    transition: all 0.3s cubic-bezier(0.4, 0, 0.2, 1);
    display: flex;
    align-items: center;
    justify-content: center;
    font-size: 1.8rem;
    text-decoration: none;
    position: relative;
}

.chat-admin-btn:hover {
    transform: scale(1.08) translateY(-3px);
    box-shadow: 0 8px 40px rgba(23,104,95,0.4);
    background: var(--teal-deep);
}

.chat-admin-btn:active {
    transform: scale(0.95);
}

.chat-admin-btn .chat-badge {
    position: absolute;
    top: -5px;
    right: -5px;
    background: var(--coral);
    color: #ffffff;
    border-radius: 50%;
    min-width: 22px;
    height: 22px;
    font-size: 0.6rem;
    font-weight: 700;
    display: flex;
    align-items: center;
    justify-content: center;
    padding: 0 6px;
    border: 2px solid #ffffff;
    animation: pulse 2s infinite;
    font-family: var(--font-body);
}

.chat-admin-btn .chat-tooltip {
    position: absolute;
    bottom: calc(100% + 12px);
    right: 50%;
    transform: translateX(50%);
    background: rgba(16,48,43,0.9);
    color: #ffffff;
    padding: 6px 14px;
    border-radius: 8px;
    font-size: 0.7rem;
    font-weight: 600;
    white-space: nowrap;
    opacity: 0;
    pointer-events: none;
    transition: all 0.3s ease;
    font-family: var(--font-body);
}

.chat-admin-btn:hover .chat-tooltip {
    opacity: 1;
    transform: translateX(50%) translateY(-2px);
}

.chat-admin-btn .chat-tooltip::after {
    content: '';
    position: absolute;
    top: 100%;
    left: 50%;
    transform: translateX(-50%);
    border: 6px solid transparent;
    border-top-color: rgba(16,48,43,0.9);
}

/* Chat pulse animation */
.chat-admin-btn .chat-pulse {
    position: absolute;
    width: 100%;
    height: 100%;
    border-radius: 50%;
    border: 2px solid rgba(23,104,95,0.15);
    animation: chatPulse 2s ease-out infinite;
    pointer-events: none;
}

.chat-admin-btn .chat-pulse:nth-child(2) {
    animation-delay: 0.7s;
}

@keyframes chatPulse {
    0% {
        transform: scale(1);
        opacity: 1;
    }
    100% {
        transform: scale(1.5);
        opacity: 0;
    }
}

.chat-admin-label {
    font-size: 0.55rem;
    color: var(--teal-mid);
    font-weight: 700;
    letter-spacing: 0.5px;
    text-transform: uppercase;
    background: rgba(255,255,255,0.92);
    padding: 2px 12px;
    border-radius: 20px;
    box-shadow: 0 2px 10px rgba(0,0,0,0.06);
    backdrop-filter: blur(4px);
    font-family: var(--font-body);
    border: 1px solid rgba(23,104,95,0.08);
}

/* ============================================================
   INSTALL BUTTON PWA
   ============================================================ */
#installBtn {
    position: fixed;
    bottom: 20px;
    left: 50%;
    transform: translateX(-50%);
    z-index: 9999;
    padding: 12px 28px;
    border-radius: 50px;
    background: var(--teal-mid);
    color: #ffffff;
    border: none;
    box-shadow: 0 4px 25px rgba(23,104,95,0.3);
    font-weight: 700;
    display: none;
    animation: slideInUp 0.5s ease;
    font-size: 0.85rem;
    font-family: var(--font-body);
    cursor: pointer;
    transition: all 0.3s ease;
}

#installBtn:hover {
    transform: translateX(-50%) translateY(-2px);
    box-shadow: 0 8px 35px rgba(23,104,95,0.35);
    background: var(--teal-deep);
}

@keyframes slideInUp {
    from { transform: translateX(-50%) translateY(100px); opacity: 0; }
    to { transform: translateX(-50%) translateY(0); opacity: 1; }
}

/* ============================================================
   RESPONSIVE
   ============================================================ */
@media (max-width: 991.98px) {
    .navbar {
        max-height: none;
        overflow: visible;
        padding: 0.5rem 1rem;
    }

    .navbar-toggler {
        display: inline-block;
    }
    
    .navbar-collapse {
        display: none;
        width: 100%;
        flex-basis: 100%;
        flex-grow: 1;
        align-items: center;
        max-height: calc(100vh - 70px);
        overflow-y: auto;
        padding: 0.5rem 0;
    }
    
    .navbar-collapse.show {
        display: flex;
    }
    
    .navbar-nav {
        flex-direction: column;
        width: 100%;
        margin-top: 0.5rem;
        gap: 0;
        flex-wrap: wrap;
    }
    
    .nav-item {
        width: 100%;
        flex-shrink: 1;
    }
    
    .nav-link {
        padding: 0.6rem 0.8rem;
        border-bottom: 1px solid var(--line-soft);
        border-radius: 0;
        font-size: 0.9rem;
        white-space: normal;
        max-width: 100%;
        overflow: visible;
        text-overflow: clip;
    }
    
    .dropdown-menu {
        position: static;
        float: none;
        width: 100%;
        background-color: transparent;
        border: none;
        padding-left: 1rem;
        box-shadow: none;
        display: none;
        right: auto;
        left: 0 !important;
        animation: none;
    }
    
    .dropdown-menu.show-mobile {
        display: block !important;
    }
    
    .dropdown-item {
        padding: 0.5rem 0.8rem;
        border-bottom: 1px solid rgba(16,48,43,0.04);
        font-size: 0.85rem;
    }
    
    .dropdown-item i {
        opacity: 0.4;
    }
    
    .btn-nav {
        display: flex;
        justify-content: center;
        margin: 0.3rem 0.8rem;
        text-align: center;
        font-size: 0.9rem;
        padding: 0.5rem 1.2rem;
    }
    
    .badge-notif {
        top: 0;
        margin-left: 0.3rem;
        min-width: 20px;
        min-height: 20px;
        font-size: 0.6rem;
    }

    .container {
        flex-wrap: wrap;
    }

    #installBtn {
        bottom: 15px;
        padding: 10px 20px;
        font-size: 0.8rem;
        width: calc(100% - 30px);
        text-align: center;
        left: 50%;
        transform: translateX(-50%);
    }
    
    #installBtn:hover {
        transform: translateX(-50%) translateY(-2px);
    }

    .dropdown-toggle {
        max-width: 100%;
    }
    
    .dropdown-user .dropdown-menu {
        right: auto;
        left: 0 !important;
    }

    /* Chat button responsive */
    .chat-admin-float {
        bottom: 20px;
        right: 20px;
    }

    .chat-admin-btn {
        width: 52px;
        height: 52px;
        font-size: 1.5rem;
    }

    .chat-admin-btn .chat-tooltip {
        display: none;
    }

    .chat-admin-label {
        font-size: 0.5rem;
    }

    .navbar-brand img {
        height: 38px;
    }
}

@media (max-width: 576px) {
    .navbar-brand {
        font-size: 0.9rem;
    }
    .navbar {
        padding: 0.3rem 0.5rem;
    }
    .navbar-brand img {
        height: 32px;
    }

    .chat-admin-float {
        bottom: 15px;
        right: 15px;
    }

    .chat-admin-btn {
        width: 48px;
        height: 48px;
        font-size: 1.3rem;
    }

    .chat-admin-btn .chat-badge {
        min-width: 18px;
        height: 18px;
        font-size: 0.5rem;
        top: -3px;
        right: -3px;
    }
}

/* PERBAIKAN UNTUK LAYAR SEDANG - TETAP PERTAHANKAN SEMUA MENU */
@media (max-width: 1200px) and (min-width: 992px) {
    .nav-link {
        font-size: 0.75rem;
        padding: 0.3rem 0.4rem;
    }
    
    .navbar-brand {
        font-size: 0.95rem;
    }
    
    .navbar-brand img {
        height: 38px;
    }
    
    .btn-nav {
        font-size: 0.72rem;
        padding: 0.3rem 0.7rem;
    }
    
    .navbar-nav {
        gap: 0.1rem;
    }
    
    .dropdown-toggle {
        max-width: 90px;
        font-size: 0.75rem;
    }
}

@media (max-width: 1050px) and (min-width: 992px) {
    .nav-link {
        font-size: 0.68rem;
        padding: 0.25rem 0.3rem;
    }
    
    .navbar-brand {
        font-size: 0.85rem;
    }
    
    .navbar-brand img {
        height: 34px;
    }
    
    .btn-nav {
        font-size: 0.65rem;
        padding: 0.25rem 0.5rem;
    }
    
    .navbar-nav {
        gap: 0.05rem;
    }
    
    .dropdown-toggle {
        max-width: 75px;
        font-size: 0.68rem;
    }
}

/* Tooltip untuk nama lengkap saat di-hover */
.dropdown-toggle[title]:hover::after {
    content: attr(title);
    position: absolute;
    bottom: 100%;
    left: 50%;
    transform: translateX(-50%);
    background: rgba(16,48,43,0.85);
    color: white;
    padding: 4px 12px;
    border-radius: 6px;
    font-size: 0.7rem;
    white-space: nowrap;
    z-index: 2000;
    margin-bottom: 5px;
    pointer-events: none;
    font-family: var(--font-body);
}
</style>

</head>

<body>

<nav class="navbar">

<div class="container">

<a class="navbar-brand" href="/visit/index.php">
    <img src="/visit/images/logo2..png" alt="VISIT BATAM">
    <span class="brand-text">VISIT <span>Batam</span></span>
</a>

<button class="navbar-toggler" type="button" onclick="toggleMenu()" aria-label="Toggle navigation">
    <span class="navbar-toggler-icon"></span>
</button>

<div class="navbar-collapse" id="navbarCollapse">

<ul class="navbar-nav">

<li class="nav-item">
    <a class="nav-link" href="/visit/discover/news.php">
        <i class="fas fa-newspaper" style="margin-right:4px; font-size:0.7rem; opacity:0.5;"></i> News
    </a>
</li>

<li class="nav-item">
    <a class="nav-link" href="/visit/discover/event.php">
        <i class="fas fa-calendar-alt" style="margin-right:4px; font-size:0.7rem; opacity:0.5;"></i> Events
    </a>
</li>

<li class="nav-item">
    <a class="nav-link" href="/visit/discover/guide.php">
        <i class="fas fa-map-marked-alt" style="margin-right:4px; font-size:0.7rem; opacity:0.5;"></i> Guide
    </a>
</li>

<!-- DIRECTORY DROPDOWN -->
<li class="nav-item dropdown dropdown-directory">
    <a class="nav-link dropdown-toggle" href="#" onclick="toggleDirectoryDropdown(event)">
        <i class="fas fa-building" style="margin-right:4px; font-size:0.7rem; opacity:0.5;"></i> Directory
    </a>
    <ul class="dropdown-menu" id="directoryDropdownMenu">
        <li><a class="dropdown-item" href="/visit/directory/index.php"><i class="fas fa-th-large"></i> Semua</a></li>
        <li><a class="dropdown-item" href="/visit/directory/supplier.php"><i class="fas fa-truck"></i> Supplier</a></li>
        <li><a class="dropdown-item" href="/visit/directory/services.php"><i class="fas fa-concierge-bell"></i> Services</a></li>
        <li><a class="dropdown-item" href="/visit/directory/food-beverage.php"><i class="fas fa-utensils"></i> Food & Beverage</a></li>
        <li><a class="dropdown-item" href="/visit/directory/health-clinic.php"><i class="fas fa-heartbeat"></i> Health & Clinic</a></li>
        <li><a class="dropdown-item" href="/visit/directory/entertainment.php"><i class="fas fa-film"></i> Entertainment</a></li>
    </ul>
</li>

<li class="nav-item">
    <a class="nav-link" href="/visit/umkm/index.php">
        <i class="fas fa-store" style="margin-right:4px; font-size:0.7rem; opacity:0.5;"></i> UMKM
    </a>
</li>

<li class="nav-item">
    <a class="nav-link" href="/visit/marketplace/index.php">
        <i class="fas fa-shopping-bag" style="margin-right:4px; font-size:0.7rem; opacity:0.5;"></i> Marketplace
    </a>
</li>

<li class="nav-item">
    <a class="nav-link" href="/visit/marketplace/premium.php" style="color: var(--gold);">
        ⭐ Premium
    </a>
</li>

<?php if(isset($_SESSION['id'])) { ?>

    <li class="nav-item">
        <a class="nav-link" href="/visit/marketplace/messages.php">
            💬
            <?php if($unread_chat > 0): ?>
                <span class="badge-notif"><?php echo $unread_chat > 99 ? '99+' : $unread_chat; ?></span>
            <?php endif; ?>
        </a>
    </li>

    <li class="nav-item">
        <a class="nav-link" href="/visit/notifications/index.php">
            🔔 
            <?php if($notif_count > 0): ?>
                <span class="badge-notif"><?php echo $notif_count > 99 ? '99+' : $notif_count; ?></span>
            <?php endif; ?>
        </a>
    </li>

    <!-- USER DROPDOWN DENGAN FOTO PROFILE -->
    <li class="nav-item dropdown dropdown-user">
        <a class="nav-link dropdown-toggle" href="#" onclick="toggleDropdown(event)" title="<?php echo $userName; ?>">
            <?php if(!empty($userPhoto) && file_exists($_SERVER['DOCUMENT_ROOT'] . $userPhoto)): ?>
                <img src="<?php echo $userPhoto; ?>" alt="Profile" class="nav-avatar">
            <?php else: ?>
                <span class="nav-avatar-placeholder">
                    <i class="fas fa-user"></i>
                </span>
            <?php endif; ?>
            <?php echo $displayName; ?>
        </a>
        <ul class="dropdown-menu" id="userDropdownMenu">
            <li><a class="dropdown-item" href="/visit/profile/profile.php"><i class="fas fa-user"></i> Profile</a></li>
            <li><a class="dropdown-item" href="/visit/logout.php"><i class="fas fa-sign-out-alt"></i> Logout</a></li>
        </ul>
    </li>

<?php } else { ?>

    <li class="nav-item">
        <a class="btn-nav" href="/visit/loginn.php">
            <i class="fas fa-sign-in-alt"></i> Login
        </a>
    </li>
    <li class="nav-item">
        <a class="btn-nav btn-nav-outline" href="/visit/registerr.php">
            <i class="fas fa-user-plus"></i> Register
        </a>
    </li>

<?php } ?>

</ul>

</div>

</div>

</nav>

<?php if (!$hide_chat_float): ?>
<!-- ============================================================ -->
<!-- CHAT ADMIN FLOATING BUTTON -->
<!-- ============================================================ -->
<div class="chat-admin-float">
    <a href="/visit/chat/admin.php" class="chat-admin-btn" id="chatAdminBtn" title="Chat dengan Admin">
        <!-- Pulse animation -->
        <span class="chat-pulse"></span>
        <span class="chat-pulse"></span>
        
        <!-- Icon -->
        💬
        
        <!-- Badge unread -->
        <?php if($unread_chat > 0): ?>
            <span class="chat-badge"><?php echo $unread_chat > 99 ? '99+' : $unread_chat; ?></span>
        <?php endif; ?>
        
        <!-- Tooltip -->
        <span class="chat-tooltip">Chat Admin</span>
    </a>
    <span class="chat-admin-label">Chat Admin</span>
</div>
<?php endif; ?>

<button id="installBtn" onclick="installPWA()">
    📲 Install App
</button>

<script src="/visit/assets/js/pwa.js"></script>

<script>
function toggleMenu() {
    var menu = document.getElementById('navbarCollapse');
    if (menu) {
        menu.classList.toggle('show');
    }
}

function toggleDropdown(e) {
    e.preventDefault();
    e.stopPropagation();
    
    var menu = document.getElementById('userDropdownMenu');
    if (menu) {
        menu.classList.toggle('show-mobile');
    }
}

function toggleDirectoryDropdown(e) {
    e.preventDefault();
    e.stopPropagation();
    
    var menu = document.getElementById('directoryDropdownMenu');
    if (menu) {
        menu.classList.toggle('show-mobile');
    }
}

document.addEventListener('click', function(e) {
    // User dropdown
    var userMenu = document.getElementById('userDropdownMenu');
    var userToggle = document.querySelector('.dropdown-user .dropdown-toggle');
    
    if (userMenu && userToggle) {
        var isClickInside = userMenu.contains(e.target) || userToggle.contains(e.target);
        if (!isClickInside) {
            userMenu.classList.remove('show-mobile');
        }
    }
    
    // Directory dropdown
    var dirMenu = document.getElementById('directoryDropdownMenu');
    var dirToggle = document.querySelector('.dropdown-directory .dropdown-toggle');
    
    if (dirMenu && dirToggle) {
        var isClickInside = dirMenu.contains(e.target) || dirToggle.contains(e.target);
        if (!isClickInside) {
            dirMenu.classList.remove('show-mobile');
        }
    }
});

window.addEventListener('resize', function() {
    if (window.innerWidth >= 992) {
        var menu = document.getElementById('navbarCollapse');
        if (menu) {
            menu.classList.remove('show');
        }
        
        var userDropdownMenu = document.getElementById('userDropdownMenu');
        if (userDropdownMenu) {
            userDropdownMenu.classList.remove('show-mobile');
        }
        
        var directoryDropdownMenu = document.getElementById('directoryDropdownMenu');
        if (directoryDropdownMenu) {
            directoryDropdownMenu.classList.remove('show-mobile');
        }
    }
});

if('serviceWorker' in navigator)
{
    navigator.serviceWorker.register('/visit/service-worker.js')
    .then(function() { console.log('Service Worker Registered'); })
    .catch(function(error) { console.log('Service Worker Registration Failed: ' + error); });
}
</script>