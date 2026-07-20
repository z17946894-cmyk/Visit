<?php
// ============================================================
// KONEKSI DATABASE & SESSION
// ============================================================
include "../config/koneksi.php";
session_start();

// ============================================================
// CEK LOGIN
// ============================================================
if (!isset($_SESSION['id'])) {
    header("Location: ../loginn.php");
    exit;
}

$user_id = (int) $_SESSION['id'];
$user_name = isset($_SESSION['nama']) ? $_SESSION['nama'] : 'User';

// ============================================================
// FUNGSI UNTUK MENDAPATKAN FOTO USER
// ============================================================
function getUserPhoto($foto, $nama = '') {
    if (empty($foto)) {
        return null;
    }

    if (preg_match('/^https?:\/\//i', $foto)) {
        return $foto;
    }

    $filename = basename($foto);

    $possible_paths = [
        "../uploads/profile/" . $filename,
        "../uploads/profiles/" . $filename,
        "../uploads/users/" . $filename,
        "../images/profile/" . $filename,
        "../images/users/" . $filename,
    ];

    foreach ($possible_paths as $path) {
        if (is_file($path)) {
            return $path;
        }
    }

    return null;
}

// ============================================================
// FUNGSI FORMAT WAKTU CHAT TERAKHIR (GAYA WHATSAPP)
// - Hari ini      -> jam saja, mis. "16:01"
// - Kemarin       -> "Kemarin"
// - 2-6 hari lalu -> nama hari, mis. "Senin"
// - Lebih lama    -> tanggal singkat, mis. "13/07/25"
// ============================================================
function formatChatTime($datetime) {
    if (empty($datetime)) {
        return '';
    }

    $timestamp = strtotime($datetime);
    if ($timestamp === false) {
        return '';
    }

    $today = date('Y-m-d');
    $chat_date = date('Y-m-d', $timestamp);
    $yesterday = date('Y-m-d', strtotime('-1 day'));

    if ($chat_date === $today) {
        return date('H:i', $timestamp);
    }

    if ($chat_date === $yesterday) {
        return 'Kemarin';
    }

    // Dalam 6 hari terakhir -> tampilkan nama hari
    if ($timestamp > strtotime('-6 days')) {
        $days = ['Minggu', 'Senin', 'Selasa', 'Rabu', 'Kamis', 'Jumat', 'Sabtu'];
        return $days[(int) date('w', $timestamp)];
    }

    // Lebih lama dari seminggu -> tanggal singkat
    return date('d/m/y', $timestamp);
}

// ============================================================
// CEK APAKAH USER ADALAH ADMIN
// ============================================================
$is_admin = false;
$check_role = mysqli_query($conn, "SELECT role FROM users WHERE id = '$user_id'");
if ($check_role) {
    $role_data = mysqli_fetch_assoc($check_role);
    if ($role_data && $role_data['role'] == 'admin') {
        $is_admin = true;
    }
}

// ============================================================
// AMBIL DATA UNTUK SIDEBAR BADGE
// ============================================================
$total_user = mysqli_num_rows(mysqli_query($conn, "SELECT * FROM users"));
$total_news = mysqli_num_rows(mysqli_query($conn, "SELECT * FROM news"));
$total_events = mysqli_num_rows(mysqli_query($conn, "SELECT * FROM events"));
$total_marketplace = mysqli_num_rows(mysqli_query($conn, "SELECT * FROM marketplace_posts"));
$total_pending_marketplace = mysqli_num_rows(mysqli_query($conn, "SELECT * FROM marketplace_posts WHERE status='pending'"));
$total_brands = mysqli_num_rows(mysqli_query($conn, "SELECT * FROM umkm_brands"));
$total_products = mysqli_num_rows(mysqli_query($conn, "SELECT * FROM umkm_products"));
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

// ============================================================
// FUNGSI CREATE ROOM ID
// ============================================================
function createRoomId($user1_id, $user2_id) {
    $min_id = min($user1_id, $user2_id);
    $max_id = max($user1_id, $user2_id);
    return "user_{$min_id}_user_{$max_id}";
}

// ============================================================
// PROSES KIRIM PESAN VIA AJAX
// ============================================================
if (isset($_POST['ajax']) && $_POST['ajax'] == '1') {
    header('Content-Type: application/json');
    
    $message = trim($_POST['message']);
    $receiver_id = isset($_POST['receiver_id']) ? (int)$_POST['receiver_id'] : 0;

    $response = ['success' => false, 'error' => ''];

    if ($receiver_id <= 0) {
        $response['error'] = "Pilih user terlebih dahulu";
    } elseif ($receiver_id == $user_id) {
        $response['error'] = "Tidak bisa mengirim pesan ke diri sendiri";
    } elseif (empty($message)) {
        $response['error'] = "Pesan tidak boleh kosong";
    } else {
        $room_id = createRoomId($user_id, $receiver_id);
        $escaped_message = mysqli_real_escape_string($conn, $message);
        
        $query = "INSERT INTO marketplace_messages 
                  (room_id, sender_id, receiver_id, message, is_read, created_at) 
                  VALUES ('$room_id', '$user_id', '$receiver_id', '$escaped_message', '0', NOW())";
        
        if (mysqli_query($conn, $query)) {
            $message_id = mysqli_insert_id($conn);
            $response['success'] = true;
            $response['message_id'] = $message_id;
            $response['time'] = date('H:i');
            $response['message'] = htmlspecialchars($message);
        } else {
            $response['error'] = mysqli_error($conn);
        }
    }

    echo json_encode($response);
    exit;
}

