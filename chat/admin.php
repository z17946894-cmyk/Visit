<?php
// VERSI-FIX-CLAUDE-002 (penanda untuk memastikan file yang aktif adalah file ini)
// ============================================================
// KONEKSI DATABASE & SESSION
// ============================================================
if (session_status() == PHP_SESSION_NONE) {
    session_start();
}
include "../config/koneksi.php";

// ============================================================
// CEK LOGIN
// ============================================================
if (!isset($_SESSION['id'])) {
    header("Location: ../loginn.php");
    exit;
}

// ============================================================
// VERIFIKASI ID SESSION KE TABEL USERS
// ============================================================
$session_id = (int) $_SESSION['id'];

$verify_stmt = mysqli_prepare($conn, "SELECT id, nama_lengkap, email, role FROM users WHERE id = ? LIMIT 1");
mysqli_stmt_bind_param($verify_stmt, 'i', $session_id);
mysqli_stmt_execute($verify_stmt);
$verify_result = mysqli_stmt_get_result($verify_stmt);

if (!$verify_result || mysqli_num_rows($verify_result) === 0) {
    $_SESSION = [];
    session_unset();
    session_destroy();
    if (ini_get("session.use_cookies")) {
        $params = session_get_cookie_params();
        setcookie(session_name(), '', time() - 42000,
            $params["path"], $params["domain"],
            $params["secure"], $params["httponly"]
        );
    }
    header("Location: ../loginn.php?error=" . urlencode("Sesi tidak valid, silakan login ulang."));
    exit;
}

$verified_user = mysqli_fetch_assoc($verify_result);

$_SESSION['id']    = (int) $verified_user['id'];
$_SESSION['nama']  = $verified_user['nama_lengkap'];
$_SESSION['email'] = $verified_user['email'];
$_SESSION['role']  = $verified_user['role'];

$user_id   = (int) $_SESSION['id'];
$user_name = isset($_SESSION['nama']) ? $_SESSION['nama'] : 'User';

// Token CSRF
if (empty($_SESSION['csrf_messages'])) {
    $_SESSION['csrf_messages'] = bin2hex(random_bytes(32));
}
$csrf_token = $_SESSION['csrf_messages'];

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
// FUNGSI CREATE ROOM ID
// ============================================================
function createRoomId($user1_id, $user2_id) {
    $min_id = min((int)$user1_id, (int)$user2_id);
    $max_id = max((int)$user1_id, (int)$user2_id);
    return "user_{$min_id}_user_{$max_id}";
}

// ============================================================
// CARI ADMIN
// ============================================================
function getAdminId($conn) {
    $admin_id = 1;
    $admin_q  = mysqli_query($conn, "SELECT id FROM users WHERE role = 'admin' ORDER BY id ASC LIMIT 1");
    if ($admin_q && mysqli_num_rows($admin_q) > 0) {
        $admin_data = mysqli_fetch_assoc($admin_q);
        $admin_id   = (int) $admin_data['id'];
    }
    return $admin_id;
}

$admin_id = getAdminId($conn);