// ============================================================
// ENDPOINT POLLING
// ============================================================
if (isset($_GET['action']) && $_GET['action'] === 'poll_messages') {
    header('Content-Type: application/json');
    
    $to = isset($_GET['to']) ? (int)$_GET['to'] : 0;
    $since_id = isset($_GET['since_id']) ? (int)$_GET['since_id'] : 0;

    if ($to <= 0) {
        echo json_encode(['success' => false, 'error' => 'invalid partner']);
        exit;
    }

    $room_id = createRoomId($user_id, $to);
    
    $query = "
        SELECT id, sender_id, receiver_id, message, created_at
        FROM marketplace_messages
        WHERE room_id = '$room_id' AND id > '$since_id'
        ORDER BY id ASC
    ";
    $result = mysqli_query($conn, $query);

    $new_messages = [];
    while ($row = mysqli_fetch_assoc($result)) {
        $new_messages[] = [
            'id'          => (int) $row['id'],
            'is_sent'     => ((int)$row['sender_id'] === $user_id),
            'message'     => htmlspecialchars($row['message']),
            'created_at'  => $row['created_at'],
            'time'        => date('H:i', strtotime($row['created_at'])),
            'date_label'  => date('Y-m-d', strtotime($row['created_at'])),
        ];
    }

    mysqli_query($conn, "
        UPDATE marketplace_messages 
        SET is_read = '1' 
        WHERE sender_id = '$to' 
        AND receiver_id = '$user_id'
        AND is_read = '0'
    ");

    echo json_encode(['success' => true, 'messages' => $new_messages]);
    exit;
}

// ============================================================
// ENDPOINT CEK STATUS PESAN SUDAH DIBACA
// ============================================================
if (isset($_GET['action']) && $_GET['action'] === 'check_read') {
    header('Content-Type: application/json');

    $to = isset($_GET['to']) ? (int) $_GET['to'] : 0;
    if ($to <= 0) {
        echo json_encode(['success' => false, 'error' => 'invalid partner']);
        exit;
    }

    $query = "
        SELECT id 
        FROM marketplace_messages 
        WHERE sender_id = '$user_id' 
        AND receiver_id = '$to' 
        AND is_read = '1'
    ";
    $result = mysqli_query($conn, $query);

    $read_ids = [];
    while ($row = mysqli_fetch_assoc($result)) {
        $read_ids[] = (int) $row['id'];
    }

    echo json_encode(['success' => true, 'read_ids' => $read_ids]);
    exit;
}

// ============================================================
// FITUR SEARCH USER
// ============================================================
$search_user = isset($_GET['search_user']) ? trim($_GET['search_user']) : '';

// ============================================================
// FITUR SEARCH PESAN
// ============================================================
$search_message = isset($_GET['search_message']) ? trim($_GET['search_message']) : '';

// ============================================================
// AMBIL DAFTAR USER UNTUK ADMIN
// ============================================================
$users_list = [];
if ($is_admin) {
    $search_clause = "";
    if (!empty($search_user)) {
        $search_term = mysqli_real_escape_string($conn, $search_user);
        $search_clause = " AND (u.nama_lengkap LIKE '%$search_term%' OR u.email LIKE '%$search_term%')";
    }
    
    $users_query = mysqli_query($conn, "
        SELECT u.id, u.nama_lengkap, u.email, u.foto
        FROM users u
        WHERE u.id != '$user_id'
        AND u.role != 'admin'
        $search_clause
        ORDER BY u.nama_lengkap ASC
    ");
    
    if ($users_query) {
        while ($row = mysqli_fetch_assoc($users_query)) {
            $unread_count = 0;
            $unread_query = mysqli_query($conn, "
                SELECT COUNT(*) as total 
                FROM marketplace_messages 
                WHERE sender_id = '{$row['id']}' 
                AND receiver_id = '$user_id' 
                AND is_read = '0'
            ");
            if ($unread_query) {
                $unread_data = mysqli_fetch_assoc($unread_query);
                $unread_count = (int)$unread_data['total'];
            }
            
            $last_chat = null;
            $last_sent_by_admin = false;
            $last_is_read = false;
            $room_id = createRoomId($user_id, $row['id']);
            $last_query = mysqli_query($conn, "
                SELECT sender_id, is_read, created_at
                FROM marketplace_messages 
                WHERE (sender_id = '$user_id' AND receiver_id = '{$row['id']}')
                   OR (sender_id = '{$row['id']}' AND receiver_id = '$user_id')
                ORDER BY created_at DESC, id DESC
                LIMIT 1
            ");
            if ($last_query && mysqli_num_rows($last_query) > 0) {
                $last_data = mysqli_fetch_assoc($last_query);
                $last_chat = $last_data['created_at'];
                $last_sent_by_admin = ((int) $last_data['sender_id'] === $user_id);
                $last_is_read = ((int) $last_data['is_read'] === 1);
            }
            
            if ($last_chat) {
                $row['unread_count'] = $unread_count;
                $row['last_chat'] = $last_chat;
                $row['last_sent_by_admin'] = $last_sent_by_admin;
                $row['last_is_read'] = $last_is_read;
                $users_list[] = $row;
            }
        }
        
        usort($users_list, function($a, $b) {
            return strtotime($b['last_chat']) - strtotime($a['last_chat']);
        });
    }
}

// ============================================================
// AMBIL PESAN DENGAN FITUR SEARCH
// ============================================================
$messages = [];
$selected_user = 0;

if ($is_admin) {
    $selected_user = isset($_GET['user_id']) ? (int)$_GET['user_id'] : 0;
    
    if ($selected_user > 0) {
        $room_id = createRoomId($user_id, $selected_user);
        
        $message_search_clause = "";
        if (!empty($search_message)) {
            $search_term = mysqli_real_escape_string($conn, $search_message);
            $message_search_clause = " AND m.message LIKE '%$search_term%'";
        }
        
        $messages_query = mysqli_query($conn, "
            SELECT m.*, 
                   u1.nama_lengkap as sender_name, 
                   u2.nama_lengkap as receiver_name
            FROM marketplace_messages m
            JOIN users u1 ON m.sender_id = u1.id
            JOIN users u2 ON m.receiver_id = u2.id
            WHERE (
                (m.sender_id = '$user_id' AND m.receiver_id = '$selected_user')
                OR
                (m.sender_id = '$selected_user' AND m.receiver_id = '$user_id')
            )
            $message_search_clause
            ORDER BY m.created_at ASC
        ");
        
        mysqli_query($conn, "
            UPDATE marketplace_messages 
            SET is_read = '1' 
            WHERE sender_id = '$selected_user' 
            AND receiver_id = '$user_id'
            AND is_read = '0'
        ");
        
        if ($messages_query) {
            while ($row = mysqli_fetch_assoc($messages_query)) {
                $messages[] = $row;
            }
        }
    }
} else {
    $selected_user = 1;
    $room_id = createRoomId($user_id, 1);
    
    $messages_query = mysqli_query($conn, "
        SELECT m.*, 
               u1.nama_lengkap as sender_name, 
               u2.nama_lengkap as receiver_name
        FROM marketplace_messages m
        JOIN users u1 ON m.sender_id = u1.id
        JOIN users u2 ON m.receiver_id = u2.id
        WHERE (
            (m.sender_id = '$user_id' AND m.receiver_id = 1)
            OR
            (m.sender_id = 1 AND m.receiver_id = '$user_id')
        )
        ORDER BY m.created_at ASC
    ");
    
    mysqli_query($conn, "
        UPDATE marketplace_messages 
        SET is_read = '1' 
        WHERE sender_id = '1' 
        AND receiver_id = '$user_id'
        AND is_read = '0'
    ");
    
    if ($messages_query) {
        while ($row = mysqli_fetch_assoc($messages_query)) {
            $messages[] = $row;
        }
    }
}

// ============================================================
// AMBIL INFORMASI USER YANG DIPILIH
// ============================================================
$selected_user_info = null;
if ($is_admin && $selected_user > 0) {
    $info_query = mysqli_query($conn, "
        SELECT id, nama_lengkap, email, foto 
        FROM users 
        WHERE id = '$selected_user'
    ");
    if ($info_query) {
        $selected_user_info = mysqli_fetch_assoc($info_query);
    }
}

// ============================================================
// HITUNG TOTAL PESAN BELUM DIBACA
// ============================================================
$total_unread = 0;
$unread_query = mysqli_query($conn, "
    SELECT COUNT(*) as total 
    FROM marketplace_messages 
    WHERE receiver_id = '$user_id' 
    AND is_read = '0'
");
if ($unread_query) {
    $unread_data = mysqli_fetch_assoc($unread_query);
    $total_unread = (int)$unread_data['total'];
}

$last_message_id = !empty($messages) ? (int) end($messages)['id'] : 0;
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Chat Admin - VISIT Batam</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
    
    <style>
        /* ============================================================ */
        /* STYLE BABY TOSCA & BLUR */
        /* ============================================================ */
        @import url('https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap');

        :root {
            --primary: #7DD3C4;
            --primary-dark: #5BB5A6;
            --primary-light: #B8E6DD;
            --primary-bg: #F0FDFA;
            --primary-blur: rgba(125, 211, 196, 0.15);
            --primary-glow: rgba(125, 211, 196, 0.3);
            --white: #FFFFFF;
            --gray-50: #F8FAFC;
            --gray-100: #F1F5F9;
            --gray-200: #E5E7EB;
            --gray-300: #D1D5DB;
            --gray-400: #94A3B8;
            --gray-500: #64748B;
            --gray-600: #475569;
            --gray-700: #334155;
            --gray-800: #1E293B;
            --gray-900: #0F172A;
            --success: #10B981;
            --danger: #EF4444;
            --shadow-sm: 0 1px 3px rgba(15, 23, 42, 0.06);
            --shadow-md: 0 4px 16px rgba(15, 23, 42, 0.08);
            --shadow-lg: 0 8px 32px rgba(15, 23, 42, 0.12);
            --shadow-xl: 0 16px 48px rgba(15, 23, 42, 0.15);
            --shadow-blur: 0 8px 32px rgba(125, 211, 196, 0.25);
            --radius-sm: 8px;
            --radius-md: 12px;
            --radius-lg: 18px;
            --radius-xl: 24px;
            --transition: all 0.3s cubic-bezier(0.4, 0, 0.2, 1);
        }

        * { margin: 0; padding: 0; box-sizing: border-box; }

        html, body {
            height: 100vh;
            overflow: hidden;
        }

        body {
            background: var(--gray-100) !important;
            color: var(--gray-900) !important;
            font-family: 'Inter', -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, sans-serif;
            display: flex;
        }

        /* ============================================ */
        /* SIDEBAR STYLES - BABY TOSCA */
        /* ============================================ */
        .sidebar {
            width: 260px;
            background: rgba(26, 26, 46, 0.92);
            backdrop-filter: blur(20px);
            -webkit-backdrop-filter: blur(20px);
            color: #fff;
            position: fixed;
            top: 0;
            left: 0;
            height: 100vh;
            overflow-y: auto;
            z-index: 1000;
            transition: all 0.3s cubic-bezier(0.4, 0, 0.2, 1);
            padding: 0;
            box-shadow: 2px 0 20px rgba(0,0,0,0.15);
            border-right: 1px solid rgba(255,255,255,0.05);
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

        .sidebar-close i { font-size: 1rem; }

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
            color: var(--primary);
            filter: drop-shadow(0 0 12px var(--primary-glow));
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

        .sidebar-menu .nav-item { list-style: none; }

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
            border-left-color: var(--primary);
        }

        .sidebar-menu .nav-link.active {
            background: rgba(125, 211, 196, 0.12);
            color: var(--primary);
            border-left-color: var(--primary);
        }

        .sidebar-menu .nav-link.active::after {
            content: '';
            position: absolute;
            right: 0;
            top: 50%;
            transform: translateY(-50%);
            width: 3px;
            height: 20px;
            background: var(--primary);
            border-radius: 3px 0 0 3px;
            box-shadow: 0 0 12px var(--primary-glow);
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
            color: var(--primary);
        }

        .sidebar-menu .nav-link .nav-text { flex: 1; }

        .sidebar-menu .nav-link .badge {
            margin-left: auto;
            font-size: 0.6rem;
            padding: 0.15rem 0.5rem;
            border-radius: 20px;
            font-weight: 600;
            flex-shrink: 0;
        }

        .sidebar-menu .nav-link .badge.bg-warning {
            background: var(--primary) !important;
            color: #fff;
        }

        .sidebar-menu .nav-link .badge.bg-danger { background: var(--danger) !important; }
        .sidebar-menu .nav-link .badge.bg-success { background: var(--success) !important; }
        .sidebar-menu .nav-link .badge.bg-info { background: #3b82f6 !important; }
        .sidebar-menu .nav-link .badge.bg-purple { background: #8b5cf6 !important; }

        /* ============================================ */
        /* LOGOUT BUTTON - MERAH DI SIDEBAR */
        /* ============================================ */
        .sidebar-menu .nav-link.logout-link {
            color: #ef4444 !important;
            border-left-color: transparent !important;
            background: transparent !important;
        }

        .sidebar-menu .nav-link.logout-link i {
            color: #ef4444 !important;
        }

        .sidebar-menu .nav-link.logout-link:hover {
            background: rgba(239, 68, 68, 0.1) !important;
            color: #ef4444 !important;
            border-left-color: #ef4444 !important;
        }

        .sidebar-menu .nav-link.logout-link:hover i {
            color: #ef4444 !important;
        }

        .sidebar-menu .nav-link.logout-link.active {
            background: rgba(239, 68, 68, 0.15) !important;
            color: #ef4444 !important;
            border-left-color: #ef4444 !important;
        }

        .sidebar-menu .nav-link.logout-link.active::after {
            background: #ef4444 !important;
            box-shadow: 0 0 12px rgba(239, 68, 68, 0.4) !important;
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

        .sidebar::-webkit-scrollbar { width: 4px; }
        .sidebar::-webkit-scrollbar-thumb {
            background: rgba(255,255,255,0.15);
            border-radius: 10px;
        }
        .sidebar::-webkit-scrollbar-thumb:hover { background: rgba(255,255,255,0.25); }
        .sidebar::-webkit-scrollbar-track { background: transparent; }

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
            backdrop-filter: blur(4px);
            -webkit-backdrop-filter: blur(4px);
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
            height: 100vh;
            overflow: hidden;
            display: flex;
            flex-direction: column;
            transition: margin-left 0.3s cubic-bezier(0.4, 0, 0.2, 1);
        }

        /* ============================================ */
        /* HEADER - BABY TOSCA */
        /* ============================================ */
        .dashboard-header {
            background: rgba(255, 255, 255, 0.7);
            backdrop-filter: blur(20px);
            -webkit-backdrop-filter: blur(20px);
            padding: 0.6rem 2rem;
            border-bottom: 1px solid rgba(125, 211, 196, 0.1);
            flex-shrink: 0;
            box-shadow: var(--shadow-sm);
        }

        .dashboard-header h2 {
            font-weight: 800;
            color: var(--gray-900);
            font-size: 1.4rem;
            letter-spacing: -0.5px;
            margin: 0;
        }

        .dashboard-header h2 i { color: var(--primary); }

        .dashboard-header .welcome-text {
            color: var(--gray-500);
            font-size: 0.9rem;
            margin: 0;
        }

        .dashboard-header .welcome-text strong { color: var(--gray-900); }

        .sidebar-toggle {
            display: none;
            background: none;
            border: none;
            font-size: 1.3rem;
            color: var(--gray-900);
            padding: 0.4rem 0.6rem;
            margin-right: 0.8rem;
            border-radius: 8px;
            transition: all 0.3s ease;
            cursor: pointer;
        }

        .sidebar-toggle:hover { background: rgba(0,0,0,0.05); }

        .header-actions .btn {
            border-radius: 10px;
            font-size: 0.8rem;
            padding: 0.35rem 0.9rem;
        }

        .header-actions .btn-outline-dark {
            border-color: var(--gray-200);
            color: var(--gray-600);
        }

        .header-actions .btn-outline-dark:hover {
            background: var(--gray-100);
            border-color: var(--gray-300);
        }

        /* ============================================ */
        /* LOGOUT BUTTON - MERAH DI HEADER */
        /* ============================================ */
        .header-actions .btn-logout {
            background: #ef4444 !important;
            border-color: #ef4444 !important;
            color: #fff !important;
        }

        .header-actions .btn-logout:hover {
            background: #dc2626 !important;
            border-color: #dc2626 !important;
            box-shadow: 0 4px 16px rgba(239, 68, 68, 0.3) !important;
            transform: translateY(-1px);
        }

        .header-actions .btn-logout i {
            color: #fff !important;
        }

        .content-wrapper {
            padding: 0.7rem 2rem 1rem;
            flex: 1;
            min-height: 0;
            display: flex;
        }

        /* ============================================ */
        /* CHAT CONTAINER - BABY TOSCA & BLUR */
        /* ============================================ */
        .chat-container {
            display: flex;
            width: 100%;
            height: 100%;
            max-width: 1400px;
            margin: 0 auto;
            background: rgba(255, 255, 255, 0.85);
            backdrop-filter: blur(20px);
            -webkit-backdrop-filter: blur(20px);
            box-shadow: var(--shadow-lg), 0 0 0 1px rgba(125, 211, 196, 0.08);
            border-radius: var(--radius-md);
            overflow: hidden;
            border: 1px solid rgba(125, 211, 196, 0.06);
        }

        .chat-sidebar {
            width: 300px;
            background: rgba(255, 255, 255, 0.5);
            backdrop-filter: blur(10px);
            -webkit-backdrop-filter: blur(10px);
            border-right: 1px solid rgba(125, 211, 196, 0.1);
            display: flex;
            flex-direction: column;
            flex-shrink: 0;
        }

        .chat-sidebar-header {
            padding: 0.9rem 1.1rem 0.6rem;
            border-bottom: 1px solid rgba(125, 211, 196, 0.08);
            background: rgba(255, 255, 255, 0.3);
            position: sticky;
            top: 0;
            z-index: 10;
        }

        .chat-sidebar-header h5 {
            font-weight: 700;
            color: var(--gray-900);
            margin: 0;
            font-size: 1rem;
            display: flex;
            align-items: center;
            gap: 8px;
        }

        .chat-sidebar-header h5 i { color: var(--primary); }

        .chat-sidebar-header .badge-admin {
            background: var(--primary);
            color: var(--white);
            font-size: 0.6rem;
            padding: 2px 10px;
            border-radius: 20px;
            margin-left: 8px;
            box-shadow: 0 2px 8px rgba(125, 211, 196, 0.3);
        }

        .chat-sidebar-header .badge-unread-total {
            background: var(--danger);
            color: var(--white);
            font-size: 0.6rem;
            padding: 2px 8px;
            border-radius: 20px;
            margin-left: 8px;
        }

        /* ============================================ */
        /* SEARCH USER - BABY TOSCA */
        /* ============================================ */
        .chat-search {
            padding: 0.6rem 1.1rem;
            border-bottom: 1px solid rgba(125, 211, 196, 0.08);
            background: rgba(255, 255, 255, 0.2);
        }

        .chat-search .search-wrapper {
            display: flex;
            align-items: center;
            gap: 6px;
            background: rgba(255, 255, 255, 0.8);
            backdrop-filter: blur(10px);
            -webkit-backdrop-filter: blur(10px);
            border-radius: 30px;
            padding: 0.2rem 0.2rem 0.2rem 1rem;
            border: 2px solid rgba(125, 211, 196, 0.15);
            transition: all 0.3s ease;
        }

        .chat-search .search-wrapper:focus-within {
            border-color: var(--primary);
            background: rgba(255, 255, 255, 0.95);
            box-shadow: 0 0 0 4px rgba(125, 211, 196, 0.12), var(--shadow-blur);
        }

        .chat-search .search-wrapper i {
            color: var(--gray-400);
            font-size: 0.85rem;
        }

        .chat-search .search-wrapper .form-control-search {
            border: none;
            padding: 0.4rem 0;
            font-size: 0.85rem;
            background: transparent;
            flex: 1;
            outline: none;
            color: var(--gray-900);
            font-family: 'Inter', sans-serif;
        }

        .chat-search .search-wrapper .form-control-search::placeholder { color: var(--gray-400); }

        .chat-search .search-wrapper .btn-search-clear {
            background: none;
            border: none;
            color: var(--gray-400);
            padding: 0.3rem 0.6rem;
            cursor: pointer;
            font-size: 0.8rem;
            border-radius: 20px;
            transition: all 0.3s ease;
            display: <?php echo empty($search_user) ? 'none' : 'flex'; ?>;
        }

        .chat-search .search-wrapper .btn-search-clear:hover {
            background: var(--gray-100);
            color: var(--gray-700);
        }

        .chat-search .search-wrapper .btn-search-submit {
            background: var(--primary);
            border: none;
            color: var(--white);
            padding: 0.3rem 1rem;
            border-radius: 30px;
            font-size: 0.75rem;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.3s ease;
            box-shadow: 0 2px 8px rgba(125, 211, 196, 0.2);
        }

        .chat-search .search-wrapper .btn-search-submit:hover {
            background: var(--primary-dark);
            box-shadow: 0 4px 16px rgba(125, 211, 196, 0.3);
            transform: scale(1.02);
        }

        .chat-search .search-result-info {
            margin-top: 0.4rem;
            font-size: 0.7rem;
            color: var(--gray-500);
            display: <?php echo !empty($search_user) ? 'block' : 'none'; ?>;
        }

        .chat-search .search-result-info .highlight {
            color: var(--primary-dark);
            font-weight: 600;
        }

        /* ============================================ */
        /* SEARCH MESSAGE - BABY TOSCA */
        /* ============================================ */
        .chat-message-search {
            padding: 0.6rem 1.2rem;
            border-bottom: 1px solid rgba(125, 211, 196, 0.08);
            background: rgba(255, 255, 255, 0.2);
            display: <?php echo ($is_admin && isset($_GET['user_id']) && $_GET['user_id'] > 0) ? 'block' : 'none'; ?>;
        }

        .chat-message-search .search-msg-wrapper {
            display: flex;
            align-items: center;
            gap: 6px;
            background: rgba(255, 255, 255, 0.8);
            backdrop-filter: blur(10px);
            -webkit-backdrop-filter: blur(10px);
            border-radius: 30px;
            padding: 0.2rem 0.2rem 0.2rem 1rem;
            border: 2px solid rgba(125, 211, 196, 0.15);
            transition: all 0.3s ease;
        }

        .chat-message-search .search-msg-wrapper:focus-within {
            border-color: var(--primary);
            background: rgba(255, 255, 255, 0.95);
            box-shadow: 0 0 0 4px rgba(125, 211, 196, 0.12), var(--shadow-blur);
        }

        .chat-message-search .search-msg-wrapper i {
            color: var(--gray-400);
            font-size: 0.8rem;
        }

        .chat-message-search .search-msg-wrapper .form-control-search-msg {
            border: none;
            padding: 0.3rem 0;
            font-size: 0.8rem;
            background: transparent;
            flex: 1;
            outline: none;
            color: var(--gray-900);
            font-family: 'Inter', sans-serif;
        }

        .chat-message-search .search-msg-wrapper .form-control-search-msg::placeholder { color: var(--gray-400); }

        .chat-message-search .search-msg-wrapper .btn-msg-clear {
            background: none;
            border: none;
            color: var(--gray-400);
            padding: 0.2rem 0.5rem;
            cursor: pointer;
            font-size: 0.75rem;
            border-radius: 20px;
            transition: all 0.3s ease;
            display: <?php echo empty($search_message) ? 'none' : 'flex'; ?>;
        }

        .chat-message-search .search-msg-wrapper .btn-msg-clear:hover {
            background: var(--gray-100);
            color: var(--gray-700);
        }

        .chat-message-search .search-msg-wrapper .btn-msg-submit {
            background: var(--primary);
            border: none;
            color: var(--white);
            padding: 0.2rem 0.8rem;
            border-radius: 30px;
            font-size: 0.7rem;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.3s ease;
            box-shadow: 0 2px 8px rgba(125, 211, 196, 0.15);
        }

        .chat-message-search .search-msg-wrapper .btn-msg-submit:hover {
            background: var(--primary-dark);
            box-shadow: 0 4px 16px rgba(125, 211, 196, 0.25);
        }

        .chat-message-search .search-msg-info {
            margin-top: 0.3rem;
            font-size: 0.65rem;
            color: var(--gray-500);
            display: <?php echo !empty($search_message) ? 'block' : 'none'; ?>;
        }

        .chat-message-search .search-msg-info .highlight {
            color: var(--primary-dark);
            font-weight: 600;
        }

        .chat-message-search .search-msg-info .msg-count {
            background: var(--primary);
            color: #fff;
            padding: 1px 8px;
            border-radius: 12px;
            font-weight: 600;
        }

        /* ============================================ */
        /* CHAT USER LIST - BABY TOSCA */
        /* ============================================ */
        .chat-user-list {
            flex: 1;
            overflow-y: auto;
            padding: 0.5rem 0;
        }

        .chat-user-list::-webkit-scrollbar { width: 4px; }
        .chat-user-list::-webkit-scrollbar-thumb {
            background: var(--primary-light);
            border-radius: 10px;
        }

        .chat-user-item {
            display: flex;
            align-items: center;
            padding: 0.55rem 1.1rem;
            cursor: pointer;
            transition: all 0.2s ease;
            border-left: 3px solid transparent;
            text-decoration: none;
            color: inherit;
            border-bottom: 1px solid rgba(125, 211, 196, 0.05);
        }

        .chat-user-item:hover {
            background: rgba(125, 211, 196, 0.06);
            transform: translateX(2px);
        }

        .chat-user-item.active {
            background: rgba(125, 211, 196, 0.1);
            border-left-color: var(--primary);
            box-shadow: inset 0 0 0 1px rgba(125, 211, 196, 0.05);
        }

        .chat-user-item .user-avatar {
            width: 36px;
            height: 36px;
            border-radius: 50%;
            background: var(--gray-200);
            display: flex;
            align-items: center;
            justify-content: center;
            font-weight: 700;
            color: var(--gray-600);
            font-size: 0.85rem;
            flex-shrink: 0;
            margin-right: 10px;
            overflow: hidden;
            box-shadow: 0 2px 8px rgba(0,0,0,0.04);
        }

        .chat-user-item .user-avatar img {
            width: 100%;
            height: 100%;
            object-fit: cover;
        }

        .chat-user-item .user-avatar .avatar-fallback { display: flex; }

        .chat-user-item .user-info {
            flex: 1;
            min-width: 0;
        }

        .chat-user-item .user-info .user-name {
            font-weight: 600;
            color: var(--gray-900);
            font-size: 0.9rem;
            white-space: nowrap;
            overflow: hidden;
            text-overflow: ellipsis;
        }

        .chat-user-item .user-info .user-email {
            font-size: 0.65rem;
            color: var(--gray-500);
            white-space: nowrap;
            overflow: hidden;
            text-overflow: ellipsis;
        }

        .chat-user-item .user-info .user-last-chat {
            font-size: 0.6rem;
            color: var(--gray-400);
            white-space: nowrap;
            overflow: hidden;
            text-overflow: ellipsis;
            display: flex;
            align-items: center;
            gap: 4px;
        }

        .chat-user-item .user-info .user-last-chat .last-chat-status i {
            font-size: 0.65rem;
            color: rgba(15, 23, 42, 0.35);
            transition: color 0.3s ease;
        }

        .chat-user-item .user-info .user-last-chat .last-chat-status.read i {
            color: #2563EB;
        }

        .chat-user-item .user-badge {
            flex-shrink: 0;
            margin-left: 8px;
        }

        .chat-user-item .user-badge .badge-unread {
            background: var(--primary);
            color: var(--white);
            font-size: 0.6rem;
            padding: 2px 8px;
            border-radius: 20px;
            font-weight: 700;
            min-width: 20px;
            text-align: center;
            box-shadow: 0 2px 8px rgba(125, 211, 196, 0.3);
        }

        /* ============================================ */
        /* CHAT MAIN - BABY TOSCA */
        /* ============================================ */
        .chat-main {
            flex: 1;
            display: flex;
            flex-direction: column;
            background: rgba(248, 250, 252, 0.5);
            backdrop-filter: blur(10px);
            -webkit-backdrop-filter: blur(10px);
            min-width: 0;
        }

        .chat-main-header {
            padding: 0.8rem 1.5rem;
            background: rgba(255, 255, 255, 0.6);
            backdrop-filter: blur(10px);
            -webkit-backdrop-filter: blur(10px);
            border-bottom: 1px solid rgba(125, 211, 196, 0.08);
            display: flex;
            align-items: center;
            justify-content: space-between;
            flex-shrink: 0;
            box-shadow: var(--shadow-sm);
        }

        .chat-main-header .chat-with {
            display: flex;
            align-items: center;
            gap: 12px;
        }

        .chat-main-header .btn-back {
            display: none;
            background: none;
            border: none;
            font-size: 1.2rem;
            color: var(--gray-600);
            cursor: pointer;
            padding: 4px 8px;
            border-radius: 6px;
            transition: all 0.2s ease;
        }

        .chat-main-header .btn-back:hover {
            background: var(--gray-100);
            color: var(--gray-900);
        }

        .chat-main-header .avatar-small {
            width: 36px;
            height: 36px;
            border-radius: 50%;
            background: var(--gray-200);
            display: flex;
            align-items: center;
            justify-content: center;
            font-weight: 700;
            color: var(--gray-600);
            font-size: 0.8rem;
            overflow: hidden;
            box-shadow: 0 2px 8px rgba(0,0,0,0.04);
        }

        .chat-main-header .avatar-small img {
            width: 100%;
            height: 100%;
            object-fit: cover;
        }

        .chat-main-header .chat-name {
            font-weight: 600;
            color: var(--gray-900);
            font-size: 0.95rem;
        }

        .chat-main-header .chat-status {
            font-size: 0.65rem;
            color: var(--gray-500);
            display: flex;
            align-items: center;
            gap: 4px;
        }

        .chat-main-header .chat-status i {
            font-size: 0.4rem;
            color: var(--primary);
            filter: drop-shadow(0 0 6px var(--primary-glow));
        }

        .chat-main-header .chat-clock {
            font-size: 0.7rem;
            color: var(--gray-400);
        }

        /* ============================================ */
        /* MESSAGES - BABY TOSCA DENGAN TEKS HITAM */
        /* ============================================ */
        .chat-messages {
            flex: 1;
            overflow-y: auto;
            padding: 1.2rem 1.5rem;
            display: flex;
            flex-direction: column;
            gap: 4px;
            background: transparent;
        }

        .chat-messages::-webkit-scrollbar { width: 4px; }
        .chat-messages::-webkit-scrollbar-thumb {
            background: var(--primary-light);
            border-radius: 10px;
        }

        .chat-date-separator {
            align-self: center;
            background: rgba(125, 211, 196, 0.12);
            backdrop-filter: blur(10px);
            -webkit-backdrop-filter: blur(10px);
            color: var(--gray-600);
            font-size: 0.65rem;
            font-weight: 600;
            padding: 3px 16px;
            border-radius: 20px;
            margin: 12px 0 8px;
            letter-spacing: 0.3px;
            border: 1px solid rgba(125, 211, 196, 0.08);
        }

        .chat-message {
            max-width: 70%;
            padding: 0.6rem 1rem 0.5rem;
            border-radius: var(--radius-lg);
            word-wrap: break-word;
            font-size: 0.9rem;
            line-height: 1.5;
            animation: messageSlide 0.3s ease;
            position: relative;
            box-shadow: var(--shadow-sm);
        }

        @keyframes messageSlide {
            from {
                opacity: 0;
                transform: translateY(10px) scale(0.96);
            }
            to {
                opacity: 1;
                transform: translateY(0) scale(1);
            }
        }

        /* USER MESSAGE - BABY TOSCA DENGAN TEKS HITAM */
        .chat-message.sent {
            align-self: flex-end;
            background: var(--primary);
            color: var(--gray-900);
            border-bottom-right-radius: 4px;
            margin-right: 4px;
            box-shadow: 0 4px 16px rgba(125, 211, 196, 0.2);
            backdrop-filter: blur(10px);
            -webkit-backdrop-filter: blur(10px);
        }

        .chat-message.sent .message-time {
            color: var(--gray-600);
        }

        .chat-message.sent .message-sender {
            color: var(--gray-600);
        }

        .chat-message.sent .highlight-text {
            background: rgba(255, 255, 255, 0.3);
            color: var(--gray-800);
        }

        /* ADMIN MESSAGE - PUTIH DENGAN TEKS HITAM */
        .chat-message.received {
            align-self: flex-start;
            background: rgba(255, 255, 255, 0.85);
            backdrop-filter: blur(10px);
            -webkit-backdrop-filter: blur(10px);
            color: var(--gray-900);
            border: 1px solid rgba(125, 211, 196, 0.12);
            border-bottom-left-radius: 4px;
            margin-left: 4px;
            box-shadow: var(--shadow-sm);
        }

        .chat-message.received .message-time {
            color: var(--gray-500);
        }

        .chat-message.received .message-sender {
            color: var(--gray-500);
        }

        .chat-message.received .highlight-text {
            background: rgba(125, 211, 196, 0.2);
            color: var(--primary-dark);
        }

        .chat-message .message-text { margin-bottom: 2px; }

        .chat-message .message-time {
            font-size: 0.55rem;
            opacity: 0.7;
            display: flex;
            align-items: center;
            justify-content: flex-end;
            gap: 4px;
            margin-top: 2px;
            letter-spacing: 0.2px;
        }

        .chat-message .message-sender {
            font-size: 0.6rem;
            font-weight: 600;
            margin-bottom: 2px;
            display: block;
        }

        .chat-message .message-read-status { font-size: 0.5rem; }

        .chat-message .highlight-text {
            padding: 1px 4px;
            border-radius: 3px;
            font-weight: 600;
        }

        /* Tambahan CSS untuk status read - BABY TOSCA */
        .chat-message.sent .message-read-status i {
            color: rgba(15, 23, 42, 0.45);
            transition: color 0.3s ease;
        }
        .chat-message.sent .message-read-status.read i {
            color: #2563EB;
        }

        .chat-empty {
            flex: 1;
            display: flex;
            flex-direction: column;
            align-items: center;
            justify-content: center;
            color: var(--gray-400);
            padding: 2rem;
            text-align: center;
        }

        .chat-empty .empty-icon {
            font-size: 3rem;
            margin-bottom: 1rem;
            opacity: 0.4;
        }

        .chat-empty h5 {
            color: var(--gray-700);
            font-weight: 600;
            margin-bottom: 0.3rem;
            font-size: 1rem;
        }

        .chat-empty p {
            font-size: 0.85rem;
            margin: 0;
            color: var(--gray-500);
        }

        .chat-empty .btn-reset {
            margin-top: 0.8rem;
            padding: 0.4rem 1.2rem;
            border-radius: 30px;
            border: 1px solid rgba(125, 211, 196, 0.2);
            background: rgba(255, 255, 255, 0.8);
            backdrop-filter: blur(10px);
            -webkit-backdrop-filter: blur(10px);
            color: var(--gray-600);
            text-decoration: none;
            font-size: 0.75rem;
            transition: all 0.3s ease;
        }

        .chat-empty .btn-reset:hover {
            border-color: var(--primary);
            color: var(--primary-dark);
            box-shadow: var(--shadow-blur);
        }

        .select-user {
            flex: 1;
            display: flex;
            flex-direction: column;
            align-items: center;
            justify-content: center;
            color: var(--gray-400);
            padding: 2rem;
            text-align: center;
        }

        .select-user .select-icon {
            font-size: 4rem;
            margin-bottom: 1rem;
            opacity: 0.3;
        }

        .select-user h5 {
            color: var(--gray-700);
            font-weight: 600;
            margin-bottom: 0.3rem;
        }

        .select-user p {
            font-size: 0.85rem;
            margin: 0;
            color: var(--gray-500);
        }

        /* ============================================ */
        /* CHAT INPUT AREA - BABY TOSCA */
        /* ============================================ */
        .chat-input-area {
            padding: 0.8rem 1.5rem;
            background: rgba(255, 255, 255, 0.6);
            backdrop-filter: blur(10px);
            -webkit-backdrop-filter: blur(10px);
            border-top: 1px solid rgba(125, 211, 196, 0.08);
            display: flex;
            gap: 8px;
            flex-shrink: 0;
            align-items: flex-end;
            box-shadow: var(--shadow-sm);
        }

        .input-group-emoji {
            position: relative;
        }

        .emoji-btn {
            background: none;
            border: none;
            font-size: 1.3rem;
            cursor: pointer;
            padding: 4px 6px;
            border-radius: 50%;
            transition: all 0.3s ease;
            color: var(--gray-500);
            flex-shrink: 0;
            line-height: 1;
        }

        .emoji-btn:hover {
            background: rgba(125, 211, 196, 0.1);
            color: var(--primary);
            transform: scale(1.1);
        }

        .emoji-btn.active {
            background: var(--primary);
            color: var(--white);
            box-shadow: 0 2px 12px rgba(125, 211, 196, 0.3);
        }

        .emoji-picker {
            display: none;
            position: absolute;
            bottom: 50px;
            left: 0;
            background: rgba(255, 255, 255, 0.95);
            backdrop-filter: blur(20px);
            -webkit-backdrop-filter: blur(20px);
            border-radius: var(--radius-sm);
            box-shadow: var(--shadow-xl);
            padding: 12px;
            width: 320px;
            max-height: 300px;
            overflow-y: auto;
            z-index: 1000;
            border: 1px solid rgba(125, 211, 196, 0.08);
            animation: slideUp 0.3s ease;
        }

        .emoji-picker.show { display: block; }

        @keyframes slideUp {
            from {
                opacity: 0;
                transform: translateY(20px);
            }
            to {
                opacity: 1;
                transform: translateY(0);
            }
        }

        .emoji-picker::-webkit-scrollbar { width: 4px; }
        .emoji-picker::-webkit-scrollbar-thumb {
            background: var(--primary-light);
            border-radius: 10px;
        }

        .emoji-picker .emoji-category {
            font-size: 0.6rem;
            font-weight: 700;
            color: var(--gray-500);
            padding: 6px 0 4px;
            border-bottom: 1px solid rgba(125, 211, 196, 0.08);
            margin-bottom: 6px;
            text-transform: uppercase;
            letter-spacing: 0.5px;
        }

        .emoji-picker .emoji-grid {
            display: grid;
            grid-template-columns: repeat(8, 1fr);
            gap: 2px;
        }

        .emoji-picker .emoji-grid .emoji-item {
            font-size: 1.4rem;
            padding: 4px;
            cursor: pointer;
            border-radius: 6px;
            text-align: center;
            transition: all 0.2s ease;
            background: transparent;
            border: none;
            line-height: 1;
        }

        .emoji-picker .emoji-grid .emoji-item:hover {
            background: rgba(125, 211, 196, 0.1);
            transform: scale(1.15);
        }

        .chat-input-wrapper {
            flex: 1;
            display: flex;
            gap: 8px;
            align-items: flex-end;
            background: rgba(255, 255, 255, 0.7);
            backdrop-filter: blur(10px);
            -webkit-backdrop-filter: blur(10px);
            border-radius: 30px;
            padding: 4px 8px 4px 16px;
            border: 2px solid rgba(125, 211, 196, 0.12);
            transition: all 0.3s ease;
        }

        .chat-input-wrapper:focus-within {
            border-color: var(--primary);
            background: rgba(255, 255, 255, 0.95);
            box-shadow: 0 0 0 4px rgba(125, 211, 196, 0.08), var(--shadow-blur);
        }

        .chat-input-wrapper .form-control {
            border: none;
            padding: 0.5rem 0;
            font-size: 0.9rem;
            background: transparent;
            resize: none;
            min-height: 40px;
            max-height: 120px;
            flex: 1;
            outline: none;
            color: var(--gray-900);
            font-family: 'Inter', sans-serif;
            line-height: 1.4;
        }

        .chat-input-wrapper .form-control::placeholder { color: var(--gray-400); }

        .chat-input-wrapper .btn-send {
            border-radius: 50%;
            width: 40px;
            height: 40px;
            background: var(--primary);
            color: var(--white);
            border: none;
            font-size: 1rem;
            display: flex;
            align-items: center;
            justify-content: center;
            transition: all 0.3s ease;
            flex-shrink: 0;
            cursor: pointer;
            box-shadow: 0 2px 12px rgba(125, 211, 196, 0.25);
        }

        .chat-input-wrapper .btn-send:hover {
            background: var(--primary-dark);
            transform: scale(1.05);
            box-shadow: 0 4px 20px rgba(125, 211, 196, 0.35);
        }

        .chat-input-wrapper .btn-send:active { transform: scale(0.95); }
        .chat-input-wrapper .btn-send:disabled {
            opacity: 0.4;
            cursor: not-allowed;
            box-shadow: none;
        }

        /* ============================================ */
        /* NOTIFIKASI - PUTIH DENGAN BABY TOSCA */
        /* ============================================ */
        .notification-container {
            position: fixed;
            top: 20px;
            left: 50%;
            transform: translateX(-50%);
            z-index: 9999;
            display: flex;
            flex-direction: column;
            align-items: center;
            gap: 10px;
            pointer-events: none;
            max-width: 480px;
            width: 90%;
        }

        .notification {
            pointer-events: auto;
            background: rgba(255, 255, 255, 0.92);
            backdrop-filter: blur(20px);
            -webkit-backdrop-filter: blur(20px);
            border-radius: var(--radius-md);
            padding: 16px 24px;
            box-shadow: var(--shadow-xl), 0 0 0 1px rgba(125, 211, 196, 0.06);
            display: flex;
            align-items: center;
            gap: 14px;
            width: 100%;
            position: relative;
            overflow: hidden;
            animation: notifSlideDown 0.4s cubic-bezier(0.34, 1.56, 0.64, 1);
            border: 1px solid rgba(125, 211, 196, 0.08);
        }

        .notification.success {
            border-left: 4px solid var(--primary);
        }

        .notification.success .notif-icon {
            background: rgba(125, 211, 196, 0.12);
            color: var(--primary-dark);
            border: 1px solid rgba(125, 211, 196, 0.15);
        }

        .notification.success .notif-content .notif-title {
            color: var(--primary-dark);
        }

        .notification.success .notif-content .notif-text {
            color: var(--gray-600);
        }

        .notification.success .notif-close {
            color: var(--gray-400);
        }

        .notification.success .notif-close:hover {
            color: var(--gray-700);
        }

        .notification.success .notif-progress {
            background: var(--primary);
        }

        .notification.danger {
            border-left: 4px solid var(--danger);
        }

        .notification.danger .notif-icon {
            background: #FEF2F2;
            color: var(--danger);
            border: 1px solid #FCA5A5;
        }

        .notification.danger .notif-content .notif-title {
            color: #B91C1C;
        }

        .notification.danger .notif-content .notif-text {
            color: var(--gray-600);
        }

        .notification.danger .notif-close {
            color: var(--gray-400);
        }

        .notification.danger .notif-close:hover {
            color: var(--gray-700);
        }

        .notification.danger .notif-progress {
            background: var(--danger);
        }

        .notification.hide {
            animation: notifSlideUp 0.4s cubic-bezier(0.34, 1.56, 0.64, 1) forwards;
        }

        @keyframes notifSlideDown {
            from {
                opacity: 0;
                transform: translateY(-30px) scale(0.9);
            }
            to {
                opacity: 1;
                transform: translateY(0) scale(1);
            }
        }

        @keyframes notifSlideUp {
            from {
                opacity: 1;
                transform: translateY(0) scale(1);
            }
            to {
                opacity: 0;
                transform: translateY(-30px) scale(0.9);
            }
        }

        .notification .notif-icon {
            width: 40px;
            height: 40px;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 1.2rem;
            flex-shrink: 0;
        }

        .notification .notif-content { flex: 1; min-width: 0; }

        .notification .notif-content .notif-title {
            font-weight: 600;
            font-size: 0.9rem;
            letter-spacing: -0.2px;
        }

        .notification .notif-content .notif-text {
            font-size: 0.8rem;
            margin-top: 2px;
        }

        .notification .notif-close {
            background: none;
            border: none;
            cursor: pointer;
            font-size: 1.2rem;
            padding: 0 4px;
            transition: all 0.3s ease;
            line-height: 1;
            flex-shrink: 0;
        }

        .notification .notif-progress {
            position: absolute;
            bottom: 0;
            left: 0;
            height: 3px;
            border-radius: 0 0 0 3px;
            animation: progressBar 3s linear forwards;
        }

        @keyframes progressBar {
            from { width: 100%; }
            to { width: 0%; }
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

            .sidebar-close { display: block; }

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

            .main-content { margin-left: 0 !important; }
            .sidebar-toggle { display: block !important; }

            .dashboard-header { padding: 0.8rem 1.5rem; }
            .dashboard-header h2 { font-size: 1.2rem; }
            .content-wrapper { padding: 0.8rem 1.5rem 1.5rem; }
            
            .chat-sidebar { width: 260px; }
            .chat-message { max-width: 85%; }
        }

        @media (min-width: 993px) {
            .sidebar { transform: translateX(0) !important; }
            .sidebar-close { display: none !important; }
        }

        @media (max-width: 767.98px) {
            .chat-container {
                flex-direction: column;
                height: 100%;
                border-radius: var(--radius-sm);
            }

            .chat-sidebar {
                width: 100%;
                height: 40vh;
                border-right: none;
                border-bottom: 1px solid rgba(125, 211, 196, 0.08);
            }

            .chat-sidebar-header { padding: 0.8rem 1rem; }
            .chat-search { padding: 0.5rem 1rem; }
            .chat-user-list { max-height: calc(40vh - 130px); }

            .chat-main { height: 60vh; }

            .chat-main-header {
                padding: 0.6rem 1rem;
            }

            .chat-main-header .btn-back { display: block; }

            .chat-messages {
                padding: 0.8rem 1rem;
            }

            .chat-input-area {
                padding: 0.6rem 1rem;
            }

            .chat-message {
                max-width: 90%;
                font-size: 0.85rem;
                padding: 0.5rem 0.8rem;
            }

            .chat-user-item {
                padding: 0.5rem 1rem;
            }

            .chat-user-item .user-avatar {
                width: 34px;
                height: 34px;
                font-size: 0.75rem;
                margin-right: 10px;
            }

            .notification-container { top: 12px; max-width: 95%; }
            .notification { padding: 12px 18px; }
            .notification .notif-icon { width: 34px; height: 34px; font-size: 1rem; }
            .notification .notif-content .notif-title { font-size: 0.8rem; }
            .notification .notif-content .notif-text { font-size: 0.7rem; }

            .emoji-picker {
                width: 280px;
                left: -60px;
                bottom: 50px;
            }

            .emoji-picker .emoji-grid {
                grid-template-columns: repeat(7, 1fr);
            }
            
            .chat-message-search {
                padding: 0.4rem 1rem;
            }
            
            .chat-message-search .search-msg-wrapper .form-control-search-msg {
                font-size: 0.75rem;
            }

            .dashboard-header .welcome-text { font-size: 0.8rem; }
            .dashboard-header .header-actions .btn {
                font-size: 0.7rem;
                padding: 0.25rem 0.6rem;
            }
        }

        @media (max-width: 480px) {
            .chat-sidebar { height: 35vh; }
            .chat-user-list { max-height: calc(35vh - 120px); }
            .chat-main { height: 65vh; }

            .chat-message {
                max-width: 95%;
                font-size: 0.82rem;
                padding: 0.4rem 0.7rem;
            }

            .chat-input-wrapper {
                padding: 2px 6px 2px 12px;
            }

            .chat-input-wrapper .form-control {
                font-size: 0.8rem;
                padding: 0.4rem 0;
                min-height: 36px;
            }

            .chat-input-wrapper .btn-send {
                width: 36px;
                height: 36px;
                font-size: 0.85rem;
            }

            .emoji-btn {
                font-size: 1.1rem;
                padding: 2px 4px;
            }

            .emoji-picker {
                width: 250px;
                left: -70px;
                bottom: 45px;
                padding: 8px;
                max-height: 250px;
            }

            .emoji-picker .emoji-grid {
                grid-template-columns: repeat(6, 1fr);
            }

            .emoji-picker .emoji-grid .emoji-item {
                font-size: 1.2rem;
                padding: 3px;
            }

            .content-wrapper { padding: 0.5rem 0.8rem 1rem; }
            .dashboard-header {
                padding: 0.6rem 0.8rem;
            }
            .dashboard-header h2 { font-size: 1rem; }
            .dashboard-header .welcome-text { font-size: 0.7rem; }
            
            .chat-search .search-wrapper .form-control-search {
                font-size: 0.75rem;
            }
            
            .chat-search .search-wrapper .btn-search-submit {
                font-size: 0.65rem;
                padding: 0.2rem 0.7rem;
            }
            
            .chat-message-search .search-msg-wrapper .form-control-search-msg {
                font-size: 0.7rem;
            }
            
            .chat-message-search .search-msg-wrapper .btn-msg-submit {
                font-size: 0.6rem;
                padding: 0.15rem 0.6rem;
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
                <span class="badge bg-warning"><?php echo number_format($total_pending_marketplace); ?></span>
            </a>
        </li>

        <li class="menu-label">UMKM</li>
        <li class="nav-item">
            <a href="umkm_brand.php" class="nav-link">
                <i class="fas fa-handshake"></i> 
                <span class="nav-text">Brands</span>
                <span class="badge bg-info"><?php echo number_format($total_brands); ?></span>
            </a>
        </li>
        <li class="nav-item">
            <a href="umkm_product.php" class="nav-link">
                <i class="fas fa-boxes"></i> 
                <span class="nav-text">Products</span>
                <span class="badge bg-info"><?php echo number_format($total_products); ?></span>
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
            <a href="chat_admin.php" class="nav-link active">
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

        <!-- ===== ACCOUNT - LOGOUT MERAH DI SIDEBAR ===== -->
        <li class="menu-label">Account</li>
        <li class="nav-item">
            <a href="logout.php" class="nav-link logout-link">
                <i class="fas fa-sign-out-alt"></i> 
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

    <div class="dashboard-header">
        <div class="d-flex align-items-center justify-content-between">
            <div class="d-flex align-items-center">
                <button class="sidebar-toggle" id="sidebarToggle">
                    <i class="fas fa-bars"></i>
                </button>
                <div>
                    <h2>
                        <i class="fas fa-comment-dots"></i> 
                        Chat Admin
                    </h2>
                    <p class="welcome-text">
                        <i class="fas fa-user-circle"></i> 
                        Selamat Datang, <strong><?php echo htmlspecialchars($user_name); ?></strong>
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
                <!-- ===== LOGOUT MERAH DI HEADER ===== -->
                <a href="logout.php" class="btn btn-logout btn-sm">
                    <i class="fas fa-sign-out-alt"></i> Logout
                </a>
            </div>
        </div>
    </div>

    <div class="content-wrapper">

        <div class="chat-container">

            <!-- SIDEBAR CHAT -->
            <div class="chat-sidebar" id="chatSidebar">
                <div class="chat-sidebar-header">
                    <h5>
                        <i class="fas fa-users"></i> 
                        <?php if ($is_admin): ?>
                            Pesan Masuk
                            <span class="badge-admin">Admin</span>
                            <?php if ($total_unread > 0): ?>
                                <span class="badge-unread-total"><?php echo $total_unread; ?></span>
                            <?php endif; ?>
                        <?php else: ?>
                            Chat Admin
                        <?php endif; ?>
                    </h5>
                </div>

                <!-- SEARCH USER -->
                <?php if ($is_admin): ?>
                <div class="chat-search">
                    <form method="GET" action="" id="searchForm">
                        <div class="search-wrapper">
                            <i class="fas fa-search"></i>
                            <input type="text" 
                                   name="search_user" 
                                   class="form-control-search" 
                                   placeholder="Cari user..." 
                                   value="<?php echo htmlspecialchars($search_user); ?>"
                                   id="searchInput">
                            <?php if (!empty($search_user)): ?>
                                <button type="button" class="btn-search-clear" id="clearSearch" title="Hapus pencarian">
                                    <i class="fas fa-times-circle"></i>
                                </button>
                            <?php endif; ?>
                            <button type="submit" class="btn-search-submit">Cari</button>
                        </div>
                        <?php if (!empty($search_user)): ?>
                            <div class="search-result-info">
                                <i class="fas fa-search"></i> 
                                Menampilkan hasil untuk "<span class="highlight"><?php echo htmlspecialchars($search_user); ?></span>"
                                <?php if (count($users_list) > 0): ?>
                                    (<?php echo count($users_list); ?> ditemukan)
                                <?php else: ?>
                                    (Tidak ada hasil)
                                <?php endif; ?>
                            </div>
                        <?php endif; ?>
                    </form>
                </div>
                <?php endif; ?>

                <div class="chat-user-list">
                    <?php if ($is_admin): ?>
                        <?php if (count($users_list) > 0): ?>
                            <?php foreach ($users_list as $user): 
                                $is_active = (isset($_GET['user_id']) && $_GET['user_id'] == $user['id']);
                                $unread_count = isset($user['unread_count']) ? $user['unread_count'] : 0;
                                
                                $user_photo = getUserPhoto($user['foto'], $user['nama_lengkap']);
                            ?>
                                <a href="?user_id=<?php echo $user['id']; ?><?php echo !empty($search_user) ? '&search_user=' . urlencode($search_user) : ''; ?><?php echo !empty($search_message) ? '&search_message=' . urlencode($search_message) : ''; ?>" 
                                   class="chat-user-item <?php echo $is_active ? 'active' : ''; ?>">
                                    <div class="user-avatar">
                                        <?php if ($user_photo): ?>
                                            <img src="<?php echo htmlspecialchars($user_photo); ?>"
                                                 alt="<?php echo htmlspecialchars($user['nama_lengkap']); ?>"
                                                 onerror="this.style.display='none'; this.nextElementSibling.style.display='flex';">
                                            <span class="avatar-fallback" style="display:none;"><?php echo strtoupper(substr($user['nama_lengkap'], 0, 1)); ?></span>
                                        <?php else: ?>
                                            <?php echo strtoupper(substr($user['nama_lengkap'], 0, 1)); ?>
                                        <?php endif; ?>
                                    </div>
                                    <div class="user-info">
                                        <div class="user-name"><?php echo htmlspecialchars($user['nama_lengkap']); ?></div>
                                        <div class="user-email"><?php echo htmlspecialchars($user['email']); ?></div>
                                        <?php if (!empty($user['last_chat'])): ?>
                                            <div class="user-last-chat">
                                                <?php if (!empty($user['last_sent_by_admin'])): ?>
                                                    <span class="last-chat-status <?php echo $user['last_is_read'] ? 'read' : ''; ?>"
                                                          title="<?php echo $user['last_is_read'] ? 'Sudah dibaca' : 'Terkirim'; ?>">
                                                        <i class="fas <?php echo $user['last_is_read'] ? 'fa-check-double' : 'fa-check'; ?>"></i>
                                                    </span>
                                                <?php endif; ?>
                                                <?php echo formatChatTime($user['last_chat']); ?>
                                            </div>
                                        <?php endif; ?>
                                    </div>
                                    <div class="user-badge">
                                        <?php if ($unread_count > 0): ?>
                                            <span class="badge-unread"><?php echo $unread_count; ?></span>
                                        <?php endif; ?>
                                    </div>
                                </a>
                            <?php endforeach; ?>
                        <?php else: ?>
                            <div style="padding: 2rem 1.2rem; text-align: center; color: var(--gray-500); font-size: 0.9rem;">
                                <?php if (!empty($search_user)): ?>
                                    <i class="fas fa-search" style="font-size: 2rem; display: block; margin-bottom: 0.5rem; opacity: 0.3;"></i>
                                    Tidak ada user yang cocok dengan "<strong><?php echo htmlspecialchars($search_user); ?></strong>"
                                <?php else: ?>
                                    <i class="fas fa-inbox" style="font-size: 2rem; display: block; margin-bottom: 0.5rem; opacity: 0.3;"></i>
                                    Belum ada percakapan.
                                <?php endif; ?>
                            </div>
                        <?php endif; ?>
                    <?php else: ?>
                        <div style="padding: 1rem 1.2rem; text-align: center; color: var(--gray-500); font-size: 0.85rem; border-bottom: 1px solid rgba(125, 211, 196, 0.05);">
                            <i class="fas fa-user-shield" style="font-size: 1.5rem; display: block; margin-bottom: 0.3rem;"></i>
                            Admin akan merespon pesan Anda
                        </div>
                        <div style="padding: 1.5rem 1.2rem; text-align: center; color: var(--gray-500); font-size: 0.9rem;">
                            <i class="fas fa-comment-dots" style="font-size: 2.5rem; display: block; margin-bottom: 0.8rem; opacity: 0.3;"></i>
                            Kirim pesan Anda di sini
                        </div>
                    <?php endif; ?>
                </div>
            </div>

            <!-- CHAT MAIN -->
            <div class="chat-main">

                <div class="chat-main-header">
                    <div class="chat-with">
                        <button class="btn-back" id="btnBack" onclick="window.location.href='chat_admin.php<?php echo !empty($search_user) ? '?search_user=' . urlencode($search_user) : ''; ?>'">
                            <i class="fas fa-arrow-left"></i>
                        </button>
                        <div class="avatar-small">
                            <?php if ($is_admin && $selected_user_info): 
                                $selected_photo = getUserPhoto($selected_user_info['foto'], $selected_user_info['nama_lengkap']);
                            ?>
                                <?php if ($selected_photo): ?>
                                    <img src="<?php echo htmlspecialchars($selected_photo); ?>"
                                         alt="<?php echo htmlspecialchars($selected_user_info['nama_lengkap']); ?>"
                                         onerror="this.style.display='none'; this.nextElementSibling.style.display='flex';">
                                    <span class="avatar-fallback" style="display:none;"><?php echo strtoupper(substr($selected_user_info['nama_lengkap'], 0, 1)); ?></span>
                                <?php else: ?>
                                    <?php echo strtoupper(substr($selected_user_info['nama_lengkap'], 0, 1)); ?>
                                <?php endif; ?>
                            <?php elseif (!$is_admin): ?>
                                <i class="fas fa-user-shield" style="color: var(--gray-400);"></i>
                            <?php else: ?>
                                <i class="fas fa-user" style="color: var(--gray-400);"></i>
                            <?php endif; ?>
                        </div>
                        <div>
                            <div class="chat-name">
                                <?php if ($is_admin && $selected_user_info): ?>
                                    <?php echo htmlspecialchars($selected_user_info['nama_lengkap']); ?>
                                <?php elseif ($is_admin): ?>
                                    Pilih User
                                <?php else: ?>
                                    Admin VISIT Batam
                                <?php endif; ?>
                            </div>
                            <div class="chat-status">
                                <?php if ($is_admin && $selected_user_info): ?>
                                    <i class="fas fa-circle"></i> Online
                                <?php elseif ($is_admin): ?>
                                    Pilih user untuk memulai chat
                                <?php else: ?>
                                    <i class="fas fa-circle"></i> Online
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>
                    <div>
                        <span class="chat-clock">
                            <i class="far fa-clock"></i> 
                            <?php echo date('H:i'); ?>
                        </span>
                    </div>
                </div>

                <!-- SEARCH PESAN -->
                <?php if ($is_admin && isset($_GET['user_id']) && $_GET['user_id'] > 0): ?>
                <div class="chat-message-search">
                    <form method="GET" action="" id="searchMsgForm">
                        <input type="hidden" name="user_id" value="<?php echo $_GET['user_id']; ?>">
                        <?php if (!empty($search_user)): ?>
                            <input type="hidden" name="search_user" value="<?php echo htmlspecialchars($search_user); ?>">
                        <?php endif; ?>
                        <div class="search-msg-wrapper">
                            <i class="fas fa-search"></i>
                            <input type="text" 
                                   name="search_message" 
                                   class="form-control-search-msg" 
                                   placeholder="Cari pesan..." 
                                   value="<?php echo htmlspecialchars($search_message); ?>"
                                   id="searchMsgInput">
                            <?php if (!empty($search_message)): ?>
                                <button type="button" class="btn-msg-clear" id="clearMsgSearch" title="Hapus pencarian pesan">
                                    <i class="fas fa-times-circle"></i>
                                </button>
                            <?php endif; ?>
                            <button type="submit" class="btn-msg-submit">Cari Pesan</button>
                        </div>
                        <?php if (!empty($search_message)): ?>
                            <div class="search-msg-info">
                                <i class="fas fa-search"></i> 
                                Menampilkan "<span class="highlight"><?php echo htmlspecialchars($search_message); ?></span>" 
                                <span class="msg-count"><?php echo count($messages); ?> pesan</span>
                            </div>
                        <?php endif; ?>
                    </form>
                </div>
                <?php endif; ?>

                <div class="chat-messages" id="chatMessages">
                    <?php 
                    $prev_date = null;
                    if (count($messages) > 0): 
                        foreach ($messages as $msg): 
                            $is_sent = ($msg['sender_id'] == $user_id);
                            $msg_date = date('Y-m-d', strtotime($msg['created_at']));
                            if ($msg_date !== $prev_date):
                                $prev_date = $msg_date;
                                $label = date('d M Y', strtotime($msg['created_at']));
                                if ($msg_date === date('Y-m-d')) $label = 'Hari ini';
                                elseif ($msg_date === date('Y-m-d', strtotime('-1 day'))) $label = 'Kemarin';
                    ?>
                                <div class="chat-date-separator"><?php echo $label; ?></div>
                    <?php 
                            endif;
                            
                            $sender_name = $is_sent ? 'Anda' : $msg['sender_name'];
                            $message_text = htmlspecialchars($msg['message']);
                            
                            if (!empty($search_message)) {
                                $search_term = preg_quote($search_message, '/');
                                $message_text = preg_replace('/(' . $search_term . ')/i', '<span class="highlight-text">$1</span>', $message_text);
                            }
                    ?>
                            <div class="chat-message <?php echo $is_sent ? 'sent' : 'received'; ?>" data-id="<?php echo (int) $msg['id']; ?>">
                                <?php if ($is_admin && !$is_sent): ?>
                                    <span class="message-sender"><?php echo htmlspecialchars($sender_name); ?></span>
                                <?php endif; ?>
                                <div class="message-text"><?php echo nl2br($message_text); ?></div>
                                <span class="message-time">
                                    <?php echo date('H:i', strtotime($msg['created_at'])); ?>
                                    <?php if ($is_sent): 
                                        $is_msg_read = ((int) $msg['is_read'] === 1);
                                    ?>
                                        <span class="message-read-status <?php echo $is_msg_read ? 'read' : ''; ?>" 
                                              data-read="<?php echo $is_msg_read ? 1 : 0; ?>"
                                              title="<?php echo $is_msg_read ? 'Sudah dibaca' : 'Terkirim'; ?>">
                                            <i class="fas <?php echo $is_msg_read ? 'fa-check-double' : 'fa-check'; ?>"></i>
                                        </span>
                                    <?php endif; ?>
                                </span>
                            </div>
                    <?php 
                        endforeach; 
                    else: 
                    ?>
                        <?php if ($is_admin && isset($_GET['user_id']) && $_GET['user_id'] > 0): ?>
                            <div class="chat-empty">
                                <span class="empty-icon"><?php echo !empty($search_message) ? '🔍' : '💬'; ?></span>
                                <h5><?php echo !empty($search_message) ? 'Pesan Tidak Ditemukan' : 'Belum Ada Pesan'; ?></h5>
                                <p>
                                    <?php if (!empty($search_message)): ?>
                                        Tidak ada pesan yang mengandung "<strong><?php echo htmlspecialchars($search_message); ?></strong>"
                                    <?php else: ?>
                                        Mulai percakapan dengan mengirim pesan di bawah.
                                    <?php endif; ?>
                                </p>
                                <?php if (!empty($search_message)): ?>
                                    <a href="?user_id=<?php echo $_GET['user_id']; ?><?php echo !empty($search_user) ? '&search_user=' . urlencode($search_user) : ''; ?>" 
                                       class="btn-reset">
                                        <i class="fas fa-undo"></i> Reset Pencarian
                                    </a>
                                <?php endif; ?>
                            </div>
                        <?php elseif ($is_admin): ?>
                            <div class="select-user">
                                <span class="select-icon">👈</span>
                                <h5>Pilih User</h5>
                                <p>Pilih user dari daftar di samping untuk memulai chat.</p>
                                <?php if (count($users_list) == 0): ?>
                                    <p style="color: var(--gray-400); font-size: 0.8rem; margin-top: 0.5rem;">
                                        <?php if (!empty($search_user)): ?>
                                            Tidak ada user yang cocok dengan pencarian.
                                        <?php else: ?>
                                            Belum ada user yang menghubungi Anda.
                                        <?php endif; ?>
                                    </p>
                                <?php endif; ?>
                            </div>
                        <?php else: ?>
                            <div class="chat-empty">
                                <span class="empty-icon">💬</span>
                                <h5>Mulai Percakapan</h5>
                                <p>Kirim pesan Anda dan admin akan merespon.</p>
                            </div>
                        <?php endif; ?>
                    <?php endif; ?>
                </div>

                <!-- CHAT INPUT DENGAN EMOJI - AJAX -->
                <?php 
                $can_chat = false;
                $receiver_id_for_form = 0;

                if ($is_admin && isset($_GET['user_id']) && $_GET['user_id'] > 0) {
                    $can_chat = true;
                    $receiver_id_for_form = (int)$_GET['user_id'];
                } elseif (!$is_admin) {
                    $can_chat = true;
                    $receiver_id_for_form = 1;
                }
                ?>
                
                <?php if ($can_chat): ?>
                    <form method="POST" action="" class="chat-input-area" id="chatForm">
                        <input type="hidden" name="receiver_id" value="<?php echo $receiver_id_for_form; ?>">
                        <input type="hidden" name="ajax" value="1">
                        
                        <div class="input-group-emoji">
                            <button type="button" class="emoji-btn" id="emojiBtn" title="Pilih Emoji">
                                <i class="far fa-smile"></i>
                            </button>
                            
                            <div class="emoji-picker" id="emojiPicker">
                                <div class="emoji-category">😊 Smiley</div>
                                <div class="emoji-grid">
                                    <?php $emojis = ['😊','😂','🤣','❤️','😍','🥰','😘','😜','🤪','😝','🤗','🤭','😎','🤩','🥳','😏']; ?>
                                    <?php foreach($emojis as $e): ?>
                                        <button type="button" class="emoji-item" data-emoji="<?php echo $e; ?>"><?php echo $e; ?></button>
                                    <?php endforeach; ?>
                                </div>
                                <div class="emoji-category">👍 Gesture</div>
                                <div class="emoji-grid">
                                    <?php $emojis2 = ['👍','👎','👏','🙌','🤝','🙏','✌️','🤞','💪','👋','👌','🤘','🤙','🫶','💯','✅']; ?>
                                    <?php foreach($emojis2 as $e): ?>
                                        <button type="button" class="emoji-item" data-emoji="<?php echo $e; ?>"><?php echo $e; ?></button>
                                    <?php endforeach; ?>
                                </div>
                                <div class="emoji-category">⭐ Symbols</div>
                                <div class="emoji-grid">
                                    <?php $emojis3 = ['⭐','🌟','🔥','🎉','🎊','💎','🏆','🥇','🎯','💡','⚡','💫','✨','🌈','☀️','🌙']; ?>
                                    <?php foreach($emojis3 as $e): ?>
                                        <button type="button" class="emoji-item" data-emoji="<?php echo $e; ?>"><?php echo $e; ?></button>
                                    <?php endforeach; ?>
                                </div>
                            </div>
                        </div>
                        
                        <div class="chat-input-wrapper">
                            <textarea 
                                name="message" 
                                class="form-control" 
                                placeholder="Tulis pesan..." 
                                rows="1"
                                id="messageInput"
                                required
                            ></textarea>
                            <button type="submit" name="send_message" class="btn-send" id="btnSend">
                                <svg viewBox="0 0 24 24" width="18" height="18" fill="currentColor"><path d="M2 21l21-9L2 3v7l15 2-15 2v7z"/></svg>
                            </button>
                        </div>
                    </form>
                <?php else: ?>
                    <div class="chat-input-area" style="opacity: 0.5;">
                        <div class="chat-input-wrapper" style="background: rgba(255,255,255,0.3); border-color: rgba(125,211,196,0.08);">
                            <textarea 
                                class="form-control" 
                                placeholder="Pilih user terlebih dahulu untuk mengirim pesan..." 
                                rows="1"
                                disabled
                                style="cursor: not-allowed;"
                            ></textarea>
                            <button class="btn-send" disabled style="opacity: 0.3; cursor: not-allowed;">
                                <svg viewBox="0 0 24 24" width="18" height="18" fill="currentColor"><path d="M2 21l21-9L2 3v7l15 2-15 2v7z"/></svg>
                            </button>
                        </div>
                    </div>
                <?php endif; ?>
            </div>

        </div>

    </div>

</div>

<!-- NOTIFIKASI -->
<div class="notification-container" id="notificationContainer"></div>

<script>
// ============================================ //
// TEXTAREA AUTO RESIZE
// ============================================ //
document.addEventListener('DOMContentLoaded', function() {
    const textarea = document.getElementById('messageInput');
    if (textarea) {
        textarea.addEventListener('input', function() {
            this.style.height = 'auto';
            this.style.height = Math.min(this.scrollHeight, 120) + 'px';
        });
    }
    
    const chatMessages = document.getElementById('chatMessages');
    if (chatMessages) {
        chatMessages.scrollTop = chatMessages.scrollHeight;
    }
});

// ============================================ //
// KIRIM PESAN VIA AJAX - OPTIMIZED (NO FLASH WHITE)
// ============================================ //
document.addEventListener('DOMContentLoaded', function() {
    const form = document.getElementById('chatForm');
    const input = document.getElementById('messageInput');
    const btnSend = document.getElementById('btnSend');
    const chatMessages = document.getElementById('chatMessages');

    if (form && input) {
        // Enter to send
        input.addEventListener('keydown', function(e) {
            if (e.key === 'Enter' && !e.shiftKey) {
                e.preventDefault();
                e.stopPropagation();
                const submitEvent = new Event('submit', { bubbles: false, cancelable: true });
                form.dispatchEvent(submitEvent);
            }
        });

        form.addEventListener('submit', function(e) {
            e.preventDefault();
            e.stopPropagation();

            const message = input.value.trim();
            if (!message) {
                showNotification('danger', 'Pesan tidak boleh kosong');
                return;
            }

            btnSend.disabled = true;
            btnSend.innerHTML = '<i class="fas fa-spinner fa-spin"></i>';

            const formData = new FormData(form);
            formData.append('ajax', '1');

            const url = window.location.pathname + window.location.search;

            fetch(url, {
                method: 'POST',
                body: formData,
                headers: {
                    'X-Requested-With': 'XMLHttpRequest'
                }
            })
            .then(function(response) { 
                if (!response.ok) {
                    throw new Error('Network response was not ok');
                }
                return response.json(); 
            })
            .then(function(data) {
                btnSend.disabled = false;
                btnSend.innerHTML = '<svg viewBox="0 0 24 24" width="18" height="18" fill="currentColor"><path d="M2 21l21-9L2 3v7l15 2-15 2v7z"/></svg>';

                if (data.success) {
                    const messageDiv = document.createElement('div');
                    messageDiv.className = 'chat-message sent';
                    messageDiv.setAttribute('data-id', data.message_id);
                    
                    const safeMessage = data.message.replace(/</g, '&lt;').replace(/>/g, '&gt;');
                    messageDiv.innerHTML = `
                        <div class="message-text">${safeMessage}</div>
                        <span class="message-time">
                            ${data.time}
                            <span class="message-read-status" data-read="0" title="Terkirim"><i class="fas fa-check"></i></span>
                        </span>
                    `;
                    
                    const emptyState = chatMessages.querySelector('.chat-empty');
                    if (emptyState) {
                        emptyState.remove();
                    }
                    
                    chatMessages.appendChild(messageDiv);
                    chatMessages.scrollTop = chatMessages.scrollHeight;

                    input.value = '';
                    input.style.height = 'auto';
                    input.focus();

                    lastMessageId = data.message_id;

                    showNotification('success', 'Pesan berhasil dikirim');
                } else {
                    showNotification('danger', data.error || 'Gagal mengirim pesan');
                }
            })
            .catch(function(error) {
                console.error('Error:', error);
                btnSend.disabled = false;
                btnSend.innerHTML = '<svg viewBox="0 0 24 24" width="18" height="18" fill="currentColor"><path d="M2 21l21-9L2 3v7l15 2-15 2v7z"/></svg>';
                showNotification('danger', 'Terjadi kesalahan, silakan coba lagi');
            });
        });
    }
});

// ============================================ //
// EMOJI PICKER
// ============================================ //
document.addEventListener('DOMContentLoaded', function() {
    const emojiBtn = document.getElementById('emojiBtn');
    const emojiPicker = document.getElementById('emojiPicker');
    const messageInput = document.getElementById('messageInput');
    
    if (emojiBtn && emojiPicker) {
        emojiBtn.addEventListener('click', function(e) {
            e.stopPropagation();
            emojiPicker.classList.toggle('show');
            this.classList.toggle('active');
            const icon = this.querySelector('i');
            if (icon) {
                icon.className = emojiPicker.classList.contains('show') ? 'fas fa-smile' : 'far fa-smile';
            }
        });
        
        document.addEventListener('click', function(e) {
            if (!emojiBtn.contains(e.target) && !emojiPicker.contains(e.target)) {
                emojiPicker.classList.remove('show');
                emojiBtn.classList.remove('active');
                const icon = emojiBtn.querySelector('i');
                if (icon) icon.className = 'far fa-smile';
            }
        });
        
        const emojiItems = emojiPicker.querySelectorAll('.emoji-item');
        emojiItems.forEach(function(item) {
            item.addEventListener('click', function(e) {
                e.stopPropagation();
                const emoji = this.getAttribute('data-emoji');
                if (messageInput) {
                    const cursorPos = messageInput.selectionStart;
                    const text = messageInput.value;
                    messageInput.value = text.substring(0, cursorPos) + emoji + text.substring(cursorPos);
                    messageInput.focus();
                    messageInput.selectionStart = messageInput.selectionEnd = cursorPos + emoji.length;
                    messageInput.dispatchEvent(new Event('input'));
                }
                emojiPicker.classList.remove('show');
                emojiBtn.classList.remove('active');
                const icon = emojiBtn.querySelector('i');
                if (icon) icon.className = 'far fa-smile';
            });
        });
    }
});

// ============================================ //
// SEARCH USER
// ============================================ //
document.addEventListener('DOMContentLoaded', function() {
    const searchInput = document.getElementById('searchInput');
    const clearButton = document.getElementById('clearSearch');
    const searchForm = document.getElementById('searchForm');
    
    if (clearButton) {
        clearButton.addEventListener('click', function() {
            const currentUrl = new URL(window.location.href);
            currentUrl.searchParams.delete('search_user');
            window.location.href = currentUrl.toString();
        });
    }
    
    if (searchInput && searchForm) {
        let typingTimer;
        const doneTypingInterval = 500;
        
        searchInput.addEventListener('keyup', function() {
            clearTimeout(typingTimer);
            typingTimer = setTimeout(function() {
                if (searchInput.value.length >= 2 || searchInput.value.length === 0) {
                    searchForm.submit();
                }
            }, doneTypingInterval);
        });
    }
});

// ============================================ //
// SEARCH MESSAGE
// ============================================ //
document.addEventListener('DOMContentLoaded', function() {
    const searchMsgInput = document.getElementById('searchMsgInput');
    const clearMsgButton = document.getElementById('clearMsgSearch');
    const searchMsgForm = document.getElementById('searchMsgForm');
    
    if (clearMsgButton && searchMsgForm) {
        clearMsgButton.addEventListener('click', function() {
            const currentUrl = new URL(window.location.href);
            currentUrl.searchParams.delete('search_message');
            window.location.href = currentUrl.toString();
        });
    }
    
    if (searchMsgInput && searchMsgForm) {
        let typingTimer;
        const doneTypingInterval = 500;
        
        searchMsgInput.addEventListener('keyup', function() {
            clearTimeout(typingTimer);
            typingTimer = setTimeout(function() {
                if (searchMsgInput.value.length >= 2 || searchMsgInput.value.length === 0) {
                    searchMsgForm.submit();
                }
            }, doneTypingInterval);
        });
    }
});

// ============================================ //
// POLLING MESSAGES
// ============================================ //
let lastMessageId = <?php echo (int) $last_message_id; ?>;
let isPolling = false;

function pollMessages() {
    if (isPolling) return;
    isPolling = true;

    const to = <?php echo $selected_user; ?>;
    if (to <= 0) {
        isPolling = false;
        return;
    }

    fetch(window.location.pathname + '?action=poll_messages&to=' + to + '&since_id=' + lastMessageId)
        .then(function(response) { return response.json(); })
        .then(function(data) {
            isPolling = false;
            if (data.success && data.messages && data.messages.length > 0) {
                location.reload();
            }
        })
        .catch(function() {
            isPolling = false;
        });
}

setInterval(pollMessages, 3000);

// ============================================ //
// POLLING STATUS BACA
// ============================================ //
let isCheckingRead = false;
function checkReadStatus() {
    if (isCheckingRead) return;
    isCheckingRead = true;

    const to = <?php echo $selected_user; ?>;
    if (to <= 0) { isCheckingRead = false; return; }

    fetch(window.location.pathname + '?action=check_read&to=' + to)
        .then(function(r) { return r.json(); })
        .then(function(data) {
            isCheckingRead = false;
            if (data.success && data.read_ids && data.read_ids.length > 0) {
                data.read_ids.forEach(function(id) {
                    const el = document.querySelector('.chat-message.sent[data-id="' + id + '"] .message-read-status');
                    if (el && el.getAttribute('data-read') !== '1') {
                        el.setAttribute('data-read', '1');
                        el.setAttribute('title', 'Sudah dibaca');
                        el.classList.add('read');
                        el.innerHTML = '<i class="fas fa-check-double"></i>';
                    }
                });
            }
        })
        .catch(function() { isCheckingRead = false; });
}
setInterval(checkReadStatus, 4000);

// ============================================ //
// NOTIFIKASI
// ============================================ //
function showNotification(type, text) {
    const container = document.getElementById('notificationContainer');
    if (!container) return;

    const existing = container.querySelectorAll('.notification');
    existing.forEach(function(el) { el.remove(); });

    const icons = { success: '✓', danger: '✗' };
    const titles = { success: 'Pesan Terkirim', danger: 'Gagal' };

    const notif = document.createElement('div');
    notif.className = 'notification ' + type;
    notif.innerHTML = `
        <div class="notif-icon">${icons[type] || 'ℹ'}</div>
        <div class="notif-content">
            <div class="notif-title">${titles[type] || 'Informasi'}</div>
            <div class="notif-text">${text}</div>
        </div>
        <button class="notif-close">×</button>
        <div class="notif-progress"></div>
    `;

    notif.querySelector('.notif-close').addEventListener('click', function() {
        notif.classList.add('hide');
        setTimeout(function() { notif.remove(); }, 400);
    });

    container.appendChild(notif);

    setTimeout(function() {
        if (notif.parentNode) {
            notif.classList.add('hide');
            setTimeout(function() {
                if (notif.parentNode) notif.remove();
            }, 400);
        }
    }, 3000);

    notif.addEventListener('click', function(e) {
        if (e.target.closest('.notif-close')) return;
        this.remove();
    });
}

// ============================================ //
// MOBILE BACK BUTTON
// ============================================ //
function checkMobile() {
    const backBtn = document.getElementById('btnBack');
    if (backBtn) {
        if (window.innerWidth <= 767) {
            backBtn.style.display = 'block';
        } else {
            backBtn.style.display = 'none';
        }
    }
}

window.addEventListener('resize', checkMobile);
document.addEventListener('DOMContentLoaded', checkMobile);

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

function updateClock() {
    const now = new Date();
    const hours = String(now.getHours()).padStart(2, '0');
    const minutes = String(now.getMinutes()).padStart(2, '0');
    const clock = document.querySelector('.chat-clock');
    if (clock) {
        clock.innerHTML = '<i class="far fa-clock"></i> ' + hours + ':' + minutes;
    }
}
setInterval(updateClock, 30000);
</script>

</body>
</html>