// ============================================================
// PROSES KIRIM PESAN VIA AJAX
// ============================================================
if (isset($_POST['ajax']) && $_POST['ajax'] == '1') {
    header('Content-Type: application/json');
    
    $token_ok = isset($_POST['csrf_token']) && hash_equals($csrf_token, $_POST['csrf_token']);
    $message = trim($_POST['message']);
    $receiver_id = isset($_POST['receiver_id']) ? (int) $_POST['receiver_id'] : 0;

    $response = ['success' => false, 'error' => ''];

    if (!$token_ok) {
        $response['error'] = "Sesi tidak valid";
    } elseif ($message === '') {
        $response['error'] = "Pesan tidak boleh kosong.";
    } elseif ($receiver_id <= 0) {
        $response['error'] = "Penerima pesan tidak valid.";
    } elseif ($receiver_id == $user_id) {
        $response['error'] = "Tidak bisa mengirim pesan ke diri sendiri.";
    } else {
        $check_receiver = mysqli_prepare($conn, "SELECT id FROM users WHERE id = ? LIMIT 1");
        mysqli_stmt_bind_param($check_receiver, 'i', $receiver_id);
        mysqli_stmt_execute($check_receiver);
        $check_receiver_result = mysqli_stmt_get_result($check_receiver);
        if (!$check_receiver_result || mysqli_num_rows($check_receiver_result) === 0) {
            $response['error'] = "Penerima pesan tidak ditemukan.";
        }
    }

    if (empty($response['error'])) {
        $room_id = createRoomId($user_id, $receiver_id);

        $stmt = mysqli_prepare($conn, "
            INSERT INTO marketplace_messages (room_id, sender_id, receiver_id, message, is_read, created_at)
            VALUES (?, ?, ?, ?, 0, NOW())
        ");
        mysqli_stmt_bind_param($stmt, 'siis', $room_id, $user_id, $receiver_id, $message);

        if (mysqli_stmt_execute($stmt)) {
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
    
    $to       = isset($_GET['to']) ? (int) $_GET['to'] : 0;
    $since_id = isset($_GET['since_id']) ? (int) $_GET['since_id'] : 0;

    if ($to <= 0) {
        echo json_encode(['success' => false, 'error' => 'invalid partner']);
        exit;
    }

    $room_id = createRoomId($user_id, $to);
    $stmt = mysqli_prepare($conn, "
        SELECT id, sender_id, receiver_id, message, created_at
        FROM marketplace_messages
        WHERE room_id = ? AND id > ?
        ORDER BY id ASC
    ");
    mysqli_stmt_bind_param($stmt, 'si', $room_id, $since_id);
    mysqli_stmt_execute($stmt);
    $result = mysqli_stmt_get_result($stmt);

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

    $mark_stmt = mysqli_prepare($conn, "UPDATE marketplace_messages SET is_read = 1 WHERE sender_id = ? AND receiver_id = ? AND is_read = 0");
    mysqli_stmt_bind_param($mark_stmt, 'ii', $to, $user_id);
    mysqli_stmt_execute($mark_stmt);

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

    $stmt = mysqli_prepare($conn, "SELECT id FROM marketplace_messages WHERE sender_id = ? AND receiver_id = ? AND is_read = 1");
    mysqli_stmt_bind_param($stmt, 'ii', $user_id, $to);
    mysqli_stmt_execute($stmt);
    $result = mysqli_stmt_get_result($stmt);

    $read_ids = [];
    while ($row = mysqli_fetch_assoc($result)) {
        $read_ids[] = (int) $row['id'];
    }

    echo json_encode(['success' => true, 'read_ids' => $read_ids]);
    exit;
}

// ============================================================
// ENDPOINT POLLING STATUS SIDEBAR (BARU)
// Dipakai untuk update centang & waktu di daftar percakapan tanpa reload
// ============================================================
if (isset($_GET['action']) && $_GET['action'] === 'poll_sidebar') {
    header('Content-Type: application/json');

    $sidebar_status = [];
    $sb_q = mysqli_query($conn, "
        SELECT
            t.partner_id,
            t.last_chat,
            t.unread_count,
            m2.sender_id AS last_sender_id,
            m2.is_read AS last_is_read
        FROM (
            SELECT
                CASE WHEN sender_id = $user_id THEN receiver_id ELSE sender_id END AS partner_id,
                MAX(id) AS last_id,
                MAX(created_at) AS last_chat,
                SUM(CASE WHEN receiver_id = $user_id AND is_read = 0 THEN 1 ELSE 0 END) AS unread_count
            FROM marketplace_messages
            WHERE sender_id = $user_id OR receiver_id = $user_id
            GROUP BY partner_id
        ) t
        JOIN marketplace_messages m2 ON m2.id = t.last_id
    ");
    if ($sb_q) {
        while ($row = mysqli_fetch_assoc($sb_q)) {
            $pid = (int) $row['partner_id'];
            if ($pid === $user_id) continue;
            $sidebar_status[$pid] = [
                'last_chat'      => $row['last_chat'],
                'unread_count'   => (int) $row['unread_count'],
                'last_sender_id' => (int) $row['last_sender_id'],
                'last_is_read'   => (int) $row['last_is_read'],
            ];
        }
    }

    echo json_encode(['success' => true, 'data' => $sidebar_status]);
    exit;
}

// ============================================================
// AMBIL FLASH MESSAGE DARI SESSION
// ============================================================
$flash_message = null;
if (isset($_SESSION['flash_message'])) {
    $flash_message = $_SESSION['flash_message'];
    unset($_SESSION['flash_message']);
}

// ============================================================
// TENTUKAN PERCAKAPAN
// ============================================================
$selected_partner_id = (isset($_GET['to']) && (int)$_GET['to'] > 0) ? (int)$_GET['to'] : $admin_id;
if ($selected_partner_id == $user_id) {
    $selected_partner_id = $admin_id;
}

// ============================================================
// FITUR SEARCH
// ============================================================
$search_user    = isset($_GET['search_user']) ? trim($_GET['search_user']) : '';
$search_message = isset($_GET['search_message']) ? trim($_GET['search_message']) : '';

// ============================================================
// AMBIL DAFTAR PERCAKAPAN
// MODIFIED: sekarang ikut ambil sender pesan terakhir & status baca
// supaya sidebar bisa nampilin centang 1 / centang 2 (bukan cuma ikon jam)
// ============================================================
$conversations = [];
$summary = [];
$agg_q = mysqli_query($conn, "
    SELECT
        t.partner_id,
        t.last_chat,
        t.unread_count,
        m2.sender_id AS last_sender_id,
        m2.is_read AS last_is_read
    FROM (
        SELECT
            CASE WHEN sender_id = $user_id THEN receiver_id ELSE sender_id END AS partner_id,
            MAX(id) AS last_id,
            MAX(created_at) AS last_chat,
            SUM(CASE WHEN receiver_id = $user_id AND is_read = 0 THEN 1 ELSE 0 END) AS unread_count
        FROM marketplace_messages
        WHERE sender_id = $user_id OR receiver_id = $user_id
        GROUP BY partner_id
    ) t
    JOIN marketplace_messages m2 ON m2.id = t.last_id
");

if ($agg_q) {
    while ($row = mysqli_fetch_assoc($agg_q)) {
        $pid = (int) $row['partner_id'];
        if ($pid === $user_id) continue;
        $summary[$pid] = [
            'last_chat'      => $row['last_chat'],
            'unread_count'   => (int) $row['unread_count'],
            'last_sender_id' => (int) $row['last_sender_id'],
            'last_is_read'   => (int) $row['last_is_read'],
        ];
    }
}

if (!isset($summary[$admin_id]) && $admin_id != $user_id) {
    $summary[$admin_id] = [
        'last_chat'      => null,
        'unread_count'   => 0,
        'last_sender_id' => null,
        'last_is_read'   => null,
    ];
}

if (!empty($summary)) {
    $ids_list = implode(',', array_map('intval', array_keys($summary)));

    $search_clause = "";
    if ($search_user !== '') {
        $search_term_esc = mysqli_real_escape_string($conn, $search_user);
        $search_clause = " AND (nama_lengkap LIKE '%$search_term_esc%' OR email LIKE '%$search_term_esc%')";
    }

    $info_q = mysqli_query($conn, "SELECT id, nama_lengkap, email, foto FROM users WHERE id IN ($ids_list) $search_clause");
    if ($info_q) {
        while ($info = mysqli_fetch_assoc($info_q)) {
            $pid = (int) $info['id'];
            $conversations[] = [
                'id'             => $pid,
                'nama_lengkap'   => $info['nama_lengkap'],
                'email'          => $info['email'],
                'foto'           => $info['foto'],
                'unread_count'   => $summary[$pid]['unread_count'],
                'last_chat'      => $summary[$pid]['last_chat'],
                'last_sender_id' => $summary[$pid]['last_sender_id'] ?? null,
                'last_is_read'   => $summary[$pid]['last_is_read'] ?? null,
                'is_admin'       => ($pid == $admin_id),
            ];
        }
    }
}

usort($conversations, function ($a, $b) {
    if ($a['is_admin'] && !$b['is_admin']) return -1;
    if (!$a['is_admin'] && $b['is_admin']) return 1;
    $at = $a['last_chat'] ? strtotime($a['last_chat']) : 0;
    $bt = $b['last_chat'] ? strtotime($b['last_chat']) : 0;
    return $bt - $at;
});

// ============================================================
// INFO PARTNER
// ============================================================
$selected_partner_info = null;
foreach ($conversations as $c) {
    if ($c['id'] == $selected_partner_id) {
        $selected_partner_info = $c;
        break;
    }
}
if (!$selected_partner_info) {
    $stmt = mysqli_prepare($conn, "SELECT id, nama_lengkap, email, foto FROM users WHERE id = ?");
    mysqli_stmt_bind_param($stmt, 'i', $selected_partner_id);
    mysqli_stmt_execute($stmt);
    $info_result = mysqli_stmt_get_result($stmt);
    if ($info_result && mysqli_num_rows($info_result) > 0) {
        $info = mysqli_fetch_assoc($info_result);
        $selected_partner_info = [
            'id'           => (int) $info['id'],
            'nama_lengkap' => $info['nama_lengkap'],
            'email'        => $info['email'],
            'foto'         => $info['foto'],
        ];
    }
}

// ============================================================
// AMBIL PESAN
// ============================================================
$room_id = createRoomId($user_id, $selected_partner_id);
$messages = [];

if ($search_message !== '') {
    $like_term = '%' . $search_message . '%';
    $stmt = mysqli_prepare($conn, "
        SELECT m.*, u1.nama_lengkap as sender_name
        FROM marketplace_messages m
        JOIN users u1 ON m.sender_id = u1.id
        WHERE m.room_id = ? AND m.message LIKE ?
        ORDER BY m.created_at ASC
    ");
    mysqli_stmt_bind_param($stmt, 'ss', $room_id, $like_term);
} else {
    $stmt = mysqli_prepare($conn, "
        SELECT m.*, u1.nama_lengkap as sender_name
        FROM marketplace_messages m
        JOIN users u1 ON m.sender_id = u1.id
        WHERE m.room_id = ?
        ORDER BY m.created_at ASC
    ");
    mysqli_stmt_bind_param($stmt, 's', $room_id);
}
mysqli_stmt_execute($stmt);
$messages_result = mysqli_stmt_get_result($stmt);
if ($messages_result) {
    while ($row = mysqli_fetch_assoc($messages_result)) {
        $messages[] = $row;
    }
}

$last_message_id = !empty($messages) ? (int) end($messages)['id'] : 0;

$mark_stmt = mysqli_prepare($conn, "UPDATE marketplace_messages SET is_read = 1 WHERE sender_id = ? AND receiver_id = ? AND is_read = 0");
mysqli_stmt_bind_param($mark_stmt, 'ii', $selected_partner_id, $user_id);
mysqli_stmt_execute($mark_stmt);

// ============================================================
// INCLUDE HEADER
// ============================================================
include "../includes/header.php";

echo "<!-- VERSI-FIX-CLAUDE-002 -->\n";

function extraQueryString($search_user, $search_message) {
    $parts = [];
    if ($search_user !== '') $parts[] = 'search_user=' . urlencode($search_user);
    if ($search_message !== '') $parts[] = 'search_message=' . urlencode($search_message);
    return $parts ? '&' . implode('&', $parts) : '';
}
$extra_qs = extraQueryString($search_user, $search_message);
?>

<style>
    /* ============================================================ */
    /* STYLE DENGAN BABY TOSCA & BLUR - TEKS HITAM UNTUK USER */
    /* ============================================================ */
    @import url('https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap');

    :root {
        /* Baby Tosca - Soft */
        --primary: #7DD3C4;
        --primary-dark: #5BB5A6;
        --primary-light: #B8E6DD;
        --primary-bg: #F0FDFA;
        --primary-blur: rgba(125, 211, 196, 0.15);
        --primary-glow: rgba(125, 211, 196, 0.3);
        
        /* Neutral */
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
        
        /* Status */
        --success: #10B981;
        --danger: #EF4444;
        
        /* Shadows */
        --shadow-sm: 0 1px 3px rgba(15, 23, 42, 0.06);
        --shadow-md: 0 4px 16px rgba(15, 23, 42, 0.08);
        --shadow-lg: 0 8px 32px rgba(15, 23, 42, 0.12);
        --shadow-xl: 0 16px 48px rgba(15, 23, 42, 0.15);
        --shadow-blur: 0 8px 32px rgba(125, 211, 196, 0.25);
        
        /* Radius */
        --radius-sm: 8px;
        --radius-md: 12px;
        --radius-lg: 18px;
        --radius-xl: 24px;
        
        /* Transitions */
        --transition: all 0.3s cubic-bezier(0.4, 0, 0.2, 1);
    }

    * {
        margin: 0;
        padding: 0;
        box-sizing: border-box;
    }

    body {
        background: var(--gray-100);
        font-family: 'Inter', -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, sans-serif;
        color: var(--gray-900);
    }

    .chat-page-wrapper {
        max-width: 1400px;
        margin: 1rem auto;
        padding: 0 1rem;
    }

    .chat-back-link {
        display: flex;
        align-items: center;
        justify-content: center;
        width: 36px;
        height: 36px;
        border-radius: 50%;
        background: var(--gray-100);
        border: none;
        color: var(--gray-600);
        text-decoration: none;
        transition: var(--transition);
        flex-shrink: 0;
    }
    .chat-back-link:hover {
        background: var(--primary);
        color: var(--white);
        transform: scale(1.05);
        box-shadow: var(--shadow-blur);
    }
    .chat-back-link svg {
        width: 18px;
        height: 18px;
        stroke: currentColor;
        fill: none;
        stroke-width: 2.5;
        stroke-linecap: round;
        stroke-linejoin: round;
    }

    .chat-layout {
        display: flex;
        background: rgba(255, 255, 255, 0.85);
        backdrop-filter: blur(20px);
        -webkit-backdrop-filter: blur(20px);
        border-radius: var(--radius-md);
        overflow: hidden;
        box-shadow: var(--shadow-lg), 0 0 0 1px rgba(125, 211, 196, 0.1);
        height: calc(100vh - 120px);
        min-height: 560px;
        border: 1px solid rgba(125, 211, 196, 0.08);
    }

    /* ============================================================ */
    /* SIDEBAR */
    /* ============================================================ */
    .inbox-sidebar {
        width: 340px;
        min-width: 340px;
        border-right: 1px solid rgba(125, 211, 196, 0.15);
        display: flex;
        flex-direction: column;
        background: rgba(255, 255, 255, 0.6);
        backdrop-filter: blur(10px);
        -webkit-backdrop-filter: blur(10px);
    }

    .inbox-sidebar-header {
        padding: 1rem 1.2rem 0.8rem;
        border-bottom: 1px solid rgba(125, 211, 196, 0.1);
        flex-shrink: 0;
        display: flex;
        align-items: center;
        gap: 12px;
        background: rgba(255, 255, 255, 0.4);
    }

    .inbox-sidebar-header h5 {
        font-weight: 700;
        color: var(--gray-900);
        margin: 0;
        font-size: 1rem;
        display: flex;
        align-items: center;
        gap: 10px;
        flex: 1;
        min-width: 0;
    }

    .inbox-sidebar-header h5 i {
        color: var(--primary);
        font-size: 1.1rem;
        filter: drop-shadow(0 0 8px var(--primary-glow));
    }

    .inbox-sidebar-header .badge-admin {
        background: var(--primary);
        color: var(--white);
        font-size: 0.6rem;
        padding: 2px 12px;
        border-radius: 20px;
        font-weight: 600;
        letter-spacing: 0.3px;
        box-shadow: 0 2px 8px rgba(125, 211, 196, 0.3);
    }

    .chat-search {
        padding: 0.6rem 1.2rem;
        border-bottom: 1px solid rgba(125, 211, 196, 0.1);
        background: rgba(255, 255, 255, 0.3);
    }

    .chat-search .search-wrapper {
        display: flex;
        align-items: center;
        gap: 8px;
        background: rgba(255, 255, 255, 0.8);
        backdrop-filter: blur(10px);
        -webkit-backdrop-filter: blur(10px);
        border-radius: 30px;
        padding: 0.3rem 0.3rem 0.3rem 1.2rem;
        border: 2px solid rgba(125, 211, 196, 0.2);
        transition: var(--transition);
    }

    .chat-search .search-wrapper:focus-within {
        border-color: var(--primary);
        background: rgba(255, 255, 255, 0.95);
        box-shadow: 0 0 0 4px rgba(125, 211, 196, 0.15), var(--shadow-blur);
    }

    .chat-search .search-wrapper i {
        color: var(--gray-400);
        font-size: 0.85rem;
    }

    .chat-search .search-wrapper .form-control-search {
        border: none;
        padding: 0.5rem 0;
        font-size: 0.85rem;
        background: transparent;
        flex: 1;
        outline: none;
        color: var(--gray-900);
        font-family: 'Inter', sans-serif;
    }

    .chat-search .search-wrapper .form-control-search::placeholder {
        color: var(--gray-400);
    }

    .chat-search .search-wrapper .btn-search-clear {
        background: none;
        border: none;
        color: var(--gray-400);
        padding: 0.3rem 0.6rem;
        cursor: pointer;
        font-size: 0.8rem;
        border-radius: 20px;
        transition: var(--transition);
    }

    .chat-search .search-wrapper .btn-search-clear:hover {
        background: var(--gray-100);
        color: var(--gray-700);
    }

    .chat-search .search-wrapper .btn-search-submit {
        background: var(--primary);
        border: none;
        color: var(--white);
        padding: 0.4rem 1.2rem;
        border-radius: 30px;
        font-size: 0.75rem;
        font-weight: 600;
        cursor: pointer;
        transition: var(--transition);
        letter-spacing: 0.3px;
        box-shadow: 0 2px 8px rgba(125, 211, 196, 0.25);
    }

    .chat-search .search-wrapper .btn-search-submit:hover {
        background: var(--primary-dark);
        transform: scale(1.02);
        box-shadow: 0 4px 16px rgba(125, 211, 196, 0.35);
    }

    .chat-search .search-result-info {
        margin-top: 0.4rem;
        font-size: 0.7rem;
        color: var(--gray-500);
    }

    .chat-search .search-result-info .highlight {
        color: var(--primary-dark);
        font-weight: 600;
    }

    .inbox-list {
        flex: 1;
        overflow-y: auto;
        padding: 0.3rem 0.5rem;
    }

    .inbox-list::-webkit-scrollbar {
        width: 4px;
    }

    .inbox-list::-webkit-scrollbar-thumb {
        background: var(--primary-light);
        border-radius: 10px;
    }

    .inbox-item {
        display: flex;
        align-items: center;
        padding: 0.7rem 1rem;
        cursor: pointer;
        transition: var(--transition);
        text-decoration: none;
        color: inherit;
        border-radius: var(--radius-sm);
        margin-bottom: 1px;
        background: transparent;
    }

    .inbox-item:hover {
        background: rgba(125, 211, 196, 0.08);
        transform: translateX(2px);
    }

    .inbox-item.active {
        background: rgba(125, 211, 196, 0.12);
        box-shadow: inset 0 0 0 2px rgba(125, 211, 196, 0.15);
    }

    .inbox-item .inbox-avatar {
        width: 48px;
        height: 48px;
        border-radius: 50%;
        background: var(--gray-200);
        display: flex;
        align-items: center;
        justify-content: center;
        font-weight: 700;
        color: var(--gray-600);
        font-size: 1rem;
        flex-shrink: 0;
        margin-right: 14px;
        overflow: hidden;
        position: relative;
        box-shadow: 0 2px 8px rgba(0,0,0,0.04);
    }

    .inbox-item .inbox-avatar img {
        width: 100%;
        height: 100%;
        object-fit: cover;
    }

    .inbox-item .inbox-avatar .online-dot {
        position: absolute;
        bottom: 0;
        right: 0;
        width: 14px;
        height: 14px;
        background: var(--primary);
        border-radius: 50%;
        border: 2px solid var(--white);
        box-shadow: 0 0 8px rgba(125, 211, 196, 0.4);
    }

    .inbox-item .inbox-info {
        flex: 1;
        min-width: 0;
    }

    .inbox-item .inbox-info .inbox-name {
        font-weight: 600;
        color: var(--gray-900);
        font-size: 0.9rem;
        white-space: nowrap;
        overflow: hidden;
        text-overflow: ellipsis;
        display: flex;
        align-items: center;
        gap: 6px;
    }

    .inbox-item .inbox-info .inbox-name .admin-badge {
        font-size: 0.5rem;
        background: var(--primary);
        color: var(--white);
        padding: 1px 8px;
        border-radius: 10px;
        font-weight: 500;
    }

    .inbox-item .inbox-info .inbox-last-chat {
        font-size: 0.7rem;
        color: var(--gray-500);
        white-space: nowrap;
        overflow: hidden;
        text-overflow: ellipsis;
        margin-top: 2px;
        display: flex;
        align-items: center;
    }

    .inbox-item .inbox-info .inbox-last-chat i.far.fa-clock {
        margin-right: 3px;
        font-size: 0.55rem;
        color: var(--gray-400);
    }

    /* ===== BARU: ikon centang status baca di sidebar ===== */
    .inbox-item .inbox-info .inbox-last-chat .inbox-check {
        margin-right: 3px;
        font-size: 0.65rem;
        color: var(--gray-400);
        flex-shrink: 0;
        display: inline-flex;
        align-items: center;
    }
    .inbox-item .inbox-info .inbox-last-chat .inbox-check.read {
        color: #2563EB;
    }
    .inbox-item .inbox-info .inbox-last-chat .inbox-check svg {
        color: inherit;
    }

    .inbox-item .inbox-badge {
        flex-shrink: 0;
        margin-left: 8px;
        display: flex;
        flex-direction: column;
        align-items: flex-end;
        gap: 4px;
    }

    .inbox-item .inbox-badge .inbox-time {
        font-size: 0.6rem;
        color: var(--gray-400);
    }

    .inbox-item .inbox-badge .badge-unread {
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

    .inbox-empty {
        padding: 2.5rem 1.5rem;
        text-align: center;
        color: var(--gray-500);
        font-size: 0.85rem;
    }

    .inbox-empty i {
        font-size: 2.5rem;
        display: block;
        margin-bottom: 0.8rem;
        opacity: 0.3;
        color: var(--gray-400);
    }

    /* ============================================================ */
    /* CHAT MAIN */
    /* ============================================================ */
    .chat-main {
        flex: 1;
        display: flex;
        flex-direction: column;
        min-width: 0;
        background: rgba(248, 250, 252, 0.6);
        backdrop-filter: blur(10px);
        -webkit-backdrop-filter: blur(10px);
    }

    .chat-main-header {
        padding: 0.8rem 1.5rem;
        background: rgba(255, 255, 255, 0.7);
        backdrop-filter: blur(10px);
        -webkit-backdrop-filter: blur(10px);
        border-bottom: 1px solid rgba(125, 211, 196, 0.1);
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

    .chat-main-header .btn-mobile-back {
        display: none;
        background: none;
        border: none;
        font-size: 1.2rem;
        color: var(--gray-600);
        cursor: pointer;
        padding: 4px 8px;
        border-radius: 6px;
        transition: var(--transition);
    }

    .chat-main-header .btn-mobile-back:hover {
        background: var(--gray-100);
    }

    .chat-main-header .avatar-small {
        width: 40px;
        height: 40px;
        border-radius: 50%;
        background: var(--gray-200);
        display: flex;
        align-items: center;
        justify-content: center;
        font-weight: 700;
        color: var(--gray-600);
        font-size: 0.9rem;
        overflow: hidden;
        flex-shrink: 0;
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

    .chat-main-header .chat-actions {
        display: flex;
        gap: 8px;
        align-items: center;
    }

    .chat-main-header .chat-actions button {
        background: none;
        border: none;
        color: var(--gray-500);
        cursor: pointer;
        padding: 4px 6px;
        border-radius: 50%;
        transition: var(--transition);
        font-size: 1rem;
    }

    .chat-main-header .chat-actions button:hover {
        background: rgba(125, 211, 196, 0.1);
        color: var(--primary-dark);
    }

    .chat-main-header .chat-clock {
        font-size: 0.7rem;
        color: var(--gray-400);
    }

    .chat-message-search {
        padding: 0.4rem 1.5rem;
        border-bottom: 1px solid rgba(125, 211, 196, 0.1);
        background: rgba(255, 255, 255, 0.4);
        backdrop-filter: blur(10px);
        -webkit-backdrop-filter: blur(10px);
    }

    .chat-message-search .search-msg-wrapper {
        display: flex;
        align-items: center;
        gap: 8px;
        background: rgba(255, 255, 255, 0.8);
        backdrop-filter: blur(10px);
        -webkit-backdrop-filter: blur(10px);
        border-radius: 30px;
        padding: 0.2rem 0.2rem 0.2rem 1.2rem;
        border: 2px solid rgba(125, 211, 196, 0.15);
        transition: var(--transition);
    }

    .chat-message-search .search-msg-wrapper:focus-within {
        border-color: var(--primary);
        background: rgba(255, 255, 255, 0.95);
        box-shadow: 0 0 0 4px rgba(125, 211, 196, 0.12), var(--shadow-blur);
    }

    .chat-message-search .search-msg-wrapper i {
        color: var(--gray-400);
        font-size: 0.75rem;
    }

    .chat-message-search .search-msg-wrapper .form-control-search-msg {
        border: none;
        padding: 0.4rem 0;
        font-size: 0.8rem;
        background: transparent;
        flex: 1;
        outline: none;
        color: var(--gray-900);
        font-family: 'Inter', sans-serif;
    }

    .chat-message-search .search-msg-wrapper .form-control-search-msg::placeholder {
        color: var(--gray-400);
    }

    .chat-message-search .search-msg-wrapper .btn-msg-clear {
        background: none;
        border: none;
        color: var(--gray-400);
        padding: 0.2rem 0.5rem;
        cursor: pointer;
        font-size: 0.7rem;
        border-radius: 20px;
        transition: var(--transition);
    }

    .chat-message-search .search-msg-wrapper .btn-msg-clear:hover {
        background: var(--gray-100);
        color: var(--gray-700);
    }

    .chat-message-search .search-msg-wrapper .btn-msg-submit {
        background: var(--primary);
        border: none;
        color: var(--white);
        padding: 0.3rem 1rem;
        border-radius: 30px;
        font-size: 0.7rem;
        font-weight: 600;
        cursor: pointer;
        transition: var(--transition);
        letter-spacing: 0.3px;
        box-shadow: 0 2px 8px rgba(125, 211, 196, 0.2);
    }

    .chat-message-search .search-msg-wrapper .btn-msg-submit:hover {
        background: var(--primary-dark);
        box-shadow: 0 4px 16px rgba(125, 211, 196, 0.3);
    }

    .chat-message-search .search-msg-info {
        margin-top: 0.3rem;
        font-size: 0.65rem;
        color: var(--gray-500);
    }

    .chat-message-search .search-msg-info .highlight {
        color: var(--primary-dark);
        font-weight: 600;
    }

    .chat-message-search .search-msg-info .msg-count {
        background: var(--primary);
        color: var(--white);
        padding: 1px 10px;
        border-radius: 12px;
        font-weight: 600;
        font-size: 0.6rem;
    }

    /* ============================================================ */
    /* MESSAGES - TEKS HITAM UNTUK USER */
    /* ============================================================ */
    .chat-messages {
        flex: 1;
        overflow-y: auto;
        padding: 1rem 1.5rem;
        display: flex;
        flex-direction: column;
        gap: 2px;
        background: transparent;
    }

    .chat-messages::-webkit-scrollbar {
        width: 4px;
    }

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
        animation: messageIn 0.3s ease;
        position: relative;
        box-shadow: var(--shadow-sm);
    }

    @keyframes messageIn {
        from {
            opacity: 0;
            transform: translateY(10px) scale(0.96);
        }
        to {
            opacity: 1;
            transform: translateY(0) scale(1);
        }
    }

    /* ============================================================ */
    /* USER MESSAGE - BABY TOSCA DENGAN TEKS HITAM */
    /* ============================================================ */
    .chat-message.sent {
        align-self: flex-end;
        background: var(--primary);
        color: var(--gray-900);
        border-bottom-right-radius: 4px;
        margin-right: 4px;
        box-shadow: 0 4px 16px rgba(125, 211, 196, 0.25);
        backdrop-filter: blur(10px);
        -webkit-backdrop-filter: blur(10px);
    }

    .chat-message.sent .message-time {
        color: var(--gray-600);
    }

    .chat-message.sent .highlight-text {
        background: rgba(255, 255, 255, 0.3);
        color: var(--gray-800);
    }

    /* ============================================================ */
    /* ADMIN MESSAGE - PUTIH DENGAN TEKS HITAM */
    /* ============================================================ */
    .chat-message.received {
        align-self: flex-start;
        background: rgba(255, 255, 255, 0.85);
        backdrop-filter: blur(10px);
        -webkit-backdrop-filter: blur(10px);
        color: var(--gray-900);
        border: 1px solid rgba(125, 211, 196, 0.15);
        border-bottom-left-radius: 4px;
        margin-left: 4px;
        box-shadow: var(--shadow-sm);
    }

    .chat-message.received .message-time {
        color: var(--gray-500);
    }

    .chat-message.received .highlight-text {
        background: rgba(125, 211, 196, 0.2);
        color: var(--primary-dark);
    }

    .chat-message .message-text {
        margin-bottom: 2px;
    }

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

    .chat-message .message-read-status {
        font-size: 0.5rem;
    }

    /* Tambahan CSS untuk status read (mendukung ikon <i> Font Awesome maupun <svg> inline) */
    .chat-message.sent .message-read-status {
        color: rgba(15, 23, 42, 0.45);
        transition: var(--transition);
        display: inline-flex;
        align-items: center;
    }
    .chat-message.sent .message-read-status.read {
        color: #2563EB;
    }
    .chat-message.sent .message-read-status i,
    .chat-message.sent .message-read-status svg {
        color: inherit;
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
        font-size: 3.5rem;
        margin-bottom: 0.8rem;
        opacity: 0.4;
    }

    .chat-empty h5 {
        color: var(--gray-700);
        font-weight: 600;
        margin-bottom: 0.2rem;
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
        transition: var(--transition);
    }

    .chat-empty .btn-reset:hover {
        border-color: var(--primary);
        color: var(--primary-dark);
        box-shadow: var(--shadow-blur);
    }

    /* ============================================================ */
    /* INPUT AREA */
    /* ============================================================ */
    .chat-input-area {
        padding: 0.6rem 1.5rem;
        background: rgba(255, 255, 255, 0.7);
        backdrop-filter: blur(10px);
        -webkit-backdrop-filter: blur(10px);
        border-top: 1px solid rgba(125, 211, 196, 0.1);
        display: flex;
        gap: 10px;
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
        font-size: 1.4rem;
        cursor: pointer;
        padding: 4px 6px;
        border-radius: 50%;
        transition: var(--transition);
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
        bottom: 52px;
        left: -8px;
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
        border: 1px solid rgba(125, 211, 196, 0.1);
        animation: slideUp 0.25s ease;
    }

    .emoji-picker.show {
        display: block;
    }

    @keyframes slideUp {
        from {
            opacity: 0;
            transform: translateY(12px);
        }
        to {
            opacity: 1;
            transform: translateY(0);
        }
    }

    .emoji-picker::-webkit-scrollbar {
        width: 3px;
    }

    .emoji-picker::-webkit-scrollbar-thumb {
        background: var(--primary-light);
        border-radius: 10px;
    }

    .emoji-picker .emoji-category {
        font-size: 0.55rem;
        font-weight: 700;
        color: var(--gray-500);
        padding: 6px 0 3px;
        border-bottom: 1px solid rgba(125, 211, 196, 0.1);
        margin-bottom: 4px;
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
        padding: 3px;
        cursor: pointer;
        border-radius: 6px;
        text-align: center;
        transition: var(--transition);
        background: transparent;
        border: none;
        line-height: 1;
    }

    .emoji-picker .emoji-grid .emoji-item:hover {
        background: rgba(125, 211, 196, 0.1);
        transform: scale(1.15);
    }

    .chat-input-area .chat-input-wrapper {
        flex: 1;
        display: flex;
        gap: 6px;
        align-items: flex-end;
        background: rgba(255, 255, 255, 0.8);
        backdrop-filter: blur(10px);
        -webkit-backdrop-filter: blur(10px);
        border-radius: 30px;
        padding: 3px 6px 3px 20px;
        border: 2px solid rgba(125, 211, 196, 0.15);
        transition: var(--transition);
    }

    .chat-input-area .chat-input-wrapper:focus-within {
        border-color: var(--primary);
        background: rgba(255, 255, 255, 0.95);
        box-shadow: 0 0 0 4px rgba(125, 211, 196, 0.1), var(--shadow-blur);
    }

    .chat-input-area .form-control {
        border: none;
        padding: 0.5rem 0;
        font-size: 0.9rem;
        background: transparent;
        resize: none;
        min-height: 40px;
        max-height: 100px;
        width: 100%;
        outline: none;
        color: var(--gray-900);
        font-family: 'Inter', sans-serif;
        line-height: 1.4;
    }

    .chat-input-area .form-control::placeholder {
        color: var(--gray-400);
    }

    .chat-input-area .btn-send {
        border-radius: 50%;
        width: 44px;
        height: 44px;
        background: var(--primary);
        color: var(--white);
        border: none;
        font-size: 1rem;
        display: flex;
        align-items: center;
        justify-content: center;
        transition: var(--transition);
        flex-shrink: 0;
        cursor: pointer;
        box-shadow: 0 2px 12px rgba(125, 211, 196, 0.3);
    }

    .chat-input-area .btn-send:hover {
        background: var(--primary-dark);
        transform: scale(1.05);
        box-shadow: 0 4px 20px rgba(125, 211, 196, 0.4);
    }

    .chat-input-area .btn-send:active {
        transform: scale(0.92);
    }

    .chat-input-area .btn-send:disabled {
        opacity: 0.4;
        cursor: not-allowed;
        transform: none;
        box-shadow: none;
    }

    .chat-input-area .btn-send svg {
        width: 18px;
        height: 18px;
        fill: currentColor;
        transform: translateX(-1px);
    }

    .chat-inline-error {
        font-size: 0.7rem;
        color: var(--danger);
        padding: 0 1.5rem 0.3rem;
        display: none;
    }

    /* ============================================================ */
    /* NOTIFIKASI */
    /* ============================================================ */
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
        box-shadow: var(--shadow-xl), 0 0 0 1px rgba(125, 211, 196, 0.08);
        display: flex;
        align-items: center;
        gap: 14px;
        width: 100%;
        position: relative;
        overflow: hidden;
        animation: notifSlideDown 0.4s cubic-bezier(0.34, 1.56, 0.64, 1);
        border: 1px solid rgba(125, 211, 196, 0.1);
    }

    .notification.success {
        border-left: 4px solid var(--primary);
    }

    .notification.success .notif-icon {
        background: rgba(125, 211, 196, 0.15);
        color: var(--primary-dark);
        border: 1px solid rgba(125, 211, 196, 0.2);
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

    .notification .notif-content {
        flex: 1;
        min-width: 0;
    }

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
        transition: var(--transition);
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

    /* ============================================================ */
    /* RESPONSIVE */
    /* ============================================================ */
    @media (max-width: 991.98px) {
        .inbox-sidebar { width: 280px; min-width: 280px; }
    }

    @media (max-width: 767.98px) {
        .chat-page-wrapper { margin: 0; padding: 0; }
        .chat-layout { flex-direction: column; height: 100vh; border-radius: 0; min-height: 100vh; }
        .inbox-sidebar { width: 100%; min-width: 100%; height: 40%; border-right: none; border-bottom: 1px solid rgba(125, 211, 196, 0.1); border-radius: 0; }
        .inbox-sidebar-header { border-radius: 0; padding: 0.8rem 1rem; }
        .chat-main { height: 60%; }
        .chat-layout.chat-open .inbox-sidebar { display: none; }
        .chat-layout.chat-open .chat-main { height: 100%; }
        .chat-layout:not(.chat-open) .chat-main { display: none; }
        .chat-main-header .btn-mobile-back { display: block; }
        .chat-main-header { padding: 0.6rem 1rem; }
        .chat-main-header .avatar-small { width: 36px; height: 36px; font-size: 0.8rem; }
        .chat-message { max-width: 90%; font-size: 0.85rem; padding: 0.5rem 0.8rem; }
        .chat-messages { padding: 0.8rem 1rem; }
        .chat-input-area { padding: 0.5rem 1rem; gap: 8px; }
        .chat-message-search { padding: 0.3rem 1rem; }
        .notification-container { top: 12px; max-width: 95%; }
        .notification { padding: 12px 18px; }
        .notification .notif-icon { width: 34px; height: 34px; font-size: 1rem; }
        .notification .notif-content .notif-title { font-size: 0.8rem; }
        .notification .notif-content .notif-text { font-size: 0.7rem; }
        .emoji-picker { width: 270px; left: -60px; bottom: 48px; }
        .emoji-picker .emoji-grid { grid-template-columns: repeat(7, 1fr); }
        .inbox-item { padding: 0.6rem 1rem; }
        .inbox-item .inbox-avatar { width: 40px; height: 40px; margin-right: 10px; font-size: 0.9rem; }
        .chat-search { padding: 0.5rem 1rem; }
        .chat-search .search-wrapper .form-control-search { font-size: 0.8rem; }
        .chat-search .search-wrapper .btn-search-submit { font-size: 0.65rem; padding: 0.3rem 1rem; }
    }

    @media (max-width: 420px) {
        .chat-message { max-width: 95%; font-size: 0.82rem; }
        .emoji-picker { width: 250px; left: -70px; }
        .emoji-picker .emoji-grid { grid-template-columns: repeat(6, 1fr); }
        .inbox-item .inbox-avatar { width: 36px; height: 36px; }
        .inbox-sidebar-header h5 { font-size: 0.85rem; }
        .inbox-item .inbox-info .inbox-name { font-size: 0.8rem; }
        .inbox-item .inbox-info .inbox-last-chat { font-size: 0.6rem; }
    }
</style>

<div class="chat-page-wrapper">
    <div class="chat-layout <?php echo (isset($_GET['to'])) ? 'chat-open' : ''; ?>" id="chatLayout">

        <!-- SIDEBAR -->
        <div class="inbox-sidebar">
            <div class="inbox-sidebar-header">
                <a href="http://localhost/visit/index.php" class="chat-back-link" title="Kembali ke Beranda">
                    <svg viewBox="0 0 24 24"><path d="M15 18l-6-6 6-6"/></svg>
                </a>
                <h5>
                    <i class="fas fa-comments"></i>
                    Pesan
                    <span class="badge-admin">Admin</span>
                </h5>
            </div>

            <div class="chat-search">
                <form method="GET" action="" id="searchForm">
                    <?php if (isset($_GET['to'])): ?>
                        <input type="hidden" name="to" value="<?php echo (int) $selected_partner_id; ?>">
                    <?php endif; ?>
                    <?php if ($search_message !== ''): ?>
                        <input type="hidden" name="search_message" value="<?php echo htmlspecialchars($search_message); ?>">
                    <?php endif; ?>
                    <div class="search-wrapper">
                        <i class="fas fa-search"></i>
                        <input type="text" name="search_user" class="form-control-search" placeholder="Cari percakapan..." value="<?php echo htmlspecialchars($search_user); ?>" id="searchInput">
                        <?php if ($search_user !== ''): ?>
                            <button type="button" class="btn-search-clear" id="clearSearch" title="Hapus pencarian">
                                <i class="fas fa-times-circle"></i>
                            </button>
                        <?php endif; ?>
                        <button type="submit" class="btn-search-submit">Cari</button>
                    </div>
                    <?php if ($search_user !== ''): ?>
                        <div class="search-result-info">
                            <i class="fas fa-search"></i>
                            Menampilkan hasil untuk "<span class="highlight"><?php echo htmlspecialchars($search_user); ?></span>"
                            <?php if (count($conversations) > 0): ?>
                                (<?php echo count($conversations); ?> ditemukan)
                            <?php else: ?>
                                (Tidak ada hasil)
                            <?php endif; ?>
                        </div>
                    <?php endif; ?>
                </form>
            </div>

            <div class="inbox-list" id="inboxList">
                <?php if (count($conversations) > 0): ?>
                    <?php foreach ($conversations as $conv):
                        $is_active = ($conv['id'] == $selected_partner_id);
                        $conv_photo = getUserPhoto($conv['foto'], $conv['nama_lengkap']);

                        // ===== BARU: tentukan apakah pesan terakhir dikirim oleh saya sendiri =====
                        $last_is_mine = ($conv['last_sender_id'] !== null && (int)$conv['last_sender_id'] === $user_id);
                        $last_read    = ((int)($conv['last_is_read'] ?? 0) === 1);
                    ?>
                        <a href="?to=<?php echo $conv['id']; ?><?php echo $extra_qs; ?>"
                           class="inbox-item <?php echo $is_active ? 'active' : ''; ?>"
                           data-partner-id="<?php echo $conv['id']; ?>">
                            <div class="inbox-avatar">
                                <?php if ($conv_photo): ?>
                                    <img src="<?php echo htmlspecialchars($conv_photo); ?>" alt="<?php echo htmlspecialchars($conv['nama_lengkap']); ?>" onerror="this.style.display='none'; this.nextElementSibling.style.display='flex';">
                                    <span style="display:none;"><?php echo strtoupper(substr($conv['nama_lengkap'], 0, 1)); ?></span>
                                <?php else: ?>
                                    <?php echo strtoupper(substr($conv['nama_lengkap'], 0, 1)); ?>
                                <?php endif; ?>
                                <?php if ($conv['is_admin']): ?>
                                    <span class="online-dot"></span>
                                <?php endif; ?>
                            </div>
                            <div class="inbox-info">
                                <div class="inbox-name">
                                    <?php echo htmlspecialchars($conv['nama_lengkap']); ?>
                                    <?php if ($conv['is_admin']): ?>
                                        <span class="admin-badge">Admin</span>
                                    <?php endif; ?>
                                </div>
                                <div class="inbox-last-chat"
                                     data-last-chat
                                     data-partner="<?php echo $conv['id']; ?>">
                                    <?php if (!empty($conv['last_chat'])): ?>
                                        <?php if ($last_is_mine): ?>
                                            <!-- Pesan terakhir dikirim oleh saya -> tampilkan status baca (SVG, tidak tergantung Font Awesome) -->
                                            <span class="inbox-check <?php echo $last_read ? 'read' : ''; ?>"
                                                  data-read="<?php echo $last_read ? 1 : 0; ?>"
                                                  title="<?php echo $last_read ? 'Sudah dibaca' : 'Terkirim'; ?>">
                                                <?php if ($last_read): ?>
                                                    <svg viewBox="0 0 18 15" width="15" height="13" fill="none" xmlns="http://www.w3.org/2000/svg"><path d="M6.98 8.85 4.47 6.3a.6.6 0 1 0-.85.85l2.98 3a.6.6 0 0 0 .9-.05l6.87-8.2a.6.6 0 1 0-.94-.75L6.98 8.85Z" fill="currentColor"/><path d="M11.98 8.85 9.47 6.3a.6.6 0 1 0-.85.85l2.98 3a.6.6 0 0 0 .9-.05l6.87-8.2a.6.6 0 1 0-.94-.75L11.98 8.85Z" fill="currentColor"/></svg>
                                                <?php else: ?>
                                                    <svg viewBox="0 0 16 15" width="13" height="12" fill="none" xmlns="http://www.w3.org/2000/svg"><path d="M11.98 1.05 5.53 8.85 3.02 6.3a.6.6 0 0 0-.85.85l2.98 3a.6.6 0 0 0 .9-.05l6.87-8.2a.6.6 0 1 0-.94-.75Z" fill="currentColor"/></svg>
                                                <?php endif; ?>
                                            </span>
                                        <?php else: ?>
                                            <!-- Pesan terakhir dari partner -> tidak ada ikon, sama seperti chat_admin.php -->
                                        <?php endif; ?>
                                        <span class="last-chat-text"><?php echo date('d M H:i', strtotime($conv['last_chat'])); ?></span>
                                    <?php else: ?>
                                        <span class="last-chat-text">Belum ada pesan</span>
                                    <?php endif; ?>
                                </div>
                            </div>
                            <div class="inbox-badge">
                                <?php if (!empty($conv['last_chat'])): ?>
                                    <span class="inbox-time"><?php echo date('H:i', strtotime($conv['last_chat'])); ?></span>
                                <?php endif; ?>
                                <?php if ($conv['unread_count'] > 0): ?>
                                    <span class="badge-unread"><?php echo $conv['unread_count']; ?></span>
                                <?php endif; ?>
                            </div>
                        </a>
                    <?php endforeach; ?>
                <?php else: ?>
                    <div class="inbox-empty">
                        <?php if ($search_user !== ''): ?>
                            <i class="fas fa-search"></i>
                            Tidak ada user yang cocok dengan "<strong><?php echo htmlspecialchars($search_user); ?></strong>"
                        <?php else: ?>
                            <i class="fas fa-comments"></i>
                            Belum ada percakapan.
                        <?php endif; ?>
                    </div>
                <?php endif; ?>
            </div>
        </div>

        <!-- CHAT MAIN -->
        <div class="chat-main">
            <div class="chat-main-header">
                <div class="chat-with">
                    <button type="button" class="btn-mobile-back" onclick="closeMobileChat()">
                        <i class="fas fa-arrow-left"></i>
                    </button>
                    <div class="avatar-small">
                        <?php
                        $partner_photo = $selected_partner_info ? getUserPhoto($selected_partner_info['foto'], $selected_partner_info['nama_lengkap']) : null;
                        ?>
                        <?php if ($partner_photo): ?>
                            <img src="<?php echo htmlspecialchars($partner_photo); ?>" alt="">
                        <?php elseif ($selected_partner_info): ?>
                            <?php echo strtoupper(substr($selected_partner_info['nama_lengkap'], 0, 1)); ?>
                        <?php else: ?>
                            <i class="fas fa-user" style="font-size:1.1rem; color: var(--gray-400);"></i>
                        <?php endif; ?>
                    </div>
                    <div>
                        <div class="chat-name">
                            <?php echo $selected_partner_info ? htmlspecialchars($selected_partner_info['nama_lengkap']) : 'Pilih Percakapan'; ?>
                        </div>
                        <div class="chat-status" id="chatStatus">
                            <?php if ($selected_partner_info): ?>
                                <i class="fas fa-circle"></i> Online
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
                <div class="chat-actions">
                    <button title="Info"><i class="fas fa-info-circle"></i></button>
                    <span class="chat-clock" id="chatClock">
                        <i class="far fa-clock"></i> <?php echo date('H:i'); ?>
                    </span>
                </div>
            </div>

            <?php if ($selected_partner_info): ?>
            <div class="chat-message-search">
                <form method="GET" action="" id="searchMsgForm">
                    <input type="hidden" name="to" value="<?php echo (int) $selected_partner_id; ?>">
                    <?php if ($search_user !== ''): ?>
                        <input type="hidden" name="search_user" value="<?php echo htmlspecialchars($search_user); ?>">
                    <?php endif; ?>
                    <div class="search-msg-wrapper">
                        <i class="fas fa-search"></i>
                        <input type="text" name="search_message" class="form-control-search-msg" placeholder="Cari pesan dalam percakapan..." value="<?php echo htmlspecialchars($search_message); ?>" id="searchMsgInput">
                        <?php if ($search_message !== ''): ?>
                            <button type="button" class="btn-msg-clear" id="clearMsgSearch" title="Hapus pencarian pesan">
                                <i class="fas fa-times-circle"></i>
                            </button>
                        <?php endif; ?>
                        <button type="submit" class="btn-msg-submit">Cari</button>
                    </div>
                    <?php if ($search_message !== ''): ?>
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
                        $is_sent  = ($msg['sender_id'] == $user_id);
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

                        $message_text = htmlspecialchars($msg['message']);
                        if ($search_message !== '') {
                            $search_term_regex = preg_quote($search_message, '/');
                            $message_text = preg_replace('/(' . $search_term_regex . ')/i', '<span class="highlight-text">$1</span>', $message_text);
                        }
                ?>
                        <!-- ===== MODIFIED: Ganti status centang statis dengan dinamis ===== -->
                        <div class="chat-message <?php echo $is_sent ? 'sent' : 'received'; ?>" data-id="<?php echo (int)$msg['id']; ?>">
                            <div class="message-text"><?php echo nl2br($message_text); ?></div>
                            <span class="message-time">
                                <?php echo date('H:i', strtotime($msg['created_at'])); ?>
                                <?php if ($is_sent): 
                                    $is_msg_read = ((int) $msg['is_read'] === 1);
                                ?>
                                    <span class="message-read-status <?php echo $is_msg_read ? 'read' : ''; ?>" 
                                          data-read="<?php echo $is_msg_read ? 1 : 0; ?>"
                                          title="<?php echo $is_msg_read ? 'Sudah dibaca' : 'Terkirim'; ?>">
                                        <?php if ($is_msg_read): ?>
                                            <svg viewBox="0 0 18 15" width="15" height="13" fill="none" xmlns="http://www.w3.org/2000/svg"><path d="M6.98 8.85 4.47 6.3a.6.6 0 1 0-.85.85l2.98 3a.6.6 0 0 0 .9-.05l6.87-8.2a.6.6 0 1 0-.94-.75L6.98 8.85Z" fill="currentColor"/><path d="M11.98 8.85 9.47 6.3a.6.6 0 1 0-.85.85l2.98 3a.6.6 0 0 0 .9-.05l6.87-8.2a.6.6 0 1 0-.94-.75L11.98 8.85Z" fill="currentColor"/></svg>
                                        <?php else: ?>
                                            <svg viewBox="0 0 16 15" width="13" height="12" fill="none" xmlns="http://www.w3.org/2000/svg"><path d="M11.98 1.05 5.53 8.85 3.02 6.3a.6.6 0 0 0-.85.85l2.98 3a.6.6 0 0 0 .9-.05l6.87-8.2a.6.6 0 1 0-.94-.75Z" fill="currentColor"/></svg>
                                        <?php endif; ?>
                                    </span>
                                <?php endif; ?>
                            </span>
                        </div>
                <?php
                    endforeach;
                else:
                ?>
                    <div class="chat-empty" id="chatEmptyState">
                        <?php if ($search_message !== ''): ?>
                            <span class="empty-icon">🔍</span>
                            <h5>Pesan Tidak Ditemukan</h5>
                            <p>Tidak ada pesan yang mengandung "<strong><?php echo htmlspecialchars($search_message); ?></strong>"</p>
                            <a href="?to=<?php echo $selected_partner_id; ?><?php echo $search_user !== '' ? '&search_user=' . urlencode($search_user) : ''; ?>" class="btn-reset">
                                <i class="fas fa-undo"></i> Reset Pencarian
                            </a>
                        <?php else: ?>
                            <span class="empty-icon">💬</span>
                            <h5>Mulai Percakapan</h5>
                            <p>Kirim pesan pertama Anda di bawah ini.</p>
                        <?php endif; ?>
                    </div>
                <?php endif; ?>
            </div>

            <div class="chat-inline-error" id="chatInlineError"></div>

            <!-- FORM KIRIM PESAN - AJAX -->
            <form method="POST" action="" class="chat-input-area" id="chatForm">
                <input type="hidden" name="receiver_id" value="<?php echo $selected_partner_id; ?>">
                <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($csrf_token); ?>">
                <input type="hidden" name="ajax" value="1">
                <?php if ($search_user !== ''): ?><input type="hidden" name="search_user" value="<?php echo htmlspecialchars($search_user); ?>"><?php endif; ?>
                <?php if ($search_message !== ''): ?><input type="hidden" name="search_message" value="<?php echo htmlspecialchars($search_message); ?>"><?php endif; ?>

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
                    <textarea name="message" class="form-control" placeholder="Tulis pesan..." rows="1" id="messageInput" required></textarea>
                </div>
                <button type="submit" name="send_message" class="btn-send" id="btnSend">
                    <svg viewBox="0 0 24 24"><path d="M2 21l21-9L2 3v7l15 2-15 2v7z"/></svg>
                </button>
            </form>

        </div>
    </div>
</div>

<!-- NOTIFIKASI -->
<div class="notification-container" id="notificationContainer"></div>

<script>
document.addEventListener('DOMContentLoaded', function() {
    const messageInput = document.getElementById('messageInput');
    const chatMessages = document.getElementById('chatMessages');
    const chatForm = document.getElementById('chatForm');
    const btnSend = document.getElementById('btnSend');
    const currentUserId = <?php echo (int) $user_id; ?>;

    // Auto resize textarea
    if (messageInput) {
        messageInput.addEventListener('input', function() {
            this.style.height = 'auto';
            this.style.height = Math.min(this.scrollHeight, 100) + 'px';
        });
    }

    // Scroll ke bawah
    if (chatMessages) {
        chatMessages.scrollTop = chatMessages.scrollHeight;
    }

    // ============================================================
    // KIRIM PESAN VIA AJAX
    // ============================================================
    if (chatForm) {
        chatForm.addEventListener('submit', function(e) {
            e.preventDefault();

            const message = messageInput.value.trim();
            if (!message) {
                showNotification('danger', 'Pesan tidak boleh kosong');
                return;
            }

            const formData = new FormData(this);
            btnSend.disabled = true;
            btnSend.innerHTML = '<i class="fas fa-spinner fa-spin"></i>';

            fetch(window.location.pathname, {
                method: 'POST',
                body: formData
            })
            .then(function(response) { return response.json(); })
            .then(function(data) {
                btnSend.disabled = false;
                btnSend.innerHTML = '<svg viewBox="0 0 24 24"><path d="M2 21l21-9L2 3v7l15 2-15 2v7z"/></svg>';

                if (data.success) {
                    const messageDiv = document.createElement('div');
                    messageDiv.className = 'chat-message sent';
                    messageDiv.setAttribute('data-id', data.message_id);
                    // ===== MODIFIED: Mulai dengan centang 1 (belum dibaca) =====
                    messageDiv.innerHTML = `
                        <div class="message-text">${data.message}</div>
                        <span class="message-time">
                            ${data.time}
                            <span class="message-read-status" data-read="0" title="Terkirim"><svg viewBox="0 0 16 15" width="13" height="12" fill="none" xmlns="http://www.w3.org/2000/svg"><path d="M11.98 1.05 5.53 8.85 3.02 6.3a.6.6 0 0 0-.85.85l2.98 3a.6.6 0 0 0 .9-.05l6.87-8.2a.6.6 0 1 0-.94-.75Z" fill="currentColor"/></svg></span>
                        </span>
                    `;
                    chatMessages.appendChild(messageDiv);

                    const emptyState = document.getElementById('chatEmptyState');
                    if (emptyState) emptyState.remove();

                    chatMessages.scrollTop = chatMessages.scrollHeight;

                    messageInput.value = '';
                    messageInput.style.height = 'auto';

                    showNotification('success', 'Pesan berhasil dikirim');
                    lastMessageId = data.message_id;

                    // ===== BARU: update sidebar segera setelah pesan terkirim =====
                    updateSidebarStatus();
                } else {
                    showNotification('danger', data.error || 'Gagal mengirim pesan');
                }
            })
            .catch(function(error) {
                btnSend.disabled = false;
                btnSend.innerHTML = '<svg viewBox="0 0 24 24"><path d="M2 21l21-9L2 3v7l15 2-15 2v7z"/></svg>';
                showNotification('danger', 'Terjadi kesalahan, silakan coba lagi');
            });
        });
    }

    // Enter to send
    if (messageInput) {
        messageInput.addEventListener('keydown', function(e) {
            if (e.key === 'Enter' && !e.shiftKey) {
                e.preventDefault();
                chatForm.dispatchEvent(new Event('submit'));
            }
        });
    }

    // ============================================================
    // EMOJI PICKER
    // ============================================================
    const emojiBtn = document.getElementById('emojiBtn');
    const emojiPicker = document.getElementById('emojiPicker');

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

    // ============================================================
    // SEARCH
    // ============================================================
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
        let typingTimer2;
        const doneTypingInterval2 = 500;
        searchMsgInput.addEventListener('keyup', function() {
            clearTimeout(typingTimer2);
            typingTimer2 = setTimeout(function() {
                if (searchMsgInput.value.length >= 2 || searchMsgInput.value.length === 0) {
                    searchMsgForm.submit();
                }
            }, doneTypingInterval2);
        });
    }

    // ============================================================
    // POLLING PESAN DI DALAM PERCAKAPAN YANG SEDANG DIBUKA
    // ============================================================
    let lastMessageId = <?php echo (int) $last_message_id; ?>;
    let isPolling = false;

    function pollMessages() {
        if (isPolling) return;
        isPolling = true;

        fetch(window.location.pathname + '?action=poll_messages&to=<?php echo $selected_partner_id; ?>&since_id=' + lastMessageId)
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

    // ============================================================
    // POLLING STATUS BACA (BUBBLE PESAN DI DALAM PERCAKAPAN)
    // ============================================================
    let isCheckingRead = false;
    function checkReadStatus() {
        if (isCheckingRead) return;
        isCheckingRead = true;

        fetch(window.location.pathname + '?action=check_read&to=<?php echo $selected_partner_id; ?>')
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
                            el.innerHTML = '<svg viewBox="0 0 18 15" width="15" height="13" fill="none" xmlns="http://www.w3.org/2000/svg"><path d="M6.98 8.85 4.47 6.3a.6.6 0 1 0-.85.85l2.98 3a.6.6 0 0 0 .9-.05l6.87-8.2a.6.6 0 1 0-.94-.75L6.98 8.85Z" fill="currentColor"/><path d="M11.98 8.85 9.47 6.3a.6.6 0 1 0-.85.85l2.98 3a.6.6 0 0 0 .9-.05l6.87-8.2a.6.6 0 1 0-.94-.75L11.98 8.85Z" fill="currentColor"/></svg>';
                        }
                    });
                }
            })
            .catch(function() { isCheckingRead = false; });
    }
    setInterval(checkReadStatus, 4000);

    // ============================================================
    // BARU: POLLING STATUS SIDEBAR (centang & waktu di daftar percakapan)
    // ============================================================
    let isUpdatingSidebar = false;
    function updateSidebarStatus() {
        if (isUpdatingSidebar) return;
        isUpdatingSidebar = true;

        fetch(window.location.pathname + '?action=poll_sidebar')
            .then(function(r) { return r.json(); })
            .then(function(data) {
                isUpdatingSidebar = false;
                if (!data.success || !data.data) return;

                Object.keys(data.data).forEach(function(pid) {
                    const info = data.data[pid];
                    const row = document.querySelector('.inbox-last-chat[data-partner="' + pid + '"]');
                    if (!row) return;

                    const isMine = (parseInt(info.last_sender_id, 10) === currentUserId);
                    const isRead = (parseInt(info.last_is_read, 10) === 1);

                    const svgSingle = '<svg viewBox="0 0 16 15" width="13" height="12" fill="none" xmlns="http://www.w3.org/2000/svg"><path d="M11.98 1.05 5.53 8.85 3.02 6.3a.6.6 0 0 0-.85.85l2.98 3a.6.6 0 0 0 .9-.05l6.87-8.2a.6.6 0 1 0-.94-.75Z" fill="currentColor"/></svg>';
                    const svgDouble = '<svg viewBox="0 0 18 15" width="15" height="13" fill="none" xmlns="http://www.w3.org/2000/svg"><path d="M6.98 8.85 4.47 6.3a.6.6 0 1 0-.85.85l2.98 3a.6.6 0 0 0 .9-.05l6.87-8.2a.6.6 0 1 0-.94-.75L6.98 8.85Z" fill="currentColor"/><path d="M11.98 8.85 9.47 6.3a.6.6 0 1 0-.85.85l2.98 3a.6.6 0 0 0 .9-.05l6.87-8.2a.6.6 0 1 0-.94-.75L11.98 8.85Z" fill="currentColor"/></svg>';

                    let iconHtml = '';
                    if (info.last_chat && isMine) {
                        iconHtml = '<span class="inbox-check ' + (isRead ? 'read' : '') + '" ' +
                                    'data-read="' + (isRead ? 1 : 0) + '" ' +
                                    'title="' + (isRead ? 'Sudah dibaca' : 'Terkirim') + '">' +
                                    (isRead ? svgDouble : svgSingle) + '</span>';
                    }
                    // Kalau pesan terakhir bukan dari saya (atau belum ada pesan), tidak ada ikon apapun
                    // -> sama seperti tampilan chat_admin.php

                    row.innerHTML = iconHtml + ' <span class="last-chat-text"></span>';
                    const textSpan = row.querySelector('.last-chat-text');
                    if (info.last_chat) {
                        const d = new Date(info.last_chat.replace(' ', 'T'));
                        const dd = String(d.getDate()).padStart(2, '0');
                        const months = ['Jan','Feb','Mar','Apr','Mei','Jun','Jul','Agu','Sep','Okt','Nov','Des'];
                        const hh = String(d.getHours()).padStart(2, '0');
                        const mm = String(d.getMinutes()).padStart(2, '0');
                        textSpan.textContent = dd + ' ' + months[d.getMonth()] + ' ' + hh + ':' + mm;
                    } else {
                        textSpan.textContent = 'Belum ada pesan';
                    }
                });
            })
            .catch(function() { isUpdatingSidebar = false; });
    }
    setInterval(updateSidebarStatus, 4000);

    // Update clock
    function updateClock() {
        const now = new Date();
        const hours = String(now.getHours()).padStart(2, '0');
        const minutes = String(now.getMinutes()).padStart(2, '0');
        const clock = document.getElementById('chatClock');
        if (clock) {
            clock.innerHTML = '<i class="far fa-clock"></i> ' + hours + ':' + minutes;
        }
    }
    setInterval(updateClock, 30000);

    // ============================================================
    // FUNGSI NOTIFIKASI
    // ============================================================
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

    <?php if ($flash_message): ?>
    showNotification('<?php echo $flash_message['type']; ?>', '<?php echo htmlspecialchars($flash_message['text']); ?>');
    <?php endif; ?>
});

// MOBILE
function closeMobileChat() {
    window.location.href = 'admin.php';
}
</script>

<?php
include "../includes/footer.php";
?>